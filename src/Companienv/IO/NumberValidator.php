<?php

namespace Companienv\IO;

/**
 * Validates whole numbers for the "number" extension, shared by all interactions and the .env.dist check.
 */
final class NumberValidator
{
    /**
     * @return string|null the error message, null if the value is valid
     */
    public static function error(string $value, ?int $min = null, ?int $max = null): ?string
    {
        if ($value === '') {
            return 'Required.';
        }

        // is_numeric() would accept "3306.5" or "1e3", which are no valid ports, counts or the like.
        if (preg_match('/\A-?\d+\z/', $value) !== 1) {
            return 'Must be a whole number.';
        }

        if ($min !== null && (int)$value < $min) {
            return 'Must be at least ' . $min . '.';
        }

        if ($max !== null && (int)$value > $max) {
            return 'Must be at most ' . $max . '.';
        }

        return null;
    }
}
