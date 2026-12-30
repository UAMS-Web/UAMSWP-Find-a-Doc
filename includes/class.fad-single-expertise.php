<?php

/**
 * Callbacks of the single-expertise template.
 *
 * The template registers each one on its own hook; the functions live here, and not in the template, so the
 * template can be run more than once in a process.
 */

/**
 * The `uamswp_expertise_post_title` callback of the single-expertise template.
 */
function uamswp_expertise_post_title(): void
{
    /** @var string $page_title */
    global $page_title;
    /** @var string $expertise_single_name */
    global $expertise_single_name;
    global $parent_expertise;
    /** @var string $parent_title */
    global $parent_title;
    /** @var string $parent_title_attr */
    global $parent_title_attr;
    /** @var string $parent_url */
    global $parent_url;
    echo '<h1 class="entry-title" itemprop="headline">';
    echo '<span class="supertitle">'.esc_html($expertise_single_name).'</span><span class="sr-only">:</span> ';
    echo esc_html($page_title);
    if ($parent_expertise) {
        echo '<span class="subtitle"><span class="sr-only">(</span>Part of <a href="'.esc_url($parent_url).'" aria-label="Go to Area of Expertise page for '.esc_attr($parent_title_attr).'" data-categorytitle="Parent Name">'.esc_html($parent_title).'</a><span class="sr-only">)</span></span>';
    } // endif
    echo '</h1>';
}

/**
 * The `uamswp_expertise_cta` callback of the single-expertise template.
 */
function uamswp_expertise_cta(): void
{
    $cta_repeater = get_field('expertise_cta');
    if ($cta_repeater) {
        $i = 1;
        foreach (uamswp_fad_arr($cta_repeater) as $cta_row) {
            $cta = uamswp_fad_assoc($cta_row);
            $cta_heading = uamswp_fad_str($cta['cta_bar_heading'] ?? null);
            $cta_body = uamswp_fad_str($cta['cta_bar_body'] ?? null);
            $cta_action_type = uamswp_fad_str($cta['cta_bar_action_type'] ?? null);

            $cta_action_html = '';
            if ($cta_action_type === 'url') {
                $cta_button_url = uamswp_fad_assoc($cta['cta_bar_button_url'] ?? null);
                $cta_button_target = uamswp_fad_str($cta_button_url['target'] ?? null);
                $cta_action_html = '<div class="btn-container">
                                        <a href="'.esc_url(uamswp_fad_str($cta_button_url['url'] ?? null)).'" aria-label="'.esc_attr(uamswp_fad_str($cta['cta_bar_button_description'] ?? null)).'" class=" btn btn-primary"'.($cta_button_target ? ' target="'.esc_attr($cta_button_target).'"' : '').' data-moduletitle="'.esc_attr($cta_heading).'">'.esc_html(uamswp_fad_str($cta['cta_bar_button_text'] ?? null)).'</a>
                                    </div>';
            } elseif ($cta_action_type === 'phone') {
                $cta_phone = uamswp_fad_str($cta['cta_bar_phone'] ?? null);
                $cta_action_html = '<div class="btn-container">
                                        <a href="tel:'.esc_attr($cta_phone).'" data-moduletitle="'.esc_attr($cta_heading).'">'.esc_html(uamswp_fad_str($cta['cta_bar_phone_prepend'] ?? null) ?: 'Call').' <span class="no-break">'.esc_html($cta_phone).'</span></a>
                                    </div>';
            }

            $cta_className = ' cta-bar-centered bg-auto'.($cta_action_type === 'none' ? ' no-link' : '');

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
            echo $cta_action_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The button is built from escaped parts above.
            echo '</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>';
            $i++;
        }
    }
}

/**
 * The `uamswp_expertise_physicians` callback of the single-expertise template.
 */
