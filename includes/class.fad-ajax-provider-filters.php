<?php

declare(strict_types=1);

// Provider AJAX
/**
 * @param  mixed  $atts
 */
function uamswp_provider_ajax_filter_shortcode($atts): string|false
{
    $a = shortcode_atts([
        // Text that is not a number reads as the provider id 0, as an empty value does.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        'providers' => '',
        // 'ppp' => '',
        // Only the value 'hide' changes the menu.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        'region' => '',
    ], uamswp_fad_arr($atts));
    $providers = explode(',', $a['providers']);
    // $ppp = $a['ppp'];
    $display_region = $a['region'];
    /** @var array<int|string, string> $provider_titles */
    $provider_titles = [];
    $provider_titles_list = [];
    /** @var list<int> $provider_regions */
    $provider_regions = [];
    foreach ($providers as $provider) {
        if (get_post_status((int) $provider) === 'publish') {

            // Clinical Title

            // Get resident values

            $provider_resident = uamswp_provider_is_resident($provider);
            $provider_resident_title_name = 'Resident Physician';

            // Get clinical specialty and occupation title values

            // Eliminate PHP errors

            $provider_occupation_title = '';

            if ($provider_resident) {

                // Clinical Specialty

                $provider_specialty = 0;

                // Clinical Occupation Title

                $provider_occupation_title = $provider_resident_title_name;

            } else {

                // Clinical Specialty

                $provider_specialty = get_field('physician_title', $provider);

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

            // Add the value to the Clinical Title dropdown options list

            /**
             * Use the clinical_title term ID as the key
             */
            if ($provider_occupation_title) {

                $provider_titles[uamswp_fad_int($provider_specialty)] = uamswp_fad_str($provider_occupation_title);

            }

            // Region

            $provider_region = get_field('physician_region', $provider);

            foreach (is_array($provider_region) ? $provider_region : [] as $region) {

                $provider_regions[] = uamswp_fad_int($region);

            }

            // $provider_regions[] = $provider_region;

        }
    }
    $provider_titles_list = array_unique($provider_titles);
    asort($provider_titles_list);

    // No region has an empty slug, so the starting value never matches one.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $provider_region = '';
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_COOKIE['wp_filter_region']) || isset($_GET['_filter_region'])) {
        $provider_region = isset($_GET['_filter_region']) ? uamswp_fad_request_text($_GET, '_filter_region') : uamswp_fad_request_text($_COOKIE, 'wp_filter_region');
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
    }
    // PHP 8 finds a whole-number key unequal to text that is not a number, so the starting value never selects an option.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $provider_title = '';
    if (isset($_COOKIE['_provider_title'])) {
        $provider_title = uamswp_fad_request_text($_COOKIE, '_provider_title');
    }
    // provider_ajax_filter_scripts();

    ob_start(); ?>

	<div class="ajax-filter" id="provider-ajax-filter">
		<h3 class="sr-only">Filter the Providers</h3>
        <form action="" method="get">
            <!-- <input type="text" name="search" id="search" value="" placeholder="Search Here.."> -->
            <div class="form-row align-items-center justify-content-center">
                <div class="col-12 mb-4 col-sm-auto mb-sm-0">
                    <label class="sr-only" for="provider_title">Clinical Title</label>
                    <select name="provider_title" id="provider_title" class="form-control">
                        <option value="">Any Clinical Title</option>
						<?php foreach ($provider_titles_list as $key => $title) { ?>
							<option value="<?php echo esc_attr(uamswp_fad_str($key)); ?>"<?php echo (! empty($provider_title) && $key == $provider_title) ? ' selected' : ''; ?>><?php echo esc_html(uamswp_fad_str($title)); ?></option>
						<?php } ?>
                    </select>
                </div>
				<?php if ($display_region !== 'hide') { ?>
				<div class="col-12 mb-4 col-sm-auto mb-sm-0">
                    <label class="sr-only" for="provider_region">Region</label>
                    <select name="provider_region" id="provider_region" class="form-control">
						<option value="">Any Region</option>
						<?php $regions = get_terms(['taxonomy' => 'region', 'orderby' => 'name', 'hide_empty' => 0]);
				    foreach ((is_wp_error($regions) ? [] : $regions) as $region) { ?>
							<option value="<?php echo esc_attr($region->slug); ?>"<?php echo in_array($region->term_id, $provider_regions, true) ? '' : ' disabled'; ?><?php echo ($region->slug === $provider_region) ? ' selected' : ''; ?>><?php echo esc_html($region->name); ?></option>
						<?php } ?>
                    </select>
                </div>
				<?php } ?>
                <div class="col-auto">
					<input type="hidden" id="providers-ids" name="providers-ids" value="<?php echo esc_attr(implode(',', array_map(absint(...), $providers))); ?>">
				</div>
				<div class="col-auto">
					<input type="button" id="provider_clear" name="provider_clear" value="Reset" class="btn btn-outline-primary">
				</div>
            </div>
        </form>
		<?php if (isset($_COOKIE['wp_filter_region']) && $display_region !== 'hide') { ?>
		<p class="ajax-filter-message" id="provider-ajax-filter-message">The results below are filtered by region based on your previous selections. Use the "Reset" button above to view UAMS&nbsp;Health providers in all areas of&nbsp;the&nbsp;state.</p>
		<?php } ?>
    </div>
	<hr />
	<?php
    return ob_get_clean();
}
add_shortcode('uamswp_provider_ajax_filter', 'uamswp_provider_ajax_filter_shortcode');

