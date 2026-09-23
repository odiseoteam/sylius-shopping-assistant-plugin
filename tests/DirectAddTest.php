<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests;

use Odiseo\AiConversationalAgentBundle\Execution\HostToolInvoker;
use Odiseo\AiConversationalAgentBundle\Session\InMemorySessionStore;
use Odiseo\AiConversationalAgentBundle\Session\SessionResolver;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Controller\CartController;
use Odiseo\SyliusShoppingAssistantPlugin\Tests\Fixture\ShoppingAssistantBuilder;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Translation\IdentityTranslator;

/** El botón "Agregar": mismos gates que el modelo, carrito escrito, nota para el turno siguiente. */
final class DirectAddTest extends TestCase
{
    private CartController $controller;
    private ShoppingAssistantBuilder $builder;
    private InMemorySessionStore $sessions;
    private SessionResolver $resolver;
    private string $sessionId;

    protected function setUp(): void
    {
        $this->builder = new ShoppingAssistantBuilder();
        $this->sessions = new InMemorySessionStore();
        $this->resolver = new SessionResolver($this->sessions, $this->builder->store, 'America/Argentina/Buenos_Aires');
        $record = $this->resolver->start();
        $this->resolver->save();
        $this->sessionId = $record->sessionId;

        $this->controller = new CartController(
            $this->resolver,
            new HostToolInvoker($this->builder->executor, $this->builder->fence, $this->builder->config->limits),
            $this->builder->store,
            new NullLogger(),
            new RateLimiterFactory(['id' => 'test', 'policy' => 'no_limit'], new InMemoryStorage()),
            new IdentityTranslator(),
        );
    }

    public function testASeenVariantIsAddedAndTheModelIsToldOnTheNextTurn(): void
    {
        $this->seed(CatalogCapability::DETAILS, ['product_id' => '6VAL24']);

        $response = $this->controller->add($this->request('6VAL24_ORO', 2));

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true);
        self::assertTrue($body['ok']);
        self::assertSame(2, $body['cart']['item_count']);
        self::assertSame(['6VAL24_ORO' => 2], $this->builder->store->cartLines);

        $events = $this->pendingAppEvents();
        self::assertCount(1, $events);
        self::assertStringContainsString('(6VAL24_ORO), quantity 2', $events[0]);
        self::assertStringContainsString('Set de bochas navideñas', $events[0]);
    }

    public function testAnAddAttributesTheCartToTheConversation(): void
    {
        $this->seed(CatalogCapability::DETAILS, ['product_id' => '6VAL24']);

        $this->controller->add($this->request('6VAL24_ORO', 2));

        self::assertSame([$this->sessionId], $this->builder->store->attributed);
    }

    public function testARefusedAddAttributesNothing(): void
    {
        $this->controller->add($this->request('TREN01'));

        self::assertSame([], $this->builder->store->attributed);
    }

    public function testAnIdTheSessionNeverSawIsRefusedWithAShortReason(): void
    {
        $response = $this->controller->add($this->request('TREN01'));

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('not_in_conversation', $this->error($response));
        self::assertSame([], $this->builder->store->cartLines);
        self::assertSame([], $this->pendingAppEvents());
    }

    public function testAFamilyWithOptionsIsSentBackToTheAssistant(): void
    {
        $this->seed(CatalogCapability::SEARCH, ['query' => 'bochas']);

        $response = $this->controller->add($this->request('6VAL24'));

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('choose_options', $this->error($response));
        self::assertSame([], $this->builder->store->cartLines);
    }

    public function testAnOutOfStockVariantIsRefusedWithoutANote(): void
    {
        $this->seed(CatalogCapability::DETAILS, ['product_id' => '6VAL24']);

        $response = $this->controller->add($this->request('6VAL24_PLATA'));

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('out_of_stock', $this->error($response));
        self::assertSame([], $this->pendingAppEvents());
    }

    /**
     * Una lectura previa del agente, guardada como quedaría al terminar ese request.
     *
     * @param array<string, mixed> $input
     */
    private function seed(string $tool, array $input): void
    {
        $record = $this->sessions->require($this->sessionId);
        $this->builder->executor->execute($tool, $input, $this->builder->context($record->state));
        $this->sessions->save($record);
    }

    /** @return list<string> */
    private function pendingAppEvents(): array
    {
        // El listener de terminate no corre acá: se guarda a mano lo que el controller mutó.
        $this->resolver->save();

        return $this->sessions->require($this->sessionId)->pendingAppEvents;
    }

    /** El código de la respuesta rechazada; el `message` traducido no se prueba acá. */
    private function error(Response $response): string
    {
        return (string) json_decode((string) $response->getContent(), true)['code'];
    }

    private function request(string $productId, int $quantity = 1): Request
    {
        return Request::create('/agent/cart/add', 'POST', server: [
            'HTTP_X_SESSION_ID' => $this->sessionId,
            'CONTENT_TYPE' => 'application/json',
        ], content: (string) json_encode(['product_id' => $productId, 'quantity' => $quantity]));
    }
}
