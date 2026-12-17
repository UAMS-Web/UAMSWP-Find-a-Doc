<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var WP_Post $post
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Get the page title and other name values

// Get the elements of the provider's name

// First name

$first_name = get_field('physician_first_name', $post->ID);

// Middle name

$middle_name = get_field('physician_middle_name', $post->ID);

// Last name

$last_name = get_field('physician_last_name', $post->ID);

// Generational suffix (e.g., Jr.)

$pedigree = get_field('physician_pedigree', $post->ID);

// Degrees and credentials (e.g., M.D., Ph.D.)

$degrees = get_field('physician_degree', $post->ID);

// Clean up degrees value

if (
    $degrees
) {

    $degrees = array_filter($degrees);
    $degrees = array_unique($degrees);
    $degrees = array_values($degrees);

}

$profile->degrees = $degrees;

$degree_count = $profile->degrees ? count($profile->degrees) : 0;
$degree_list = '';
$degree_list_attr = '';
$degree_attr_array = [];
$i = 1;

if ($profile->degrees) {

    foreach ($profile->degrees as $degree) {

        $degree_term = get_term(uamswp_fad_int($degree), 'degree');

        if (is_object($degree_term) && ! is_wp_error($degree_term)) {

            $degree_name = $degree_term->name;
            $degree_list .= $degree_name;
            $degree_attr_array[] = uamswp_attr_conversion($degree_name);

            if ($degree_count > $i) {

                $degree_list .= ', ';

            } // endif ( count($profile->degrees) > $i )

            $i++;

        }

    } // endforeach

} // endif ( $profile->degrees )

if ($degree_list) {

    $degree_list_attr = uamswp_attr_conversion($degree_list);

}

// The degree list is only tested for an M.D. or D.O. with array_intersect(), which empty, repeated or renumbered
// entries do not change, so it is used as it was built.

// Dr. Prefix

// Define list of degrees or credentials need for "Dr." prefix (per UAMS Health clinical administration)

$prefix_degrees = [
    'M.D.',
    'D.O.',
];

// Set the "Dr." prefix

// Eliminate PHP errors

$profile->prefix = '';
$prefix_attr = '';

if (
    array_intersect(
        $prefix_degrees, // The array with master values to check.
        $degree_attr_array // Arrays to compare values against.
    )
) {

    $profile->prefix = 'Dr.';
    $prefix_attr = uamswp_attr_conversion($profile->prefix);

}

// Construct the variants of the provider's name

// Full name (e.g., "Leonard H. McCoy, M.D.")

$profile->full_name = $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '').($degree_list ? ', '.$degree_list : '');
$profile->full_name_attr = uamswp_attr_conversion($profile->full_name);

// Medium name (e.g., "Dr. Leonard H. McCoy")

$medium_name = ($profile->prefix ? $profile->prefix.' ' : '').$first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name;
$profile->medium_name_attr = uamswp_attr_conversion($medium_name);

// Short name (e.g., "Dr. McCoy")

$profile->short_name = $profile->prefix ? $profile->prefix.'&nbsp;'.$last_name : $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '');
$short_name_attr = uamswp_attr_conversion($profile->short_name);

// Short name possessive (e.g., "Dr. McCoy's")

if (str_ends_with($profile->short_name, 's')) {

    // If the provider's name ends in "s"...

    // Use an apostrophe with no "s" when indicating the possessive form
    $profile->short_name_possessive = $profile->short_name."'";

} else {

    // Use an apostrophe with an "s" when indicating the possessive form
    $profile->short_name_possessive = $profile->short_name."'s";

}

// Sort name (e.g., "McCoy, Leonard H.")

$sort_name = $last_name.', '.$first_name.' '.$middle_name;

// Sort name parameter (e.g., "mccoy-leonard-h")

$profile->sort_name_param_value = sanitize_title_with_dashes($sort_name);

// Languages

$profile->languages = get_field('physician_languages', $post->ID);
$profile->language_count = 0;

if ($profile->languages) {

    $profile->language_count = count($profile->languages);

}

$profile->language_list = '';
$i = 1;

if ($profile->languages) {

    foreach ($profile->languages as $language) {

        $language_name = get_term_by('id', $language, 'language');

        if (is_object($language_name) && ! is_wp_error($language_name)) {

            $profile->language_list .= $language_name->name;

            if ($profile->language_count > $i) {

                $profile->language_list .= ', ';

            }

        }

        $i++;

    } // endforeach

}

$profile->excerpt = get_field('physician_short_clinical_bio', $post->ID);
