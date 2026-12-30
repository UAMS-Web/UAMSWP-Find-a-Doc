<?php

/**
 * The podcast guest name field may hold several names separated by semicolons; only the first goes to the
 * player (#1777). The provider page is tested in SinglePhysiciansMarkupTest and the REST response in
 * ResidentMetadataTest.
 */

declare(strict_types=1);

test('the first name is the one sent to the player', function (mixed $stored, string $first): void {
    expect(uamswp_fad_first_podcast_name($stored))->toBe($first);
})->with([
    'one name' => ['McCoy, Leonard', 'McCoy, Leonard'],
    'two names' => ['McCoy, Leonard; McCoy, Leonard H.', 'McCoy, Leonard'],
    'extra spaces' => ['  McCoy, Leonard  ;  McCoy, L.', 'McCoy, Leonard'],
    'leading and trailing semicolons' => [' ; ;McCoy, Leonard;', 'McCoy, Leonard'],
    'empty' => ['', ''],
    'only separators' => [' ; ; ', ''],
    'never saved' => [null, ''],
    'never saved, as ACF answers for an unknown field' => [false, ''],
]);
