<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/** agent:prune drops the conversations past retention, over the plugin's own entities. */
final class PruneCommandTest extends IntegrationTestCase
{
    public function testAConversationInactiveForLongerThanTheRetentionIsDeleted(): void
    {
        $this->script(FakeProvider::text('Hi.'), FakeProvider::text('Hi.'));
        $stale = $this->startSession();
        $this->chat($stale, 'Hello');
        $fresh = $this->startSession();
        $this->chat($fresh, 'Hello');

        $this->entityManager()->createQueryBuilder()
            ->update(AgentConversationInterface::class, 'c')
            ->set('c.updatedAt', ':old')
            ->where('c.sessionId = :session')
            ->setParameter('old', new \DateTimeImmutable('-200 days'))
            ->setParameter('session', $stale)
            ->getQuery()
            ->execute();

        $command = new CommandTester((new Application(self::$kernel ?? self::bootKernel()))->find('agent:prune'));
        $command->execute([]);
        $command->assertCommandIsSuccessful();

        $repository = $this->entityManager()->getRepository(AgentConversationInterface::class);
        self::assertNull($repository->findOneBy(['sessionId' => $stale]));
        self::assertNotNull($repository->findOneBy(['sessionId' => $fresh]));
    }
}
