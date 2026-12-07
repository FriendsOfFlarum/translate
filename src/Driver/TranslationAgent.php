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

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * One translation exchange. The admin's model, temperature and longest reply for the
 * feature replace this agent's own.
 */
class TranslationAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /** Room for a long post, still a reply providers return without streaming. */
    public const MAX_TOKENS = 16000;

    public function __construct(
        protected string $instructions,
        protected bool $batch,
    ) {
    }

    public function instructions(): string
    {
        return $this->instructions;
    }

    public function maxTokens(): int
    {
        return self::MAX_TOKENS;
    }

    public function schema(JsonSchema $schema): array
    {
        $translation = $this->batch
            ? $schema->array()
                ->items($schema->string())
                ->description('One translated string per input string, in input order, with every placeholder token copied unchanged.')
            : $schema->string()
                ->description('The translated text, with every placeholder token copied unchanged.');

        return [
            ($this->batch ? 'translations' : 'translation') => $translation->required(),
            'source_language' => $schema->string()
                ->nullable()
                ->description('Lower-case ISO 639-1 code of the original text\'s language, or null if unknown.')
                ->required(),
        ];
    }
}
