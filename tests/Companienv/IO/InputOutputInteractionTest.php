<?php

namespace Companienv\IO;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Covers the symfony/console fallback used without a real terminal; the laravel/prompts path needs a TTY.
 */
final class InputOutputInteractionTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function labels(): iterable
    {
        yield 'question with default' => ['<comment>DB_USER</comment> ? (root) ', 'root', 'DB_USER'];
        yield 'question without default' => ['<comment>DB_NAME</comment> ? ', '', 'DB_NAME'];
        yield 'default hint not matching the default' => ['<comment>DB_PASSWORD</comment> ? (****) ', '', 'DB_PASSWORD ? (****)'];
        yield 'plain text' => ['Enter pass phrase to protect the keys: ', '', 'Enter pass phrase to protect the keys:'];
    }

    #[DataProvider('labels')]
    public function testCleansUpLabelsForPrompts(string $question, string $default, string $expectedLabel): void
    {
        self::assertSame($expectedLabel, InputOutputInteraction::label($question, $default));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function confirmationLabels(): iterable
    {
        yield 'hint inside a tag' => ["<info>Let's fix this? (y) </info>", "Let's fix this?"];
        yield 'variable with yes/no hint' => ['<comment>APP_DEBUG</comment> ? (no) ', 'APP_DEBUG'];
        yield 'without hint' => ['Generate a new RSA key pair for JWT_PRIVATE, JWT_PUBLIC?', 'Generate a new RSA key pair for JWT_PRIVATE, JWT_PUBLIC?'];
    }

    #[DataProvider('confirmationLabels')]
    public function testRemovesTheHintFromConfirmationLabels(string $question, string $expectedLabel): void
    {
        self::assertSame($expectedLabel, InputOutputInteraction::confirmationLabel($question));
    }

    public function testAsksAndReturnsTheDefaultOnEnter(): void
    {
        $interaction = $this->interaction("\nmy-value\n");

        self::assertSame('root', $interaction->ask('DB_USER ? (root) ', 'root'));
        self::assertSame('my-value', $interaction->ask('DB_NAME ? '));
    }

    public function testAsksHidden(): void
    {
        self::assertSame('S3cr#t', $this->interaction("S3cr#t\n")->askHidden('DB_PASSWORD ? '));
    }

    public function testConfirmsWithYesByDefault(): void
    {
        $interaction = $this->interaction("\nn\n");

        self::assertTrue($interaction->askConfirmation("Let's fix this? (y) "));
        self::assertFalse($interaction->askConfirmation("Let's fix this? (y) "));
    }

    public function testListsTheSuggestionsAndAcceptsTheDefaultOrAnyOtherValue(): void
    {
        $output = new BufferedOutput();
        $interaction = $this->interaction("\nDevelopment/Local/AB\n", $output);

        self::assertSame('Production', $interaction->askWithSuggestions('CONTEXT ? (Production) ', ['Production', 'Development/Local'], 'Production'));
        self::assertSame('Development/Local/AB', $interaction->askWithSuggestions('CONTEXT ? ', ['Production', 'Development/Local']));
        self::assertStringContainsString("  - Production\n  - Development/Local\n", $output->fetch());
    }

    public function testAsksAgainUntilTheValidatorAcceptsTheAnswer(): void
    {
        $output = new BufferedOutput();
        $interaction = $this->interaction("/does/not/exist\n/tmp\n", $output);

        self::assertSame('/tmp', $interaction->ask('Path ? ', '', static fn(string $path): ?string => is_dir($path) ? null : 'The file "' . $path . '" does not exist.'));
        self::assertStringContainsString('The file "/does/not/exist" does not exist.', $output->fetch());
    }

    public function testRendersTheSummaryAsTable(): void
    {
        $output = new BufferedOutput();
        $this->interaction('', $output)->table(['Variable', 'Value'], [['DB_USER', 'root'], ['DB_PASSWORD', '****']]);

        $table = $output->fetch();
        self::assertMatchesRegularExpression('/\\|\\s*Variable\\s*\\|\\s*Value\\s*\\|/', $table);
        self::assertMatchesRegularExpression('/\\|\\s*DB_PASSWORD\\s*\\|\\s*\\*\\*\\*\\*\\s*\\|/', $table);
    }

    public function testUsesTheGivenConfirmationDefault(): void
    {
        $interaction = $this->interaction("\n\ny\n");

        self::assertFalse($interaction->askConfirmation('FEATURE ? (no) ', false));
        self::assertTrue($interaction->askConfirmation('FEATURE ? (yes) ', true));
        self::assertTrue($interaction->askConfirmation('FEATURE ? (no) ', false));
    }

    public function testAsksANumberAgainUntilItIsValid(): void
    {
        $output = new BufferedOutput();
        $interaction = $this->interaction("abc\n0\n\n42\n", $output);

        self::assertSame('42', $interaction->askNumber('DB_PORT ? ', '', 1, 65535));
        $messages = $output->fetch();
        self::assertStringContainsString('Must be a whole number.', $messages);
        self::assertStringContainsString('Must be at least 1.', $messages);
        self::assertStringContainsString('Required.', $messages);
    }

    public function testKeepsTheDefaultNumberOnEnter(): void
    {
        self::assertSame('3306', $this->interaction("\n")->askNumber('DB_PORT ? (3306) ', '3306', 1, 65535));
    }

    public function testReturnsTheDefaultsWithoutListingSuggestionsWhenNotInteractive(): void
    {
        $output = new BufferedOutput();
        $interaction = $this->interaction('', $output, false);

        self::assertTrue($interaction->askConfirmation("Let's fix this? (y) "));
        self::assertSame('root', $interaction->ask('DB_USER ? (root) ', 'root'));
        self::assertSame('', $interaction->askHidden('DB_PASSWORD ? (changeme) '));
        self::assertSame('Production', $interaction->askWithSuggestions('CONTEXT ? (Production) ', ['Production', 'Development/Local'], 'Production'));
        self::assertSame('3306', $interaction->askNumber('DB_PORT ? (3306) ', '3306', 1, 65535));
        self::assertStringNotContainsString('Development/Local', $output->fetch());
    }

    private function interaction(string $keystrokes, BufferedOutput $output = new BufferedOutput(), bool $interactive = true): InputOutputInteraction
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, $keystrokes);
        rewind($stream);
        $input = new ArrayInput([]);
        $input->setStream($stream);
        $input->setInteractive($interactive);

        return new InputOutputInteraction($input, $output, false);
    }
}
