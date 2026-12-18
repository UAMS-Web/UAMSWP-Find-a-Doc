<?php

/**
 * The page title filters moved out of the templates (includes/class.fad-template-titles.php), and the
 * archive, excerpt, breadcrumb and keyword callbacks moved beside the other shared helpers.
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\when;

require_once __DIR__.'/../Support/acf-functions.php';
require_once __DIR__.'/../Support/functions-file.php';
require_once __DIR__.'/../../includes/class.fad-template-helpers.php';
require_once __DIR__.'/../../includes/class.fad-template-titles.php';
require_once __DIR__.'/../../includes/class.fad-helper-functions.php';
require_once __DIR__.'/../../includes/class.fad-provider-profile.php';

/**
 * A provider profile holding the values the provider template puts on it before the page head.
 */
function titles_test_profile(string $name, string $occupation = '', string $city = '', string $expertise = '', ?string $excerpt = null): UAMSWP_FAD_Provider_Profile
{
    $profile = new UAMSWP_FAD_Provider_Profile;
    $profile->full_name_attr = $name;
    $profile->provider_occupation_title_attr = $occupation;
    $profile->primary_appointment_city_attr = $city;
    $profile->expertise_primary_name = $expertise;
    $profile->excerpt = $excerpt;

    return $profile;
}

beforeEach(function (): void {
    when('get_bloginfo')->justReturn('UAMS Health');
    // The real mobile-unit check is loaded before it is stubbed, so the stub never declares it (#1725).
    uamswp_test_functions_file();
    $this->mobileUnit = false;
    when('get_the_ID')->justReturn(41);
    when('uamswp_fad_location_hides_address')->alias(fn (int $id): bool => $id === 41 && $this->mobileUnit);
});

afterEach(function (): void {
    foreach (['condition_title', 'treatment_title', 'page_title_attr', 'condition_title_attr', 'resource_archive_title_attr', 'expertise_single_name_attr', 'treatment_title_attr', 'location_city', 'full_name_attr', 'provider_occupation_title_attr', 'primary_appointment_city_attr', 'expertise_primary_name', 'full_name', 'keywords', 'post', 'profile', 'excerpt'] as $name) {
        unset($GLOBALS[$name]);
    }
});

test('a fixed archive title is the label and the site name', function (string $function, string $expected): void {
    expect($function('Original'))->toBe($expected);
})->with([
    'clinical resources' => ['uamswp_fad_title_archive_clinical_resource', 'Clinical Resources | UAMS Health'],
    'areas of expertise' => ['uamswp_fad_title_archive_expertise', 'Areas of Expertise | UAMS Health'],
    'locations' => ['uamswp_fad_title_archive_locations', 'Locations | UAMS Health'],
    'providers' => ['uamswp_fad_title_archive_physicians', 'Providers | UAMS Health'],
]);

test('the condition and treatment archive titles use the title the template set', function (): void {
    $GLOBALS['condition_title'] = 'Conditions A-Z';
    $GLOBALS['treatment_title'] = 'Treatments A-Z';

    expect(uamswp_fad_title_archive_condition('x'))->toBe('Conditions A-Z | UAMS Health')
        ->and(uamswp_fad_title_archive_treatments('x'))->toBe('Treatments A-Z | UAMS Health');
});

test('a single page title adds the second part only while it fits in 60 characters', function (string $function, string $global): void {
    $GLOBALS['page_title_attr'] = 'Asthma';
    $GLOBALS[$global] = 'Conditions';

    expect($function('x'))->toBe('Asthma | Conditions | UAMS Health');

    $GLOBALS[$global] = str_repeat('c', 60);

    expect($function('x'))->toBe('Asthma | UAMS Health');
})->with([
    'clinical resource' => ['uamswp_fad_title_single_clinical_resource', 'resource_archive_title_attr'],
    'condition' => ['uamswp_fad_title_single_condition', 'condition_title_attr'],
    'expertise' => ['uamswp_fad_title_single_expertise', 'expertise_single_name_attr'],
    'location' => ['uamswp_fad_title_single_locations', 'location_city'],
    'treatment' => ['uamswp_fad_title_single_treatment', 'treatment_title_attr'],
]);

