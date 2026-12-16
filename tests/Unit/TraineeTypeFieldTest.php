<?php

/**
 * Pins the trainee type on the provider profile (#1622): the required radio field, the five stored values it shares with
 * the Statamic person blueprint, and the three hooks that keep it in agreement with physician_resident.
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\when;

require_once __DIR__.'/../Support/acf-functions.php';

const UAMSWP_TEST_TRAINEE_TYPES = ['none', 'resident', 'fellow', 'intern', 'student'];

beforeEach(function (): void {
    $this->post_backup = $_POST;
});

afterEach(function (): void {
    $_POST = $this->post_backup;
});

/**
 * The provider field group, decoded.
 *
 * @return array<string, mixed>
 */
function uamswp_test_trainee_group(): array
{
    return json_decode((string) file_get_contents(UAMS_FAD_PATH.'assets/json/acf-json/group_uamswp_physicians.json'), true);
}

/**
 * Answer get_post_meta() from one stored physician_resident value for post 42, and nothing for any other post.
 */
function uamswp_test_trainee_resident_meta(mixed $stored): void
{
    when('get_post_meta')->alias(static function (mixed $post_id, string $key, bool $single) use ($stored): mixed {
        // A numeric string post ID arrives cast to an integer.
        expect($post_id)->toBeInt()
            ->and($single)->toBeTrue();

        return $post_id === 42 && $key === 'physician_resident' ? $stored : '';
    });
}

