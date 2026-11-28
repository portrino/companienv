<?php

namespace Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;
use Companienv\Extension;

/**
 * Asks `#+boolean(VAR ...)` as yes/no and writes it in the notation of the default (true/false, 1/0, yes/no, on/off).
 * Without a default, true/false is written; an invalid .env.dist default is reported before anything is asked.
 */
class Boolean extends AbstractExtension
{
    /**
     * @var array<int|string, array{string, string}> lower-case value => [true notation, false notation] (PHP turns "1" and "0" into int keys)
     */
    private const array NOTATIONS = [
        'true' => ['true', 'false'], 'false' => ['true', 'false'],
        '1' => ['1', '0'], '0' => ['1', '0'],
        'yes' => ['yes', 'no'], 'no' => ['yes', 'no'],
        'on' => ['on', 'off'], 'off' => ['on', 'off'],
    ];

    public function getVariableValue(Companion $companion, Block $block, Variable $variable): ?string
    {
        if ($block->getAttribute('boolean', $variable) === null) {
            return null;
        }

        $current = (string)($companion->getDefinedVariablesHash()[$variable->getName()] ?? '');
        $default = $current !== '' && isset(self::NOTATIONS[strtolower($current)]) ? $current : (string)$variable->getValue();
        [$true, $false] = self::NOTATIONS[strtolower($default)] ?? ['true', 'false'];
        $isTrue = strtolower($default) === $true;

        $answer = $companion->askConfirmation(sprintf('<comment>%s</comment> ? (%s) ', $variable->getName(), $isTrue ? 'yes' : 'no'), $isTrue);

        return $answer ? $true : $false;
    }

    public function isVariableRequiringValue(Companion $companion, Block $block, Variable $variable, ?string $currentValue = null): int
    {
        if ($block->getAttribute('boolean', $variable) === null) {
            return Extension::ABSTAIN;
        }

        $default = (string)$variable->getValue();
        if ($default !== '' && !isset(self::NOTATIONS[strtolower($default)])) {
            throw new \InvalidArgumentException(sprintf(
                'The default value "%s" of %s is invalid for #+boolean, expected one of: %s',
                $default,
                $variable->getName(),
                implode(', ', array_keys(self::NOTATIONS))
            ));
        }

        return Extension::ABSTAIN;
    }
}
