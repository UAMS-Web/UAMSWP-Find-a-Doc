<?php

declare(strict_types=1);
/**
 * Advanced Custom Fields Functions
 */

// Add a new load point for ACF to look in for local JSON

/**
 * Advanced Custom Fields documentation: https://www.advancedcustomfields.com/resources/local-json/#loading-explained
 */
add_filter('acf/settings/load_json', 'uamswp_fad_json_load_point');

/**
 * @param  array<int, string>  $paths
 * @return array<int, string>
 */
function uamswp_fad_json_load_point($paths)
{

    // Remove the original path (optional)

    // unset($paths[0]);

    // Append the new path

    // A third level names the same folder on the CI runner, whose checkout path repeats the repository name (work/<repo>/<repo>).
    // @pest-mutate-ignore: IncrementInteger
    $paths[] = WP_PLUGIN_DIR.'/'.basename(dirname(__FILE__, 2)).'/assets/json/acf-json';

    // Return

    return $paths;

}

// Set default values for taxonomy fields used in profiles

// Patient portal

/**
 * Set 'UAMS Health MyChart' as the default patient portal for provider profiles
 * and location profiles.
 *
 * The slug for 'UAMS Health MyChart' must be set as 'uams-mychart'.
 */
add_filter('acf/prepare_field/key=field_physician_portal', 'set_default_portal', 20);
add_filter('acf/prepare_field/key=field_location_portal', 'set_default_portal', 20);

/**
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function set_default_portal($field)
{

    /**
     * Only add default content if no value has been set
     */
    if (empty($field['value'])) {

        $term = get_term_by('slug', 'uams-mychart', 'portal');
        $term_id = ($term->term_id ?? 0);
        $default = [$term_id];

        // Set field to default value

        $field['value'] = $default;

    }

    return $field;

}

// Appointments

/**
 * Pre-select Yes for "Can a patient schedule an appointment for services rendered at this location?" on a new
 * location only.
 *
 * The field's `default_value` stays empty: ACF applies a default on the edit screen of every location with no
 * stored value, so a default would change what an editor saves unchosen (#1383).
 * `acf/prepare_field` runs only when the field renders, and a new location is the one with the `auto-draft`
 * status, so nothing a visitor sees and no existing location is affected.
 */
add_filter('acf/prepare_field/key=field_location_appointments_query', 'uamswp_fad_preselect_appointments_for_new_location', 20);

/**
 * @param  array<string, mixed>|false  $field
 * @return array<string, mixed>|false
 */
function uamswp_fad_preselect_appointments_for_new_location($field)
{

    if (! is_array($field)) {
        return $field;
    }

    $post = get_post();

    if ($post === null || $post->post_type !== 'location' || $post->post_status !== 'auto-draft') {
        return $field;
    }

    // A stored No is the string "0", which empty() reads as no value, so compare the value strictly.
    $value = $field['value'] ?? null;

    if (! in_array($value, [null, '', false], true)) {
        return $field;
    }

    $field['value'] = '1';

    return $field;

}

// Language

/**
 * Set 'English' as the default language for provider profiles.
 *
 * The slug for 'English' must be set as 'english'.
 */
add_filter('acf/load_value/key=field_physician_languages', 'set_default_language', 20, 3);

/**
 * @param  mixed  $value
 * @param  mixed  $post_id
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function set_default_language($value, $post_id, $field)
{

    // Only seed a brand-new post. ACF substitutes the field's default_value
    // before this filter runs, so $value is never null here; gate on the
    // auto-draft status instead, so an editor who removes every language
    // from a saved provider does not get English back on the next load.

    if (! is_numeric($post_id) || get_post_status((int) $post_id) !== 'auto-draft' || ! empty($value)) {

        return $value;

    }

    $term = get_term_by('slug', 'english', 'language');

    // No 'english' term in this environment: leave the field empty.

    if (! $term || is_wp_error($term)) {

        return $value;

    }

    return [(int) $term->term_id];

}

// Region

/**
 * Set 'Central Arkansas' as the default region for location profiles.
 *
 * The slug for 'Central Arkansas' must be set as 'central'.
 */
add_filter('acf/load_value/key=field_location_region', 'set_default_region', 20, 3);

/**
 * @param  mixed  $value
 * @param  mixed  $post_id
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function set_default_region($value, $post_id, $field)
{

    // Only add default content for empty fields

    if ($value !== null) {

        return $value;

    }

    $term = get_term_by('slug', 'central', 'region');
    $term_id = ($term->term_id ?? 0);

    return [$term_id];

}

// Order for Portal

/**
 * 'None' slug set to '_none'
 */
