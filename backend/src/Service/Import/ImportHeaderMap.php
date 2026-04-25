<?php

declare(strict_types=1);

namespace App\Service\Import;

final class ImportHeaderMap
{
    public const EXTERNAL_CODE = 'external_code';
    public const NAME = 'name';
    public const DESCRIPTION = 'description';
    public const PRICE = 'price';
    public const PURCHASE_PRICE = 'purchase_price';

    private const ADDITIONAL_PREFIXES = [
        'доп. поле:',
        'доп поле:',
        'additional field:',
    ];

    private const REQUIRED_ALIASES = [
        self::EXTERNAL_CODE => [
            'внешний код',
            'код',
        ],
        self::NAME => [
            'наименование',
        ],
        self::DESCRIPTION => [
            'описание',
        ],
        self::PRICE => [
            'цена: цена продажи',
            'цена продажи',
            'цена',
        ],
        self::PURCHASE_PRICE => [
            'закупочная цена',
            'себестоимость',
        ],
    ];

    /**
     * @return list<string>
     */
    public static function requiredHeaders(): array
    {
        return [
            self::EXTERNAL_CODE,
            self::NAME,
            self::DESCRIPTION,
            self::PRICE,
            self::PURCHASE_PRICE,
        ];
    }

    public static function normalize(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = str_replace(["\n", "\r", "\t"], ' ', $header);
        $header = preg_replace('/\s+/', ' ', $header) ?? $header;

        return str_replace(' ', '_', $header);
    }

    public static function resolveRequiredHeader(string $header): ?string
    {
        $normalized = self::normalize($header);
        if (in_array($normalized, self::requiredHeaders(), true)) {
            return $normalized;
        }

        foreach (self::REQUIRED_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === self::normalize($alias)) {
                    return $canonical;
                }
            }
        }

        return null;
    }

    public static function isAdditionalField(string $header): bool
    {
        $normalized = mb_strtolower(trim($header));
        foreach (self::ADDITIONAL_PREFIXES as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function additionalFieldName(string $header): string
    {
        $raw = trim($header);
        $pos = mb_strpos($raw, ':');
        if ($pos === false) {
            return $raw;
        }

        return trim(mb_substr($raw, $pos + 1));
    }
}