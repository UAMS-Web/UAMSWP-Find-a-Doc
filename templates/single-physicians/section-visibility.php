<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Set logic for displaying jump links and sections
$jump_link_count_min = 2; // How many links have to exist before displaying the list of jump links?
$jump_link_count = 0;

// Check if Make an Appointment section should be displayed
if ($profile->eligible_appt) {
    $profile->show_appointment_section = true;
    $jump_link_count++;
} else {
    $profile->show_appointment_section = false;
}

// Check if Clinical Bio section should be displayed
if ($profile->physician_clinical_bio || ! empty($profile->video)) {
    $profile->show_clinical_bio_section = true;
} else {
    $profile->show_clinical_bio_section = false;
}

// Check if Academic Background section should be displayed
if ($profile->resident || $profile->academic_bio || $profile->academic_appointment || $profile->academic_admin_title || $profile->education || $profile->boards) {
    $profile->show_academic_section = true;
    $jump_link_count++;
} else {
    $profile->show_academic_section = false;
}

// Check if Podcast section should be displayed
if ($profile->podcast_name) {
    $profile->show_podcast_section = true;
    $jump_link_count++;
} else {
    $profile->show_podcast_section = false;
}

// Check if Clinical Resources section should be displayed
if ($profile->resources && $profile->resource_query->have_posts()) {
    $profile->show_related_resource_section = true;
    $jump_link_count++;
} else {
    $profile->show_related_resource_section = false;
}

// Check if Research section should be displayed
if (! empty($profile->research_bio) || ! empty($profile->research_interests) || ! empty($profile->publications) || $profile->pubmed_author_id || $profile->research_profiles_link) {
    $profile->show_research_section = true;
    $jump_link_count++;
} else {
    $profile->show_research_section = false;
}

// Check if Conditions section should be displayed
if ($profile->conditions_cpt && $profile->conditions_cpt_query->posts && ! $profile->hide_medical_ontology) {
    $profile->show_conditions_section = true;
    $jump_link_count++;
} else {
    $profile->show_conditions_section = false;
}

// Check if Treatments section should be displayed
if ($profile->treatments_cpt && $profile->treatments_cpt_query->posts && ! $profile->hide_medical_ontology) {
    $profile->show_treatments_section = true;
    $jump_link_count++;
} else {
    $profile->show_treatments_section = false;
}

// Check if Areas of Expertise section should be displayed
if ($profile->expertise_valid && ! $profile->hide_medical_ontology) {
    $profile->show_aoe_section = true;
    $jump_link_count++;
} else {
    $profile->show_aoe_section = false;
}

// Check if Locations section should be displayed
if ($profile->location_valid) {
    $profile->show_locations_section = true;
    $jump_link_count++;
} else {
    $profile->show_locations_section = false;
}

// Check if Ratings section should be displayed
if ($profile->pg_rating_valid) {
    $profile->show_ratings_section = true;
    $jump_link_count++;
} else {
    $profile->show_ratings_section = false;
}

// Check if Jump Links section should be displayed
if ($jump_link_count >= $jump_link_count_min) {
    $profile->show_jump_links_section = true;
} else {
    $profile->show_jump_links_section = false;
}
