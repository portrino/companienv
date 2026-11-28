<?php

namespace Companienv\Extension;

use Companienv\Application;
use Companienv\Companion;
use Companienv\IO\FileSystem\NativePhpFileSystem;
use Companienv\IO\InMemoryInteraction;
use PHPUnit\Framework\TestCase;

final class BooleanTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-boolean-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter([$this->directory . '/.env.dist', $this->directory . '/.env'], is_file(...)));
        rmdir($this->directory);
    }

    public function testReportsAnInvalidDefaultBeforeAskingAnything(): void
    {
        file_put_contents($this->directory . '/.env.dist', "## Features\n#+boolean(FEATURE)\nFEATURE=maybe\n");
        $interaction = new InMemoryInteraction([]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The default value "maybe" of FEATURE is invalid for #+boolean');

        (new Companion(new NativePhpFileSystem($this->directory), $interaction, new Chained(Application::defaultExtensions())))->fillGaps();
    }
}
