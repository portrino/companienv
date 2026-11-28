<?php

namespace Companienv\DotEnv;

use Companienv\IO\FileSystem\NativePhpFileSystem;
use PHPUnit\Framework\TestCase;

final class ParserTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/companienv-parser-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        unlink($this->directory . '/.env.dist');
        rmdir($this->directory);
    }

    public function testParsesTheValuesOfAChoiceAttribute(): void
    {
        $attribute = $this->parseAttribute('choice', '(TYPO3_CONTEXT):(Production Development/Staging  Development/Local)', 'TYPO3_CONTEXT');

        self::assertSame('choice', $attribute->getName());
        self::assertSame(['Production', 'Development/Staging', 'Development/Local'], $attribute->getLabels());
    }

    public function testKeepsAllMappingsOfAnAttribute(): void
    {
        $attribute = $this->parseAttribute('only-if', '(FOO):(BAR=true BAZ=a=b)', 'FOO');

        self::assertSame(['BAR' => 'true', 'BAZ' => 'a=b'], $attribute->getLabels());
    }

    public function testRejectsAnInvalidAttribute(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->parseAttribute('choice', '(lower_case)', 'FOO');
    }

    private function parseAttribute(string $name, string $arguments, string $variableName): Attribute
    {
        file_put_contents($this->directory . '/.env.dist', "## Block\n#+" . $name . $arguments . "\n" . $variableName . "=\n");
        $block = (new Parser())->parse(new NativePhpFileSystem($this->directory), '.env.dist')->getBlocks()[0];

        $attribute = $block->getAttribute($name, $block->getVariable($variableName));
        self::assertNotNull($attribute);

        return $attribute;
    }
}
