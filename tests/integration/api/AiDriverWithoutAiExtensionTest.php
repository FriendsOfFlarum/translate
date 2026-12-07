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

use FoF\Translate\Tests\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The state an upgrade leaves a forum in when it used an AI driver but has no flarum-ai enabled.
 */
class AiDriverWithoutAiExtensionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
        $this->setting('fof-translate.driver', 'ai');
    }

    #[Test]
    public function translation_is_not_set_up(): void
    {
        $response = $this->translate('posts', 2, ['locale' => 'en']);

        $this->assertSame(422, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame($this->trans('fof-translate.api.no_driver'), $this->body($response)['errors'][0]['detail']);
    }

    #[Test]
    public function the_forum_offers_no_languages(): void
    {
        $attributes = $this->body($this->send($this->request('GET', '/api', ['authenticatedAs' => 2])))['data']['attributes'];

        $this->assertSame([], $attributes['fof-translate.targetLanguages']);
    }
}
