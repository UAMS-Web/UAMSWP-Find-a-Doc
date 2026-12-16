<?php

declare(strict_types=1);

// The MyChart provider list CSV export. Split from class.fad-gmb-settings-page.php; each function is moved unchanged.

function mychart_csv_export(): false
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
    // A request with no nonce fails the check whatever the default is, so any string here gives the same refusal.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $nonce = $_GET['_wpnonce'] ?? '';
    if (! wp_verify_nonce(uamswp_fad_str($nonce), 'download_mychart_csv')) {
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

    if ($query->have_posts()) {
        // fputcsv() writes the values in the order they were added, not by key, so moving the first key below 0 or the
        // last one past the end writes the same row.
        // @pest-mutate-ignore: DecrementInteger
        $table_head[0] = 'SER ID';
        $table_head[1] = 'Provider Name';
        $table_head[2] = 'Provider Profile URL';
        // @pest-mutate-ignore: IncrementInteger
        $table_head[3] = 'Provider Photo URL';

        while ($query->have_posts()) {
            $query->the_post();
            // get_the_ID() returns the loop post's id; the cast only turns a false outside the loop into 0.
            // @pest-mutate-ignore: RemoveIntegerCast
            $post_id = (int) get_the_ID();

            // Create the Name variables
            $ser_id = get_field('physician_pid', $post_id);
            $ser_id = uamswp_fad_str(($ser_id == 0) ? '' : $ser_id);

            $sort_name = get_the_title($post_id);
            $profile_url = uamswp_fad_str(get_the_permalink($post_id));

            // Get slug
            $profile_slug = uamswp_fad_str(get_post_field('post_name', $post_id));

            // Get featured image
            // Epic restricts images to a maximum of 1000px per side.
            // One image is used in all placements, with no server-side crop happening.
            // Most placements are background images inside a circular container no larger than 122x122.
            // The details window for a provider displays the full image, restricted only by the max-width of the window and Epic's 1000px maximum on image size.
            // Defining hot spots within the media library, placing them between the provider's front teeth, yields the best result.
            // get_post_thumbnail_id() returns an id, 0 for a post with no thumbnail or false for no post; 0 and false find no image.
            // @pest-mutate-ignore: RemoveIntegerCast
            $provider_mychart_photo = wp_get_attachment_image_url((int) get_post_thumbnail_id($post_id), 'thumbnail'); // 150x150

            $resident = uamswp_provider_is_resident($post_id);

            // Create the table: a resident adds no row
            if (! $resident) {

                // Start table row
                $row = [];

                // PID
                // fputcsv() writes the values in the order they were added, not by key, so a first key below 0 writes the same row.
                // @pest-mutate-ignore: DecrementInteger
                $row[0] = $ser_id;

                // Provider Name
                $row[1] = html_entity_decode($sort_name);

                // Provider Profile URL
                $row[2] = $profile_url.'?utm_source=mychart&utm_medium=link&utm_campaign=clinical_service&utm_term=provider&utm_content='.$profile_slug.'&utm_specs='.$ser_id;

                // Provider Photo URL
                // fputcsv() writes the values in the order they were added, not by key, so a last key past the end writes the same row.
                // @pest-mutate-ignore: IncrementInteger
                $row[3] = $provider_mychart_photo ?: '';

                $table_body[] = $row;
            } // endif !$resident
        }

    }

    ob_end_clean();
    $filename = 'MyChart_List_'.time().'.csv';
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
        // Neutralize CSV formula injection: prefix any cell value beginning with
        // =, +, -, @, tab (\t), or CR (\r) with a leading single quote so it is
        // treated as text rather than a formula by spreadsheet software.
        foreach ($data_row as $cell_index => $cell_value) {
            $cell_value = uamswp_fad_str($cell_value);
            if ($cell_value !== '' && strpbrk($cell_value[0], "=+-@\t\r") !== false) {
                $data_row[$cell_index] = "'".$cell_value;
            }
        }

        fputcsv($fh, $data_row, $delimiter, '"', '\\');
    }

    uamswp_fad_exit();

}
