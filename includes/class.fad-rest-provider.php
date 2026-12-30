<?php

declare(strict_types=1);

// REST API: the Provider payload. Loaded by class.fad-custom-post.php.

// REST API

// Add REST API support to Teams Meta.

function rest_api_provider_meta(): void
{

    register_rest_field(
        'provider',
        'provider_meta',
        [
            'get_callback' => 'get_provider_meta',
            'update_callback' => null,
            'schema' => null,
        ]
    );
    register_rest_field(
        'location',
        'location_meta',
        [
            'get_callback' => 'get_location_meta',
            'update_callback' => null,
            'schema' => null,
        ]
    );
    register_rest_field(
        'expertise',
        'expertise_meta',
        [
            'get_callback' => 'get_expertise_meta',
            'update_callback' => null,
            'schema' => null,
        ]
    );
    register_rest_field(
        'condition',
        'condition_meta',
        [
            'get_callback' => 'get_condition_meta',
            'update_callback' => null,
            'schema' => null,
        ]
    );
    register_rest_field(
        'treatment',
        'treatment_meta',
        [
            'get_callback' => 'get_treatment_meta',
            'update_callback' => null,
            'schema' => null,
        ]
    );
    register_rest_field(
        'clinical-resource',
        'resource_meta',
        [
            'get_callback' => 'get_resource_meta',
            'update_callback' => null,
            'schema' => null,
        ]
    );

}

// Providers API

/**
 * @param  array{id: int}&array<string, mixed>  $object
 * @return mixed
 */
