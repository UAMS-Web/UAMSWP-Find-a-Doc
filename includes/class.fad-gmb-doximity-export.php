<?php

declare(strict_types=1);

// The U.S. News Doctor Finder and Doximity provider CSV export. Split from class.fad-gmb-settings-page.php; each function is moved unchanged.

function doximity_csv_export(): false
{
    // Check for current user privileges
    if (! current_user_can('manage_options')) {
        return false;
    }

    // Check if we are in WP-Admin
    if (! is_admin()) {
        return false;
    }

    // Nonce Check
    $nonce = uamswp_fad_request_text($_GET, '_wpnonce'); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This reads the nonce itself, and the next statement verifies it.
    if (! wp_verify_nonce($nonce, 'download_doximity_csv')) {
        uamswp_fad_exit('Security check error');
    }

    ob_start();

    // Custom WP_Query args
    $args = [
        'post_type' => 'provider',
        'post_status' => 'publish',
        'posts_per_page' => '-1', // Set for all
        'orderby' => 'title',
        'order' => 'ASC',
    ];

    $query = new WP_Query($args);

    // Built only when there are providers, but written out below whether or not there are.
    $table_head = [];
    $table_body = [];
    // Set per location. Read only after a location with a building sets them, so these values are never read.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $building_slug = '';
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $building_name = '';

    if ($query->have_posts()) {
        // fputcsv() writes the values in the order they were added, not by key, so moving the first key below 0 or the
        // last one past the end writes the same row.
        // @pest-mutate-ignore: DecrementInteger
        $table_head[0] = 'NPI Number';
        $table_head[1] = 'First Name';
        $table_head[2] = 'Last Name';
        $table_head[3] = 'Credentials (MD or DO)';
        $table_head[4] = 'Email Address';
        $table_head[5] = 'Facility Name';
        $table_head[6] = 'Office Address 1';
        $table_head[7] = 'Office Address 2';
        $table_head[8] = 'Office City';
        $table_head[9] = 'Office State';
        $table_head[10] = 'Office Zip';
        $table_head[11] = 'Phone';
        $table_head[12] = 'Fax';
        $table_head[13] = 'Specialty';
        // @pest-mutate-ignore: IncrementInteger
        $table_head[14] = 'Sub-Specialty';

        while ($query->have_posts()) {
            $query->the_post();
            // get_the_ID() returns the loop post's id; the cast only turns a false outside the loop into 0.
            // @pest-mutate-ignore: RemoveIntegerCast
            $post_id = (int) get_the_ID();

            // First, check if provider has desired degree
            $degree_md = [ // list valid versions of MD
                'M.D.',
            ];
            $degree_do = [ // list valid versions of DO
                'D.O.',
            ];
            $degree_np = [ // list valid versions of NP
                'CNP',
                'FNP-C',
            ];
            $degree_pa = [ // list valid versions of PA
                'PA',
            ];
            $degrees = get_field('physician_degree', $post_id);
            $degree_valid = '';
            $d = 1;
            $npi = get_field('physician_npi', $post_id);
            $npi_valid = false;
            if (! empty($npi) && $npi != '0') {
                $npi_valid = true;
            }

            if ($degrees) {
                foreach (uamswp_fad_arr($degrees) as $degree) {
                    $degree_term = get_term(uamswp_fad_int($degree), 'degree');
                    // A degree that is not a term matches none of the lists whatever name it is given.
                    // @pest-mutate-ignore: EmptyStringToNotEmpty
                    $degree_name = ($degree_term->name ?? '');
                    if (($d < 2) && (in_array($degree_name, $degree_md) || in_array($degree_name, $degree_do) || in_array($degree_name, $degree_np) || in_array($degree_name, $degree_pa))) {
                        $degree_valid = $degree_name;
                        if (in_array($degree_valid, $degree_md)) {
                            $degree_valid = 'MD';
                        } elseif (in_array($degree_valid, $degree_do)) {
                            $degree_valid = 'DO';
                        } elseif (in_array($degree_valid, $degree_np)) {
                            $degree_valid = 'NP';
                        } else {
                            $degree_valid = '';
                        }

                        $d++;
                    }
                }
            }

            // Check if there is a hospital affiliation
            $affiliation_valid = false;
            $affiliations = get_field('physician_affiliation', $post_id);
            if (! empty($affiliations)) {
                $affiliation_valid = true;
            }

            // Check for valid locations
            $locations = get_field('physician_locations', $post_id);
            $location_valid = false;
            foreach (uamswp_fad_arr($locations) as $location) {
                // A mobile unit is not an office: its location writes no row and is never the address of one (#1725).
                // get_post_status() returns a string or false, so a loose and a strict comparison agree.
                // @pest-mutate-ignore: EqualToIdentical
                if (get_post_status(uamswp_fad_int($location)) == 'publish' && ! uamswp_fad_location_hides_address(uamswp_fad_int($location))) {
                    $location_valid = true;

                }
            }

            // Create the table
            // A provider who does not qualify adds no row.
            if ($degree_valid && $npi_valid && $affiliation_valid && $location_valid) {
                $row = [];

                // NPI Number field
                // fputcsv() writes the values in the order they were added, not by key, so a first key below 0 writes the same row.
                // @pest-mutate-ignore: DecrementInteger
                $row[0] = $npi; // only display value if value is not empty or zero

                // First Name field
                $first_name = get_field('physician_first_name', $post_id);
                $row[1] = html_entity_decode(uamswp_fad_str($first_name));

                // Last Name field
                $last_name = get_field('physician_last_name', $post_id);
                $row[2] = html_entity_decode(uamswp_fad_str($last_name));

                // Credentials (MD or DO) field
                $row[3] = $degree_valid;

                // Email Address field
                $e = 1;
                $email_list = '';
                if (have_rows('physician_contact_information', $post_id)) {
                    while (have_rows('physician_contact_information', $post_id)) {
                        the_row();
                        $contact_type = get_sub_field('type');
                        $contact_info = get_sub_field('information');
                        // The repeater's type is a string, so a loose and a strict comparison agree.
                        // @pest-mutate-ignore: EqualToIdentical
                        if ($contact_type == 'email' && $e < 2) { // Only display the first instance of an email row
                            $email_list = $contact_info;
                            $e++;
                        }
                    }
                }

                $row[4] = $email_list;

                // Facility Name field
                $affiliation_list = '';
                $i = 1;
                foreach (uamswp_fad_arr($affiliations) as $affiliation) {
                    $affiliation_object = get_term(uamswp_fad_int($affiliation), 'affiliation');
                    $affiliation_aha_name = uamswp_fad_str(get_field('affiliation_name', $affiliation_object) ?: ($affiliation_object->name ?? ''));

                    $affiliation_aha_id = uamswp_fad_str(get_field('affiliation_id', $affiliation_object));

                    $affiliation_list .= $affiliation_aha_name.($affiliation_aha_id ? ' (AHA ID: '.$affiliation_aha_id.')' : '');
                    if (count(uamswp_fad_arr($affiliations)) > $i) {
                        $affiliation_list .= ', ';
                    }

                    $i++;
                }

                $row[5] = $affiliation_list ?: '';

                // Office Address 1 field

                // Get primary appointment location information
                $l = 1;
                // Reset per provider and always set again: the row is only built with a published location, which sets it.
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_address_1 = '';
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_address_2 = '';
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_city = '';
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_state = '';
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_zip = '';
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_phone = '';
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $primary_appointment_fax = '';
                // The row is only built when a location is published ($location_valid, above).
                if ($locations) {
                    foreach (uamswp_fad_arr($locations) as $location) {
                        if ($l < 2) {
                            // A mobile unit is not an office: its location writes no row and is never the address of one (#1725).
                            // get_post_status() returns a string or false, so a loose and a strict comparison agree.
                            // @pest-mutate-ignore: EqualToIdentical
                            if (get_post_status(uamswp_fad_int($location)) == 'publish' && ! uamswp_fad_location_hides_address(uamswp_fad_int($location))) {
                                $primary_appointment_address_1 = get_field('location_address_1', $location); // Get the street address

                                // Construct the value for Address 2
                                $primary_appointment_building = get_field('location_building', $location); // Get building taxonomy input
                                if ($primary_appointment_building) {
                                    $building = get_term(uamswp_fad_int($primary_appointment_building), 'building'); // Get building object
                                    // A building that is not a term has no name either, so it is left out whatever its slug.
                                    // @pest-mutate-ignore: EmptyStringToNotEmpty
                                    $building_slug = ($building->slug ?? ''); // Get the building slug
                                    $building_name = ($building->name ?? ''); // Get the building name
                                }

                                $primary_appointment_floor_object = get_field_object('location_building_floor', $location); // Get floor object from input
                                $primary_appointment_floor_value = uamswp_fad_arr($primary_appointment_floor_object)['value']; // Get the floor selection value
                                // If the floor value is not 0, get the floor selection label.
                                // A loose and a strict test differ for a value such as false, 0 or '00', and the test below
                                // leaves that floor out either way.
                                // @pest-mutate-ignore: NotEqualToNotIdentical
                                $primary_appointment_floor_label = $primary_appointment_floor_value != '0'
                                    ? uamswp_fad_str(uamswp_fad_arr(uamswp_fad_arr($primary_appointment_floor_object)['choices'])[uamswp_fad_str($primary_appointment_floor_value)] ?? '')
                                    // The label given to the single-story value is never read: the test below leaves that floor out.
                                    : ''; // @pest-mutate-ignore: EmptyStringToNotEmpty
                                $primary_appointment_suite = get_field('location_suite', $location); // Get the suite input
                                $primary_appointment_address_2_arr = []; // Create empty array for constructing Address 2 value
                                // The slug is a string, so a loose and a strict comparison agree.
                                // @pest-mutate-ignore: NotEqualToNotIdentical
                                if ($primary_appointment_building && $building_slug != '_none' && ! empty($building_name)) {
                                    // If the building input has a value
                                    // and if the chosen building isn't 'None'
                                    // and if the building's name exists...
                                    $primary_appointment_address_2_arr[] = $building_name; // Add the building name to the Address 2 list
                                }

                                // A label is only set for a value that passes the same test above, so this test changes nothing.
                                // @pest-mutate-ignore: NotEqualToNotIdentical
                                if ($primary_appointment_floor_value != '0' && ! empty($primary_appointment_floor_label)) {
                                    // If the building floor isn't set to 'Single-Story Building'
                                    // and if the floor's label exists...
                                    $primary_appointment_address_2_arr[] = $primary_appointment_floor_label; // Add the building floor to the Address 2 list
                                }

                                if (isset($primary_appointment_suite) & ! empty($primary_appointment_suite)) {
                                    // If the suite exists...
                                    $primary_appointment_address_2_arr[] = $primary_appointment_suite; // Add the suite to the Address 2 list
                                }

                                // The parts are a term name, a choice label and the suite, read as scalars; implode() joins them
                                // the same, and the map only gives static analysis a list of strings.
                                // @pest-mutate-ignore: UnwrapArrayMap
                                $primary_appointment_address_2 = implode(', ', array_map(uamswp_fad_str(...), $primary_appointment_address_2_arr)); // Create a comma-separated list from the array
                                $primary_appointment_address_2_deprecated = get_field('location_address_2', $location); // Get the deprecated Address 2 input
                                if (! $primary_appointment_address_2) {
                                    // If the non-deprecated Address 2 value doesn't exist...
                                    $primary_appointment_address_2 = $primary_appointment_address_2_deprecated; // Set the Address 2 value using the deprecated input value
                                }

                                // Get remaining address values
                                $primary_appointment_city = get_field('location_city', $location); // Get the city
                                $primary_appointment_state = get_field('location_state', $location); // Get the state
                                $primary_appointment_zip = get_field('location_zip', $location); // Get the ZIP code
                                $primary_appointment_phone = get_field('location_phone', $location); // Get the general clinic phone number
                                $primary_appointment_fax = get_field('location_fax', $location); // Get the clinic fax number
                                $l++;
                            }
                        }
                    } // endforeach
                }

                $row[6] = $primary_appointment_address_1 ? html_entity_decode(uamswp_fad_str($primary_appointment_address_1)) : '';

                // Office Address 2 field
                $row[7] = $primary_appointment_address_2 ? html_entity_decode(uamswp_fad_str($primary_appointment_address_2)) : '';

                // Office City field
                $row[8] = $primary_appointment_city ?: '';

                // Office State field
                $row[9] = $primary_appointment_state ?: '';

                // Office Zip field
                $row[10] = $primary_appointment_zip ?: '';

                // Phone field
                $row[11] = $primary_appointment_phone ?: '';

                // Fax field
                $row[12] = $primary_appointment_fax ?: '';

                // Specialty field
                // Intentionally left blank
                $row[13] = '';

                // Sub-Specialty field
                // Intentionally left blank
                // fputcsv() writes the values in the order they were added, not by key, so a last key past the end writes the same row.
                // @pest-mutate-ignore: IncrementInteger
                $row[14] = '';

                $table_body[] = $row;
            }
        }
    }

    ob_end_clean();
    $filename = 'Doximity_List_'.time().'.csv';
    $delimiter = ',';
    $fh = @fopen('php://output', 'w');
    // Opening the output stream does not fail in a request, so the guard is never taken and either comparison
    // leaves it untaken; the message it would print cannot be reached from a test.
    // @pest-mutate-ignore: FalseToTrue
    if ($fh === false) {
        wp_die('The export could not open the output stream.'); // @pest-mutate-ignore: RemoveFunctionCall
    }

    fwrite($fh, chr(0xEF).chr(0xBB).chr(0xBF));
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Content-Description: File Transfer');
    header('Content-type: text/csv'); // tells browser to download
    header("Content-Disposition: attachment; filename={$filename}");
    header('Pragma: no-cache'); // no cache
    header('Expires: 0'); // expire date
    fputcsv($fh, $table_head, $delimiter, '"', '\\');
    foreach ($table_body as $data_row) {
        // Neutralize CSV formula injection: any cell whose first character is
        // =, +, -, @, tab, or CR is prefixed with a single quote so spreadsheet
        // applications treat it as text rather than evaluating it as a formula.
        $data_row = array_map(function ($cell): string|int|float|bool|null {
            if (is_string($cell) && $cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$cell;
            }

            // Every cell is a string, a number, false or null, and fputcsv() writes each the same as its string form.
            // @pest-mutate-ignore: BooleanOrToBooleanAnd, IdenticalToNotIdentical, TernaryNegated
            return is_scalar($cell) || $cell === null ? $cell : uamswp_fad_str($cell);
        }, $data_row);
        fputcsv($fh, $data_row, $delimiter, '"', '\\');
    }

    uamswp_fad_exit();

}
