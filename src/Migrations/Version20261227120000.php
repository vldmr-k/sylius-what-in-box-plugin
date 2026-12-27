<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The plugin's tables. A shop that ran 1.x has them from its own diff migration: there the item code
 * only grows to 128 characters and the quantity defaults to 1.
 */
final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'What-in-box items, their translations and images (code of 128 characters)';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on MySQL/MariaDB.');

        if ($schema->hasTable('vldmrk_product_what_in_box')) {
            $this->addSql("ALTER TABLE vldmrk_product_what_in_box CHANGE code code VARCHAR(128) NOT NULL, CHANGE quantity quantity INT DEFAULT 1 NOT NULL COMMENT 'The number of items inside the box.'");

            return;
        }

        $this->addSql("CREATE TABLE vldmrk_product_what_in_box (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, code VARCHAR(128) NOT NULL, enabled TINYINT(1) NOT NULL, quantity INT DEFAULT 1 NOT NULL COMMENT 'The number of items inside the box.', position INT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_214A1EB77153098 (code), INDEX IDX_214A1EB4584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql('CREATE TABLE vldmrk_product_what_in_box_translation (id INT AUTO_INCREMENT NOT NULL, translatable_id INT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, locale VARCHAR(255) NOT NULL, INDEX IDX_E3933CEB2C2AC5D3 (translatable_id), UNIQUE INDEX vldmrk_product_what_in_box_translation_uniq_trans (translatable_id, locale), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE vldmrk_product_what_in_box_image (id INT AUTO_INCREMENT NOT NULL, owner_id INT NOT NULL, type VARCHAR(255) DEFAULT NULL, path VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_A23EA1027E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE vldmrk_product_what_in_box ADD CONSTRAINT FK_214A1EB4584665A FOREIGN KEY (product_id) REFERENCES sylius_product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vldmrk_product_what_in_box_translation ADD CONSTRAINT FK_E3933CEB2C2AC5D3 FOREIGN KEY (translatable_id) REFERENCES vldmrk_product_what_in_box (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vldmrk_product_what_in_box_image ADD CONSTRAINT FK_A23EA1027E3C61F9 FOREIGN KEY (owner_id) REFERENCES vldmrk_product_what_in_box (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on MySQL/MariaDB.');

        $this->addSql('DROP TABLE vldmrk_product_what_in_box_image');
        $this->addSql('DROP TABLE vldmrk_product_what_in_box_translation');
        $this->addSql('DROP TABLE vldmrk_product_what_in_box');
    }
}