// Ajax Callback
add_action('wp_ajax_nopriv_provider_ajax_filter', 'provider_ajax_filter_callback');
add_action('wp_ajax_provider_ajax_filter', 'provider_ajax_filter_callback');

function provider_ajax_filter_callback(): void
{

    $tax_query = ['relation' => 'AND'];
    $tax_query_title = [];
    $tax_query_region = [];

    // Get data variables
    $provider_title = '';
    if (isset($_COOKIE['_provider_title'])) {
        $provider_title = uamswp_fad_request_text($_COOKIE, '_provider_title');
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    } elseif (isset($_POST['provider_title'])) {
        $provider_title = uamswp_fad_request_text($_POST, 'provider_title');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
    }

    $provider_region = '';
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_GET['_filter_region'])) {
        // Filter this request by the query-string region as well: setcookie() does not add it to $_COOKIE.
        $provider_region = htmlspecialchars(uamswp_fad_request_text($_GET, '_filter_region'));
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        setcookie('wp_filter_region', $provider_region, ['expires' => 0, 'path' => '/', 'domain' => uamswp_fad_request_text($_SERVER, 'HTTP_HOST')]);
    } elseif (isset($_COOKIE['wp_filter_region'])) {
        $provider_region = uamswp_fad_request_text($_COOKIE, 'wp_filter_region');
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    } elseif (isset($_POST['provider_region'])) {
        $provider_region = uamswp_fad_request_text($_POST, 'provider_region');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
    }

    $providers = [];
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_POST['providers'])) {
        $providers = uamswp_fad_request_text($_POST, 'providers');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $providers = explode(',', $providers);
    }

    // Build query for regions, based on titles
    if (! empty($provider_title)) {
        $clinical_title = $provider_title;
        $tax_query_title[] = [
            'taxonomy' => 'clinical_title',
            'field' => 'term_id',
            'terms' => $clinical_title,
        ];
        // Merge into full tax query
        $tax_query = array_merge($tax_query, $tax_query_title);

    }

    $args = [
        'post_type' => 'provider',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__in' => $providers,
        'tax_query' => $tax_query_title,
    ];

    $region_prov_ids = new WP_Query($args);

    /** @var list<int> $region_IDs */
    $region_IDs = [];
    while ($region_prov_ids->have_posts()) {
        $region_prov_ids->the_post();
        $id = get_the_ID();
        $region_ID = get_field('physician_region', $id);
        if (is_array($region_ID)) {
            $region_IDs = array_merge($region_IDs, array_map(uamswp_fad_int(...), $region_ID));
        }
    }
    $region_IDs = array_unique($region_IDs);
    $region_list = [];
    foreach ($region_IDs as $region_ID) {
        $region_term = get_term_by('ID', $region_ID, 'region');
        if (is_object($region_term) && ! empty($region_term->slug)) {
            $region_list[] = uamswp_fad_str($region_term->slug);
        }
    }

    // Build query for titles, based on regions
    if (! empty($provider_region)) {
        $region = $provider_region;
        $tax_query_region[] = [
            'taxonomy' => 'region',
            'field' => 'slug',
            'terms' => $region,
        ];
        // Merge into full tax query
        $tax_query = array_merge($tax_query, $tax_query_region);

    }

    // Query providers based full tax query
    $args = [
        'post_type' => 'provider',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__in' => $providers,
        'tax_query' => $tax_query_region,
    ];

    $title_prov_ids = new WP_Query($args);

    $title_list = [];
    while ($title_prov_ids->have_posts()) {
        $title_prov_ids->the_post();
        $id = get_the_ID();
        $title_list[] = get_field('physician_title', $id);
    }

    // if(isset($_POST['providers'])) {
    //     $providers = sanitize_text_field( $_POST['providers'] );
    // 	$providers = explode(",", $providers);
    // }

    // if(isset($_POST['ppp'])) {
    //     $ppp = sanitize_text_field( $_POST['ppp'] );
    // }

    $args = [
        'post_type' => 'provider',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__in' => $providers,
        'tax_query' => $tax_query,
    ];

    $search_query = new WP_Query($args);

    // implode() turns the values into text itself, so mapping them first changes nothing.
    // @pest-mutate-ignore: UnwrapArrayMap
    $titles = implode(',', array_unique(array_map(uamswp_fad_str(...), $title_list)));

    if ($search_query->have_posts() && $providers !== []) {
        $provider_ids = uamswp_fad_ids($search_query->posts);
        // echo $_POST['ppp'];
        // $z=0;
        while ($search_query->have_posts()) {
            $search_query->the_post();
            $id = get_the_ID();
            include UAMS_FAD_PATH.'/templates/loops/physician-card.php';
            // $z++;
        }
        echo '<data id="provider_ids" data-postids="'.esc_attr(implode(',', $provider_ids)).'," data-regions="'.esc_attr(implode(',', $region_list)).'," data-titles="'.esc_attr($titles).',"></data>';
        // var_dump($tax_query_title);
        // var_dump($tax_query_region);
        // var_dump($tax_query);
    } else {
        // var_dump($args);
        echo '<span class="no-results">Sorry, there are no providers matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
        // Still output availability data so the UI can disable invalid options
        echo '<data id="provider_ids" data-postids="" data-regions="'.esc_attr(implode(',', $region_list)).'," data-titles="'.esc_attr($titles).',"></data>';
    }
    wp_die();
}
// provider filter with title only
/**
 * @param  mixed  $atts
 */
