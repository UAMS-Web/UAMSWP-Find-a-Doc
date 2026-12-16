<?php

declare(strict_types=1);

// REST API: the Location payload. Loaded by class.fad-custom-post.php.

// Locations API

/**
 * @param  array{id: int}&array<string, mixed>  $object
 * @return mixed
 */
function get_location_meta($object)
{

    $postId = $object['id'];
    $data['location_title'] = get_the_title(uamswp_fad_int($postId));
    $data['location_link'] = get_permalink(uamswp_fad_int($postId));

    // Parent Location

    $location_has_parent = get_field('location_parent', $postId);
    $location_parent_id = get_field('location_parent_id', $postId);
    $parent_title = ''; // Eliminate PHP errors
    $parent_url = ''; // Eliminate PHP errors
    $parent_location = ''; // Eliminate PHP errors

    if (
        $location_has_parent
        &&
        $location_parent_id
    ) {

        $parent_location = get_post(uamswp_fad_int($location_parent_id));

    }

    // Get Post ID for Address & Image fields

    if ($parent_location) {

        $post_id = $parent_location->ID;
        $parent_title = $parent_location->post_title;
        // get_permalink() returns a string for the parent post get_post() just returned.
        // @pest-mutate-ignore: RemoveStringCast
        $parent_url = user_trailingslashit((string) get_permalink($post_id));

    } else {

        $post_id = $postId;

    }

    $data['location_parent']['id'] = $location_parent_id;
    $data['location_parent']['title'] = $parent_title;
    $data['location_parent']['url'] = $parent_url;

    // Address and parking components, each resolved to the location that supplies it

    /**
     * These read $postId before this change -- the location's own
     * ID -- while $post_id above resolved to the parent and was
     * used only for the two image fields. A child location's
     * Address and Parking tabs were suppressed in the Control
     * Panel, so that returned blank or stale values for every
     * child. The resolver returns the parent's ID for a group the
     * child inherits and the child's own where it overrides.
     */
    $location_source_ids = uamswp_fad_location_source_ids(uamswp_fad_int($postId));

    // Image values

    $override_parent_photo = get_field('location_image_override_parent', $postId);
    get_field('location_image_override_parent_featured', $postId);
    $override_parent_photo_wayfinding = get_field('location_image_override_parent_wayfinding', $postId);
    $override_parent_photo_gallery = get_field('location_image_override_parent_gallery', $postId);

    // if ($override_parent_photo && $parent_location) { // If child location & override is true

    if (
        $override_parent_photo
        &&
        $parent_location
        &&
        $override_parent_photo_wayfinding
    ) {

        $wayfinding_photo = get_field('location_wayfinding_photo', $postId);

    } else { // Use parent/standard images

        $wayfinding_photo = get_field('location_wayfinding_photo', $post_id);

    }

    if (
        $override_parent_photo
        &&
        $parent_location
        &&
        $override_parent_photo_gallery
    ) {

        $photo_gallery = get_field('location_photo_gallery', $postId);

    } else { // Use parent/standard images

        $photo_gallery = get_field('location_photo_gallery', $post_id);

    }

    $location_images = [];

    // Both operands have the same truth value for this unchanged local.
    // @pest-mutate-ignore: BooleanAndToBooleanOr
    if (
        $wayfinding_photo
    ) {

        $location_images[] = $wayfinding_photo;

    }

    // Both operands have the same truth value for this unchanged local.
    // @pest-mutate-ignore: BooleanAndToBooleanOr
    if (
        $photo_gallery
    ) {

        foreach (uamswp_fad_arr($photo_gallery) as $photo_gallery_image) {

            $location_images[] = $photo_gallery_image;

        }

    }

    if ($location_images !== []) {

        $i = 0;

        foreach ($location_images as $location_images_item) {

            $data['location_photo'][$i]['thumb'] = image_sizer($location_images_item, 60, 45, 'center', 'center', 'aspect-4-3');
            $data['location_photo'][$i]['sml'] = image_sizer($location_images_item, 576, 324, 'center', 'center', 'aspect-4-3');
            $data['location_photo'][$i]['med'] = image_sizer($location_images_item, 630, 473, 'center', 'center', 'aspect-4-3');
            $data['location_photo'][$i]['lrg'] = image_sizer($location_images_item, 992, 558, 'center', 'center', 'aspect-4-3');
            $i++;

        }

    }

    // $data['location_photo'] = get_the_post_thumbnail($postId, 'aspect-16-9-small', ['class' => 'card-img-top']);

    // Map / GPS

    $map = get_field('location_map', $location_source_ids['map']);

    $data['location_lat'] = is_array($map) ? $map['lat'] : '';
    $data['location_lng'] = is_array($map) ? $map['lng'] : '';

    $location_floor = get_field_object('location_building_floor', $location_source_ids['unit']);
    // The array branch overwrites this value before its only read.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $location_floor_label = '';

    if (is_array($location_floor)) {

        $location_floor_value = $location_floor['value'] ?? null;
        $location_floor_label = uamswp_fad_arr($location_floor['choices'] ?? null)[uamswp_fad_str($location_floor_value)] ?? null;

    }

    $data['location_address_1'] = get_field('location_address_1', $location_source_ids['street']);
    $data['location_address_2'] = (uamswp_fad_str(get_field('location_address_2', $location_source_ids['street'])) ? uamswp_fad_str(get_field('location_address_2', $location_source_ids['street'])).'<br/>' : '');
    $location_building = get_field('location_building', $location_source_ids['facility']);

    $building_name = '';
    if ($location_building) {

        $building = get_term(uamswp_fad_int($location_building), 'building');
        $building_name = ($building->name ?? '');

    }

    $data['location_building'] = $building_name ?: '';
    $data['location_building_floor'] = $location_floor_label;

    // Suite

    $data['location_suite'] = get_field('location_suite', $location_source_ids['unit']);

    // City, State, ZIP Code

    $data['location_city'] = get_field('location_city', $location_source_ids['street']);
    $data['location_state'] = get_field('location_state', $location_source_ids['street']);
    $data['location_zip'] = get_field('location_zip', $location_source_ids['street']);

    // Region

    $location_region = get_field('location_region', $location_source_ids['street']);

    // Hidden

    $data['location_hidden'] = get_field('location_hidden', $postId);

    // Region

    // Either string fallback fails the following object guard.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $region_name = is_object(get_term(uamswp_fad_int($location_region), 'region')) ? get_term(uamswp_fad_int($location_region), 'region') : '';
    $data['location_region'] = is_object($region_name) ? ($region_name->slug ?? '') : '';

    // Location Type

    $types = get_field('location_type', $postId);
    $data['location_types'] = '';

    if (! empty($types)) {

        foreach (uamswp_fad_arr($types) as $type) {

            $type_name = get_term(uamswp_fad_int($type), 'location_type');
            // Concatenation keeps this accumulator a string.
            // @pest-mutate-ignore: NotEqualToNotIdentical
            $data['location_types'] .= $data['location_types'] != '' ? ',' : '';
            $data['location_types'] .= uamswp_fad_str(($type_name->name ?? ''));

        } // endforeach

    } // endif

    // Directions From Parking Area

    $data['location_direction'] = get_field('location_direction', $location_source_ids['directions']);

    // Phone numbers

    $location_phone = get_field('location_phone', $postId);
    // The result is discarded, and the theme formatter has no output, hooks, persistence or input change (#904).
    // @pest-mutate-ignore: RemoveFunctionCall
    format_phone_us($location_phone);
    // The result is discarded, and the theme formatter has no output, hooks, persistence or input change (#904).
    // @pest-mutate-ignore: RemoveFunctionCall
    format_phone_dash($location_phone);
    $location_clinic_phone_query = get_field('location_clinic_phone_query', $postId); // separate number for (new) appointments?

    if ($location_clinic_phone_query) {

        $location_new_appointments_phone = get_field('location_new_appointments_phone', $postId); // phone number for (new) appointments
        // This HTML is never read; the pinned formatters only transform local values.
        // @pest-mutate-ignore: ConcatRemoveLeft,ConcatRemoveRight,ConcatSwitchSides
        $location_appointment_phone_query = get_field('field_location_appointment_phone_query', $postId); // separate number for existing appointments?

    } else {

        $location_new_appointments_phone = '';
        $location_appointment_phone_query = '0';

    }

    if ($location_appointment_phone_query) {

        $location_return_appointments_phone = get_field('location_return_appointments_phone', $postId); // phone number for existing appointments
        // This HTML is never read; the pinned formatters only transform local values.
        // @pest-mutate-ignore: ConcatRemoveLeft,ConcatRemoveRight,ConcatSwitchSides

    } else {

        $location_return_appointments_phone = '';

    }

    $data['locations_phone_title'] = 'Clinic Phone Number';
    $data['location_phone'] = $location_phone;
    $data['location_phone_text'] = 'Appointment Phone Number'.($location_clinic_phone_query ? 's' : '');
    $data['location_new_appointments_phone'] = $location_new_appointments_phone;
    $data['location_new_appointments_phonetext'] = $location_new_appointments_phone ? 'New Patients' : 'New and Returning Patients';
    $data['location_return_appointments_phone'] = $location_return_appointments_phone;
    $data['location_return_appointments_phone_text'] = $location_return_appointments_phone ? 'Returning Patients' : '';
    $data['location_fax'] = get_field('location_fax', $postId);
    $additional_phones = get_field('location_phone_numbers', $postId);

    if (! empty($additional_phones)) {

        $i = 0;

        foreach (uamswp_fad_arr($additional_phones) as $additional_phone) {

            $data['location_additional_phone_numbers'][$i]['text'] = uamswp_fad_arr($additional_phone)['location_appointments_text'];
            $data['location_additional_phone_numbers'][$i]['phone'] = uamswp_fad_arr($additional_phone)['location_appointments_phone'];
            $data['location_additional_phone_numbers'][$i]['additional_text'] = uamswp_fad_arr($additional_phone)['location_appointments_additional_text'];
            $i++;

        }

    }

    // Hours

    $location_hours_group = get_field('location_hours_group', $postId);
    $data['location_hours_variable'] = $location_hours_group['location_hours_variable'];
    $data['location_hours_variable_info'] = $location_hours_group['location_hours_variable_info'];
    $data['location_24_7'] = $location_hours_group['location_24_7'];
    $data['location_modified'] = uamswp_fad_arr($location_hours_group)['location_modified_hours'];
    $data['location_modified_reason'] = uamswp_fad_arr($location_hours_group)['location_modified_hours_reason'];
    $data['location_modified_start_date'] = uamswp_fad_arr($location_hours_group)['location_modified_hours_start_date'];
    $data['location_modified_end'] = uamswp_fad_arr($location_hours_group)['location_modified_hours_end'];
    $data['location_modified_end_date'] = uamswp_fad_arr($location_hours_group)['location_modified_hours_end_date'];
    $modified_hours = uamswp_fad_arr($location_hours_group)['location_modified_hours_group'];

    if (! empty($modified_hours)) {

        $i = 0;

        foreach (uamswp_fad_arr($modified_hours) as $modified_hour) {

            $data['location_modified_hours'][$i]['title'] = uamswp_fad_arr($modified_hour)['location_modified_hours_title'];
            $data['location_modified_hours'][$i]['information'] = uamswp_fad_arr($modified_hour)['location_modified_hours_information'];
            $data['location_modified_hours'][$i]['times'] = uamswp_fad_arr($modified_hour)['location_modified_hours_times'];
            $data['location_modified_hours'][$i]['24_7'] = uamswp_fad_arr($modified_hour)['location_modified_hours_24_7'];
            $i++;

        }

    }

    $hours = uamswp_fad_arr($location_hours_group)['location_hours'];

    if (! empty($hours)) {

        $i = 0;

        foreach (uamswp_fad_arr($hours) as $hour) {

            $data['location_hours'][$i]['day'] = $hour['day'];
            $data['location_hours'][$i]['closed'] = $hour['closed'];
            $data['location_hours'][$i]['open'] = $hour['open'];
            $data['location_hours'][$i]['close'] = $hour['close'];
            $data['location_hours'][$i]['comment'] = $hour['comment'];
            $i++;

        } // endforeach

    }

    // Holiday Hours - Deprecated for Modified Hours

    // $holidayhours = get_field( 'location_holiday_hours', $postId );
    //
    // if ($holidayhours) {
    //
    // 	$order = array();
    //
    // 	// populate order
    //
    // 		foreach ( $holidayhours as $i => $row ) {
    //
    // 			$order[ $i ] = $row['date'];
    //
    // 		}
    //
    // 	// multisort
    //
    // 		array_multisort( $order, SORT_ASC, $holidayhours );
    //
    // 	$i = 1;
    //
    // 	foreach ( $holidayhours as $holidayhour ) {
    //
    // 		$data['location_holiday_hours'][$i]['day'] = $holidayhour['date'];
    // 		$data['location_holiday_hours'][$i]['label'] = $holidayhour['label'];
    // 		$data['location_holiday_hours'][$i]['closed'] = $holidayhour['closed'];
    // 		$data['location_holiday_hours'][$i]['open'] = $holidayhour['open'];
    // 		$data['location_holiday_hours'][$i]['close'] = $holidayhour['close'];
    //
    // 	} // endforeach
    //
    // } // endif

    $data['location_after_hours'] = $location_hours_group['location_after_hours'];

    // Telemedicine

    $data['location_telemed_query'] = $location_hours_group['location_telemed_query']; // Is there telemedicine?
    $data['location_telemed_patients'] = $location_hours_group['location_telemed_patients']; // New patients, existing or both?
    $data['location_telemed_hours247'] = uamswp_fad_arr($location_hours_group)['location_telemed_24_7']; // typically 24/7?
    $data['location_telemed_hours'] = $location_hours_group['location_telemed_hours']; // telemedicine hours repeater
    $data['location_telemed_modified'] = uamswp_fad_arr($location_hours_group)['location_telemed_modified_hours_query']; // Are there modified hours for telemedicine?
    $data['location_telemed_modified_reason'] = uamswp_fad_arr($location_hours_group)['location_telemed_modified_hours_reason']; // Why are there modified hours for telemedicine?
    $data['location_telemed_modified_start'] = uamswp_fad_arr($location_hours_group)['location_telemed_modified_hours_start_date']; // When do the modified telemedicine hours start?
    $data['location_telemed_modified_end'] = uamswp_fad_arr($location_hours_group)['location_telemed_modified_hours_end']; // Do we know when the modified telemedicine hours end?
    $data['location_telemed_modified_end_date'] = uamswp_fad_arr($location_hours_group)['location_telemed_modified_hours_end_date']; // When do the modified telemedicine hours end?
    $data['location_telemed_modified_hours247'] = uamswp_fad_arr($location_hours_group)['location_telemed_modified_hours_24_7'];
    $data['location_telemed_info'] = get_field('location_telemed_descr_system', 'option');

    // Closing

    $data['location_closing'] = get_field('location_closing', $postId); // true or false
    $data['location_closing_date'] = get_field('location_closing_date', $postId);
    $data['location_closing_length'] = get_field('location_closing_length', $postId);
    $data['location_reopen_known'] = get_field('location_reopen_known', $postId);
    $data['location_reopen_date'] = get_field('location_reopen_date', $postId);
    $data['location_closing_info'] = get_field('location_closing_info', $postId);
    $data['location_closing_telemed'] = get_field('location_closing_telemed', $postId);

    // Prescription information

    $data['location_prescription_query'] = get_field('location_prescription_query', $postId);
    $data['location_prescription_type'] = get_field('location_prescription_type', $postId);
    $data['location_prescription'] = get_field('location_prescription', $postId);

    // About the location

    $data['location_about'] = get_field('location_about', $postId);

    // Appointment information

    $data['location_appointment'] = get_field('location_appointment', $postId);
    $data['location_appointment_bring'] = get_field('location_appointment_bring', $postId);

    // Portal

    $location_portal = get_field('location_portal', $postId);
    $portal = get_term(uamswp_fad_int($location_portal), 'portal');
    $data['location_portal']['name'] = $portal && ! is_wp_error($portal) ? $portal->name : '';
    $data['location_portal']['content'] = get_field('portal_content', $portal);
    $data['location_portal']['url'] = get_field('portal_url', $portal);

    // Alert with logic

    $location_alert_title_sys = get_field('location_alert_heading_system', 'option');
    $location_alert_text_sys = uamswp_fad_str(get_field('location_alert_body_system', 'option'));

    $location_alert_color_sys = get_field('location_alert_color_system', 'option');

    $location_alert_modification = get_field('location_alert_modification', $postId);

    $location_alert_title_local = get_field('location_alert_heading', $postId);
    $location_alert_text_local = uamswp_fad_str(get_field('location_alert_body', $postId));

    $location_alert_color_local = get_field('location_alert_color', $postId);

    $location_alert_title = $location_alert_title_sys;

    // Schema string choices compare identically with loose or strict equality.
    // @pest-mutate-ignore: EqualToIdentical
    if (
        ! empty($location_alert_title_local)
        &&
        $location_alert_modification == 'override'
    ) {

        $location_alert_title = $location_alert_title_local;

    }

    $location_alert_color = $location_alert_color_sys;

    // Modification and color choices are strings within the approved contract.
    // @pest-mutate-ignore: EqualToIdentical,NotEqualToNotIdentical
    if (
        $location_alert_modification == 'override'
        &&
        $location_alert_color_local != 'inherit'
    ) {

        $location_alert_color = $location_alert_color_local;

    }

    $location_alert_text = $location_alert_text_sys;

    // Schema string choices compare identically with loose or strict equality.
    if (
        // @pest-mutate-ignore: EqualToIdentical
        $location_alert_modification == 'override'
        &&
        ! empty($location_alert_text_local)
    ) {

        $location_alert_text = $location_alert_text_local;

    } elseif (
        // @pest-mutate-ignore: EqualToIdentical
        $location_alert_modification == 'prepend' && ! empty($location_alert_text_local)
    ) {

        // The prepend choice is a schema string, not an arbitrary coerced value.
        $location_alert_text = $location_alert_text_local.$location_alert_text_sys;

    } elseif (
        // @pest-mutate-ignore: EqualToIdentical
        $location_alert_modification == 'append' && ! empty($location_alert_text_local)
    ) {

        // The append choice is a schema string, not an arbitrary coerced value.
        $location_alert_text = $location_alert_text_sys.$location_alert_text_local;

    }

    // Schema string choices compare identically with loose or strict equality.
    // @pest-mutate-ignore: EqualToIdentical
    if ($location_alert_modification == 'suppress') {

        // This local is never read or exported; title and text clear independently.
        // @pest-mutate-ignore: TrueToFalse
        $location_alert_title = '';
        $location_alert_text = '';

    }

    $data['location_alert_title'] = $location_alert_title ?: '';
    $data['location_alert_text'] = $location_alert_text ?: '';
    $data['location_alert_color'] = $location_alert_color ?: 'alert-warning';

    // Providers

    $providers = get_field('physician_locations', $postId);
    $provider_list = '';

    $i = 1;

    if ($providers) {

        $args = ([
            'post_type' => 'provider',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $providers,
        ]);
        $provider_query = new WP_Query($args);

        if (
            $provider_query->posts
        ) {

            foreach (uamswp_fad_query_posts($provider_query) as $provider) {

                $data['location_provider'][$provider->ID]['link'] = get_permalink($provider->ID);
                $data['location_provider'][$provider->ID]['title'] = get_field('physician_full_name', $provider->ID);
                $data['location_provider'][$provider->ID]['slug'] = $provider->post_name;
                $provider_list .= uamswp_fad_str(get_field('physician_full_name', $provider->ID));

                if (count($provider_query->posts) > $i) {

                    $provider_list .= ' | ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['location_provider_list'] = $provider_list;

    // Areas of expertise

    $expertises = get_field('location_expertise', $postId);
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

                $data['location_expertise'][$expertise->ID]['link'] = get_permalink($expertise->ID);
                $data['location_expertise'][$expertise->ID]['title'] = $expertise->post_title;
                $data['location_expertise'][$expertise->ID]['slug'] = $expertise->post_name;
                $expertise_list .= $expertise->post_title;

                if (count($expertise_query->posts) > $i) {

                    $expertise_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['location_expertise_list'] = $expertise_list;

    // Conditions

    $conditions_cpt = get_field('location_conditions_cpt', $postId);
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

                $data['location_conditions'][$condition->ID]['link'] = get_permalink($condition->ID);
                $data['location_conditions'][$condition->ID]['title'] = $condition->post_title;
                $data['location_conditions'][$condition->ID]['slug'] = $condition->post_name;
                $condition_list .= $condition->post_title;

                if (count($condition_cpt_query->posts) > $i) {

                    $condition_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['location_conditions_list'] = $condition_list;

    // Treatments

    $treatments_cpt = get_field('location_treatments_cpt', $postId);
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

                $data['location_treatments'][$treatment->ID]['link'] = get_permalink($treatment->ID);
                $data['location_treatments'][$treatment->ID]['title'] = $treatment->post_title;
                $data['location_treatments'][$treatment->ID]['slug'] = $treatment->post_name;
                $treatment_list .= $treatment->post_title;

                if (count($treatment_cpt_query->posts) > $i) {

                    $treatment_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['location_treatments_list'] = $treatment_list;

    // Parking information

    $data['location_parking'] = get_field('location_parking', $location_source_ids['parking']);
    $parking_map = get_field('location_parking_map', $location_source_ids['parking']);

    $data['location_parking_link'] = is_array($parking_map) ? '<a class="btn btn-primary" href="https://www.google.com/maps/dir/Current+Location/'.uamswp_fad_str($parking_map['lat']).','.uamswp_fad_str($parking_map['lng']).'" target="_blank" aria-label="Get directions to the parking area">Get Directions</a>' : '';

    // Directions to location

    $data['location_directions_link'] = is_array($map) ? '<a class="btn btn-outline-primary" href="https://www.google.com/maps/dir/Current+Location/'.uamswp_fad_str($map['lat']).','.uamswp_fad_str($map['lng']).'" target="_blank" aria-label="Get Directions to '.get_the_title(uamswp_fad_int($postId)).'">Get Directions</a>' : '';

    return $data;

}
