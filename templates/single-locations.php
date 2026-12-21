<?php
/**
 * The template runs in the global scope of a page request, where WordPress has set the current post.
 *
 * @var WP_Post $post
 */

/*
 *  Get ACF fields to use for meta data
 *  Add description from location short description or full description *
 */
$excerpt = get_field('location_short_desc');
$about_loc = get_field('location_about');
if (empty($excerpt)) {
    if ($about_loc) {
        $excerpt = mb_strimwidth(wp_strip_all_tags($about_loc), 0, 155, '...');
    }
}
$page_title = get_the_title();
$page_title_attr = $page_title;
$page_title_attr = str_replace('"', "'", $page_title_attr); // Replace double quotes with single quote
$page_title_attr = str_replace('&#8217;', "'", $page_title_attr); // Replace right single quote with single quote
$page_title_attr = str_replace('&nbsp;', ' ', $page_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
$page_title_attr = htmlentities($page_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
$page_title_attr = str_replace('&nbsp;', ' ', $page_title_attr); // Convert non-breaking space with normal space
$page_title_attr = html_entity_decode($page_title_attr); // Convert HTML entities to their corresponding characters

// Parent Location

$location_has_parent = get_field('location_parent');
$location_parent_id = get_field('location_parent_id');
$parent_title = ''; // Eliminate PHP errors
$parent_url = ''; // Eliminate PHP errors
$parent_location = ''; // Eliminate PHP errors
$parent_location_prepend_the = ''; // Eliminate PHP errors
$parent_title_prepend = ''; // Eliminate PHP errors
$parent_title_phrase = ''; // Eliminate PHP errors

if ($location_has_parent && $location_parent_id) {
    // The template runs without strict types, so PHP coerces the uncast value the same way.
    // @pest-mutate-ignore: RemoveIntegerCast
    $parent_location = get_post((int) $location_parent_id);
}

// Get Post ID for Address & Image fields
if ($parent_location) {
    $post_id = $parent_location->ID;
    $parent_title = $parent_location->post_title;
    // The permalink is only passed to esc_url(), which reads the uncast value as the same string.
    // @pest-mutate-ignore: RemoveStringCast
    $parent_url = (string) get_permalink($post_id);
    $parent_location_prepend_the = get_field('location_prepend_the', $post_id);
    $parent_title_prepend = $parent_location_prepend_the ? 'the ' : '';
    $parent_title_phrase = $parent_title_prepend.$parent_title;
} else {
    // The template runs without strict types, so PHP coerces the uncast value the same way.
    // @pest-mutate-ignore: RemoveIntegerCast
    $post_id = (int) get_the_ID();
}

// Address and parking components, each resolved to the location that supplies it

/**
 * $post_id stays the parent for images and parent-title phrasing. Address
 * and parking read through the resolver instead, because a child may
 * override any one of those groups independently.
 */
// The template runs without strict types, so PHP coerces the uncast value the same way.
// @pest-mutate-ignore: RemoveIntegerCast
$location_source_ids = uamswp_fad_location_source_ids((int) get_the_ID());

// A mobile unit's street address and map pin are left out wherever they would show (#1725)
$location_hides_address = uamswp_fad_location_hides_address(uamswp_fad_int(get_the_ID()));

// Image values
$override_parent_photo = get_field('location_image_override_parent');
$override_parent_photo_featured = get_field('location_image_override_parent_featured');
$override_parent_photo_wayfinding = get_field('location_image_override_parent_wayfinding');
$override_parent_photo_gallery = get_field('location_image_override_parent_gallery');
// if ($override_parent_photo && $parent_location) { // If child location & override is true
if ($override_parent_photo && $parent_location && $override_parent_photo_wayfinding) {
    $wayfinding_photo = get_field('location_wayfinding_photo');
} else { // Use parent/standard images
    $wayfinding_photo = get_field('location_wayfinding_photo', $post_id);
}
if ($override_parent_photo && $parent_location && $override_parent_photo_gallery) {
    $photo_gallery = get_field('location_photo_gallery');
} else { // Use parent/standard images
    $photo_gallery = get_field('location_photo_gallery', $post_id);
}

$location_images = [];
if ($wayfinding_photo) {
    $location_images[] = $wayfinding_photo;
}
if ($photo_gallery) {
    foreach ($photo_gallery as $photo_gallery_image) {
        $location_images[] = $photo_gallery_image;
    }
}
/** @var list<int> $location_images */
$location_images_count = count($location_images);
$location_image_alt = static function (int $image_id): string {
    /** @var string $alt */
    $alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);

    return $alt;
};

// Set image for schema
if ($override_parent_photo && $parent_location && $override_parent_photo_featured) { // If child location & override is true
    $featured_image = get_post_thumbnail_id();
} else { // Use parent/standard images
    $featured_image = get_post_thumbnail_id($post_id);
}

$schema_image = '';
if ($featured_image) {
    $schema_image = $featured_image;
} elseif ($location_images !== []) {
    $schema_image = $location_images[0];
}
if (function_exists('bis_get_attachment_image') && ! empty($schema_image)) {
    $locationphoto = image_sizer($schema_image, 640, 480, 'center', 'center', 'aspect-4-3');
} else {
    /** @var int $schema_image */
    $locationphoto = wp_get_attachment_image_src($schema_image, 'large');
    if (is_array($locationphoto)) {
        // Only an image reaches this index, and an image goes to image_sizer() wherever bis_get_attachment_image() is defined, as it always is in a test process.
        // @pest-mutate-ignore: IncrementInteger, DecrementInteger
        $locationphoto = $locationphoto[0];
    }
}

// Set telemedicine values
// Original Set
// $telemed_query = get_field('field_location_telemed_query'); // Is there telemedicine?
// $telemed_patients = get_field('field_location_telemed_patients'); // New patients, existing or both?
// $telemed_hours247 = get_field('field_location_telemed_24_7'); // typically 24/7?
// $telemed_hours = get_field('location_telemed_hours'); // telemedicine hours repeater
// $telemed_modified = get_field('field_location_telemed_modified_hours_query'); // Are there modified hours for telemedicine?
// $telemed_modified_reason = get_field('field_location_telemed_modified_hours_reason'); // Why are there modified hours for telemedicine?
// $telemed_modified_start = get_field('field_location_telemed_modified_hours_start_date'); // When do the modified telemedicine hours start?
// $telemed_modified_end = get_field('field_location_telemed_modified_hours_end'); // Do we know when the modified telemedicine hours end?
// $telemed_modified_end_date = get_field('field_location_telemed_modified_hours_end_date'); // When do the modified telemedicine hours end?
// $telemed_modified_hours = get_field('field_location_telemed_modified_hours_group'); // modified telemedicine hours repeater
// Hours Grouping
$location_hours_group = get_field('location_hours_group');
// A location with no hours group (or one missing a field) reads each field as empty
/**
 * The hours group of the location field group, with each field present (null when it is not stored).
 *
 * @var array{
 *     location_24_7: bool|string|null,
 *     location_after_hours: string|null,
 *     location_hours: list<array{day: string, closed: bool|string, open: string, close: string, comment: string}>|null,
 *     location_hours_variable: bool|string|null,
 *     location_hours_variable_calendar: bool|string|null,
 *     location_hours_variable_calendar_id: int|string|null,
 *     location_hours_variable_info: string|null,
 *     location_modified_hours: bool|string|null,
 *     location_modified_hours_end: bool|string|null,
 *     location_modified_hours_end_date: string,
 *     location_modified_hours_group: list<array{
 *         location_modified_hours_title: string,
 *         location_modified_hours_information: string,
 *         location_modified_hours_24_7: bool|string|null,
 *         location_modified_hours_times: list<array{location_modified_hours_day: string, location_modified_hours_closed: bool|string, location_modified_hours_open: string, location_modified_hours_close: string, location_modified_hours_comment: string}>|null
 *     }>|null,
 *     location_modified_hours_reason: string,
 *     location_modified_hours_start_date: string,
 *     location_telemed_24_7: bool|string|null,
 *     location_telemed_hours: list<array{day: string, closed: bool|string, open: string, close: string, comment: string}>|null,
 *     location_telemed_modified_hours_24_7: bool|string|null,
 *     location_telemed_modified_hours_end: bool|string|null,
 *     location_telemed_modified_hours_end_date: string,
 *     location_telemed_modified_hours_group: mixed,
 *     location_telemed_modified_hours_query: bool|string|null,
 *     location_telemed_modified_hours_reason: string,
 *     location_telemed_modified_hours_start_date: string,
 *     location_telemed_modified_hours_times: list<array{location_telemed_modified_hours_day: string, location_telemed_modified_hours_closed: bool|string, location_telemed_modified_hours_open: string, location_telemed_modified_hours_close: string, location_telemed_modified_hours_comment: string}>|null,
 *     location_telemed_patients: string|null,
 *     location_telemed_query: bool|string|null
 * } $location_hours_group
 */
$location_hours_group = array_merge(array_fill_keys([
    'location_24_7',
    'location_after_hours',
    'location_hours',
    'location_hours_variable',
    'location_hours_variable_calendar',
    'location_hours_variable_calendar_id',
    'location_hours_variable_info',
    'location_modified_hours',
    'location_modified_hours_end',
    'location_modified_hours_end_date',
    'location_modified_hours_group',
    'location_modified_hours_reason',
    'location_modified_hours_start_date',
    'location_telemed_24_7',
    'location_telemed_hours',
    'location_telemed_modified_hours_24_7',
    'location_telemed_modified_hours_end',
    'location_telemed_modified_hours_end_date',
    'location_telemed_modified_hours_group',
    'location_telemed_modified_hours_query',
    'location_telemed_modified_hours_reason',
    'location_telemed_modified_hours_start_date',
    'location_telemed_modified_hours_times',
    'location_telemed_patients',
    'location_telemed_query',
], null), is_array($location_hours_group) ? $location_hours_group : []);

$telemed_query = $location_hours_group['location_telemed_query']; // Is there telemedicine?
$telemed_patients = $location_hours_group['location_telemed_patients']; // New patients, existing or both?
$telemed_hours247 = $location_hours_group['location_telemed_24_7']; // typically 24/7?
$telemed_hours = $location_hours_group['location_telemed_hours']; // telemedicine hours repeater
$telemed_modified = $location_hours_group['location_telemed_modified_hours_query']; // Are there modified hours for telemedicine?
$telemed_modified_reason = $location_hours_group['location_telemed_modified_hours_reason']; // Why are there modified hours for telemedicine?
$telemed_modified_start = $location_hours_group['location_telemed_modified_hours_start_date']; // When do the modified telemedicine hours start?
$telemed_modified_end = $location_hours_group['location_telemed_modified_hours_end']; // Do we know when the modified telemedicine hours end?
$telemed_modified_end_date = $location_hours_group['location_telemed_modified_hours_end_date']; // When do the modified telemedicine hours end?
$telemed_modified_hours247 = $location_hours_group['location_telemed_modified_hours_24_7'];
// $telemed_modified_hours = $location_hours_group['location_telemed_modified_hours_group']; // modified telemedicine hours repeater
$telemed_info = get_field('location_telemed_descr_system', 'option'); // System-wide information about telemedicine at locations

$afterhours_system = get_field('location_afterhours_descr_system', 'option'); // System-wide information about telemedicine at locations
$afterhours_system = empty($afterhours_system) ? '<p>If you are in need of urgent or emergency care, call 911 or go to your nearest emergency department at your local hospital.</p>' : $afterhours_system; // System-wide information about telemedicine at locations

// Set alert values

$location_alert_title_sys = get_field('location_alert_heading_system', 'option');
$location_alert_text_sys = get_field('location_alert_body_system', 'option');
$location_alert_color_sys = get_field('location_alert_color_system', 'option');

$location_alert_suppress = get_field('location_alert_suppress');
$location_alert_modification = get_field('location_alert_modification');

$location_alert_title_local = get_field('location_alert_heading');
$location_alert_text_local = get_field('location_alert_body');
$location_alert_color_local = get_field('location_alert_color');

$location_alert_title = $location_alert_title_sys;

if (! empty($location_alert_title_local) && $location_alert_modification === 'override') {
    $location_alert_title = $location_alert_title_local;
}

$location_alert_color = $location_alert_color_sys;

if ($location_alert_modification === 'override' && $location_alert_color_local !== 'inherit') {
    $location_alert_color = $location_alert_color_local;
}

$location_alert_text = $location_alert_text_sys;

if ($location_alert_modification === 'override' && ! empty($location_alert_text_local)) {
    $location_alert_text = $location_alert_text_local;
} elseif ($location_alert_modification === 'prepend' && ! empty($location_alert_text_local)) {
    $location_alert_text = $location_alert_text_local.$location_alert_text_sys;
} elseif ($location_alert_modification === 'append' && ! empty($location_alert_text_local)) {
    $location_alert_text = $location_alert_text_sys.$location_alert_text_local;
}

if ($location_alert_modification === 'suppress') {
    $location_alert_suppress = true;
    $location_alert_title = '';
    $location_alert_text = '';
}

$location_closing = get_field('location_closing'); // true or false
$location_closing_date = '';
$location_closing_date_past = false;
$location_closing_length = '';
$location_reopen_known = '';
$location_reopen_date = '';
$location_reopen_date_past = false;
$location_closing_info = '';
$location_closing_telemed = '';
$location_closing_display = false;

if ($location_closing) {
    /** @var string $location_closing_date */
    $location_closing_date = get_field('location_closing_date'); // F j, Y
    // Two DateTime objects built a moment apart never compare equal, so a date of exactly now cannot be tested.
    // @pest-mutate-ignore: GreaterOrEqualToGreater
    if (new DateTime >= new DateTime($location_closing_date)) {
        $location_closing_date_past = true;
    }
    $location_closing_length = get_field('location_closing_length');
    $location_reopen_known = get_field('location_reopen_known');
    /** @var string $location_reopen_date */
    $location_reopen_date = get_field('location_reopen_date'); // F j, Y
    // Two DateTime objects built a moment apart never compare equal, so a date of exactly now cannot be tested.
    // @pest-mutate-ignore: GreaterOrEqualToGreater
    if (new DateTime >= new DateTime($location_reopen_date)) {
        $location_reopen_date_past = true;
    }
    $location_closing_info = get_field('location_closing_info');
    if ($location_closing_length === 'temporary') {
        $location_closing_telemed = get_field('location_closing_telemed'); // Will telemedicine be available during closure?
    }
    if (
        $location_closing_length === 'permanent'
        || ($location_closing_length === 'temporary' && ! $location_reopen_date_past)
    ) {
        $location_closing_display = true;
    }
}

// Set prescription values

$prescription_query = get_field('location_prescription_query'); // Display prescription information
$prescription_clinic_sys = get_field('location_prescription_clinic_system', 'option'); // Text from Find-a-Doc settings (a.k.a. system) for calling clinic
$prescription_pharm_sys = get_field('location_prescription_pharm_system', 'option'); // Text from Find-a-Doc settings (a.k.a. system) for calling pharmacy
$prescription = ''; // Eliminate PHP errors

if ($prescription_query) {
    $prescription_info_type = get_field('location_prescription_type'); // Which preset or custom text?
    if ($prescription_info_type === 'clinic') {
        $prescription = $prescription_clinic_sys; // Text from location (a.k.a. local)
    } elseif ($prescription_info_type === 'pharm') {
        $prescription = $prescription_pharm_sys; // Text from location (a.k.a. local)
    } else {
        $prescription = get_field('location_prescription'); // Text from location (a.k.a. local)
    }
    if (! $prescription) { // If no prescription text
        $prescription_query = false; // Deactivate prescription section
    }
}

// Hide Sections
global $hide_medical_ontology;
$hide_medical_ontology = false;
$location_region = get_field('location_region', $post->ID);
$location_service_lines = get_field('location_service_line', $post->ID);
if (have_rows('remove_ontology_criteria', 'option')) {
    while (have_rows('remove_ontology_criteria', 'option')) {
        the_row();
        /** @var list<int|string> $remove_region */
        $remove_region = get_sub_field('remove_regions');
        /** @var list<int|string> $remove_service_line */
        $remove_service_line = get_sub_field('remove_service_lines');
        if (! empty($location_service_lines)) {
            foreach ($location_service_lines as $location_service_line) {
                if ((! empty($remove_region) && in_array($location_region, $remove_region)) && empty($remove_service_line)) {
                    $hide_medical_ontology = true;
                    // Raising the level makes PHP refuse to compile the template, since only two loops enclose this statement.
                    // @pest-mutate-ignore: IncrementInteger
                    break 2;
                } elseif (empty($remove_region) && (! empty($remove_service_line) && in_array($location_service_line, $remove_service_line))) {
                    $hide_medical_ontology = true;
                    // Raising the level makes PHP refuse to compile the template, since only two loops enclose this statement.
                    // @pest-mutate-ignore: IncrementInteger
                    break 2;
                } elseif ((! empty($remove_region) && in_array($location_region, $remove_region)) && (! empty($remove_service_line) && in_array($location_service_line, $remove_service_line))) {
                    $hide_medical_ontology = true;
                    // Raising the level makes PHP refuse to compile the template, since only two loops enclose this statement.
                    // @pest-mutate-ignore: IncrementInteger
                    break 2;
                }
            }
        }
    }
}

// Clinical Resources
$resources = get_field('location_clinical_resources');
$resource_postsPerPage = 4; // Set this value to preferred value (-1, 4, 6, 8, 10, 12)
$args = ([
    'post_type' => 'clinical-resource',
    'order' => 'DESC',
    'orderby' => 'post_date',
    'posts_per_page' => $resource_postsPerPage,
    'post_status' => 'publish',
    'post__in' => $resources,
]);
$resource_query = new WP_Query($args);

// Override theme's method of defining the meta description
add_filter('seopress_titles_desc', 'sp_titles_desc');

// Override theme's method of defining the page title
$location_city = get_field('location_city', $location_source_ids['street']); // Get the location's city
add_filter('seopress_titles_title', 'uamswp_fad_title_single_locations', 15, 1);

get_header();

while (have_posts()) {
    the_post(); ?>
<?php
    include UAMS_FAD_PATH.'/templates/single-locations/location-info.php'; // Address values, which sections and jump links display, and the location header with its address and phone numbers
    include UAMS_FAD_PATH.'/templates/single-locations/hours.php'; // Hours, after hours and the image gallery
    include UAMS_FAD_PATH.'/templates/single-locations/jump-links-alert-and-closing.php'; // Jump links, the location alert and closing information
    include UAMS_FAD_PATH.'/templates/single-locations/about-and-parking.php'; // About, a calendar's schedule, parking and directions
    include UAMS_FAD_PATH.'/templates/single-locations/appointments.php'; // Appointment information and MyChart scheduling
    include UAMS_FAD_PATH.'/templates/single-locations/telemedicine-and-portal.php'; // Telemedicine information and the patient portal
    include UAMS_FAD_PATH.'/templates/single-locations/providers-and-medical-content.php'; // Providers, conditions, treatments and areas of expertise
    include UAMS_FAD_PATH.'/templates/single-locations/child-locations-resources-and-schema.php'; // Child locations, clinical resources and structured data
} // end of the loop.?>

<?php get_footer(); ?>
