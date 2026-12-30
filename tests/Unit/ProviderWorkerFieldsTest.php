<?php

/**
 * Pins the three UAMS worker fields on the provider profile (#1786): optional, without a default,
 * shown only for a worker, and read by nothing that prints a profile.
 */

declare(strict_types=1);

/**
 * The provider field group's fields, by name, and the names in the order they are listed.
 *
 * @return array<string, array<string, mixed>>
 */
function uamswp_test_worker_fields(): array
{
    $group = json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);

    return array_column($group['fields'], null, 'name');
}

const UAMSWP_TEST_WORKER_NAMES = ['physician_uams_worker_query', 'physician_uams_worker_subtype', 'physician_uams_employee_subtype'];

test('the three fields follow the Workday Student ID, with their labels and stored values', function (): void {
    $fields = uamswp_test_worker_fields();
    $names = array_keys($fields);
    $at = array_search('physician_workday_student_id', $names, true);

    expect(array_slice($names, $at + 1, 3))->toBe(UAMSWP_TEST_WORKER_NAMES)
        ->and(array_column(array_intersect_key($fields, array_flip(UAMSWP_TEST_WORKER_NAMES)), 'label'))->toBe(['Is the Provider Currently a UAMS Worker?', 'UAMS Worker Subtype', 'UAMS Employee Subtype'])
        ->and($fields['physician_uams_worker_query']['type'])->toBe('button_group')
        ->and($fields['physician_uams_worker_query']['choices'])->toBe([0 => 'No', 1 => 'Yes'])
        ->and($fields['physician_uams_worker_subtype']['choices'])->toBe(['employee' => 'Employee', 'contingent_worker' => 'Contingent Worker'])
        ->and($fields['physician_uams_employee_subtype']['choices'])->toBe(['regular' => 'Regular', 'temporary' => 'Temporary', 'less_than_annual_appointment' => 'Less-Than-Annual Appointment']);
});

test('no worker field is required or has a default, and each can be left or made empty', function (string $name): void {
    $field = uamswp_test_worker_fields()[$name];

    expect($field['required'])->toBe(0)
        ->and($field['default_value'])->toBe('')
        ->and($field['allow_null'])->toBe(1);
})->with(UAMSWP_TEST_WORKER_NAMES);

test('a subtype is shown only for a worker, and the employee subtype only for an employee', function (): void {
    $fields = uamswp_test_worker_fields();
    $worker = ['field' => 'field_physician_uams_worker_query', 'operator' => '==', 'value' => '1'];

    expect($fields['physician_uams_worker_query']['conditional_logic'])->toBe(0)
        ->and($fields['physician_uams_worker_subtype']['conditional_logic'])->toBe([[$worker]])
        ->and($fields['physician_uams_employee_subtype']['conditional_logic'])->toBe([[$worker, ['field' => 'field_physician_uams_worker_subtype', 'operator' => '==', 'value' => 'employee']]]);
});

test('no PHP file the plugin ships reads a worker field, and the group is not in the REST API', function (): void {
    $group = json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);
    $files = [UAMS_FAD_PATH.'uamswp-find-a-doc.php', ...glob(UAMS_FAD_PATH.'includes/*.php'), ...glob(UAMS_FAD_PATH.'templates/*.php'), ...glob(UAMS_FAD_PATH.'templates/*/*.php')];
    $reads = fn (string $needle): array => array_filter($files, fn (string $file): bool => str_contains((string) file_get_contents($file), $needle));

    expect($group['show_in_rest'] ?? 0)->toBeFalsy()
        ->and($reads('physician_workday_student_id'))->not->toBeEmpty('the search can find a field name')
        ->and($reads('physician_uams_'))->toBeEmpty();
});
