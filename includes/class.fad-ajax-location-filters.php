<?php

declare(strict_types=1);

// Location AJAX functions
/**
 * @param  mixed  $atts
 */
function uamswp_location_ajax_filter_shortcode($atts): string|false
{
    $a = shortcode_atts([
        // Text that is not a number reads as the location id 0, as an empty value does.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        'locations' => '',
        // Only the value 'hide' changes the menu.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        'region' => '',
    ], uamswp_fad_arr($atts));
    $locations = explode(',', $a['locations']);
    $display_region = $a['region'];
    $location_regions = [];
    foreach ($locations as $location) {
        if (get_post_status((int) $location) === 'publish') {
            // Region
            $location_region = get_field('location_region', $location);
            // A field with no region reads as nothing, or as one empty value that matches no region.
            foreach ((array) $location_region as $region) {
                $location_regions[] = $region;
            }
        }
    }
    $location_regions_ids = array_map(uamswp_fad_str(...), $location_regions);

    // No region has an empty slug, so the starting value never matches one.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $location_region = '';
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_COOKIE['wp_filter_region']) || isset($_GET['_filter_region'])) {
        $location_region = isset($_GET['_filter_region']) ? uamswp_fad_request_text($_GET, '_filter_region') : uamswp_fad_request_text($_COOKIE, 'wp_filter_region');
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
    }
    // location_ajax_filter_scripts();

    ob_start(); ?>

	<div class="ajax-filter" id="location-ajax-filter">
		<h3 class="sr-only">Filter the Locations</h3>
        <form action="" method="get">
            <div class="form-row align-items-center justify-content-center">
				<div class="col-12 mb-4 col-sm-auto mb-sm-0<?php echo $display_region === 'hide' ? ' d-none' : '' ?>">
                    <label class="sr-only" for="location_region">Region</label>
                    <select name="location_region" id="location_region" class="form-control">
						<option value="">Any Region</option>
						<?php $regions = get_terms(['taxonomy' => 'region', 'orderby' => 'name', 'hide_empty' => 0]);
    foreach ((is_wp_error($regions) ? [] : $regions) as $region) { ?>
							<option value="<?php echo esc_attr($region->slug); ?>"<?php echo in_array((string) $region->term_id, $location_regions_ids, true) ? '' : ' disabled'; ?><?php echo ($region->slug === $location_region) ? ' selected' : ''; ?>><?php echo esc_html($region->name); ?></option>
						<?php } ?>
                    </select>
                </div>
                <div class="col-auto">
					<input type="hidden" id="locations" name="locations" value="<?php echo esc_attr(implode(',', array_map(absint(...), $locations))); ?>">
					<!-- <input type="submit" id="submit" name="submit" value="Search" class="btn btn-primary"> -->
				</div>
				<div class="col-auto">
					<input type="button" id="location_clear" name="location_clear" value="Reset" class="btn btn-outline-primary">
				</div>
            </div>
        </form>
		<?php if (isset($_COOKIE['wp_filter_region'])) { ?>
		<p class="ajax-filter-message" id="location-ajax-filter-message">The results below are filtered by region based on your previous selections. Use the "Reset" button above to view UAMS&nbsp;Health locations in all areas of&nbsp;the&nbsp;state.</p>
		<?php } ?>
    </div>
	<hr />

	<?php
    return ob_get_clean();
}
add_shortcode('uamswp_location_ajax_filter', 'uamswp_location_ajax_filter_shortcode');
// Ajax Callback
add_action('wp_ajax_nopriv_location_ajax_filter', 'location_ajax_filter_callback');
add_action('wp_ajax_location_ajax_filter', 'location_ajax_filter_callback');

