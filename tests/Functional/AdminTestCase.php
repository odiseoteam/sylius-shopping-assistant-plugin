<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Functional;

use Sylius\Component\Core\Model\AdminUserInterface;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration\IntegrationTestCase;

/** The admin pages, signed in as the fixtures' administrator. */
abstract class AdminTestCase extends IntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $admin = $this->entityManager()->getRepository(AdminUserInterface::class)->findOneBy(['username' => 'sylius']);
        self::assertInstanceOf(AdminUserInterface::class, $admin);
        $this->client->loginUser($admin, 'admin');
    }
}
