<?php

namespace spec\Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Attribute;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;
use Companienv\Extension\Chained;
use Companienv\IO\FileSystem\NativePhpFileSystem;
use Companienv\IO\Interaction;
use PhpSpec\ObjectBehavior;
use PhpSpec\Wrapper\Subject;

/**
 * @method Subject<string, mixed> getVariableValue(Companion $companion, Block $block, Variable $variable)
 */
class SecretSpec extends ObjectBehavior
{
    private string $directory = '';

    public function let(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-secret-spec-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        file_put_contents($this->directory . '/.env.dist', '');
    }

    public function letGo(): void
    {
        array_map('unlink', array_filter([$this->directory . '/.env.dist', $this->directory . '/.env'], 'is_file'));
        rmdir($this->directory);
    }

    public function it_ignores_variables_without_the_secret_attribute(): void
    {
        $variable = new Variable('DB_PASSWORD', '');

        $this->getVariableValue($this->companion([]), new Block('Database', '', [$variable]), $variable)->shouldReturn(null);
    }

    public function it_asks_again_if_the_repetition_does_not_match(): void
    {
        $this->getVariableValue($this->companion(['first', 'typo', 'second', 'second']), ...$this->secretBlock(''))->shouldReturn('second');
    }

    public function it_keeps_the_default_if_nothing_is_entered(): void
    {
        $this->getVariableValue($this->companion(['']), ...$this->secretBlock('changeme'))->shouldReturn('changeme');
    }

    public function it_masks_a_current_value_and_keeps_it_if_nothing_is_entered(): void
    {
        file_put_contents($this->directory . '/.env', "DB_PASSWORD='real-secret'\n");

        $this->getVariableValue($this->companion([''], ['<comment>DB_PASSWORD</comment> ? (****) ']), ...$this->secretBlock('changeme'))->shouldReturn('real-secret');
    }

    public function it_gives_up_after_three_mismatches(): void
    {
        $this->shouldThrow(\RuntimeException::class)->during('getVariableValue', [$this->companion(['a', 'b', 'a', 'b', 'a', 'b']), ...$this->secretBlock('')]);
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
     * @param list<string> $hiddenAnswers answers returned one after another by askHidden()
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

            public function askConfirmation(string $question): bool
            {
                return true;
            }

            public function ask(string $question, string $default = ''): string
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

            public function writeln(array|string $messageOrMessages): void {}
        };

        return new Companion(new NativePhpFileSystem($this->directory), $interaction, new Chained([]));
    }
}