function uamswp_expertise_physicians(): void
{
    global $show_providers_section;
    // global $postsCountClass;
    /** @var WP_Query $physicians_query */
    global $physicians_query;
    // global $postsPerPage;
    /** @var array<int, int|string> $physicians */
    global $physicians;
    /** @var array<int, int|string> $provider_ids */
    global $provider_ids;

    if ($show_providers_section) {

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
                        <h2 class="module-title"><span class="title">Providers</span></h2>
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
                            <button class="loadmore btn btn-primary <?php // echo $provider_count;?>" data-ppp="<?php // echo $postsPerPage;?>" aria-label="Load more providers">Load More</button>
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
    <?php }
    }

/**
 * The `uamswp_expertise_youtube` callback of the single-expertise template.
 */
function uamswp_expertise_youtube(): void
{
    $video = uamswp_fad_str(get_field('expertise_youtube_link'));
    if ($video) { ?>
        <?php if (function_exists('lyte_preparse')) {
            echo '<div class="alignwide">';
            echo lyte_parse(str_replace(['https:', 'http:'], 'httpv:', $video)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP YouTube Lyte builds the player markup and escapes the address in it.
            echo '</div>';
        } else {
            echo '<div class="alignwide wp-block-embed is-type-video embed-responsive embed-responsive-16by9">';
            echo wp_oembed_get($video); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The embed markup comes from WordPress' oEmbed, which filters it.
            echo '</div>';
        } ?>
    <?php }
    }

/**
 * The `uamswp_expertise_keywords` callback of the single-expertise template.
 */
function uamswp_expertise_keywords(): void
{
    $keywords = get_field('expertise_alternate_names');
    $keyword_text = '';
    if ($keywords) {
        $i = 1;
        foreach (uamswp_fad_arr($keywords) as $keyword) {
            if ($i > 1) {
                $keyword_text .= '; ';
            }
            $keyword_text .= uamswp_fad_str(uamswp_fad_assoc($keyword)['text'] ?? null);
            $i++;
        }
        echo '<p class="text-callout text-callout-info">Also called: '.esc_html($keyword_text).'</p>';
    }
}

/**
 * The `uamswp_expertise_conditions_cpt` callback of the single-expertise template.
 */
function uamswp_expertise_conditions_cpt(): void
{
    /** @var string $page_title */
    global $page_title;
    global $show_conditions_section;
    global $conditions_cpt_query;
    $condition_context = 'single-expertise';
    $condition_heading_related_name = $page_title; // To what is it related?

    if ($show_conditions_section) {
        include UAMS_FAD_PATH.'/templates/loops/conditions-cpt-loop.php';
    }
}

/**
 * The `uamswp_expertise_treatments_cpt` callback of the single-expertise template.
 */
function uamswp_expertise_treatments_cpt(): void
{
    /** @var string $page_title */
    global $page_title;
    global $show_treatments_section;
    global $treatments_cpt_query;
    $treatment_context = 'single-expertise';
    $treatment_heading_related_name = $page_title; // To what is it related?

    if ($show_treatments_section) {
        include UAMS_FAD_PATH.'/templates/loops/treatments-cpt-loop.php';
    }
}

/**
 * The `uamswp_expertise_locations` callback of the single-expertise template.
 */
function uamswp_expertise_locations(): void
{
    global $show_locations_section;
    /** @var WP_Query $location_query */
    global $location_query;
    /** @var array<int, int|string> $locations */
    global $locations;

    if ($show_locations_section) {
        $location_ids = uamswp_fad_ids($location_query->posts);

        $location_region_IDs = [];
        foreach ($location_ids as $location_id) {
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

        ?>
        <section class="uams-module location-list bg-auto" id="locations">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <h2 class="module-title"><span class="title">Locations</span></h2>
                        <?php echo do_shortcode('[uamswp_location_ajax_filter locations="'.implode(',', $location_ids).'"]'); ?>
                        <div class="card-list-container location-card-list-container">
                            <div class="card-list card-list-locations">
                            <?php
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
        wp_reset_postdata(); ?>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </section>
    <?php
    } // endif
}

/**
 * The `uamswp_expertise_associated` callback of the single-expertise template.
 */
function uamswp_expertise_associated(): void
{
    global $show_related_aoe_section;
    /** @var WP_Query $expertise_query */
    global $expertise_query;

    if ($show_related_aoe_section) { ?>
        <section class="uams-module link-list link-list-layout-split bg-auto" id="related-expertise" aria-labelledby="related-expertise-title">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12 col-md-6 heading">
						<div class="text-container">
							<h2 class="module-title" id="related-expertise-title"><span class="title">Related Areas of Expertise</span></h2>
						</div>
            		</div>
            		<div class="col-12 col-md-6 list">
						<ul>
						<?php
                        while ($expertise_query->have_posts()) {
                            $expertise_query->the_post();
                            echo '<li class="item"><div class="text-container"><h3 class="h5"><a href="'.esc_url(uamswp_fad_str(get_permalink())).'" aria-label="Go to Area of Expertise page for '.esc_attr(get_the_title()).'">';
                            echo esc_html(get_the_title());
                            echo '</a></h3>';
                            echo has_excerpt() ? '<p>'.esc_html(wp_trim_words(get_the_excerpt(), 30, '&nbsp;&hellip;')).'</p>' : '';
                            echo '</div></li>';
                        }
        wp_reset_postdata(); ?>
						</ul>
					</div>
				</div>
			</div>
		</section>
	<?php
    } // endif
}

/**
 * The `uamswp_expertise_header_metadata` callback of the single-expertise template.
 */
function uamswp_expertise_header_metadata(): void
{
    $keywords = get_field('expertise_alternate_names');
    if ($keywords) {
        $i = 1;
        $keyword_text = '';
        foreach (uamswp_fad_arr($keywords) as $keyword) {
            if ($i > 1) {
                $keyword_text .= ', ';
            }
            $keyword_text .= str_replace(',', '', uamswp_fad_str(uamswp_fad_assoc($keyword)['text'] ?? null));
            $i++;
        }

        echo '<meta name="keywords" content="'.esc_attr($keyword_text).'" />';
    }
}

/**
 * The `uamswp_expertise_podcast` callback of the single-expertise template.
 */
function uamswp_expertise_podcast(): void
{
    /** @var string $page_title */
    global $page_title;
    global $show_podcast_section;
    /** @var string $podcast_name */
    global $podcast_name;

    if ($show_podcast_section) {
        echo '<section class="uams-module podcast-list bg-auto" id="podcast">
        <script type="text/javascript" src="https://radiomd.com/widget/easyXDM.js">
        </script>
        <script type="text/javascript">
            radiomd_embedded_filtered_tag("uams","radiomd-embedded-filtered-tag",303,"'.esc_js($podcast_name).'");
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
                        <p class="lead">In the UAMS Health Talk podcast, experts from UAMS talk about a variety of health topics, providing tips and guidelines to help people lead healthier lives. Listen to the episode(s) featuring the topic of '.esc_html($page_title).'.</p>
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
    </section>';
    }
}

/**
 * The `uamswp_expertise_resource` callback of the single-expertise template.
 */
function uamswp_expertise_resource(): void
{
    /** @var WP_Post $post */
    global $post;
    /** @var string $page_title */
    global $page_title;
    global $show_related_resource_section;
    global $resources;
    global $resource_query;
    global $resource_postsPerPage;
    $resource_heading_related_pre = true; // "Related Resources"
    $resource_heading_related_post = false; // "Resources Related to __"
    $resource_heading_related_name = $page_title; // To what is it related?
    $resource_more_suppress = false; // Force div.more to not display
    $resource_more_key = '_resource_aoe';
    $resource_more_value = $post->post_name;
    if ($show_related_resource_section) {
        include UAMS_FAD_PATH.'/templates/blocks/clinical-resources.php';
    }
}

/**
 * The `uamswp_list_child_expertise` callback of the single-expertise template.
 */
function uamswp_list_child_expertise(): void
{
    /** @var int $page_id */
    global $page_id;
    /** @var string $page_title */
    global $page_title;
    global $show_child_aoe_section;

    if ($show_child_aoe_section) { // If it's suppressed or none available, set to false
        $args = [
            'post_type' => 'expertise',
            'post_status' => 'publish',
            'post_parent' => $page_id,
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1, // We do not want to limit the post count
            'meta_query' => [
                'relation' => 'OR',
                [
                    'key' => 'hide_from_sub_menu',
                    'value' => '1',
                    'compare' => '!=',
                ],
            ],
        ];
        $pages = new WP_Query($args);
        if ($pages->have_posts()) { ?>
            <section class="uams-module expertise-list bg-auto" id="sub-expertise" aria-labelledby="sub-expertise-title" >
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <h2 class="module-title" id="sub-expertise-title"><span class="title">Areas Within <?php echo esc_html($page_title); ?></span></h2>
                            <div class="card-list-container">
                                <div class="card-list card-list-expertise">
                            <?php
                                while ($pages->have_posts()) {
                                    $pages->the_post();
                                    $id = get_the_ID();
                                    $child_expertise_list = true; // Indicate that this is a list of child Areas of Expertise within this Area of Expertise
                                    include UAMS_FAD_PATH.'/templates/loops/expertise-card.php';
                                }
            wp_reset_postdata(); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php
        }
    }
}

/**
 * The `uamswp_expertise_appointment` callback of the single-expertise template.
 */
function uamswp_expertise_appointment(): void
{
    global $show_appointment_section;

    if ($show_appointment_section) {
        if (get_field('location_expertise')) {
            $appointment_location_url = '#locations';
            // $appointment_location_label = 'Go to the list of relevant locations';
        } else {
            $appointment_location_url = '/location/';
            // $appointment_location_label = 'View a list of UAMS Health locations';
        } ?>
        <section class="uams-module cta-bar cta-bar-1 bg-auto" id="appointment-info">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-xs-12">
                        <h2>Make an Appointment</h2>
                        <p>Request an appointment by <a href="<?php echo esc_url($appointment_location_url); ?>" data-itemtitle="Contact a clinic directly">contacting a clinic directly</a> or by calling the UAMS&nbsp;Health appointment line at <a href="tel:501-686-8000" class="no-break" data-itemtitle="Call the UAMS Health appointment line">(501) 686-8000</a>.</p>
                    </div>
                </div>
            </div>
        </section>
    <?php }
    }

/**
 * The `uamswp_expertise_jump_links` callback of the single-expertise template.
 */
function uamswp_expertise_jump_links(): void
{
    /** @var string $page_title */
    global $page_title;
    global $jump_link_count_min;
    global $jump_link_count;
    global $show_appointment_section;
    global $show_podcast_section;
    global $show_child_aoe_section;
    global $show_related_resource_section;
    global $show_conditions_section;
    global $show_treatments_section;
    global $show_providers_section;
    global $show_locations_section;
    global $show_related_aoe_section;
    global $show_jump_links_section;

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
                    <?php if ($show_child_aoe_section) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#sub-expertise" title="Jump to the section of this page about Areas Within Cancer Care">Areas Within <?php echo esc_html($page_title); ?></a>
                        </li>
                    <?php } ?>
                    <?php if ($show_related_resource_section) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#related-resources" title="Jump to the section of this page about Resources">Resources</a>
                        </li>
                    <?php } ?>
                    <?php if ($show_conditions_section) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#conditions" title="Jump to the section of this page about Conditions Treated">Conditions</a>
                        </li>
                    <?php } ?>
                    <?php if ($show_treatments_section) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#treatments" title="Jump to the section of this page about Medical Treatments and Procedures Performed">Treatments &amp; Procedures</a>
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
                    <?php if ($show_related_aoe_section) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#related-expertise" title="Jump to the section of this page about Related Areas of Expertise">Related Areas</a>
                        </li>
                    <?php } ?>
                    <?php if ($show_appointment_section) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#appointment-info" title="Jump to the section of this page about making an appointment">Make an Appointment</a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </nav>
    <?php }
    }
