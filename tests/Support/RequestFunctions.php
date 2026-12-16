<?php

/**
 * Stand-ins for the two WordPress functions the request helpers call.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Support;

use function Brain\Monkey\Functions\when;

/**
 * `wp_unslash()` and `sanitize_text_field()` behave as WordPress' do for the values these tests send: a string is
 * stripped of the slashes WordPress adds, of tags and of edge whitespace. A test that sends a value with a slash or
 * markup proves the helper reads it through both.
 */
final class RequestFunctions
{
    public static function stub(): void
    {
        when('wp_unslash')->alias(static fn (mixed $value): mixed => is_string($value) ? stripslashes($value) : $value);
        when('sanitize_text_field')->alias(static fn (mixed $value): string => trim(strip_tags(is_scalar($value) ? (string) $value : '')));
    }
}
