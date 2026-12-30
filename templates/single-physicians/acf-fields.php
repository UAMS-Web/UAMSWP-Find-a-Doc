<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// ACF Fields - get_fields
$profile->service_line = get_field('physician_service_line');
$profile->npi = get_field('physician_npi');
$profile->bio_short = get_field('physician_short_clinical_bio');
$profile->video = get_field('physician_youtube_link');
$profile->affiliation = get_field('physician_affiliation');
$profile->hidden = get_field('physician_hidden');

$resident_profile_group = '';
// $resident_hometown_international = '';
// $resident_hometown_city = '';
// $resident_hometown_state = '';
// $resident_hometown_country = '';
// $resident_medical_school = '';
$resident_academic_department = '';
$profile->resident_academic_department_name = '';
$resident_academic_chief = '';
$resident_academic_chief_name = '';
$resident_academic_year = '';
$resident_academic_year_name = '';
$profile->resident_academic_name = '';

if ($profile->resident) {

    $resident_profile_group = get_field('physician_resident_profile_group');

    if ($resident_profile_group) {

        // $resident_hometown_international = $resident_profile_group['physician_resident_hometown_international'];
        // $resident_hometown_city = $resident_profile_group['physician_resident_hometown_city'];
        // $resident_hometown_state = $resident_profile_group['physician_resident_hometown_state'];
        // $resident_hometown_country = $resident_profile_group['physician_resident_hometown_country'];
        // $resident_medical_school = $resident_profile_group['physician_resident_hometown_country'];
        $resident_academic_department = $resident_profile_group['physician_resident_academic_department'];
        $profile->resident_academic_department_name = $resident_academic_department ? uamswp_fad_term_name($resident_academic_department, 'academic_department') : '';
        $resident_academic_chief = $resident_profile_group['physician_resident_academic_chief'];
        $resident_academic_chief_name = $resident_academic_chief ? 'Chief Resident' : '';
        $resident_academic_year = $resident_profile_group['physician_resident_academic_year'];
        $resident_academic_year_name = $resident_academic_year ? uamswp_fad_term_name($resident_academic_year, 'residency_year') : '';
        $profile->resident_academic_name = $resident_academic_chief ? $resident_academic_chief_name : $resident_academic_year_name;

    }

}

$profile->college_affiliation = get_field('physician_academic_college');
$profile->position = get_field('physician_academic_position');
$profile->bio_academic = get_field('physician_academic_bio');
$profile->bio_academic_short = get_field('physician_academic_short_bio');
$profile->office_location = get_field('physician_academic_office');
$profile->office_building = get_field('physician_academic_map');
$profile->bio_research = get_field('physician_research_bio');
$profile->research_interests = get_field('physician_research_interests');
$profile->research_profile = get_field('physician_research_profiles_link');
$profile->additional_info = get_field('physician_additional_info');
$profile->boards = get_field('physician_boards');
$conditions = get_field('physician_conditions');
$profile->conditions_cpt = get_field('physician_conditions_cpt');
$treatments = get_field('physician_treatments');
$profile->treatments_cpt = get_field('physician_treatments_cpt');
$profile->second_opinion = get_field('physician_second_opinion');
$profile->patients = get_field('physician_patient_types');
$profile->refer_req = get_field('physician_referral_required');
$profile->accept_new = get_field('physician_accepting_patients');
$physician_portal = get_field('physician_portal');
$profile->physician_clinical_bio = get_field('physician_clinical_bio');
// $physician_youtube_link = get_field('physician_youtube_link');
$physician_clinical_admin_title = get_field('physician_clinical_admin_title');
$profile->physician_clinical_focus = get_field('physician_clinical_focus');
$physician_awards = get_field('physician_awards');
$physician_additional_info = get_field('physician_additional_info');
$profile->associations = get_field('physician_associations');
$profile->publications = get_field('physician_select_publications');
$profile->pubmed_author_id = get_field('physician_pubmed_author_id');
$profile->pubmed_author_number = get_field('physician_author_number');
$profile->education = get_field('physician_education');
$profile->academic_bio = get_field('physician_academic_bio');
$profile->academic_appointment = get_field('physician_academic_appointment');
$profile->academic_admin_title = get_field('physician_academic_admin_title');
$profile->research_bio = get_field('physician_research_bio');
$profile->research_interests = get_field('physician_research_interests');
$profile->research_profiles_link = get_field('physician_research_profiles_link');
$profile->podcast_name = uamswp_fad_first_podcast_name(get_field('physician_podcast_name'));
