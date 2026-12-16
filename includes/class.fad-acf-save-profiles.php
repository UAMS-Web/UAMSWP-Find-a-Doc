<?php

declare(strict_types=1);

// Update post data / ACF data for profiles

// Provider profile

// Fire before saving data to post (by using a priority less than 10)

/**
 * Only updates ACF data
 */
add_action('acf/save_post', 'physician_save_post', 5);

/**
 * Whether a provider's regions match a region in a remove-ontology rule.
 *
 * A provider matches when at least one of their regions is listed, even if they also have
 * a region that is not listed (decided in UAMS-Web/UAMSWP-Find-a-Doc#1132).
 *
 * @param  mixed  $provider_region  The provider's `physician_region` value.
 * @param  mixed  $remove_regions  The rule's `remove_regions` value.
 */
function uamswp_provider_region_in_rule($provider_region, $remove_regions): bool
{
    if (! is_array($provider_region) || ! is_array($remove_regions)) {

        return false;

    }

    foreach ($provider_region as $region) {

        if (in_array($region, $remove_regions)) {

            return true;

        }

    }

    return false;
}

/**
 * @param  mixed  $post_id
 */
function physician_save_post($post_id): void
{

    $post_type = uamswp_fad_post_type_of($post_id);

    // Bail early if no data sent or not provider post type

    if (
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted.
        empty($_POST['acf'])
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        ||
        ($post_type !== 'provider')
    ) {

        return;

    }

    // Create provider name combinations to store in fields

    $first_name = uamswp_fad_str(uamswp_fad_posted('field_physician_first_name'));
    $middle_name = uamswp_fad_str(uamswp_fad_posted('field_physician_middle_name'));
    $last_name = uamswp_fad_str(uamswp_fad_posted('field_physician_last_name'));
    $pedigree = uamswp_fad_str(uamswp_fad_posted('field_physician_pedigree'));

    // Create full name to store in 'physician_full_name' field (e.g., "Leonard H. McCoy, M.D.")

    $degrees = uamswp_fad_arr(uamswp_fad_posted('field_physician_degree'));

    $i = 1;

    // Initialize variable to prevent php error

    $degree_list = '';

    if ($degrees !== []) {

        foreach ($degrees as $degree) {

            $degree_name = get_term(uamswp_fad_int($degree), 'degree');
            $degree_list .= ($degree_name && ! is_wp_error($degree_name)) ? $degree_name->name : '';

            if (count($degrees) > $i) {

                $degree_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    $full_name = $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '').($degree_list ? ', '.$degree_list : '');

    uamswp_fad_post_set('field_physician_full_name', $full_name);

    // Create list of related ontology items to store in fields

    /**
     * The purpose is to have a hidden field populated by a string of titles of the
     * related ontology items that can then be searched by Ajax Search Pro.
     */

    // Create list of related areas of expertise

    // Get related areas of expertise

    $expertises = uamswp_fad_arr(uamswp_fad_posted('field_physician_expertise'));

    // Initialize variable to prevent php error

    $expertise_list = '';

    // Loop through the areas of expertise and add each item's title to a list

    if ($expertises !== []) {

        $i = 1;

        foreach ($expertises as $expertise) {

            $expertise_name = get_the_title(uamswp_fad_int($expertise));
            $expertise_list .= $expertise_name;

            if (count($expertises) > $i) {

                $expertise_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Create list of related conditions

    // Get related conditions

    $conditions = uamswp_fad_arr(uamswp_fad_posted('field_physician_conditions_cpt'));

    // Initialize variable to prevent php error

    $condition_list = '';

    // Loop through the conditions and add each item's title to a list

    if ($conditions !== []) {

        $i = 1;

        foreach ($conditions as $condition) {

            $condition_name = get_the_title(uamswp_fad_int($condition));
            $condition_list .= $condition_name;

            if (count($conditions) > $i) {

                $condition_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Create list of related treatments

    // Get related treatments

    $treatments = uamswp_fad_arr(uamswp_fad_posted('field_physician_treatments_cpt'));

    // Initialize variable to prevent php error

    $treatment_list = '';

    // Loop through the treatments and add each item's title to a list

    if ($treatments !== []) {

        $i = 1;

        foreach ($treatments as $treatment) {

            $treatment_name = get_the_title(uamswp_fad_int($treatment));
            $treatment_list .= $treatment_name;

            if (count($treatments) > $i) {

                $treatment_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Combine the lists

    $filter_list = $expertise_list.', '.$condition_list.', '.$treatment_list;

    // Store the value of the combined list in a field

    uamswp_fad_post_set('field_physician_asp_filter', $filter_list);

    // Add values from the associated locations

    // Get the list of locations associated with the provider

    $locations = uamswp_fad_arr(uamswp_fad_posted('field_physician_locations'));

    // Stored as they are when the provider has no locations: no region, and no first portal

    $region = null;
    $portal = [];

    // Get the desired values from each associated location

    if ($locations !== []) {

        // Base arrays

        $region = [];

        foreach ($locations as $location) {

            // Get the values

            // Region

            $location_region = get_field('location_region', $location);

            if ($location_region) {

                $region[] = $location_region;

            }

            // Portal

            $location_portal = get_field('location_portal', $location);

            if ($location_portal) {

                $portal[] = $location_portal;

            }

            // Break the loop after first iteration (optional)

            /**
             * The first location in the list of the provider's associated locations should be
             * the provider's primary location.
             *
             * If the relevant values of the provider's primary location are all that
             * matter, break the loop here.
             */

            // break;

        } // endforeach

        // Store each region once, however many locations share it

        /** @var list<int|string> $regions */
        $regions = $region;
        $region = [...array_unique($regions)];

    }

    // Set the desired values from each associated location

    // Region

    uamswp_fad_post_set('field_physician_region', $region);

    // Portal

    /**
     * Use the first portal only.
     *
     * The first portal value should be the portal value of the provider's primary
     * location.
     */
    uamswp_fad_post_set('field_physician_portal', $portal[0] ?? null);

}

// Clinical resource profile

// Fire before saving data to post (by using a priority less than 10)

add_action('acf/save_post', 'resources_save_post', 6);

/**
 * @param  mixed  $post_id
 */
function resources_save_post($post_id): void
{

    $post_type = uamswp_fad_post_type_of($post_id);

    // Bail early if no data sent or not clinical resource post type

    if (
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted.
        empty($_POST['acf'])
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        ||
        ($post_type !== 'clinical-resource')
    ) {

        return;

    }

    // Create list of related ontology items to store in fields

    /**
     * The purpose is to have a hidden field populated by a string of titles of the
     * related ontology items that can then be searched by Ajax Search Pro.
     */

    // Create list of related providers

    // Get related providers

    $providers = uamswp_fad_arr(uamswp_fad_posted('field_clinical_resource_providers'));

    // Loop through the providers and add each item's title to a list
    $provider_list = '';
    if ($providers !== []) {

        $i = 1;

        foreach ($providers as $provider) {

            $provider_name = get_the_title(uamswp_fad_int($provider));
            $provider_list .= $provider_name;

            if (count($providers) > $i) {

                $provider_list .= ', ';

            }

            $i++;

        } // endforeach
    }

    // Create list of related locations

    // Get related locations

    $locations = uamswp_fad_arr(uamswp_fad_posted('field_clinical_resource_locations'));

    // Loop through the locations and add each item's title to a list
    $location_list = '';
    if ($locations !== []) {

        $i = 1;

        foreach ($locations as $location) {

            $location_name = get_the_title(uamswp_fad_int($location));
            $location_list .= $location_name;

            if (count($locations) > $i) {

                $location_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Create list of related areas of expertise

    // Get related areas of expertise

    $expertises = uamswp_fad_arr(uamswp_fad_posted('field_clinical_resource_aoe'));

    // Loop through the areas of expertise and add each item's title to a list
    $expertise_list = '';
    if ($expertises !== []) {

        $i = 1;

        foreach ($expertises as $expertise) {

            $expertise_name = get_the_title(uamswp_fad_int($expertise));
            $expertise_list .= $expertise_name;

            if (count($expertises) > $i) {

                $expertise_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Create list of related conditions

    // Get related conditions

    $conditions = uamswp_fad_arr(uamswp_fad_posted('field_clinical_resource_conditions'));

    // Loop through the conditions and add each item's title to a list
    $condition_list = '';
    if ($conditions !== []) {

        $i = 1;

        foreach ($conditions as $condition) {

            $condition_name = get_the_title(uamswp_fad_int($condition));
            $condition_list .= $condition_name;

            if (count($conditions) > $i) {

                $condition_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Create list of related treatments

    // Get related treatments

    $treatments = uamswp_fad_arr(uamswp_fad_posted('field_clinical_resource_treatments'));

    // Loop through the treatments and add each item's title to a list
    $treatment_list = '';
    if ($treatments !== []) {

        $i = 1;

        foreach ($treatments as $treatment) {

            $treatment_name = get_the_title(uamswp_fad_int($treatment));
            $treatment_list .= $treatment_name;

            if (count($treatments) > $i) {

                $treatment_list .= ', ';

            }

            $i++;

        }

    }

    // Create list of related clinical resources

    // Get related clinical resources

    $clinical_resources = uamswp_fad_arr(uamswp_fad_posted('field_clinical_resource_related'));

    // Loop through the clinical resources and add each item's title to a list
    $resource_list = '';
    if ($clinical_resources !== []) {

        $i = 1;

        foreach ($clinical_resources as $resource) {

            $resource_name = get_the_title(uamswp_fad_int($resource));
            $resource_list .= $resource_name;

            if (count($clinical_resources) > $i) {

                $resource_list .= ', ';

            }

            $i++;

        } // endforeach

    }

    // Combine the lists

    $filter_list = $provider_list.', '.$location_list.', '.$expertise_list.', '.$condition_list.', '.$treatment_list.', '.$resource_list;

    // Store the value of the combined list in a field

    uamswp_fad_post_set('field_clinical_resource_asp_filter', $filter_list);

}

// Location profile

// Fire before saving data to post (by using a priority less than 10)

/**
 * Only updates ACF data
 */
add_action('acf/save_post', 'location_save_post', 7);

/**
 * @param  mixed  $post_id
 */
function location_save_post($post_id): void
{

    $post_type = uamswp_fad_post_type_of($post_id);

    // Bail early if no data sent or not location post type

    if (
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted.
        empty($_POST['acf'])
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        ||
        ($post_type !== 'location')
    ) {

        return;

    }

    // Create full name to store in 'physician_full_name' field

    $featured_image = uamswp_fad_posted('field_location_featured_image');
    $wayfinding_image = uamswp_fad_posted('field_location_wayfinding_photo');

    // If featured image is set & wayfinding is empty, set wayfinding image to featured image

    if (
        $featured_image
        &&
        empty($wayfinding_image)
    ) {

        uamswp_fad_post_set('field_location_wayfinding_photo', $featured_image);

    }

    // If wayfinding image is set & featured image is empty, set featured image to wayfinding image

    if (
        empty($featured_image)
        &&
        $wayfinding_image
    ) {

        uamswp_fad_post_set('field_location_featured_image', $wayfinding_image);

    }

    $has_parent = uamswp_fad_posted('field_location_parent');
    $location_parent = uamswp_fad_posted('field_location_parent_id');

    // Does this child supply its own street address, and so its own region?

    /**
     * Read from the submitted values rather than through
     * get_field(), because this fires before the save and
     * get_field() would still return the previous answer.
     *
     * location_region sits behind the street override, so a
     * child that supplies its own street address supplies its
     * own region with it. Copying the parent's over the top
     * would silently discard the editor's choice.
     */
    $street_override = (
        ! empty(uamswp_fad_posted('field_location_address_override_parent'))
        &&
        ! empty(uamswp_fad_posted('field_location_address_override_parent_street'))
    );

    if (
        $has_parent
        &&
        ! empty($location_parent)
        &&
        ! $street_override
    ) {

        $region = [];
        $region[] = get_field('location_region', $location_parent);

        uamswp_fad_post_set('field_location_region', $region);

    }

}

// Fire after saving data to post

/**
 * Change post data
 */
add_action('acf/save_post', 'location_save_post_after', 20);

/**
 * @param  mixed  $post_id
 */
function location_save_post_after($post_id): void
{

    $post_type = uamswp_fad_post_type_of($post_id);

    // Bail early if not location post type

    if ($post_type !== 'location') {

        return;

    }

    $post = is_numeric($post_id) ? get_post((int) $post_id) : null;

    if (! $post instanceof WP_Post) {
        return;
    }

    $location_has_parent = get_field('location_parent');
    $location_parent_id = get_field('location_parent_id');

    // If the location has a parent and parent ID is set, set the parent D

    if (
        $location_has_parent
        &&
        $location_parent_id
    ) {

        $post_parent = uamswp_fad_int($location_parent_id);

    } else { // clear the parent data

        $post_parent = 0;

    }

    // Remove this filter to prevent an infinite loop

    remove_filter('acf/save_post', 'save_location_parent');
    wp_update_post(['ID' => $post->ID, 'post_parent' => $post_parent]);

}
