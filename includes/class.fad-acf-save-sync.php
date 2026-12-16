<?php

declare(strict_types=1);

// Clinical Specialization custom taxonomy

// Fire before saving data to post (by using a priority less than 10)

/**
 * Only updates ACF data
 */
add_action('acf/save_post', 'clinical_title_save_post', 5);

/**
 * @param  mixed  $post_id
 */
function clinical_title_save_post($post_id): void
{

    // Taxonomy slug

    $taxonomy = 'clinical_title';

    // Format the $post_id value to get the integer term ID

    /**
     * ACF assigns the $post_id parameter by using term ID prefixed with "term_".
     */
    $term_id = str_replace('term_', '', uamswp_fad_str($post_id));

    // Bail early if no data sent

    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted. They are read as ACF posted them, slashes included, because a value written back through uamswp_fad_post_set() has its slashes removed by ACF's own save.
    if (empty($_POST['acf'])) {
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

        return;

    }

    // Get term from ID

    $term = get_term_by('id', $term_id, $taxonomy);

    // Bail early if the term is not a valid object

    if (! $term) {

        return;

    }

    // Inherit certain field values from the parent term

    // Get the term's parent

    $parent_term_id = ($term->parent ?? 0);
    $parent_term = $parent_term_id ? (get_term_by('id', uamswp_fad_str($parent_term_id), $taxonomy)) : null;
    $parent_term = $parent_term ?: null;

    // If parent term exists, modify term's fields

    if ($parent_term) {

        // CMS Specialty Code

        // Get the inheritance query and the parent's field value

        $cms_code_inherit_query = uamswp_fad_posted('field_clinical_specialization_cms_code_inherit_query');

        // Conditionally set the field value using the parent term's field value

        if ($cms_code_inherit_query) {

            $cms_code_parent = get_field('clinical_specialization_cms_code', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_cms_code', $cms_code_parent);

            $cms_code_parent = get_field('clinical_specialization_cms_code_type', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_cms_code_type', $cms_code_parent);

        }

        // MedicalSpecialty Enumeration Member

        // Get the inheritance query and the parent's field value

        $medicalspecialty_member_inherit_query = uamswp_fad_posted('field_clinical_specialization_medicalspecialty_member_inherit_query');

        // Conditionally set the field value using the parent term's field value

        if ($medicalspecialty_member_inherit_query) {

            $medicalspecialty_member_parent = get_field('clinical_specialization_medicalspecialty_member', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_medicalspecialty_member', $medicalspecialty_member_parent);

        }

        // O*Net-SOC Occupation Code

        // Get the inheritance query and the parent's field value

        $onetsoc_code_inherit_query = uamswp_fad_posted('field_clinical_specialization_onetsoc_code_inherit_query');

        // Conditionally set the field value using the parent term's field value

        if ($onetsoc_code_inherit_query) {

            $onetsoc_code_parent = get_field('clinical_specialization_onetsoc_code', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_onetsoc_code', $onetsoc_code_parent);

            $onetsoc_code_parent = get_field('clinical_specialization_onetsoc_code_name', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_onetsoc_code_name', $onetsoc_code_parent);

        }

        // ISCO-08 Code

        // Get the inheritance query and the parent's field value

        $isco08_code_inherit_query = uamswp_fad_posted('field_clinical_specialization_isco08_code_inherit_query');

        // Conditionally set the field value using the parent term's field value

        if ($isco08_code_inherit_query) {

            $isco08_code_parent = get_field('clinical_specialization_isco08_code', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_isco08_code', $isco08_code_parent);

        }

        // Reference Webpages About the Occupation

        // Get the inheritance query and the parent's field value

        $sameas_occupation_inherit_query = uamswp_fad_posted('field_clinical_specialization_sameas_occupation_inherit_query');

        // Conditionally set the field value using the parent term's field value

        if ($sameas_occupation_inherit_query) {

            $sameas_occupation_parent = get_field('clinical_specialization_sameas_occupation', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_sameas_occupation', $sameas_occupation_parent);

        }

        // Reference Webpages About the Specialty / Field

        // Get the inheritance query and the parent's field value

        $sameas_field_inherit_query = uamswp_fad_posted('field_clinical_specialization_sameas_field_inherit_query');

        // Conditionally set the field value using the parent term's field value

        if ($sameas_field_inherit_query) {

            $sameas_field_parent = get_field('clinical_specialization_sameas_field', $parent_term);
            uamswp_fad_post_set('field_clinical_specialization_sameas_field', $sameas_field_parent);

        }

    }

}

// Bidirectionally update ACF data

// Fire before saving data to post (by using a priority less than 10)

add_action('acf/save_post', 'uamswp_sync_acf_save_post', 5);

/**
 * @param  mixed  $post_id
 */
function uamswp_sync_acf_save_post($post_id): void
{

    // Set up the variables

    $post_type = uamswp_fad_post_type_of($post_id);
    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted. They are read as ACF posted them, slashes included, because a value written back through uamswp_fad_post_set() has its slashes removed by ACF's own save.
    $values = uamswp_fad_arr($_POST['acf'] ?? null);
    // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    if ($post_type === 'location') {

        $field_name = 'physician_locations';
        $field_key = 'field_location_physicians';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

        $field_name = 'location_expertise';
        $field_key = 'field_location_expertise';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

    }

    if ($post_type === 'provider') {

        $field_name = 'physician_locations';
        $field_key = 'field_physician_locations';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

        $field_name = 'physician_expertise';
        $field_key = 'field_physician_expertise';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

    }

    if ($post_type === 'expertise') {

        $field_name = 'location_expertise';
        $field_key = 'field_expertise_locations';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

        $field_name = 'physician_expertise';
        $field_key = 'field_expertise_physicians';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

        $field_name = 'expertise_associated';
        $field_key = 'field_expertise_associated';

        // Get submitted values

        $value = $values[$field_key];
        bidirectional_acf_update($field_name, $field_key, $value, $post_id);

    }

}

// Function for Bidirectional ACF

/**
 * Req:
 * $field_name = ACF field name
 * $field_key = ACF field key of field with new value
 * $value = incoming/new value
 * $post_id = $post_id being updated
 *
 * @param  mixed  $field_name
 * @param  mixed  $field_key
 * @param  mixed  $value
 * @param  mixed  $post_id
 */
function bidirectional_acf_update(
    $field_name, // Required // ACF field name
    $field_key, // Required // ACF field key of field with new value
    $value, // Required // Incoming/new value
    $post_id // Required // ID of post being updated
): void {

    // Get previous values.

    $old_value = get_field($field_name, $post_id, false);

    if (
        isset($value)
        &&
        is_array($value)
    ) {

        foreach ($value as $post_id2new) {

            // load existing related posts

            $value2new = uamswp_fad_arr(get_field($field_name, $post_id2new, false));

            // allow for selected posts to not contain a value

            // write_log('New Values for ' . $post_id2new . ': '. print_r($value2new, true));

            // bail early if the current $post_id is already found in selected post's $value2new

            if (in_array($post_id, uamswp_fad_arr($value2new))) {
                continue;
            }

            // append the current $post_id to the selected post's 'related_posts' value

            $value2new[] = $post_id;

            // update the selected post's value (use field's key for performance)

            update_field($field_key, $value2new, $post_id2new);

        }

    }

    if (
        isset($old_value)
        &&
        is_array($old_value)
    ) {

        foreach ($old_value as $post_id2old) {

            // bail early if this value has not been removed

            if (is_array($value) && in_array($post_id2old, $value)) {
                continue;
            }

            // load existing related posts

            $value2old = uamswp_fad_arr(get_field($field_name, $post_id2old, false));

            // bail early if no value

            if ($value2old === []) {
                continue;
            }

            // find the position of $post_id within $value2old so we can remove it

            $pos = array_search($post_id, uamswp_fad_arr($value2old), true);

            // remove

            unset($value2old[$pos]);

            // update the un-selected post's value (use field's key for performance)

            update_field($field_key, $value2old, $post_id2old);

        }

    }

}

// Set the post excerpt from ACF fields

// Fire after saving data to post

add_action('acf/save_post', 'custom_excerpt_acf', 50);

function custom_excerpt_acf(): void
{

    // Bring in variables from outside of the function

    /** @var WP_Post $post */
    global $post; // WordPress-specific global variable

    // Get the current post ID

    $post_id = ($post->ID);

    // Get the post type of the current page/post

    $post_type = uamswp_fad_post_type_of($post_id);

    // 1. Add post types (key) and corresponding field names (value) to be used to set the excerpt

    $excerpt_field_name = [
        'provider' => 'physician_short_clinical_bio',
        'location' => 'location_short_desc',
        'expertise' => 'post_excerpt',
        'clinical-resource' => 'clinical_resource_excerpt',
    ];

    // 2. Add post types (key) and corresponding field names (value) to be used as a fallback to set the excerpt if the initial fields do not have a value

    $excerpt_fallback_field_name = [
        'provider' => 'physician_clinical_bio',
        'location' => 'location_about',
    ];

    // Set the post excerpt value

    if (
        ! empty($post_id) // If the post ID is not empty ...
        &&
        is_string($post_type)
        &&
        array_key_exists($post_type, $excerpt_field_name)//  and if a key for the current post type exists in the array...
    ) {

        // Get field value relevant to the current post type

        $post_excerpt = get_field($excerpt_field_name[$post_type], $post_id);

        // If excerpt is empty, get fallback field value relevant to the current post type

        if (
            ! $post_excerpt
            &&
            array_key_exists($post_type, $excerpt_fallback_field_name)//  and if a key for the current post type exists in the array...
        ) {

            $post_excerpt = get_field($excerpt_fallback_field_name[$post_type], $post_id);

            if ($post_excerpt) {

                $post_excerpt = wp_strip_all_tags(uamswp_fad_str($post_excerpt));
                $post_excerpt = str_replace("\n", ' ', $post_excerpt); // Strip line breaks
                $post_excerpt = strlen($post_excerpt) > 160 ? mb_strimwidth($post_excerpt, 0, 156, '...') : $post_excerpt; // Limit to 160 characters

            }

        }

    } else {

        $post_excerpt = '';

    }

    // Update the post with the new excerpt value

    /**
     * Source: https://support.advancedcustomfields.com/forums/topic/set-wordpress-excerpt-and-post-thumbnail-based-on-custom-field/#post-49965
     */
    if (
        ! empty($post_id) // If the post ID is not empty ...
        &&
        $post_excerpt // and if the post excerpt value exists ...
    ) {

        // Define an array of elements that make up a post to update or insert.

        $post_array = [
            'ID' => uamswp_fad_int($post_id),
            'post_excerpt' => uamswp_fad_str($post_excerpt),
        ];

        // Unhook this function so it doesn't loop infinitely

        remove_action('save_post', 'custom_excerpt_acf', 50);

        // Update the post with new post data

        wp_update_post(
            $post_array // array|object // Optional // Post data. Arrays are expected to be escaped, objects are not. See wp_insert_post() for accepted arguments. // Default array()
        );

        // Re-hook this function

        add_action('save_post', 'custom_excerpt_acf', 50);

    }

}
