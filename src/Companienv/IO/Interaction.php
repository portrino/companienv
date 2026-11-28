<?php

namespace Companienv\IO;

interface Interaction
{
    public function askConfirmation(string $question): bool;

    public function ask(string $question, string $default = ''): string;

    /**
     * Asks without echoing the typed characters (e.g. passwords); returns '' if nothing was entered.
     */
    public function askHidden(string $question): string;

    /**
     * @param string|string[] $messageOrMessages
     */
    public function writeln(array|string $messageOrMessages): void;
}
