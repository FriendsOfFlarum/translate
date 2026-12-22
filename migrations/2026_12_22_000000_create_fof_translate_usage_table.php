<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

// Daily counters, never who asked. The key leads with the date because every report reads
// a range of days; no foreign keys, as a subject can be a post, a discussion or a poll.
return Migration::createTableIfNotExists(
    'fof_translate_usage',
    function (Blueprint $table) {
        $table->date('date');
        $table->string('subject_type', 20);
        $table->unsignedInteger('subject_id');
        $table->string('language', 10);
        $table->unsignedInteger('requests')->default(0);
        $table->unsignedInteger('served')->default(0);
        $table->unsignedInteger('translated')->default(0);

        $table->primary(['date', 'subject_type', 'subject_id', 'language']);
    }
);
