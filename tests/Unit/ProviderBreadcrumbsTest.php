<?php

/**
 * The provider breadcrumb callbacks read the provider's name from the `$profile` the template builds (#1721),
 * not from the `$full_name` global it stopped setting in #1709.
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\when;

require_once __DIR__.'/../Support/acf-functions.php';
require_once __DIR__.'/../../includes/class.fad-template-helpers.php';
require_once __DIR__.'/../../includes/class.fad-provider-profile.php';

/**
 * Put a provider profile with the given name where the template leaves it.
 */
function breadcrumbs_test_profile(string $name): void
{
    $profile = new UAMSWP_FAD_Provider_Profile;
    $profile->full_name = $name;
    $GLOBALS['profile'] = $profile;
}

afterEach(function (): void {
    unset($GLOBALS['profile'], $GLOBALS['full_name']);
});

test('the provider breadcrumb drops the last crumb for the provider name', function (): void {
    breadcrumbs_test_profile('Jo <b>Smith</b>');
    when('uamswp_provider_name_html')->alias(static fn (string $name): string => htmlspecialchars($name));

    expect(be_remove_title_from_single_crumb('Home > Providers > Old', ['sep' => ' > ']))
        ->toBe('Home > Providers > Jo &lt;b&gt;Smith&lt;/b&gt;');
});

test('the provider breadcrumb of a crumb without the separator is the separator and the provider name', function (): void {
    breadcrumbs_test_profile('Jo Smith');
    when('uamswp_provider_name_html')->alias(static fn (string $name): string => $name);

    expect(be_remove_title_from_single_crumb('Home', ['sep' => ' > ']))->toBe(' > Jo Smith');
});

test('the provider breadcrumb names the provider with none of the old name globals set', function (): void {
    breadcrumbs_test_profile('Jo Smith');
    when('uamswp_provider_name_html')->alias(static fn (string $name): string => $name);
    when('get_permalink')->justReturn('https://example.test/provider/jo/');

    expect(array_key_exists('full_name', $GLOBALS))->toBeFalse()
        ->and(be_remove_title_from_single_crumb('Home > Providers > Old', ['sep' => ' > ']))->toBe('Home > Providers > Jo Smith')
        ->and(sp_change_title_from_provider_crumb([['Home', '/'], ['Old', '/old/']]))
        ->toBe([['Home', '/'], ['Jo Smith', 'https://example.test/provider/jo/']]);
});

test('the Genesis crumb is kept when there is no provider profile', function (mixed $profile): void {
    $GLOBALS['profile'] = $profile;
    $GLOBALS['full_name'] = 'Stale Name';

    expect(be_remove_title_from_single_crumb('Home > Locations > Clinic', ['sep' => ' > ']))
        ->toBe('Home > Locations > Clinic');
})->with([
    'no profile' => [null],
    'another object' => [new stdClass],
]);

test('the SEOPress breadcrumbs end with the provider name and permalink', function (): void {
    breadcrumbs_test_profile('Jo Smith');
    when('get_permalink')->justReturn('https://example.test/provider/jo/');

    expect(sp_change_title_from_provider_crumb([['Home', '/'], ['Old', '/old/']]))
        ->toBe([['Home', '/'], ['Jo Smith', 'https://example.test/provider/jo/']]);
});

test('the SEOPress breadcrumbs are kept when there is no provider profile', function (mixed $profile): void {
    $GLOBALS['profile'] = $profile;
    $GLOBALS['full_name'] = 'Stale Name';

    expect(sp_change_title_from_provider_crumb([['Home', '/'], ['Clinic', '/clinic/']]))
        ->toBe([['Home', '/'], ['Clinic', '/clinic/']]);
})->with([
    'no profile' => [null],
    'another object' => [new stdClass],
]);
