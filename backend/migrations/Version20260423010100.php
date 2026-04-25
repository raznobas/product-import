<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260423010100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create products table with unique external_code and pricing fields';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE products (id SERIAL NOT NULL, external_code VARCHAR(120) NOT NULL, name VARCHAR(255) NOT NULL, description TEXT DEFAULT NULL, price NUMERIC(12, 2) NOT NULL, discount NUMERIC(8, 2) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_products_external_code ON products (external_code)');
        $this->addSql('CREATE INDEX idx_products_name ON products (name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE products');
    }
}
