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
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Psr\Log\LoggerInterface;

/**
 * Counts translations per day, subject and language, in `fof_translate_usage`:
 *
 * - `requests`: times a reader chose to translate this subject;
 * - `served`: translations delivered, chosen or brought along by another click. A bulk
 *   lookup's are all counted on its discussion, so it costs one write, not one per post;
 * - `translated`: how many of those the translation service had to make.
 */
class UsageRecorder
{
    public const TABLE = 'fof_translate_usage';

    public const POST = 'post';
    public const DISCUSSION = 'discussion';
    public const POLL = 'poll';

    /** Months of daily counts kept: as far back as the usage report looks. */
    public const KEEP_MONTHS = 12;

    public function __construct(
        protected ConnectionInterface $db,
        protected LoggerInterface $logger,
    ) {
    }

    public function record(string $type, int $id, string $language, bool $requested, int $served, int $translated = 0): void
    {
        $counts = array_filter(['requests' => (int) $requested, 'served' => $served, 'translated' => $translated]);

        if (! $counts) {
            return;
        }

        $grammar = $this->db->table(self::TABLE)->getGrammar();
        $increments = [];

        foreach ($counts as $column => $count) {
            // Qualified: PostgreSQL finds a bare column ambiguous here.
            $increments[$column] = $this->db->raw($grammar->wrap(self::TABLE.'.'.$column).' + '.$count);
        }

        $key = [
            'date' => CarbonImmutable::now('UTC')->toDateString(),
            'subject_type' => $type,
            'subject_id' => $id,
            'language' => $language,
        ];

        try {
            $this->table()->upsert([$key + $counts], array_keys($key), $increments);
        } catch (QueryException $e) {
            // The reader still gets the translation, which may have been paid for.
            $this->logger->error('[fof/translate] Could not count a translation: '.$e->getMessage());
        }
    }

    public function prune(): int
    {
        return $this->table()
            ->where('date', '<', CarbonImmutable::now('UTC')->subMonthsNoOverflow(self::KEEP_MONTHS)->toDateString())
            ->delete();
    }

    protected function table(): Builder
    {
        return $this->db->table(self::TABLE);
    }
}
