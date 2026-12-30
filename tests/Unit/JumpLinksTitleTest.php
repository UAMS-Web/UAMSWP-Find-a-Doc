<?php

/**
 * The heading of the jump links section: the Jump Links Title setting, or "Contents" (#1779). The five places
 * that print it are tested with their templates.
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\expect as expectFunction;

test('the heading is the saved setting, or Contents', function (mixed $stored, string $heading): void {
    expectFunction('get_field')->once()->with('fad_jump_links_title', 'option')->andReturn($stored);

    expect(uamswp_fad_jump_links_title())->toBe($heading);
})->with([
    'a saved value' => ['On this page', 'On this page'],
    'a saved value with spaces around it' => ['  On this page ', 'On this page'],
    'a value of zero' => ['0', '0'],
    'blank' => ['', 'Contents'],
    'only spaces' => ['   ', 'Contents'],
    'never saved' => [null, 'Contents'],
    'never saved, as ACF answers for an unknown field' => [false, 'Contents'],
]);
