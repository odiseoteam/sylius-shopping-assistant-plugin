<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Grid\Filter;

use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Odiseo\SyliusShoppingAssistantPlugin\Repository\AgentConversationRepository;
use Sylius\Bundle\GridBundle\Form\Type\Filter\SelectFilterType;
use Sylius\Component\Grid\Attribute\AsFilter;
use Sylius\Component\Grid\Data\DataSourceInterface;
use Sylius\Component\Grid\Filtering\FilterInterface;

/** La etapa no es una columna: filtra con la condición de ConversationStage sobre el pedido unido. */
#[AsFilter(
    formType: SelectFilterType::class,
    type: self::TYPE,
    template: '@SyliusAdmin/shared/grid/filter/select.html.twig',
)]
final class ConversationStageFilter implements FilterInterface
{
    public const TYPE = 'odiseo_sylius_shopping_assistant_conversation_stage';

    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        $stage = \is_string($data) ? ConversationStage::tryFrom($data) : null;
        if (null === $stage) {
            return;
        }

        $dataSource->restrict($stage->condition(AgentConversationRepository::ORDER_ALIAS));
    }
}
