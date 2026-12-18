<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var bool $hide_medical_ontology
 * @var string|false|null $location_alert_text
 * @var string|false|null $location_alert_title
 * @var bool|null $location_closing
 * @var string $location_closing_date
 * @var bool $location_closing_date_past
 * @var bool $location_closing_display
 * @var string|false|null $location_closing_info
 * @var string|false|null $location_closing_length
 * @var string|false|null $location_closing_telemed
 * @var string $location_reopen_date
 * @var bool $location_reopen_date_past
 * @var string|false|null $location_reopen_known
 * @var bool $location_hides_address
 * @var array<mixed> $location_source_ids
 * @var string $page_title
 * @var ''|WP_Post|null $parent_location
 * @var string $parent_title
 * @var ''|'the ' $parent_title_prepend
 * @var string $parent_url
 * @var string|false|null $prescription
 * @var WP_Query $resource_query
 * @var array<int, int|string>|false|null $resources
 * @var bool|string|null $telemed_query
 */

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
					<?php if (! $location_hides_address) { ?>
					<h2 class="sr-only">Address</h2>
					<p><?php echo esc_html(uamswp_fad_str($location_address_1)); ?><br/>
					<?php echo $location_address_2 ? $location_address_2.'<br/>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part of the address is escaped where it is read above.?>
					<?php echo esc_html(uamswp_fad_str($location_city)); ?>, <?php echo esc_html(uamswp_fad_str($location_state)); ?> <?php echo esc_html(uamswp_fad_str($location_zip)); ?></p>
					<?php } // endif $location_hides_address?>
						<div class="btn-container">
							<div class="inner-container">
								<?php if (! $location_hides_address && isset($map['lat'], $map['lng'])) { ?>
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
						// Schema data: no address for a mobile unit (#1725)
$location_schema = $location_hides_address ? '' : '"address": {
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
