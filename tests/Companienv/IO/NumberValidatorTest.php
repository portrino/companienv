<?php

namespace Companienv\IO;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NumberValidatorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int|null, int|null, string|null}>
     */
    public static function values(): iterable
    {
        yield 'valid port' => ['3306', 1, 65535, null];
        yield 'lower bound' => ['1', 1, 65535, null];
        yield 'upper bound' => ['65535', 1, 65535, null];
        yield 'negative without range' => ['-5', null, null, null];
        yield 'empty' => ['', 1, 65535, 'Required.'];
        yield 'below range' => ['0', 1, 65535, 'Must be at least 1.'];
        yield 'above range' => ['65536', 1, 65535, 'Must be at most 65535.'];
        yield 'decimal' => ['3306.5', null, null, 'Must be a whole number.'];
        yield 'exponent' => ['1e3', null, null, 'Must be a whole number.'];
        yield 'text' => ['abc', null, null, 'Must be a whole number.'];
        yield 'whitespace' => [' 3306', null, null, 'Must be a whole number.'];
    }

    #[DataProvider('values')]
    public function testValidatesWholeNumbersWithinTheRange(string $value, ?int $min, ?int $max, ?string $expectedError): void
    {
        self::assertSame($expectedError, NumberValidator::error($value, $min, $max));
    }
}