function location_ajax_filter_callback(): void
{

    $tax_query = [];

    // Get data variables
    $location_region = '';
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_GET['_filter_region'])) {
        // Filter this request by the query-string region as well: setcookie() does not add it to $_COOKIE.
        $location_region = htmlspecialchars(uamswp_fad_request_text($_GET, '_filter_region'));
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        setcookie('wp_filter_region', $location_region, ['expires' => 0, 'path' => '/', 'domain' => uamswp_fad_request_text($_SERVER, 'HTTP_HOST')]);
    } elseif (isset($_COOKIE['wp_filter_region'])) {
        $location_region = uamswp_fad_request_text($_COOKIE, 'wp_filter_region');
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    } elseif (isset($_POST['location_region'])) {
        $location_region = uamswp_fad_request_text($_POST, 'location_region');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
    }

    $locations = [];
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_POST['locations'])) {
        $locations = uamswp_fad_request_text($_POST, 'locations');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $locations = explode(',', $locations);
    }

    // Build query for regions
    $args = [
        'post_type' => 'location',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__in' => $locations,
    ];
    $region_loc_ids = new WP_Query($args);

    /** @var list<int> $region_IDs */
    $region_IDs = [];
    while ($region_loc_ids->have_posts()) {
        $region_loc_ids->the_post();
        $id = get_the_ID();
        $region_IDs[] = get_field('location_region', $id);
    }
    $region_IDs = array_unique(array_map(uamswp_fad_str(...), $region_IDs));
    $region_list = [];
    foreach ($region_IDs as $region_ID) {
        $region_list[] = uamswp_fad_str(get_term_by('ID', uamswp_fad_str($region_ID), 'region')->slug ?? '');
    }

    // Build query for titles, based on regions
    if (! empty($location_region)) {
        $region = $location_region;
        $tax_query[] = [
            'taxonomy' => 'region',
            'field' => 'slug',
            'terms' => $region,
        ];
        // Merge into full tax query
        // $tax_query = array_merge($tax_query, $tax_query_region);
    }

    $args = [
        'post_type' => 'location',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__in' => $locations,
        'tax_query' => $tax_query,
    ];

    $search_query = new WP_Query($args);

    if ($search_query->have_posts() && $locations !== []) {
        $location_ids = uamswp_fad_ids($search_query->posts);
        while ($search_query->have_posts()) {
            $search_query->the_post();
            $id = get_the_ID();
            include UAMS_FAD_PATH.'/templates/loops/location-card.php';
        }
        echo '<data id="location_ids" data-postids="'.esc_attr(implode(',', $location_ids)).'," data-regions="'.esc_attr(implode(',', $region_list)).',"></data>';
    } else {
        echo '<span class="no-results">Sorry, there are no locations matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
    }
    wp_die();
}

function uamswp_add_trench(): void
{
    if (is_page()) {
        $trench = get_field('page_filter_region');
        $trenchQS = '';
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
        if (isset($_GET['_filter_region'])) {
            $trenchQS = uamswp_fad_request_text($_GET, '_filter_region');
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
        }
        if ((isset($trench) && $trench) || $trenchQS) {
            $region = ($trench instanceof WP_Term ? uamswp_fad_str($trench->slug) : '') ?: htmlspecialchars(uamswp_fad_str($trenchQS));
            ?>
			<script type="text/javascript">
				// Set cookie to expire at end of session
    			document.cookie = "wp_filter_region=<?php echo esc_js(uamswp_fad_str($region)); ?>; path=/; domain="+window.location.hostname;
			</script>
		<?php
        }
    }
}
add_action('wp_footer', 'uamswp_add_trench');

