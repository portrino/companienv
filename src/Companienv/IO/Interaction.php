<?php

namespace Companienv\IO;

interface Interaction
{
    public function askConfirmation(string $question, bool $default = true): bool;

    /**
     * @param (callable(string): ?string)|null $validator returns an error message for an invalid answer, which is then asked again
     */
    public function ask(string $question, string $default = '', ?callable $validator = null): string;

    /**
     * Asks without echoing the typed characters (e.g. passwords); returns '' if nothing was entered.
     */
    public function askHidden(string $question): string;

    /**
     * Asks with a list of suggested values; any other value can be entered as well, an empty answer returns the default.
     *
     * @param list<string> $suggestions
     */
    public function askWithSuggestions(string $question, array $suggestions, string $default = ''): string;

    /**
     * Asks a whole number, optionally within min/max; it is required if there is no default.
     */
    public function askNumber(string $question, string $default = '', ?int $min = null, ?int $max = null): string;

    /**
     * Introduces a block of variables; both title and description may be empty.
     */
    public function section(string $title, string $description): void;

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     */
    public function table(array $headers, array $rows): void;

    /**
     * Runs a longer task (e.g. generating keys) while showing the message.
     *
     * @param \Closure(): void $task
     */
    public function spin(string $message, \Closure $task): void;

    /**
     * @param string|string[] $messageOrMessages
     */
    public function writeln(array|string $messageOrMessages): void;
}
