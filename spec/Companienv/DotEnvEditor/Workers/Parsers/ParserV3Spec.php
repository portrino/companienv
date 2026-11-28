<?php

namespace spec\Companienv\DotEnvEditor\Workers\Parsers;

use Companienv\DotEnvEditor\Workers\Formatters\Formatter;
use PhpSpec\ObjectBehavior;
use PhpSpec\Wrapper\Subject;

/**
 * @method Subject<string, mixed> parseEntry(string $data)
 */
class ParserV3Spec extends ObjectBehavior
{
    public function it_keeps_a_hash_inside_quotes(): void
    {
        $this->parseEntry("FOO='pa#ss'")->shouldReturn($this->setter('pa#ss', ''));
        $this->parseEntry('FOO="pa#ss"')->shouldReturn($this->setter('pa#ss', ''));
    }

    public function it_keeps_a_hash_inside_an_unquoted_value(): void
    {
        $this->parseEntry('FOO=pa#ss')->shouldReturn($this->setter('pa#ss', ''));
    }

    public function it_parses_a_comment_after_whitespace(): void
    {
        $this->parseEntry('FOO=bar # comment')->shouldReturn($this->setter('bar', 'comment'));
        $this->parseEntry("FOO='pa#ss' # comment")->shouldReturn($this->setter('pa#ss', 'comment'));
    }

    public function it_keeps_unknown_escape_sequences_in_double_quotes(): void
    {
        $this->parseEntry('FOO="App\Kernel"')->shouldReturn($this->setter('App\Kernel', ''));
    }

    public function it_reads_back_what_the_formatter_writes(): void
    {
        $formatter = new Formatter();
        foreach (['App\Kernel', '^\d+$', 'pa#ss', 'it\'s#"$x\y', 'a\\\\b', 'y="7\'\\n', 'A*fv5~KB4m#2Z$_!2iTpn]Wm'] as $value) {
            $this->parseEntry($formatter->formatSetter('FOO', $value))->shouldReturn($this->setter($value, ''));
        }
    }

    /**
     * @return array{type: string, export: bool, key: string, value: string, comment: string}
     */
    private function setter(string $value, string $comment): array
    {
        return ['type' => 'setter', 'export' => false, 'key' => 'FOO', 'value' => $value, 'comment' => $comment];
    }
}
