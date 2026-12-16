<?php

declare(strict_types=1);

// AJAX
function uamswp_ajax_scripts(): void
{
    if (is_singular('expertise') || is_singular('condition') || is_singular('treatment') || is_singular('clinical-resource')) { // Only run on these template pages
        // Register the script
        wp_register_script('uamswp-region-filter', UAMS_FAD_ROOT_URL.'assets/js/uamswp-region-filter.js', ['jquery'], false, true);

        // Localize the script with new data
        $script_data_array = [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'security' => wp_create_nonce('load_more_posts'),
        ];
        wp_localize_script('uamswp-region-filter', 'uamswp_region_filter', $script_data_array);

        // Enqueued script with localized data.
        wp_enqueue_script('uamswp-region-filter');
    }

    if (is_singular('location')) {
        wp_register_script('uamswp-title-filter', UAMS_FAD_ROOT_URL.'assets/js/uamswp-title-filter.js', ['jquery'], false, true);

        // Register the script
        wp_register_script('uamswp-schedule-filter', UAMS_FAD_ROOT_URL.'assets/js/uamswp-schedule.js', ['jquery'], false, true);

        // Localize the script with new data
        $script_data_array = [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'security' => wp_create_nonce('load_more_posts'),
        ];
        wp_localize_script('uamswp-title-filter', 'uamswp_ajax_scripts', $script_data_array);
        wp_localize_script('uamswp-schedule-filter', 'uamswp_ajax_scripts', $script_data_array);

        // Enqueued script with localized data.
        wp_enqueue_script('uamswp-title-filter');
        wp_enqueue_script('uamswp-schedule-filter');
    }

    if (is_singular('provider')) {
        // Register the script
        wp_register_script('uamswp-pg-pagination', UAMS_FAD_ROOT_URL.'assets/js/uamswp-pg-ajax.js', ['jquery'], false, true);

        // Localize the script with new data
        $script_data_array = [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'security' => wp_create_nonce('pg_pagination_posts'),
        ];
        wp_localize_script('uamswp-pg-pagination', 'uamswp_ajax_scripts', $script_data_array);

        // Enqueued script with localized data.
        wp_enqueue_script('uamswp-pg-pagination');
    }
}

add_action('wp_enqueue_scripts', 'uamswp_ajax_scripts');

add_action('wp_ajax_load_posts_by_ajax', 'uamswp_load_by_ajax_callback');
add_action('wp_ajax_nopriv_load_posts_by_ajax', 'uamswp_load_by_ajax_callback');
function uamswp_load_by_ajax_callback(): void
{
    // $ppp = (isset($_POST["ppp"])) ? $_POST["ppp"] : 6; // Set this default value
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    $page = $_POST['page'];
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    // $type = (isset($_POST["posttype"])) ? $_POST["posttype"] : 'post'; // Assume its post if not set

    header('Content-Type: text/html');
    // if ('post' == $type) {
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    $ids = $_POST['postid'] ?? '';
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    $ids_array = explode(',', uamswp_fad_str($ids));
    $args = [
        // 'suppress_filters' => true,
        'post_type' => 'provider',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'post__in' => $ids_array,

    ];
    // } else { // Taxonomy
    //     $tax = (isset($_POST["tax"])) ? $_POST["tax"] : '';
    //     $slug = (isset($_POST["slug"])) ? $_POST["slug"] : '';
    //     $args = array(
    //         "post_type" => "provider",
    //         "post_status" => "publish",
    //         "posts_per_page" => $ppp,
    //         "orderby" => "title",
    //         "order" => "ASC",
    //         'paged'    => $page,
    //         "tax_query" => array(
    //             array(
    //             "taxonomy" => $tax,
    //             "field" => "slug",
    //             "terms" => $slug,
    //             "operator" => "IN"
    //             )
    //         )
    //     );
    // }
    $loop = new WP_Query($args);
    while ($loop->have_posts()) {
        $loop->the_post();
        $id = get_the_ID();
        include UAMS_FAD_PATH.'/templates/loops/physician-card.php';
    }

    wp_die();
}

// function provider_recognition_function( $atts ) {
// 	extract(shortcode_atts(array(
// 		'slug' => '',
// 		'layout' => 'table',
// 	 ), $atts));

