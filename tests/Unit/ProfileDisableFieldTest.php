<?php

/**
 * Pins the "asked not to have a clinical provider profile" switch on the provider profile (#1626): a yes/no field
 * matching `clinical_profile_disable_query` on the Statamic person blueprint, off unless an editor turns it on, and
 * exposed to the migration API like every other field in the group.
 */

declare(strict_types=1);

/**
 * The provider field group, decoded.
 *
 * @return array<string, mixed>
 */
function uamswp_test_profile_disable_group(): array
{
    return json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);
}

/**
 * The profile-disable field, read from the group.
 *
 * @return array<string, mixed>
 */
function uamswp_test_profile_disable_field(): array
{
    foreach (uamswp_test_profile_disable_group()['fields'] as $field) {
        if ($field['key'] === 'field_physician_profile_disable') {
            return $field;
        }
    }

    throw new RuntimeException('field_physician_profile_disable is not in the provider group');
}

test('the provider group carries the switch', function (): void {
    $group = uamswp_test_profile_disable_group();

    expect($group['location'])->toBe([[['param' => 'post_type', 'operator' => '==', 'value' => 'provider']]])
        ->and(array_column($group['fields'], 'key'))->toContain('field_physician_profile_disable');
});

test('the switch is a yes/no toggle asking the question the person blueprint asks', function (): void {
    $field = uamswp_test_profile_disable_field();

    expect($field['name'])->toBe('physician_profile_disable')
        ->and($field['label'])->toBe('Did the provider ask not to have a clinical provider profile?')
        ->and($field['type'])->toBe('true_false')
        ->and($field['ui'])->toBe(1)
        ->and($field['instructions'])->toBe('Turn this on only when the provider asked not to have a clinical provider profile. A provider with this on does not get one.');
});

test('the switch is off unless an editor turns it on, never has to be answered, and is always shown', function (): void {
    $field = uamswp_test_profile_disable_field();

    expect($field['default_value'])->toBe(0)
        ->and($field['required'])->toBe(0)
        ->and($field['conditional_logic'])->toBe(0);
});

test('PHPStan reads the switch as a boolean', function (): void {
    $types = require UAMS_FAD_PATH.'phpstan/acf-field-types.php';

    expect($types['physician_profile_disable'])->toBe('bool|null');
});

test('the stored name is used by no other field or sub-field in the group', function (): void {
    $names = [];
    $walk = function (array $fields) use (&$walk, &$names): void {
        foreach ($fields as $field) {
            $names[] = $field['name'] ?? '';
            $walk($field['sub_fields'] ?? []);
        }
    };
    $walk(uamswp_test_profile_disable_group()['fields']);

    expect(array_count_values($names)['physician_profile_disable'])->toBe(1);
});
