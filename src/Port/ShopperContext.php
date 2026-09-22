<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Odiseo\AiConversationalAgentBundle\Host\PrincipalResolver;
use Sylius\Component\Core\Model\CustomerInterface;

/**
 * Quién es el que habla, resuelto por el host a partir de la sesión de la tienda. Es lo único
 * que entra como principal al store de sesiones del agente; ninguna tool lo recibe.
 */
interface ShopperContext extends PrincipalResolver
{
    /** `customer-{id}` para un cliente logueado, `guest-{token}` para un invitado. */
    public function principalId(): string;

    public function isGuest(): bool;

    /** El cliente logueado, o null si es un invitado o no hay request. */
    public function customer(): ?CustomerInterface;

    /** @return array<string, mixed> perfil chico para el bloque de contexto (nombre, etc.) */
    public function profile(): array;
}
