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

use Flarum\User\User;
use FoF\Translate\Tests\fixtures\FakeDriver;
use FoF\Translate\Tests\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class BrowserLanguageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
        $this->setting('fof-translate.offered-languages', 'browser');

        FakeDriver::$targets = ['en', 'de', 'pl', 'pt-br'];
    }

    /**
     * @param array<string, string> $cookies
     * @return array<string, mixed>
     */
    protected function forum(?int $as = null, array $cookies = []): array
    {
        $request = $this->request('GET', '/api', $as ? ['authenticatedAs' => $as] : []);

        return $this->body($this->send($request->withCookieParams([...$request->getCookieParams(), ...$cookies])))['data']['attributes'];
    }

    protected function bulk(string $locale): ResponseInterface
    {
        return $this->send($this->request('POST', '/api/discussions/1/translations', [
            'authenticatedAs' => 2,
            'json' => ['data' => ['attributes' => ['locale' => $locale, 'posts' => [2]]]],
        ]));
    }

    #[Test]
    public function set_to_forum_languages_nothing_else_is_accepted(): void
    {
        $this->setting('fof-translate.offered-languages', 'forum');

        $this->assertSame([], $this->forum()['fof-translate.browserLanguages']);
        $this->assertSame(422, $this->translate('posts', 2, ['locale' => 'pl'])->getStatusCode());
        $this->assertSame([], FakeDriver::$requests);
    }

    #[Test]
    public function a_language_without_a_language_pack_can_be_translated_into(): void
    {
        $response = $this->translate('posts', 2, ['locale' => 'pl']);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('pl', $this->body($response)['data']['attributes']['language']);
        $this->assertSame('pl', FakeDriver::$requests[0]->targetLanguage);

        $bulk = $this->bulk('pl');

        $this->assertSame(200, $bulk->getStatusCode());
        $this->assertCount(1, $this->body($bulk)['data']);
    }

    #[Test]
    public function a_language_the_driver_does_not_support_is_refused(): void
    {
        $response = $this->translate('posts', 2, ['locale' => 'ja']);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('/data/attributes/locale', $this->body($response)['errors'][0]['source']['pointer']);
        $this->assertSame([], FakeDriver::$requests);
    }

    #[Test]
    public function a_variant_of_a_forum_language_is_refused_so_it_is_not_stored_twice(): void
    {
        $this->assertSame(422, $this->translate('posts', 2, ['locale' => 'en-GB'])->getStatusCode());
        $this->assertSame(200, $this->translate('posts', 2, ['locale' => 'pt'])->getStatusCode());
        $this->assertSame(422, $this->translate('posts', 2, ['locale' => 'pt-br'])->getStatusCode());
    }

    #[Test]
    public function the_payload_lists_forum_locales_first_then_the_drivers_other_languages(): void
    {
        $this->assertSame(200, $this->translate('posts', 2, ['locale' => 'en'])->getStatusCode());

        $attributes = $this->forum();

        $this->assertSame(['en', 'de', 'pl', 'pt'], $attributes['fof-translate.browserLanguages']);
        $this->assertSame(['en', 'de'], $attributes['fof-translate.targetLanguages']);
    }

    #[Test]
    public function before_the_drivers_list_is_known_common_languages_are_offered_without_asking_it(): void
    {
        $languages = $this->forum()['fof-translate.browserLanguages'];

        $this->assertSame(['en', 'de', 'fr'], array_slice($languages, 0, 3));
        $this->assertContains('pl', $languages);
        $this->assertSame($languages, array_values(array_unique($languages)));
        $this->assertSame(0, FakeDriver::$targetCalls);
    }

    #[Test]
    public function when_the_driver_cannot_list_its_languages_only_known_ones_are_accepted(): void
    {
        FakeDriver::$targetsFail = true;

        $this->assertSame(200, $this->translate('posts', 2, ['locale' => 'pl'])->getStatusCode());
        $this->assertSame(422, $this->translate('posts', 2, ['locale' => 'xx'])->getStatusCode());
    }

    #[Test]
    public function limiting_readers_to_their_own_language_still_allows_the_browser_language(): void
    {
        $this->setting('fof-translate.translate-all-enabled', false);

        $attributes = $this->forum();

        $this->assertSame(['en'], $attributes['fof-translate.targetLanguages']);
        $this->assertContains('pl', $attributes['fof-translate.browserLanguages']);
        $this->assertSame(200, $this->translate('posts', 2, ['locale' => 'pl'])->getStatusCode());
    }

    #[Test]
    public function a_guests_chosen_forum_language_takes_precedence(): void
    {
        $this->assertSame([], $this->forum(null, ['locale' => 'fr'])['fof-translate.browserLanguages']);
        $this->assertNotSame([], $this->forum(null, ['locale' => 'gone'])['fof-translate.browserLanguages']);
    }

    #[Test]
    public function a_members_chosen_forum_language_takes_precedence(): void
    {
        $this->assertNotSame([], $this->forum(2, ['locale' => 'fr'])['fof-translate.browserLanguages']);

        $user = User::query()->findOrFail(2);
        $user->setPreference('locale', 'fr');
        $user->save();

        $this->assertSame([], $this->forum(2)['fof-translate.browserLanguages']);
    }

    #[Test]
    public function nothing_is_offered_without_a_driver(): void
    {
        $this->setting('fof-translate.driver', null);
        $this->assertSame([], $this->forum()['fof-translate.browserLanguages']);
    }

    #[Test]
    public function nothing_is_offered_without_permission(): void
    {
        $this->database()->table('group_permission')->where('permission', 'fof-translate.translate')->delete();

        $this->assertSame([], $this->forum()['fof-translate.browserLanguages']);
        $this->assertSame(403, $this->translate('posts', 2, ['locale' => 'pl'])->getStatusCode());
    }
}
