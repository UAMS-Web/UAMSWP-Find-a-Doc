<?php

declare(strict_types=1);

// Trainee type on the provider profile
//
// physician_trainee_type records what kind of trainee a provider is, with the
// same stored values as trainee_type on the Statamic person blueprint: none,
// resident, fellow, intern or student. It is a required radio with no default,
// so an editor must choose. It alone decides whether a provider is a resident
// (uamswp_provider_is_resident()), and the resident profile and the hide rules in
// the provider field group follow it. physician_resident, the earlier toggle,
// sits in the Deprecated Fields tab and nothing reads or writes it.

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
