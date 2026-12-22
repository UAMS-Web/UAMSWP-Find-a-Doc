<?php

/**
 * Pins the Education and Training repeater on the provider profile (#1751): the stacked layout, the field order, the
 * Degree and Specialty fields, and the Notes field that keeps the name and key it had as Description.
 */

declare(strict_types=1);

/**
 * The Education and Training repeater of the provider field group, decoded.
 *
 * @return array<string, mixed>
 */
function uamswp_test_education_repeater(): array
{
    $group = json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);
    $matches = array_values(array_filter($group['fields'], fn (array $field): bool => $field['name'] === 'physician_education'));

    expect($matches)->toHaveCount(1);

    return $matches[0];
}

/**
 * One sub field of the repeater, by name.
 *
 * @return array<string, mixed>
 */
function uamswp_test_education_sub_field(string $name): array
{
    $matches = array_values(array_filter(uamswp_test_education_repeater()['sub_fields'], fn (array $field): bool => $field['name'] === $name));

    expect($matches)->toHaveCount(1);

    return $matches[0];
}

test('the repeater stacks each row, with every label above its input', function (): void {
    expect(uamswp_test_education_repeater()['layout'])->toBe('block');
});

test('the rows hold the type, organization, degree, specialty and notes in that order', function (): void {
    expect(array_column(uamswp_test_education_repeater()['sub_fields'], 'name'))
        ->toBe(['education_type', 'school', 'degree', 'specialty', 'description']);
});

test('the degree and specialty are optional text fields', function (string $name, string $key, string $label): void {
    $field = uamswp_test_education_sub_field($name);

    expect($field['key'])->toBe($key)
        ->and($field['label'])->toBe($label)
        ->and($field['type'])->toBe('text')
        ->and($field['required'])->toBe(0);
})->with([
    'degree' => ['degree', 'field_physician_appointment_degree', 'Degree'],
    'specialty' => ['specialty', 'field_physician_appointment_specialty', 'Specialty'],
]);

/**
 * The Education or Training Type terms on uamshealth.com, by name, as read from production on 2026-12-22. ACF compares
 * a taxonomy condition with the selected term's ID, so the conditions name these IDs.
 */
const UAMSWP_TEST_EDUCATION_TYPES = [
    'Chief Residency' => 7541,
    'Diploma' => 1494,
    'Externship' => 7540,
    'Fellowship' => 1476,
    'Internship' => 1474,
    'Medical School' => 1480,
    'Postdoctoral Fellowship' => 6001,
    'Postgraduate Education' => 1490,
    'Residency' => 1475,
    'Undergraduate Education' => 1481,
];

test('the type field stores the term ID that the conditions compare', function (): void {
    $field = uamswp_test_education_sub_field('education_type');

    expect($field['key'])->toBe('field_physician_appointment_education_type')
        ->and($field['taxonomy'])->toBe('educationtype')
        ->and($field['return_format'])->toBe('id')
        ->and($field['multiple'])->toBe(0);
});

test('the degree and specialty show only for their education types', function (string $name, array $types): void {
    $expected = array_map(fn (string $type): array => [[
        'field' => 'field_physician_appointment_education_type',
        'operator' => '==',
        'value' => (string) UAMSWP_TEST_EDUCATION_TYPES[$type],
    ]], $types);

    expect(uamswp_test_education_sub_field($name)['conditional_logic'])->toEqualCanonicalizing($expected);
})->with([
    'degree' => ['degree', ['Medical School', 'Postgraduate Education', 'Undergraduate Education']],
    'specialty' => ['specialty', ['Chief Residency', 'Diploma', 'Externship', 'Fellowship', 'Internship', 'Postdoctoral Fellowship', 'Postgraduate Education', 'Residency', 'Undergraduate Education']],
]);

test('the type, organization and notes always show', function (string $name): void {
    expect(uamswp_test_education_sub_field($name)['conditional_logic'])->toBe(0);
})->with(['education_type', 'school', 'description']);

test('the notes field keeps the name and key it had as Description', function (): void {
    $field = uamswp_test_education_sub_field('description');

    expect($field['key'])->toBe('field_physician_appointment_description')
        ->and($field['label'])->toBe('Notes')
        ->and($field['type'])->toBe('text')
        ->and($field['required'])->toBe(0)
        ->and($field['instructions'])->not->toContain('degree');
});
