<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Translation;

use Flarum\Locale\LocaleManager;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use FoF\Translate\Driver\DriverManager;

/**
 * Which languages an actor may translate into: forum locales the current driver
 * supports and, when the admin allows it, the reader's browser language. On page loads
 * this is a cache read (see DriverManager): until a translate request has resolved the
 * provider's list (or while listing fails), every forum locale and CommonLanguages are
 * offered. The translate endpoint passes $resolve to validate against the real list.
 * Stateless on purpose (it is shared across requests, FND-124).
 */
class TargetLanguages
{
    public const OFFER_FORUM = 'forum';
    public const OFFER_BROWSER = 'browser';

    public function __construct(
        protected DriverManager $drivers,
        protected LocaleManager $locales,
        protected SettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * Forum locale codes (as keyed by the LocaleManager) the driver can target.
     *
     * @return list<string>
     */
    public function all(bool $resolve = false): array
    {
        return $this->supportedLocales($this->drivers->targetLanguages($resolve));
    }

    /**
     * @param list<string>|null $targets the driver's languages, null when unknown
     * @return list<string>
     */
    protected function supportedLocales(?array $targets): array
    {
        if ($targets === []) {
            return [];
        }

        $locales = array_map('strval', array_keys($this->locales->getLocales()));

        // Unknown yet (or listing failed): offer the forum locales unvalidated.
        if ($targets === null) {
            return $locales;
        }

        $supported = array_flip($targets);

        return array_values(array_filter(
            $locales,
            fn (string $locale) => isset($supported[strtolower($locale)]) || isset($supported[static::primary($locale)])
        ));
    }

    /**
     * @return list<string>
     */
    public function forActor(User $actor, ?string $currentLocale, bool $resolve = false): array
    {
        if (! $actor->can('fof-translate.translate')) {
            return [];
        }

        $all = $this->all($resolve);

        if ($actor->can('fof-translate.translateAnyLanguage')) {
            return $all;
        }

        $currentLocale ??= $this->locales->getLocale();

        return in_array($currentLocale, $all, true) ? [$currentLocale] : [];
    }

    /**
     * What a reader's browser language may be matched against: every supported forum locale,
     * then the driver's languages no forum locale covers. Empty unless the admin allows it.
     *
     * @return list<string>
     */
    public function forBrowser(User $actor, bool $resolve = false): array
    {
        if ($this->settings->get('fof-translate.offered-languages') !== self::OFFER_BROWSER || ! $actor->can('fof-translate.translate')) {
            return [];
        }

        $targets = $this->drivers->targetLanguages($resolve);
        $covered = array_map(static::primary(...), array_map('strval', array_keys($this->locales->getLocales())));

        $others = array_filter(
            array_unique(array_map(static::primary(...), $targets ?? array_keys(CommonLanguages::NAMES))),
            fn (string $code) => preg_match('/^[a-z]{2}$/', $code) && ! in_array($code, $covered, true)
        );

        return [...$this->supportedLocales($targets), ...array_values($others)];
    }

    /**
     * The browser language is the client's claim, so any language it could be is accepted.
     */
    public function allows(User $actor, ?string $currentLocale, string $locale, bool $resolve = false): bool
    {
        return in_array($locale, $this->forActor($actor, $currentLocale, $resolve), true)
            || in_array($locale, $this->forBrowser($actor, $resolve), true);
    }

    /**
     * Lower-case ISO 639-1 primary subtag of a locale code ("pt-BR" => "pt").
     */
    public static function primary(string $locale): string
    {
        return strtolower((string) preg_split('/[-_]/', $locale)[0]);
    }
}
