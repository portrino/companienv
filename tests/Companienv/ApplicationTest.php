<?php

namespace Companienv;

use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;
use Companienv\Extension\AbstractExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class ApplicationTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-application-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (new \FilesystemIterator($this->directory) as $file) {
            unlink((string)$file);
        }
        rmdir($this->directory);
    }

    public function testFillsTheFilesGivenAsOptions(): void
    {
        file_put_contents($this->directory . '/.env.reference', "## App\nAPP_ENV=dev\n");

        $tester = new CommandTester((new Application($this->directory))->find('companion'));
        $tester->execute(['--file' => '.env.local', '--dist-file' => '.env.reference'], ['interactive' => false]);

        self::assertSame(0, $tester->getStatusCode());
        self::assertSame("APP_ENV=dev\n", file_get_contents($this->directory . '/.env.local'));
        self::assertFileDoesNotExist($this->directory . '/.env');
    }

    public function testUsesARegisteredExtensionBeforeTheDefaultOnes(): void
    {
        file_put_contents($this->directory . '/.env.dist', "## App\nAPP_ENV=dev\n");
        $application = new Application($this->directory);
        $application->registerExtension(new class extends AbstractExtension {
            public function getVariableValue(Companion $companion, Block $block, Variable $variable): string
            {
                return 'from-extension';
            }
        });

        (new CommandTester($application->find('companion')))->execute([], ['interactive' => false]);

        self::assertSame("APP_ENV=from-extension\n", file_get_contents($this->directory . '/.env'));
    }
}
