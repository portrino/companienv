<?php

namespace spec\Companienv\DotEnv;

use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use PhpSpec\Wrapper\Subject;
use Symfony\Component\Dotenv\Dotenv;

/**
 * @method Subject<string, mixed> withVariable(string $contents, string $name, string $value, string $path = '.env')
 */
class WriterSpec extends ObjectBehavior
{
    private const array VALUES = [
        '', 'plain-value', 'abc123=', 'A*fv5~KB4m#2Z$_!2iTpn]Wm', "it's", "'", "''", '"', '="', 'y="7\'\n',
        'App\Kernel', '^\d+$', 'a\\\\b', '${HOME}', '$(id)', 'pa ss # no comment', " \t ", 'äß€', "multi\nline",
    ];

    public function it_appends_values_that_read_back_unchanged(): void
    {
        foreach (self::VALUES as $value) {
            $this->assertReadsBack($this->withVariable("A=1\n", 'NEW', $value)->getWrappedObject(), ['A' => '1', 'NEW' => $value]);
        }
    }

    public function it_replaces_values_that_read_back_unchanged(): void
    {
        foreach (self::VALUES as $value) {
            $this->assertReadsBack($this->withVariable("A=1\nNEW=old\nB=2\n", 'NEW', $value)->getWrappedObject(), ['A' => '1', 'NEW' => $value, 'B' => '2']);
        }
    }

    public function it_keeps_all_other_lines_byte_for_byte(): void
    {
        $contents = "# comment\nA=\"it's#secret\"\n\nNEW=\nB='App\\Kernel' # inline\nexport C=\${A}\n";

        $this->withVariable($contents, 'NEW', 'x')->shouldReturn("# comment\nA=\"it's#secret\"\n\nNEW=x\nB='App\\Kernel' # inline\nexport C=\${A}\n");
    }

    public function it_replaces_a_multiline_value_completely(): void
    {
        $this->withVariable("A=\"line1\nline2\"\nB=2\n", 'A', 'new')->shouldReturn("A=new\nB=2\n");
    }

    public function it_does_not_touch_a_look_alike_line_inside_another_multiline_value(): void
    {
        $this->withVariable("CERT=\"---\nNEW=fake\n---\"\n", 'NEW', 'real')->shouldReturn("CERT=\"---\nNEW=fake\n---\"\nNEW=real\n");
    }

    public function it_keeps_the_export_prefix(): void
    {
        $this->withVariable("export NEW=old\n", 'NEW', 'new')->shouldReturn("export NEW=new\n");
    }

    public function it_adds_a_missing_trailing_newline_before_appending(): void
    {
        $this->withVariable('A=1', 'NEW', 'x')->shouldReturn("A=1\nNEW=x\n");
    }

    /**
     * @param array<string, string> $expected
     */
    private function assertReadsBack(mixed $contents, array $expected): void
    {
        if (!is_string($contents) || (new Dotenv())->parse($contents) !== $expected) {
            throw new FailureException(sprintf('%s does not read back as %s', var_export($contents, true), var_export($expected, true)));
        }
    }
}
