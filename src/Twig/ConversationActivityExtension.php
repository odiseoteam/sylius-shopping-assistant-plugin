<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class ConversationActivityExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_sylius_shopping_assistant_conversation_activity', [ConversationActivityRuntime::class, 'activity']),
        ];
    }
}
