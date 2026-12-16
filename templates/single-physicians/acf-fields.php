<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var bool $resident
 */

// ACF Fields - get_fields
$service_line = get_field('physician_service_line');
$npi = get_field('physician_npi');
$bio_short = get_field('physician_short_clinical_bio');
$video = get_field('physician_youtube_link');
$affiliation = get_field('physician_affiliation');
$hidden = get_field('physician_hidden');

$resident_profile_group = '';
// $resident_hometown_international = '';
// $resident_hometown_city = '';
// $resident_hometown_state = '';
// $resident_hometown_country = '';
// $resident_medical_school = '';
$resident_academic_department = '';
$resident_academic_department_name = '';
$resident_academic_chief = '';
$resident_academic_chief_name = '';
$resident_academic_year = '';
$resident_academic_year_name = '';
$resident_academic_name = '';

if ($resident) {

    $resident_profile_group = get_field('physician_resident_profile_group');

    if ($resident_profile_group) {

        // $resident_hometown_international = $resident_profile_group['physician_resident_hometown_international'];
        // $resident_hometown_city = $resident_profile_group['physician_resident_hometown_city'];
        // $resident_hometown_state = $resident_profile_group['physician_resident_hometown_state'];
        // $resident_hometown_country = $resident_profile_group['physician_resident_hometown_country'];
        // $resident_medical_school = $resident_profile_group['physician_resident_hometown_country'];
        $resident_academic_department = $resident_profile_group['physician_resident_academic_department'];
        $resident_academic_department_name = $resident_academic_department ? uamswp_fad_term_name($resident_academic_department, 'academic_department') : '';
        $resident_academic_chief = $resident_profile_group['physician_resident_academic_chief'];
        $resident_academic_chief_name = $resident_academic_chief ? 'Chief Resident' : '';
        $resident_academic_year = $resident_profile_group['physician_resident_academic_year'];
        $resident_academic_year_name = $resident_academic_year ? uamswp_fad_term_name($resident_academic_year, 'residency_year') : '';
        $resident_academic_name = $resident_academic_chief ? $resident_academic_chief_name : $resident_academic_year_name;

    }

}

$college_affiliation = get_field('physician_academic_college');
$position = get_field('physician_academic_position');
$bio_academic = get_field('physician_academic_bio');
$bio_academic_short = get_field('physician_academic_short_bio');
$office_location = get_field('physician_academic_office');
$office_building = get_field('physician_academic_map');
$bio_research = get_field('physician_research_bio');
$research_interests = get_field('physician_research_interests');
$research_profile = get_field('physician_research_profiles_link');
$additional_info = get_field('physician_additional_info');
$boards = get_field('physician_boards');
$conditions = get_field('physician_conditions');
$conditions_cpt = get_field('physician_conditions_cpt');
$treatments = get_field('physician_treatments');
$treatments_cpt = get_field('physician_treatments_cpt');
$second_opinion = get_field('physician_second_opinion');
$patients = get_field('physician_patient_types');
$refer_req = get_field('physician_referral_required');
$accept_new = get_field('physician_accepting_patients');
$physician_portal = get_field('physician_portal');
$physician_clinical_bio = get_field('physician_clinical_bio');
// $physician_youtube_link = get_field('physician_youtube_link');
$physician_clinical_admin_title = get_field('physician_clinical_admin_title');
$physician_clinical_focus = get_field('physician_clinical_focus');
$physician_awards = get_field('physician_awards');
$physician_additional_info = get_field('physician_additional_info');
$associations = get_field('physician_associations');
$publications = get_field('physician_select_publications');
$pubmed_author_id = get_field('physician_pubmed_author_id');
$pubmed_author_number = get_field('physician_author_number');
$education = get_field('physician_education');
$academic_bio = get_field('physician_academic_bio');
$academic_appointment = get_field('physician_academic_appointment');
$academic_admin_title = get_field('physician_academic_admin_title');
$research_bio = get_field('physician_research_bio');
$research_interests = get_field('physician_research_interests');
$research_profiles_link = get_field('physician_research_profiles_link');
$podcast_name = get_field('physician_podcast_name');
