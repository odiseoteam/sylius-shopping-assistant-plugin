<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Grid\Filter;

use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Odiseo\SyliusShoppingAssistantPlugin\Repository\AgentConversationRepository;
use Sylius\Bundle\GridBundle\Form\Type\Filter\SelectFilterType;
use Sylius\Component\Grid\Data\DataSourceInterface;
use Sylius\Component\Grid\Filtering\FilterInterface;
use Sylius\Component\Grid\Filtering\FormTypeAwareFilterInterface;
use Sylius\Component\Grid\Filtering\TypeAwareFilterInterface;

/**
 * Stage is not a column: filters with ConversationStage's condition on the joined order.
 * Tagged in config/services/admin.yaml, since #[AsFilter] needs a newer sylius/grid-bundle.
 */
final class ConversationStageFilter implements FilterInterface, TypeAwareFilterInterface, FormTypeAwareFilterInterface
{
    public const TYPE = 'odiseo_sylius_shopping_assistant_conversation_stage';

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

        $dataSource->restrict($stage->condition(AgentConversationRepository::ORDER_ALIAS));
    }
}
