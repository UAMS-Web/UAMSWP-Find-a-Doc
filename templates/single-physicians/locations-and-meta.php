<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var string|false|null $bio
 * @var string|false|null $excerpt
 * @var string $medium_name_attr
 * @var WP_Post $post
 * @var string $provider_occupation_title
 * @var 'a'|'an' $provider_occupation_title_indef_article
 */

// Check for valid locations
$locations = get_field('physician_locations', $post->ID);
$location_valid = false;
if (! empty($locations)) {
    foreach ($locations as $location) {
        if (get_post_status(uamswp_fad_int($location)) === 'publish') {
            $location_valid = true;
            // The flag is already set, so going on through the loop would set it again.
            // @pest-mutate-ignore: BreakToContinue
            break;
        }
    }
}

// Get number of valid locations
$location_count = 0;
if ($location_valid) {
    foreach ($locations as $location) {
        if (get_post_status(uamswp_fad_int($location)) === 'publish') {
            $location_count++;
        }
    } // endforeach
}

// Get primary appointment location name
$primary_appointment_title = '';
$primary_appointment_title_attr = '';
$primary_appointment_url = '';
$primary_appointment_city = '';
$primary_appointment_city_attr = '';
$location_schema = '';
$l = 1;
if ($location_valid) {
    foreach ($locations as $location) {
        if ($l < 2) {
            if (get_post_status(uamswp_fad_int($location)) === 'publish') {
                $primary_appointment_title = get_the_title(uamswp_fad_int($location));
                $primary_appointment_title_attr = $primary_appointment_title ? uamswp_attr_conversion($primary_appointment_title) : '';
                $primary_appointment_url = get_the_permalink(uamswp_fad_int($location));
                $primary_appointment_city = get_field('location_city', $location);
                $primary_appointment_city_attr = $primary_appointment_city ? uamswp_attr_conversion($primary_appointment_city) : '';

                $l++;
            }
        }
    } // endforeach
}

// Set Areas of Expertise Variables
$expertises = get_field('physician_expertise', $post->ID);
if ($expertises) {
    foreach ($expertises as $expertise) {
        if (get_post_status(uamswp_fad_int($expertise)) === 'publish') {
            $expertise_primary_name = get_the_title(uamswp_fad_int($expertise));
            break;
        }
    }
}

// Query for whether to conditionally suppress ontology sections based on based on region and service line

$hide_medical_ontology = false;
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
            $hide_medical_ontology = true;
            // The flag is only ever set, so going on through the rules could not unset it.
            // @pest-mutate-ignore: BreakToContinue
            break;
        } elseif (empty($remove_region) && (! empty($remove_service_line) && in_array($provider_service_line, $remove_service_line))) {
            $hide_medical_ontology = true;
            // The flag is only ever set, so going on through the rules could not unset it.
            // @pest-mutate-ignore: BreakToContinue
            break;
        } elseif ((! empty($remove_region) && uamswp_provider_region_in_rule($provider_region, $remove_region)) && (! empty($remove_service_line) && in_array($provider_service_line, $remove_service_line))) {
            $hide_medical_ontology = true;
            // The flag is only ever set, so going on through the rules could not unset it.
            // @pest-mutate-ignore: BreakToContinue
            break;
        }
    }
}

// Set meta description
if (empty($excerpt)) {
    if ($bio) {
        $excerpt = mb_strimwidth(wp_strip_all_tags($bio), 0, 155, '...');
    } else {
        $fallback_desc = $medium_name_attr.' is '.($provider_occupation_title ? $provider_occupation_title_indef_article.' '.strtolower($provider_occupation_title) : 'a health care provider').($primary_appointment_title_attr ? ' at '.$primary_appointment_title_attr : '').' employed by UAMS Health.';
        $excerpt = mb_strimwidth(wp_strip_all_tags($fallback_desc), 0, 155, '...');
    }
}

$schema_description = $excerpt;  // Used for Schema Data. Should ALWAYS have a value

// Override theme's method of defining the meta description
add_filter('seopress_titles_desc', 'sp_titles_desc');

// add_filter('seopress_titles_title', 'uamswp_fad_title_single_physicians', 20, 2);
add_filter('seopress_titles_title', 'uamswp_fad_title_single_physicians', 15, 2);

add_filter('genesis_single_crumb', 'be_remove_title_from_single_crumb', 10, 2);

add_filter('seopress_pro_breadcrumbs_crumbs', 'sp_change_title_from_provider_crumb', 20);
