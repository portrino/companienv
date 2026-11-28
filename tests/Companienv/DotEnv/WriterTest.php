<?php

namespace Companienv\DotEnv;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Dotenv\Dotenv;

final class WriterTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function values(): iterable
    {
        $values = [
            '', 'plain-value', 'abc123=', 'A*fv5~KB4m#2Z$_!2iTpn]Wm', "it's", "'", "''", '"', '="', 'y="7\'\n',
            'App\Kernel', '^\d+$', 'a\\\\b', '${HOME}', '$(id)', 'pa ss # no comment', " \t ", 'äß€', "multi\nline",
        ];
        foreach ($values as $value) {
            yield (string)json_encode($value) => [$value];
        }
    }

    #[DataProvider('values')]
    public function testAppendedValueReadsBackUnchanged(string $value): void
    {
        $contents = (new Writer())->withVariable("A=1\n", 'NEW', $value);

        self::assertSame(['A' => '1', 'NEW' => $value], (new Dotenv())->parse($contents));
    }

    #[DataProvider('values')]
    public function testReplacedValueReadsBackUnchanged(string $value): void
    {
        $contents = (new Writer())->withVariable("A=1\nNEW=old\nB=2\n", 'NEW', $value);

        self::assertSame(['A' => '1', 'NEW' => $value, 'B' => '2'], (new Dotenv())->parse($contents));
    }

    public function testKeepsAllOtherLinesByteForByte(): void
    {
        $contents = "# comment\nA=\"it's#secret\"\n\nNEW=\nB='App\\Kernel' # inline\nexport C=\${A}\n";

        self::assertSame(
            "# comment\nA=\"it's#secret\"\n\nNEW=x\nB='App\\Kernel' # inline\nexport C=\${A}\n",
            (new Writer())->withVariable($contents, 'NEW', 'x')
        );
    }

    public function testReplacesAMultilineValueCompletely(): void
    {
        self::assertSame("A=new\nB=2\n", (new Writer())->withVariable("A=\"line1\nline2\"\nB=2\n", 'A', 'new'));
    }

    public function testDoesNotTouchALookAlikeLineInsideAnotherMultilineValue(): void
    {
        self::assertSame(
            "CERT=\"---\nNEW=fake\n---\"\nNEW=real\n",
            (new Writer())->withVariable("CERT=\"---\nNEW=fake\n---\"\n", 'NEW', 'real')
        );
    }

    public function testKeepsTheExportPrefix(): void
    {
        self::assertSame("export NEW=new\n", (new Writer())->withVariable("export NEW=old\n", 'NEW', 'new'));
    }

    public function testAddsAMissingTrailingNewlineBeforeAppending(): void
    {
        self::assertSame("A=1\nNEW=x\n", (new Writer())->withVariable('A=1', 'NEW', 'x'));
    }
}
