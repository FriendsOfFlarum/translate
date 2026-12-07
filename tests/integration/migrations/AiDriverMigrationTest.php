<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Tests\integration\migrations;

use FoF\Translate\Tests\integration\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AiDriverMigrationTest extends TestCase
{
    protected const MIGRATION = __DIR__.'/../../../migrations/2026_12_03_000000_move_ai_drivers_to_flarum_ai.php';

    /**
     * @param array<string, string> $settings
     */
    protected function migrateWith(array $settings): array
    {
        $db = $this->database();
        $db->table('settings')->where('key', 'like', 'fof-translate.%')->delete();

        foreach ($settings as $key => $value) {
            $db->table('settings')->insert(['key' => $key, 'value' => $value]);
        }

        $migration = require self::MIGRATION;
        $migration['up']($db->getSchemaBuilder());

        $result = $db->table('settings')->where('key', 'like', 'fof-translate.%')->pluck('value', 'key')->all();
        ksort($result);

        return $result;
    }

    public static function aiDrivers(): array
    {
        return [['openai'], ['claude'], ['ollama']];
    }

    #[Test]
    #[DataProvider('aiDrivers')]
    public function an_ai_driver_becomes_the_flarum_ai_driver_and_its_settings_go(string $driver): void
    {
        $this->assertSame([
            'fof-translate.ai.en_variant' => 'en-US',
            'fof-translate.ai.timeout' => '90',
            'fof-translate.driver' => 'ai',
            'fof-translate.glossary' => '["Flarum"]',
        ], $this->migrateWith([
            'fof-translate.driver' => $driver,
            "fof-translate.$driver.api_key" => 'secret',
            "fof-translate.$driver.model" => 'some-model',
            "fof-translate.$driver.timeout" => '90',
            'fof-translate.ai.en_variant' => 'en-US',
            'fof-translate.glossary' => '["Flarum"]',
        ]));
    }

    #[Test]
    public function an_existing_ai_timeout_is_kept(): void
    {
        $settings = $this->migrateWith([
            'fof-translate.driver' => 'ollama',
            'fof-translate.ollama.timeout' => '120',
            'fof-translate.ai.timeout' => '30',
        ]);

        $this->assertSame('30', $settings['fof-translate.ai.timeout']);
    }

    #[Test]
    public function another_driver_is_kept_and_unused_ai_driver_settings_go(): void
    {
        $this->assertSame([
            'fof-translate.deepl.api_key' => 'deepl-secret',
            'fof-translate.driver' => 'deepl',
        ], $this->migrateWith([
            'fof-translate.driver' => 'deepl',
            'fof-translate.deepl.api_key' => 'deepl-secret',
            'fof-translate.openai.api_key' => 'left-over',
            'fof-translate.claude.model' => 'claude-opus-5-5',
        ]));
    }

    #[Test]
    public function purge_removes_the_translate_features_ai_settings_and_grants_only(): void
    {
        $db = $this->database();
        $db->table('settings')->updateOrInsert(['key' => 'flarum-ai.features'], ['value' => json_encode([
            'fof-translate.translate' => ['enabled' => true],
            'acme.other' => ['enabled' => true],
        ])]);
        $db->table('group_permission')->insert([
            ['group_id' => 3, 'permission' => 'ai.feature.fof-translate.translate'],
            ['group_id' => 3, 'permission' => 'ai.feature.acme.other'],
        ]);

        $migration = require self::MIGRATION;
        $migration['down']($db->getSchemaBuilder());

        $this->assertSame(['acme.other' => ['enabled' => true]], json_decode($db->table('settings')->where('key', 'flarum-ai.features')->value('value'), true));
        $this->assertSame(['ai.feature.acme.other'], $db->table('group_permission')->where('permission', 'like', 'ai.feature.%')->pluck('permission')->all());
    }
}
