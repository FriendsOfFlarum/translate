<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Console;

use FoF\Translate\Usage\UsageRecorder;
use Illuminate\Console\Command;

class PruneUsageCommand extends Command
{
    protected $signature = 'fof:translate:prune-usage';

    protected $description = 'Delete translation usage counts older than 12 months';

    public function handle(UsageRecorder $usage): int
    {
        $this->info("Deleted {$usage->prune()} translation usage counts.");

        return self::SUCCESS;
    }
}
