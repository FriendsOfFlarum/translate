<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Tests\integration\api;

use Flarum\Ai\Testing\InteractsWithAi;
use Flarum\Group\Group;
use Flarum\User\User;
use FoF\Polls\Poll;
use FoF\Polls\PollOption;
use FoF\Translate\Driver\AiDriver;
use FoF\Translate\Driver\TranslationRequest;
use FoF\Translate\Tests\integration\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class AiDriverTest extends TestCase
{
    use InteractsWithAi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-ai');
        $this->seedForum();

        $this->setting('fof-translate.driver', 'ai');
        $this->aiConnection();
        $this->enableAiFeature(AiDriver::FEATURE);
        $this->grantAiFeature(AiDriver::FEATURE, Group::MEMBER_ID);
    }

    #[Test]
    public function a_member_with_the_feature_translates_through_flarum_ai(): void
    {
        $this->fakeReply(['translation' => 'Hello everyone, how are you today?', 'source_language' => 'de']);

        $response = $this->translate('posts', 2, ['locale' => 'en']);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('ai', $this->body($response)['data']['attributes']['provider']);
        $this->assertStringContainsString('Hello everyone', $this->body($response)['data']['attributes']['contentHtml']);

        Http::assertSentCount(1);
        $body = Http::recorded()[0][0]->data();
        $this->assertStringContainsString('Hallo zusammen', json_encode($body['messages']));
        $this->assertStringContainsString('into British English', json_encode($body['system']));
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame(['translation', 'source_language'], array_keys($body['output_config']['format']['schema']['properties']));

        $usage = $this->database()->table('ai_usage')->first();
        $this->assertSame(AiDriver::FEATURE, $usage->feature);
        $this->assertEquals(2, $usage->user_id);
    }

    #[Test]
    public function a_poll_is_translated_in_one_call(): void
    {
        $this->extension('fof-polls');
        $this->prepareDatabase([
            Poll::class => [['id' => 1, 'question' => 'Welche Farbe magst du?', 'post_id' => 2, 'user_id' => 3]],
            PollOption::class => [['id' => 1, 'poll_id' => 1, 'answer' => 'Rot'], ['id' => 2, 'poll_id' => 1, 'answer' => 'Blau']],
        ]);
        $this->fakeReply(['translations' => ['Which colour do you like?', 'Red', 'Blue'], 'source_language' => 'de']);

        $response = $this->translate('polls', 1, ['locale' => 'en']);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('Which colour do you like?', $this->body($response)['data']['attributes']['question']);
        $this->assertSame(['Red', 'Blue'], array_map(fn ($option) => $option['attributes']['answer'], $this->body($response)['included']));

        Http::assertSentCount(1);
        $schema = Http::recorded()[0][0]->data()['output_config']['format']['schema'];
        $this->assertSame('array', $schema['properties']['translations']['type']);
    }

    #[Test]
    public function the_forum_offers_translation_with_the_ai_permission(): void
    {
        $attributes = $this->forumAttributes(2);

        $this->assertTrue($attributes['fof-translate.canTranslate']);
        $this->assertContains('de', $attributes['fof-translate.targetLanguages']);
    }

    #[Test]
    public function the_browser_language_can_be_one_without_a_language_pack(): void
    {
        $this->setting('fof-translate.offered-languages', 'browser');

        $attributes = $this->forumAttributes(2);

        $this->assertContains('pl', $attributes['fof-translate.browserLanguages']);
        $this->assertNotContains('pl', $attributes['fof-translate.targetLanguages']);
    }

    #[Test]
    public function the_forum_offers_no_translation_without_the_ai_permission(): void
    {
        $this->database()->table('group_permission')->where('permission', 'ai.feature.'.AiDriver::FEATURE)->delete();

        $attributes = $this->forumAttributes(2);

        $this->assertFalse($attributes['fof-translate.canTranslate']);
        $this->assertSame([], $attributes['fof-translate.targetLanguages']);
    }

    #[Test]
    public function a_member_without_the_ai_permission_cannot_translate(): void
    {
        $this->database()->table('group_permission')->where('permission', 'ai.feature.'.AiDriver::FEATURE)->delete();
        $this->fakeReply([]);

        $this->assertSame(403, $this->translate('posts', 2, ['locale' => 'en'])->getStatusCode());

        Http::assertNothingSent();
    }

    #[Test]
    public function translation_is_not_set_up_while_the_feature_is_off(): void
    {
        $this->setting('flarum-ai.features', json_encode([AiDriver::FEATURE => ['enabled' => false]]));
        $this->fakeReply([]);

        $response = $this->translate('posts', 2, ['locale' => 'en']);

        $this->assertSame(422, $response->getStatusCode(), (string) $response->getBody());
        $this->assertStringContainsString('not configured', (string) $response->getBody());
        Http::assertNothingSent();
    }

    #[Test]
    public function a_used_up_limit_stops_the_call_without_marking_the_post_failed(): void
    {
        $this->enableAiFeature(AiDriver::FEATURE, ['daily_tokens' => 100]);
        $this->prepareDatabase(['ai_usage' => [[
            'feature' => AiDriver::FEATURE, 'actor' => 'member', 'user_id' => 2, 'connection' => 'test', 'driver' => 'anthropic',
            'kind' => 'text', 'input_tokens' => 100, 'output_tokens' => 0, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]]]);
        $this->fakeReply(['translation' => 'Hello everyone', 'source_language' => 'de']);

        $response = $this->translate('posts', 2, ['locale' => 'en']);

        $this->assertSame(429, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('ai_limit_reached', $this->body($response)['errors'][0]['code']);
        Http::assertNothingSent();

        // The same post translates for whoever comes next once a limit allows it.
        $this->database()->table('ai_usage')->delete();

        $this->assertSame(200, $this->translate('posts', 2, ['locale' => 'en'])->getStatusCode());
    }

    #[Test]
    public function a_provider_error_is_a_failed_translation(): void
    {
        $this->app();
        Http::fake(['ai.test/*' => Http::response(['type' => 'error', 'error' => ['type' => 'api_error', 'message' => 'provider down']], 500)]);

        $response = $this->translate('posts', 2, ['locale' => 'en']);

        $this->assertSame(422, $response->getStatusCode(), (string) $response->getBody());
        $this->assertStringContainsString('Translation failed', (string) $response->getBody());
    }

    #[Test]
    public function a_cut_off_reply_is_a_failed_translation(): void
    {
        $this->fakeReply(['translation' => 'Hello every', 'source_language' => 'de'], 'max_tokens');

        $response = $this->translate('posts', 2, ['locale' => 'en']);

        $this->assertSame(422, $response->getStatusCode(), (string) $response->getBody());
        $this->assertFalse($this->database()->table('post_translations')->where('post_id', 2)->exists());
    }

    #[Test]
    public function the_admin_test_never_shows_a_key_the_provider_quotes(): void
    {
        $this->app();
        Http::fake(['ai.test/*' => Http::response(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key test-key']], 401)]);

        $response = $this->send($this->request('POST', '/api/fof-translate/drivers/ai/test', ['authenticatedAs' => 1, 'json' => []]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertStringContainsString('HTTP 401', $this->body($response)['data']['error']);
        $this->assertStringNotContainsString('test-key', (string) $response->getBody());
    }

    #[Test]
    public function a_batch_for_several_actors_is_refused(): void
    {
        $driver = $this->app()->getContainer()->make(AiDriver::class);
        $users = User::query()->whereIn('id', [1, 2])->get();

        $this->expectException(\InvalidArgumentException::class);

        $driver->translateBatch([
            new TranslationRequest('Rot', 'en', actor: $users[0]),
            new TranslationRequest('Blau', 'en', actor: $users[1]),
        ]);
    }

    #[Test]
    public function the_admin_payload_reports_the_ai_driver(): void
    {
        $drivers = $this->adminPayload()['fof-translate.drivers'];

        $this->assertTrue($drivers['ai']['configured']);
        $this->assertSame(['en_variant', 'de_variant', 'timeout'], array_keys($drivers['ai']['fields']));
    }

    protected function fakeReply(array $reply, string $stopReason = 'end_turn'): void
    {
        $this->app();

        Http::fake(['ai.test/*' => fn (Request $request) => Http::response([
            'id' => 'msg_1',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-test',
            'content' => [['type' => 'text', 'text' => json_encode($reply)]],
            'stop_reason' => $stopReason,
            'usage' => ['input_tokens' => 40, 'output_tokens' => 12],
        ])]);
    }

    protected function forumAttributes(int $userId): array
    {
        $response = $this->send($this->request('GET', '/api', ['authenticatedAs' => $userId]));

        return $this->body($response)['data']['attributes'];
    }

    protected function adminPayload(): array
    {
        $response = $this->send($this->request('GET', '/admin', ['authenticatedAs' => 1]));

        preg_match('#<script id="flarum-json-payload" type="application/json">(.*?)</script>#s', (string) $response->getBody(), $matches);

        return json_decode($matches[1], true);
    }
}
