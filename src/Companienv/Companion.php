<?php

namespace Companienv;

use Companienv\DotEnv\Block;
use Companienv\DotEnv\File;
use Companienv\DotEnv\MissingVariable;
use Companienv\DotEnv\Parser;
use Companienv\DotEnv\Writer;
use Companienv\IO\FileSystem\FileSystem;
use Companienv\IO\Interaction;
use Symfony\Component\Dotenv\Dotenv;

class Companion
{
    private FileSystem $fileSystem;
    private Interaction $interaction;
    private File $reference;
    private Extension $extension;
    private string $envFileName;

    public function __construct(FileSystem $fileSystem, Interaction $interaction, Extension $extension, string $envFileName = '.env', string $distFileName = '.env.dist')
    {
        $this->fileSystem = $fileSystem;
        $this->interaction = $interaction;
        $this->extension = $extension;
        $this->reference = (new Parser())->parse($fileSystem, $distFileName);
        $this->envFileName = $envFileName;
    }

    public function fillGaps(): void
    {
        $missingVariables = $this->getVariablesRequiringValues();
        if (count($missingVariables) === 0) {
            return;
        }

        $this->interaction->writeln(sprintf(
            'It looks like you are missing some configuration (%d variables). I will help you to sort this out.',
            count($missingVariables)
        ));

        if (!$this->askConfirmation('<info>Let\'s fix this? (y) </info>')) {
            $this->interaction->writeln([
                '',
                '<comment>I let you think about it then. Re-run the command to get started again.</comment>',
                '',
            ]);

            return;
        }

        $blocks = array_values(array_filter(
            $this->reference->getBlocks(),
            static fn(Block $block): bool => count($block->getVariablesInBlock($missingVariables)) > 0
        ));
        foreach ($blocks as $index => $block) {
            $this->fillBlockGaps($block, $missingVariables, sprintf('[%d/%d] ', $index + 1, count($blocks)));
        }
    }

    /**
     * @param MissingVariable[] $missingVariables
     * @param string $progress e.g. "[2/5] ", shown in front of the block title
     */
    private function fillBlockGaps(Block $block, array $missingVariables, string $progress): void
    {
        $variablesInBlock = $block->getVariablesInBlock($missingVariables);
        if (count($variablesInBlock) === 0) {
            return;
        }

        if ($block->getTitle() !== '') {
            $this->interaction->writeln([
                '',
                '<info>' . $progress . $block->getTitle() . '</info>',
            ]);
        }

        if ($block->getDescription() !== '') {
            $this->interaction->writeln($block->getDescription());
        }

        $this->interaction->writeln('');

        foreach ($block->getVariables() as $variable) {
            if (isset($missingVariables[$variable->getName()])) {
                $this->writeVariable($variable->getName(), $this->extension->getVariableValue($this, $block, $variable));
            }
        }
    }

    private function writeVariable(string $name, ?string $value = null): void
    {
        $contents = $this->fileSystem->exists($this->envFileName) ? $this->fileSystem->getContents($this->envFileName) : '';

        $this->fileSystem->write($this->envFileName, (new Writer())->withVariable($contents, $name, (string)$value, $this->envFileName));
    }

    /**
     * @return MissingVariable[]
     */
    private function getVariablesRequiringValues(): array
    {
        $variablesInFile = $this->getDefinedVariablesHash();
        $missingVariables = [];

        foreach ($this->reference->getBlocks() as $block) {
            foreach ($block->getVariables() as $variable) {
                $currentValue = $variablesInFile[$variable->getName()] ?? null;

                if ($this->extension->isVariableRequiringValue($this, $block, $variable, $currentValue) === Extension::VARIABLE_REQUIRED) {
                    $missingVariables[$variable->getName()] = new MissingVariable($variable, $currentValue);
                }
            }
        }

        return $missingVariables;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinedVariablesHash(): array
    {
        $variablesInFile = [];
        if ($this->fileSystem->exists($this->envFileName)) {
            $dotEnv = new Dotenv();
            $variablesInFile = $dotEnv->parse($this->fileSystem->getContents($this->envFileName), $this->envFileName);
        }

        return $variablesInFile;
    }

    public function askConfirmation(string $question, bool $default = true): bool
    {
        return $this->interaction->askConfirmation($question, $default);
    }

    /**
     * @param (callable(string): ?string)|null $validator returns an error message for an invalid answer, which is then asked again
     */
    public function ask(string $question, string $default = '', ?callable $validator = null): string
    {
        return $this->interaction->ask($question, $default, $validator);
    }

    public function askHidden(string $question): string
    {
        return $this->interaction->askHidden($question);
    }

    /**
     * @param list<string> $suggestions
     */
    public function askWithSuggestions(string $question, array $suggestions, string $default = ''): string
    {
        return $this->interaction->askWithSuggestions($question, $suggestions, $default);
    }

    public function askNumber(string $question, string $default = '', ?int $min = null, ?int $max = null): string
    {
        return $this->interaction->askNumber($question, $default, $min, $max);
    }

    /**
     * @param \Closure(): void $task
     */
    public function spin(string $message, \Closure $task): void
    {
        $this->interaction->spin($message, $task);
    }

    /**
     * @param string|string[] $messageOrMessages
     */
    public function writeln(array|string $messageOrMessages): void
    {
        $this->interaction->writeln($messageOrMessages);
    }

    public function getFileSystem(): FileSystem
    {
        return $this->fileSystem;
    }
}
