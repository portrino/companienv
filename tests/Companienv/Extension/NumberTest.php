<?php

namespace Companienv\Extension;

use Companienv\Application;
use Companienv\Companion;
use Companienv\IO\FileSystem\NativePhpFileSystem;
use Companienv\IO\InMemoryInteraction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NumberTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-number-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter([$this->directory . '/.env.dist', $this->directory . '/.env'], 'is_file'));
        rmdir($this->directory);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidReferences(): iterable
    {
        yield 'default below range' => ["#+number(DB_PORT):(1 65535)\nDB_PORT=0", 'The default value "0" of DB_PORT is invalid for #+number: Must be at least 1.'];
        yield 'default not a number' => ["#+number(DB_PORT)\nDB_PORT=default", 'The default value "default" of DB_PORT is invalid for #+number: Must be a whole number.'];
        yield 'reversed range' => ["#+number(DB_PORT):(65535 1)\nDB_PORT=", 'Invalid range "65535 1" for #+number(DB_PORT)'];
        yield 'range not numeric' => ["#+number(DB_PORT):(a b)\nDB_PORT=", 'Invalid range "a b" for #+number(DB_PORT)'];
        yield 'only one bound' => ["#+number(DB_PORT):(1)\nDB_PORT=", 'Invalid range "1" for #+number(DB_PORT)'];
    }

    #[DataProvider('invalidReferences')]
    public function testReportsAnInvalidReferenceBeforeAskingAnything(string $reference, string $expectedMessage): void
    {
        $interaction = new InMemoryInteraction([]);

        try {
            $this->companion($reference, $interaction)->fillGaps();
            self::fail('Expected an exception for the invalid reference.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString($expectedMessage, $exception->getMessage());
        }
        self::assertSame('', $interaction->getBuffer());
        self::assertFileDoesNotExist($this->directory . '/.env');
    }

    public function testAsksTheNumberWithItsDefault(): void
    {
        $this->companion("#+number(DB_PORT):(1 65535)\nDB_PORT=3306", new InMemoryInteraction([
            "Let's fix this? (y)" => 'y',
            'DB_PORT ? (3306)' => '3307',
            'Write these values to .env? (y)' => 'y',
        ]))->fillGaps();

        self::assertSame("DB_PORT=3307\n", file_get_contents($this->directory . '/.env'));
    }

    private function companion(string $reference, InMemoryInteraction $interaction): Companion
    {
        file_put_contents($this->directory . '/.env.dist', "## Database\n" . $reference . "\n");

        return new Companion(new NativePhpFileSystem($this->directory), $interaction, new Chained(Application::defaultExtensions()));
    }
}
