<?php

namespace Companienv\IO;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Covers the symfony/console fallback used without a real terminal; the laravel/prompts path needs a TTY.
 */
final class InputOutputInteractionTest extends TestCase
{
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

    private function interaction(string $keystrokes): InputOutputInteraction
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, $keystrokes);
        rewind($stream);
        $input = new ArrayInput([]);
        $input->setStream($stream);

        return new InputOutputInteraction($input, new BufferedOutput(), false);
    }
}