// Ajax Callback
add_action('wp_ajax_nopriv_schedule_ajax_filter', 'schedule_ajax_filter_callback');
add_action('wp_ajax_schedule_ajax_filter', 'schedule_ajax_filter_callback');
function schedule_ajax_filter_callback(): void
{
    check_ajax_referer('load_more_posts', 'security');

    $pid = uamswp_fad_request_int($_POST, 'pid');
    $schedule_key = uamswp_fad_request_int($_POST, 'schedule_options');

    // Only published locations have public scheduling options.
    if (! $pid || get_post_type($pid) !== 'location' || get_post_status($pid) !== 'publish') {
        wp_send_json_error('not found', 404);
    }

    $schedules = get_field('location_scheduling_options', $pid);
    if (! is_array($schedules) || ! isset($schedules[$schedule_key]) || ! is_array($schedules[$schedule_key])) {
        wp_send_json_error('not found', 404);
    }
    $row = $schedules[$schedule_key];

    $mychart_scheduling_domain = uamswp_fad_str(get_field('mychart_scheduling_domain', 'option'));
    $mychart_scheduling_instance = uamswp_fad_str(get_field('mychart_scheduling_instance', 'option'));
    $mychart_scheduling_linksource = uamswp_fad_str(get_field('mychart_scheduling_linksource', 'option'));
    $mychart_scheduling_linksource = ($mychart_scheduling_linksource !== '') ? $mychart_scheduling_linksource : 'uamshealth.com';

    $location_scheduling_ser = isset($row['location_scheduling_ser']) ? uamswp_fad_str($row['location_scheduling_ser']) : '';
    $location_scheduling_dep = isset($row['location_scheduling_dep']) ? uamswp_fad_str($row['location_scheduling_dep']) : '';
    $location_scheduling_vt = isset($row['location_scheduling_vt']) ? uamswp_fad_str($row['location_scheduling_vt']) : '';
    $location_scheduling_item_title_nested = ! empty($row['location_scheduling_item_title_nested']) ? uamswp_fad_str($row['location_scheduling_item_title_nested']) : 'Schedule an Appointment Online';
    $location_scheduling_item_intro_nested = isset($row['location_scheduling_item_intro_nested']) ? uamswp_fad_str($row['location_scheduling_item_intro_nested']) : '';
    $location_scheduling_fallback = isset($row['location_scheduling_fallback']) ? uamswp_fad_str($row['location_scheduling_fallback']) : '';

    $widget_base = 'https://'.$mychart_scheduling_domain.'/'.$mychart_scheduling_instance;
    // Built by hand rather than add_query_arg so empty values still appear as "id=" the way the widget expects.
    $widget_src = $widget_base.'/SignupAndSchedule/EmbeddedSchedule'
        .'?id='.rawurlencode($location_scheduling_ser)
        .'&dept='.rawurlencode($location_scheduling_dep)
        .'&vt='.rawurlencode($location_scheduling_vt)
        .'&linksource='.rawurlencode($mychart_scheduling_linksource);
    ?>
	<h3 class="sr-only module-inner-title"><?php echo esc_html($location_scheduling_item_title_nested); ?></h3>
	<?php if ($location_scheduling_item_intro_nested !== '') { ?>
		<p class="note">
			<?php echo wp_kses_post($location_scheduling_item_intro_nested); ?>
		</p>
	<?php } ?>
	<div id="scheduleContainer">
		<iframe id="openSchedulingFrame" title="MyChart Scheduling" class="widgetframe" scrolling="no" src="<?php echo esc_url($widget_src); ?>"></iframe>
	</div>

	<script src="<?php echo esc_url($widget_base.'/Content/EmbeddedWidgetController.js'); ?>" type="text/javascript"></script>

	<script type="text/javascript">
	var EWC = new EmbeddedWidgetController({

		// Replace with the hostname of your Open Scheduling site
		'hostname': <?php echo wp_json_encode('https://'.$mychart_scheduling_domain); ?>,

		// Must equal media query in EpicWP.css + any left/right margin of the host page. Should also change in EmbeddedWidget.css
		'matchMediaString':'(max-width: 991.98px)',

		//Show a button on top of the widget that lets the user see the slots in fullscreen.
		'showToggleBtn':true,

		//The toggle button’s help text for screen reader.
		'toggleBtnExpandHelpText': 'Expand to see the slots in fullscreen',
		'toggleBtnCollapseHelpText': 'Exit fullscreen',
	});
	</script>
	<?php if ($location_scheduling_fallback !== '') { ?>
		<div class="more">
			<?php echo wp_kses_post($location_scheduling_fallback); ?>
		</div>
	<?php } ?>
	<?php

    wp_die();
}
