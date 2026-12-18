<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Context\Ui\Admin;

use Behat\Behat\Context\Context;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Behat\Service\SharedStorageInterface;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Conversation\IndexPageInterface;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Conversation\ShowPageInterface;
use Webmozart\Assert\Assert;

final class ManagingConversationsContext implements Context
{
    public function __construct(
        private readonly SharedStorageInterface $sharedStorage,
        private readonly IndexPageInterface $indexPage,
        private readonly ShowPageInterface $showPage,
    ) {
    }

    /**
     * @When I browse conversations
     */
    public function iBrowseConversations(): void
    {
        $this->indexPage->open();
    }

    /**
     * @When I filter them by stage :stage
     */
    public function iFilterThemByStage(string $stage): void
    {
        $this->indexPage->filterByStage($stage);
    }

    /**
     * @When I delete the conversation that started with :message
     */
    public function iDeleteTheConversationThatStartedWith(string $message): void
    {
        $this->indexPage->deleteResourceOnPage(['firstMessage' => $message]);
    }

    /**
     * @When I check the conversations that started with :first and :second
     */
    public function iCheckTheConversationsThatStartedWith(string $first, string $second): void
    {
        $this->indexPage->checkResourceOnPage(['firstMessage' => $first]);
        $this->indexPage->checkResourceOnPage(['firstMessage' => $second]);
    }

    /**
     * @When I delete them
     */
    public function iDeleteThem(): void
    {
        $this->indexPage->bulkDelete();
    }

    /**
     * @When I view that conversation
     */
    public function iViewThatConversation(): void
    {
        $conversation = $this->sharedStorage->get('conversation');
        Assert::isInstanceOf($conversation, AgentConversationInterface::class);

        $this->showPage->open(['id' => $conversation->getId()]);
    }

    /**
     * @Then I should see :count conversation(s) in the list
     */
    public function iShouldSeeConversationsInTheList(int $count): void
    {
        Assert::same($this->indexPage->countItems(), $count);
    }

    /**
     * @Then I should see a conversation that started with :message
     */
    public function iShouldSeeAConversationThatStartedWith(string $message): void
    {
        Assert::true($this->indexPage->isSingleResourceOnPage(['firstMessage' => $message]));
    }

    /**
     * @Then I should not see a conversation that started with :message
     */
    public function iShouldNotSeeAConversationThatStartedWith(string $message): void
    {
        Assert::false($this->indexPage->isSingleResourceOnPage(['firstMessage' => $message]));
    }

    /**
     * @Then I should see :text in the transcript
     */
    public function iShouldSeeInTheTranscript(string $text): void
    {
        Assert::contains($this->showPage->getTranscript(), $text);
    }

    /**
     * @Then it should be from a guest
     */
    public function itShouldBeFromAGuest(): void
    {
        Assert::contains($this->showPage->getDetails(), 'Guest');
    }

    /**
     * @Then the :section menu should link to :first and :second
     */
    public function theMenuShouldLinkTo(string $section, string $first, string $second): void
    {
        Assert::true($this->indexPage->hasMenuItem($section));
        Assert::true($this->indexPage->hasMenuItem($first));
        Assert::true($this->indexPage->hasMenuItem($second));
    }
}
