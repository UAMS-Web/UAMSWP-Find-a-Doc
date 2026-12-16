<?php

declare(strict_types=1);

// Trainee type on the provider profile
//
// physician_trainee_type records what kind of trainee a provider is, with the
// same stored values as trainee_type on the Statamic person blueprint: none,
// resident, fellow, intern or student. It is a required radio with no default,
// so an editor must choose. physician_resident predates it and is being
// deprecated: a provider counts as a resident when either field says so
// (uamswp_provider_is_resident()), the resident profile and the hide rules in
// the provider field group follow either field, and the hooks below keep the
// two in agreement:
//
// - A provider with physician_resident on reads as resident through ACF
//   (get_field() and the migration API's ACF view), whether or not a trainee
//   type was ever saved, so no existing resident loses the designation. Raw
//   post meta holds no trainee type row until the provider is saved again.
// - Saving a provider with physician_resident on stores resident.
// - Resident with the toggle off is valid: the trainee type alone makes a
//   provider a resident.

/**
 * The trainee types a provider can hold, stored value to label.
 *
 * @return array<string, string>
 */
function uamswp_trainee_type_choices(): array
{

    return [
        'none' => 'Not a trainee',
        'resident' => 'Resident',
        'fellow' => 'Fellow',
        'intern' => 'Intern',
        'student' => 'Student',
    ];

}

/**
 * Whether a provider has physician_resident turned on.
 */
function uamswp_provider_resident_toggle_is_on(mixed $post_id): bool
{

    if (! is_numeric($post_id)) {

        return false;

    }

    // ACF stores a true_false field as the string "1" or "0".
    return uamswp_fad_str(get_post_meta((int) $post_id, 'physician_resident', true)) === '1';

}

add_filter('acf/load_value/key=field_physician_trainee_type', 'uamswp_trainee_type_load', 10, 3);

/**
 * @param  mixed  $value
 * @param  mixed  $post_id
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function uamswp_trainee_type_load($value, $post_id, $field)
{

    return uamswp_provider_resident_toggle_is_on($post_id) ? 'resident' : $value;

}

add_filter('acf/validate_value/key=field_physician_trainee_type', 'uamswp_trainee_type_validate', 10, 4);

/**
 * @param  mixed  $valid
 * @param  mixed  $value
 * @param  array<string, mixed>  $field
 * @param  string  $input_name
 * @return mixed
 */
function uamswp_trainee_type_validate($valid, $value, $field, $input_name)
{

    if ($valid !== true) {

        return $valid;

    }

    // ACF's radio does not check a submitted value against its choices.
    if (! is_string($value) || ! array_key_exists($value, uamswp_trainee_type_choices())) {

        return 'Choose a trainee type from the list.';

    }

    return $valid;

}

// Before ACF saves (priority 10), so the value is stored with the rest of the
// submission. The select is hidden while the toggle is on, so ACF submits no
// value for it then; this supplies one.
add_action('acf/save_post', 'uamswp_trainee_type_save', 5);

/**
 * @param  mixed  $post_id
 */
function uamswp_trainee_type_save($post_id): void
{

    if (uamswp_fad_post_type_of($post_id) !== 'provider') {

        return;

    }

    if (uamswp_fad_str(uamswp_fad_posted('field_physician_resident')) !== '1') {

        return;

    }

    uamswp_fad_post_set('field_physician_trainee_type', 'resident');

}
