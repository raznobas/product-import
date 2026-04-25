<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260424020100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create product_attributes table for dynamic additional fields';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE product_attributes (id SERIAL NOT NULL, product_id INT NOT NULL, name VARCHAR(255) NOT NULL, value TEXT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_product_attributes_product_id ON product_attributes (product_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_product_attributes_product_name ON product_attributes (product_id, name)');
        $this->addSql('ALTER TABLE product_attributes ADD CONSTRAINT fk_product_attributes_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE product_attributes');
    }
}
