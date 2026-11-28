<?php

namespace Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;

/**
 * Asks variables marked with `#+secret(VAR ...)` without echoing the input. The public default of the
 * .env.dist is shown, a current value from the .env file never (only as "****").
 * A new value has to be entered twice; an empty answer keeps the displayed default or current value.
 */
class Secret extends AbstractExtension
{
    private const int MAX_ATTEMPTS = 3;

    public function getVariableValue(Companion $companion, Block $block, Variable $variable): ?string
    {
        if ($block->getAttribute('secret', $variable) === null) {
            return null;
        }

        $current = (string)($companion->getDefinedVariablesHash()[$variable->getName()] ?? '');
        $default = $current !== '' ? $current : (string)$variable->getValue();
        // The .env.dist default is public anyway, only a value from the .env file is masked.
        $preview = $current !== '' ? '****' : $default;
        $question = sprintf('<comment>%s</comment> ? ', $variable->getName()) . ($preview !== '' ? '(' . $preview . ') ' : '');

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $value = $companion->askHidden($question);
            if ($value === '') {
                return $default;
            }

            if ($companion->askHidden(sprintf('<comment>%s</comment> (repeat) ? ', $variable->getName())) === $value) {
                return $value;
            }

            $companion->writeln('<error>The values do not match, please try again.</error>');
        }

        throw new \RuntimeException(sprintf('The values for %s did not match %d times.', $variable->getName(), self::MAX_ATTEMPTS));
    }
}
