<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;

/** A product's attributes reach the model in the attributes' position order, as on the product page. */
final class AttributeOrderTest extends IntegrationTestCase
{
    public function testSpecsFollowTheAttributePositions(): void
    {
        $values = $this->product('Ethereal_Drift_T_Shirt')->getAttributesByLocale('en_US', 'en_US')->getValues();
        self::assertGreaterThan(1, \count($values), 'The fixture product has several attributes.');

        // Reversed through SQL: Gedmo would shift the other positions on flush.
        $connection = $this->entityManager()->getConnection();
        $names = [];
        foreach ($values as $index => $value) {
            $connection->executeStatement(
                'UPDATE sylius_product_attribute SET position = ? WHERE code = ?',
                [\count($values) - $index, $value->getCode()],
            );
            $names[] = (string) $value->getName();
        }
        $this->entityManager()->clear();

        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1'),
            FakeProvider::text('Here it is.'),
        );
        $this->chat($this->startSession(), 'Show me the Ethereal Drift T-shirt');

        self::assertSame(array_reverse($names), array_keys(Dig::array($this->details(), 'specs')));
    }

    /** The get_product_details result the model received. */
    private function details(): mixed
    {
        $messages = $this->lastModelRequest()->messages ?? [];
        $json = (string) json_encode($messages[\count($messages) - 1] ?? null, \JSON_UNESCAPED_UNICODE);
        $content = Dig::string(json_decode($json, true, flags: \JSON_THROW_ON_ERROR), 'content', 0, 'content');
        self::assertSame(1, preg_match('#<storefront_data>\s*(.+?)\s*</storefront_data>#s', $content, $match));

        return json_decode($match[1] ?? '', true, flags: \JSON_THROW_ON_ERROR);
    }
}
