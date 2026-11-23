<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Grid\Filter;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Odiseo\SyliusShoppingAssistantPlugin\Repository\AgentConversationRepository;
use Sylius\Bundle\GridBundle\Form\Type\Filter\SelectFilterType;
use Sylius\Component\Grid\Data\DataSourceInterface;
use Sylius\Component\Grid\Filtering\FilterInterface;
use Sylius\Component\Grid\Filtering\FormTypeAwareFilterInterface;
use Sylius\Component\Grid\Filtering\TypeAwareFilterInterface;

/**
 * Stage is not a column: filters with ConversationStage's condition on the conversation.
 */
final class ConversationStageFilter implements FilterInterface, TypeAwareFilterInterface, FormTypeAwareFilterInterface
{
    public const TYPE = 'odiseo_shopping_assistant_conversation_stage';

    /** @param class-string<AgentOrderItemInterface> $itemClass */
    public function __construct(private readonly string $itemClass)
    {
    }

    public static function getType(): string
    {
        return self::TYPE;
    }

    public static function getFormType(): string
    {
        return SelectFilterType::class;
    }

    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        $stage = \is_string($data) ? ConversationStage::tryFrom($data) : null;
        if (null === $stage) {
            return;
        }

        $dataSource->restrict($stage->condition(AgentConversationRepository::ROOT_ALIAS, $this->itemClass));
    }
}
