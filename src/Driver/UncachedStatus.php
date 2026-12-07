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

/**
 * A driver configured outside its own `fof-translate.{name}.*` settings, so DriverManager
 * never caches its status. isConfigured() and targetLanguages() must be cheap and offline.
 */
interface UncachedStatus extends TranslationDriver
{
}
