<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller\Shop;

use Odiseo\SyliusShoppingAssistantPlugin\Showcase\ShowcaseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

/** Showcase of the assistant's cards. Dev only; without a fixture there is no page. */
final class ShowcaseController
{
    public function __construct(
        private readonly ShowcaseBuilder $showcase,
        private readonly Environment $twig,
        private readonly string $template,
    ) {
    }

    public function show(): Response
    {
        if (!$this->showcase->isConfigured()) {
            throw new NotFoundHttpException('No showcase fixture is configured.');
        }

        return new Response($this->twig->render($this->template, ['showcase' => $this->showcase->build()]));
    }
}
