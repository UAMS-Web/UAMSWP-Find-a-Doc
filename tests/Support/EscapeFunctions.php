<?php

/**
 * Stand-ins for the WordPress escaping functions.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Support;

use function Brain\Monkey\Functions\when;

/**
 * Each escaper encodes the characters WordPress' does for an ordinary value, and leaves an entity already in the text
 * alone, so a test can show both that ordinary text prints unchanged and that markup in a value prints as text.
 */
final class EscapeFunctions
{
    public static function stub(): void
    {
        $encode = static fn (mixed $text): string => htmlspecialchars(is_scalar($text) ? (string) $text : '', ENT_QUOTES, 'UTF-8', false);

        when('esc_html')->alias($encode);
        when('esc_attr')->alias($encode);
        // As WordPress' does for display: characters a URL cannot hold are dropped, and & and ' become entities.
        when('esc_url')->alias(static fn (mixed $url): string => str_replace(['&', "'"], ['&#038;', '&#039;'], (string) preg_replace('|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\x80-\xff]|i', '', is_scalar($url) ? (string) $url : '')));
        when('esc_js')->alias(static fn (mixed $text): string => addslashes($encode($text)));

        $kses = static fn (mixed $text): string => (string) preg_replace('#<script\b[^>]*>.*?</script>#is', '', is_scalar($text) ? (string) $text : '');
        when('wp_kses_post')->alias($kses);
        when('wp_kses')->alias($kses);
        when('wp_kses_allowed_html')->justReturn([]);
        when('esc_html_e')->alias(static function (string $text) use ($encode): void {
            echo $encode($text);
        });
    }
}
