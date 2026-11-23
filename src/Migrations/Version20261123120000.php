<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractMigration;

/** The attributed order lines (MySQL and MariaDB). Version20261123120001 is the same for PostgreSQL. */
final class Version20261123120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shopping assistant attributed order lines (MySQL).';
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

        $this->addSql('CREATE TABLE odiseo_shopping_agent_order_item (id INT AUTO_INCREMENT NOT NULL, conversation_id INT NOT NULL, order_item_id INT NOT NULL, units INT NOT NULL, created_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', updated_at DATETIME NOT NULL' . $this->typeComment('datetime_immutable') . ', INDEX IDX_4200E5069AC0396 (conversation_id), UNIQUE INDEX uniq_odiseo_shopping_agent_order_item_item (order_item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E5069AC0396 FOREIGN KEY (conversation_id) REFERENCES odiseo_shopping_agent_conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE odiseo_shopping_agent_order_item ADD CONSTRAINT FK_4200E506E415FB15 FOREIGN KEY (order_item_id) REFERENCES sylius_order_item (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        if (!$this->isMySql()) {
            return;
        }

        $this->addSql('DROP TABLE odiseo_shopping_agent_order_item');
    }

    private function typeComment(string $type): string
    {
        // @phpstan-ignore function.alreadyNarrowedType (only on DBAL 3)
        return method_exists(Type::class, 'requiresSQLCommentHint') ? sprintf(" COMMENT '(DC2Type:%s)'", $type) : '';
    }
}
