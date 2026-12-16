<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Classes for indicating presence of content
$profile->provider_field_classes = '';
if ($profile->degrees) {
    // The classes are still empty here, so adding to them is the same as setting them.
    // @pest-mutate-ignore: ConcatEqualToEqual
    $profile->provider_field_classes .= ' has-degrees';
}

if ($profile->prefix) {
    $profile->provider_field_classes .= ' has-prefix';
}

if (has_post_thumbnail()) {
    $profile->provider_field_classes .= ' has-image';
    $image_year = (int) get_the_date('Y', uamswp_fad_int(get_post_thumbnail_id()));
    // date() gives the year as digits, which subtract the same without the cast.
    // @pest-mutate-ignore: RemoveIntegerCast
    $profile->image_age = (int) date('Y') - $image_year; // How old the provider image is in years
    $image_age_threshold = 10; // Set the threshold for how old a provider image can be before a new photo is needed
    if ($profile->image_age >= $image_age_threshold) {
        $profile->image_age = $image_age_threshold.'+'; // Cap attribute value at the threshold
    }
}

if ($profile->service_line) {
    $profile->provider_field_classes .= ' has-service-line';
}

if ($profile->npi) {
    $profile->provider_field_classes .= ' has-npi';
}

if ($profile->bio) {
    $profile->provider_field_classes .= ' has-clinical-bio';
}

if ($profile->bio_short) {
    $profile->provider_field_classes .= ' has-short-clinical-bio';
}

if ($profile->video) {
    $profile->provider_field_classes .= ' has-video';
}

// if ($conditions && !empty($conditions)) { $profile->provider_field_classes = $profile->provider_field_classes . ' has-condition'; }
if ($profile->conditions_cpt) {
    $profile->provider_field_classes .= ' has-condition';
}

// if ($treatments && !empty($treatments)) { $profile->provider_field_classes = $profile->provider_field_classes . ' has-treatment'; }
if ($profile->treatments_cpt) {
    $profile->provider_field_classes .= ' has-treatment';
}

if ($profile->location_valid) {
    $profile->provider_field_classes .= ' has-location';
}

if ($profile->affiliation) {
    $profile->provider_field_classes .= ' has-affiliation';
}

if ($profile->expertises) {
    $profile->provider_field_classes .= ' has-expertise';
}

if ($profile->hidden) {
    $profile->provider_field_classes .= ' has-hidden';
}

// Add one instance of a class (' has-academic-appt') if there is a physician_academic_appointment row with a value in either/both of the fields.
// Add one instance of a class (' has-empty-academic-title') if there is an empty academic title field in any of the physician_academic_appointment rows.
// Add one instance of a class (' has-empty-academic-dept') if there is an empty academic department field in any of the physician_academic_appointment rows.
if ($profile->college_affiliation) {
    $profile->provider_field_classes .= ' has-college-affiliation';
}

if ($profile->position) {
    $profile->provider_field_classes .= ' has-position';
}

if ($profile->bio_academic) {
    $profile->provider_field_classes .= ' has-academic-bio';
}

if ($profile->bio_academic_short) {
    $profile->provider_field_classes .= ' has-short-academic-bio';
}

if ($profile->office_location) {
    $profile->provider_field_classes .= ' has-office-location';
}

if ($profile->office_building) {
    $profile->provider_field_classes .= ' has-office-building';
}

// Add one instance of a class (' has-contact-info') if there is a physician_contact_information row with a value in both of the fields.
// Add one instance of a class (' has-empty-contact-info') if there is an empty information field in any of the physician_contact_information rows.
// Add one instance of a class (' has-education') if there is a physician_education row with a value in either education_type or school.
// Add one instance of a class (' has-empty-education-type') if there is an empty education_type field in any of the physician_education rows.
if ($profile->education) {
    $profile->provider_field_classes .= ' has-education';
}

// Add one instance of a class (' has-empty-education-school') if there is an empty school field in any of the physician_education rows.
if ($profile->boards) {
    $profile->provider_field_classes .= ' has-boards';
}

if ($profile->associations) {
    $profile->provider_field_classes .= ' has-associations';
}

if ($profile->bio_research) {
    $profile->provider_field_classes .= ' has-research-bio';
}

if ($profile->research_interests) {
    $profile->provider_field_classes .= ' has-research-interests';
}

if ($profile->research_profile) {
    $profile->provider_field_classes .= ' has-research-profile';
}

if ($profile->pubmed_author_id) {
    $profile->provider_field_classes .= ' has-pubmed-id';
}

// Add one instance of a class (' has-selected-pubs') if there is a physician_select_publications row with a value in either/both of the pubmed_id_pmid and pubmed_information fields.
// Add one instance of a class (' has-empty-selected-pub-id') if there is an empty pubmed_id_pmid field in any of the physician_select_publications rows.
// Add one instance of a class (' has-empty-selected-pub-info') if there is an empty pubmed_information field in any of the physician_select_publications rows.
// Add one instance of a class (' has-awards') if there is a physician_awards row with a value in either/both of the year and title fields.
// Add one instance of a class (' has-empty-selected-pub-id') if there is an empty year field in any of the physician_awards rows.
// Add one instance of a class (' has-empty-selected-pub-info') if there is an empty title field in any of the physician_awards rows.
if ($profile->additional_info) {
    $profile->provider_field_classes .= ' has-additional-info';
}

if ($profile->resident) {
    $profile->provider_field_classes .= ' is-resident';
}

$title_append = ' by '.$profile->short_name;