// 	query_posts(
// 		array(
// 			'post_type' => 'provider', // We only want pages
// 			'post_status' => 'publish', // We only want children of a defined post ID
// 			'posts_per_page' => -1, // We do not want to limit the post count
// 			'order' => 'ASC',
// 			'orderby' => 'title',
// 			'tax_query' => array(
// 				array(
// 					'taxonomy' => 'recognition',
// 					'field'    => 'slug',
// 					'terms'    => $slug,
// 				),
// 			),
// 		// We can define any additional arguments that we need - see Codex for the full list
// 		)
// 	);
// 	$recognition_list = '';
// 	if (have_posts()):
// 		if ('table' == $layout || empty($layout)) {
// 			$recognition_list .= '<div class="table-responsive">
// 			<table class="table table-striped">
// 			<thead>
// 			<tr>
// 				<th scope="col" class="col-6">Name</th>
// 				<th scope="col" class="col-6">Title</th>
// 			</tr>
// 			</thead>
// 			<tbody>';

// 			while( have_posts() ) : the_post();
// 				$degrees = get_field('physician_degree');
// 				$degree_list = '';
// 				$i = 1;
// 				if ( $degrees ) {
// 					foreach( $degrees as $degree ):
// 						$degree_name = get_term( $degree, 'degree');
// 						$degree_list .= $degree_name->name;
// 						if( count($degrees) > $i ) {
// 							$degree_list .= ", ";
// 						}
// 						$i++;
// 					endforeach;
// 				}
// 				$full_name = get_field('physician_first_name') .' ' .(get_field('physician_middle_name') ? get_field('physician_middle_name') . ' ' : '') . get_field('physician_last_name') . (get_field('physician_pedigree') ? '&nbsp;' . get_field('physician_pedigree') : '') .  ( $degree_list ? ', ' . $degree_list : '' );
// 				$recognition_list .= '<tr>';
// 				$recognition_list .= '<td><a href="'.get_permalink().'" title="'. $full_name .'">'. $full_name .'</a></td>';

// 				// Get resident values

// 					$resident = get_field('physician_resident',the_ID());
// 					$resident_title_name = 'Resident Physician';

// 				// Get clinical specialty and occupation title values

// 					// Eliminate PHP errors

// 						$provider_specialty = '';
// 						$provider_specialty_term = '';
// 						$provider_specialty_name = '';
// 						$provider_occupation_title = '';

// 					if ( $resident ) {

// 						// Clinical Occupation Title

// 							$provider_occupation_title = $resident_title_name;

// 					} else {

// 						// Clinical Specialty

// 							$provider_specialty = get_field('physician_title',the_ID());

// 						// Clinical Occupation Title

// 							if ( $provider_specialty ) {

// 								$provider_specialty_term = get_term($provider_specialty, 'clinical_title');

// 								if ( is_object($provider_specialty_term) ) {

// 									// Get term name

// 										$provider_specialty_name = $provider_specialty_term->name;

// 									// Get occupational title field from term

// 										$provider_occupation_title = get_field('clinical_specialization_title', $provider_specialty_term) ?? null;

// 									// Set occupational title from term name as a fallback

// 										if ( !$provider_occupation_title ) {

// 											$provider_occupation_title = $provider_specialty_name;

// 										}

// 								}

// 							}

// 					}

// 				if (
// 					$provider_occupation_title
// 					&&
// 					!empty($provider_occupation_title)
// 				) {

// 					$recognition_list .= '<td>'. $provider_occupation_title .'</td>';

// 				} else {

// 					$recognition_list .= '<td>&nbsp;</td>';

// 				}

// 				$recognition_list .= '</tr>';

// 			endwhile;
// 			$recognition_list .= '</tbody>';
// 			$recognition_list .= '</table>';
// 			$recognition_list .= '</div>'; // responsive table
// 		} // table layout
// 		// Additional layouts
// 	endif;
// 	wp_reset_query();
// 	return $recognition_list;

// }
// function register_recognition_shortcodes(){
// 	add_shortcode('recognition-list', 'provider_recognition_function');
// }
// add_action( 'init', 'register_recognition_shortcodes');
