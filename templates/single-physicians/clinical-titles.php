<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var WP_Post $post
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Get resident values

$profile->resident = uamswp_provider_is_resident($post->ID);
$resident_title_name = 'Resident Physician';

// Get clinical specialty and occupation title values

// Eliminate PHP errors

$provider_specialty = '';
$provider_specialty_term = '';
$provider_specialty_name = '';
$profile->provider_occupation_title = '';

if ($profile->resident) {

    // Clinical Occupation Title

    $profile->provider_occupation_title = $resident_title_name;

} else {

    // Clinical Specialty

    $provider_specialty = get_field('physician_title', $post->ID);

    // Clinical Occupation Title

    if ($provider_specialty) {

        $provider_specialty_term = get_term(uamswp_fad_int($provider_specialty), 'clinical_title');

        if (is_object($provider_specialty_term) && ! is_wp_error($provider_specialty_term)) {

            // Get term name

            $provider_specialty_name = $provider_specialty_term->name;

            // Get occupational title field from term

            $profile->provider_occupation_title = uamswp_fad_str(get_field('clinical_specialization_title', $provider_specialty_term));

            // Set occupational title from term name as a fallback

            if (! $profile->provider_occupation_title) {

                $profile->provider_occupation_title = $provider_specialty_name;

            }

        }

    }

}

$profile->provider_occupation_title_attr = $profile->provider_occupation_title ? uamswp_attr_conversion($profile->provider_occupation_title) : '';

// Defines the indefinite article to precede the clinical occupation title (a or an, based on whether clinical occupation title starts with vowel)

if (
    $profile->provider_occupation_title !== '' &&
    in_array(
        strtolower($profile->provider_occupation_title)[0],
        ['a', 'e', 'i', 'o', 'u']
    )
) {

    // If the clinical title starts with a vowel, use "an"
    $profile->provider_occupation_title_indef_article = 'an';

} else {

    // If the clinical title does not start with a vowel, use "a"
    $profile->provider_occupation_title_indef_article = 'a';

}

// Define a list of exceptions to the vowel-based determination of which indefinite article to use.

/**
 * - Use "a" before consonant sounds: a historic event, a one-year term.
 * - Use "an" before vowel sounds: an honor, an NBA record.
 * - Write the key as the characters at the beginning of the exception. It can be a complete or incomplete title.
 * - Write the value as the indefinite article to use in that case ('a' or 'an').
 */
$provider_occupation_title_indef_article_exceptions = [
    'SNF' => 'an',
    'Urolog' => 'a',
    'Uveitis' => 'a',
];

foreach ($provider_occupation_title_indef_article_exceptions as $exception => $indef_article) {

    if (
        substr(
            strtolower($profile->provider_occupation_title),
            0,
            strlen($exception)
        ) === strtolower($exception)
    ) {

        // If the clinical title begins with the exception key...

        // Use the key's value as the indefinite article
        $profile->provider_occupation_title_indef_article = $indef_article;

    }

}

$profile->bio = get_field('physician_clinical_bio', $post->ID);
$profile->eligible_appt = $profile->resident ? 0 : get_field('physician_eligible_appointments', $post->ID);
