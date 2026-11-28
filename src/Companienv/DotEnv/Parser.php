<?php

namespace Companienv\DotEnv;

use Companienv\IO\FileSystem\FileSystem;

class Parser
{
    public function parse(FileSystem $fileSystem, string $path): File
    {
        $blocks = [];

        /** @var Block|null $block */
        $block = null;
        foreach ((new Lexer())->entries($fileSystem->getContents($path), $path) as $number => $entry) {
            $line = trim($entry['raw']);
            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '#')) {
                // We see a title
                if (str_starts_with($line, '##')) {
                    $block = new Block(trim($line, '# '));
                    $blocks[] = $block;
                } elseif (str_starts_with($line, '#~')) {
                    // Ignore this comment.
                } elseif ($block !== null) {
                    if (str_starts_with($line, '#+')) {
                        $block->addAttribute($this->parseAttribute(substr($line, 2)));
                    } elseif (substr($line, 1, 1) === ' ') {
                        $block->appendToDescription(trim($line, '# '));
                    }
                }
            } elseif ($entry['name'] !== null) {
                if ($block === null) {
                    $blocks[] = $block = new Block();
                }

                $block->addVariable(new Variable($entry['name'], (string)$entry['value']));
            } else {
                throw new \InvalidArgumentException(sprintf(
                    'The entry %d of the file %s is invalid: %s',
                    $number,
                    $path,
                    $line
                ));
            }
        }

        return new File('', $blocks);
    }

    private function parseAttribute(string $string): Attribute
    {
        $variableNameRegex = '[A-Z0-9_]+';

        /**
         * @example [1 => 'only-if', 2 => 'FOO', 5 => 'BAR=value BAZ=other'] for "only-if(FOO):(BAR=value BAZ=other)"
         * @example [1 => 'choice', 2 => 'CONTEXT', 5 => 'Production Development/Local'] for "choice(CONTEXT):(Production Development/Local)"
         */
        $matches = [];
        if (preg_match('/^([a-z0-9-]+)\(((' . $variableNameRegex . ' ?)*)\)(:\(([^)]*)\))?$/', $string, $matches) !== 1) {
            throw new \RuntimeException(sprintf(
                'Unable to parse the given attribute: %s',
                $string
            ));
        }

        $labels = [];
        if (isset($matches[5])) {
            // "choice" and "number" list plain values, all other attributes map variables to values (VAR=value).
            $labels = in_array($matches[1], ['choice', 'number'], true)
                ? array_values(array_filter(explode(' ', $matches[5]), static fn(string $option): bool => $option !== ''))
                : $this->dotEnvMappingToKeyBasedMapping($matches[5]);
        }

        return new Attribute($matches[1], explode(' ', $matches[2]), $labels);
    }

    /**
     * @return array<string, mixed>
     */
    private function dotEnvMappingToKeyBasedMapping(string $dotEnvMapping): array
    {
        $mapping = [];
        $envMappings = explode(' ', $dotEnvMapping);

        foreach ($envMappings as $envMapping) {
            if (!str_contains($envMapping, '=')) {
                throw new \RuntimeException(sprintf(
                    'Could not parse attribute mapping "%s"',
                    $dotEnvMapping
                ));
            }

            [$key, $value] = explode('=', $envMapping, 2);
            $mapping[$key] = $value;
        }

        return $mapping;
    }
}
