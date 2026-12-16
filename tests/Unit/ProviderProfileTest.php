<?php

/**
 * The profile the provider template passes its parts (#1693). Each value a part reads or sets is one the
 * profile declares, so a misspelled name fails here rather than printing nothing on the page.
 */

declare(strict_types=1);

/**
 * The profile values the provider template's parts read or set, by name.
 *
 * @return list<string>
 */
function provider_profile_used_names(): array
{
    $used = [];

    foreach (glob(UAMS_FAD_PATH.'templates/single-physicians/*.php') ?: [] as $file) {
        preg_match_all('/\$profile->(\w+)/', (string) file_get_contents($file), $matches);
        $used = [...$used, ...$matches[1]];
    }

    $used = array_values(array_unique($used));
    sort($used);

    return $used;
}

test('every profile value the parts use is one the profile declares, and the profile declares no other', function (): void {
    require_once UAMS_FAD_PATH.'includes/class.fad-provider-profile.php';

    $declared = array_keys(get_class_vars(UAMSWP_FAD_Provider_Profile::class));
    sort($declared);
    $used = provider_profile_used_names();

    expect($used)->toHaveCount(92)
        ->and(array_values(array_diff($used, $declared)))->toBe([])
        ->and(array_values(array_diff($declared, $used)))->toBe([]);
});

test('no part declares a shared value of its own', function (): void {
    foreach (glob(UAMS_FAD_PATH.'templates/single-physicians/*.php') ?: [] as $file) {
        $source = (string) file_get_contents($file);

        expect($source)->toContain('@var UAMSWP_FAD_Provider_Profile $profile');

        foreach (provider_profile_used_names() as $name) {
            expect($source)->not->toMatch('/@var\s+\S.*\$'.$name.'\b/');
        }
    }
});
