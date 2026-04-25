<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\TestCase;

final class BootstrapTest extends TestCase
{
    public function testMigrationAndFixtureArtifactsArePresent(): void
    {
        $migration = __DIR__.'/../migrations/Version20260423010100.php';
        $catalogMigration = __DIR__.'/../migrations/Version20260424020100.php';
        $imagesMigration = __DIR__.'/../migrations/Version20260424030100.php';
        $fixture = __DIR__.'/../src/DataFixtures/ProductFixture.php';
        $testFixture = __DIR__.'/fixtures/import_rows.php';

        self::assertFileExists($migration, 'Initial migration file is missing.');
        self::assertFileExists($catalogMigration, 'Catalog migration file is missing.');
        self::assertFileExists($imagesMigration, 'Image migration file is missing.');
        self::assertFileExists($fixture, 'Fixture file is missing.');
        self::assertFileExists($testFixture, 'Backend test fixture file is missing.');

        $migrationContent = (string) file_get_contents($migration);
        self::assertStringContainsString('CREATE TABLE products', $migrationContent);
        self::assertStringContainsString('uniq_products_external_code', $migrationContent);

        $catalogMigrationContent = (string) file_get_contents($catalogMigration);
        self::assertStringContainsString('product_attributes', $catalogMigrationContent);

        $imagesMigrationContent = (string) file_get_contents($imagesMigration);
        self::assertStringContainsString('product_images', $imagesMigrationContent);

        $fixtureContent = (string) file_get_contents($fixture);
        self::assertStringContainsString('SEED-TSHIRT-001', $fixtureContent);
        self::assertStringContainsString('SEED-LEGGINGS-002', $fixtureContent);
        self::assertStringContainsString('SEED-BERMUDA-003', $fixtureContent);

        $testFixtureData = require $testFixture;
        self::assertArrayHasKey('seed_valid', $testFixtureData);
        self::assertSame('EXT-001', $testFixtureData['seed_valid']['external_code']);
    }
}
