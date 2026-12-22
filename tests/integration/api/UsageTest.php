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

use Carbon\CarbonImmutable;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use FoF\Polls\Poll;
use FoF\Polls\PollOption;
use FoF\Translate\Model\DiscussionTranslation;
use FoF\Translate\Model\PostTranslation;
use FoF\Translate\Tests\fixtures\FakeDriver;
use FoF\Translate\Tests\integration\TestCase;
use FoF\Translate\Usage\UsageRecorder;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class UsageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
    }

    /**
     * @return array<string, array{int, int, int}> "type:id:language" => [requests, served, translated]
     */
    protected function counts(): array
    {
        return $this->database()->table(UsageRecorder::TABLE)->get()
            ->mapWithKeys(fn (object $row) => [
                "$row->subject_type:$row->subject_id:$row->language" => [(int) $row->requests, (int) $row->served, (int) $row->translated],
            ])
            ->sortKeys()
            ->all();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function bulk(array $attributes): ResponseInterface
    {
        return $this->send($this->request('POST', '/api/discussions/1/translations', [
            'authenticatedAs' => 2,
            'json' => ['data' => ['attributes' => $attributes]],
        ]));
    }

    protected function usage(?string $period = null, ?int $as = 1): ResponseInterface
    {
        return $this->send(
            $this->request('GET', '/api/fof-translate/usage', $as === null ? [] : ['authenticatedAs' => $as])
                ->withQueryParams($period === null ? [] : ['period' => $period])
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function usageRow(string $date, string $type, int $id, string $language, int $requests, int $served = 0, int $translated = 0): array
    {
        return ['date' => $date, 'subject_type' => $type, 'subject_id' => $id, 'language' => $language, 'requests' => $requests, 'served' => $served, 'translated' => $translated];
    }

    protected function daysAgo(int $days): string
    {
        return CarbonImmutable::now('UTC')->subDays($days)->toDateString();
    }

    #[Test]
    public function repeat_requests_add_up_and_only_the_first_is_a_new_translation(): void
    {
        foreach ([2, 2, null] as $as) {
            $this->assertSame(200, $this->translate('posts', 2, ['locale' => 'en'], $as)->getStatusCode());
        }

        $this->translate('posts', 2, ['locale' => 'fr']);

        $this->assertSame(['post:2:en' => [3, 3, 1], 'post:2:fr' => [1, 1, 1]], $this->counts());
        $this->assertSame(CarbonImmutable::now('UTC')->toDateString(), $this->database()->table(UsageRecorder::TABLE)->value('date'));
    }

    #[Test]
    public function an_automatic_translation_is_served_but_not_requested(): void
    {
        $this->translate('posts', 1, ['locale' => 'en', 'automatic' => true]);
        $this->translate('discussions', 1, ['locale' => 'en', 'automatic' => true]);

        $this->assertSame(['discussion:1:en' => [0, 1, 1], 'post:1:en' => [0, 1, 1]], $this->counts());
    }

    #[Test]
    public function a_refresh_is_a_new_translation_but_not_a_request(): void
    {
        $this->translate('posts', 2, ['locale' => 'en']);
        $this->translate('posts', 2, ['locale' => 'en', 'refresh' => true], 1);

        $this->assertSame(['post:2:en' => [1, 2, 2]], $this->counts());
    }

    #[Test]
    public function a_failed_translation_is_not_counted(): void
    {
        FakeDriver::$fail = true;

        $this->assertSame(422, $this->translate('posts', 2, ['locale' => 'en'])->getStatusCode());
        $this->assertSame([], $this->counts());
    }

    #[Test]
    public function a_whole_discussion_is_one_request_for_the_discussion(): void
    {
        $this->prepareDatabase([
            PostTranslation::class => [
                ['id' => 1, 'post_id' => 1, 'language' => 'en', 'content' => '<t><p>First</p></t>'],
                ['id' => 2, 'post_id' => 2, 'language' => 'en', 'content' => '<t><p>Second</p></t>'],
            ],
            DiscussionTranslation::class => [
                ['id' => 1, 'discussion_id' => 1, 'language' => 'en', 'translation' => 'Title'],
            ],
        ]);

        $this->assertSame(200, $this->bulk(['locale' => 'en', 'posts' => ['1']])->getStatusCode());
        $this->assertSame(200, $this->bulk(['locale' => 'en', 'posts' => ['2'], 'automatic' => true])->getStatusCode());

        $this->assertSame(['discussion:1:en' => [1, 4, 0]], $this->counts());
    }

    #[Test]
    public function a_whole_discussion_counts_even_when_nothing_is_cached_yet(): void
    {
        $this->assertSame(200, $this->bulk(['locale' => 'en', 'posts' => ['1']])->getStatusCode());
        $this->assertSame(200, $this->bulk(['locale' => 'fr', 'posts' => ['1'], 'automatic' => true])->getStatusCode());

        $this->assertSame(['discussion:1:en' => [1, 0, 0]], $this->counts());
    }

    #[Test]
    public function a_poll_with_one_changed_answer_is_a_new_translation(): void
    {
        $this->extension('fof-polls');
        $this->prepareDatabase([
            Poll::class => [
                ['id' => 1, 'question' => 'Welche Farbe magst du?', 'subtitle' => 'Bitte ehrlich', 'post_id' => 2, 'user_id' => 3],
            ],
            PollOption::class => [
                ['id' => 1, 'poll_id' => 1, 'answer' => 'Die rote Farbe'],
                ['id' => 2, 'poll_id' => 1, 'answer' => 'Die blaue Farbe'],
            ],
        ]);

        $this->assertSame(200, $this->translate('polls', 1, ['locale' => 'en'])->getStatusCode());
        $this->translate('polls', 1, ['locale' => 'en']);
        $this->database()->table('poll_option_translations')->where('option_id', 2)->update(['update_needed' => true]);
        $this->translate('polls', 1, ['locale' => 'en']);

        $this->assertSame(['poll:1:en' => [3, 3, 2]], $this->counts());
    }

    #[Test]
    public function only_admins_see_the_report(): void
    {
        $this->assertSame(403, $this->usage(as: 2)->getStatusCode());
        $this->assertSame(403, $this->usage(as: null)->getStatusCode());
    }

    #[Test]
    public function the_report_of_an_unused_forum_is_empty(): void
    {
        $data = $this->body($this->usage())['data'];

        $this->assertNull($data['countedSince']);
        $this->assertSame(['requests' => 0, 'served' => 0, 'translated' => 0], $data['totals']);
        $this->assertCount(30, $data['series']);
        $this->assertSame([[], [], []], [$data['languages'], $data['posts'], $data['discussions']]);
    }

    #[Test]
    public function the_report_ranks_what_was_requested_in_the_period(): void
    {
        $this->prepareDatabase([
            PostTranslation::class => [
                ['id' => 1, 'post_id' => 1, 'language' => 'en', 'content' => '<t><p>First</p></t>'],
            ],
            UsageRecorder::TABLE => [
                $this->usageRow($this->daysAgo(0), 'post', 1, 'en', 2, 2, 1),
                $this->usageRow($this->daysAgo(6), 'post', 2, 'en', 3, 3, 1),
                $this->usageRow($this->daysAgo(6), 'post', 2, 'pl', 4, 4, 1),
                $this->usageRow($this->daysAgo(7), 'post', 1, 'en', 100, 100, 0),
                $this->usageRow($this->daysAgo(1), 'discussion', 1, 'en', 5, 20, 0),
                // Never requested itself, private, and gone.
                $this->usageRow($this->daysAgo(1), 'post', 4, 'fr', 0, 1, 1),
                $this->usageRow($this->daysAgo(1), 'post', 3, 'en', 50, 50, 0),
                $this->usageRow($this->daysAgo(1), 'discussion', 2, 'en', 50, 50, 0),
                $this->usageRow($this->daysAgo(1), 'post', 999, 'en', 50, 50, 0),
            ],
        ]);

        $response = $this->usage('week');
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $week = $this->body($response)['data'];

        $this->assertSame($this->daysAgo(7), $week['countedSince']);
        $this->assertSame(['requests' => 164, 'served' => 180, 'translated' => 4], $week['totals']);
        $this->assertSame([7, 0, 155, 2], [$week['series'][0]['requests'], $week['series'][1]['requests'], $week['series'][5]['requests'], $week['series'][6]['requests']]);
        $this->assertSame([['en', 160, true], ['pl', 4, false]], array_map('array_values', $week['languages']));
        $this->assertSame([[2, 7], [1, 2]], array_map(fn (array $post) => [$post['id'], $post['requests']], $week['posts']));
        $this->assertMatchesRegularExpression('#/d/1(-[^/]+)?/2$#', $week['posts'][0]['url']);
        $this->assertSame([[1, 'Ein deutscher Titel', 5]], array_map(fn (array $row) => [$row['id'], $row['title'], $row['requests']], $week['discussions']));
        $this->assertSame(['posts' => 1, 'discussions' => 0, 'polls' => 0], $week['stored']);

        $this->assertSame(102, collect($this->body($this->usage('month'))['data']['posts'])->firstWhere('id', 1)['requests']);
    }

    #[Test]
    public function a_year_is_shown_by_month(): void
    {
        $this->prepareDatabase([
            UsageRecorder::TABLE => [
                $this->usageRow(CarbonImmutable::now('UTC')->startOfMonth()->toDateString(), 'post', 1, 'en', 2),
                $this->usageRow(CarbonImmutable::now('UTC')->startOfMonth()->subMonths(11)->addDays(4)->toDateString(), 'post', 1, 'en', 3),
            ],
        ]);

        $series = $this->body($this->usage('year'))['data']['series'];

        $this->assertCount(12, $series);
        $this->assertSame([3, 2], [$series[0]['requests'], $series[11]['requests']]);
    }

    #[Test]
    public function the_lists_cost_the_same_queries_however_long_they_are(): void
    {
        $ids = range(10, 15);
        $this->prepareDatabase([
            Discussion::class => array_map(fn (int $id) => ['id' => $id, 'title' => "Titel $id", 'user_id' => 3, 'first_post_id' => $id], $ids),
            Post::class => array_map(fn (int $id) => ['id' => $id, 'discussion_id' => $id, 'number' => 1, 'user_id' => 3, 'content' => '<t><p>Hallo</p></t>'], $ids),
            UsageRecorder::TABLE => [
                $this->usageRow($this->daysAgo(20), 'post', 1, 'en', 1),
                $this->usageRow($this->daysAgo(20), 'discussion', 1, 'en', 1),
                $this->usageRow($this->daysAgo(0), 'post', 10, 'en', 1),
                $this->usageRow($this->daysAgo(0), 'discussion', 10, 'en', 1),
                ...array_map(fn (int $id) => $this->usageRow($this->daysAgo(20), 'post', $id, 'en', 1), $ids),
                ...array_map(fn (int $id) => $this->usageRow($this->daysAgo(20), 'discussion', $id, 'en', 1), $ids),
            ],
        ]);

        $this->usage('week');

        $this->assertSame(
            $this->queryCount(fn () => $this->assertCount(1, $this->body($this->usage('week'))['data']['posts'])),
            $this->queryCount(fn () => $this->assertCount(7, $this->body($this->usage('month'))['data']['posts'])),
        );
    }

    #[Test]
    public function flarum_statistics_counts_post_translations(): void
    {
        $this->extension('flarum-statistics');
        $this->prepareDatabase([
            PostTranslation::class => [
                ['id' => 1, 'post_id' => 1, 'language' => 'en', 'content' => '<t><p>First</p></t>', 'created_at' => CarbonImmutable::now('UTC')->subDays(3)->toDateTimeString()],
                ['id' => 2, 'post_id' => 2, 'language' => 'en', 'content' => '<t><p>Second</p></t>', 'created_at' => CarbonImmutable::now('UTC')->subDays(3)->toDateTimeString()],
            ],
        ]);

        $statistics = fn (array $query) => $this->body($this->send($this->request('GET', '/api/statistics', ['authenticatedAs' => 1])->withQueryParams($query)));

        $this->assertSame(2, $statistics(['period' => 'lifetime'])['post_translations']);
        $this->assertSame([2], array_values($statistics(['period' => 'timed', 'model' => 'post_translations'])));
    }
}
