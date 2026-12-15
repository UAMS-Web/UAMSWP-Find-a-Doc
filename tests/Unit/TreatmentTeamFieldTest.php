<?php

/**
 * Pins the treatment team switch on the provider profile (#1625): a yes/no field matching `treatment_team_query` on
 * the Statamic person blueprint, off unless an editor turns it on, and asked only where patients are not appointed to
 * the provider.
 */

declare(strict_types=1);

/**
 * The provider field group, decoded.
 *
 * @return array<string, mixed>
 */
function uamswp_test_treatment_team_group(): array
{
    return json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);
}

/**
 * The treatment team field, read from the group.
 *
 * @return array<string, mixed>
 */
function uamswp_test_treatment_team_field(): array
{
    foreach (uamswp_test_treatment_team_group()['fields'] as $field) {
        if ($field['key'] === 'field_physician_treatment_team') {
            return $field;
        }
    }

    throw new RuntimeException('field_physician_treatment_team is not in the provider group');
}

/**
 * Every field and sub-field in a list of fields, depth first.
 *
 * @param  list<array<string, mixed>>  $fields
 * @return list<array<string, mixed>>
 */
function uamswp_test_treatment_team_flatten(array $fields): array
{
    $all = [];

    foreach ($fields as $field) {
        $all[] = $field;
        $all = [...$all, ...uamswp_test_treatment_team_flatten($field['sub_fields'] ?? [])];
    }

    return $all;
}

/**
 * Whether ACF shows a field for the given values of the fields its rules name: any one group of rules all holding.
 * Values compare as strings, as they do in the editor, and a field that holds no value compares as ''.
 *
 * @param  list<list<array{field: string, operator: string, value: string}>>  $logic
 * @param  array<string, string>  $values
 */
function uamswp_test_treatment_team_shown(array $logic, array $values): bool
{
    foreach ($logic as $group) {
        $holds = true;

        foreach ($group as $rule) {
            $value = $values[$rule['field']] ?? '';
            $holds = $holds && match ($rule['operator']) {
                '==' => $value === $rule['value'],
                '!=' => $value !== $rule['value'],
                default => throw new RuntimeException('unexpected operator '.$rule['operator']),
            };
        }

        if ($holds) {
            return true;
        }
    }

    return false;
}

test('the provider group has the treatment team switch right after the appointments question', function (): void {
    $group = uamswp_test_treatment_team_group();
    $keys = array_column($group['fields'], 'key');
    $index = array_search('field_physician_treatment_team', $keys, true);

    expect($group['location'])->toBe([[['param' => 'post_type', 'operator' => '==', 'value' => 'provider']]])
        ->and($index)->toBeInt()
        ->and($keys[$index - 1])->toBe('field_physician_eligible_appointments');
});

test('the switch is a yes/no toggle asking the question the person blueprint asks', function (): void {
    $field = uamswp_test_treatment_team_field();

    expect($field['name'])->toBe('physician_treatment_team')
        ->and($field['label'])->toBe('Is this provider part of a treatment team?')
        ->and($field['type'])->toBe('true_false')
        ->and($field['ui'])->toBe(1)
        ->and($field['instructions'])->toBe('Not specific to one clinic, program or location.');
});

test('the switch is off unless an editor turns it on, and never has to be answered', function (): void {
    $field = uamswp_test_treatment_team_field();

    expect($field['default_value'])->toBe(0)
        ->and($field['required'])->toBe(0);
});

test('the stored name is used by no other field or sub-field in the group', function (): void {
    $names = array_column(uamswp_test_treatment_team_flatten(uamswp_test_treatment_team_group()['fields']), 'name');

    expect(array_count_values($names)['physician_treatment_team'])->toBe(1);
});

test('the switch is asked only of a provider who is not a resident and is not appointed to as an individual', function (string $resident, string $type, string $appointments, bool $shown): void {
    $logic = uamswp_test_treatment_team_field()['conditional_logic'];

    expect(uamswp_test_treatment_team_shown($logic, [
        'field_physician_resident' => $resident,
        'field_physician_trainee_type' => $type,
        'field_physician_eligible_appointments' => $appointments,
    ]))->toBe($shown);
})->with([
    'not a resident, no trainee type chosen, appointments not yet answered' => ['0', '', '', true],
    'not a resident, not a trainee, not appointed to as an individual' => ['0', 'none', '0', true],
    'not a resident, a fellow, not appointed to as an individual' => ['0', 'fellow', '0', true],
    'not a resident, not a trainee, appointed to as an individual' => ['0', 'none', '1', false],
    'resident toggle, appointments not yet answered' => ['1', 'resident', '', false],
    'resident toggle, not appointed to as an individual' => ['1', 'resident', '0', false],
    'Resident trainee, toggle off, appointments not yet answered' => ['0', 'resident', '', false],
    'Resident trainee, toggle off, not appointed to as an individual' => ['0', 'resident', '0', false],
    'Resident trainee, toggle off, appointed to as an individual' => ['0', 'resident', '1', false],
]);

test('PHPStan reads the switch as a boolean', function (): void {
    $types = require UAMS_FAD_PATH.'phpstan/acf-field-types.php';

    expect($types['physician_treatment_team'])->toBe('bool|null');
});
