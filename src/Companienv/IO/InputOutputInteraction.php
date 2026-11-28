<?php

namespace Companienv\IO;

use Laravel\Prompts\Prompt;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Question\Question;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\note;
use function Laravel\Prompts\number;
use function Laravel\Prompts\password;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\suggest;
use function Laravel\Prompts\table;
use function Laravel\Prompts\text;

/**
 * Asks with laravel/prompts in a real terminal and falls back to plain symfony/console questions
 * where prompts cannot render (non-interactive, piped input, Windows without WSL).
 */
class InputOutputInteraction implements Interaction
{
    private readonly bool $usePrompts;

    public function __construct(private readonly InputInterface $input, private readonly OutputInterface $output, ?bool $usePrompts = null)
    {
        $this->usePrompts = $usePrompts ?? ($this->input->isInteractive() && PHP_OS_FAMILY !== 'Windows' && stream_isatty(STDIN));

        if ($this->usePrompts) {
            Prompt::setOutput($this->output);
        }
    }

    public function askConfirmation(string $question, bool $default = true): bool
    {
        if ($this->usePrompts) {
            return confirm(label: self::confirmationLabel($question), default: $default);
        }

        return (bool)(new QuestionHelper())->ask($this->input, $this->output, new ConfirmationQuestion($question, $default));
    }

    public function ask(string $question, string $default = '', ?callable $validator = null): string
    {
        if ($this->usePrompts) {
            return text(label: self::label($question, $default), default: $default, validate: $validator);
        }

        $symfonyQuestion = new Question($question, $default);
        if ($validator !== null) {
            $symfonyQuestion->setValidator(self::throwingValidator($validator));
        }
        $answer = (new QuestionHelper())->ask($this->input, $this->output, $symfonyQuestion);

        if ($answer === null || ($answer === '' && $default !== '')) {
            return $this->ask($question, $default, $validator);
        }

        return $answer;
    }

    /**
     * Turns a validator returning an error message into one throwing it, as symfony/console and Composer expect.
     *
     * @param callable(string): ?string $validator
     *
     * @return \Closure(?string): string
     */
    public static function throwingValidator(callable $validator): \Closure
    {
        return static function (?string $answer) use ($validator): string {
            if (($error = $validator((string)$answer)) !== null) {
                throw new \InvalidArgumentException($error);
            }

            return (string)$answer;
        };
    }

    public function askHidden(string $question): string
    {
        if ($this->usePrompts) {
            return password(label: self::label($question));
        }

        return (string)(new QuestionHelper())->ask($this->input, $this->output, (new Question($question))->setHidden(true));
    }

    public function askWithSuggestions(string $question, array $suggestions, string $default = ''): string
    {
        if ($this->usePrompts) {
            // The default is a placeholder, a prefilled value would filter the list down to the default.
            $answer = suggest(
                label: self::label($question, $default),
                options: $suggestions,
                placeholder: $default,
                scroll: 10,
                hint: 'Pick with the arrow keys or type any other value.',
            );

            return $answer !== '' ? $answer : $default;
        }

        if ($this->input->isInteractive()) {
            $this->writeln(self::suggestionList($suggestions));
        }
        $answer = (new QuestionHelper())->ask($this->input, $this->output, (new Question($question, $default))->setAutocompleterValues($suggestions));

        return (string)$answer;
    }

    public function askNumber(string $question, string $default = '', ?int $min = null, ?int $max = null): string
    {
        if ($this->usePrompts) {
            return (string)number(
                label: self::label($question, $default),
                default: $default,
                required: $default === '',
                validate: static fn(int|string $value): ?string => NumberValidator::error((string)$value, $min, $max),
                hint: 'Use the arrow keys to count up or down.',
                min: $min,
                max: $max,
            );
        }

        $question = (new Question($question, $default))->setValidator(self::throwingValidator(static fn(string $answer): ?string => NumberValidator::error($answer, $min, $max)));

        return (string)(new QuestionHelper())->ask($this->input, $this->output, $question);
    }

    /**
     * @param list<string> $suggestions
     *
     * @return list<string>
     */
    public static function suggestionList(array $suggestions): array
    {
        return array_map(static fn(string $suggestion): string => '  - ' . $suggestion, $suggestions);
    }

    public function section(string $title, string $description): void
    {
        if (!$this->usePrompts) {
            $this->writeln(self::sectionLines($title, $description));

            return;
        }

        if ($title !== '') {
            intro($title);
        }
        if ($description !== '') {
            note($description);
        }
    }

    /**
     * The plain-text section used without laravel/prompts.
     *
     * @return list<string>
     */
    public static function sectionLines(string $title, string $description): array
    {
        return [
            ...($title !== '' ? ['', '<info>' . $title . '</info>'] : []),
            ...($description !== '' ? [$description] : []),
            '',
        ];
    }

    public function table(array $headers, array $rows): void
    {
        if ($this->usePrompts) {
            table($headers, $rows);

            return;
        }

        $this->writeln('');
        (new Table($this->output))->setHeaders($headers)->setRows($rows)->render();
    }

    /**
     * The plain-text table used where no table can be rendered, e.g. "DB_USER: root".
     *
     * @param list<list<string>> $rows
     *
     * @return list<string>
     */
    public static function tableLines(array $rows): array
    {
        return ['', ...array_map(static fn(array $row): string => implode(': ', $row), $rows), ''];
    }

    public function spin(string $message, \Closure $task): void
    {
        if ($this->usePrompts) {
            spin($task, $message);

            return;
        }

        $this->writeln($message);
        $task();
    }

    public function writeln(array|string $messageOrMessages): void
    {
        $this->output->writeln($messageOrMessages);
    }

    /**
     * Prompts renders plain labels in a box and shows the default itself,
     * so console tags, a trailing "(default)" and the trailing " ?" of e.g. "DB_USER ? (root)" are removed.
     */
    /**
     * @internal public for the tests only
     */
    public static function confirmationLabel(string $question): string
    {
        // Prompts shows the selected default itself, so a "(y)" / "(yes)" hint at the end is removed as well.
        return self::label((string)preg_replace('/\s*\([^()]*\)\s*$/', '', strip_tags($question)));
    }

    /**
     * @internal public for the tests only
     */
    public static function label(string $question, string $default = ''): string
    {
        $label = trim(strip_tags($question));
        $suffix = ' (' . $default . ')';
        if ($default !== '' && str_ends_with($label, $suffix)) {
            $label = substr($label, 0, -strlen($suffix));
        }

        return str_ends_with($label, ' ?') ? substr($label, 0, -2) : $label;
    }
}
