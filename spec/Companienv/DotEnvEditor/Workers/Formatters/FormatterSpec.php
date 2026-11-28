<?php

namespace spec\Companienv\DotEnvEditor\Workers\Formatters;

use PhpSpec\ObjectBehavior;
use PhpSpec\Wrapper\Subject;

/**
 * @method Subject<string, mixed> formatSetter(string $key, ?string $value = null, ?string $comment = null, bool $export = false)
 */
class FormatterSpec extends ObjectBehavior
{
    public function it_keeps_plain_values_unquoted(): void
    {
        $this->formatSetter('FOO', 'bar')->shouldReturn('FOO=bar');
    }

    public function it_writes_backslashes_literally_in_single_quotes(): void
    {
        $this->formatSetter('FOO', 'App\Kernel')->shouldReturn("FOO='App\Kernel'");
        $this->formatSetter('FOO', '^\d+$')->shouldReturn("FOO='^\d+$'");
    }

    public function it_quotes_values_containing_a_hash(): void
    {
        $this->formatSetter('FOO', 'pa#ss')->shouldReturn("FOO='pa#ss'");
    }

    public function it_writes_a_single_quote_as_concatenated_segment(): void
    {
        $this->formatSetter('FOO', 'it\'s#"$x\y')->shouldReturn('FOO=\'it\'"\'"\'s#"$x\y\'');
    }
}
