<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/**
 * Schema baseline: conversations, their messages, memory facts, spend entries and the order lines
 * each conversation put in the cart.
 *
 * MySQL and MariaDB. Version20261217120001 is the same migration for PostgreSQL; each does nothing on
 * the platform the other handles. It returns early instead of skipping: a skip rolls back its nested
 * transaction, which leaves `migrate --all-or-nothing` unable to commit.
 *
 * The DC2Type column comments are written only on DBAL 3; DBAL 4 no longer reads them.
 */
final class Version20261217120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant schema baseline (MySQL).';
    }

    public function preUp(Schema $schema): void
    {
    }

    public function preDown(Schema $schema): void
    {
    }

    public function up(Schema $schema): void
    {
        if (!$this->isMySql()) {
            return;
        }

        $this->addSql('CREATE TABLE odiseo_shopping_agent_spend_entry (id INT AUTO_INCREMENT NOT NULL, session_id VARCHAR(64) NOT NULL, client_key VARCHAR(64) DEFAULT NULL, spent_on DATE NOT NULL' . $this->typeComment('date_immutable') . ', usd NUMERIC(12, 6) NOT NULL, model VARCHAR(64) DEFAULT NULL, scope VARCHAR(64) DEFAULT NULL, input_tokens INT NOT NULL, output_tokens INT NOT NULL, cache_creation_tokens INT NOT NULL, cache_read_tokens INT NOT NULL, created_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', INDEX idx_agent_spend_session (session_id), INDEX idx_agent_spend_day (spent_on), INDEX idx_agent_spend_client (client_key, spent_on), INDEX idx_agent_spend_scope (scope, spent_on), PRIMARY KEY(id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_conversation (id INT AUTO_INCREMENT NOT NULL, channel_id INT DEFAULT NULL, customer_id INT DEFAULT NULL, order_id INT DEFAULT NULL, session_id VARCHAR(64) NOT NULL, principal_id VARCHAR(255) NOT NULL, version INT DEFAULT 1 NOT NULL, state JSON NOT NULL, pending_app_events JSON NOT NULL, created_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', updated_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', expires_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', INDEX IDX_507E31CE9395C3F3 (customer_id), INDEX idx_odiseo_shopping_agent_conversation_channel (channel_id), INDEX idx_odiseo_shopping_agent_conversation_order (order_id), INDEX idx_agent_conversation_principal (principal_id, expires_at, updated_at), INDEX idx_agent_conversation_expires (expires_at), UNIQUE INDEX uniq_agent_conversation_session (session_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_message (id INT AUTO_INCREMENT NOT NULL, conversation_id INT NOT NULL, position INT NOT NULL, role VARCHAR(16) NOT NULL, text LONGTEXT DEFAULT NULL, payload JSON NOT NULL, created_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', INDEX IDX_A96625579AC0396 (conversation_id), UNIQUE INDEX uniq_odiseo_shopping_agent_message_position (conversation_id, position), PRIMARY KEY(id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_memory_fact (id INT AUTO_INCREMENT NOT NULL, subject VARCHAR(255) NOT NULL, fact_key VARCHAR(255) NOT NULL, fact_value LONGTEXT NOT NULL, category VARCHAR(32) NOT NULL, source_session VARCHAR(64) DEFAULT NULL, updated_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', INDEX idx_agent_memory_fact_updated (subject, updated_at), UNIQUE INDEX uniq_agent_memory_fact_subject_key (subject, fact_key), PRIMARY KEY(id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_order_item (id INT AUTO_INCREMENT NOT NULL, conversation_id INT NOT NULL, order_item_id INT NOT NULL, units INT NOT NULL, created_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', updated_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', INDEX IDX_4200E5069AC0396 (conversation_id), UNIQUE INDEX uniq_odiseo_shopping_agent_order_item_item (order_item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE72F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE9395C3F3 FOREIGN KEY (customer_id) REFERENCES sylius_customer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation ADD CONSTRAINT FK_507E31CE8D9F6D38 FOREIGN KEY (order_id) REFERENCES sylius_order (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message ADD CONSTRAINT FK_A96625579AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E5069AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E506E415FB15 FOREIGN KEY (order_item_id) REFERENCES sylius_order_item (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        if (!$this->isMySql()) {
            return;
        }

        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item DROP FOREIGN KEY FK_4200E5069AC0396');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item DROP FOREIGN KEY FK_4200E506E415FB15');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP FOREIGN KEY FK_507E31CE72F5A1AA');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP FOREIGN KEY FK_507E31CE9395C3F3');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_conversation DROP FOREIGN KEY FK_507E31CE8D9F6D38');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_message DROP FOREIGN KEY FK_A96625579AC0396');
        $this->addSql('DROP TABLE odiseo_shopping_agent_order_item');
        $this->addSql('DROP TABLE odiseo_shopping_agent_memory_fact');
        $this->addSql('DROP TABLE odiseo_shopping_agent_message');
        $this->addSql('DROP TABLE odiseo_shopping_agent_conversation');
        $this->addSql('DROP TABLE odiseo_shopping_agent_spend_entry');
    }

    private function typeComment(string $type): string
    {
        // @phpstan-ignore function.alreadyNarrowedType (only on DBAL 3)
        return method_exists(Type::class, 'requiresSQLCommentHint') ? sprintf(" COMMENT '(DC2Type:%s)'", $type) : '';
    }
}
