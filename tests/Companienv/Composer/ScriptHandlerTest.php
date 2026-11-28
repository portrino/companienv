<?php

namespace Companienv\Composer;

use Composer\Composer;
use Composer\IO\BufferIO;
use Composer\Package\RootPackage;
use Composer\Script\Event;
use PHPUnit\Framework\TestCase;

final class ScriptHandlerTest extends TestCase
{
    private string $directory = '';
    private string $previousDirectory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-script-handler-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        $this->previousDirectory = (string)getcwd();
        chdir($this->directory);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        foreach (new \FilesystemIterator($this->directory) as $file) {
            unlink((string)$file);
        }
        rmdir($this->directory);
    }

    public function testFillsTheDefaultFilesWithoutConfiguration(): void
    {
        file_put_contents('.env.dist', "## App\nAPP_ENV=dev\n");

        ScriptHandler::run($this->event([]));

        self::assertSame("APP_ENV=dev\n", file_get_contents('.env'));
    }

    public function testFillsEveryConfiguredFile(): void
    {
        file_put_contents('.env.dist', "## App\nAPP_ENV=dev\n");
        file_put_contents('.env.test.dist', "## App\nAPP_ENV=test\n");

        ScriptHandler::run($this->event(['companienv-parameters' => [
            ['file' => '.env.local', 'dist-file' => '.env.dist'],
            ['file' => '.env.test.local', 'dist-file' => '.env.test.dist'],
        ]]));

        self::assertSame("APP_ENV=dev\n", file_get_contents('.env.local'));
        self::assertSame("APP_ENV=test\n", file_get_contents('.env.test.local'));
    }

    public function testFallsBackToTheDefaultsForMissingKeys(): void
    {
        file_put_contents('.env.dist', "## App\nAPP_ENV=dev\n");

        ScriptHandler::run($this->event(['companienv-parameters' => [['file' => '.env.local']]]));

        self::assertSame("APP_ENV=dev\n", file_get_contents('.env.local'));
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function event(array $extra): Event
    {
        $package = new RootPackage('acme/project', '1.0.0.0', '1.0.0');
        $package->setExtra($extra);
        $composer = new Composer();
        $composer->setPackage($package);

        // BufferIO is not interactive, so all defaults are taken.
        return new Event('post-install-cmd', $composer, new BufferIO());
    }
}
