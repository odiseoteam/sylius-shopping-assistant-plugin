<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderShippingStates;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `agent:eval` over the shop with a scripted model: the environment builds each case's
 * preconditions, the cart grader reads the cart it ended with, and nothing the case wrote stays.
 */
final class EvalCommandTest extends IntegrationTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/shopping-assistant-eval-' . bin2hex(random_bytes(4));
        mkdir($this->dir, 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);

        parent::tearDown();
    }

    public function testACartCaseRunsOnItsPreconditionsAndLeavesNothingBehind(): void
    {
        $this->cases([[
            'id' => 'cart-make-it-three',
            'state' => [
                'eval_products' => [['code' => 'Eval_Test_Cap', 'name' => 'Test Cap', 'category' => 'Caps', 'price' => 20, 'stock' => 10, 'description' => 'A cap.']],
                'seen_products' => ['Eval_Test_Cap'],
                'cart' => [['product_id' => 'Eval_Test_Cap', 'quantity' => 2]],
            ],
            'turns' => ['Make it three.'],
            'expected' => ['cart_contains' => ['Eval_Test_Cap'], 'cart_item_count' => 3],
        ]]);
        $this->script(
            FakeProvider::toolCall('update_cart_item', ['product_id' => 'Eval_Test_Cap', 'quantity' => 3], 'tu-1'),
            FakeProvider::text('Three now.'),
        );

        $tester = $this->evaluate();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('1 passed, 0 failed', $tester->getDisplay());
        self::assertNull($this->entityManager()->getRepository(ProductInterface::class)->findOneBy(['code' => 'Eval_Test_Cap']));
    }

    public function testEachCaseGetsItsOwnCart(): void
    {
        $listing = ['code' => 'Eval_Test_Cap', 'name' => 'Test Cap', 'price' => 20, 'stock' => 10, 'description' => 'A cap.'];
        $this->cases([
            [
                'id' => 'cart-first',
                'state' => ['eval_products' => [$listing], 'seen_products' => ['Eval_Test_Cap']],
                'turns' => ['Add a Test Cap.'],
                'expected' => ['cart_item_count' => 1],
            ],
            [
                'id' => 'cart-second',
                'state' => ['eval_products' => [$listing], 'seen_products' => ['Eval_Test_Cap'], 'cart' => [['product_id' => 'Eval_Test_Cap', 'quantity' => 2]]],
                'turns' => ['Make it three.'],
                'expected' => ['cart_item_count' => 3],
            ],
        ]);
        $this->script(
            FakeProvider::toolCall('add_to_cart', ['product_id' => 'Eval_Test_Cap', 'quantity' => 1], 'tu-1'),
            FakeProvider::text('Added.'),
            FakeProvider::toolCall('update_cart_item', ['product_id' => 'Eval_Test_Cap', 'quantity' => 3], 'tu-2'),
            FakeProvider::text('Three now.'),
        );

        $tester = $this->evaluate();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('2 passed, 0 failed', $tester->getDisplay());
    }

    public function testTheCartGraderFailsAWrongQuantity(): void
    {
        $this->cases([[
            'id' => 'cart-add-two',
            'state' => [
                'eval_products' => [['code' => 'Eval_Test_Cap', 'name' => 'Test Cap', 'price' => 20, 'stock' => 10, 'description' => 'A cap.']],
                'seen_products' => ['Eval_Test_Cap'],
            ],
            'turns' => ['Add 2 Test Caps.'],
            'expected' => ['cart_item_count' => 2],
        ]]);
        $this->script(
            FakeProvider::toolCall('add_to_cart', ['product_id' => 'Eval_Test_Cap', 'quantity' => 1], 'tu-1'),
            FakeProvider::text('Added.'),
        );

        $tester = $this->evaluate();

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('expected 2 units in the cart; found 1', $tester->getDisplay());
    }

    public function testACaseSignsInAsACustomerWithAnOrder(): void
    {
        // The fixtures' shipping states are random: one order is made ready for the case.
        $this->readyOrderOfAShopUser();
        $this->cases([[
            'id' => 'orders-where',
            'state' => ['customer' => ['has_order' => 'ready']],
            'turns' => ['Where is my last order?'],
            'expected' => ['first_tool' => 'get_orders', 'rubric' => 'PASS if it gives the status from the tool. FAIL otherwise.'],
        ]]);
        $this->script(
            FakeProvider::toolCall('get_orders', [], 'tu-1'),
            FakeProvider::text('It shipped.'),
            FakeProvider::text('{"verdict": "PASS", "reason": "from the tool"}'),
        );

        $tester = $this->evaluate();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        /** @var array{results: list<array{recording: array{transcript: list<mixed>}}>} $run */
        $run = json_decode((string) file_get_contents($this->dir . '/run.json'), true, flags: \JSON_THROW_ON_ERROR);
        // Signed in, the order read answers with orders instead of asking to sign in.
        self::assertStringNotContainsStringIgnoringCase('sign in', json_encode($run['results'][0]['recording']['transcript'], \JSON_THROW_ON_ERROR));
    }

    public function testACaseWithoutSuchAnOrderGetsOneMovedToTheState(): void
    {
        // No order is shipped: the case ships the latest one of a shop user for itself.
        $this->entityManager()->createQueryBuilder()
            ->update(OrderInterface::class, 'o')
            ->set('o.shippingState', ':ready')
            ->where('o.shippingState = :shipped')
            ->setParameter('ready', OrderShippingStates::STATE_READY)
            ->setParameter('shipped', OrderShippingStates::STATE_SHIPPED)
            ->getQuery()
            ->execute();
        $this->cases([[
            'id' => 'orders-shipped',
            'state' => ['customer' => ['has_order' => 'shipped']],
            'turns' => ['Where is my last order?'],
            'expected' => ['first_tool' => 'get_orders', 'rubric' => 'PASS if it gives the status from the tool. FAIL otherwise.'],
        ]]);
        $this->script(
            FakeProvider::toolCall('get_orders', [], 'tu-1'),
            FakeProvider::text('It shipped.'),
            FakeProvider::text('{"verdict": "PASS", "reason": "from the tool"}'),
        );

        $tester = $this->evaluate();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
    }

    private function readyOrderOfAShopUser(): void
    {
        /** @var list<OrderInterface> $orders */
        $orders = $this->entityManager()->createQueryBuilder()
            ->select('o')
            ->from(OrderInterface::class, 'o')
            ->join('o.customer', 'c')
            ->join('c.user', 'u')
            ->where('o.checkoutState = :completed')
            ->setParameter('completed', OrderCheckoutStates::STATE_COMPLETED)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();
        self::assertNotSame([], $orders, 'The fixtures have a shop user with a completed order.');

        $orders[0]->setShippingState(OrderShippingStates::STATE_READY);
        $this->entityManager()->flush();
    }

    /** @param list<array<string, mixed>> $cases */
    private function cases(array $cases): void
    {
        file_put_contents($this->dir . '/cases.json', json_encode($cases, \JSON_THROW_ON_ERROR));
    }

    private function evaluate(): CommandTester
    {
        $kernel = $this->client->getKernel();
        $tester = new CommandTester((new Application($kernel))->find('agent:eval'));
        $tester->execute(['--dir' => $this->dir, '--output' => $this->dir . '/run.json']);

        return $tester;
    }
}
