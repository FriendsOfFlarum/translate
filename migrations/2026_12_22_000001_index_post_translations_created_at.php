<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

// flarum/statistics counts post translations by their creation date.
return [
    'up' => function (Builder $schema) {
        if (! $schema->hasIndex('post_translations', ['created_at'])) {
            $schema->table('post_translations', function (Blueprint $table) {
                $table->index('created_at');
            });
        }
    },
    'down' => function (Builder $schema) {
        // By its real name: an index that was already there need not carry the conventional one.
        foreach ($schema->getIndexes('post_translations') as $index) {
            if ($index['columns'] === ['created_at']) {
                $schema->table('post_translations', function (Blueprint $table) use ($index) {
                    $table->dropIndex($index['name']);
                });
            }
        }
    },
];
