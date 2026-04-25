<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImage;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class ProductFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $items = [
            [
                'externalCode' => 'SEED-TSHIRT-001',
                'name' => 'Seed T-Shirt Black M',
                'description' => 'Deterministic seed product for local bootstrap',
                'price' => '1290.00',
                'discount' => '32.00',
                'attributes' => ['Color' => 'Black', 'Size' => 'M'],
                'images' => [
                    [
                        'sourceUrl' => 'https://example.com/images/seed-tshirt.jpg',
                        'path' => '/uploads/products/SEED-TSHIRT-001/seed-tshirt.svg',
                    ],
                ],
            ],
            [
                'externalCode' => 'SEED-LEGGINGS-002',
                'name' => 'Seed Leggings Navy S',
                'description' => 'Deterministic seed product for tests',
                'price' => '990.00',
                'discount' => '25.00',
                'attributes' => ['Color' => 'Navy', 'Size' => 'S'],
                'images' => [
                    [
                        'sourceUrl' => 'https://example.com/images/seed-leggings.jpg',
                        'path' => '/uploads/products/SEED-LEGGINGS-002/seed-leggings.svg',
                    ],
                ],
            ],
            [
                'externalCode' => 'SEED-BERMUDA-003',
                'name' => 'Seed Bermuda Gray L',
                'description' => 'Deterministic seed product for list/card smoke checks',
                'price' => '1590.00',
                'discount' => '28.00',
                'attributes' => ['Color' => 'Gray', 'Size' => 'L'],
                'images' => [
                    [
                        'sourceUrl' => 'https://example.com/images/seed-bermuda.jpg',
                        'path' => '/uploads/products/SEED-BERMUDA-003/seed-bermuda.svg',
                    ],
                ],
            ],
        ];

        foreach ($items as $item) {
            $product = (new Product())
                ->setExternalCode($item['externalCode'])
                ->setName($item['name'])
                ->setDescription($item['description'])
                ->setPrice($item['price'])
                ->setDiscount($item['discount'])
                ->setCreatedAt(new \DateTimeImmutable())
                ->setUpdatedAt(new \DateTimeImmutable());

            foreach ($item['attributes'] as $name => $value) {
                $product->addAttribute((new ProductAttribute())->setName($name)->setValue($value));
            }

            foreach ($item['images'] as $imageData) {
                $this->writeSeedImage($imageData['path'], $item['name']);
                $product->addImage(
                    (new ProductImage())
                        ->setSourceUrl($imageData['sourceUrl'])
                        ->setPath($imageData['path'])
                );
            }

            $manager->persist($product);
        }

        $manager->flush();
    }

    private function writeSeedImage(string $publicPath, string $label): void
    {
        $relativePath = ltrim($publicPath, '/');
        $absolutePath = dirname(__DIR__, 2) . '/public/' . $relativePath;
        $directory = dirname($absolutePath);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Failed to create seed image directory.');
        }

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="420" viewBox="0 0 640 420"><rect width="640" height="420" fill="#e7eef8"/><rect x="32" y="32" width="576" height="356" rx="18" fill="#ffffff" stroke="#9fb3cc" stroke-width="3"/><text x="50%%" y="50%%" text-anchor="middle" dominant-baseline="middle" font-family="Arial, sans-serif" font-size="28" fill="#24364f">%s</text></svg>',
            htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        );

        if (file_put_contents($absolutePath, $svg) === false) {
            throw new \RuntimeException('Failed to write seed image.');
        }
    }
}
