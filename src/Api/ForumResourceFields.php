<?php

/*
 * This file is part of fof/translate.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Translate\Api;

use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Locale\LocaleManager;
use FoF\Translate\Translation\TargetLanguages;
use Illuminate\Support\Arr;

/**
 * Actor-level flags. The forum resource is serialized once per request, so each is
 * computed once; target languages come from the cache, never from the provider.
 */
class ForumResourceFields
{
    public function __construct(
        protected TargetLanguages $targets,
        protected LocaleManager $locales,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('fof-translate.canTranslate')
                ->get(fn ($forum, Context $context) => $context->getActor()->can('fof-translate.translate')),
            Schema\Arr::make('fof-translate.targetLanguages')
                ->get(fn ($forum, Context $context) => $this->targets->forActor($context->getActor(), $context->request->getAttribute('locale'))),
            Schema\Arr::make('fof-translate.browserLanguages')
                ->get(fn ($forum, Context $context) => $this->hasChosenLocale($context) ? [] : $this->targets->forBrowser($context->getActor())),
            Schema\Boolean::make('fof-translate.canRefresh')
                ->get(fn ($forum, Context $context) => $context->getActor()->can('fof-translate.refresh')),
        ];
    }

    /**
     * Whether the reader picked a forum language themselves, which then outranks their
     * browser's. Reads the same sources as core's SetLocale middleware.
     */
    protected function hasChosenLocale(Context $context): bool
    {
        $actor = $context->getActor();

        $locale = $actor->isGuest()
            ? Arr::get($context->request->getCookieParams(), 'locale')
            : $actor->getPreference('locale');

        return is_string($locale) && $this->locales->hasLocale($locale);
    }
}
