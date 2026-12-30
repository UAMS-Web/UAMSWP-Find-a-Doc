<?php
// ACF Fields - get_fields
$keywords = get_field('treatment_procedure_alternate');

add_action('wp_head', 'uamswp_keyword_hook_header');

$page_title = get_the_title();
$page_title_attr = $page_title;
$page_title_attr = str_replace('"', "'", $page_title_attr); // Replace double quotes with single quote
$page_title_attr = str_replace('&#8217;', "'", $page_title_attr); // Replace right single quote with single quote
$page_title_attr = str_replace('&nbsp;', ' ', $page_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
$page_title_attr = htmlentities($page_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
$page_title_attr = str_replace('&nbsp;', ' ', $page_title_attr); // Convert non-breaking space with normal space
$page_title_attr = html_entity_decode($page_title_attr); // Convert HTML entities to their corresponding characters
$treatment_archive_title = get_field('treatments_archive_headline', 'option') ?: 'Treatments &amp; Procedures';
$treatment_archive_title_attr = $treatment_archive_title;
$treatment_archive_title_attr = str_replace('"', "'", $treatment_archive_title_attr); // Replace double quotes with single quote
$treatment_archive_title_attr = str_replace('&#8217;', "'", $treatment_archive_title_attr); // Replace right single quote with single quote
$treatment_archive_title_attr = str_replace('&nbsp;', ' ', $treatment_archive_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
$treatment_archive_title_attr = htmlentities($treatment_archive_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
$treatment_archive_title_attr = str_replace('&nbsp;', ' ', $treatment_archive_title_attr); // Convert non-breaking space with normal space
$treatment_archive_title_attr = html_entity_decode($treatment_archive_title_attr); // Convert HTML entities to their corresponding characters
$treatment_title = get_field('treatments_single_name', 'option') ?: 'Treatment/Procedure';
$treatment_title_attr = $treatment_title;
$treatment_title_attr = str_replace('"', "'", $treatment_title_attr); // Replace double quotes with single quote
$treatment_title_attr = str_replace('&#8217;', "'", $treatment_title_attr); // Replace right single quote with single quote
$treatment_title_attr = str_replace('&nbsp;', ' ', $treatment_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
$treatment_title_attr = htmlentities($treatment_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
$treatment_title_attr = str_replace('&nbsp;', ' ', $treatment_title_attr); // Convert non-breaking space with normal space
$treatment_title_attr = html_entity_decode($treatment_title_attr); // Convert HTML entities to their corresponding characters
$treatment_text = get_field('treatments_archive_intro_text', 'option');

add_filter('seopress_titles_title', 'uamswp_fad_title_single_treatment', 15, 2);

$excerpt = get_the_excerpt(); // get_field( 'treatment_procedure_short_desc' );
$content = get_the_content(); // get_field( 'treatment_procedure_content' );
$excerpt_user = true;
if (empty($excerpt)) {
    $excerpt_user = false;
    if ($content) {
        $excerpt = mb_strimwidth(wp_strip_all_tags($content), 0, 155, '...');
    }
}
// Use SeoPress hook for meta description
add_filter('seopress_titles_desc', 'sp_titles_desc');

add_filter('body_class', 'uams_default_page_body_class');

get_header();

$clinical_trials = get_field('treatment_procedure_clinical_trials');
$video = get_field('treatment_procedure_youtube_link');
$conditions_cpt = get_field('treatment_conditions');
$expertise = get_field('treatment_procedure_expertise');
$locations = get_field('treatment_procedure_locations');
$physicians = get_field('treatment_procedure_physicians');
$medline_type = get_field('medline_code_type');
$medline_code = get_field('medline_code_id');
$embed_code = get_field('treatment_procedure_embed_codes');

$podcast_name = get_field('treatment_procedure_podcast_name');

// Hard coded breadcrumbs
// $tax = get_term_by("slug", get_query_var("term"), get_query_var("taxonomy") );

$cta_repeater = get_field('treatment_procedure_cta');

// Clinical Resources
$resources = get_field('treatment_procedure_clinical_resources');
$resource_postsPerPage = 4; // Set this value to preferred value (-1, 4, 6, 8, 10, 12)
$resource_more = false;
$args = ([
    'post_type' => 'clinical-resource',
    'order' => 'DESC',
    'orderby' => 'post_date',
    'posts_per_page' => $resource_postsPerPage,
    'post_status' => 'publish',
    'post__in' => $resources,
]);
$resource_query = new WP_Query($args);

// Locations Content
$location_content = '';
$args = ([
    'post_type' => 'location',
    'post_status' => 'publish',
    'order' => 'ASC',
    'orderby' => 'title',
    'posts_per_page' => -1,
    'fields' => 'ids',
    'no_found_rows' => true, // counts posts, remove if pagination required
    'update_post_term_cache' => false, // grabs terms, remove if terms required (category, tag...)
    'update_post_meta_cache' => false, // grabs post meta, remove if post meta required
    'post__in' => $locations,
]);
$location_query = new WP_Query($args);

// Check for valid locations
$location_valid = false;
if ($locations && $location_query->have_posts()) {
    foreach ($locations as $location) {
        // get_post_status() returns a string or false, so a loose and a strict comparison with a string agree.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status(uamswp_fad_int($location)) == 'publish') {
            $location_valid = true;
            break;
        }
    }
}

if ($location_valid) {
    $location_ids = uamswp_fad_ids($location_query->posts);

    $location_region_IDs = [];
    // while ($location_query->have_posts()) : $location_query->the_post();
    foreach ($location_ids as $location_id) {
        // $id = get_the_ID();
        $location_region_IDs[] = get_field('location_region', $location_id);
    }
    // endwhile;
    $location_region_IDs = array_unique($location_region_IDs);
    $location_region_list = [];
    foreach ($location_region_IDs as $location_region_ID) {
        $location_region_list[] = uamswp_fad_term_slug($location_region_ID, 'region');
    }

    // if cookie is set, run modified physician query
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reads the visitor's filter choice to show the page, and writes nothing.
    if (isset($_COOKIE['wp_filter_region']) || isset($_GET['_filter_region'])) {

        $location_region = isset($_GET['_filter_region']) ? uamswp_fad_request_text($_GET, '_filter_region') : uamswp_fad_request_text($_COOKIE, 'wp_filter_region');
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $tax_query = [];
        if (! empty($location_region)) {
            $tax_query[] = [
                'taxonomy' => 'region',
                'field' => 'slug',
                'terms' => $location_region,
            ];
        }
        $args = [
            'post_type' => 'location',
            'post_status' => 'publish',
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true, // counts posts, remove if pagination required
            'update_post_term_cache' => false, // grabs terms, remove if terms required (category, tag...)
            'update_post_meta_cache' => false, // grabs post meta, remove if post meta required
            'post__in' => $locations,
            'tax_query' => $tax_query,
        ];
        $location_query = new WP_Query($args);
    }

    // The content is still empty here, so appending to it and assigning it agree.
    // @pest-mutate-ignore: ConcatEqualToEqual
    $location_content .= '<section class="uams-module bg-auto" id="locations">';
    $location_content .= '<div class="container-fluid">';
    $location_content .= '<div class="row">';
    $location_content .= '<div class="col-12">';
    $location_content .= '<h2 class="module-title"><span class="title">Locations Providing '.esc_html($page_title).'</span></h2>';
    $location_content .= '<p class="note">Note that '.esc_html($page_title).' may not be <em>performed</em> at every location listed below. The list may include locations where the treatment plan is developed during and after a patient visit.</p>';
    $location_content .= do_shortcode('[uamswp_location_ajax_filter locations="'.implode(',', $location_ids).'"]');
    $location_content .= '<div class="card-list-container location-card-list-container">';
    $location_content .= '<div class="card-list card-list-locations">';
    ob_start();
    if ($location_query->have_posts()) {
        while ($location_query->have_posts()) {
            $location_query->the_post();
            $id = get_the_ID();
            include UAMS_FAD_PATH.'/templates/loops/location-card.php';
        }
        echo '<data id="location_ids" data-postids="'.esc_attr(implode(',', uamswp_fad_ids($location_query->posts))).'," data-regions="'.esc_attr(implode(',', $location_region_list)).',"></data>';
    } else {
        echo '<span class="no-results">Sorry, there are no locations matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
    }
    wp_reset_postdata();
    $location_content .= ob_get_clean();
    $location_content .= '</div>';
    $location_content .= '</div>';
    $location_content .= '</div>';
    $location_content .= '</div>';
    $location_content .= '</div>';
    $location_content .= '</section>';
}

// Classes for indicating presence of content
$treatment_field_classes = '';
// The classes are still empty here, so appending to them and assigning them agree.
// @pest-mutate-ignore: ConcatEqualToEqual
if ($keywords && array_filter($keywords)) {
    $treatment_field_classes .= ' has-keywords';
} // Alternate names
if ($clinical_trials) {
    $treatment_field_classes .= ' has-clinical-trials';
} // Display clinical trials block
if ($content) {
    $treatment_field_classes .= ' has-content';
} // Body content
// The flag is always a boolean, so a loose and a strict comparison with true agree.
// @pest-mutate-ignore: EqualToIdentical
if ($excerpt && $excerpt_user == true) {
    $treatment_field_classes .= ' has-excerpt';
} // Short Description (Excerpt)
if ($video) {
    $treatment_field_classes .= ' has-video';
} // Video embed
if ($conditions_cpt && array_filter($conditions_cpt)) {
    $treatment_field_classes .= ' has-condition';
} // Treatments
if ($expertise && array_filter($expertise)) {
    $treatment_field_classes .= ' has-expertise';
} // Areas of Expertise
if ($locations && $location_valid) {
    $treatment_field_classes .= ' has-location';
} // Locations
if ($physicians && array_filter($physicians)) {
    $treatment_field_classes .= ' has-provider';
} // Providers

// Set logic for displaying jump links and sections
$jump_link_count_min = 2; // How many links have to exist before displaying the list of jump links?
$jump_link_count = 0;

// Check if Podcast section should be displayed
if ($podcast_name) {
    $show_podcast_section = true;
    $jump_link_count++;
} else {
    $show_podcast_section = false;
}

// Check if Clinical Resources section should be displayed
if ($resources && $resource_query->have_posts()) {
    $show_related_resource_section = true;
    $jump_link_count++;
} else {
    $show_related_resource_section = false;
}

// Check if Clinical Trials section should be displayed
if (! empty($clinical_trials)) {
    $show_clinical_trials_section = true;
} else {
    $show_clinical_trials_section = false;
}

// Check if Conditions section should be displayed
$args = ([
    'post_type' => 'condition',
    'post_status' => 'publish',
    'order' => 'ASC',
    'orderby' => 'title',
    'posts_per_page' => -1,
    'no_found_rows' => true, // counts posts, remove if pagination required
    'update_post_term_cache' => false, // grabs terms, remove if terms required (category, tag...)
    'update_post_meta_cache' => false, // grabs post meta, remove if post meta required
    'post__in' => $conditions_cpt,
]);
$conditions_query_cpt = new WP_Query($args);

if ($conditions_cpt && ! empty($conditions_query_cpt->have_posts())) {
    $show_conditions_section = true;
    $jump_link_count++;
} else {
    $show_conditions_section = false;
}

// Check if Providers section should be displayed
if ($physicians) {
    $args = ([
        'post_type' => 'provider',
        'post_status' => 'publish',
        'order' => 'ASC',
        'orderby' => 'title',
        'posts_per_page' => -1,
        'fields' => 'ids',
        // 'no_found_rows' => true, // counts posts, remove if pagination required
        'update_post_term_cache' => false, // grabs terms, remove if terms required (category, tag...)
        'update_post_meta_cache' => false, // grabs post meta, remove if post meta required
        'post__in' => $physicians,
    ]);
    $physicians_query = new WP_Query($args);
}
if ($physicians && $physicians_query->have_posts()) {
    $show_providers_section = true;
    $jump_link_count++;
    $provider_ids = uamswp_fad_ids($physicians_query->posts);
    wp_reset_postdata();
} else {
    $show_providers_section = false;
}

// Check if Areas of Expertise section should be displayed
$args = ([
    'post_type' => 'expertise',
    'post_status' => 'publish',
    'order' => 'ASC',
    'orderby' => 'title',
    'posts_per_page' => -1,
    'no_found_rows' => true, // counts posts, remove if pagination required
    'update_post_term_cache' => false, // grabs terms, remove if terms required (category, tag...)
    'update_post_meta_cache' => false, // grabs post meta, remove if post meta required
    'post__in' => $expertise,
]);
$expertise_query = new WP_Query($args);

if ($expertise && $expertise_query->have_posts()) {
    $show_aoe_section = true;
    $jump_link_count++;
} else {
    $show_aoe_section = false;
}

// Check if Locations section should be displayed
if (! empty($location_content)) {
    $show_locations_section = true;
    $jump_link_count++;
} else {
    $show_locations_section = false;
}

// Check if Make an Appointment section should be displayed
// It should always be displayed.
$show_appointment_section = true;
$jump_link_count++;

// Check if Jump Links section should be displayed
if ($jump_link_count >= $jump_link_count_min) {
    $show_jump_links_section = true;
} else {
    $show_jump_links_section = false;
}
?>
<div class="content-sidebar-wrap">
	<main id="genesis-content" class="treatment-item<?php echo esc_attr($treatment_field_classes); ?>">
		<section class="archive-description bg-white">
			<header class="entry-header">
				<h1 class="entry-title"><span class="supertitle"><?php echo esc_html(uamswp_fad_str($treatment_title)); ?></span><span class="sr-only">:</span> <?php echo esc_html($page_title); ?></h1>
			</header>
			<div class="entry-content clearfix" itemprop="text">
				<?php
                   if ($keywords) {
                       $i = 1;
                       $keyword_text = '';
                       foreach (uamswp_fad_arr($keywords) as $keyword) {
                           if ($i > 1) {
                               $keyword_text .= '; ';
                           }
                           $keyword_text .= uamswp_fad_str(uamswp_fad_assoc($keyword)['text'] ?? null);
                           $i++;
                       }
                       echo '<p class="text-callout text-callout-info">Also called: '.esc_html($keyword_text).'</p>';
                   }
?>
				<?php the_content(); ?>
				<?php
    // The MedlinePlus type is a string once it is not empty, so a loose and a strict comparison with a string agree.
    // @pest-mutate-ignore: NotEqualToNotIdentical
    if (! empty($medline_type) && $medline_type != 'none' && ! empty($medline_code)) {
        display_medline_api_data(trim(uamswp_fad_str($medline_code)), uamswp_fad_str($medline_type));
    }
?>
				<?php
    if ($embed_code) {
        echo $embed_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- An embed code an editor pastes; its script is the content.
    }
?>
				<?php if ($video) { ?>
					<?php if (function_exists('lyte_preparse')) {
					    echo '<div class="alignwide">';
					    echo lyte_parse(str_replace(['https:', 'http:'], 'httpv:', $video)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP YouTube Lyte builds the player markup and escapes the address in it.
					    echo '</div>';
					} else {
					    echo '<div class="alignwide wp-block-embed is-type-video embed-responsive embed-responsive-16by9">';
					    echo wp_oembed_get($video); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The embed markup comes from WordPress' oEmbed, which filters it.
					    echo '</div>';
					} ?>
				<?php } ?>
			</div>
		</section>
		<?php
        // Begin CTA Bar(s)
            if ($cta_repeater) {
                $i = 1;
                foreach (uamswp_fad_arr($cta_repeater) as $cta_row) {
                    $cta = uamswp_fad_assoc($cta_row);
                    $cta_heading = uamswp_fad_str($cta['cta_bar_heading'] ?? null);
                    $cta_body = uamswp_fad_str($cta['cta_bar_body'] ?? null);
                    $cta_action_type = uamswp_fad_str($cta['cta_bar_action_type'] ?? null);

                    $cta_button_text = '';
                    $cta_button_url = [];
                    $cta_button_target = '';
                    $cta_button_desc = '';
                    // The action type is a string, so a loose and a strict comparison with a string agree.
                    // @pest-mutate-ignore: EqualToIdentical
                    if ($cta_action_type == 'url') {
                        $cta_button_text = uamswp_fad_str($cta['cta_bar_button_text'] ?? null);
                        $cta_button_url = uamswp_fad_assoc($cta['cta_bar_button_url'] ?? null);
                        $cta_button_target = uamswp_fad_str($cta_button_url['target'] ?? null);
                        $cta_button_desc = uamswp_fad_str($cta['cta_bar_button_description'] ?? null);
                    }

                    $cta_phone_prepend = '';
                    $cta_phone = '';
                    // The action type is a string, so a loose and a strict comparison with a string agree.
                    // @pest-mutate-ignore: EqualToIdentical
                    if ($cta_action_type == 'phone') {
                        $cta_phone_prepend = uamswp_fad_str($cta['cta_bar_phone_prepend'] ?? null) ?: 'Call';
                        $cta_phone = uamswp_fad_str($cta['cta_bar_phone'] ?? null);
                    }

                    $cta_layout = 'cta-bar-centered';
                    $cta_background_color = 'bg-auto';
                    $cta_btn_color = 'primary';

                    $cta_className = '';
                    // The class names are still empty here, so appending to them and assigning them agree.
                    // @pest-mutate-ignore: ConcatEqualToEqual
                    $cta_className .= ' '.$cta_layout;
                    $cta_className .= ' '.$cta_background_color;
                    // The action type is a string, so a loose and a strict comparison with a string agree.
                    // @pest-mutate-ignore: EqualToIdentical
                    if ($cta_action_type == 'none') {
                        $cta_className .= ' no-link';
                    }

                    echo '<section class="uams-module cta-bar'.esc_attr($cta_className).'" id="cta-bar-'.esc_attr(uamswp_fad_str($i)).'" aria-label="'.esc_attr($cta_heading).'">
						<div class="container-fluid">
							<div class="row">
								<div class="col-12">
									<div class="inner-container">
										<div class="cta-heading">
											<h2>'.esc_html($cta_heading).'</h2>
										</div>
										<div class="cta-body">
											<div class="text-container">
												'.wp_kses_post($cta_body).'
											</div>';
                    // The action type is a string, so a loose and a strict comparison with a string agree.
                    // @pest-mutate-ignore: EqualToIdentical
                    echo $cta_action_type == 'url' ?
                    '<div class="btn-container">
												<a href="'.esc_url(uamswp_fad_str($cta_button_url['url'] ?? null)).'" aria-label="'.esc_attr($cta_button_desc).'" class=" btn btn-'.esc_attr($cta_btn_color).'"'.($cta_button_target ? ' target="'.esc_attr($cta_button_target).'"' : '').' data-moduletitle="'.esc_attr($cta_heading).'">'.esc_html($cta_button_text).'</a>
											</div>'
                    : '';
                    // The action type is a string, so a loose and a strict comparison with a string agree.
                    // @pest-mutate-ignore: EqualToIdentical
                    echo $cta_action_type == 'phone' ?
                    '<div class="btn-container">
												<a href="tel:'.esc_attr($cta_phone).'" data-moduletitle="'.esc_attr($cta_heading).'">'.esc_html($cta_phone_prepend).' <span class="no-break">'.esc_html($cta_phone).'</span></a>
											</div>'
                    : '';
                    echo '</div>
									</div>
								</div>
							</div>
						</div>
					</section>';
                    $i++;
                }
            } // endif;
// End CTA Bar(s)

// Begin Jump Links Section
if ($show_jump_links_section) { ?>
            <nav class="uams-module less-padding navbar navbar-dark navbar-expand-xs jump-links" id="jump-links">
                <h2><?php echo esc_html(uamswp_fad_jump_links_title()); ?></h2>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#jump-link-nav" aria-controls="jump-link-nav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse inner-container" id="jump-link-nav">
                    <ul class="nav navbar-nav">
                        <?php if ($show_podcast_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#podcast" title="Jump to the section of this page about UAMS Health Talk Podcast">Podcast</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_related_resource_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#related-resources" title="Jump to the section of this page about Resources">Resources</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_clinical_trials_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#clinical-trials" title="Jump to the section of this page about Clinical Trials">Clinical Trials</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_conditions_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#conditions" title="Jump to the section of this page about Conditions">Conditions</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_providers_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#providers" title="Jump to the section of this page about Providers">Providers</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_locations_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#locations" title="Jump to the section of this page about Locations">Locations</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_aoe_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#expertise" title="Jump to the section of this page about Areas of Expertise">Areas of Expertise</a>
                            </li>
                        <?php } ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#appointment-info" title="Jump to the section of this page about making an appointment">Make an Appointment</a>
                        </li>
                    </ul>
                </div>
            </nav>
        <?php } // endif
// End Jump Links Section

// Begin UAMS Health Talk Podcast Section
if ($show_podcast_section) { ?>
            <section class="uams-module podcast-list bg-auto" id="podcast">
                <script type="text/javascript" src="https://radiomd.com/widget/easyXDM.js">
                </script>
                <script type="text/javascript">
					radiomd_embedded_filtered_tag("uams","radiomd-embedded-filtered-tag",303,"<?php echo esc_js($podcast_name); ?>");
				</script>
				<style type="text/css">
					#radiomd-embedded-filtered-tag iframe {
					width: 100%;
					border: none;
				}
				</style>
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <h2 class="module-title"><span class="title">UAMS Health Talk Podcast</span></h2>
                            <div class="module-body text-center">
                                <p class="lead">In the UAMS Health Talk podcast, experts from UAMS talk about a variety of health topics, providing tips and guidelines to help people lead healthier lives. Listen to the episode(s) featuring the topic of <?php echo esc_html($page_title); ?>.</p>
                            </div>
                            <div class="content-width mt-8" id="radiomd-embedded-filtered-tag"></div>
                        </div>
                        <div class="col-12 more">
                            <p class="lead">Find other great episodes on other topics and from other UAMS Health providers.</p>
                            <div class="cta-container">
                                <a href="/podcast/" class="btn btn-primary" aria-label="Listen to more episodes of the UAMS Health Talk podcast">Listen to More Episodes</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php }
// End UAMS Health Talk Podcast Section

// Begin Clinical Resources Section
$resource_heading_related_pre = false; // "Related Resources"
$resource_heading_related_post = true; // "Resources Related to __"
$resource_heading_related_name = $page_title; // To what is it related?
$resource_more_suppress = false; // Force div.more to not display
$resource_more_key = '_resource_treatments';
/** @var WP_Post $post */
$resource_more_value = $post->post_name;
if ($show_related_resource_section) {
    include UAMS_FAD_PATH.'/templates/blocks/clinical-resources.php';
}
// End Clinical Resources Section

// Begin Clinical Trials Section
if ($show_clinical_trials_section) {
    $clinical_trial_title = $page_title;
    include UAMS_FAD_PATH.'/templates/blocks/clinical-trials.php';
} // endif
// End Clinical Trials Section

// Begin Conditions Section
if ($show_conditions_section) { ?>
			<section class="uams-module conditions-treatments bg-auto" id="conditions">
				<div class="container-fluid">
					<div class="row">
						<div class="col-xs-12">
							<h2 class="module-title"><span class="title">Conditions Related to <?php echo esc_html($page_title); ?></span></h2>
							<p class="note">UAMS Health providers care for a broad range of conditions, some of which may not be listed below.</p>
							<div class="list-container list-container-rows">
								<ul class="list">
								<?php while ($conditions_query_cpt->have_posts()) {
								    $conditions_query_cpt->the_post();
								    $condition_id = uamswp_fad_int(get_the_ID());
								    $condition_permalink = uamswp_fad_str(get_permalink($condition_id));
								    $condition_title = get_the_title();
								    $condition_title_attr = $condition_title;
								    $condition_title_attr = str_replace('"', "'", $condition_title_attr); // Replace double quotes with single quote
								    $condition_title_attr = str_replace('&#8217;', "'", $condition_title_attr); // Replace right single quote with single quote
								    $condition_title_attr = str_replace('&nbsp;', ' ', $condition_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
								    $condition_title_attr = htmlentities($condition_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
								    $condition_title_attr = str_replace('&nbsp;', ' ', $condition_title_attr); // Convert non-breaking space with normal space
								    $condition_title_attr = html_entity_decode($condition_title_attr); // Convert HTML entities to their corresponding characters
								    ?>
									<li>
										<a href="<?php echo esc_url($condition_permalink); ?>" aria-label="Go to Condition page for <?php echo esc_attr($condition_title_attr); ?>" class="btn btn-outline-primary"><?php echo esc_html($condition_title); ?></a>
									</li>
								<?php }
								wp_reset_postdata(); ?>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</section>
		<?php } // endif
// End Conditions Section

// Begin Providers Section
if ($show_providers_section) {

    /** @var WP_Query $physicians_query */
    /** @var list<int> $provider_ids */
    // Get available regions - All available, since no titles set on initial load
    $region_IDs = [];
    while ($physicians_query->have_posts()) {
        $physicians_query->the_post();
        $id = get_the_ID();
        $region_ID = get_field('physician_region', $id);
        if (is_array($region_ID)) {
            $region_IDs = array_merge($region_IDs, $region_ID);
        }
    }
    $region_IDs = array_unique($region_IDs);
    $region_list = [];
    foreach ($region_IDs as $region_ID) {
        $region_list[] = uamswp_fad_term_slug($region_ID, 'region');
    }

    // if cookie is set, run modified physician query
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reads the visitor's filter choice to show the page, and writes nothing.
    if (isset($_COOKIE['wp_filter_region']) || isset($_GET['_filter_region'])) {

        $provider_region = isset($_GET['_filter_region']) ? uamswp_fad_request_text($_GET, '_filter_region') : uamswp_fad_request_text($_COOKIE, 'wp_filter_region');
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $tax_query = [];
        if (! empty($provider_region)) {
            $tax_query[] = [
                'taxonomy' => 'region',
                'field' => 'slug',
                'terms' => $provider_region,
            ];
        }
        $args = [
            'post_type' => 'provider',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'fields' => 'ids',
            'post__in' => $physicians,
            'tax_query' => $tax_query,
        ];
        $physicians_query = new WP_Query($args);
    }

    $provider_count = count($physicians_query->posts);
    ?>
			<section class="uams-module bg-auto" id="providers">
				<div class="container-fluid">
					<div class="row">
						<div class="col-12">
							<h2 class="module-title"><span class="title">Providers Performing or Prescribing <?php echo esc_html($page_title); ?></span></h2>
							<p class="note">Note that every provider listed below may not perform or prescribe <?php echo esc_html($page_title); ?> for all conditions related to it. Review each provider for availability.</p>
							<?php echo do_shortcode('[uamswp_provider_ajax_filter providers="'.implode(',', $provider_ids).'"]'); ?>
							<div class="card-list-container">
								<div class="card-list card-list-doctors">
									<?php
                                if ($provider_count > 0) {
                                    $title_list = [];
                                    while ($physicians_query->have_posts()) {
                                        $physicians_query->the_post();
                                        $id = get_the_ID();
                                        include UAMS_FAD_PATH.'/templates/loops/physician-card.php';
                                        $title_list[] = uamswp_fad_str(get_field('physician_title', $id));
                                    }
                                    echo '<data id="provider_ids" data-postids="'.esc_attr(implode(',', uamswp_fad_ids($physicians_query->posts))).'," data-regions="'.esc_attr(implode(',', $region_list)).'," data-titles="'.esc_attr(implode(',', array_unique($title_list))).',"></data>';
                                } else {
                                    echo '<span class="no-results">Sorry, there are no providers matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
                                }
    wp_reset_postdata();
    ?>
								</div>
							</div>
							<!-- <div class="more" style="<?php // echo ($postsPerPage < $provider_count) ? '' : 'display:none;' ;?>">
								<button class="loadmore btn btn-primary" data-ppp="<?php // echo $postsPerPage;?>" aria-label="Load more providers">Load More</button>
							</div> -->
							<div class="ajax-filter-load-more">
								<button class="btn btn-lg btn-primary" aria-label="Load all providers">Load All</button>
							</div>
						</div>
					</div>
				</div>
				<?php if (isset($_GET['_filter_region'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads the visitor's filter choice to show the page, and writes nothing.?>
					<script type="text/javascript">
						// Set cookie to expire at end of session
						document.cookie = "wp_filter_region=<?php echo esc_js(uamswp_fad_request_text($_GET, '_filter_region')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads the visitor's filter choice to show the page, and writes nothing.?>; path=/; domain="+window.location.hostname;
					</script>
				<?php } ?>
			</section>
		<?php } // $physicians_query loop
// wp_reset_postdata();
// End Providers Section

// Begin Locations Section
if ($show_locations_section) {
    echo $location_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The section is built from escaped parts and the location card template.
}
// End Locations Section

// Begin Areas of Expertise Section
if ($show_aoe_section) { ?>
		<section class="uams-module bg-auto" id="expertise">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Areas of Expertise for <?php echo esc_html($page_title); ?></span></h2>
						<div class="card-list-container">
							<div class="card-list card-list-expertise">
							<?php
                        while ($expertise_query->have_posts()) {
                            $expertise_query->the_post();
                            $id = get_the_ID();
                            include UAMS_FAD_PATH.'/templates/loops/expertise-card.php';
                        }
    wp_reset_postdata();
    ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<?php } // endif
// End Areas of Expertise Section

// Begin Appointment Information Section
include UAMS_FAD_PATH.'/templates/blocks/appointment.php';
// End Appointment Information Section
?>
	</main>
</div>

<?php get_footer(); ?>