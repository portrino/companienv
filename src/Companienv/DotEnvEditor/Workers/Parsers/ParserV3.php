<?php

namespace Companienv\DotEnvEditor\Workers\Parsers;

use Companienv\DotEnvEditor\Contracts\ParserInterface;
use Companienv\DotEnvEditor\Exceptions\InvalidValueException;

/**
 * The reader parser V3 class.
 *
 *
 * @author Jackie Do <anhvudo@gmail.com>
 */
class ParserV3 extends Parser implements ParserInterface
{
    private const int INITIAL_STATE         = 0;
    private const int UNQUOTED_STATE        = 1;
    private const int SINGLE_QUOTED_STATE   = 2;
    private const int DOUBLE_QUOTED_STATE   = 3;
    private const int ESCAPE_SEQUENCE_STATE = 4;
    private const int WHITESPACE_STATE      = 5;
    private const int COMMENT_STATE         = 6;
    private const int CLOSED_QUOTE_STATE    = 7;

    /**
     * Parse setter data into array of value, comment information.
     *
     * @param string|null $data
     *
     * @return mixed[]
     *
     * @throws InvalidValueException
     */
    protected function parseSetterData(?string $data = null): array
    {
        if ($data === null || trim($data) === '') {
            return ['', ''];
        }

        $dataChars     = str_split($data);
        $parseInfoInit = ['', '', self::INITIAL_STATE]; // 1st element is value, 2nd element is comment, 3rd element is parsing state

        $result = array_reduce($dataChars, function (array $parseInfo, string $char) use ($data) {
            switch ($parseInfo[2]) {
                case self::INITIAL_STATE:
                    if ($char === '\'') {
                        return [$parseInfo[0], $parseInfo[1], self::SINGLE_QUOTED_STATE];
                    }

                    if ($char === '"') {
                        return [$parseInfo[0], $parseInfo[1], self::DOUBLE_QUOTED_STATE];
                    }

                    if ($char === '#') {
                        return [$parseInfo[0], $parseInfo[1], self::COMMENT_STATE];
                    }

                    if ($char === '$') {
                        return [$parseInfo[0] . $char, $parseInfo[1], self::UNQUOTED_STATE];
                    }

                    return [$parseInfo[0] . $char, $parseInfo[1], self::UNQUOTED_STATE];

                case self::UNQUOTED_STATE:
                    // A "#" only starts a comment after whitespace (handled in WHITESPACE_STATE), like symfony/dotenv.
                    if (ctype_space($char)) {
                        return [$parseInfo[0], $parseInfo[1], self::WHITESPACE_STATE];
                    }

                    if ($char === '$') {
                        return [$parseInfo[0] . $char, $parseInfo[1], self::UNQUOTED_STATE];
                    }

                    return [$parseInfo[0] . $char, $parseInfo[1], self::UNQUOTED_STATE];

                case self::SINGLE_QUOTED_STATE:
                    if ($char === '\'') {
                        return [$parseInfo[0], $parseInfo[1], self::CLOSED_QUOTE_STATE];
                    }

                    return [$parseInfo[0] . $char, $parseInfo[1], self::SINGLE_QUOTED_STATE];

                case self::DOUBLE_QUOTED_STATE:
                    if ($char === '"') {
                        return [$parseInfo[0], $parseInfo[1], self::CLOSED_QUOTE_STATE];
                    }

                    if ($char === '\\') {
                        return [$parseInfo[0], $parseInfo[1], self::ESCAPE_SEQUENCE_STATE];
                    }

                    if ($char === '$') {
                        return [$parseInfo[0] . $char, $parseInfo[1], self::DOUBLE_QUOTED_STATE];
                    }

                    return [$parseInfo[0] . $char, $parseInfo[1], self::DOUBLE_QUOTED_STATE];

                case self::ESCAPE_SEQUENCE_STATE:
                    if ($char === '"' || $char === '\\') {
                        return [$parseInfo[0] . $char, $parseInfo[1], self::DOUBLE_QUOTED_STATE];
                    }

                    if ($char === '$') {
                        return [$parseInfo[0] . $char, $parseInfo[1], self::DOUBLE_QUOTED_STATE];
                    }

                    if (in_array($char, ['f', 'n', 'r', 't', 'v'], true)) {
                        $first = $this->UTF8Substr($char, 0, 1);

                        return [$parseInfo[0] . stripcslashes('\\' . $first) . $this->UTF8Substr($char, 1), $parseInfo[1], self::DOUBLE_QUOTED_STATE];
                    }

                    // Unknown escape sequences (e.g. "App\Kernel") are kept as-is, like symfony/dotenv does.
                    return [$parseInfo[0] . '\\' . $char, $parseInfo[1], self::DOUBLE_QUOTED_STATE];

                case self::CLOSED_QUOTE_STATE:
                    // Directly adjacent quoted segments are concatenated, e.g. 'it'"'"'s' => it's (like symfony/dotenv).
                    if ($char === '\'') {
                        return [$parseInfo[0], $parseInfo[1], self::SINGLE_QUOTED_STATE];
                    }

                    if ($char === '"') {
                        return [$parseInfo[0], $parseInfo[1], self::DOUBLE_QUOTED_STATE];
                    }

                    // no break: everything else is handled like whitespace after the value
                case self::WHITESPACE_STATE:
                    if ($char === '#') {
                        return [$parseInfo[0], $parseInfo[1], self::COMMENT_STATE];
                    }

                    if (!ctype_space($char)) {
                        throw new InvalidValueException(self::getErrorMessage('unexpected whitespace', $data), 1720796721);
                    }

                    return [$parseInfo[0], $parseInfo[1], self::WHITESPACE_STATE];

                case self::COMMENT_STATE:
                    return [$parseInfo[0], $parseInfo[1] . $char, self::COMMENT_STATE];
            }
        }, $parseInfoInit);

        if (in_array($result[2], [
            self::SINGLE_QUOTED_STATE,
            self::DOUBLE_QUOTED_STATE,
            self::ESCAPE_SEQUENCE_STATE,
        ], true)) {
            throw new InvalidValueException($this->getErrorMessage('a missing closing quote', $data), 1720796723);
        }

        return [$result[0], $this->normaliseComment($result[1])];
    }

    /**
     * Grab the specified substring of the input.
     *
     * @param string   $input
     * @param int      $start
     * @param int|null $length
     *
     * @return string
     */
    protected function UTF8Substr(string $input, int $start, ?int $length = null): string
    {
        return mb_substr($input, $start, $length, 'UTF-8');
    }
}
