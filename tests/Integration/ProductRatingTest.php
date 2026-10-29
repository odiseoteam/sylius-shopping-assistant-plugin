<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductReviewInterface;
use Sylius\Component\Review\Model\ReviewInterface;
use Sylius\Resource\Factory\FactoryInterface;

/** A product carries the average and the count of its accepted reviews, as the card shows them. */
final class ProductRatingTest extends IntegrationTestCase
{
    private const PRODUCT = 'Ethereal_Drift_T_Shirt';

    public function testItCarriesTheAcceptedReviewsOnly(): void
    {
        $this->clearReviews();
        $product = $this->product(self::PRODUCT);
        $this->review($product, 5, ReviewInterface::STATUS_ACCEPTED);
        $this->review($product, 4, ReviewInterface::STATUS_ACCEPTED);
        $this->review($product, 1, ReviewInterface::STATUS_NEW);
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        $details = $this->readProduct();
        self::assertSame(4.5, $details['rating'] ?? null);
        self::assertSame(2, $details['review_count'] ?? null, 'A review waiting for moderation is not counted.');
    }

    public function testItHasNoRatingWithoutReviews(): void
    {
        $this->clearReviews();

        $details = $this->readProduct();
        self::assertArrayNotHasKey('rating', $details);
        self::assertArrayNotHasKey('review_count', $details);
    }

    private function clearReviews(): void
    {
        $this->entityManager()->getConnection()->executeStatement(
            'DELETE FROM sylius_product_review WHERE product_id = ?',
            [$this->product(self::PRODUCT)->getId()],
        );
        $this->entityManager()->clear();
    }

    private function review(ProductInterface $product, int $rating, string $status): void
    {
        $customer = $this->entityManager()->getRepository(CustomerInterface::class)->findOneBy([]);
        self::assertInstanceOf(CustomerInterface::class, $customer);

        /** @var FactoryInterface<ProductReviewInterface> $factory */
        $factory = static::getContainer()->get('sylius.factory.product_review');
        $review = $factory->createNew();
        $review->setTitle('Good');
        $review->setComment('Good tee.');
        $review->setRating($rating);
        $review->setStatus($status);
        $review->setAuthor($customer);
        $review->setReviewSubject($product);
        $this->entityManager()->persist($review);
    }

    /** @return array<string, mixed> */
    private function readProduct(): array
    {
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => self::PRODUCT], 'tu-1'),
            FakeProvider::text('Here it is.'),
        );
        $this->chat($this->startSession(), 'Show me the Ethereal Drift T-shirt');

        return $this->lastToolResult();
    }
}
