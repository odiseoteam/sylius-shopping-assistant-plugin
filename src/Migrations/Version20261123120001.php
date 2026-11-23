<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

/** The attributed order lines (PostgreSQL). Version20261123120000 is the same for MySQL and MariaDB. */
final class Version20261123120001 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant attributed order lines (PostgreSQL).';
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

        $this->addSql('CREATE SEQUENCE odiseo_shopping_agent_order_item_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE odiseo_shopping_agent_order_item (id INT NOT NULL, conversation_id INT NOT NULL, order_item_id INT NOT NULL, units INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_4200E5069AC0396 ON odiseo_shopping_agent_order_item (conversation_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_odiseo_shopping_agent_order_item_item ON odiseo_shopping_agent_order_item (order_item_id)');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E5069AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E506E415FB15 FOREIGN KEY (order_item_id) REFERENCES sylius_order_item (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        // @phpstan-ignore function.alreadyNarrowedType (only on DBAL 3)
        if (method_exists(Type::class, 'requiresSQLCommentHint')) {
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_order_item.created_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN odiseo_shopping_agent_order_item.updated_at IS \'(DC2Type:datetime_immutable)\'');
        }
    }

    public function down(Schema $schema): void
    {
        if (!$this->isPostgreSQL()) {
            return;
        }

        $this->addSql('DROP TABLE odiseo_shopping_agent_order_item');
        $this->addSql('DROP SEQUENCE odiseo_shopping_agent_order_item_id_seq');
    }
}
