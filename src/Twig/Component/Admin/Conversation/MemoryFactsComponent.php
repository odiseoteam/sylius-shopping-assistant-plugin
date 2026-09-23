<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig\Component\Admin\Conversation;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMemoryFactInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/** Lo que el agente recuerda de quien habló: los hechos se guardan por principal, no por sesión. */
class MemoryFactsComponent
{
    use HookableComponentTrait;

    public ?AgentConversationInterface $conversation = null;

    /** @param RepositoryInterface<AgentMemoryFactInterface> $memoryFactRepository */
    public function __construct(
        private readonly RepositoryInterface $memoryFactRepository,
    ) {
    }

    /** @return list<AgentMemoryFactInterface> */
    #[ExposeInTemplate(name: 'facts')]
    public function getFacts(): array
    {
        if (null === $this->conversation) {
            return [];
        }

        /** @var list<AgentMemoryFactInterface> $facts */
        $facts = $this->memoryFactRepository->findBy(['subject' => $this->conversation->getPrincipalId()], ['updatedAt' => 'DESC']);

        return $facts;
    }
}
