<?php

/**
 * Pins the Education and Training repeater on the provider profile (#1751): the stacked layout, the field order, the
 * Degree and Specialty fields, and the Notes field that keeps the name and key it had as Description.
 */

declare(strict_types=1);

use function Brain\Monkey\Filters\expectApplied;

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

/**
 * The names of the education types that show each optional field.
 *
 * @return array{degree: list<string>, specialty: list<string>}
 */
function uamswp_test_education_field_type_names(): array
{
    return [
        'degree' => ['Medical School', 'Postgraduate Education', 'Undergraduate Education'],
        'specialty' => ['Chief Residency', 'Diploma', 'Externship', 'Fellowship', 'Internship', 'Postdoctoral Fellowship', 'Postgraduate Education', 'Residency', 'Undergraduate Education'],
    ];
}

/**
 * Loads the file that defines the type lists, with its hooks registered through Brain Monkey.
 */
function uamswp_test_education_fields(): void
{
    require_once UAMS_FAD_PATH.'includes/class.fad-education-fields.php';
}

test('the shared lists name the production IDs of the types that show each field', function (string $name): void {
    uamswp_test_education_fields();
    $expected = array_map(fn (string $type): int => UAMSWP_TEST_EDUCATION_TYPES[$type], uamswp_test_education_field_type_names()[$name]);

    expect(uamswp_education_field_types()[$name])->toEqualCanonicalizing($expected)
        ->and(uamswp_education_field_types()[$name])->toHaveCount(count($expected));
})->with(['degree', 'specialty']);

test('the conditions stored in the field group match the shared lists', function (string $name, string $key): void {
    uamswp_test_education_fields();
    $field = uamswp_test_education_sub_field($name);
    $expected = array_map(fn (string $type): array => [[
        'field' => 'field_physician_appointment_education_type',
        'operator' => '==',
        'value' => (string) UAMSWP_TEST_EDUCATION_TYPES[$type],
    ]], uamswp_test_education_field_type_names()[$name]);

    expect($field['conditional_logic'])->toEqualCanonicalizing($expected)
        ->and($field['conditional_logic'])->toEqualCanonicalizing(uamswp_education_field_conditions($name))
        ->and(uamswp_education_field_load_conditions($field + ['conditional_logic' => 0])['conditional_logic'])->toBe(uamswp_education_field_conditions($name))
        ->and($field['key'])->toBe($key);
})->with([
    'degree' => ['degree', 'field_physician_appointment_degree'],
    'specialty' => ['specialty', 'field_physician_appointment_specialty'],
]);

test('the degree and specialty conditions are built from the shared lists when ACF loads them', function (): void {
    uamswp_test_education_fields();
    uamswp_education_fields_register_hooks();

    expect(has_filter('acf/load_field/key=field_physician_appointment_degree', 'uamswp_education_field_load_conditions'))->toBe(10)
        ->and(has_filter('acf/load_field/key=field_physician_appointment_specialty', 'uamswp_education_field_load_conditions'))->toBe(10);

    $built = uamswp_education_field_load_conditions(['name' => 'degree', 'conditional_logic' => 0]);

    expect($built['conditional_logic'])->toBe([
        [['field' => 'field_physician_appointment_education_type', 'operator' => '==', 'value' => '1480']],
        [['field' => 'field_physician_appointment_education_type', 'operator' => '==', 'value' => '1490']],
        [['field' => 'field_physician_appointment_education_type', 'operator' => '==', 'value' => '1481']],
    ])->and($built['name'])->toBe('degree');
});

test('a field shows only for the types in its list, and the other fields show for every type', function (string $name, mixed $type, bool $shown): void {
    uamswp_test_education_fields();

    expect(uamswp_education_field_shown($name, $type))->toBe($shown);
})->with([
    'degree, Medical School' => ['degree', 1480, true],
    'degree, Medical School as a string' => ['degree', '1480', true],
    'degree, Residency' => ['degree', 1475, false],
    'specialty, Residency' => ['specialty', 1475, true],
    'specialty, Medical School' => ['specialty', 1480, false],
    'degree, no type' => ['degree', null, false],
    'specialty, no type' => ['specialty', '', false],
    'notes, a type in neither list' => ['description', 628, true],
    'school, no type' => ['school', null, true],
]);

test('a site whose terms have other IDs replaces the lists through a filter', function (): void {
    uamswp_test_education_fields();
    expectApplied('uamswp_fad_education_field_types')->andReturn(['degree' => ['a' => '7'], 'specialty' => [2 => 8, 5 => '9']]);

    expect(uamswp_education_field_types())->toBe(['degree' => [7], 'specialty' => [8, 9]]);
});

test('a filter that drops a list hides that field for every type, in the editor and the output', function (): void {
    uamswp_test_education_fields();
    expectApplied('uamswp_fad_education_field_types')->andReturn(['degree' => [7]]);

    expect(uamswp_education_field_types())->toBe(['degree' => [7], 'specialty' => []])
        ->and(uamswp_education_field_conditions('specialty'))->toBe([[['field' => 'field_physician_appointment_education_type', 'operator' => '==', 'value' => '0']]])
        ->and(uamswp_education_field_shown('specialty', 1475))->toBeFalse();
});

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
