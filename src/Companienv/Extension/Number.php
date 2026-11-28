<?php

namespace Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Attribute;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;
use Companienv\Extension;
use Companienv\IO\NumberValidator;

/**
 * Asks a whole number for `#+number(VAR ...)`, optionally within a range: `#+number(DB_PORT):(1 65535)`.
 * An invalid range or .env.dist default is reported before anything is asked or written.
 */
class Number extends AbstractExtension
{
    public function getVariableValue(Companion $companion, Block $block, Variable $variable): ?string
    {
        if (($attribute = $block->getAttribute('number', $variable)) === null) {
            return null;
        }

        [$min, $max] = self::range($attribute);
        $current = (string)($companion->getDefinedVariablesHash()[$variable->getName()] ?? '');
        $default = $current !== '' ? $current : (string)$variable->getValue();
        $question = sprintf('<comment>%s</comment> ? ', $variable->getName()) . ($default !== '' ? '(' . $default . ') ' : '');

        return $companion->askNumber($question, $default, $min, $max);
    }

    public function isVariableRequiringValue(Companion $companion, Block $block, Variable $variable, ?string $currentValue = null): int
    {
        if (($attribute = $block->getAttribute('number', $variable)) === null) {
            return Extension::ABSTAIN;
        }

        [$min, $max] = self::range($attribute);
        $default = (string)$variable->getValue();
        if ($default !== '' && ($error = NumberValidator::error($default, $min, $max)) !== null) {
            throw new \InvalidArgumentException(sprintf('The default value "%s" of %s is invalid for #+number: %s', $default, $variable->getName(), $error));
        }

        return Extension::ABSTAIN;
    }

    /**
     * @return array{int|null, int|null}
     */
    private static function range(Attribute $attribute): array
    {
        $labels = array_values($attribute->getLabels());
        if ($labels === []) {
            return [null, null];
        }

        if (count($labels) !== 2 || NumberValidator::error($labels[0]) !== null || NumberValidator::error($labels[1]) !== null || (int)$labels[0] > (int)$labels[1]) {
            throw new \InvalidArgumentException(sprintf('Invalid range "%s" for #+number(%s), expected two whole numbers "(min max)".', implode(' ', $labels), implode(' ', $attribute->getVariableNames())));
        }

        return [(int)$labels[0], (int)$labels[1]];
    }
}
