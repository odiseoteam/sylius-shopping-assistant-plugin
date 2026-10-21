<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/**
 * The tables take the plugin's prefix, odiseo_shopping_agent_*, with the indexes and foreign keys
 * named after them. The translation table is shortened so its unique index fits the 64 characters
 * MySQL allows.
 *
 * MySQL and MariaDB. Version20261018130001 is the same migration for the other platform.
 */
final class Version20261018130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant tables renamed to odiseo_shopping_agent_* (MySQL).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_agent_message DROP FOREIGN KEY FK_B9E774F69AC0396');
        $this->addSql('ALTER TABLE odiseo_agent_conversation DROP FOREIGN KEY FK_C4BD8CC972F5A1AA');
        $this->addSql('ALTER TABLE odiseo_agent_conversation DROP FOREIGN KEY FK_C4BD8CC99395C3F3');
        $this->addSql('ALTER TABLE odiseo_agent_conversation DROP FOREIGN KEY FK_C4BD8CC98D9F6D38');
        $this->addSql('RENAME TABLE odiseo_agent_conversation TO odiseo_shopping_agent_conversation, odiseo_agent_message TO odiseo_shopping_agent_message, odiseo_agent_memory_fact TO odiseo_shopping_agent_memory_fact, odiseo_agent_spend_entry TO odiseo_shopping_agent_spend_entry');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME INDEX IDX_B9E774F69AC0396 TO IDX_A96625579AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME INDEX uniq_odiseo_agent_message_position TO uniq_odiseo_shopping_agent_message_position');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME INDEX IDX_C4BD8CC99395C3F3 TO IDX_507E31CE9395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME INDEX idx_odiseo_agent_conversation_channel TO idx_odiseo_shopping_agent_conversation_channel');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME INDEX idx_odiseo_agent_conversation_order TO idx_odiseo_shopping_agent_conversation_order');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message ADD CONSTRAINT FK_A96625579AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE72F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE9395C3F3 FOREIGN KEY (customer_id) REFERENCES sylius_customer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE8D9F6D38 FOREIGN KEY (order_id) REFERENCES sylius_order (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message DROP FOREIGN KEY FK_A96625579AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP FOREIGN KEY FK_507E31CE72F5A1AA');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP FOREIGN KEY FK_507E31CE9395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP FOREIGN KEY FK_507E31CE8D9F6D38');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME INDEX IDX_A96625579AC0396 TO IDX_B9E774F69AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME INDEX uniq_odiseo_shopping_agent_message_position TO uniq_odiseo_agent_message_position');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME INDEX IDX_507E31CE9395C3F3 TO IDX_C4BD8CC99395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME INDEX idx_odiseo_shopping_agent_conversation_channel TO idx_odiseo_agent_conversation_channel');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME INDEX idx_odiseo_shopping_agent_conversation_order TO idx_odiseo_agent_conversation_order');
        $this->addSql('RENAME TABLE odiseo_shopping_agent_conversation TO odiseo_agent_conversation, odiseo_shopping_agent_message TO odiseo_agent_message, odiseo_shopping_agent_memory_fact TO odiseo_agent_memory_fact, odiseo_shopping_agent_spend_entry TO odiseo_agent_spend_entry');
        $this->addSql('ALTER TABLE odiseo_agent_message ADD CONSTRAINT FK_B9E774F69AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_agent_conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_agent_conversation ADD CONSTRAINT FK_C4BD8CC972F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_agent_conversation ADD CONSTRAINT FK_C4BD8CC99395C3F3 FOREIGN KEY (customer_id) REFERENCES sylius_customer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_agent_conversation ADD CONSTRAINT FK_C4BD8CC98D9F6D38 FOREIGN KEY (order_id) REFERENCES sylius_order (id) ON DELETE SET NULL');
    }
}
