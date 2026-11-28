<?php

namespace Companienv\DotEnv;

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Dotenv\Exception\FormatException;

/**
 * Splits a .env file into its entries (blank lines, comments and variables) while leaving
 * the parsing of values entirely to symfony/dotenv, so values are read exactly like at runtime.
 */
class Lexer
{
    /**
     * @return list<array{raw: string, name: string|null, value: string|null}> joining all "raw" with "\n" gives back the original contents
     *
     * @throws FormatException if the contents are not a valid .env file
     */
    public function entries(string $contents, string $path = '.env'): array
    {
        $dotenv = new Dotenv();
        $lines = explode("\n", $contents);
        $count = count($lines);
        $entries = [];

        for ($i = 0; $i < $count; $i++) {
            $raw = $lines[$i];
            $trimmed = trim($raw);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                $entries[] = ['raw' => $raw, 'name' => null, 'value' => null];
                continue;
            }

            // A quoted value may span several lines: extend the entry until symfony/dotenv can parse it.
            while (true) {
                try {
                    $parsed = $dotenv->parse($raw, $path);
                    break;
                } catch (FormatException $e) {
                    if ($i + 1 >= $count) {
                        throw $e;
                    }
                    $raw .= "\n" . $lines[++$i];
                }
            }

            $name = array_key_first($parsed);
            $entries[] = [
                'raw' => $raw,
                'name' => $name === null ? null : (string)$name,
                'value' => $name === null ? null : (string)$parsed[$name],
            ];
        }

        return $entries;
    }
}
