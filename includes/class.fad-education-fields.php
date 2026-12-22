<?php

declare(strict_types=1);

// Degree and Specialty on an Education and Training row
//
// Each row of physician_education has an Education or Training Type, and its Degree and Specialty fields show only for
// some types (#1751). uamswp_education_field_types() is the one place that says which. The field group's conditions
// are built from it when ACF loads the two fields, and the provider page and REST output leave out a value whose row's
// type hides its field, so a value typed under one type and hidden by a later change of type is kept in storage but
// not shown (#1754).

// A Unit test loads this file once, before the test that would see the call, so no Unit test is credited with it.
// tests/Integration/PluginLoadTest.php fails without it, since the two load_field filters are then never added.
// @pest-mutate-ignore: RemoveFunctionCall
uamswp_education_fields_register_hooks();

/**
 * Registers the filters that build the Degree and Specialty conditions.
 */
function uamswp_education_fields_register_hooks(): void
{

    add_filter('acf/load_field/key=field_physician_appointment_degree', 'uamswp_education_field_load_conditions');
    add_filter('acf/load_field/key=field_physician_appointment_specialty', 'uamswp_education_field_load_conditions');

}

/**
 * The Education or Training Type term IDs that show each optional sub field, by sub field name.
 *
 * The IDs are the `educationtype` terms on uamshealth.com. The `uamswp_fad_education_field_types` filter replaces them
 * on a site whose terms have other IDs.
 *
 * @return array{degree: list<int>, specialty: list<int>}
 */
function uamswp_education_field_types(): array
{

    $types = [
        // Medical School, Postgraduate Education, Undergraduate Education
        'degree' => [1480, 1490, 1481],
        // Chief Residency, Diploma, Externship, Fellowship, Internship, Postdoctoral Fellowship, Postgraduate Education,
        // Residency, Undergraduate Education
        'specialty' => [7541, 1494, 7540, 1476, 1474, 6001, 1490, 1475, 1481],
    ];

    $filtered = uamswp_fad_arr(apply_filters('uamswp_fad_education_field_types', $types));

    // Keep the two keys, each a list of term IDs, whatever the filter returned
    return [
        'degree' => array_values(array_map(uamswp_fad_int(...), uamswp_fad_arr($filtered['degree'] ?? []))),
        'specialty' => array_values(array_map(uamswp_fad_int(...), uamswp_fad_arr($filtered['specialty'] ?? []))),
    ];

}

/**
 * Whether a row of the given Education or Training Type shows a sub field.
 *
 * A sub field with no list (the type, the organization and the notes) shows for every type.
 */
function uamswp_education_field_shown(string $name, mixed $type): bool
{

    $types = uamswp_education_field_types();

    if (! array_key_exists($name, $types)) {

        return true;

    }

    return in_array(uamswp_fad_int($type), $types[$name], true);

}

/**
 * The ACF conditional logic that shows a sub field for its types: one OR group per type.
 *
 * ACF compares a taxonomy field's condition with the selected term's ID, so each group names an ID. An empty list
 * gives one group naming ID 0, which no term has: ACF reads no conditions at all as "always show", and the field must
 * stay hidden for every type, as it is in the output.
 *
 * @return list<list<array{field: string, operator: string, value: string}>>
 */
function uamswp_education_field_conditions(string $name): array
{

    $types = uamswp_education_field_types()[$name] ?? [];

    return array_map(static fn (int $type): array => [[
        'field' => 'field_physician_appointment_education_type',
        'operator' => '==',
        'value' => (string) $type,
    ]], $types !== [] ? $types : [0]);

}

/**
 * Builds the Degree or Specialty field's conditions from uamswp_education_field_types() as ACF loads the field.
 *
 * @param  array<string, mixed>  $field
 * @return array<string, mixed>
 */
function uamswp_education_field_load_conditions(array $field): array
{

    $field['conditional_logic'] = uamswp_education_field_conditions(uamswp_fad_str($field['name'] ?? null));

    return $field;

}
