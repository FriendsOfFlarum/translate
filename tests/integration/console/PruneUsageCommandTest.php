<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Tests\integration\console;

use Carbon\CarbonImmutable;
use Flarum\Testing\integration\ConsoleTestCase;
use FoF\Translate\Usage\UsageRecorder;
use PHPUnit\Framework\Attributes\Test;

class PruneUsageCommandTest extends ConsoleTestCase
{
    #[Test]
    public function counts_older_than_a_year_are_deleted(): void
    {
        $this->extension('fof-translate');

        $limit = CarbonImmutable::now('UTC')->subMonthsNoOverflow(12);
        $row = fn (CarbonImmutable $date) => ['date' => $date->toDateString(), 'subject_type' => 'post', 'subject_id' => 1, 'language' => 'en', 'requests' => 1];

        $this->prepareDatabase([UsageRecorder::TABLE => [$row($limit->subDay()), $row($limit)]]);

        $this->assertStringContainsString('Deleted 1 ', $this->runCommand(['command' => 'fof:translate:prune-usage']));
        $this->assertSame([$limit->toDateString()], $this->database()->table(UsageRecorder::TABLE)->pluck('date')->all());
    }
}
