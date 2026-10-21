<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

/**
 * The models and efforts a channel can pick in the admin, each model with its platform. Each one
 * has a price in the core, so the agent can start with it.
 */
final class ModelChoices
{
    public const MODELS = [
        'claude-haiku-5-5' => ['platform' => 'anthropic', 'label' => 'Claude Haiku 5.5'],
        'claude-sonnet-5' => ['platform' => 'anthropic', 'label' => 'Claude Sonnet 5'],
        'claude-sonnet-5-5' => ['platform' => 'anthropic', 'label' => 'Claude Sonnet 5.5'],
        'gpt-5.6-luna' => ['platform' => 'openai', 'label' => 'OpenAI Luna'],
    ];

    /** Without thinking the reply comes out worse on every model, so off is not offered. */
    public const EFFORTS = ['low', 'medium', 'high'];

    public static function platformOf(string $model): ?string
    {
        return self::MODELS[$model]['platform'] ?? null;
    }

    /** @return list<string> the models, for the validation */
    public static function models(): array
    {
        return array_keys(self::MODELS);
    }
}