test('the provider group has the trainee type radio right after the resident toggle', function (): void {
    $group = uamswp_test_trainee_group();
    $keys = array_column($group['fields'], 'key');
    $index = array_search('field_physician_trainee_type', $keys, true);

    expect($group['location'])->toBe([[['param' => 'post_type', 'operator' => '==', 'value' => 'provider']]])
        ->and($index)->toBeInt()
        ->and($keys[$index - 1])->toBe('field_physician_resident');

    $field = $group['fields'][$index];

    expect($field['name'])->toBe('physician_trainee_type')
        ->and($field['type'])->toBe('radio')
        ->and($field['choices'])->toBe(['none' => 'Not a trainee', 'resident' => 'Resident', 'fellow' => 'Fellow', 'intern' => 'Intern', 'student' => 'Student'])
        ->and($field['default_value'])->toBe('')
        ->and($field['allow_null'])->toBe(1)
        ->and($field['required'])->toBe(1)
        ->and($field['other_choice'])->toBe(0)
        ->and($field['return_format'])->toBe('value')
        ->and($field['conditional_logic'])->toBe([[['field' => 'field_physician_resident', 'operator' => '==', 'value' => '0']]]);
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

test('a resident reads as resident, whatever trainee type is stored', function (mixed $stored): void {
    uamswp_test_acf_functions();
    uamswp_test_trainee_resident_meta('1');

    expect(uamswp_trainee_type_load($stored, 42, []))->toBe('resident')
        ->and(uamswp_trainee_type_load($stored, '42', []))->toBe('resident');
})->with([
    'nothing stored, default supplied' => ['none'],
    'fellow stored' => ['fellow'],
    'null' => [null],
]);

test('a provider who is not a resident reads back the stored trainee type unchanged', function (string $resident, string $stored): void {
    uamswp_test_acf_functions();
    uamswp_test_trainee_resident_meta($resident);

    expect(uamswp_trainee_type_load($stored, 42, []))->toBe($stored);
})->with(['toggle off' => ['0'], 'never saved' => ['']])->with(UAMSWP_TEST_TRAINEE_TYPES);

test('the load filter leaves a value alone for an object that is not a post', function (): void {
    uamswp_test_acf_functions();
    when('get_post_meta')->alias(static function (): never {
        throw new RuntimeException('get_post_meta() must not be called for a non-numeric object.');
    });

    expect(uamswp_trainee_type_load('fellow', 'options', []))->toBe('fellow')
        ->and(uamswp_trainee_type_load('fellow', 'term_7', []))->toBe('fellow');
});

test('validation accepts every one of the five values, resident included, whatever the toggle holds', function (string $value, array $acf): void {
    uamswp_test_acf_functions();
    $_POST = ['acf' => $acf];

    expect(uamswp_trainee_type_validate(true, $value, [], 'acf[field_physician_trainee_type]'))->toBeTrue();
})->with(UAMSWP_TEST_TRAINEE_TYPES)->with([
    'toggle off' => [['field_physician_resident' => '0']],
    'toggle on' => [['field_physician_resident' => '1']],
    'toggle not posted' => [[]],
]);

test('validation rejects a value that is not one of the five', function (mixed $value): void {
    uamswp_test_acf_functions();
    $_POST = ['acf' => ['field_physician_resident' => '0']];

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
    $_POST = ['acf' => ['field_physician_resident' => '0']];

    expect(uamswp_trainee_type_validate('Earlier message', 'chief', [], 'acf[field_physician_trainee_type]'))->toBe('Earlier message')
        ->and(uamswp_trainee_type_validate('The field is required', '', [], 'acf[field_physician_trainee_type]'))->toBe('The field is required')
        ->and(uamswp_trainee_type_validate(false, 'resident', [], 'acf[field_physician_trainee_type]'))->toBeFalse();
});

test('saving a provider with the toggle on stores resident', function (array $acf): void {
    uamswp_test_acf_functions();
    when('get_post_type')->justReturn('provider');
    $_POST = ['acf' => $acf];

    uamswp_trainee_type_save(42);

    expect($_POST['acf']['field_physician_trainee_type'])->toBe('resident')
        ->and($_POST['acf']['field_physician_resident'])->toBe('1');
})->with([
    'select hidden, so not posted' => [['field_physician_resident' => '1']],
    'select posted with another value' => [['field_physician_resident' => '1', 'field_physician_trainee_type' => 'fellow']],
]);

test('saving a provider with the toggle off keeps the chosen trainee type', function (string $value): void {
    uamswp_test_acf_functions();
    when('get_post_type')->justReturn('provider');
    $_POST = ['acf' => ['field_physician_resident' => '0', 'field_physician_trainee_type' => $value]];
    $before = $_POST;

    uamswp_trainee_type_save(42);

    expect($_POST)->toBe($before);
})->with(['none', 'fellow', 'intern', 'student']);

test('the save hook changes nothing for a post that is not a provider, or with nothing posted', function (string|false $type, array $post): void {
    uamswp_test_acf_functions();
    when('get_post_type')->justReturn($type);
    $_POST = $post;

    uamswp_trainee_type_save(42);
    uamswp_trainee_type_save('options');

    expect($_POST)->toBe($post);
})->with([
    'location with the toggle key posted' => ['location', ['acf' => ['field_physician_resident' => '1']]],
    'no post type' => [false, ['acf' => ['field_physician_resident' => '1']]],
    'provider with nothing posted' => ['provider', []],
]);

test('each value chosen in the radio is validated, saved and read back unchanged', function (string $value): void {
    uamswp_test_acf_functions();
    when('get_post_type')->justReturn('provider');
    $_POST = ['acf' => ['field_physician_resident' => '0', 'field_physician_trainee_type' => $value]];

    // Validate, run the save hook, then read what ACF would store back through the load filter.
    expect(uamswp_trainee_type_validate(true, $value, [], 'acf[field_physician_trainee_type]'))->toBeTrue();
    uamswp_trainee_type_save(42);
    $stored = $_POST['acf']['field_physician_trainee_type'];
    uamswp_test_trainee_resident_meta('0');

    expect($stored)->toBe($value)
        ->and(uamswp_trainee_type_load($stored, 42, []))->toBe($value);
})->with(UAMSWP_TEST_TRAINEE_TYPES);

test('a resident saved with the radio hidden is stored as resident and read back as resident', function (): void {
    uamswp_test_acf_functions();
    when('get_post_type')->justReturn('provider');
    // ACF submits no value for a field its conditional logic hides, so only the toggle is posted.
    $_POST = ['acf' => ['field_physician_resident' => '1']];

    uamswp_trainee_type_save(42);
    $stored = $_POST['acf']['field_physician_trainee_type'] ?? null;
    uamswp_test_trainee_resident_meta('1');

    expect($stored)->toBe('resident')
        ->and(uamswp_trainee_type_load($stored, 42, []))->toBe('resident');
});

test('the resident toggle says it is being deprecated and points to the trainee type', function (): void {
    $fields = array_column(uamswp_test_trainee_group()['fields'], null, 'key');

    expect($fields['field_physician_resident']['instructions'])->toContain('being deprecated')
        ->and($fields['field_physician_resident']['instructions'])->toContain('Is the Provider a Trainee?');
});

test('every rule that hides a field while the toggle is on also hides it for a Resident trainee', function (): void {
    $hidden = [];
    $shown = [];
    $walk = static function (mixed $node) use (&$walk, &$hidden, &$shown): void {
        if (! is_array($node)) {
            return;
        }

        foreach (is_array($node['conditional_logic'] ?? null) ? $node['conditional_logic'] : [] as $group) {
            $keys = array_column($group, null, 'field');
            $toggle = $keys['field_physician_resident'] ?? null;

            if ($toggle === null) {
                continue;
            }

            $trainee = $keys['field_physician_trainee_type'] ?? null;
            $name = (string) ($node['key'] ?? '');

            if ($toggle['value'] === '0') {
                $hidden[$name] = $trainee;
            } else {
                $shown[$name][] = $group;
            }
        }

        foreach ($node as $child) {
            $walk($child);
        }
    };
    $walk(uamswp_test_trainee_group()['fields']);

    // The trainee radio is itself hidden while the toggle is on and cannot depend on its own value.
    $own = $hidden['field_physician_trainee_type'];
    unset($hidden['field_physician_trainee_type']);

    expect($own)->toBeNull()
        ->and($hidden)->toHaveCount(14);

    foreach ($hidden as $key => $trainee) {
        expect($trainee)->toBe(['field' => 'field_physician_trainee_type', 'operator' => '!=', 'value' => 'resident'], $key);
    }

    // The Resident Role Details tab shows for the toggle or for a Resident trainee.
    $tab = array_column(uamswp_test_trainee_group()['fields'], null, 'key')['field_physician_resident_profile_tab'];

    expect($tab['conditional_logic'])->toBe([
        [['field' => 'field_physician_resident', 'operator' => '==', 'value' => '1']],
        [['field' => 'field_physician_trainee_type', 'operator' => '==', 'value' => 'resident']],
    ]);
});

test('a provider is a resident when the toggle is on or the trainee type is Resident', function (mixed $toggle, mixed $type, bool $expected): void {
    $ids = [];

    when('get_field')->alias(static function (string $field, mixed $id = null) use ($toggle, $type, &$ids): mixed {
        $ids[] = $id;

        return match ($field) {
            'physician_resident' => $toggle,
            'physician_trainee_type' => $type,
            default => null,
        };
    });

    expect(uamswp_provider_is_resident(42))->toBe($expected)
        ->and(array_unique($ids, SORT_REGULAR))->toBe([42]);

    // With no post ID, every read is for the current post, which get_field() takes as false.
    $ids = [];

    expect(uamswp_provider_is_resident())->toBe($expected)
        ->and(array_unique($ids, SORT_REGULAR))->toBe([false]);
})->with([
    'toggle on, trainee type none' => ['1', 'none', true],
    'toggle on, nothing saved' => [true, null, true],
    'toggle off, Resident trainee' => ['0', 'resident', true],
    'toggle never saved, Resident trainee' => ['', 'resident', true],
    'toggle off, fellow' => ['0', 'fellow', false],
    'toggle off, intern' => [false, 'intern', false],
    'toggle off, student' => [false, 'student', false],
    'toggle off, not a trainee' => ['0', 'none', false],
    'nothing saved' => ['', '', false],
    'nothing saved, null' => [null, null, false],
]);
