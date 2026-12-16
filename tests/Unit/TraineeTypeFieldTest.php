<?php

/**
 * Pins the trainee type on the provider profile (#1622): the required radio field, the five stored values it shares with
 * the Statamic person blueprint, and its validation. The old resident toggle is retired (#1645).
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\when;

require_once __DIR__.'/../Support/acf-functions.php';

const UAMSWP_TEST_TRAINEE_TYPES = ['none', 'resident', 'fellow', 'intern', 'student'];

/**
 * The provider field group, decoded.
 *
 * @return array<string, mixed>
 */
function uamswp_test_trainee_group(): array
{
    return json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);
}

test('the provider group has the trainee type radio right after the Clinical Role Details tab', function (): void {
    $group = uamswp_test_trainee_group();
    $keys = array_column($group['fields'], 'key');
    $index = array_search('field_physician_trainee_type', $keys, true);

    expect($group['location'])->toBe([[['param' => 'post_type', 'operator' => '==', 'value' => 'provider']]])
        ->and($index)->toBeInt()
        ->and($keys[$index - 1])->toBe('field_physician_clinical_tab');

    $field = $group['fields'][$index];

    expect($field['name'])->toBe('physician_trainee_type')
        ->and($field['type'])->toBe('radio')
        ->and($field['choices'])->toBe(['none' => 'Not a trainee', 'resident' => 'Resident', 'fellow' => 'Fellow', 'intern' => 'Intern', 'student' => 'Student'])
        ->and($field['default_value'])->toBe('')
        ->and($field['allow_null'])->toBe(1)
        ->and($field['required'])->toBe(1)
        ->and($field['other_choice'])->toBe(0)
        ->and($field['return_format'])->toBe('value')
        ->and($field['conditional_logic'])->toBe(0);
});

test('the choices are the five Statamic trainee_type values, in order, with their labels', function (): void {
    uamswp_test_acf_functions();

    expect(uamswp_trainee_type_choices())->toBe([
        'none' => 'Not a trainee',
        'resident' => 'Resident',
        'fellow' => 'Fellow',
        'intern' => 'Intern',
        'student' => 'Student',
    ]);
});

test('validation accepts every one of the five values, resident included', function (string $value): void {
    uamswp_test_acf_functions();

    expect(uamswp_trainee_type_validate(true, $value, [], 'acf[field_physician_trainee_type]'))->toBeTrue();
})->with(UAMSWP_TEST_TRAINEE_TYPES);

test('validation rejects a value that is not one of the five', function (mixed $value): void {
    uamswp_test_acf_functions();

    expect(uamswp_trainee_type_validate(true, $value, [], 'acf[field_physician_trainee_type]'))
        ->toBe('Choose a trainee type from the list.');
})->with([
    'unknown' => ['chief'],
    'label instead of value' => ['Fellow'],
    'empty' => [''],
    'null' => [null],
    'array' => [['fellow']],
]);

test('validation passes an earlier failure through unchanged', function (): void {
    uamswp_test_acf_functions();

    expect(uamswp_trainee_type_validate('Earlier message', 'chief', [], 'acf[field_physician_trainee_type]'))->toBe('Earlier message')
        ->and(uamswp_trainee_type_validate('The field is required', '', [], 'acf[field_physician_trainee_type]'))->toBe('The field is required')
        ->and(uamswp_trainee_type_validate(false, 'resident', [], 'acf[field_physician_trainee_type]'))->toBeFalse();
});

test('the resident toggle sits in the Deprecated Fields tab, says it is deprecated and points to the trainee type', function (): void {
    $keys = array_column(uamswp_test_trainee_group()['fields'], 'key');
    $fields = array_column(uamswp_test_trainee_group()['fields'], null, 'key');

    expect(array_search('field_physician_resident', $keys, true))->toBe(array_search('field_physician_deprecated_tab', $keys, true) + 1)
        ->and($fields['field_physician_resident']['name'])->toBe('physician_resident')
        ->and($fields['field_physician_resident']['type'])->toBe('true_false')
        ->and($fields['field_physician_resident']['instructions'])->toContain('Deprecated')
        ->and($fields['field_physician_resident']['instructions'])->toContain('Is the Provider a Trainee?')
        ->and($fields['field_physician_deprecated_tab']['conditional_logic'])->toBe([[['field' => 'field_physician_deprecated_tab', 'operator' => '==', 'value' => 'false']]]);
});

test('no rule in the provider group names the resident toggle', function (): void {
    $found = [];
    $walk = static function (mixed $node) use (&$walk, &$found): void {
        if (! is_array($node)) {
            return;
        }

        foreach (is_array($node['conditional_logic'] ?? null) ? $node['conditional_logic'] : [] as $group) {
            foreach ($group as $condition) {
                if (($condition['field'] ?? null) === 'field_physician_resident') {
                    $found[] = (string) ($node['key'] ?? '');
                }
            }
        }

        foreach ($node as $child) {
            $walk($child);
        }
    };
    $walk(uamswp_test_trainee_group()['fields']);

    expect($found)->toBe([]);
});

test('every field that was hidden for a Resident trainee still is, and the trainee radio and Resident Role Details tab follow the trainee type alone', function (): void {
    $fields = array_column(uamswp_test_trainee_group()['fields'], null, 'key');
    $hidden = array_filter($fields, static fn (array $field): bool => is_array($field['conditional_logic'] ?? null)
        && in_array(['field' => 'field_physician_trainee_type', 'operator' => '!=', 'value' => 'resident'], $field['conditional_logic'][0], true));

    // The 14 fields the toggle rules covered, each with the Resident hide condition and nothing from the toggle.
    expect(array_keys($hidden))->toHaveCount(14)
        ->and($hidden)->toHaveKey('field_physician_title')
        ->and($hidden)->toHaveKey('field_physician_gmb_tab');

    foreach ($hidden as $key => $field) {
        expect($field['conditional_logic'][0][0])->toBe(['field' => 'field_physician_trainee_type', 'operator' => '!=', 'value' => 'resident'], $key);
    }

    // The radio is always shown, and the tab shows for a Resident trainee only.
    expect($fields['field_physician_trainee_type']['conditional_logic'])->toBe(0)
        ->and($fields['field_physician_resident_profile_tab']['conditional_logic'])->toBe([
            [['field' => 'field_physician_trainee_type', 'operator' => '==', 'value' => 'resident']],
        ]);
});

test('a provider is a resident only when the trainee type is Resident', function (mixed $type, bool $expected): void {
    $ids = [];

    when('get_field')->alias(static function (string $field, mixed $id = null) use ($type, &$ids): mixed {
        // Nothing reads the old toggle: any other field name fails here.
        expect($field)->toBe('physician_trainee_type');
        $ids[] = $id;

        return $type;
    });

    expect(uamswp_provider_is_resident(42))->toBe($expected)
        ->and($ids)->toBe([42]);

    // With no post ID, the read is for the current post, which get_field() takes as false.
    $ids = [];

    expect(uamswp_provider_is_resident())->toBe($expected)
        ->and($ids)->toBe([false]);
})->with([
    'Resident' => ['resident', true],
    'fellow' => ['fellow', false],
    'intern' => ['intern', false],
    'student' => ['student', false],
    'not a trainee' => ['none', false],
    'nothing saved' => ['', false],
    'nothing saved, null' => [null, false],
]);