add_filter('acf/fields/taxonomy/wp_list_categories/key=field_location_portal', 'my_taxonomy_query', 10, 2);
add_filter('acf/fields/taxonomy/wp_list_categories/key=field_physician_portal', 'my_taxonomy_query', 10, 2);

/**
 * @param  array<string, mixed>  $args
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function my_taxonomy_query($args, $field)
{

    // modify args

    $args['orderby'] = 'slug';
    $args['order'] = 'ASC';

    // return

    return $args;

}

// Trigger FacetWP to re-index a single post when saving the submitted $_POST data

/**
 * FacetWP documentation: https://facetwp.com/help-center/indexing/#how-to-trigger-the-indexer-programmatically
 *
 * Advanced Custom Fields documentation: https://www.advancedcustomfields.com/resources/acf-save_post/
 */
add_action('acf/save_post', 'update_facetwp_index');

/**
 * @param  mixed  $post_id
 */
function update_facetwp_index($post_id): void
{

    if (function_exists('FWP')) {

        FWP()->indexer->index($post_id);

    }

}

require_once __DIR__.'/class.fad-acf-save-profiles.php'; // Profile save handlers: provider, clinical resource and location
require_once __DIR__.'/class.fad-acf-save-sync.php'; // Clinical specialization, bidirectional sync and excerpt on save
require_once __DIR__.'/class.fad-acf-blocks-callbacks.php'; // Custom block registration and FacetWP callbacks
require_once __DIR__.'/class.fad-acf-field-ui.php'; // Field messages, image ratio validation and relationship queries
// Populate ACF field choices with terms from custom taxonomies

// UAMS Brand Organizations

add_filter('acf/load_field/key=field_fad_default_brandorg_clinical', 'uamswp_fad_acf_load_brandorg_uams'); // Default Clinical UAMS Brand Organization
add_filter('acf/load_field/key=field_fad_default_brandorg_affiliation', 'uamswp_fad_acf_load_brandorg_uams'); // Default UAMS Brand Organizations as Affiliations
add_filter('acf/load_field/key=field_fad_default_brandorg_credit', 'uamswp_fad_acf_load_brandorg_uams'); // Default UAMS Brand Organizations to Credit
add_filter('acf/load_field/key=field_fad_default_brandorg_locationcreated', 'uamswp_fad_acf_load_brandorg_uams'); // Default UAMS Brand Organizations as Location Created
add_filter('acf/load_field/key=field_fad_default_brandorg_copyright', 'uamswp_fad_acf_load_brandorg_uams'); // Default UAMS Brand Organizations as Copyright Holder

/**
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function uamswp_fad_acf_load_brandorg_uams($field)
{

    // Get all taxonomy terms

    $brand_organizations = get_terms(
        [
            'taxonomy' => 'brand_organization_uams',
            'hide_empty' => false,
        ]
    );

    // Add each term to the choices array.

    /*

        Example: $field['choices']['review'] = Review

    */

    $choices = uamswp_fad_arr($field['choices'] ?? []);

    foreach ((is_wp_error($brand_organizations) ? [] : $brand_organizations) as $item) {

        $choices[$item->slug] = $item->name;

    }

    $field['choices'] = $choices;

    return $field;

}

// Third-Party Brand Organizations

add_filter('acf/load_field/key=field_schema_brandorg', 'uamswp_fad_acf_load_brandorg_3p');
add_filter('acf/load_field/key=field_schema_brandorg_multiple', 'uamswp_fad_acf_load_brandorg_3p');

/**
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function uamswp_fad_acf_load_brandorg_3p($field)
{

    // Get all taxonomy terms

    $brand_organizations = get_terms(
        [
            'taxonomy' => 'brand_organization',
            'hide_empty' => false,
        ]
    );

    // Add each term to the choices array.

    /*

        Example: $field['choices']['review'] = Review

    */

    $choices = uamswp_fad_arr($field['choices'] ?? []);

    foreach ((is_wp_error($brand_organizations) ? [] : $brand_organizations) as $item) {

        $choices[$item->slug] = $item->name;

    }

    $field['choices'] = $choices;

    return $field;

}

require_once __DIR__.'/class.fad-acf-spotlight-fields.php'; // Provider Spotlight: submitted values, validation and seeding
require_once __DIR__.'/class.fad-acf-spotlight-sync.php'; // Provider Spotlight: provider and ontology sync on save
require_once __DIR__.'/class.fad-acf-identifiers.php'; // Epic DEP IDs and Workday ID validation
require_once __DIR__.'/class.fad-acf-trainee-type.php'; // Trainee type on the provider profile
