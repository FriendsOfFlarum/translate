<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Builder;

// The OpenAI, Claude and Ollama drivers are gone: their settings are deleted so no unused API keys stay behind.
return [
    'up' => function (Builder $schema) {
        $db = $schema->getConnection();
        $drivers = ['openai', 'claude', 'ollama'];

        $current = $db->table('settings')->where('key', 'fof-translate.driver')->value('value');

        if (in_array($current, $drivers, true)) {
            $timeout = $db->table('settings')->where('key', "fof-translate.$current.timeout")->value('value');

            if (is_numeric($timeout) && (int) $timeout > 0 && ! $db->table('settings')->where('key', 'fof-translate.ai.timeout')->exists()) {
                $db->table('settings')->insert(['key' => 'fof-translate.ai.timeout', 'value' => (string) (int) $timeout]);
            }

            $db->table('settings')->where('key', 'fof-translate.driver')->update(['value' => 'ai']);
        }

        foreach ($drivers as $driver) {
            // No LIKE wildcards (`%`, `_`) in the prefix, so it matches literally.
            $db->table('settings')->where('key', 'like', "fof-translate.$driver.%")->delete();
        }
    },
    // Purge: flarum/ai keeps the Translate feature's settings and permission grants, which a
    // reinstall would otherwise silently pick up again.
    'down' => function (Builder $schema) {
        $db = $schema->getConnection();
        $feature = 'fof-translate.translate';

        $db->table('group_permission')->where('permission', "ai.feature.$feature")->delete();

        $features = json_decode((string) $db->table('settings')->where('key', 'flarum-ai.features')->value('value'), true);

        if (is_array($features) && array_key_exists($feature, $features)) {
            unset($features[$feature]);
            $db->table('settings')->where('key', 'flarum-ai.features')->update(['value' => json_encode((object) $features)]);
        }
    },
];
