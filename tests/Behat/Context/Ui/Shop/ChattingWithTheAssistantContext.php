<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Context\Ui\Shop;

use Behat\Behat\Context\Context;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use Sylius\Behat\Page\Shop\Account\LoginPageInterface;
use Sylius\Behat\Page\Shop\HomePageInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Symfony\Component\Routing\RouterInterface;
use Webmozart\Assert\Assert;

/** The widget in a real browser: it streams the scripted turn and renders its cards. */
final class ChattingWithTheAssistantContext implements Context
{
    private const TIMEOUT_SECONDS = 10;

    public function __construct(
        private readonly Session $session,
        private readonly HomePageInterface $homePage,
        private readonly RouterInterface $router,
        private readonly LoginPageInterface $loginPage,
    ) {
    }

    /**
     * @When I open the shopping assistant
     */
    public function iOpenTheShoppingAssistant(): void
    {
        $this->homePage->open();
        $launcher = $this->waitFor('.agent-widget__launcher');
        if ('true' !== $launcher->getAttribute('aria-expanded')) {
            $launcher->click();
        }
    }

    /**
     * @When I ask :question
     */
    public function iAsk(string $question): void
    {
        $this->waitFor('[data-agent-chat-target="input"]')->setValue($question);
        $this->waitFor('[data-agent-chat-target="submit"]')->click();
    }

    /**
     * @When I add :product from its card
     */
    public function iAddFromItsCard(ProductInterface $product): void
    {
        $this->cardFor($product)->find('css', '.agent-product__add')?->click();
    }

    /**
     * @When I go back to the homepage
     */
    public function iGoBackToTheHomepage(): void
    {
        $this->homePage->open();
        $this->waitFor('.agent-widget__thread');
    }

    /**
     * @When I close the shopping assistant
     */
    public function iCloseTheShoppingAssistant(): void
    {
        $this->waitFor('.agent-widget__icon[data-action="agent-chat#toggle"]')->click();
        $this->spin(fn (): bool => 'true' !== $this->waitFor('.agent-widget__launcher')->getAttribute('aria-expanded'), 'The assistant never closed.');
    }

    /**
     * @When I start a new conversation
     */
    public function iStartANewConversation(): void
    {
        $button = $this->waitFor('[data-agent-chat-target="newChat"]');
        // Disabled while the turn finishes.
        $this->spin(static fn (): bool => !$button->hasAttribute('disabled'), 'The new conversation button stayed disabled.');
        $button->click();
    }

    /**
     * @When I sign in as :email with :password
     */
    public function iSignInAs(string $email, string $password): void
    {
        $this->loginPage->open();
        $this->loginPage->specifyUsername($email);
        $this->loginPage->specifyPassword($password);
        $this->loginPage->logIn();
    }

    /**
     * @When I visit the homepage
     */
    public function iVisitTheHomepage(): void
    {
        $this->homePage->open();
    }

    /**
     * @Then I should see :text in the conversation
     */
    public function iShouldSeeInTheConversation(string $text): void
    {
        $this->spin(fn (): bool => str_contains($this->waitFor('.agent-widget__thread')->getText(), $text), sprintf('"%s" never showed up in the conversation.', $text));
    }

    /**
     * @Then I should not see :text in the conversation
     */
    public function iShouldNotSeeInTheConversation(string $text): void
    {
        $this->spin(fn (): bool => !str_contains($this->waitFor('.agent-widget__thread')->getText(), $text), sprintf('"%s" stayed in the conversation.', $text));
    }

    /**
     * @Then I should see the welcome
     */
    public function iShouldSeeTheWelcome(): void
    {
        $this->waitFor('[data-agent-chat-target="welcome"]');
    }

    /**
     * @Then I should not see the shopping assistant
     */
    public function iShouldNotSeeTheShoppingAssistant(): void
    {
        Assert::null($this->session->getPage()->find('css', '[data-controller~="agent-chat"]'));
    }

    /**
     * @Then I should see a product card for :product
     */
    public function iShouldSeeAProductCardFor(ProductInterface $product): void
    {
        $this->cardFor($product);
    }

    /**
     * @Then the card for :product should say it was added
     */
    public function theCardShouldSayItWasAdded(ProductInterface $product): void
    {
        $this->spin(
            fn (): bool => 'done' === $this->cardFor($product)->find('css', '.agent-product__add')?->getAttribute('data-phase'),
            'The card never confirmed the add.',
        );
    }

    /**
     * @Then my cart should contain :product
     */
    public function myCartShouldContain(ProductInterface $product): void
    {
        $this->session->visit($this->router->generate('sylius_shop_cart_summary', ['_locale' => 'en_US']));

        Assert::contains($this->session->getPage()->getText(), (string) $product->getName());
    }

    /**
     * @Then I should see an error I can retry
     */
    public function iShouldSeeAnErrorICanRetry(): void
    {
        $this->waitFor('.agent-error .agent-error__retry');
    }

    private function cardFor(ProductInterface $product): NodeElement
    {
        $card = null;
        $this->spin(function () use ($product, &$card): bool {
            foreach ($this->session->getPage()->findAll('css', '.agent-product') as $candidate) {
                if (str_contains($candidate->getText(), (string) $product->getName())) {
                    $card = $candidate;

                    return true;
                }
            }

            return false;
        }, sprintf('No card for "%s".', $product->getName()));
        Assert::isInstanceOf($card, NodeElement::class);

        return $card;
    }

    private function waitFor(string $selector): NodeElement
    {
        $element = null;
        $this->spin(function () use ($selector, &$element): bool {
            $element = $this->session->getPage()->find('css', $selector);

            return null !== $element && $element->isVisible();
        }, sprintf('"%s" never appeared.', $selector));
        Assert::isInstanceOf($element, NodeElement::class);

        return $element;
    }

    private function spin(callable $condition, string $failure): void
    {
        $deadline = microtime(true) + self::TIMEOUT_SECONDS;
        do {
            if ($condition()) {
                return;
            }
            usleep(200_000);
        } while (microtime(true) < $deadline);

        throw new \RuntimeException($failure);
    }
}
