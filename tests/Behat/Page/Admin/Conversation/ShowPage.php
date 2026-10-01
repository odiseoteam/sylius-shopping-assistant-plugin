<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Conversation;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

final class ShowPage extends SymfonyPage implements ShowPageInterface
{
    public function getRouteName(): string
    {
        return 'odiseo_shopping_assistant_admin_conversation_show';
    }

    public function getTranscript(): string
    {
        return $this->getElement('transcript')->getText();
    }

    public function getDetails(): string
    {
        return $this->getElement('details')->getText();
    }

    /** @return array<mixed> */
    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'transcript' => '.col-lg-8, .page-body',
            'details' => '.page-body',
        ]);
    }
}
