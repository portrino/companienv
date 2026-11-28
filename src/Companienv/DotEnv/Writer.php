<?php

namespace Companienv\DotEnv;

use Symfony\Component\Dotenv\Dotenv;

/**
 * Sets a single variable in .env contents. All other lines are kept byte for byte, and the result
 * is verified with symfony/dotenv before it is returned, so a value can never be stored broken.
 */
class Writer
{
    public function withVariable(string $contents, string $name, string $value, string $path = '.env'): string
    {
        $line = $name . '=' . self::quote($value);
        $entries = (new Lexer())->entries($contents, $path);

        $index = null;
        foreach ($entries as $i => $entry) {
            if ($entry['name'] === $name) {
                $index = $i;
            }
        }

        if ($index !== null) {
            $export = preg_match('/^\s*export\s/', $entries[$index]['raw']) === 1 ? 'export ' : '';
            $entries[$index]['raw'] = $export . $line;
            $result = implode("\n", array_column($entries, 'raw'));
        } else {
            $separator = ($contents === '' || str_ends_with($contents, "\n")) ? '' : "\n";
            $result = $contents . $separator . $line . "\n";
        }

        $this->verify($contents, $result, $name, $value, $path);

        return $result;
    }

    /**
     * Plain values stay unquoted, everything else is single-quoted (literal in dotenv),
     * a single quote itself is written as a concatenated "'" segment: it's => 'it'"'"'s'.
     */
    public static function quote(string $value): string
    {
        if (preg_match('/\A[A-Za-z0-9_.,:\/@+=-]*\z/', $value) === 1) {
            return $value;
        }

        return "'" . str_replace("'", "'\"'\"'", $value) . "'";
    }

    private function verify(string $before, string $after, string $name, string $value, string $path): void
    {
        $dotenv = new Dotenv();
        $parsed = $dotenv->parse($after, $path);
        $expectedNames = array_unique([...array_keys($dotenv->parse($before, $path)), $name]);
        $actualNames = array_keys($parsed);
        sort($expectedNames);
        sort($actualNames);

        if (($parsed[$name] ?? null) !== $value || $expectedNames !== $actualNames) {
            throw new \RuntimeException(sprintf('Could not safely write the variable "%s" to %s, the file was left unchanged.', $name, $path));
        }
    }
}
