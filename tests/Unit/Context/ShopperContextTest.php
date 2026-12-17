<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Context;

use Odiseo\SyliusShoppingAssistantPlugin\Context\ShopperContext;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Customer;
use Sylius\Component\Customer\Context\CustomerContextInterface;
use Sylius\Component\Customer\Model\CustomerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class ShopperContextTest extends TestCase
{
    public function testChannelPrincipalWinsAndIsGuest(): void
    {
        $context = new ShopperContext(self::signedIn(), self::stack(['_shopping_assistant.channel_principal' => 'chat-acc-AR.u1']));

        self::assertSame('chat-acc-AR.u1', $context->principalId());
        self::assertTrue($context->isGuest());
        self::assertNull($context->customer());
    }

    public function testCustomerPrincipalWithoutChannel(): void
    {
        $context = new ShopperContext(self::signedIn(), self::stack([]));

        self::assertSame('customer-7', $context->principalId());
        self::assertFalse($context->isGuest());
    }

    private static function signedIn(): CustomerContextInterface
    {
        $customer = new class() extends Customer {
            public function getId(): int
            {
                return 7;
            }
        };

        return new class($customer) implements CustomerContextInterface {
            public function __construct(private readonly CustomerInterface $customer)
            {
            }

            public function getCustomer(): CustomerInterface
            {
                return $this->customer;
            }
        };
    }

    /** @param array<string, string> $values */
    private static function stack(array $values): RequestStack
    {
        $session = new Session(new MockArraySessionStorage());
        foreach ($values as $key => $value) {
            $session->set($key, $value);
        }
        $request = new Request();
        $request->setSession($session);
        $stack = new RequestStack();
        $stack->push($request);

        return $stack;
    }
}
