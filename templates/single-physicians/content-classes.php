<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var string|false|null $additional_info
 * @var array<int, int|string>|false|null $affiliation
 * @var array<int, int|string>|false|null $associations
 * @var string|false|null $bio
 * @var string|false|null $bio_academic
 * @var string|false|null $bio_academic_short
 * @var string|false|null $bio_research
 * @var string|false|null $bio_short
 * @var array<int, int|string>|false|null $boards
 * @var array<int, int|string>|false|null $college_affiliation
 * @var array<int, int|string>|false|null $conditions_cpt
 * @var list<int<min, -1>|int<1, max>|non-falsy-string>|false|null $degrees
 * @var array<int, mixed>|false|null $education
 * @var array<int, int|string>|false|null $expertises
 * @var bool|null $hidden
 * @var bool $location_valid
 * @var float|int|string|false|null $npi
 * @var string|false|null $office_building
 * @var string|false|null $office_location
 * @var array<int, int|string>|false|null $position
 * @var ''|'Dr.' $prefix
 * @var string|false|null $pubmed_author_id
 * @var string|false|null $research_interests
 * @var string|false|null $research_profile
 * @var bool $resident
 * @var int|string|false|null $service_line
 * @var non-falsy-string $short_name
 * @var array<int, int|string>|false|null $treatments_cpt
 * @var string|false|null $video
 */

// Classes for indicating presence of content
$provider_field_classes = '';
if ($degrees) {
    // The classes are still empty here, so adding to them is the same as setting them.
    // @pest-mutate-ignore: ConcatEqualToEqual
    $provider_field_classes .= ' has-degrees';
}

if ($prefix) {
    $provider_field_classes .= ' has-prefix';
}

if (has_post_thumbnail()) {
    $provider_field_classes .= ' has-image';
    $image_year = (int) get_the_date('Y', uamswp_fad_int(get_post_thumbnail_id()));
    // date() gives the year as digits, which subtract the same without the cast.
    // @pest-mutate-ignore: RemoveIntegerCast
    $image_age = (int) date('Y') - $image_year; // How old the provider image is in years
    $image_age_threshold = 10; // Set the threshold for how old a provider image can be before a new photo is needed
    if ($image_age >= $image_age_threshold) {
        $image_age = $image_age_threshold.'+'; // Cap attribute value at the threshold
    }
}

if ($service_line) {
    $provider_field_classes .= ' has-service-line';
}

if ($npi) {
    $provider_field_classes .= ' has-npi';
}

if ($bio) {
    $provider_field_classes .= ' has-clinical-bio';
}

if ($bio_short) {
    $provider_field_classes .= ' has-short-clinical-bio';
}

if ($video) {
    $provider_field_classes .= ' has-video';
}

// if ($conditions && !empty($conditions)) { $provider_field_classes = $provider_field_classes . ' has-condition'; }
if ($conditions_cpt) {
    $provider_field_classes .= ' has-condition';
}

// if ($treatments && !empty($treatments)) { $provider_field_classes = $provider_field_classes . ' has-treatment'; }
if ($treatments_cpt) {
    $provider_field_classes .= ' has-treatment';
}

if ($location_valid) {
    $provider_field_classes .= ' has-location';
}

if ($affiliation) {
    $provider_field_classes .= ' has-affiliation';
}

if ($expertises) {
    $provider_field_classes .= ' has-expertise';
}

if ($hidden) {
    $provider_field_classes .= ' has-hidden';
}

// Add one instance of a class (' has-academic-appt') if there is a physician_academic_appointment row with a value in either/both of the fields.
// Add one instance of a class (' has-empty-academic-title') if there is an empty academic title field in any of the physician_academic_appointment rows.
// Add one instance of a class (' has-empty-academic-dept') if there is an empty academic department field in any of the physician_academic_appointment rows.
if ($college_affiliation) {
    $provider_field_classes .= ' has-college-affiliation';
}

if ($position) {
    $provider_field_classes .= ' has-position';
}

if ($bio_academic) {
    $provider_field_classes .= ' has-academic-bio';
}

if ($bio_academic_short) {
    $provider_field_classes .= ' has-short-academic-bio';
}

if ($office_location) {
    $provider_field_classes .= ' has-office-location';
}

if ($office_building) {
    $provider_field_classes .= ' has-office-building';
}

// Add one instance of a class (' has-contact-info') if there is a physician_contact_information row with a value in both of the fields.
// Add one instance of a class (' has-empty-contact-info') if there is an empty information field in any of the physician_contact_information rows.
// Add one instance of a class (' has-education') if there is a physician_education row with a value in either education_type or school.
// Add one instance of a class (' has-empty-education-type') if there is an empty education_type field in any of the physician_education rows.
if ($education) {
    $provider_field_classes .= ' has-education';
}

// Add one instance of a class (' has-empty-education-school') if there is an empty school field in any of the physician_education rows.
if ($boards) {
    $provider_field_classes .= ' has-boards';
}

if ($associations) {
    $provider_field_classes .= ' has-associations';
}

if ($bio_research) {
    $provider_field_classes .= ' has-research-bio';
}

if ($research_interests) {
    $provider_field_classes .= ' has-research-interests';
}

if ($research_profile) {
    $provider_field_classes .= ' has-research-profile';
}

if ($pubmed_author_id) {
    $provider_field_classes .= ' has-pubmed-id';
}

// Add one instance of a class (' has-selected-pubs') if there is a physician_select_publications row with a value in either/both of the pubmed_id_pmid and pubmed_information fields.
// Add one instance of a class (' has-empty-selected-pub-id') if there is an empty pubmed_id_pmid field in any of the physician_select_publications rows.
// Add one instance of a class (' has-empty-selected-pub-info') if there is an empty pubmed_information field in any of the physician_select_publications rows.
// Add one instance of a class (' has-awards') if there is a physician_awards row with a value in either/both of the year and title fields.
// Add one instance of a class (' has-empty-selected-pub-id') if there is an empty year field in any of the physician_awards rows.
// Add one instance of a class (' has-empty-selected-pub-info') if there is an empty title field in any of the physician_awards rows.
if ($additional_info) {
    $provider_field_classes .= ' has-additional-info';
}

if ($resident) {
    $provider_field_classes .= ' is-resident';
}

$title_append = ' by '.$short_name;
