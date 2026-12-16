<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var WP_Post $post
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

$degree_count = $degrees ? count($degrees) : 0;
$degree_list = '';
$degree_list_attr = '';
$degree_attr_array = [];
$i = 1;

if ($degrees) {

    foreach ($degrees as $degree) {

        $degree_term = get_term(uamswp_fad_int($degree), 'degree');

        if (is_object($degree_term) && ! is_wp_error($degree_term)) {

            $degree_name = $degree_term->name;
            $degree_list .= $degree_name;
            $degree_attr_array[] = uamswp_attr_conversion($degree_name);

            if ($degree_count > $i) {

                $degree_list .= ', ';

            } // endif ( count($degrees) > $i )

            $i++;

        }

    } // endforeach

} // endif ( $degrees )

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

$prefix = '';
$prefix_attr = '';

if (
    array_intersect(
        $prefix_degrees, // The array with master values to check.
        $degree_attr_array // Arrays to compare values against.
    )
) {

    $prefix = 'Dr.';
    $prefix_attr = uamswp_attr_conversion($prefix);

}

// Construct the variants of the provider's name

// Full name (e.g., "Leonard H. McCoy, M.D.")

$full_name = $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '').($degree_list ? ', '.$degree_list : '');
$full_name_attr = uamswp_attr_conversion($full_name);

// Medium name (e.g., "Dr. Leonard H. McCoy")

$medium_name = ($prefix ? $prefix.' ' : '').$first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name;
$medium_name_attr = uamswp_attr_conversion($medium_name);

// Short name (e.g., "Dr. McCoy")

$short_name = $prefix ? $prefix.'&nbsp;'.$last_name : $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '');
$short_name_attr = uamswp_attr_conversion($short_name);

// Short name possessive (e.g., "Dr. McCoy's")

if (str_ends_with($short_name, 's')) {

    // If the provider's name ends in "s"...

    // Use an apostrophe with no "s" when indicating the possessive form
    $short_name_possessive = $short_name."'";

} else {

    // Use an apostrophe with an "s" when indicating the possessive form
    $short_name_possessive = $short_name."'s";

}

// Sort name (e.g., "McCoy, Leonard H.")

$sort_name = $last_name.', '.$first_name.' '.$middle_name;

// Sort name parameter (e.g., "mccoy-leonard-h")

$sort_name_param_value = sanitize_title_with_dashes($sort_name);

// Languages

$languages = get_field('physician_languages', $post->ID);
$language_count = 0;

if ($languages) {

    $language_count = count($languages);

}

$language_list = '';
$i = 1;

if ($languages) {

    foreach ($languages as $language) {

        $language_name = get_term_by('id', $language, 'language');

        if (is_object($language_name) && ! is_wp_error($language_name)) {

            $language_list .= $language_name->name;

            if ($language_count > $i) {

                $language_list .= ', ';

            }

        }

        $i++;

    } // endforeach

}

$excerpt = get_field('physician_short_clinical_bio', $post->ID);
