<?php

namespace Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;

/**
 * Offers the values of `#+choice(VAR ...):(value1 value2 ...)` as suggestions; any other value can be entered as well.
 */
class Choice extends AbstractExtension
{
    public function getVariableValue(Companion $companion, Block $block, Variable $variable): ?string
    {
        if (($attribute = $block->getAttribute('choice', $variable)) === null) {
            return null;
        }

        $current = (string)($companion->getDefinedVariablesHash()[$variable->getName()] ?? '');
        $default = $current !== '' ? $current : (string)$variable->getValue();
        $question = sprintf('<comment>%s</comment> ? ', $variable->getName()) . ($default !== '' ? '(' . $default . ') ' : '');

        return $companion->askWithSuggestions($question, array_values($attribute->getLabels()), $default);
    }
}
