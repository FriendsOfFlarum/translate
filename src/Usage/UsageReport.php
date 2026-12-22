<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Usage;

use Carbon\CarbonImmutable;
use Flarum\Discussion\Discussion;
use Flarum\Http\SlugManager;
use Flarum\Http\UrlGenerator;
use Flarum\Locale\LocaleManager;
use Flarum\Post\Post;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

class UsageReport
{
    public const WEEK = 'week';
    public const MONTH = 'month';
    public const YEAR = 'year';

    public const LIMIT = 10;

    public function __construct(
        protected ConnectionInterface $db,
        protected LocaleManager $locales,
        protected SlugManager $slugs,
        protected UrlGenerator $url,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function for(string $period, User $actor): array
    {
        $today = CarbonImmutable::now('UTC')->startOfDay();

        $from = match ($period) {
            self::WEEK => $today->subDays(6),
            // Whole calendar months, this one included, so every bar but the last is complete.
            self::YEAR => $today->startOfMonth()->subMonths(11),
            default => $today->subDays(29),
        };

        $days = $this->since($from)
            ->groupBy('date')
            ->selectRaw('date, SUM(requests) as requests, SUM(served) as served, SUM(translated) as translated')
            ->get();

        return [
            'countedSince' => $this->db->table(UsageRecorder::TABLE)->min('date'),
            'totals' => [
                'requests' => (int) $days->sum('requests'),
                'served' => (int) $days->sum('served'),
                'translated' => (int) $days->sum('translated'),
            ],
            'series' => $this->series($days->pluck('requests', 'date')->all(), $from, $today, $period === self::YEAR),
            'languages' => $this->languages($from),
            'posts' => $this->posts($from, $actor),
            'discussions' => $this->discussions($from, $actor),
            'stored' => $this->stored(),
        ];
    }

    /**
     * Requests per day, or per month, with the empty ones filled in.
     *
     * @param array<string, int|string> $requests by date
     * @return list<array{date: string, requests: int}>
     */
    protected function series(array $requests, CarbonImmutable $from, CarbonImmutable $to, bool $monthly): array
    {
        $buckets = [];

        for ($date = $from; $date <= $to; $date = $monthly ? $date->addMonth() : $date->addDay()) {
            $buckets[$date->toDateString()] = 0;
        }

        foreach ($requests as $date => $count) {
            $bucket = $monthly ? substr($date, 0, 7).'-01' : $date;

            if (isset($buckets[$bucket])) {
                $buckets[$bucket] += (int) $count;
            }
        }

        return array_map(fn (string $date, int $count) => ['date' => $date, 'requests' => $count], array_keys($buckets), $buckets);
    }

    /**
     * @return list<array{language: string, requests: int, enabled: bool}>
     */
    protected function languages(CarbonImmutable $from): array
    {
        return $this->since($from)
            ->where('requests', '>', 0)
            ->groupBy('language')
            ->selectRaw('language, SUM(requests) as total')
            ->orderByDesc('total')
            ->orderBy('language')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (object $row) => [
                'language' => $row->language,
                'requests' => (int) $row->total,
                'enabled' => $this->locales->hasLocale($row->language),
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, number: int, title: string, url: string, requests: int}>
     */
    protected function posts(CarbonImmutable $from, User $actor): array
    {
        // Visibility applies to admins too: private discussions stay between their participants.
        return Post::query()
            ->whereVisibleTo($actor)
            ->joinSub($this->bySubject($from, UsageRecorder::POST), 'translate_usage', 'translate_usage.subject_id', '=', 'posts.id')
            ->select('posts.id', 'posts.discussion_id', 'posts.number', 'posts.type', 'translate_usage.total as translation_requests')
            ->orderByDesc('translate_usage.total')
            ->orderBy('posts.id')
            ->limit(self::LIMIT)
            ->with('discussion')
            ->get()
            ->map(fn (Post $post) => [
                'id' => $post->id,
                'number' => $post->number,
                'title' => $post->discussion->title,
                'url' => $this->discussionUrl($post->discussion, $post->number),
                'requests' => (int) $post->getAttribute('translation_requests'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, title: string, url: string, requests: int}>
     */
    protected function discussions(CarbonImmutable $from, User $actor): array
    {
        return Discussion::query()
            ->whereVisibleTo($actor)
            ->joinSub($this->bySubject($from, UsageRecorder::DISCUSSION), 'translate_usage', 'translate_usage.subject_id', '=', 'discussions.id')
            ->select('discussions.*', 'translate_usage.total as translation_requests')
            ->orderByDesc('translate_usage.total')
            ->orderBy('discussions.id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Discussion $discussion) => [
                'id' => $discussion->id,
                'title' => $discussion->title,
                'url' => $this->discussionUrl($discussion),
                'requests' => (int) $discussion->getAttribute('translation_requests'),
            ])
            ->values()
            ->all();
    }

    /**
     * Translations in the cache, including those made before anything was counted.
     *
     * @return array{posts: int, discussions: int, polls: int}
     */
    protected function stored(): array
    {
        return [
            'posts' => $this->db->table('post_translations')->count(),
            'discussions' => $this->db->table('discussion_translations')->count(),
            'polls' => $this->db->table('poll_translations')->count(),
        ];
    }

    protected function bySubject(CarbonImmutable $from, string $type): Builder
    {
        return $this->since($from)
            ->where('subject_type', $type)
            ->where('requests', '>', 0)
            ->groupBy('subject_id')
            ->selectRaw('subject_id, SUM(requests) as total');
    }

    protected function since(CarbonImmutable $from): Builder
    {
        return $this->db->table(UsageRecorder::TABLE)->where('date', '>=', $from->toDateString());
    }

    protected function discussionUrl(Discussion $discussion, ?int $near = null): string
    {
        return $this->url->to('forum')->route('discussion', array_filter([
            'id' => $this->slugs->forResource(Discussion::class)->toSlug($discussion),
            'near' => $near,
        ]));
    }
}
