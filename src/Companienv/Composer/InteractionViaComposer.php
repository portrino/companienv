<?php

namespace Companienv\Composer;

use Companienv\IO\InputOutputInteraction;
use Companienv\IO\Interaction;
use Companienv\IO\NumberValidator;
use Composer\IO\IOInterface;

class InteractionViaComposer implements Interaction
{
    private IOInterface $io;

    public function __construct(IOInterface $io)
    {
        $this->io = $io;
    }

    public function askConfirmation(string $question, bool $default = true): bool
    {
        if (!$this->io->isInteractive()) {
            $this->writeln($default ? 'Automatically confirmed in non-interactive mode' : 'Automatically declined in non-interactive mode');

            return $default;
        }

        return $this->io->askConfirmation($question, $default);
    }

    public function ask(string $question, string $default = ''): string
    {
        if (!$this->io->isInteractive()) {
            $this->writeln(sprintf('Automatically returned "%s" in non-interactive mode', $default));

            return $default;
        }

        return $this->io->ask($question, $default);
    }

    public function askHidden(string $question): string
    {
        if (!$this->io->isInteractive()) {
            return '';
        }

        return (string)$this->io->askAndHideAnswer($question);
    }

    public function askWithSuggestions(string $question, array $suggestions, string $default = ''): string
    {
        if ($this->io->isInteractive()) {
            $this->writeln(InputOutputInteraction::suggestionList($suggestions));
        }

        return $this->ask($question, $default);
    }

    public function askNumber(string $question, string $default = '', ?int $min = null, ?int $max = null): string
    {
        if (!$this->io->isInteractive()) {
            return $this->ask($question, $default);
        }

        return (string)$this->io->askAndValidate($question, static function (?string $answer) use ($min, $max): string {
            if (($error = NumberValidator::error((string)$answer, $min, $max)) !== null) {
                throw new \InvalidArgumentException($error);
            }

            return (string)$answer;
        }, null, $default);
    }

    public function writeln(array|string $messageOrMessages): void
    {
        $this->io->write($messageOrMessages);
    }
}
