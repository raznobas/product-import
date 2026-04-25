<?php

declare(strict_types=1);

namespace App\Service\Import;

final class DiscountCalculator
{
    public function calculate(string $price, string $purchasePrice): string
    {
        $priceValue = $this->toDecimal($price);
        $purchaseValue = $this->toDecimal($purchasePrice);

        if ($priceValue <= 0.0) {
            return '0.00';
        }

        $discount = (($priceValue - $purchaseValue) / $priceValue) * 100;
        if ($discount < 0.0) {
            $discount = 0.0;
        }

        return number_format(round($discount, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }

    public function toDecimal(string $value): float
    {
        $normalized = str_replace([' ', ','], ['', '.'], trim($value));
        if ($normalized === '' || !is_numeric($normalized)) {
            return 0.0;
        }

        return (float) $normalized;
    }
}
