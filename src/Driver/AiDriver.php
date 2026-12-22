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

use Flarum\Ai\Ai;
use Flarum\Ai\ContentFilter;
use Flarum\Ai\Exception\UnavailableException;
use Flarum\Ai\Features\FeatureCall;
use Flarum\Locale\LocaleManager;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\Exception\PermissionDeniedException;
use Flarum\User\User;
use FoF\Translate\Translation\CommonLanguages;
use InvalidArgumentException;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

/**
 * Translates through flarum/ai: the admin picks the connection, model and limits for the
 * `fof-translate.translate` feature on the AI page. Only registered while flarum-ai is enabled.
 */
class AiDriver implements BatchTranslationDriver, UncachedStatus, RestrictsActors
{
    public const FEATURE = 'fof-translate.translate';
    public const DEFAULT_TIMEOUT = 60;

    public function __construct(
        protected Ai $ai,
        protected SettingsRepositoryInterface $settings,
        protected LocaleManager $locales,
        protected AiPromptBuilder $prompts,
    ) {
    }

    public static function name(): string
    {
        return 'ai';
    }

    /**
     * The feature is on and has a connection, whoever the call is for.
     */
    public function isConfigured(): bool
    {
        return $this->ai->feature(self::FEATURE)->asSystem()->available();
    }

    public function allows(User $actor): bool
    {
        return $this->ai->feature(self::FEATURE)->as($actor)->available();
    }

    public function settingsFields(): array
    {
        return [
            'en_variant' => ['type' => 'select', 'required' => false, 'options' => ['en-GB', 'en-US']],
            'de_variant' => ['type' => 'select', 'required' => false, 'options' => ['casual', 'swiss']],
            'timeout' => ['type' => 'number', 'required' => false],
        ];
    }

    public function translate(TranslationRequest $request): TranslationResult
    {
        $raw = $this->complete(
            $request->actor,
            new TranslationAgent($this->prompts->systemPrompt($request), batch: false),
            $this->prompts->userMessage($request),
        );

        return $this->prompts->parseResponse($raw, $request, 'AI');
    }

    public function translateBatch(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $requests = array_values($requests);
        $actor = $requests[0]->actor;

        foreach ($requests as $request) {
            if ($request->actor !== $actor) {
                throw new InvalidArgumentException('Every request in a batch must be for the same actor: the call is authorised and counted for one.');
            }
        }

        $raw = $this->complete(
            $actor,
            new TranslationAgent($this->prompts->batchSystemPrompt($requests), batch: true),
            $this->prompts->batchUserMessage($requests),
        );

        return $this->prompts->parseBatchResponse($raw, $requests, 'AI');
    }

    /**
     * A model has no list to ask for: the common languages, plus whatever the forum has a language pack for.
     *
     * @return list<string>
     */
    public function targetLanguages(): array
    {
        $codes = array_fill_keys(array_keys(CommonLanguages::NAMES), true);

        foreach (array_keys($this->locales->getLocales()) as $locale) {
            $code = strtolower(preg_split('/[-_]/', (string) $locale)[0]);

            if (preg_match('/^[a-z]{2}$/', $code)) {
                $codes[$code] = true;
            }
        }

        return array_keys($codes);
    }

    /**
     * The reply as JSON text, for AiPromptBuilder to parse.
     *
     * flarum/ai's own exceptions (feature off, no connection, a token limit used up) and a
     * missing permission are left to reach the client: they are about this call or this
     * reader, not the content, so they must not mark the content as failed for everyone.
     *
     * @throws TranslationFailedException on a provider error, a filtered reply or a cut-off reply
     */
    protected function complete(?User $actor, TranslationAgent $agent, string $user): string
    {
        try {
            $response = $this->call($actor)->prompt($agent, $user, [], $this->timeout());
        } catch (UnavailableException|PermissionDeniedException $e) {
            throw $e;
        } catch (Throwable $e) {
            // Not the provider's message: it can quote a connection's key, which this extension can't redact.
            throw new TranslationFailedException('AI request failed: '.$e::class.$this->status($e), 0, $e);
        }

        if (ContentFilter::applied($response)) {
            throw new TranslationFailedException('A content filter stopped the translation.');
        }

        if ($response->steps->last()?->finishReason === FinishReason::Length) {
            throw new TranslationFailedException('The reply was cut off at the longest reply allowed.');
        }

        if ($response instanceof StructuredAgentResponse && $response->structured !== []) {
            return (string) json_encode($response->structured);
        }

        return $response->text;
    }

    /**
     * Calls without an actor (console commands, scripts) are the forum's own.
     */
    protected function call(?User $actor): FeatureCall
    {
        $feature = $this->ai->feature(self::FEATURE);

        return $actor === null ? $feature->asSystem() : $feature->as($actor);
    }

    protected function status(Throwable $e): string
    {
        $code = $e->getCode();

        return is_int($code) && $code >= 400 && $code < 600 ? " (HTTP $code)" : '';
    }

    protected function timeout(): int
    {
        $value = $this->settings->get('fof-translate.ai.timeout');

        if (! is_numeric($value) || (int) $value <= 0) {
            return self::DEFAULT_TIMEOUT;
        }

        return max(5, min(600, (int) $value));
    }
}
