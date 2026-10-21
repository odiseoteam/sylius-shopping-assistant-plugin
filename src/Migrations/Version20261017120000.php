<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/**
 * What the admin edits: content versions and each channel's configuration, plus the spend
 * scope that gives a channel its own day cap.
 *
 * MySQL and MariaDB. Version20261017120001 is the same migration for PostgreSQL.
 */
final class Version20261017120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant admin: spend scope (MySQL).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE odiseo_agent_spend_entry ADD scope VARCHAR(64) DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_agent_spend_scope ON odiseo_agent_spend_entry (scope, spent_on)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_agent_spend_scope ON odiseo_agent_spend_entry');
        $this->addSql('ALTER TABLE odiseo_agent_spend_entry DROP scope');
    }

    private function typeComment(string $type): string
    {
        // @phpstan-ignore function.alreadyNarrowedType (only on DBAL 3)
        return method_exists(Type::class, 'requiresSQLCommentHint') ? sprintf(" COMMENT '(DC2Type:%s)'", $type) : '';
    }
}
