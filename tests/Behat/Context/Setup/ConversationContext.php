<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Doctrine\ORM\EntityManagerInterface;
use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItem;
use Sylius\Behat\Service\SharedStorageInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Modifier\OrderModifierInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Provider\ScriptedModelProvider;
use Webmozart\Assert\Assert;

final class ConversationContext implements Context
{
    /**
     * @param FactoryInterface<AgentConversationInterface> $conversationFactory
     * @param FactoryInterface<AgentMessageInterface> $messageFactory
     * @param FactoryInterface<OrderInterface> $orderFactory
     * @param FactoryInterface<OrderItemInterface> $orderItemFactory
     */
    public function __construct(
        private readonly SharedStorageInterface $sharedStorage,
        private readonly FactoryInterface $conversationFactory,
        private readonly FactoryInterface $messageFactory,
        private readonly FactoryInterface $orderFactory,
        private readonly FactoryInterface $orderItemFactory,
        private readonly OrderItemQuantityModifierInterface $quantityModifier,
        private readonly OrderModifierInterface $orderModifier,
        private readonly EntityManagerInterface $entityManager,
    ) {
        ScriptedModelProvider::reset();
    }

    /**
     * @Given a visitor asked the assistant :question
     * @Given another visitor asked the assistant :question
     */
    public function aVisitorAsked(string $question): void
    {
        $this->conversation([['user', $question]]);
    }

    /**
     * @Given a visitor asked the assistant :question and it answered :answer
     */
    public function aVisitorAskedAndItAnswered(string $question, string $answer): void
    {
        $this->conversation([['user', $question], ['assistant', $answer]]);
    }

    /**
     * @Given a visitor asked the assistant :question and it added :product to the cart
     */
    public function aVisitorAskedAndItAddedToTheCart(string $question, ProductInterface $product): void
    {
        $conversation = $this->conversation([['user', $question]]);
        $conversation->setOrder($this->cartWith($product));
        $this->entityManager->flush();
    }

    /**
     * @Given a visitor asked the assistant :question, it added :product to the cart and the order awaits payment
     * @Given another visitor asked the assistant :question, it added :product to the cart and the order awaits payment
     */
    public function aVisitorAskedAndTheOrderAwaitsPayment(string $question, ProductInterface $product): void
    {
        $conversation = $this->conversation([['user', $question]]);
        $order = $this->cartWith($product);
        $item = $order->getItems()->first();
        Assert::isInstanceOf($item, OrderItemInterface::class);

        $attributed = new AgentOrderItem();
        $attributed->setConversation($conversation);
        $attributed->setOrderItem($item);
        $attributed->setUnits($item->getQuantity());
        $attributed->setCreatedAt(new \DateTimeImmutable());
        $attributed->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($attributed);

        $order->setNumber(bin2hex(random_bytes(4)));
        $order->setCheckoutState(OrderCheckoutStates::STATE_COMPLETED);
        $order->setCheckoutCompletedAt(new \DateTime());
        $order->setState(OrderInterface::STATE_NEW);
        $order->setPaymentState(OrderPaymentStates::STATE_AWAITING_PAYMENT);
        $this->entityManager->flush();
    }

    /**
     * @Given the assistant will show :product and answer :answer
     */
    public function theAssistantWillShow(ProductInterface $product, string $answer): void
    {
        $code = (string) $product->getCode();
        ScriptedModelProvider::queue(
            FakeProvider::toolCall('get_product_details', ['product_id' => $code], 'tu-1'),
            FakeProvider::toolCall('present_products', ['picks' => [['product_id' => $code, 'reason' => 'A good fit.']]], 'tu-2'),
            FakeProvider::text($answer),
        );
    }

    /**
     * @Given the assistant is unavailable
     */
    public function theAssistantIsUnavailable(): void
    {
        ScriptedModelProvider::reset();
    }

    /** @param list<array{string, string}> $lines */
    private function conversation(array $lines): AgentConversationInterface
    {
        $conversation = $this->conversationFactory->createNew();
        $conversation->setSessionId(bin2hex(random_bytes(16)));
        $conversation->setPrincipalId('guest-' . bin2hex(random_bytes(9)));
        $channel = $this->sharedStorage->has('channel') ? $this->sharedStorage->get('channel') : null;
        $conversation->setChannel($channel instanceof ChannelInterface ? $channel : null);
        $this->entityManager->persist($conversation);

        foreach ($lines as $position => [$role, $text]) {
            $message = $this->messageFactory->createNew();
            $message->setConversation($conversation);
            $message->setPosition($position);
            $message->setRole($role);
            $message->setText($text);
            $message->setPayload(['role' => $role, 'content' => [['type' => 'text', 'text' => $text]]]);
            $this->entityManager->persist($message);
        }

        $this->entityManager->flush();
        $this->sharedStorage->set('conversation', $conversation);

        return $conversation;
    }

    private function cartWith(ProductInterface $product): OrderInterface
    {
        $channel = $this->sharedStorage->get('channel');
        Assert::isInstanceOf($channel, ChannelInterface::class);
        $variant = $product->getEnabledVariants()->first();
        Assert::isInstanceOf($variant, ProductVariantInterface::class);

        $cart = $this->orderFactory->createNew();
        $cart->setChannel($channel);
        $cart->setCurrencyCode((string) $channel->getBaseCurrency()?->getCode());
        $cart->setLocaleCode((string) $channel->getDefaultLocale()?->getCode());

        $item = $this->orderItemFactory->createNew();
        $item->setVariant($variant);
        $this->quantityModifier->modify($item, 1);
        $this->orderModifier->addToOrder($cart, $item);
        $this->entityManager->persist($cart);

        return $cart;
    }
}
