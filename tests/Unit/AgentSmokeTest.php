<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit;

use Odiseo\AiConversationalAgentBundle\Agent\Transcript;
use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\AgentEvent;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/** The full loop on a scripted provider: a text turn and a turn with a search and a card. */
final class AgentSmokeTest extends TestCase
{
    public function testAPlainTurnStreamsATextDelta(): void
    {
        $builder = new ShoppingAssistantBuilder(new FakeProvider([FakeProvider::text('Hi, what are you looking for?')]));
        $events = $this->turn($builder, 'hi');

        $text = implode('', array_map(static fn (AgentEvent $e): string => Dig::string($e->data, 'text'), $this->ofType($events, EventType::TextDelta)));
        self::assertSame('Hi, what are you looking for?', $text);
        self::assertSame(EventType::TurnComplete, array_pop($events)?->type);
    }

    public function testASearchThenACardRendersFromTheSessionsOwnResults(): void
    {
        $builder = new ShoppingAssistantBuilder(new FakeProvider([
            FakeProvider::toolCall('search_products', ['query' => 'train', 'status' => 'Searching trains'], 'tu-1'),
            FakeProvider::toolCall('present_products', ['picks' => [['product_id' => 'TRAIN01', 'reason' => 'wooden']]], 'tu-2'),
            FakeProvider::text('There it is.'),
        ]));
        $state = new TurnState();
        $events = $this->turn($builder, 'I am looking for a train', $state);

        $calls = $this->ofType($events, EventType::ToolCall);
        self::assertSame('search_products', $calls[0]->data['tool']);
        self::assertSame('Searching trains', $calls[0]->data['label']);

        $ui = $this->ofType($events, EventType::Ui);
        self::assertCount(1, $ui);
        self::assertSame('products', $ui[0]->data['component']);
        self::assertSame('Wooden train', Dig::value($ui[0]->data, 'payload', 'picks', 0, 'title'));
        self::assertTrue($state->hasSeen('TRAIN01'));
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
