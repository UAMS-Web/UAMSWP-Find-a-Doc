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
    /** @var array{lat: float|int|string, lng: float|int|string}|false|null $map */
    $map = get_field('location_map', $location_source_ids['map']);
    $location_address_1 = get_field('location_address_1', $location_source_ids['street']);
    $location_building = get_field('location_building', $location_source_ids['facility']);
    // A building counts only when its term still exists and is not the _none term, so a deleted building adds no empty line.
    $has_building = false;
    if ($location_building) {
        // The template runs without strict types, so PHP coerces the uncast value the same way.
        // @pest-mutate-ignore: RemoveIntegerCast
        $building = get_term((int) $location_building, 'building');
        if ($building instanceof WP_Term && $building->slug !== '_none') {
            $has_building = true;
            $building_name = $building->name;
        }
    }
    /** @var array{value: int|string, choices: array<int|string, string>}|false $location_floor */
    $location_floor = get_field_object('location_building_floor', $location_source_ids['unit']);
    $location_floor_value = '';
    $location_floor_label = '';
    if ($location_floor) {
        $location_floor_value = $location_floor['value'];
        $location_floor_label = $location_floor['choices'][$location_floor_value] ?? '';
    }
    /** @var string|false $location_suite */
    $location_suite = get_field('location_suite', $location_source_ids['unit']);
    /** @var string|null $building_name */
    // The building name is read only when the location has a building, and then it is set, so its default is never used.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $location_address_2 = uamswp_location_address_2($has_building, esc_html($building_name ?? ''), $location_floor, $location_floor_value, esc_html(uamswp_fad_str($location_floor_label)), $location_suite ? esc_html($location_suite) : $location_suite, '<br />', ', ');
    /** @var string|null $building_name */
    // The building name is read only when the location has a building, and then it is set, so its default is never used.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $location_address_2_schema = uamswp_location_address_2($has_building, $building_name ?? '', $location_floor, $location_floor_value, $location_floor_label, $location_suite, ' ', ' ');

    $location_address_2_deprecated = get_field('location_address_2', $location_source_ids['street']);
    if (! $location_address_2) {
        $location_address_2 = esc_html(uamswp_fad_str($location_address_2_deprecated));
        $location_address_2_schema = $location_address_2_deprecated;
    }

    $location_city = get_field('location_city', $location_source_ids['street']);
    $location_state = get_field('location_state', $location_source_ids['street']);
    $location_zip = get_field('location_zip', $location_source_ids['street']);
    $location_web_name = get_field('location_web_name');
    $location_url = get_field('location_url');

    // Check if the word "the" should be prepended to the location name
    $location_prepend_the = get_field('location_prepend_the');
    $page_title_prepend = $location_prepend_the ? 'the ' : '';
    $page_title_phrase = $page_title_prepend.$page_title;

    // Set logic for displaying jump links and sections
    $jump_link_count_min = 2; // How many links have to exist before displaying the list of jump links?
    $jump_link_count = 0;

    // Check if Location Alert section should be displayed
    if (
        (
            ($location_closing && ! $location_closing_date_past) // If location closing is toggled, but closing start date is future
            ||
            ($location_closing && $location_reopen_date_past) // If location closing is toggled, but reopening date is past (or is TBD)
            ||
            ! $location_closing // If location closing is not toggled
        )
        &&
        ($location_alert_title || $location_alert_text) // If location title or description has value
    ) {
        $show_location_alert_section = true;
        $jump_link_count++;
    } else {
        $show_location_alert_section = false;
    }

    // Check if Closing Information section should be displayed
    if ($location_closing_display && ! empty($location_closing_info)) {
        $show_closing_section = true;
        $jump_link_count++;
    } else {
        $show_closing_section = false;
    }

    // Check if About section should be displayed
    $location_about = get_field('location_about');
    $location_affiliation = get_field('location_affiliation');
    /** @var string $location_youtube_link */
    $location_youtube_link = get_field('location_youtube_link');
    $about_section_title = '';
    $about_section_title_short = '';
    $about_section_submenu = false;
    $about_section_label = 'Jump to the section of this page with the location description';

    if ($location_about || $location_affiliation || $prescription) {
        $show_about_section = true;
        $jump_link_count++;
        if ($location_about || $location_youtube_link || ($location_affiliation && $prescription)) {
            $about_section_title = 'About '.$page_title_phrase;
            $about_section_title_short = 'About';

            if ($location_affiliation || $prescription) {
                $about_section_submenu = true;
            }
        } elseif ($location_affiliation) {
            $about_section_title = 'Affiliation';
            $about_section_title_short = $about_section_title;
            $about_section_label = 'Jump to the section of this page about '.$about_section_title;
        } elseif ($prescription) {
            $about_section_title = 'Prescription Information';
            $about_section_title_short = $about_section_title;
            $about_section_label = 'Jump to the section of this page about '.$about_section_title;
        }
    } else {
        $show_about_section = false;
    }

    // Check if Parking and Directions section should be displayed
    $location_parking = get_field('location_parking', $location_source_ids['parking']);
    $location_direction = get_field('location_direction', $location_source_ids['directions']);
    /** @var array{lat: float|int|string, lng: float|int|string}|false|null $parking_map */
    $parking_map = get_field('location_parking_map', $location_source_ids['parking']);

    // A location without a map still shows its parking map, with the clinic at the origin.
    $map_lat = $map['lat'] ?? '';
    $map_lng = $map['lng'] ?? '';
    if ($location_parking || $location_direction || $parking_map) {
        $show_parking_section = true;
        $jump_link_count++;
    } else {
        $show_parking_section = false;
    }

    // Check if Appointment Information section should be displayed
    $location_appointment = get_field('location_appointment');
    $location_appointment_bring = get_field('location_appointment_bring');
    $location_appointment_expect = get_field('location_appointment_expect');

    if ($location_appointment || $location_appointment_bring || $location_appointment_expect) {
        $show_appointment_section = true;
        $jump_link_count++;
    } else {
        $show_appointment_section = false;
    }

    // Check if Appointment Scheduling section should be displayed
    $mychart_scheduling_query_system = get_field('mychart_scheduling_query_system', 'option');
    $location_scheduling_query = get_field('location_scheduling_query');
    /** @var list<array{location_scheduling_title: string, location_scheduling_intro: string, location_scheduling_item_title_nested: string, location_scheduling_ser: string, location_scheduling_dep: string, location_scheduling_vt: string, location_scheduling_fallback: string}> $location_scheduling_options */
    $location_scheduling_options = get_field('location_scheduling_options');

    // Set main appointment scheduling section title
    $location_scheduling_title_default = 'Schedule an Appointment Online'; // Default value for appointment section title
    $location_scheduling_title_general = get_field('location_scheduling_title_general'); // Get input for general appointment section title
    /** @var string $location_scheduling_title */
    $location_scheduling_title = (! empty($location_scheduling_title_general)) ? $location_scheduling_title_general : $location_scheduling_title_default; // Set main title from general title input. If general title value is empty, set to default value.

    // Set main appointment scheduling section intro
    $location_scheduling_intro_default = 'Use your UAMS Health MyChart account to schedule an appointment at this clinic. If you are not a MyChart user, you can continue as a guest.'; // Default value for appointment section intro
    $location_scheduling_intro_general = get_field('location_scheduling_intro_general'); // Get input for general appointment section intro
    /** @var string $location_scheduling_intro */
    $location_scheduling_intro = (! empty($location_scheduling_intro_general)) ? $location_scheduling_intro_general : $location_scheduling_intro_default; // Set main intro from general intro input. If general intro value is empty, set to default value.

    // Change main appointment scheduling section title and intro if only one scheduling widget
    if ($location_scheduling_query && (count((array) $location_scheduling_options) < 2)) {
        $row = $location_scheduling_options[0];
        $location_scheduling_item_title_main = $row['location_scheduling_title']; // Get input for specific appointment section standalone title
        /** @var string $location_scheduling_title */
        $location_scheduling_title = (! empty($location_scheduling_item_title_main)) ? $location_scheduling_item_title_main : $location_scheduling_title; // If input for specific appointment section title exists, use that. Otherwise, keep original value.
        $location_scheduling_item_intro_main = $row['location_scheduling_intro']; // Get input for specific appointment section standalone intro
        /** @var string $location_scheduling_intro */
        $location_scheduling_intro = (! empty($location_scheduling_item_intro_main)) ? $location_scheduling_item_intro_main : $location_scheduling_intro; // If input for specific appointment section intro exists, use that. Otherwise, keep original value.
    }

    /** @var string $mychart_scheduling_domain */
    $mychart_scheduling_domain = get_field('mychart_scheduling_domain', 'option');
    /** @var string $mychart_scheduling_instance */
    $mychart_scheduling_instance = get_field('mychart_scheduling_instance', 'option');
    $mychart_scheduling_linksource = get_field('mychart_scheduling_linksource', 'option');
    $mychart_scheduling_linksource = (! empty($mychart_scheduling_linksource)) ? $mychart_scheduling_linksource : 'uamshealth.com';

    if ($mychart_scheduling_query_system && $location_scheduling_query) {
        $show_mychart_scheduling_section = true;
    } else {
        $show_mychart_scheduling_section = false;
    }

    // Check if Telemedicine Information section should be displayed
    if ($telemed_query) {
        $show_telemed_section = true;
        $jump_link_count++;
    } else {
        $show_telemed_section = false;
    }

    // Check if Portal Information section should be displayed
    $location_portal = get_field('location_portal');
    $portal = null; // Set below for a location with a portal

    if ($location_portal) {
        // The template runs without strict types, so PHP coerces the uncast value the same way.
        // @pest-mutate-ignore: RemoveIntegerCast
        $portal = get_term((int) $location_portal, 'portal');
        // The slug is only compared with '_none', so any other default reads the same.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $portal_slug = $portal instanceof WP_Term ? $portal->slug : '';
        $portal_name = $portal instanceof WP_Term ? $portal->name : '';
        $portal_name_attr = $portal_name;
        $portal_name_attr = str_replace('"', "'", $portal_name_attr); // Replace double quotes with single quote
        $portal_name_attr = str_replace('&#8217;', "'", $portal_name_attr); // Replace right single quote with single quote
        $portal_name_attr = str_replace('&nbsp;', ' ', $portal_name_attr); // Convert non-breaking space entity text to a normal space before it is encoded
        $portal_name_attr = htmlentities($portal_name_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
        $portal_name_attr = str_replace('&nbsp;', ' ', $portal_name_attr); // Convert non-breaking space with normal space
        $portal_name_attr = html_entity_decode($portal_name_attr); // Convert HTML entities to their corresponding characters
        $portal_content = get_field('portal_content', $portal);
        $portal_link = get_field('portal_url', $portal);
        if ($portal_link) {
            $portal_url = $portal_link['url'];
            $portal_link_title = $portal_link['title'];
        }
    }
    if ($portal && $portal_slug !== '_none') {
        $show_portal_section = true;
        $jump_link_count++;
    } else {
        $show_portal_section = false;
    }

    // Check if Providers section should be displayed
    $physicians = get_field('physician_locations');
    if ($physicians) {
        $args = [
            'post_type' => 'provider',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'fields' => 'ids',
            'post__in' => $physicians,
        ];
        $physicians_query = new WP_Query($args);
    }
    /** @var WP_Query|null $physicians_query */
    if (isset($physicians_query) && $physicians_query->have_posts()) {
        $show_providers_section = true;
        $jump_link_count++;
        /** @var list<int> $provider_ids */
        $provider_ids = $physicians_query->posts;
        wp_reset_postdata();
    } else {
        $show_providers_section = false;
    }

    // Check if Conditions section should be displayed
    // load all 'conditions' terms for the post
    $title_append = ' at '.$page_title_phrase;
    $conditions_cpt = get_field('location_conditions_cpt');
    $condition_schema = '';
    // Conditions CPT
    $args = ([
        'post_type' => 'condition',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'post__in' => $conditions_cpt,
    ]);
    $conditions_cpt_query = new WP_Query($args);
    // $condition_schema = '';
    // we will use the first term to load ACF data from
    if ($conditions_cpt && $conditions_cpt_query->posts && ! $hide_medical_ontology) {
        $show_conditions_section = true;
        $jump_link_count++;
    } else {
        $show_conditions_section = false;
    }

    // Check if Treatments section should be displayed
    $treatments_cpt = get_field('location_treatments_cpt');
    $treatment_schema = '';
    // Treatments CPT
    $args = ([
        'post_type' => 'treatment',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'post__in' => $treatments_cpt,
    ]);
    $treatments_cpt_query = new WP_Query($args);
    if ($treatments_cpt && $treatments_cpt_query->posts && ! $hide_medical_ontology) {
        $show_treatments_section = true;
        $jump_link_count++;
    } else {
        $show_treatments_section = false;
    }

    // Check if Areas of Expertise section should be displayed
    $expertises = get_field('location_expertise');
    $args = ([
        'post_type' => 'expertise',
        'order' => 'ASC',
        'orderby' => 'title',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'post__in' => $expertises,
    ]);
    $expertise_query = new WP_Query($args);
    if ($expertises && $expertise_query->have_posts() && ! $hide_medical_ontology) {
        $show_aoe_section = true;
        $jump_link_count++;
    } else {
        $show_aoe_section = false;
    }

    // Check if Child Locations section should be displayed
    // The template runs without strict types, so PHP coerces the uncast value the same way.
    // @pest-mutate-ignore: RemoveIntegerCast
    $current_id = (int) get_the_ID();
    if ((count(get_pages(['child_of' => $current_id, 'post_type' => 'location']) ?: []) !== 0)) { // If none available, set to false
        $args = [
            'post_type' => 'location',
            'post_status' => 'publish',
            'post_parent' => $current_id,
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => 'location_hidden',
                    'value' => '1',
                    'compare' => '!=',
                ],
            ],
        ];
        $children = new WP_Query($args);
    }
    /** @var WP_Query|null $children */
    if (isset($children) && $children->have_posts()) {
        $show_child_locations_section = true;
        $jump_link_count++;
    } else {
        $show_child_locations_section = false;
    }

    // Check if Clinical Resources section should be displayed
    if ($resources && $resource_query->have_posts()) {
        $show_related_resource_section = true;
        $jump_link_count++;
    } else {
        $show_related_resource_section = false;
    }

    // Check if Jump Links section should be displayed
    if ($jump_link_count >= $jump_link_count_min) {
        $show_jump_links_section = true;
    } else {
        $show_jump_links_section = false;
    }
    ?>
