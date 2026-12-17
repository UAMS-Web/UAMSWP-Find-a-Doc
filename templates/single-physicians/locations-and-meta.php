<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var WP_Post $post
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Check for valid locations
$profile->locations = get_field('physician_locations', $post->ID);
$profile->location_valid = false;
if (! empty($profile->locations)) {
    foreach ($profile->locations as $location) {
        if (get_post_status(uamswp_fad_int($location)) === 'publish') {
            $profile->location_valid = true;
            // The flag is already set, so going on through the loop would set it again.
            // @pest-mutate-ignore: BreakToContinue
            break;
        }
    }
}

// Get number of valid locations
$profile->location_count = 0;
if ($profile->location_valid) {
    foreach ($profile->locations as $location) {
        if (get_post_status(uamswp_fad_int($location)) === 'publish') {
            $profile->location_count++;
        }
    } // endforeach
}

// Get primary appointment location name
$profile->primary_appointment_title = '';
$profile->primary_appointment_title_attr = '';
$primary_appointment_url = '';
$primary_appointment_city = '';
$profile->primary_appointment_city_attr = '';
$profile->location_schema = '';
$l = 1;
if ($profile->location_valid) {
    foreach ($profile->locations as $location) {
        if ($l < 2) {
            if (get_post_status(uamswp_fad_int($location)) === 'publish') {
                $profile->primary_appointment_title = get_the_title(uamswp_fad_int($location));
                $profile->primary_appointment_title_attr = $profile->primary_appointment_title ? uamswp_attr_conversion($profile->primary_appointment_title) : '';
                $primary_appointment_url = get_the_permalink(uamswp_fad_int($location));
                // No city in the title for a mobile unit (#1725)
                $primary_appointment_city = uamswp_fad_location_hides_address(uamswp_fad_int($location)) ? '' : get_field('location_city', $location);
                $profile->primary_appointment_city_attr = $primary_appointment_city ? uamswp_attr_conversion($primary_appointment_city) : '';

                $l++;
            }
        }
    } // endforeach
}

// Set Areas of Expertise Variables
$profile->expertise_primary_name = '';
$profile->expertises = get_field('physician_expertise', $post->ID);
if ($profile->expertises) {
    foreach ($profile->expertises as $expertise) {
        if (get_post_status(uamswp_fad_int($expertise)) === 'publish') {
            $profile->expertise_primary_name = get_the_title(uamswp_fad_int($expertise));
            break;
        }
    }
}

// Query for whether to conditionally suppress ontology sections based on based on region and service line

$profile->hide_medical_ontology = false;
$provider_region = get_field('physician_region', $post->ID);
$provider_service_line = get_field('physician_service_line', $post->ID);
if (have_rows('remove_ontology_criteria', 'option')) {
    while (have_rows('remove_ontology_criteria', 'option')) {
        the_row();
        /** @var array<int, int|string>|false|null $remove_region */
        $remove_region = get_sub_field('remove_regions');
        /** @var array<int, int|string>|false|null $remove_service_line */
        $remove_service_line = get_sub_field('remove_service_lines');
        if ((! empty($remove_region) && uamswp_provider_region_in_rule($provider_region, $remove_region)) && empty($remove_service_line)) {
            $profile->hide_medical_ontology = true;
            // The flag is only ever set, so going on through the rules could not unset it.
            // @pest-mutate-ignore: BreakToContinue
            break;
        } elseif (empty($remove_region) && (! empty($remove_service_line) && in_array($provider_service_line, $remove_service_line))) {
            $profile->hide_medical_ontology = true;
            // The flag is only ever set, so going on through the rules could not unset it.
            // @pest-mutate-ignore: BreakToContinue
            break;
        } elseif ((! empty($remove_region) && uamswp_provider_region_in_rule($provider_region, $remove_region)) && (! empty($remove_service_line) && in_array($provider_service_line, $remove_service_line))) {
            $profile->hide_medical_ontology = true;
            // The flag is only ever set, so going on through the rules could not unset it.
            // @pest-mutate-ignore: BreakToContinue
            break;
        }
    }
}

// Set meta description
if (empty($profile->excerpt)) {
    if ($profile->bio) {
        $profile->excerpt = mb_strimwidth(wp_strip_all_tags($profile->bio), 0, 155, '...');
    } else {
        $fallback_desc = $profile->medium_name_attr.' is '.($profile->provider_occupation_title ? $profile->provider_occupation_title_indef_article.' '.strtolower($profile->provider_occupation_title) : 'a health care provider').($profile->primary_appointment_title_attr ? ' at '.$profile->primary_appointment_title_attr : '').' employed by UAMS Health.';
        $profile->excerpt = mb_strimwidth(wp_strip_all_tags($fallback_desc), 0, 155, '...');
    }
}

$profile->schema_description = $profile->excerpt;  // Used for Schema Data. Should ALWAYS have a value

// Override theme's method of defining the meta description
add_filter('seopress_titles_desc', 'uamswp_fad_description_single_physicians');

// add_filter('seopress_titles_title', 'uamswp_fad_title_single_physicians', 20, 2);
add_filter('seopress_titles_title', 'uamswp_fad_title_single_physicians', 15, 2);

add_filter('genesis_single_crumb', 'be_remove_title_from_single_crumb', 10, 2);

add_filter('seopress_pro_breadcrumbs_crumbs', 'sp_change_title_from_provider_crumb', 20);