test('a single page title keeps the second part at exactly 60 characters and drops it at 61', function (string $function, string $global): void {
    $GLOBALS['page_title_attr'] = 'A';
    // "A | " + x + " | UAMS Health" is 4 + x + 14 characters.
    $GLOBALS[$global] = str_repeat('c', 42);

    expect(strlen($function('x')))->toBe(60);

    $GLOBALS[$global] = str_repeat('c', 43);

    expect($function('x'))->toBe('A | UAMS Health');
})->with([
    'clinical resource' => ['uamswp_fad_title_single_clinical_resource', 'resource_archive_title_attr'],
    'condition' => ['uamswp_fad_title_single_condition', 'condition_title_attr'],
    'expertise' => ['uamswp_fad_title_single_expertise', 'expertise_single_name_attr'],
    'location' => ['uamswp_fad_title_single_locations', 'location_city'],
    'treatment' => ['uamswp_fad_title_single_treatment', 'treatment_title_attr'],
]);

test('a provider title grows from the name through the clinical title, city and area of expertise while it fits', function (): void {
    $title = fn (string $city, string $expertise, string $occupation = 'Cardiologist'): string => uamswp_fad_provider_meta_title('Jo Smith', $occupation, $city, $expertise, 'UAMS Health');

    expect($title('Little Rock', ''))->toBe('Jo Smith | Cardiologist | Little Rock | UAMS Health')
        ->and($title('Little Rock', 'Heart'))->toBe('Jo Smith | Cardiologist | Heart | Little Rock | UAMS Health')
        ->and($title('Little Rock', 'Heart and vascular medicine'))->toBe('Jo Smith | Cardiologist | Little Rock | UAMS Health')
        ->and($title('', 'Heart and vascular medicine'))->toBe('Jo Smith | Cardiologist | UAMS Health')
        ->and($title('', '', str_repeat('t', 50)))->toBe('Jo Smith | UAMS Health')
        // No city (a mobile unit, #1725): the area of expertise needs one, so no empty segment is printed.
        ->and($title('', 'Heart'))->toBe('Jo Smith | Cardiologist | UAMS Health');
});

test("a mobile unit's location title names no city, and a title without a city has no empty segment", function (): void {
    $GLOBALS['page_title_attr'] = 'Mammovan';
    $GLOBALS['location_city'] = 'Little Rock';

    expect(uamswp_fad_title_single_locations('x'))->toBe('Mammovan | Little Rock | UAMS Health');

    // A mobile unit has no city to name (#1725), whatever its stored city.
    $this->mobileUnit = true;

    expect(uamswp_fad_title_single_locations('x'))->toBe('Mammovan | UAMS Health');

    $this->mobileUnit = false;
    $GLOBALS['location_city'] = '';

    expect(uamswp_fad_title_single_locations('x'))->toBe('Mammovan | UAMS Health');
});

test('a provider title keeps each longer form at exactly 60 characters and drops to the next form at 61', function (string $occupation, string $city, string $expertise, string $expected): void {
    expect(uamswp_fad_provider_meta_title('A', $occupation, $city, $expertise, 'UAMS Health'))->toBe($expected);
})->with(function (): array {
    $site = 'UAMS Health';
    $sep = ' | ';
    $o = 'B';

    return [
        // "A | B | {expertise} | {city} | UAMS Health" is 23 + 1 + 1 + expertise + city characters.
        'area of expertise form at 60' => [$o, str_repeat('c', 20), str_repeat('e', 15), 'A'.$sep.$o.$sep.str_repeat('e', 15).$sep.str_repeat('c', 20).$sep.$site],
        'area of expertise form at 61 falls to the city form' => [$o, str_repeat('c', 20), str_repeat('e', 16), 'A'.$sep.$o.$sep.str_repeat('c', 20).$sep.$site],
        // "A | B | {city} | UAMS Health" is 20 + 1 + 1 + city characters.
        'city form at 60' => [$o, str_repeat('c', 38), '', 'A'.$sep.$o.$sep.str_repeat('c', 38).$sep.$site],
        'city form at 61 falls to the clinical title form' => [$o, str_repeat('c', 39), '', 'A'.$sep.$o.$sep.$site],
        // "A | {title} | UAMS Health" is 17 + 1 + title characters.
        'clinical title form at 60' => [str_repeat('t', 42), '', '', 'A'.$sep.str_repeat('t', 42).$sep.$site],
        'clinical title form at 61 falls to the name form' => [str_repeat('t', 43), '', '', 'A'.$sep.$site],
    ];
});

