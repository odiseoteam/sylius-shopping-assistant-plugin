<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class ShopCartExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_sylius_shopping_assistant_cart_count', [ShopCartRuntime::class, 'itemCount']),
        ];
    }
}
