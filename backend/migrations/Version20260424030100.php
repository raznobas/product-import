<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260424030100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create product_images table for source URL and local path metadata';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE product_images (id SERIAL NOT NULL, product_id INT NOT NULL, source_url TEXT NOT NULL, path VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_product_images_product_id ON product_images (product_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_product_images_product_source ON product_images (product_id, source_url)');
        $this->addSql('ALTER TABLE product_images ADD CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE product_images');
    }
}
