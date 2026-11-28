<?php

namespace Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Attribute;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;
use Companienv\IO\FileSystem\NativePhpFileSystem;
use Companienv\IO\Interaction;
use PHPUnit\Framework\TestCase;

final class SecretTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-secret-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        file_put_contents($this->directory . '/.env.dist', '');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter([$this->directory . '/.env.dist', $this->directory . '/.env'], is_file(...)));
        rmdir($this->directory);
    }

    public function testIgnoresVariablesWithoutTheSecretAttribute(): void
    {
        $variable = new Variable('DB_PASSWORD', '');

        self::assertNull((new Secret())->getVariableValue($this->companion([]), new Block('Database', '', [$variable]), $variable));
    }

    public function testAsksAgainIfTheRepetitionDoesNotMatch(): void
    {
        self::assertSame('second', (new Secret())->getVariableValue($this->companion(['first', 'typo', 'second', 'second']), ...$this->secretBlock('')));
    }

    public function testShowsAndKeepsTheDefaultIfNothingIsEntered(): void
    {
        $companion = $this->companion([''], ['<comment>DB_PASSWORD</comment> ? (changeme) ']);

        self::assertSame('changeme', (new Secret())->getVariableValue($companion, ...$this->secretBlock('changeme')));
    }

    public function testMasksACurrentValueAndKeepsItIfNothingIsEntered(): void
    {
        file_put_contents($this->directory . '/.env', "DB_PASSWORD='real-secret'\n");
        $companion = $this->companion([''], ['<comment>DB_PASSWORD</comment> ? (****) ']);

        self::assertSame('real-secret', (new Secret())->getVariableValue($companion, ...$this->secretBlock('changeme')));
    }

    public function testGivesUpAfterThreeMismatches(): void
    {
        $this->expectException(\RuntimeException::class);

        (new Secret())->getVariableValue($this->companion(['a', 'b', 'a', 'b', 'a', 'b']), ...$this->secretBlock(''));
    }

    /**
     * @return array{Block, Variable}
     */
    private function secretBlock(string $default): array
    {
        $variable = new Variable('DB_PASSWORD', $default);

        return [new Block('Database', '', [$variable], [new Attribute('secret', ['DB_PASSWORD'], [])]), $variable];
    }

    /**
     * @param list<string> $hiddenAnswers     answers returned one after another by askHidden()
     * @param list<string> $expectedQuestions if given, askHidden() fails on any other question
     */
    private function companion(array $hiddenAnswers, array $expectedQuestions = []): Companion
    {
        $interaction = new class ($hiddenAnswers, $expectedQuestions) implements Interaction {
            /**
             * @param list<string> $hiddenAnswers
             * @param list<string> $expectedQuestions
             */
            public function __construct(private array $hiddenAnswers, private array $expectedQuestions) {}

            public function askConfirmation(string $question, bool $default = true): bool
            {
                return true;
            }

            public function ask(string $question, string $default = '', ?callable $validator = null): string
            {
                return $default;
            }

            public function askHidden(string $question): string
            {
                if ($this->expectedQuestions !== [] && array_shift($this->expectedQuestions) !== $question) {
                    throw new \LogicException('Unexpected question: ' . $question);
                }

                return array_shift($this->hiddenAnswers) ?? throw new \LogicException('Unexpected question: ' . $question);
            }

            public function askWithSuggestions(string $question, array $suggestions, string $default = ''): string
            {
                return $default;
            }

            public function askNumber(string $question, string $default = '', ?int $min = null, ?int $max = null): string
            {
                return $default;
            }

            public function section(string $title, string $description): void {}

            public function table(array $headers, array $rows): void {}

            public function spin(string $message, \Closure $task): void
            {
                $task();
            }

            public function writeln(array|string $messageOrMessages): void {}
        };

        return new Companion(new NativePhpFileSystem($this->directory), $interaction, new Chained([]));
    }
}
