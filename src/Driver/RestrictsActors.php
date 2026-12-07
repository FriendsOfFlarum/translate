<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Driver;

use Flarum\User\User;

/**
 * A driver with its own say over who may translate, on top of the `fof-translate.translate`
 * permission. Checked on every `fof-translate.translate` ability check, so it must be cheap.
 */
interface RestrictsActors extends TranslationDriver
{
    public function allows(User $actor): bool;
}