test('the provider page title is read from the profile, with none of the old title globals set', function (): void {
    foreach (['full_name_attr', 'provider_occupation_title_attr', 'primary_appointment_city_attr', 'expertise_primary_name'] as $name) {
        unset($GLOBALS[$name]);
    }

    $GLOBALS['profile'] = titles_test_profile('Jo Smith', 'Cardiologist', 'Little Rock', 'Heart');

    expect(uamswp_fad_title_single_physicians('SEOPress title'))->toBe('Jo Smith | Cardiologist | Heart | Little Rock | UAMS Health');
});

test('the provider page title keeps the title SEOPress built when there is no provider profile', function (mixed $profile): void {
    $GLOBALS['profile'] = $profile;

    expect(uamswp_fad_title_single_physicians('SEOPress title'))->toBe('SEOPress title');
})->with([
    'no profile' => [null],
    'something else named profile' => [new stdClass],
]);

test('the provider meta description is the excerpt on the profile, with no excerpt global set', function (): void {
    unset($GLOBALS['excerpt']);
    $GLOBALS['profile'] = titles_test_profile('Jo Smith', excerpt: 'Jo Smith is a cardiologist at Heart Clinic employed by UAMS Health.');

    expect(uamswp_fad_description_single_physicians('SEOPress description'))->toBe('Jo Smith is a cardiologist at Heart Clinic employed by UAMS Health.');
});

test('the provider meta description keeps the description SEOPress built without a profile or an excerpt', function (mixed $profile): void {
    $GLOBALS['profile'] = $profile;

    expect(uamswp_fad_description_single_physicians('SEOPress description'))->toBe('SEOPress description');
})->with([
    'no profile' => [null],
    'an empty excerpt' => [fn () => titles_test_profile('Jo Smith', excerpt: '')],
    'no excerpt' => [fn () => titles_test_profile('Jo Smith')],
]);

test('the archive excerpt length is 35 words', function (): void {
    expect(wpdocs_custom_excerpt_length(55))->toBe(35);
});

test('the custom field excerpt trims the field text and runs the excerpt filters', function (): void {
    when('get_field')->justReturn('Some [code] text');
    when('strip_shortcodes')->alias(static fn (string $text): string => str_replace('[code] ', '', $text));
    when('apply_filters')->alias(static fn (string $tag, mixed $value): mixed => $tag === 'excerpt_more' ? ' (more)' : '<'.$tag.'>'.$value);
    when('wp_trim_words')->alias(static fn (string $text, int $words, string $more): string => $text.'|'.$words.'|'.$more);

    expect(custom_field_excerpt('field'))->toBe('<the_excerpt><the_content>Some text|35| (more)');
});

test('the custom field excerpt trims to 35 words and passes the excerpt-more filter the ellipsis marker', function (): void {
    $received = [];
    when('get_field')->justReturn('Some text');
    when('strip_shortcodes')->alias(static fn (string $text): string => $text);
    when('apply_filters')->alias(static function (string $tag, mixed $value) use (&$received): mixed {
        $received[$tag] = $value;

        return $tag === 'excerpt_more' ? '<more:'.$value.'>' : $value;
    });
    when('wp_trim_words')->alias(static fn (string $text, int $words, string $more): string => $text.'|'.$words.'|'.$more);

    expect(custom_field_excerpt('field'))->toBe('Some text|35|<more: [...]>')
        ->and($received['excerpt_more'])->toBe(' [...]');
});

test('the custom field excerpt escapes a CDATA terminator in the text', function (): void {
    when('get_field')->justReturn('before ]]> after');
    when('strip_shortcodes')->alias(static fn (string $text): string => $text);
    when('apply_filters')->alias(static fn (string $tag, mixed $value): mixed => $value);
    when('wp_trim_words')->alias(static fn (string $text, int $words, string $more): string => $text);

    expect(custom_field_excerpt('field'))->toBe('before ]]&gt; after');
});

test('the custom field excerpt of a field with no value is not trimmed or run through the shortcode filter', function (mixed $value): void {
    when('get_field')->justReturn($value);
    when('strip_shortcodes')->alias(static function (): string {
        throw new LogicException('a field with no value is not stripped');
    });
    when('apply_filters')->alias(static fn (string $tag, mixed $text): mixed => [$tag, $text]);

    expect(custom_field_excerpt('field'))->toBe(['the_excerpt', $value]);
})->with([
    'null' => [null],
    'false' => [false],
]);

test('the custom field excerpt of an empty field is passed through the excerpt filter untrimmed', function (): void {
    when('get_field')->justReturn('');
    when('apply_filters')->alias(static fn (string $tag, mixed $value): mixed => $tag.':'.$value);

    expect(custom_field_excerpt('field'))->toBe('the_excerpt:');
});