function get_provider_meta($object)
{

    $postId = $object['id'];
    // Provider
    $data['physician_first_name'] = get_field('physician_first_name', $postId);
    $data['physician_middle_name'] = get_field('physician_middle_name', $postId);
    $data['physician_last_name'] = get_field('physician_last_name', $postId);
    $degrees = get_field('physician_degree', $postId);
    $degree_list = '';

    if ($degrees) {

        foreach (uamswp_fad_arr($degrees) as $degree) {

            $degree_name = get_term(uamswp_fad_int($degree), 'degree');
            $degree_list .= $degree_list !== '' ? ', ' : '';
            $degree_list .= uamswp_fad_str(($degree_name->name ?? ''));

        } // endforeach

    }

    $full_name = uamswp_fad_str(get_field('physician_first_name', $postId)).' '.(uamswp_fad_str(get_field('physician_middle_name', $postId)) ? uamswp_fad_str(get_field('physician_middle_name', $postId)).' ' : '').uamswp_fad_str(get_field('physician_last_name', $postId)).(uamswp_fad_str(get_field('physician_pedigree', $postId)) ? '&nbsp;'.uamswp_fad_str(get_field('physician_pedigree', $postId)) : '').($degree_list ? ', '.$degree_list : '');

    // Get resident values

    $provider_resident = uamswp_provider_is_resident($postId);
    $provider_resident_title_name = 'Resident Physician';

    // Get clinical specialty and occupation title values

    // Eliminate PHP errors

    // These initializers are overwritten before use or never read.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $provider_occupation_title = '';

    if ($provider_resident) {

        // Clinical Occupation Title

        $provider_occupation_title = $provider_resident_title_name;

    } else {

        // Clinical Specialty

        $provider_specialty = get_field('physician_title', $postId);

        // Clinical Occupation Title

        if ($provider_specialty) {

            $provider_specialty_term = get_term(uamswp_fad_int($provider_specialty), 'clinical_title');

            if (is_object($provider_specialty_term)) {

                // Get term name

                $provider_specialty_name = ($provider_specialty_term->name ?? '');

                // Get occupational title field from term

                $provider_occupation_title = get_field('clinical_specialization_title', $provider_specialty_term);

                // Set occupational title from term name as a fallback

                if (! $provider_occupation_title) {

                    $provider_occupation_title = $provider_specialty_name;

                }

            }

        }

    }

    $provider_service_line = get_field('physician_service_line', $postId);
    $resident_profile_group = get_field('physician_resident_profile_group', $postId);
    $resident_academic_department = uamswp_fad_arr($resident_profile_group)['physician_resident_academic_department'];
    $resident_academic_department_term = get_term(uamswp_fad_int($resident_academic_department), 'academic_department');
    $resident_academic_department_name = $resident_academic_department_term && ! is_wp_error($resident_academic_department_term) ? $resident_academic_department_term->name : '';
    $resident_academic_chief = uamswp_fad_arr($resident_profile_group)['physician_resident_academic_chief'];
    // The fallback is never selected by the subsequent chief-name guard.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $resident_academic_chief_name = $resident_academic_chief ? 'Chief Resident' : '';
    $resident_academic_year = uamswp_fad_arr($resident_profile_group)['physician_resident_academic_year'];
    $resident_academic_year_term = get_term(uamswp_fad_int($resident_academic_year), 'residency_year');
    $resident_academic_year_name = $resident_academic_year_term && ! is_wp_error($resident_academic_year_term) ? $resident_academic_year_term->name : '';

    $resident_academic_name = $resident_academic_chief ? $resident_academic_chief_name : $resident_academic_year_name;
    $data['physician_full_name'] = $full_name;
    // Physician Data
    $data['physician_title'] = $provider_occupation_title; // (get_field( 'physician_title', $postId ) ? get_term( get_field( 'physician_title', $postId ), 'clinical_title' )->name : '');
    $data['physician_service_line'] = $provider_service_line ? (get_term(uamswp_fad_int($provider_service_line), 'service_line')->name ?? '') : '';
    $data['physician_clinical_bio'] = get_field('physician_clinical_bio', $postId);
    $data['physician_short_clinical_bio'] = get_field('physician_short_clinical_bio', $postId) ?: wp_trim_words(uamswp_fad_str(get_field('physician_clinical_bio', $postId)), 30, ' &hellip;');
    $data['physician_gender'] = get_field('physician_gender', $postId);
    $data['physician_accepting_new_patients'] = get_post_meta(uamswp_fad_int($postId), 'physician_accepting_patients', true);
    $data['physician_second_opinion'] = get_field('physician_second_opinion', $postId);
    $patients = get_field('physician_patient_types', $postId);
    $patient_list = '';

    if ($patients) {

        foreach (uamswp_fad_arr($patients) as $patient) {

            $patient_name = get_term(uamswp_fad_int($patient), 'patient_type');
            $patient_list .= $patient_list !== '' ? ', ' : '';
            $patient_list .= uamswp_fad_str(($patient_name->name ?? ''));

        } // endforeach

    }

    $data['physician_patient_types'] = $patient_list;
    $data['physician_npi'] = get_field('physician_npi', $postId);
    $data['physician_youtube_link'] = get_field('physician_youtube_link', $postId);
    $data['physician_hidden'] = get_field('physician_hidden', $postId);
    $podcast_name = uamswp_fad_first_podcast_name(get_field('physician_podcast_name', $postId));
    $data['provider_podcast'] = '<script type="text/javascript" src="https://radiomd.com/widget/easyXDM.js">
			</script>
			<script type="text/javascript">
				radiomd_embedded_filtered_doctor("uams","radiomd-embedded-filtered-doctor",303,1837,"'.esc_js($podcast_name).'");
			</script>
			<style type="text/css">
				#radiomd-embedded-filtered-tag iframe {
				width: 100%;
				border: none;
			}
			</style>
			<div class="content-width mt-8" id="radiomd-embedded-filtered-tag"></div>';
    $languages = get_field('physician_languages', $postId);
    $language_list = '';

    if ($languages) {

        foreach (uamswp_fad_arr($languages) as $language) {

            $language_name = get_term(uamswp_fad_int($language), 'language');
            $language_list .= $language_list !== '' ? ', ' : '';
            $language_list .= uamswp_fad_str(($language_name->name ?? ''));

        } // endforeach

    }

    $data['physician_languages'] = $language_list;
    $data['physician_eligible_appointments'] = $provider_resident ? 0 : get_field('physician_eligible_appointments', $postId);
    $data['physician_thumbnail'] = image_sizer(get_post_thumbnail_id(uamswp_fad_int($postId)), 253, 337, 'center', 'center', 'portrait-3-4');
    $data['physician_photo'] = image_sizer(get_post_thumbnail_id(), 778, 1038, 'center', 'center', 'portrait-3-4');
    $data['physician_referral_required'] = get_field('physician_referral_required', $postId);
    $provider_portal = get_field('physician_portal', $postId);
    $portal = get_term(uamswp_fad_int($provider_portal), 'portal');
    $data['physician_portal']['name'] = $portal && ! is_wp_error($portal) ? $portal->name : '';
    $data['physician_portal']['content'] = get_field('portal_content', $portal);
    $data['physician_portal']['url'] = get_field('portal_url', $portal);
    // $data['physician_clinical_admin_title'] = get_field( 'physician_clinical_admin_title', $postId );
    $data['physician_clinical_focus'] = get_field('physician_clinical_focus', $postId);
    // $data['physician_awards'] = get_field( 'physician_awards', $postId );
    // $data['physician_additional_info'] = get_field( 'physician_additional_info', $postId );
    // Academic
    // $data['physician_college_affiliation'] = get_field( 'physician_academic_college', $postId );
    $data['physician_academic_bio'] = get_field('physician_academic_bio', $postId);
    $educations = get_field('physician_education', $postId);

    if (! empty($educations)) {

        $i = 0;

        foreach (uamswp_fad_arr($educations) as $education) {

            $data['physician_education'][$i]['type'] = (get_term(uamswp_fad_int(uamswp_fad_arr($education)['education_type']), 'educationtype')->name ?? '');
            $data['physician_education'][$i]['school'] = (get_term(uamswp_fad_int($education['school']), 'school')->name ?? '');
            // Rows saved before the Degree and Specialty fields existed have neither key, and a value the row's type
            // hides is left out (#1754)
            foreach (['degree', 'specialty'] as $education_detail_name) {
                $data['physician_education'][$i][$education_detail_name] = uamswp_education_field_shown($education_detail_name, $education['education_type'] ?? null) ? ($education[$education_detail_name] ?? '') : '';
            }

            $data['physician_education'][$i]['description'] = $education['description'];
            $i++;

        }

    }

    $academic_appointments = get_field('physician_academic_appointment', $postId);

    if (! empty($academic_appointments)) {

        $i = 0;

        foreach (uamswp_fad_arr($academic_appointments) as $academic_appointment) {

            $data['physician_faculty_appointment'][$i]['department'] = (get_term(uamswp_fad_int($academic_appointment['department']), 'academic_department')->name ?? '');
            $data['physician_faculty_appointment'][$i]['title'] = (get_term(uamswp_fad_int(uamswp_fad_arr($academic_appointment)['academic_title_tax']), 'academic_title')->name ?? '');
            $i++;

        }

    }

    $academic_admin_titles = get_field('physician_academic_admin_title', $postId);

    if (! empty($academic_admin_titles)) {

        $i = 0;

        foreach (uamswp_fad_arr($academic_admin_titles) as $academic_admin_title) {

            $data['physician_academic_admin_role'][$i]['department'] = (get_term(uamswp_fad_int($academic_admin_title['department']), 'academic_department')->name ?? '');
            $data['physician_academic_admin_role'][$i]['title'] = (get_term(uamswp_fad_int(uamswp_fad_arr($academic_admin_title)['academic_admin_title_tax']), 'academic_admin_title')->name ?? '');
            $i++;

        }

    }

    $data['physician_residency_program'] = $provider_resident ? $resident_academic_department_name.', '.$resident_academic_name : '';
    $boards = get_field('physician_boards', $postId);
    $data['physician_boards'] = '';

    if (! empty($boards)) {

        foreach (uamswp_fad_arr($boards) as $board) {

            $board_name = get_term(uamswp_fad_int($board), 'board');
            // Concatenation keeps this accumulator a string.
            // @pest-mutate-ignore: NotEqualToNotIdentical
            $data['physician_boards'] .= $data['physician_boards'] != '' ? ',' : '';
            $data['physician_boards'] .= uamswp_fad_str(($board_name->name ?? ''));

        } // endforeach

    } // endif

    $associations = get_field('physician_associations', $postId);
    $data['physician_associations'] = '';

    if (! empty($associations)) {

        foreach (uamswp_fad_arr($associations) as $association) {

            $association_name = get_term(uamswp_fad_int($association), 'association');
            // Concatenation keeps this accumulator a string.
            // @pest-mutate-ignore: NotEqualToNotIdentical
            $data['physician_associations'] .= $data['physician_associations'] != '' ? ',' : '';
            $data['physician_associations'] .= uamswp_fad_str(($association_name->name ?? ''));

        } // endforeach

    } // endif

    // Locations
    $locations = get_field('physician_locations', $postId);

    foreach (uamswp_fad_arr($locations) as $location) {

        $data['physician_locations'][$location]['link'] = get_permalink(uamswp_fad_int($location));
        $data['physician_locations'][$location]['title'] = get_the_title(uamswp_fad_int($location));
        $data['physician_locations'][$location]['slug'] = get_post_field('post_name', uamswp_fad_int($location));
        // $data['physician_locations'][$location]['location_address_1'] = get_post_meta( $location, 'location_address_1', true );
        // $data['physician_locations'][$location]['location_address_2'] = get_post_meta( $location, 'location_address_2', true );
        // $data['physician_locations'][$location]['location_city'] = get_post_meta( $location, 'location_city', true );
        // $data['physician_locations'][$location]['location_state'] = get_post_meta( $location, 'location_state', true );
        // $data['physician_locations'][$location]['location_zip'] = get_post_meta( $location, 'location_zip', true );
        $data['physician_locations'][$location]['locations_phone_title'] = 'Clinic Phone Number';
        $data['physician_locations'][$location]['location_clinic_phone'] = get_field('location_phone', $location);
        $location_clinic_phone_query = get_field('location_clinic_phone_query', $location); // separate number for (new) appointments?

        if ($location_clinic_phone_query) {

            $location_new_appointments_phone = get_field('location_new_appointments_phone', $location); // phone number for (new) appointments
            $location_appointment_phone_query = get_field('field_location_appointment_phone_query', $location); // separate number for existing appointments?

        } else {

            $location_new_appointments_phone = '';
            $location_appointment_phone_query = '0';

        }

        if ($location_appointment_phone_query) {

            $location_return_appointments_phone = get_field('location_return_appointments_phone', $location); // phone number for existing appointments

        } else {

            $location_return_appointments_phone = '';

        }

        $data['physician_locations'][$location]['location_phone_text'] = 'Appointment Phone Number'.($location_clinic_phone_query ? 's' : '');
        $data['physician_locations'][$location]['location_new_appointments_phone'] = $location_new_appointments_phone;
        $data['physician_locations'][$location]['location_new_appointments_phonetext'] = $location_new_appointments_phone ? 'New Patients' : 'New and Returning Patients';
        $data['physician_locations'][$location]['location_return_appointments_phone'] = $location_return_appointments_phone;
        $data['physician_locations'][$location]['location_return_appointments_phone_text'] = $location_return_appointments_phone ? 'Returning Patients' : '';
        // $data['physician_locations'][$location]['location_fax'] = get_post_meta( $location, 'location_fax', true );
        // $data['physician_locations'][$location]['location_email'] = get_post_meta( $location, 'location_email', true );
        // $data['physician_locations'][$location]['location_web_name'] = get_post_meta( $location, 'location_web_name', true );
        // $data['physician_locations'][$location]['location_url'] = get_post_meta( $location, 'location_url', true );
        $map = get_post_meta(uamswp_fad_int($location), 'location_map', true);
        // A mobile unit's pin and directions are left out (#1725)
        if (is_array($map) && ! uamswp_fad_location_hides_address(uamswp_fad_int($location))) {
            $data['physician_locations'][$location]['location_lat'] = $map['lat'];
            $data['physician_locations'][$location]['location_lng'] = $map['lng'];
            $data['physician_locations'][$location]['location_directions'] = '<a class="btn btn-outline-primary" href="https://www.google.com/maps/dir/Current+Location/'.uamswp_fad_str($map['lat']).','.uamswp_fad_str($map['lng']).'" target="_blank" aria-label="Get Directions to '.get_the_title(uamswp_fad_int($location)).'">Get Directions</a>';
            // $data['physician_locations'][$location]['map_marker'] = '<div class="marker" data-lat="'. $map['lat'] .'" data-lng="'. $map['lng'] .'" data-label="'. $i .'"></div>';
        }

        // $data['location_link'][$location] = get_post_permalink( $location );
        // $data['location_title'] .= get_the_title( $location ) . ',';

    }

    // Conditions
    $conditions_cpt = get_field('physician_conditions_cpt', $postId);
    $condition_list = '';
    $i = 1;

    if ($conditions_cpt) {

        $args = ([
            'post_type' => 'condition',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $conditions_cpt,
        ]);
        $condition_cpt_query = new WP_Query($args);

        if (
            $condition_cpt_query->posts
        ) {

            foreach (uamswp_fad_query_posts($condition_cpt_query) as $condition) {

                $data['physician_conditions'][$condition->ID]['link'] = get_permalink($condition->ID);
                $data['physician_conditions'][$condition->ID]['title'] = $condition->post_title;
                $data['physician_conditions'][$condition->ID]['slug'] = $condition->post_name;
                $condition_list .= $condition->post_title;

                if (count($condition_cpt_query->posts) > $i) {

                    $condition_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['physician_conditions_list'] = $condition_list;
    // Treatments
    $treatments_cpt = get_field('physician_treatments_cpt', $postId);
    $treatment_list = '';
    $i = 1;

    if ($treatments_cpt) {

        $args = ([
            'post_type' => 'treatment',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $treatments_cpt,
        ]);
        $treatment_cpt_query = new WP_Query($args);

        if (
            $treatment_cpt_query->posts
        ) {

            foreach (uamswp_fad_query_posts($treatment_cpt_query) as $treatment) {

                $data['physician_treatments'][$treatment->ID]['link'] = get_permalink($treatment->ID);
                $data['physician_treatments'][$treatment->ID]['title'] = $treatment->post_title;
                $data['physician_treatments'][$treatment->ID]['slug'] = $treatment->post_name;
                $treatment_list .= $treatment->post_title;

                if (count($treatment_cpt_query->posts) > $i) {

                    $treatment_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['physician_treatments_list'] = $treatment_list;
    // Expertise
    $expertises = get_field('physician_expertise', $postId);
    $expertise_list = '';
    $i = 1;

    if ($expertises) {

        $args = ([
            'post_type' => 'expertise',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $expertises,
        ]);
        $expertise_query = new WP_Query($args);

        if (
            $expertise_query->posts
        ) {

            foreach (uamswp_fad_query_posts($expertise_query) as $expertise) {

                $data['physician_expertise'][$expertise->ID]['link'] = get_permalink($expertise->ID);
                $data['physician_expertise'][$expertise->ID]['title'] = $expertise->post_title;
                $data['physician_expertise'][$expertise->ID]['slug'] = $expertise->post_name;
                $expertise_list .= $expertise->post_title;

                if (count($expertise_query->posts) > $i) {

                    $expertise_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['physician_expertise_list'] = $expertise_list;

    // Research

    $data['physician_research_bio'] = get_field('physician_research_bio', $postId);
    $data['physician_research_interests'] = get_field('physician_research_interests', $postId);
    $data['physician_research_profiles_link'] = get_field('physician_research_profiles_link', $postId);
    $publications = get_field('physician_select_publications', $postId);

    if (! empty($publications)) {
        $i = 1;
        foreach (uamswp_fad_arr($publications) as $publication) {

            $data['physician_pubmed'][$i]['information'] = uamswp_fad_arr($publication)['pubmed_information'];
            $i++;

        }
    }

    $data['physician_pubmed_author_id'] = get_field('physician_pubmed_author_id', $postId);
    $pubmed_author_number = get_field('physician_author_number', $postId);
    $data['physician_pubmed_count'] = $pubmed_author_number ?: '3';

    return $data;

}

add_action('rest_api_init', 'rest_api_provider_meta');
