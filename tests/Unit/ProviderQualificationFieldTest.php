<?php

/**
 * Pins the provider qualification field on the location (#1624): a three-choice radio whose stored values are the ones
 * `UAMS-Web/aether-clinical#197` defines, defaulting to the usual rules.
 */

declare(strict_types=1);

/**
 * The provider qualification field, read from the location group.
 *
 * @return array<string, mixed>
 */
function uamswp_test_provider_qualification_field(): array
{
    $group = json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_locations.json'), true);

    foreach ($group['fields'] as $field) {
        if ($field['key'] === 'field_location_provider_qualification') {
            return $field;
        }
    }

    throw new RuntimeException('field_location_provider_qualification is not in the location group');
}

test('the field is a radio with the question and the three stored values the Statamic side reads', function (): void {
    $field = uamswp_test_provider_qualification_field();

    expect($field['name'])->toBe('provider_qualification')
        ->and($field['label'])->toBe('How can providers here qualify?')
        ->and($field['type'])->toBe('radio')
        ->and($field['choices'])->toBe([
            'usual_rules' => 'The usual rules only',
            'every_provider' => 'Every provider at this location',
            'treatment_team' => 'Treatment team members at this location',
        ]);
});

test('a location that never chose reads as the usual rules, and no choice has to be made', function (): void {
    $field = uamswp_test_provider_qualification_field();

    expect($field['default_value'])->toBe('usual_rules')
        ->and($field['required'])->toBe(0)
        ->and($field['allow_null'])->toBe(0)
        ->and($field['other_choice'])->toBe(0)
        ->and(array_keys($field['choices']))->toContain($field['default_value']);
});

test('each choice is a value the field accepts and the location group is the only one that holds the field', function (string $choice): void {
    $field = uamswp_test_provider_qualification_field();
    $others = 0;

    foreach (glob(UAMS_FAD_PATH.'assets/json/acf-json/group_*.json') as $file) {
        $others += substr_count((string) file_get_contents($file), '"name": "provider_qualification"');
    }

    expect($field['choices'])->toHaveKey($choice)
        ->and($others)->toBe(1);
})->with(['usual_rules', 'every_provider', 'treatment_team']);

test('PHPStan reads the field as a string, false or null', function (): void {
    $types = require UAMS_FAD_PATH.'phpstan/acf-field-types.php';

    expect($types['provider_qualification'])->toBe('string|false|null');
});
