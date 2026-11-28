<?php

namespace Companienv\IO;

class InMemoryInteraction implements Interaction
{
    /**
     * A question-answer mapping.
     *
     * @var array<string, mixed>
     */
    private array $answers;

    private string $buffer = '';

    /**
     * @param array<string, mixed> $answers
     */
    public function __construct(array $answers = [])
    {
        $this->answers = $answers;
    }

    public function askConfirmation(string $question, bool $default = true): bool
    {
        $answer = strtolower(trim($this->ask($question)));

        return $answer === '' ? $default : in_array($answer, ['y', 'yes', 'true', '1'], true);
    }

    public function ask(string $question, string $default = '', ?callable $validator = null): string
    {
        $normalizedKey = trim(strip_tags($question));
        $this->buffer .= trim(strip_tags($question)) . "\n";

        if (isset($this->answers[$normalizedKey])) {
            // An invalid answer would be asked again forever, so the test fails with the validation error instead.
            if ($validator !== null && ($error = $validator($this->answers[$normalizedKey])) !== null) {
                throw new \RuntimeException(sprintf('Invalid answer for question "%s": %s', $normalizedKey, $error));
            }

            return $this->answers[$normalizedKey];
        }

        throw new \RuntimeException(sprintf(
            'No answer for question "%s"',
            $normalizedKey
        ));
    }

    public function askHidden(string $question): string
    {
        return $this->ask($question);
    }

    public function askWithSuggestions(string $question, array $suggestions, string $default = ''): string
    {
        return $this->ask($question, $default);
    }

    public function askNumber(string $question, string $default = '', ?int $min = null, ?int $max = null): string
    {
        return $this->ask($question, $default);
    }

    public function section(string $title, string $description): void
    {
        $this->writeln(InputOutputInteraction::sectionLines($title, $description));
    }

    public function table(array $headers, array $rows): void
    {
        $this->writeln(InputOutputInteraction::tableLines($rows));
    }

    public function spin(string $message, \Closure $task): void
    {
        $this->writeln($message);
        $task();
    }

    public function writeln(array|string $messageOrMessages): void
    {
        if (!is_array($messageOrMessages)) {
            $messageOrMessages = [$messageOrMessages];
        }

        $this->buffer .= implode("\n", $messageOrMessages) . "\n";
    }

    public function getBuffer(): string
    {
        return $this->buffer;
    }
}
