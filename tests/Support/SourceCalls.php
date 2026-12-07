<?php

/**
 * Finds calls to named global functions in PHP source, for the rules that keep shipped code free of them.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Support;

use RuntimeException;

/**
 * Reads PHP source with the tokenizer and reports each call to one of the named global functions.
 *
 * A call is a name followed by an opening parenthesis. A method call (`$object->dump()`), a static call
 * (`Debug::dump()`), a declaration (`function dump()`), a `new` expression, a comment and a string are not
 * calls of the global function. `\var_dump()` and `namespace\var_dump()` are, because PHP 8 tokenizes each of
 * them as a single name token rather than as `var_dump` after a separator.
 */
final class SourceCalls
{
    /**
     * The calls in `$code` to any of the given global functions.
     *
     * @param  list<string>  $names  Function names; matched without regard to case.
     * @return list<array{line: int, name: string}> Each call, in source order, with the name in lower case.
     */
    public static function in(string $code, array $names): array
    {
        $wanted = [];

        foreach ($names as $name) {
            $wanted[strtolower($name)] = true;
        }

        $tokens = token_get_all($code);
        $count = count($tokens);
        $calls = [];

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (is_array($token) && $token[0] === T_EVAL) {
                // `eval` is a language construct with its own token, so it has no name token to match.
                if (isset($wanted['eval'])) {
                    $calls[] = ['line' => $token[2], 'name' => 'eval'];
                }

                continue;
            }

            if (! is_array($token) || ! in_array($token[0], [T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
                continue;
            }

            $name = strtolower($token[1]);

            if ($token[0] === T_NAME_FULLY_QUALIFIED) {
                $name = ltrim($name, chr(92));
            } elseif ($token[0] === T_NAME_RELATIVE) {
                $name = substr($name, strlen('namespace'.chr(92)));
            }

            if (! isset($wanted[$name]) || self::nextCodeToken($tokens, $i, 1) !== '(') {
                continue;
            }

            if (in_array(self::nextCodeToken($tokens, $i, -1), [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                continue;
            }

            $calls[] = ['line' => $token[2], 'name' => $name];
        }

        return $calls;
    }

    /**
     * The names of the functions the WordPress stubs declare, in lower case.
     *
     * @return list<string>
     */
    public static function wordPressFunctions(): array
    {
        $path = dirname(__DIR__, 2).'/vendor/php-stubs/wordpress-stubs/wordpress-stubs.php';
        $source = file_get_contents($path);

        if ($source === false) {
            throw new RuntimeException('Cannot read the WordPress stubs at '.$path.'.');
        }

        preg_match_all('/^[ \t]*function[ \t]+(\w+)[ \t]*\(/m', $source, $matches);

        return array_map(strtolower(...), $matches[1]);
    }

    /**
     * The token before or after the one at `$index`, skipping whitespace and comments: its id, or the character.
     *
     * @param  list<array{0: int, 1: string, 2: int}|string>  $tokens
     */
    private static function nextCodeToken(array $tokens, int $index, int $step): int|string|null
    {
        for ($i = $index + $step; isset($tokens[$i]); $i += $step) {
            $token = $tokens[$i];
            $id = is_array($token) ? $token[0] : $token;

            if (! in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                return $id;
            }
        }

        return null;
    }
}
