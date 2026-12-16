<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var array<int, mixed>|false|null $academic_admin_title
 * @var array<int, mixed>|false|null $academic_appointment
 * @var string|false|null $academic_bio
 * @var array<int, int|string>|false|null $boards
 * @var array<int, int|string>|false|null $conditions_cpt
 * @var WP_Query $conditions_cpt_query
 * @var array<int, mixed>|false|null $education
 * @var 0|string|false|null $eligible_appt
 * @var bool $expertise_valid
 * @var bool $hide_medical_ontology
 * @var bool $location_valid
 * @var ''|bool $pg_rating_valid
 * @var string|false|null $physician_clinical_bio
 * @var string|false|null $podcast_name
 * @var array<int, mixed>|false|null $publications
 * @var string|false|null $pubmed_author_id
 * @var string|false|null $research_bio
 * @var string|false|null $research_interests
 * @var string|false|null $research_profiles_link
 * @var bool $resident
 * @var WP_Query $resource_query
 * @var array<int, int|string>|false|null $resources
 * @var array<int, int|string>|false|null $treatments_cpt
 * @var WP_Query $treatments_cpt_query
 * @var string|false|null $video
 */

// Set logic for displaying jump links and sections
$jump_link_count_min = 2; // How many links have to exist before displaying the list of jump links?
$jump_link_count = 0;

// Check if Make an Appointment section should be displayed
if ($eligible_appt) {
    $show_appointment_section = true;
    $jump_link_count++;
} else {
    $show_appointment_section = false;
}

// Check if Clinical Bio section should be displayed
if ($physician_clinical_bio || ! empty($video)) {
    $show_clinical_bio_section = true;
} else {
    $show_clinical_bio_section = false;
}

// Check if Academic Background section should be displayed
if ($resident || $academic_bio || $academic_appointment || $academic_admin_title || $education || $boards) {
    $show_academic_section = true;
    $jump_link_count++;
} else {
    $show_academic_section = false;
}

// Check if Podcast section should be displayed
if ($podcast_name) {
    $show_podcast_section = true;
    $jump_link_count++;
} else {
    $show_podcast_section = false;
}

// Check if Clinical Resources section should be displayed
if ($resources && $resource_query->have_posts()) {
    $show_related_resource_section = true;
    $jump_link_count++;
} else {
    $show_related_resource_section = false;
}

// Check if Research section should be displayed
if (! empty($research_bio) || ! empty($research_interests) || ! empty($publications) || $pubmed_author_id || $research_profiles_link) {
    $show_research_section = true;
    $jump_link_count++;
} else {
    $show_research_section = false;
}

// Check if Conditions section should be displayed
if ($conditions_cpt && $conditions_cpt_query->posts && ! $hide_medical_ontology) {
    $show_conditions_section = true;
    $jump_link_count++;
} else {
    $show_conditions_section = false;
}

// Check if Treatments section should be displayed
if ($treatments_cpt && $treatments_cpt_query->posts && ! $hide_medical_ontology) {
    $show_treatments_section = true;
    $jump_link_count++;
} else {
    $show_treatments_section = false;
}

// Check if Areas of Expertise section should be displayed
if ($expertise_valid && ! $hide_medical_ontology) {
    $show_aoe_section = true;
    $jump_link_count++;
} else {
    $show_aoe_section = false;
}

// Check if Locations section should be displayed
if ($location_valid) {
    $show_locations_section = true;
    $jump_link_count++;
} else {
    $show_locations_section = false;
}

// Check if Ratings section should be displayed
if ($pg_rating_valid) {
    $show_ratings_section = true;
    $jump_link_count++;
} else {
    $show_ratings_section = false;
}

// Check if Jump Links section should be displayed
if ($jump_link_count >= $jump_link_count_min) {
    $show_jump_links_section = true;
} else {
    $show_jump_links_section = false;
}
