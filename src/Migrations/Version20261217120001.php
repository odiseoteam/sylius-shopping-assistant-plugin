<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

/**
 * Schema baseline for PostgreSQL; Version20261217120000 is the same migration for MySQL and MariaDB.
 *
 * The DC2Type column comments are written only on DBAL 3; DBAL 4 no longer reads them.
 */
final class Version20261217120001 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant schema baseline (PostgreSQL).';
    }

    public function preUp(Schema $schema): void
    {
    }

    public function preDown(Schema $schema): void
    {
    }

    public function up(Schema $schema): void
    {
        if (!$this->isPostgreSQL()) {
            return;
        }

        $this->addSql('CREATE SEQUENCE odiseo_shopping_agent_spend_entry_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE odiseo_shopping_agent_conversation_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE odiseo_shopping_agent_message_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE odiseo_shopping_agent_memory_fact_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_spend_entry (id INT NOT NULL, session_id VARCHAR(64) NOT NULL, client_key VARCHAR(64) DEFAULT NULL, spent_on DATE NOT NULL, usd NUMERIC(12, 6) NOT NULL, model VARCHAR(64) DEFAULT NULL, scope VARCHAR(64) DEFAULT NULL, input_tokens INT NOT NULL, output_tokens INT NOT NULL, cache_creation_tokens INT NOT NULL, cache_read_tokens INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_agent_spend_session ON odiseo_shopping_agent_spend_entry (session_id)');
        $this->addSql('CREATE INDEX idx_agent_spend_day ON odiseo_shopping_agent_spend_entry (spent_on)');
        $this->addSql('CREATE INDEX idx_agent_spend_client ON odiseo_shopping_agent_spend_entry (client_key, spent_on)');
        $this->addSql('CREATE INDEX idx_agent_spend_scope ON odiseo_shopping_agent_spend_entry (scope, spent_on)');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_conversation (id INT NOT NULL, channel_id INT DEFAULT NULL, customer_id INT DEFAULT NULL, order_id INT DEFAULT NULL, session_id VARCHAR(64) NOT NULL, principal_id VARCHAR(255) NOT NULL, version INT DEFAULT 1 NOT NULL, state JSON NOT NULL, pending_app_events JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_507E31CE9395C3F3 ON odiseo_shopping_agent_conversation (customer_id)');
        $this->addSql('CREATE INDEX idx_odiseo_shopping_agent_conversation_channel ON odiseo_shopping_agent_conversation (channel_id)');
        $this->addSql('CREATE INDEX idx_odiseo_shopping_agent_conversation_order ON odiseo_shopping_agent_conversation (order_id)');
        $this->addSql('CREATE INDEX idx_agent_conversation_principal ON odiseo_shopping_agent_conversation (principal_id, expires_at, updated_at)');
        $this->addSql('CREATE INDEX idx_agent_conversation_expires ON odiseo_shopping_agent_conversation (expires_at)');
        $this->addSql('CREATE UNIQUE INDEX uniq_agent_conversation_session ON odiseo_shopping_agent_conversation (session_id)');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_message (id INT NOT NULL, conversation_id INT NOT NULL, position INT NOT NULL, role VARCHAR(16) NOT NULL, text TEXT DEFAULT NULL, payload JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_A96625579AC0396 ON odiseo_shopping_agent_message (conversation_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_odiseo_shopping_agent_message_position ON odiseo_shopping_agent_message (conversation_id, position)');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_memory_fact (id INT NOT NULL, subject VARCHAR(255) NOT NULL, fact_key VARCHAR(255) NOT NULL, fact_value TEXT NOT NULL, category VARCHAR(32) NOT NULL, source_session VARCHAR(64) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_agent_memory_fact_updated ON odiseo_shopping_agent_memory_fact (subject, updated_at)');
        $this->addSql('CREATE UNIQUE INDEX uniq_agent_memory_fact_subject_key ON odiseo_shopping_agent_memory_fact (subject, fact_key)');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE72F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE9395C3F3 FOREIGN KEY (customer_id) REFERENCES sylius_customer (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE8D9F6D38 FOREIGN KEY (order_id) REFERENCES sylius_order (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message ADD CONSTRAINT FK_A96625579AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE SEQUENCE odiseo_shopping_agent_order_item_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_order_item (id INT NOT NULL, conversation_id INT NOT NULL, order_item_id INT NOT NULL, units INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_4200E5069AC0396 ON odiseo_shopping_agent_order_item (conversation_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_odiseo_shopping_agent_order_item_item ON odiseo_shopping_agent_order_item (order_item_id)');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E5069AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E506E415FB15 FOREIGN KEY (order_item_id) REFERENCES sylius_order_item (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        // @phpstan-ignore function.alreadyNarrowedType (only on DBAL 3)
        if (method_exists(Type::class, 'requiresSQLCommentHint')) {
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_spend_entry.spent_on IS \'(DC2Type:date_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_spend_entry.created_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_conversation.created_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_conversation.updated_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_conversation.expires_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_message.created_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_memory_fact.updated_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_order_item.created_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_order_item.updated_at IS \'(DC2Type:datetime_immutable)\'');
        }
    }

    public function down(Schema $schema): void
    {
        if (!$this->isPostgreSQL()) {
            return;
        }

        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item DROP CONSTRAINT FK_4200E5069AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item DROP CONSTRAINT FK_4200E506E415FB15');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP CONSTRAINT FK_507E31CE72F5A1AA');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP CONSTRAINT FK_507E31CE9395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP CONSTRAINT FK_507E31CE8D9F6D38');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message DROP CONSTRAINT FK_A96625579AC0396');
        $this->addSql('DROP TABLE odiseo_shopping_agent_order_item');
        $this->addSql('DROP TABLE odiseo_shopping_agent_memory_fact');
        $this->addSql('DROP TABLE odiseo_shopping_agent_message');
        $this->addSql('DROP TABLE odiseo_shopping_agent_conversation');
        $this->addSql('DROP TABLE odiseo_shopping_agent_spend_entry');
        $this->addSql('DROP SEQUENCE odiseo_shopping_agent_order_item_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE odiseo_shopping_agent_memory_fact_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE odiseo_shopping_agent_message_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE odiseo_shopping_agent_conversation_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE odiseo_shopping_agent_spend_entry_id_seq CASCADE');
    }
}
