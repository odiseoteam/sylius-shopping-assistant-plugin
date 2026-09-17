<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests;

use Odiseo\AiConversationalAgentBundle\Agent\Transcript;
use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\AgentEvent;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use Odiseo\SyliusShoppingAssistantPlugin\Tests\Fixture\ShoppingAssistantBuilder;
use PHPUnit\Framework\TestCase;

/** El loop entero sobre un proveedor guionado: un turno de texto y un turno con búsqueda y card. */
final class AgentSmokeTest extends TestCase
{
    public function testAPlainTurnStreamsATextDelta(): void
    {
        $builder = new ShoppingAssistantBuilder(new FakeProvider([FakeProvider::text('Hola, ¿qué estás buscando?')]));
        $events = $this->turn($builder, 'hola');

        $text = implode('', array_map(static fn (AgentEvent $e): string => $e->data['text'], $this->ofType($events, EventType::TextDelta)));
        self::assertSame('Hola, ¿qué estás buscando?', $text);
        self::assertSame(EventType::TurnComplete, $events[array_key_last($events)]->type);
    }

    public function testASearchThenACardRendersFromTheSessionsOwnResults(): void
    {
        $builder = new ShoppingAssistantBuilder(new FakeProvider([
            FakeProvider::toolCall('search_products', ['query' => 'tren', 'status' => 'Buscando trenes'], 'tu-1'),
            FakeProvider::toolCall('present_products', ['picks' => [['product_id' => 'TREN01', 'reason' => 'de madera']]], 'tu-2'),
            FakeProvider::text('Ahí lo tenés.'),
        ]));
        $state = new TurnState();
        $events = $this->turn($builder, 'busco un tren', $state);

        $calls = $this->ofType($events, EventType::ToolCall);
        self::assertSame('search_products', $calls[0]->data['tool']);
        self::assertSame('Buscando trenes', $calls[0]->data['label']);

        $ui = $this->ofType($events, EventType::Ui);
        self::assertCount(1, $ui);
        self::assertSame('products', $ui[0]->data['component']);
        self::assertSame('Tren de madera', $ui[0]->data['payload']['picks'][0]['title']);
        self::assertTrue($state->hasSeen('TREN01'));
    }

    /** @return list<AgentEvent> */
    private function turn(ShoppingAssistantBuilder $builder, string $message, ?TurnState $state = null): array
    {
        $messages = [Transcript::userMessage($message)];
        $session = new SessionContext('s-1', 'guest-test', 'America/Argentina/Buenos_Aires');

        return iterator_to_array($builder->loop()->streamTurn($messages, $session, $state ?? new TurnState()), false);
    }

    /**
     * @param list<AgentEvent> $events
     *
     * @return list<AgentEvent>
     */
    private function ofType(array $events, EventType $type): array
    {
        return array_values(array_filter($events, static fn (AgentEvent $e): bool => $e->type === $type));
    }
}