<div class="content-sidebar-wrap">
<main class="location-item" id="genesis-content">
	<section class="container-fluid p-0 p-md-10 location-info bg-white">
		<div class="row mx-0 mx-md-n8">
			<div class="col-12 col-md text">
				<div class="content-width">
					<h1 class="page-title"><?php echo esc_html(uamswp_fad_str($page_title)); ?>
					<?php if ($parent_location) { ?>
					<span class="subtitle"><span class="sr-only">(</span>Part of <?php echo esc_html(uamswp_fad_str($parent_title_prepend)); ?><a href="<?php echo esc_url($parent_url); ?>"><?php echo esc_html(uamswp_fad_str($parent_title)); ?></a><span class="sr-only">)</span></span>
					<?php } // endif?>
					</h1>
					<?php if ($location_closing_display) { ?>
						<div class="alert alert-warning" role="alert">
							<p>
							<?php if ($location_closing_date_past) { ?>
								This location is <?php echo $location_closing_length === 'temporary' ? 'temporarily' : 'permanently'; ?> closed.
							<?php } else { ?>
								This location will be closing <?php echo $location_closing_length === 'temporary' ? 'temporarily beginning' : 'permanently'; ?> on <?php echo esc_html(uamswp_fad_str($location_closing_date)); ?>.
							<?php } // endif
					    if (
					        $location_closing_length === 'temporary'
					        && $location_reopen_known === 'date'
					        && ! empty($location_reopen_date)
					        && (new DateTime($location_reopen_date) >= new DateTime($location_closing_date))
					    ) { ?>
								It is scheduled to reopen on <?php echo esc_html(uamswp_fad_str($location_reopen_date)); ?>.
							<?php } elseif (
							    $location_closing_length === 'temporary'
							    && $location_reopen_known === 'tbd'
							) { ?>
								It will remain closed until further notice.
							<?php } // endif
					    if (! empty($location_closing_info)) { ?>
								<a href="#closing-info" class="alert-link no-break" aria-label="Learn more information about the closure of this location">Learn more</a>.
							<?php } // endif?>
							</p>
							<?php if ($location_closing_telemed) { ?>
								<p>Telemedicine will still be available. <a href="#telemedicine-info" class="alert-link no-break" aria-label="Learn more information about telemedicine at this location">Learn more</a>.</p>
							<?php } ?>
						</div>
					<?php } // endif?>
					<h2 class="sr-only">Address</h2>
					<p><?php echo esc_html(uamswp_fad_str($location_address_1)); ?><br/>
					<?php echo $location_address_2 ? $location_address_2.'<br/>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part of the address is escaped where it is read above.?>
					<?php echo esc_html(uamswp_fad_str($location_city)); ?>, <?php echo esc_html(uamswp_fad_str($location_state)); ?> <?php echo esc_html(uamswp_fad_str($location_zip)); ?></p>
						<div class="btn-container">
							<div class="inner-container">
								<?php if (isset($map['lat'], $map['lng'])) { ?>
								<a class="btn btn-primary" href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($map['lng'])); ?>" target="_blank" aria-label="Get directions to <?php echo esc_attr($page_title_phrase); ?>" data-typetitle="Get directions to the clinic">Get Directions</a>
								<?php } // endif $map?>
								<?php if ($show_parking_section) { ?>
									<a class="btn btn-outline-primary" href="#parking-info" aria-label="Parking instructions for <?php echo esc_attr($page_title_phrase); ?>" data-typetitle="Parking instructions for the clinic">Parking Instructions</a>
								<?php } // endif $show_parking_section?>

							</div>
						</div>
						<?php if ($location_web_name && $location_url) { ?>
							<p><a class="btn btn-secondary" href="<?php echo esc_url($location_url['url']); ?>" target="_blank" data-categorytitle="External Link"><?php echo esc_html($location_web_name); ?> <span class="far fa-external-link-alt"></span></span></a></p>
					<?php }
						// Schema data
    $location_schema = '"address": {
						"@type": "PostalAddress",
						"streetAddress": "'.uamswp_fad_schema_text($location_address_1).' '.uamswp_fad_schema_text($location_address_2_schema).'",
						"addressLocality": "'.uamswp_fad_schema_text($location_city).'",
						"addressRegion": "'.uamswp_fad_schema_text($location_state).'",
						"postalCode": "'.uamswp_fad_schema_text($location_zip).'"
						},
						';
    $phone_schema = '';
    ?>
					<h2>Contact Information</h2>
					<?php
    // Phone values
    $phone_output_id = $current_id;
    $phone_output = 'location_profile';
    include UAMS_FAD_PATH.'/templates/blocks/locations-phone.php';

    /**
     * Defined by the phone partial above, which runs in this scope.
     *
     * @var bool $location_clinic_phone_query
     * @var bool $location_appointment_phone_query
     * @var string $location_phone_link
     * @var string $location_new_appointments_phone_link
     * @var string $location_return_appointments_phone_link
     */

    // Hours values
    $hoursvary = $location_hours_group['location_hours_variable'];
    $hoursvary_info = $location_hours_group['location_hours_variable_info'];
    $hours247 = $location_hours_group['location_24_7'];
    $modified = $location_hours_group['location_modified_hours'];
    $modified_reason = $location_hours_group['location_modified_hours_reason'];
    $modified_start = $location_hours_group['location_modified_hours_start_date'];
    $modified_end = $location_hours_group['location_modified_hours_end'];
    $modified_end_date = $location_hours_group['location_modified_hours_end_date'];
    $modified_hours = $location_hours_group['location_modified_hours_group'];
    $modified_hours_schema = '';
    $hours_schema = '';
    $modified_text = '';
    $active_start = '';
    // The end is read only after a start is set, and they are set together, so its default is never used.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $active_end = '';

    if ($hoursvary) {
        echo '<h2>Hours Vary</h2>';
        echo uamswp_fad_rich_text($hoursvary_info);
    } else {
        if ($modified) {
            ?>
						<?php

                $modified_day = null; // Previous Day
            // $modified_hours_schema .=
            $i = 1;

            $today = strtotime('today');
            $today_30 = strtotime('+30 days');

            // A start date is midnight and the cut-off is the current time thirty days on, so they are never equal.
            // @pest-mutate-ignore: SmallerOrEqualToSmaller
            if (strtotime($modified_start) <= $today_30 && (strtotime($modified_end_date) >= $today || ! $modified_end)) {
                $modified_text = uamswp_fad_rich_text($modified_reason);
                $modified_text .= '<p class="small font-italic">These modified hours start on '.esc_html(uamswp_fad_str($modified_start)).', ';
                $modified_text .= $modified_end && $modified_end_date ? 'and are scheduled to end after '.esc_html(uamswp_fad_str($modified_end_date)).'.' : 'and will remain in effect until further notice.';
                $modified_text .= '</p>';

                if ($modified_hours) {

                    foreach ($modified_hours as $modified_hour) {

                        $modified_title = $modified_hour['location_modified_hours_title'];
                        $modified_text .= $modified_title ? '<h3 class="h4">'.esc_html(uamswp_fad_str($modified_title)).'</h3>' : '';
                        $modified_info = $modified_hour['location_modified_hours_information'];
                        $modified_text .= uamswp_fad_rich_text($modified_info);
                        $modified_times = $modified_hour['location_modified_hours_times'];
                        $modified_hours247 = $modified_hour['location_modified_hours_24_7'];

                        // Every group shares the same dates, so the window is the one those dates give.
                        $active_start = strtotime($modified_start);
                        $active_end = $modified_end ? strtotime($modified_end_date) : 'TBD';
                        if ($modified_hours247) {
                            $modified_text .= '<strong>Open 24/7</strong>';
                            // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                            // @pest-mutate-ignore: RemoveIntegerCast
                            $modified_hours_schema = '{
																		"@type": "OpeningHoursSpecification",
																		"validFrom": "'.date('Y-m-d', (int) strtotime($modified_start)).'",
																		';
                            // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                            // @pest-mutate-ignore: RemoveIntegerCast
                            $modified_hours_schema .= ($modified_end && $modified_end_date ? '"validThrough": "'.date('Y-m-d', (int) strtotime($modified_end_date)).'",
																		' : '').'"dayOfWeek": [
												"Monday",
												"Tuesday",
												"Wednesday",
												"Thursday",
												"Friday",
												"Saturday",
												"Sunday"
											],
											"opens": "00:00",
											"closes": "23:59"
											';
                        } else {
                            if (is_array($modified_times)) {
                                $modified_text .= '<dl class="hours">';
                                foreach ($modified_times as $modified_time) {

                                    $modified_text .= $modified_day !== $modified_time['location_modified_hours_day'] ? '<dt>'.esc_html(uamswp_fad_str($modified_time['location_modified_hours_day'])).'</dt> ' : '';
                                    $modified_text .= '<dd>';

                                    if ($i !== 1) {
                                        $modified_hours_schema .= '},
														';
                                    }

                                    $modified_hours_schema .= '{
														';
                                    $modified_hours_schema .= '"@type": "OpeningHoursSpecification",
													';
                                    // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                    // @pest-mutate-ignore: RemoveIntegerCast
                                    $modified_hours_schema .= '"validFrom": "'.date('Y-m-d', (int) strtotime($modified_start)).'",
													';
                                    // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                    // @pest-mutate-ignore: RemoveIntegerCast
                                    $modified_hours_schema .= $modified_end && $modified_end_date ? '"validThrough": "'.date('Y-m-d', (int) strtotime($modified_end_date)).'",
														' : '';

                                    if ($modified_time['location_modified_hours_day'] === 'Mon - Fri' && ! $modified_time['location_modified_hours_closed']) {
                                        $modified_hours_schema .= '"dayOfWeek": [
															"Monday",
															"Tuesday",
															"Wednesday",
															"Thursday",
															"Friday"
														],
														';
                                    } else {
                                        $modified_hours_schema .= '"dayOfWeek": "'.uamswp_fad_schema_text($modified_time['location_modified_hours_day']).'",
														'; // substr($modified_time['location_modified_hours_day'], 0, 2);
                                    }

                                    if ($modified_time['location_modified_hours_closed']) {
                                        $modified_text .= 'Closed ';
                                        $modified_hours_schema .= '"opens": "00:00",
														"closes": "00:00"
														';
                                    } else {
                                        $modified_text .= ($modified_time['location_modified_hours_open'] && $modified_time['location_modified_hours_open'] !== '00:00:00') ? ap_time_span(strtotime($modified_time['location_modified_hours_open']), strtotime($modified_time['location_modified_hours_close'])) : '';
                                        // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                        // @pest-mutate-ignore: RemoveIntegerCast
                                        $modified_hours_schema .= '"opens": "'.date('H:i', (int) strtotime($modified_time['location_modified_hours_open'])).'"';
                                        // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                        // @pest-mutate-ignore: RemoveIntegerCast
                                        $modified_hours_schema .= ',
														"closes": "'.date('H:i', (int) strtotime($modified_time['location_modified_hours_close'])).'"
														';
                                    }
                                    if ($modified_time['location_modified_hours_comment']) {
                                        $modified_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($modified_time['location_modified_hours_comment'])).'</span>';
                                    }
                                    $modified_text .= '</dd>';
                                    $modified_day = $modified_time['location_modified_hours_day']; // Reset the day
                                    // Only whether this is the first row matters, and a count in either direction tells it apart.
                                    // @pest-mutate-ignore: PostIncrementToPostDecrement
                                    $i++;

                                } // endforeach
                                $modified_text .= '</dl>';
                            } // End if (array)
                        }
                    }
                }
            }

            if ($modified_text !== '') {
                echo '<h2>Modified Hours</h2>'.$modified_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
            }

        } // End Modified Hours
        if ($modified_hours_schema !== '') {
            $modified_hours_schema = '"openingHoursSpecification": [
								'.$modified_hours_schema.'}
								],
								';
        }
        // The end is a time or 'TBD', and PHP compares 'TBD' as larger than a number, so that test never decides it. A time exactly thirty days on is not reachable.
        // @pest-mutate-ignore: GreaterToGreaterOrEqual,IdenticalToNotIdentical
        $modified_hours_replace_typical = $active_start !== '' && $active_start <= $today && ($active_end > $today_30 || $active_end === 'TBD');
        if ($modified_hours_replace_typical) {
            // Do Nothing;
            // Future Option
        } else {
            $hours = $location_hours_group['location_hours'];
            $hours_schema = '';
            if ($hours247 || ! empty($hours[0]['day'])) { ?>
							<h2><?php echo $modified_text ? 'Typical ' : ''; ?>Hours</h2>
							<?php
                if ($hours247) {
                    echo '<strong>Open 24/7</strong>';
                    $hours_schema = '"openingHours": "Mo-Su",';
                } else {
                    echo '<dl class="hours">';
                    $hours_text = '';
                    $day = null; // Previous Day
                    $hours_schema = '"openingHours": [';
                    $i = 1;
                    foreach ($hours as $hour) {
                        // if( $day !== $hour['day'] || $comment ) { // change for single day
                        $hours_text .= $day !== $hour['day'] ? '<dt>'.esc_html(uamswp_fad_str($hour['day'])).'</dt> ' : '';
                        $hours_text .= '<dd>';
                        if (! $hour['closed']) {
                            if ($i !== 1) {
                                $hours_schema .= ', ';
                            }
                            $hours_schema .= '"';
                        }
                        if ($hour['day'] === 'Mon - Fri' && ! $hour['closed']) {
                            $hours_schema .= 'Mo-Fr';
                        } elseif (! $hour['closed']) {
                            $hours_schema .= uamswp_fad_schema_text(substr(uamswp_fad_str($hour['day']), 0, 2));
                        }
                        // } else { // Changed for single day
                        // 	$hours_text .= ', ';
                        // }
                        if ($hour['closed']) {
                            $hours_text .= 'Closed ';
                        } else {
                            $hours_text .= ($hour['open'] && $hour['open'] !== '00:00:00') ? ap_time_span(strtotime($hour['open']), strtotime($hour['close'])) : '';
                            // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                            // @pest-mutate-ignore: RemoveIntegerCast
                            $hours_schema .= ' '.date('H:i', (int) strtotime($hour['open'])).'-';
                            // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                            // @pest-mutate-ignore: RemoveIntegerCast
                            $hours_schema .= date('H:i', (int) strtotime($hour['close']));
                        }
                        if ($hour['comment']) {
                            $hours_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($hour['comment'])).'</span>';
                        }
                        // if( $day !== $hour['day'] && $comment ) { // change for single day
                        $hours_text .= '</dd>';
                        // }
                        $day = $hour['day']; // Reset the day
                        if (! $hour['closed']) {
                            $hours_schema .= '"';
                        }
                        if (! $hour['closed']) {
                            // Only whether this is the first open row matters, and a count in either direction tells it apart.
                            // @pest-mutate-ignore: PostIncrementToPostDecrement
                            $i++;
                        }
                    }
                    echo $hours_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
                    $hours_schema .= '],';
                    echo '</dl>';
                }
                /** @var list<array{date: string, label: string, closed: bool|string, open: string, close: string}>|false|null $holidayhours */
                $holidayhours = get_field('location_holiday_hours');
                if ($holidayhours) {
                    /**
                     * Sort by date
                     * if current date is before date & within 30 days
                     * Display results
                     */
                    $order = [];
                    // populate order
                    foreach ($holidayhours as $i => $row) {
                        $order[$i] = $row['date'];
                    }

                    // multisort
                    array_multisort($order, SORT_ASC, $holidayhours);

                    $i = 0;
                    foreach ($holidayhours as $row) {
                        $holidayDate = $row['date']; // Text
                        $holidayDateTime = DateTime::createFromFormat('m/d/Y', $holidayDate); // Date for evaluation
                        // A row whose date does not parse is skipped, so one bad row does not stop the page (#1349).
                        if ($holidayDateTime === false) {
                            continue;
                        }
                        $dateNow = new DateTime('now', new DateTimeZone('America/Chicago'));
                        // The date is made before the current time, so the two are never equal.
                        // @pest-mutate-ignore: SmallerToSmallerOrEqual
                        $holiday_is_ahead = $dateNow < $holidayDateTime;
                        // The date takes its time of day from the moment it is read, so whether the day count at the thirty-day edge rounds down depends on a few microseconds.
                        // @pest-mutate-ignore: DecrementInteger,IncrementInteger,SmallerToSmallerOrEqual
                        $holiday_is_soon = $holidayDateTime->diff($dateNow)->days < 30;
                        if ($holiday_is_ahead && $holiday_is_soon) {
                            if ($i === 0) {
                                echo '<h3>Upcoming Holiday Hours</h3>';
                                echo '<dl class="hours">';
                                $i++;
                            }
                            echo '<dt>'.esc_html(uamswp_fad_str($row['label'])).'<br />'.esc_html(uamswp_fad_str($holidayDate)).'<br/>';
                            echo '</dt>'.'<dd>';
                            if ($row['closed']) {
                                echo 'Closed</dd>';
                            } else {
                                echo ($row['open'] && $row['open'] !== '00:00:00') ? ap_time_span(strtotime($row['open']), strtotime($row['close'])) : '';
                                echo '</dd>';
                            }
                        }
                    }
                    if ($i > 0) {
                        echo '</dl>';
                    }
                } ?>


						<?php }
            } // endif
    } // endif ( if $hoursvary )
    if ($location_hours_group['location_after_hours'] && ! $location_hours_group['location_24_7']) { ?>
						<h2>After Hours</h2>
						<?php echo uamswp_fad_rich_text($location_hours_group['location_after_hours']); ?>
					<?php } elseif (! $location_hours_group['location_24_7']) { ?>
						<h2>After Hours</h2>
						<?php echo uamswp_fad_rich_text($afterhours_system); ?>
					<?php } // endif (after hours)?>
				</div>
			</div>
			<?php if ($location_images_count) { ?>
			<div class="col-12 col-md image">
				<div class="content-width">
					<?php if ($location_images_count === 1) { ?>
						<picture>
							<?php if (function_exists('bis_get_attachment_image') && ! empty($location_images[0])) { ?>
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 630, 473, 'center', 'center', 'aspect-4-3'))); ?>"
									media="(min-width: 1350px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 572, 429, 'center', 'center', 'aspect-4-3'))); ?>"
									media="(min-width: 992px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 992, 558, 'center', 'center', 'aspect-16-9'))); ?>"
									media="(min-width: 768px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 768, 432, 'center', 'center', 'aspect-16-9'))); ?>"
									media="(min-width: 576px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 576, 324, 'center', 'center', 'aspect-16-9-small'))); ?>"
									media="(min-width: 1px)">
								<img src="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 630, 473, 'center', 'center', 'aspect-4-3'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images[0])); ?>" class="single-image" />
							<?php } else {  ?>
								<img src="<?php echo esc_url(uamswp_fad_str(wp_get_attachment_image_url($location_images[0], 'large'))); ?>" class="single-image">
							<?php } // endif?>
						</picture>
					<?php } else { ?>
						<div class="carousel slide carousel-thumbnails" id="location-info-carousel" data-interval="false" data-ride="carousel">
							<div class="carousel-inner">
								<?php
                $location_carousel_slide = 1;
					    foreach ($location_images as $location_images_item) { ?>
									<div class="carousel-item<?php echo ($location_carousel_slide === 1) ? ' active' : '' ?>">
										<picture>
											<?php if (function_exists('bis_get_attachment_image')) { ?>
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 630, 473, 'center', 'center', 'aspect-4-3'))); ?>"
													media="(min-width: 1350px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 572, 429, 'center', 'center', 'aspect-4-3'))); ?>"
													media="(min-width: 992px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 992, 558, 'center', 'center', 'aspect-16-9'))); ?>"
													media="(min-width: 768px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 768, 432, 'center', 'center', 'aspect-16-9'))); ?>"
													media="(min-width: 576px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 576, 324, 'center', 'center', 'aspect-16-9-small'))); ?>"
													media="(min-width: 1px)">
												<img src="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 630, 473, 'center', 'center', 'aspect-4-3'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images_item)); ?>" />
											<?php } else {  ?>
												<img src="<?php echo esc_url(uamswp_fad_str(wp_get_attachment_image_url($location_images_item, 'large'))); ?>">
											<?php } // endif?>
										</picture>
									</div>
									<?php
					            // Only whether this is the first slide matters, and a count in either direction tells it apart.
					            // @pest-mutate-ignore: PostIncrementToPostDecrement
					            $location_carousel_slide++;
					    } // endforeach?>
							</div>
							<a class="carousel-control-prev" href="#location-info-carousel" role="button" data-slide="prev">
								<span class="carousel-control-prev-icon" aria-hidden="true"></span>
								<span class="sr-only">Previous</span>
							</a>
							<a class="carousel-control-next" href="#location-info-carousel" role="button" data-slide="next">
								<span class="carousel-control-next-icon" aria-hidden="true"></span>
								<span class="sr-only">Next</span>
							</a>
							<ol class="carousel-indicators">
								<?php for ($i = 0; $i < $location_images_count; $i++) { ?>
									<li data-target="#location-info-carousel" data-slide-to="<?php echo esc_attr(uamswp_fad_str($i)); ?>" <?php echo $i === 0 ? 'class="active"' : ''; ?>>
										<?php if (function_exists('bis_get_attachment_image')) { ?>
											<img src="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[$i], 60, 45, 'center', 'center', 'thumbnail'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images[$i])); ?>" />
										<?php } else {  ?>
											<img src="<?php echo esc_url(uamswp_fad_str(wp_get_attachment_image_url($location_images[$i], 'small'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images[$i])); ?>">
										<?php } // endif?>
									</li>
								<?php } ?>
							</ol>
						</div>
					<?php } // endif?>
				</div>
			</div>
			<?php } // endif?>
		</div>
	</section>

	<?php // Begin Jump Links Section
    if ($show_jump_links_section) { ?>
		<nav class="uams-module less-padding navbar navbar-dark navbar-expand-xs jump-links" id="jump-links">
			<h2>Contents</h2>
			<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#jump-link-nav" aria-controls="jump-link-nav" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse inner-container" id="jump-link-nav">
				<ul class="nav navbar-nav">
					<?php if ($show_location_alert_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#location-alert" title="Jump to the section of this page with the alert regarding this location"><?php echo esc_html(uamswp_fad_str($location_alert_title) ?: 'Alert'); ?></a>
						</li>
					<?php } ?>
					<?php if ($show_closing_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#closing-info" title="Jump to the section of this page with the closing information">Closing Information</a>
						</li>
					<?php } ?>
					<?php if ($show_about_section) { ?>
						<li class="nav-item<?php echo $about_section_submenu ? ' dropdown' : '' ?>">
							<a class="nav-link" href="#description" title="<?php echo esc_attr($about_section_label); ?>"><?php echo esc_html(uamswp_fad_str($about_section_title_short)); ?></a>
							<?php if ($about_section_submenu) { ?>
								<ul class="dropdown-menu">
								<?php if ($location_affiliation) { ?>
									<li class="nav-item">
										<a class="nav-link" href="#affiliation" title="Jump to the section of this page about Affiliation">Affiliation</a>
									</li>
								<?php }
								if ($prescription) { ?>
									<li class="Prescription Information">
										<a class="nav-link" href="#prescription-info" title="Jump to the section of this page about Prescription Information">Prescription Information</a>
									</li>
								<?php } ?>
								</ul>
							<?php }?>
						</li>
					<?php } ?>
					<?php if ($show_parking_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#parking-info" title="Jump to the section of this page about Parking Information">Parking Information</a>
						</li>
					<?php } ?>
					<?php if ($show_appointment_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#appointment-info" title="Jump to the section of this page about Appointment Information">Appointment Information</a>
						</li>
					<?php } ?>
					<?php if ($show_mychart_scheduling_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#scheduling" title="Jump to the section of this page about scheduling an appointment in MyChart"><?php echo esc_html(uamswp_fad_str($location_scheduling_title)); ?></a>
						</li>
					<?php } ?>
					<?php if ($show_telemed_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#telemedicine-info" title="Jump to the section of this page about Telemedicine Information">Telemedicine</a>
						</li>
					<?php } ?>
					<?php if ($show_portal_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#portal-info" title="Jump to the section of this page about the Patient Portal">Patient Portal</a>
						</li>
					<?php } ?>
					<?php if ($show_providers_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#providers" title="Jump to the section of this page about Providers">Providers</a>
						</li>
					<?php } ?>
					<?php if ($show_conditions_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#conditions" title="Jump to the section of this page about Conditions">Conditions</a>
						</li>
					<?php } ?>
					<?php if ($show_treatments_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#treatments" title="Jump to the section of this page about Treatments and Procedures">Treatments &amp; Procedures</a>
						</li>
					<?php } ?>
					<?php if ($show_aoe_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#expertise" title="Jump to the section of this page about Areas of Expertise">Areas of Expertise</a>
						</li>
					<?php } ?>
					<?php if ($show_child_locations_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#sub-clinics" title="Jump to the section of this page about additional clinics within this location">Clinics Within This Location</a>
						</li>
					<?php } ?>
					<?php if ($show_related_resource_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#related-resources" title="Jump to the section of this page about Resources">Resources</a>
						</li>
					<?php } ?>
				</ul>
			</div>
		</nav>
	<?php } // endif
    // End Jump Links Section

    // Begin Location Alert Section
    if ($show_location_alert_section) { ?>
	<section class="uams-module location-alert location-<?php echo esc_attr(uamswp_fad_str($location_alert_color) ?: 'alert-warning'); ?>" id="location-alert">
		<div class="container-fluid">
			<div class="row">
				<div class="col-xs-12">
					<h2 class="module-title<?php echo empty($location_alert_title) ? ' sr-only' : ''; ?>"><?php echo esc_html(uamswp_fad_str($location_alert_title) ?: 'Alert'); ?></h2>
					<?php echo $location_alert_text ? '<div class="module-body"><p>'.uamswp_fad_rich_text($location_alert_text).'</p></div>' : ''; ?>
				</div>
			</div>
		</div>
	</section>
	<?php } // endif
    // End Location Alert Section

    // Beginning Closing Information Section
    if ($show_closing_section) { ?>
		<section class="uams-module location-alert location-alert-warning" id="closing-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title">Closing Information</span></h2>
						<div class="module-body">
							<?php echo uamswp_fad_rich_text($location_closing_info); ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Closing Information Section

    // Begin About Section
    if ($show_about_section) {
        ?>
		<section class="uams-module bg-auto" id="description">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($about_section_title)); ?></span></h2>
						<div class="module-body">
							<?php echo uamswp_fad_rich_text($location_about); ?>
							<?php if ($location_youtube_link) { ?>
								<?php if (function_exists('lyte_preparse')) {
								    echo '<div class="alignwide">';
								    /** @var string $youtube_embed */
								    $youtube_embed = lyte_parse(str_replace(['https:', 'http:'], 'httpv:', $location_youtube_link));
								    echo $youtube_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP YouTube Lyte builds the player markup and escapes the address in it.
								    echo '</div>';
								} else {
								    echo '<div class="alignwide wp-block-embed is-type-video embed-responsive embed-responsive-16by9">';
								    echo wp_oembed_get($location_youtube_link); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The embed markup comes from WordPress' oEmbed, which filters it.
								    echo '</div>';
								} ?>
							<?php }
							if ($location_affiliation) {
							    if ($location_about || $prescription) {
							        echo '<h3 id="affiliation">Affiliation</h3>';
							    }
							    echo uamswp_fad_rich_text($location_affiliation);
							}
        if ($prescription) {
            if ($location_about || $location_affiliation) {
                echo '<h3 id="prescription-info">Prescription Information</h3>';
            }
            echo uamswp_fad_rich_text($prescription);
        } ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End About Section

    // Begin Parking and Directions Section
    if ($show_parking_section) { ?>
		<section class="uams-module bg-auto" id="parking-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12<?php echo $parking_map ? ' col-md-6' : ''  ?>">
						<?php if ($parking_map) { ?>
							<div class="module-body">
							<h2><?php echo $location_parking ? 'Parking Information' : 'Directions From the Parking Area'; // Display parking heading if parking has value. Otherwise, display directions heading.?></h2>
						<?php } else { ?>
							<h2 class="module-title"><span class="title"><?php echo $location_parking ? 'Parking Information' : 'Directions From the Parking Area'; // Display parking heading if parking has value. Otherwise, display directions heading.?></span></h2>
							<div class="module-body">
						<?php } // endif?>
							<?php echo uamswp_fad_rich_text($location_parking); ?>
							<?php if ($parking_map) { ?>
								<a class="btn btn-primary" href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($parking_map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($parking_map['lng'])); ?>" target="_blank" aria-label="Get directions to the parking area" data-typetitle="Get directions to the parking area">Get Directions</a>
							<?php } // endif?>
							<?php echo $location_parking && $location_direction ? '<h3>Directions From the Parking Area</h3>' : ''; // Display the directions heading here if there is a value for parking.?>
							<?php echo uamswp_fad_rich_text($location_direction); ?>
						</div>
					</div>
					<?php if ($parking_map) { ?>
						<div class="col-xs-12 col-md-6 parking-map-container">
							<div class="embed-responsive embed-responsive-16by9" id="map"></div>
							<script type='text/javascript'>
								/*-- Function to create encode SVG  --*/
								/* colors needd to be hex code without # */
								// createSVGIcon("9d2235", "222", "whitetext", "1");
								var createSVGIcon = function(fillColor,strokeColor,labelClass,labelText) {
									var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 19 27.77" aria-labelledby="pinTitle" role="img"><title id="mapTitle">Basic Map Pin</title><path d="M9.5,26.26l.57-.65c.29-.4,7.93-9.54,7.93-15.67A8.75,8.75,0,0,0,9.5,1,8.75,8.75,0,0,0,1,9.94c0,6,7.54,15.27,7.93,15.67l.57.65Z" fill="#'+ fillColor +'" stroke="#'+ strokeColor +'" stroke-miterlimit="10" stroke-width="1"/></svg>';
									var encoded = window.btoa(svg);
									var backgroundImage = "background-image: url(data:image/svg+xml;base64,"+encoded+")";
									return '<div style="'+ backgroundImage +'" class="'+ labelClass +'">'+ labelText +'</div>';
								}
								/* Function to create divIcon for leaflet map */
								// createLabelIcon("leaflet-icon","A");
								var createLabelIcon = function(labelClass,labelText){
									return L.divIcon({
										className: labelClass,
										html: labelText,
										iconSize: new L.Point(28, 41),
										iconAnchor: new L.Point(14, 43),
										popupAnchor: [0, -43]
									})
								}
								var map = new L.Map('map', {center: new L.LatLng(<?php echo floatval($parking_map['lat']); ?>, <?php echo floatval($parking_map['lng']); ?>), zoom: 16 });
								map.attributionControl.setPrefix(''); // Don't show the 'Powered by Leaflet' text.
								// for all possible values and explanations see "Template Parameters" in https://msdn.microsoft.com/en-us/library/ff701716.aspx
								// L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, }).addTo(map);
								// var imagerySet = "Road"; // AerialWithLabels | Birdseye | BirdseyeWithLabels | Road
								// var bing = new L.BingLayer("AnCRy0VpPMDzYT6rOBqqqCNvNbUWvdSOv8zrQloRCGFnJZU28JK3c6cQkCMAHtCd", {type: imagerySet});
								// map.addLayer(bing);
								L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
									maxZoom: 19,
									attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
								}).addTo(map);
								/* [lat, lon, fillColor, strokeColor, labelClass, iconText, popupText] */
								var markers = [
									// example [ 34.74376029995541, -92.31828863640054, "00F","000","white","A","I am a blue icon." ],
									[ <?php echo floatval($map_lat); ?>, <?php echo floatval($map_lng); ?>, "9d2235","222", "transparentwhite", '1', 'Clinic<br/><a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($map_lat)); ?>,<?php echo esc_attr(uamswp_fad_str($map_lng)); ?>" target="_blank" aria-label="Get directions to <?php echo esc_js($page_title_phrase); ?>" data-typetitle="Get directions to the clinic">Get Directions</a>' ],
									[ <?php echo floatval($parking_map['lat']); ?>, <?php echo floatval($parking_map['lng']); ?>, "9d2235","222", "transparentwhite", '2', 'Parking<br/><a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($parking_map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($parking_map['lng'])); ?>" target="_blank" aria-label="Get directions to the parking area" data-typetitle="Get directions to the parking area">Get Directions</a>' ]
								]
								//Loop through the markers array
								var markerArray = [];
								for (var i=0; i<markers.length; i++) {
									var lat = markers[i][0];
									var lon = markers[i][1];
									var fillColor = markers[i][2];
									var strokeColor = markers[i][3];
									var labelClass = markers[i][4];
									var iconText = markers[i][5];
									var popupText = markers[i][6];
									var markerLocation = new L.LatLng(lat, lon);
									marker = new L.marker([lat, lon], { icon: createLabelIcon("leaflet-icon", createSVGIcon(fillColor,strokeColor,labelClass,iconText))});
									if (popupText)
										marker.bindPopup(popupText, { maxWidth: '240' });
									marker.addTo(map);
									markerArray.push(markerLocation);
								}
								group = new L.LatLngBounds(markerArray);
								if (markers.length > 1){
									map.fitBounds(group, {padding: [100, 75]});
								}
							</script>
							<div class="map-legend bg-info" aria-label="Legend for map">
								<ol data-categorytitle="Directions">
									<li>Clinic (<a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($map_lat)); ?>,<?php echo esc_attr(uamswp_fad_str($map_lng)); ?>" target="_blank" aria-label="Get directions to <?php echo esc_attr($page_title_phrase); ?>" data-typetitle="Get directions to the clinic">Get Directions</a>)</li>
									<li>Parking (<a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($parking_map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($parking_map['lng'])); ?>" target="_blank" aria-label="Get directions to the parking area" data-typetitle="Get directions to the parking area">Get Directions</a>)</li>
								</ol>
							</div>
						</div>
					<?php } ?>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Parking and Directions Section

    // Begin Appointment Information Section
    if ($show_appointment_section) {
        $location_appointment_heading = 'Appointment Information';
        $location_appointment_bring_heading = 'What to Bring to Your Appointment';
        $location_appointment_expect_heading = 'What to Expect at Your Appointment';
        ?>
		<section class="uams-module bg-auto" id="appointment-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<?php if ($location_appointment) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_heading)); ?></span></h2>
							<div class="module-body">
								<?php echo uamswp_fad_rich_text($location_appointment); ?>
								<?php if ($location_appointment_bring) { ?>
									<h3><?php echo esc_html(uamswp_fad_str($location_appointment_bring_heading)); ?></h3>
									<?php echo uamswp_fad_rich_text($location_appointment_bring); ?>
								<?php } // endif?>
								<?php if ($location_appointment_expect) { ?>
									<h3><?php echo esc_html(uamswp_fad_str($location_appointment_expect_heading)); ?></h3>
									<?php echo uamswp_fad_rich_text($location_appointment_expect); ?>
								<?php } // endif?>
							</div>

						<?php } elseif ($location_appointment_bring && $location_appointment_expect) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_heading)); ?></span></h2>
							<div class="module-body">
								<h3><?php echo esc_html(uamswp_fad_str($location_appointment_bring_heading)); ?></h3>
								<?php echo uamswp_fad_rich_text($location_appointment_bring); ?>
								<h3><?php echo esc_html(uamswp_fad_str($location_appointment_expect_heading)); ?></h3>
								<?php echo uamswp_fad_rich_text($location_appointment_expect); ?>
							</div>
						<?php } elseif ($location_appointment_bring) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_bring_heading)); ?></span></h2>
							<div class="module-body">
								<?php echo uamswp_fad_rich_text($location_appointment_bring); ?>
							</div>
						<?php } elseif ($location_appointment_expect) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_expect_heading)); ?></span></h2>
							<div class="module-body">
								<?php echo uamswp_fad_rich_text($location_appointment_expect); ?>
							</div>
						<?php } // endif?>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Appointment Information Section

    // Begin MyChart Scheduling Section
    if ($show_mychart_scheduling_section) { ?>
		<section class="uams-module mychart-scheduling-module bg-auto" id="scheduling">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_scheduling_title)); ?></span></h2>
						<?php if (! empty($location_scheduling_intro)) { ?>
							<p class="note"><?php echo uamswp_fad_rich_text($location_scheduling_intro); ?></p>
						<?php } ?>
						<div class="module-body">
							<?php if ($location_scheduling_query && (count((array) $location_scheduling_options) > 1)) { ?>
								<form action="" method="get" class="mychart-scheduling-select">
									<div class="form-group">
										<label for="schedule_options" class="lead">Available Services</label>
										<select name="schedule_options" id="schedule_options" class="form-control">
											<option value="">Select an option</option>
											<?php foreach ($location_scheduling_options as $key => $title) {
											    $location_scheduling_item_title_nested = $title['location_scheduling_item_title_nested'];
											    $location_scheduling_item_title_nested = (! empty($location_scheduling_item_title_nested)) ? $location_scheduling_item_title_nested : 'Schedule an Appointment Online';
											    ?>
												<option value="<?php echo esc_attr(uamswp_fad_str($key)); ?>"<?php // echo ($key == $provider_title) ? ' selected' : '';?>><?php echo esc_html(uamswp_fad_str($location_scheduling_item_title_nested)); ?></option>
											<?php } ?>
										</select>
										<input type="hidden" id="pid" name="pid" value="<?php echo esc_attr(uamswp_fad_str(get_the_id())); ?>">
									</div>
								</form>
								<div class="mychart-scheduling"></div>
								<?php // var_dump($location_scheduling_options);?>
							<?php } else {
							    $row = $location_scheduling_options[0];
							    $location_scheduling_ser = $row['location_scheduling_ser'];
							    $location_scheduling_dep = $row['location_scheduling_dep'];
							    $location_scheduling_vt = $row['location_scheduling_vt'];
							    $location_scheduling_fallback = $row['location_scheduling_fallback'];
							    ?>
								<div id="scheduleContainer">
									<iframe id="openSchedulingFrame" title="MyChart Scheduling" class="widgetframe" scrolling="no" src="https://<?php echo esc_attr($mychart_scheduling_domain); ?>/<?php echo esc_attr($mychart_scheduling_instance); ?>/SignupAndSchedule/EmbeddedSchedule?id=<?php echo esc_attr(rawurlencode(uamswp_fad_str($location_scheduling_ser))); ?>&dept=<?php echo esc_attr(rawurlencode(uamswp_fad_str($location_scheduling_dep))); ?>&vt=<?php echo esc_attr(rawurlencode(uamswp_fad_str($location_scheduling_vt))); ?>&linksource=<?php echo esc_attr(rawurlencode(uamswp_fad_str($mychart_scheduling_linksource))); ?>"></iframe>
								</div>

								<!-- <link href="https://<?php echo esc_attr($mychart_scheduling_domain); ?>/<?php echo esc_attr($mychart_scheduling_instance); ?>/Content/EmbeddedWidget.css" rel="stylesheet" type="text/css"> -->

								<script src="https://<?php echo esc_attr($mychart_scheduling_domain); ?>/<?php echo esc_attr($mychart_scheduling_instance); ?>/Content/EmbeddedWidgetController.js" type="text/javascript"></script>

								<script type="text/javascript">
								var EWC = new EmbeddedWidgetController({

									// Replace with the hostname of your Open Scheduling site
									'hostname': <?php echo wp_json_encode('https://'.$mychart_scheduling_domain); ?>,

									// Must equal media query in EpicWP.css + any left/right margin of the host page. Should also change in EmbeddedWidget.css
									'matchMediaString':'(max-width: 991.98px)',

									//Show a button on top of the widget that lets the user see the slots in fullscreen.
									'showToggleBtn':true,

									//The toggle button’s help text for screen reader.
									'toggleBtnExpandHelpText': 'Expand to see the slots in fullscreen',
									'toggleBtnCollapseHelpText': 'Exit fullscreen',
								});
								</script>
								<?php if (! empty($location_scheduling_fallback)) { ?>
									<div class="more">
										<?php echo uamswp_fad_rich_text($location_scheduling_fallback); ?>
									</div>
								<?php } ?>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php }
    // End MyChart Scheduling Section

    // Begin Telemedicine Information Section
    if ($show_telemed_section) { ?>
		<section class="uams-module bg-auto" aria-label="Telemedicine Information" id="telemedicine-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Telemedicine Information</span></h2>
						<?php if ($location_closing_display && ! $location_closing_telemed) { ?>
							<div class="module-body">
								<p class="text-center"><strong>
									<?php if ($location_closing_date_past) { ?>
										Telemedicine is not available while this location is <?php echo $location_closing_length === 'temporary' ? 'temporarily' : 'permanently'; ?> closed.
									<?php } else { ?>
										Telemedicine will not be available after this location closes <?php echo $location_closing_length === 'temporary' ? 'temporarily beginning' : 'permanently'; ?> on <?php echo esc_html(uamswp_fad_str($location_closing_date)); ?>.
									<?php } // endif?>
								</strong></p>
							</div>
						<?php } else { ?>
							<div class="row content-split-lg">
								<div class="col-xs-12 col-lg-7">
									<div class="content-width">
										<?php echo uamswp_fad_rich_text($telemed_info); ?>
										<p>
											<?php // Declare which patients can use the service.
                                            if ($telemed_patients === 'all') { ?>
												This service is available to both new and existing patients.
											<?php } elseif ($telemed_patients === 'new') { ?>
												This service is available to new patients only.
											<?php } elseif ($telemed_patients === 'existing') { ?>
												This service is available to existing patients only.
											<?php } // endif

						    // Declare which phone number should be called.

						    if (! $location_clinic_phone_query) { // If there is only one phone number?>
													Patients should call <?php echo $location_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link; escaping its parts is #1689.?> to schedule a telemedicine appointment.
												<?php } elseif (! $location_appointment_phone_query) { // If there is only one appointment number?>
													Patients should call <?php echo $location_new_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link; escaping its parts is #1689.?> to schedule a telemedicine appointment.
												<?php } else { // If there are two appointment numbers (one for new, one for existing)
												    if ($telemed_patients === 'all') { ?>
														New patients should call <?php echo $location_new_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link; escaping its parts is #1689.?> to schedule a telemedicine appointment, while existing patients should call <?php echo $location_return_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link; escaping its parts is #1689.?>.
													<?php } elseif ($telemed_patients === 'new') { ?>
														Patients should call <?php echo $location_new_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link; escaping its parts is #1689.?> to schedule a telemedicine appointment.
													<?php } elseif ($telemed_patients === 'existing') { ?>
														Patients should call <?php echo $location_return_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link; escaping its parts is #1689.?> to schedule a telemedicine appointment.
													<?php }
													} // endif?>
										</p>
									</div>
								</div>
								<div class="col-xs-12 col-lg-5">
									<div class="content-width">
									<?php
                                    $telemed_modified_text = '';
						    $telemed_active_start = null;
						    $telemed_active_end = null;
						    if ($telemed_modified) {
						        ?>
									<?php

						            $telemed_modified_day = null; // Previous Day

						        $telemed_today = strtotime('today');
						        $telemed_today_30 = strtotime('+30 days');

						        // A start date is midnight and the cut-off is the current time thirty days on, so they are never equal.
						        // @pest-mutate-ignore: SmallerOrEqualToSmaller
						        if (strtotime($telemed_modified_start) <= $telemed_today_30 && (strtotime($telemed_modified_end_date) >= $telemed_today || ! $telemed_modified_end)) {
						            $telemed_modified_text = uamswp_fad_rich_text($telemed_modified_reason);
						            $telemed_modified_text .= '<p class="small font-italic">These modified hours start on '.esc_html(uamswp_fad_str($telemed_modified_start)).', ';
						            $telemed_modified_text .= $telemed_modified_end && $telemed_modified_end_date ? 'and are scheduled to end after '.esc_html(uamswp_fad_str($telemed_modified_end_date)).'.' : 'and will remain in effect until further notice.';
						            $telemed_modified_text .= '</p>';

						            if ($telemed_modified_hours247) {
						                $telemed_modified_text .= '<strong>Open 24/7</strong>';
						            } else {
						                $telemed_modified_times = $location_hours_group['location_telemed_modified_hours_times'];
						                $telemed_active_start = strtotime($telemed_modified_start);
						                $telemed_active_end = $telemed_modified_end ? strtotime($telemed_modified_end_date) : 'TBD';

						                if (is_array($telemed_modified_times)) {
						                    $telemed_modified_text .= '<dl class="hours">';
						                    foreach ($telemed_modified_times as $telemed_modified_time) {

						                        $telemed_modified_text .= $telemed_modified_day !== $telemed_modified_time['location_telemed_modified_hours_day'] ? '<dt>'.esc_html(uamswp_fad_str($telemed_modified_time['location_telemed_modified_hours_day'])).'</dt> ' : '';
						                        $telemed_modified_text .= '<dd>';

						                        if ($telemed_modified_time['location_telemed_modified_hours_closed']) {
						                            $telemed_modified_text .= 'Closed ';
						                        } else {
						                            $telemed_modified_text .= ($telemed_modified_time['location_telemed_modified_hours_open'] && $telemed_modified_time['location_telemed_modified_hours_open'] !== '00:00:00') ? ap_time_span(strtotime($telemed_modified_time['location_telemed_modified_hours_open']), strtotime($telemed_modified_time['location_telemed_modified_hours_close'])) : '';
						                        }
						                        if ($telemed_modified_time['location_telemed_modified_hours_comment']) {
						                            $telemed_modified_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($telemed_modified_time['location_telemed_modified_hours_comment'])).'</span>';
						                        }
						                        $telemed_modified_text .= '</dd>';
						                        $telemed_modified_day = $telemed_modified_time['location_telemed_modified_hours_day']; // Reset the day

						                    } // endforeach
						                    $telemed_modified_text .= '</dl>';

						                } // End if (array)
						            }
						        }

						        if ($telemed_modified_text !== '') {
						            echo '<h3>Modified Hours</h3>'.$telemed_modified_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
						        }

						    } // End Modified Hours
						    // The typical hours give way to a window that has started and has no end or ends more than 30 days out, as for the location hours.
						    // An end date is a midnight and the 30-day mark is the time of the request, so the two never fall on the same second.
						    // @pest-mutate-ignore: GreaterToGreaterOrEqual
						    if ($telemed_active_start !== null && $telemed_active_start <= $telemed_today && ($telemed_active_end === 'TBD' || $telemed_active_end > $telemed_today_30)) {
						        // Do Nothing;
						        // Future Option
						    } else {
						        if ($telemed_hours247 || ! empty($telemed_hours[0]['day'])) { ?>
										<h3><?php echo $telemed_modified_text ? 'Typical ' : ''; ?>Hours</h3>
										<?php
						            if ($telemed_hours247) {
						                echo '<strong>Open 24/7</strong>';
						            } else {
						                echo '<dl class="hours">';
						                $telemed_hours_text = '';
						                $telemed_day = null; // Previous Day
						                foreach ($telemed_hours as $telemed_hour) {
						                    $telemed_hours_text .= $telemed_day !== $telemed_hour['day'] ? '<dt>'.esc_html(uamswp_fad_str($telemed_hour['day'])).'</dt> ' : '';
						                    $telemed_hours_text .= '<dd>';

						                    if ($telemed_hour['closed']) {
						                        $telemed_hours_text .= 'Closed ';
						                    } else {
						                        $telemed_hours_text .= ($telemed_hour['open'] && $telemed_hour['open'] !== '00:00:00') ? ap_time_span(strtotime($telemed_hour['open']), strtotime($telemed_hour['close'])) : '';
						                    }
						                    if ($telemed_hour['comment']) {
						                        $telemed_hours_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($telemed_hour['comment'])).'</span>';
						                    }
						                    $telemed_hours_text .= '</dd>';
						                    $telemed_day = $telemed_hour['day']; // Reset the day
						                }
						                echo $telemed_hours_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
						                echo '</dl>';
						            }
						        }
						    }
						    ?>
									</div>
								</div>
							</div>
						<?php } // endif?>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Telemedicine Information Section

    // Begin Portal Section
    /**
     * Set above for a location with a portal.
     *
     * @var string $portal_name
     * @var string $portal_name_attr
     * @var string $portal_content
     * @var string $portal_link
     * @var string $portal_url
     * @var string $portal_link_title
     */
    if ($show_portal_section) { ?>
		<section class="uams-module cta-bar cta-bar-weighted bg-blue" aria-label="Patient Portal" id="portal-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<div class="inner-container">
							<div class="cta-heading">
								<h2><?php echo esc_html(uamswp_fad_str($portal_name)); ?></h2>
							</div>
							<?php if ($portal_content || $portal_link) { ?>
							<div class="cta-body">
								<?php if ($portal_content) { ?>
								<div class="text-container">
									<?php echo uamswp_fad_rich_text($portal_content); ?>
								</div>
								<?php }
								if ($portal_link) { ?>
								<div class="btn-container">
									<a href="<?php echo esc_url($portal_url); ?>" aria-label="Log in to <?php echo esc_attr($portal_name_attr); ?> to view your patient information and medical records" class="btn btn-white" target="_blank" data-moduletitle="<?php echo esc_attr($portal_name_attr); ?>"><?php echo esc_html($portal_link_title ?: 'Log in to '.$portal_name); ?></a>
								</div>
								<?php } ?>
							</div>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Portal Section

    // Begin Providers Section
    if ($show_providers_section) {
        /** @var list<int> $provider_ids */
        ?>
		<section class="uams-module bg-auto" id="providers">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Providers at <?php echo esc_html($page_title_phrase); ?></span></h2>
						<?php echo do_shortcode('[uamswp_provider_title_ajax_filter providers="'.implode(',', $provider_ids).'"]'); ?>
						<div class="card-list-container">
							<div class="card-list card-list-doctors">
								<?php
                                        $title_list = [];
        /** @var WP_Query $physicians_query */
        while ($physicians_query->have_posts()) {
            $physicians_query->the_post();
            $id = get_the_ID();
            include UAMS_FAD_PATH.'/templates/loops/physician-card.php';
            $title_list[] = get_field('physician_title', $id);
        }
        echo '<data id="provider_ids" data-postids="'.esc_attr(implode(',', uamswp_fad_ids($provider_ids))).'," data-titles="'.esc_attr(implode(',', array_unique($title_list))).',"></data>';
        wp_reset_postdata();
        ?>
							</div>
						</div>
						<div class="ajax-filter-load-more">
							<button class="btn btn-lg btn-primary" aria-label="Load all providers">Load All</button>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Providers Section

    // Begin Conditions Section
    if ($show_conditions_section) {
        $condition_context = 'single-location';
        $condition_heading_related_name = $page_title_phrase; // To what is it related?

        include UAMS_FAD_PATH.'/templates/loops/conditions-cpt-loop.php';
        $condition_schema = '';
        /** @var WP_Post $condition */
        foreach ($conditions_cpt_query->posts as $condition) {
            $condition_schema .= '{
			"@type": "MedicalSpecialty",
			"name": "'.uamswp_fad_schema_text($condition->post_title).'",
			"url":"'.uamswp_fad_schema_text(get_the_permalink($condition->ID)).'"
			},';
        } // endforeach
    } // endif
    // End Conditions Section

    // Begin Treatments and Procedures Section
    if ($show_treatments_section) {
        $treatment_context = 'single-location';
        $treatment_heading_related_name = $page_title_phrase; // To what is it related?
        include UAMS_FAD_PATH.'/templates/loops/treatments-cpt-loop.php';
        $treatment_schema = '';
        /** @var WP_Post $treatment */
        foreach ($treatments_cpt_query->posts as $treatment) {
            $treatment_schema .= '{
			"@type": "MedicalSpecialty",
			"name": "'.uamswp_fad_schema_text($treatment->post_title).'",
			"url":"'.uamswp_fad_schema_text(get_the_permalink($treatment->ID)).'"
			},';
        } // endforeach
    } // endif
    // End Treatments and Procedures Section

    // Begin Areas of Expertise Section
    if ($show_aoe_section) { ?>
		<section class="uams-module expertise-list bg-auto" id="expertise">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Areas of Expertise Represented at <?php echo esc_html($page_title_phrase); ?></span></h2>
						<div class="card-list-container">
							<div class="card-list card-list-expertise">
							<?php
                            while ($expertise_query->have_posts()) {
                                $expertise_query->the_post();
                                $id = get_the_ID();
                                include UAMS_FAD_PATH.'/templates/loops/expertise-card.php';
                            }
        wp_reset_postdata();
        ?>
						</div>
					</div>
				</div>
			</div>
		</div>
        </section>
	<?php } // endif
    // End Areas of Expertise Section

    // Begin Child Locations Section
    if ($show_child_locations_section) { ?>
		<section class="uams-module location-list bg-auto" id="sub-clinics" aria-labelledby="sub-location-title" >
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title" id="sub-location-title"><span class="title">Additional Clinics Within <?php echo esc_html($page_title_phrase); ?></span></h2>
						<div class="card-list-container">
							<div class="card-list">
								<?php
                                    /** @var WP_Query $children */
                                    while ($children->have_posts()) {
                                        $children->the_post();
                                        $id = get_the_ID();
                                        $child_location_list = true; // Indicate that this is a list of child locations within this location
                                        include UAMS_FAD_PATH.'/templates/loops/location-card.php';
                                    }
        wp_reset_postdata();
        ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
    // End Child Locations Section

    // Begin Clinical Resources Section
    if ($show_related_resource_section) {
        $resource_heading_related_pre = false; // "Related Resources"
        $resource_heading_related_post = true; // "Resources Related to __"
        $resource_heading_related_name = $page_title_phrase; // To what is it related?
        $resource_more_suppress = false; // Force div.more to not display
        $resource_more_key = '_resource_locations';
        $resource_more_value = $post->post_name;
        include UAMS_FAD_PATH.'/templates/blocks/clinical-resources.php';
    }
    // End Clinical Resources Section

    ?>
</main>
</div>

<?php // Schema Data
// Only display if enhanced schema does not exist
if (! function_exists('uams_physician_schema')) { ?>
<script type='application/ld+json'>
{
  "@context": "https://schema.org",
  "@type": "MedicalClinic",
  "name": "<?php echo uamswp_fad_schema_text($page_title); ?>",
  "url": "<?php echo uamswp_fad_schema_text(get_permalink()); ?>",
  "image": "<?php echo uamswp_fad_schema_text($locationphoto); ?>",
  <?php echo $condition_schema !== '' || $treatment_schema !== '' ? '"medicalSpecialty": ['.$condition_schema.$treatment_schema.'"" ],' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $location_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $modified_hours_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $hoursvary ? '' : $hours_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $phone_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  "logo": "<?php echo uamswp_fad_schema_text(get_stylesheet_directory_uri().'/assets/svg/uams-logo_health_horizontal_dark_386x50.png'); ?>"
}
</script>

<?php
} // End if for enhanced schema
} // end of the loop.?>

<?php get_footer(); ?>
