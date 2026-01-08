<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251120152605 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE messenger_messages');
        $this->addSql('ALTER TABLE commande ADD payment_method VARCHAR(20) NOT NULL, ADD total NUMERIC(10, 2) NOT NULL, ADD shipping_cost NUMERIC(10, 2) NOT NULL, ADD shipping_method VARCHAR(20) NOT NULL, ADD firstname VARCHAR(100) NOT NULL, ADD lastname VARCHAR(100) NOT NULL, ADD phone VARCHAR(20) NOT NULL, ADD address VARCHAR(255) NOT NULL, ADD postal VARCHAR(10) NOT NULL, ADD city VARCHAR(100) NOT NULL, ADD country VARCHAR(100) NOT NULL, CHANGE status status VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE commande_product DROP FOREIGN KEY FK_25F1760D4584665A');
        $this->addSql('ALTER TABLE commande_product DROP FOREIGN KEY FK_25F1760D82EA2E54');
        $this->addSql('DROP INDEX IDX_25F1760D4584665A ON commande_product');
        $this->addSql('ALTER TABLE commande_product ADD id INT AUTO_INCREMENT NOT NULL, ADD product_name VARCHAR(255) NOT NULL, ADD price NUMERIC(10, 2) NOT NULL, ADD quantity INT NOT NULL, DROP PRIMARY KEY, ADD PRIMARY KEY (id)');
        $this->addSql('ALTER TABLE commande_product ADD CONSTRAINT FK_25F1760D82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, headers LONGTEXT CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, queue_name VARCHAR(190) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), INDEX IDX_75EA56E0FB7336F0 (queue_name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commande DROP payment_method, DROP total, DROP shipping_cost, DROP shipping_method, DROP firstname, DROP lastname, DROP phone, DROP address, DROP postal, DROP city, DROP country, CHANGE status status VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE commande_product MODIFY id INT NOT NULL');
        $this->addSql('ALTER TABLE commande_product DROP FOREIGN KEY FK_25F1760D82EA2E54');
        $this->addSql('DROP INDEX `PRIMARY` ON commande_product');
        $this->addSql('ALTER TABLE commande_product DROP id, DROP product_name, DROP price, DROP quantity');
        $this->addSql('ALTER TABLE commande_product ADD CONSTRAINT FK_25F1760D4584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commande_product ADD CONSTRAINT FK_25F1760D82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_25F1760D4584665A ON commande_product (product_id)');
        $this->addSql('ALTER TABLE commande_product ADD PRIMARY KEY (commande_id, product_id)');
    }
}
