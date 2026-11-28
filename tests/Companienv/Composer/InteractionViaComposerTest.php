<?php

namespace Companienv\Composer;

use Composer\IO\BufferIO;
use PHPUnit\Framework\TestCase;

final class InteractionViaComposerTest extends TestCase
{
    public function testReturnsTheDefaultsWhenNotInteractive(): void
    {
        $io = new BufferIO();
        $interaction = new InteractionViaComposer($io);

        self::assertTrue($interaction->askConfirmation("Let's fix this? (y) "));
        self::assertFalse($interaction->askConfirmation('FEATURE ? (no) ', false));
        self::assertSame('root', $interaction->ask('DB_USER ? (root) ', 'root'));
        self::assertSame('', $interaction->askHidden('DB_PASSWORD ? (changeme) '));
        self::assertSame('Production', $interaction->askWithSuggestions('CONTEXT ? (Production) ', ['Production', 'Development/Local'], 'Production'));
        self::assertSame('3306', $interaction->askNumber('DB_PORT ? (3306) ', '3306', 1, 65535));

        $output = $io->getOutput();
        self::assertStringContainsString('Automatically returned "root" in non-interactive mode', $output);
        self::assertStringContainsString('Automatically declined in non-interactive mode', $output);
        self::assertStringNotContainsString('changeme', $output);
        self::assertStringNotContainsString('Development/Local', $output);
    }
}