function uamswp_provider_title_ajax_filter_shortcode($atts): string|false
{
    $a = shortcode_atts([
        // Text that is not a number reads as the provider id 0, as an empty value does.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        'providers' => '',
    ], uamswp_fad_arr($atts));
    $providers = explode(',', $a['providers']);
    /** @var array<int|string, string> $provider_titles */
    $provider_titles = [];
    $provider_titles_list = [];
    foreach ($providers as $provider) {
        if (get_post_status((int) $provider) === 'publish') {

            // Clinical Title

            // Get resident values

            $provider_resident = uamswp_provider_is_resident($provider);
            $provider_resident_title_name = 'Resident Physician';

            // Get clinical specialty and occupation title values

            // Eliminate PHP errors

            $provider_occupation_title = '';

            if ($provider_resident) {

                // Clinical Specialty

                $provider_specialty = 0;

                // Clinical Occupation Title

                $provider_occupation_title = $provider_resident_title_name;

            } else {

                // Clinical Specialty

                $provider_specialty = get_field('physician_title', $provider);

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

            // Add the value to the Clinical Title dropdown options list

            if ($provider_occupation_title) {

                $provider_titles[uamswp_fad_int($provider_specialty)] = uamswp_fad_str($provider_occupation_title);

            }

        }
    }
    $provider_titles_list = array_unique($provider_titles);
    asort($provider_titles_list);

    // PHP 8 finds a whole-number key unequal to text that is not a number, so the starting value never selects an option.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $provider_title = '';
    if (isset($_COOKIE['_provider_title'])) {
        $provider_title = uamswp_fad_request_text($_COOKIE, '_provider_title');
    }

    ob_start(); ?>

	<div class="ajax-filter" id="provider-title-ajax-filter">
		<h3 class="sr-only">Filter the Providers</h3>
        <form action="" method="get">
            <div class="form-row align-items-center justify-content-center">
                <div class="col-12 mb-4 col-sm-auto mb-sm-0">
                    <label class="sr-only" for="provider_title">Clinical Title</label>
                    <select name="provider_title" id="provider_title" class="form-control">
                        <option value="">Any Clinical Title</option>
						<?php foreach ($provider_titles_list as $key => $title) { ?>
							<option value="<?php echo esc_attr(uamswp_fad_str($key)); ?>"<?php echo (! empty($provider_title) && $key == $provider_title) ? ' selected' : ''; ?>><?php echo esc_html(uamswp_fad_str($title)); ?></option>
						<?php } ?>
                    </select>
                </div>
                <div class="col-auto">
					<input type="hidden" id="providers-ids" name="providers-ids" value="<?php echo esc_attr(implode(',', array_map(absint(...), $providers))); ?>">
				</div>
				<div class="col-auto">
					<input type="button" id="provider_clear" name="provider_clear" value="Reset" class="btn btn-outline-primary">
				</div>
            </div>
        </form>
    </div>
	<hr />
	<?php
    return ob_get_clean();
}
add_shortcode('uamswp_provider_title_ajax_filter', 'uamswp_provider_title_ajax_filter_shortcode');

// Ajax Callback for Provider Titles
add_action('wp_ajax_nopriv_provider_title_ajax_filter', 'provider_title_ajax_filter_callback');
add_action('wp_ajax_provider_title_ajax_filter', 'provider_title_ajax_filter_callback');
function provider_title_ajax_filter_callback(): void
{

    $tax_query = ['relation' => 'AND'];
    $tax_query_title = [];

    // Get data variables
    $provider_title = '';
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_POST['provider_title'])) {
        $provider_title = uamswp_fad_request_text($_POST, 'provider_title');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
    }

    $providers = [];
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- A visitor's request reads public content and writes nothing, and a nonce would break cached pages.
    if (isset($_POST['providers'])) {
        $providers = uamswp_fad_request_text($_POST, 'providers');
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $providers = explode(',', $providers);
    }

    // Build query for regions, based on titles
    if (! empty($provider_title)) {
        $clinical_title = $provider_title;
        $tax_query_title[] = [
            'taxonomy' => 'clinical_title',
            'field' => 'term_id',
            'terms' => $clinical_title,
        ];
        // Merge into full tax query
        $tax_query = array_merge($tax_query, $tax_query_title);

    }

    $args = [
        'post_type' => 'provider',
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__in' => $providers,
        'tax_query' => $tax_query,
    ];

    $search_query = new WP_Query($args);

    if ($search_query->have_posts() && $providers !== []) {
        $provider_ids = uamswp_fad_ids($search_query->posts);
        $title_list = [];
        while ($search_query->have_posts()) {
            $search_query->the_post();
            $id = get_the_ID();
            $title_list[] = get_field('physician_title', $id);
            include UAMS_FAD_PATH.'/templates/loops/physician-card.php';
        }
        // The clinical title field holds a term ID or nothing, and implode() and array_unique() read either as text
        // already, so the map only gives static analysis a list of strings.
        // @pest-mutate-ignore: UnwrapArrayMap
        echo '<data id="provider_ids" data-postids="'.esc_attr(implode(',', $provider_ids)).'," data-titles="'.esc_attr(implode(',', array_unique(array_map(uamswp_fad_str(...), $title_list)))).',"></data>';
    } else {
        // var_dump($args);
        echo '<span class="no-results">Sorry, there are no providers matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
    }
    wp_die();
}
