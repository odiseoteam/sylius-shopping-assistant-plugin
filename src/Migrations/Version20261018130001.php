<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

/**
 * The tables take the plugin's prefix, odiseo_shopping_agent_*, with the indexes and foreign keys
 * named after them. The translation table is shortened so its unique index fits the 64 characters
 * MySQL allows.
 *
 * PostgreSQL. Version20261018130000 is the same migration for the other platform.
 */
final class Version20261018130001 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant tables renamed to odiseo_shopping_agent_* (PostgreSQL).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_agent_conversation RENAME TO odiseo_shopping_agent_conversation');
        $this->addSql('ALTER SEQUENCE odiseo_agent_conversation_id_seq RENAME TO odiseo_shopping_agent_conversation_id_seq');
        $this->addSql('ALTER INDEX odiseo_agent_conversation_pkey RENAME TO odiseo_shopping_agent_conversation_pkey');
        $this->addSql('ALTER TABLE odiseo_agent_message RENAME TO odiseo_shopping_agent_message');
        $this->addSql('ALTER SEQUENCE odiseo_agent_message_id_seq RENAME TO odiseo_shopping_agent_message_id_seq');
        $this->addSql('ALTER INDEX odiseo_agent_message_pkey RENAME TO odiseo_shopping_agent_message_pkey');
        $this->addSql('ALTER TABLE odiseo_agent_memory_fact RENAME TO odiseo_shopping_agent_memory_fact');
        $this->addSql('ALTER SEQUENCE odiseo_agent_memory_fact_id_seq RENAME TO odiseo_shopping_agent_memory_fact_id_seq');
        $this->addSql('ALTER INDEX odiseo_agent_memory_fact_pkey RENAME TO odiseo_shopping_agent_memory_fact_pkey');
        $this->addSql('ALTER TABLE odiseo_agent_spend_entry RENAME TO odiseo_shopping_agent_spend_entry');
        $this->addSql('ALTER SEQUENCE odiseo_agent_spend_entry_id_seq RENAME TO odiseo_shopping_agent_spend_entry_id_seq');
        $this->addSql('ALTER INDEX odiseo_agent_spend_entry_pkey RENAME TO odiseo_shopping_agent_spend_entry_pkey');
        $this->addSql('ALTER INDEX IDX_B9E774F69AC0396 RENAME TO IDX_A96625579AC0396');
        $this->addSql('ALTER INDEX uniq_odiseo_agent_message_position RENAME TO uniq_odiseo_shopping_agent_message_position');
        $this->addSql('ALTER INDEX IDX_C4BD8CC99395C3F3 RENAME TO IDX_507E31CE9395C3F3');
        $this->addSql('ALTER INDEX idx_odiseo_agent_conversation_channel RENAME TO idx_odiseo_shopping_agent_conversation_channel');
        $this->addSql('ALTER INDEX idx_odiseo_agent_conversation_order RENAME TO idx_odiseo_shopping_agent_conversation_order');
        $this->addSql('ALTER INDEX UNIQ_11DAEB5772F5A1AA RENAME TO UNIQ_434A94AB72F5A1AA');
        $this->addSql('ALTER INDEX IDX_55AB29432C2AC5D3 RENAME TO IDX_CDC603B02C2AC5D3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME CONSTRAINT FK_B9E774F69AC0396 TO FK_A96625579AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME CONSTRAINT FK_C4BD8CC972F5A1AA TO FK_507E31CE72F5A1AA');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME CONSTRAINT FK_C4BD8CC99395C3F3 TO FK_507E31CE9395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME CONSTRAINT FK_C4BD8CC98D9F6D38 TO FK_507E31CE8D9F6D38');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME CONSTRAINT FK_A96625579AC0396 TO FK_B9E774F69AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME CONSTRAINT FK_507E31CE72F5A1AA TO FK_C4BD8CC972F5A1AA');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME CONSTRAINT FK_507E31CE9395C3F3 TO FK_C4BD8CC99395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME CONSTRAINT FK_507E31CE8D9F6D38 TO FK_C4BD8CC98D9F6D38');
        $this->addSql('ALTER INDEX IDX_A96625579AC0396 RENAME TO IDX_B9E774F69AC0396');
        $this->addSql('ALTER INDEX uniq_odiseo_shopping_agent_message_position RENAME TO uniq_odiseo_agent_message_position');
        $this->addSql('ALTER INDEX IDX_507E31CE9395C3F3 RENAME TO IDX_C4BD8CC99395C3F3');
        $this->addSql('ALTER INDEX idx_odiseo_shopping_agent_conversation_channel RENAME TO idx_odiseo_agent_conversation_channel');
        $this->addSql('ALTER INDEX idx_odiseo_shopping_agent_conversation_order RENAME TO idx_odiseo_agent_conversation_order');
        $this->addSql('ALTER INDEX UNIQ_434A94AB72F5A1AA RENAME TO UNIQ_11DAEB5772F5A1AA');
        $this->addSql('ALTER INDEX IDX_CDC603B02C2AC5D3 RENAME TO IDX_55AB29432C2AC5D3');
        $this->addSql('ALTER INDEX odiseo_shopping_agent_conversation_pkey RENAME TO odiseo_agent_conversation_pkey');
        $this->addSql('ALTER SEQUENCE odiseo_shopping_agent_conversation_id_seq RENAME TO odiseo_agent_conversation_id_seq');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation RENAME TO odiseo_agent_conversation');
        $this->addSql('ALTER INDEX odiseo_shopping_agent_message_pkey RENAME TO odiseo_agent_message_pkey');
        $this->addSql('ALTER SEQUENCE odiseo_shopping_agent_message_id_seq RENAME TO odiseo_agent_message_id_seq');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message RENAME TO odiseo_agent_message');
        $this->addSql('ALTER INDEX odiseo_shopping_agent_memory_fact_pkey RENAME TO odiseo_agent_memory_fact_pkey');
        $this->addSql('ALTER SEQUENCE odiseo_shopping_agent_memory_fact_id_seq RENAME TO odiseo_agent_memory_fact_id_seq');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_memory_fact RENAME TO odiseo_agent_memory_fact');
        $this->addSql('ALTER INDEX odiseo_shopping_agent_spend_entry_pkey RENAME TO odiseo_agent_spend_entry_pkey');
        $this->addSql('ALTER SEQUENCE odiseo_shopping_agent_spend_entry_id_seq RENAME TO odiseo_agent_spend_entry_id_seq');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_spend_entry RENAME TO odiseo_agent_spend_entry');
    }
}
