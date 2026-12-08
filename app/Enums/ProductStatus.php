<?php

namespace App\Enums;

/**
 * Represents the availability status of a product.
 */
enum ProductStatus: int
{
    case Inactive = 0;
    case Active = 1;

    /**
     * Get a human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Inactive => 'Inactive',
            self::Active => 'Active',
        };
    }

    /**
     * Resolve a status from an integer, numeric string, or label.
     */
    public static function tryFromInput(int|string|null $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || ctype_digit((string) $value)) {
            return self::tryFrom((int) $value);
        }

        return match (strtolower(trim($value))) {
            'active' => self::Active,
            'inactive' => self::Inactive,
            default => null,
        };
    }
}
