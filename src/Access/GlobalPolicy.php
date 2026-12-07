<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Access;

use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;
use FoF\Translate\Driver\DriverManager;
use FoF\Translate\Driver\RestrictsActors;

class GlobalPolicy extends AbstractPolicy
{
    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected DriverManager $drivers,
    ) {
    }

    public function can(User $actor, string $ability): ?string
    {
        // The AI driver also needs flarum/ai's permission for the feature. An unconfigured
        // driver is left to the endpoint, which answers that translation is not set up.
        if ($ability === 'fof-translate.translate') {
            $name = $this->drivers->currentName();

            if ($name === null || ! is_subclass_of($this->drivers->registered()[$name], RestrictsActors::class)) {
                return null;
            }

            $driver = $this->drivers->current();

            if ($driver instanceof RestrictsActors && ! $driver->allows($actor)) {
                return $this->deny();
            }

            return null;
        }

        // translate-all-enabled (default on, as in 1.x) extends "any language" to everyone who may translate.
        if ($ability === 'fof-translate.translateAnyLanguage'
            && (bool) $this->settings->get('fof-translate.translate-all-enabled', true)
            && $actor->hasPermission('fof-translate.translate')) {
            return $this->allow();
        }

        return null;
    }
}
