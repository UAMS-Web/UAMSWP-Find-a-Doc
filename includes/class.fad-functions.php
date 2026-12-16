<?php

declare(strict_types=1);
// Ajax Search Pro modifications
add_filter('asp_results', 'asp_custom_link_meta_results', 1);
/**
 * @param  array<int|string, stdClass>  $results
 * @return array<int|string, stdClass>
 */
function asp_custom_link_meta_results($results)
{

    // Parse through each result item
    $full_name = '';
    $new_desc = '';
    foreach ($results as $k => $v) {
        $v_id = uamswp_fad_int($v->id);
        if (($v->content_type === 'pagepost') && (get_post_type($v_id) === 'provider')) {
            $degrees = get_field('physician_degree', $v_id);
            $degree_list = '';
            $i = 1;
            if ($degrees) {
                foreach (uamswp_fad_arr($degrees) as $degree) {
                    $degree_name = get_term(uamswp_fad_int($degree), 'degree');
                    $degree_list .= uamswp_fad_str(($degree_name->name ?? ''));
                    if (count(uamswp_fad_arr($degrees)) > $i) {
                        $degree_list .= ', ';
                    }
                    $i++;
                }
            }
            // $new_url = '/directory/physician/' . get_post_field( 'post_name', $v->id ) .'/';
            $full_name = uamswp_fad_str(get_field('physician_first_name', $v_id)).' '.(uamswp_fad_str(get_field('physician_middle_name', $v_id)) ? uamswp_fad_str(get_field('physician_middle_name', $v_id)).' ' : '').uamswp_fad_str(get_field('physician_last_name', $v_id)).($degree_list ? ', '.$degree_list : '');
            $new_desc = get_field('physician_short_clinical_bio', $v_id);
        }
        // Change only, if the meta is specified
        // if ( !empty($new_url) )
        //    		$results[$k]->link  = $new_url;
        if (! empty($full_name)) {
            $results[$k]->title = $full_name;
        }
        if (! empty($new_desc)) {
            $results[$k]->content = $new_desc;
        }

        // $new_url = ''; //Reset
        $full_name = ''; // Reset
        $new_desc = ''; // Reset
    }

    return $results;
    // }
}

// Enqueue for Admin

/**
 * @param  mixed  $hook
 */
function uamswp_admin_scripts($hook): void
{

    if (
        in_array($hook, ['post.php', 'edit-tags.php', 'term.php']) // Taxonomy term
    ) {

        wp_enqueue_script('acf-admin-js', UAMS_FAD_ROOT_URL.'admin/js/acf-admin.js', ['jquery'], null, true);
        wp_enqueue_script('medline-acf-js', UAMS_FAD_ROOT_URL.'admin/js/acf-medline.js', ['jquery'], null, true);
        // wp_enqueue_stylesheet( 'plugin-main-style', plugins_url( 'css/plugin-main.css', dirname( __FILE__) ) );

    }

    // if (
    // 	$hook == 'term.php'
    // 	||
    // 	$hook == 'edit-tags.php'
    // ) {
    //
    // 	wp_enqueue_script( 'medline-acf-js', UAMS_FAD_ROOT_URL . 'admin/js/acf-medline.js', array('jquery'), null, true );
    //
    // }

}

add_action('admin_enqueue_scripts', 'uamswp_admin_scripts');

// pubmed finder
new pubmed_field_on_change;

class pubmed_field_on_change
{
    public function __construct()
    {
        // enqueue js extension for acf
        // do this when ACF in enqueuing scripts
        add_action('acf/input/admin_enqueue_scripts', [$this, 'enqueue_script']);
        // ajax action for loading values
        add_action('wp_ajax_load_content_from_pubmed', [$this, 'load_content_from_pubmed']);
    } // end public function __construct

    public function load_content_from_pubmed(): bool
    {
        // this is the ajax function that gets the related values and returns them

        // check for our other required values
        if (! isset($_POST['pmid'])) {
            // echo json_encode(false);
            uamswp_fad_exit();
        }

        $idstr = intval(uamswp_fad_str($_POST['pmid'])); // '22703441';

        // make json api call
        $host = 'http://eutils.ncbi.nlm.nih.gov/entrez/eutils/esummary.fcgi?db=pubmed&retmode=json&id={IDS}';
        // insert the pmid
        // The file declares no strict types, so the integer is turned into text by str_replace() itself.
        // @pest-mutate-ignore: RemoveStringCast
        $url = str_replace('{IDS}', (string) $idstr, $host);
        // get json data
        $request = wp_remote_get($url);

        $json = wp_remote_retrieve_body($request);
        if (is_wp_error($request)) {
            return false; // Bail early
        }

        // make the data readable
        /** @var object{result: stdClass} $obj */
        $obj = json_decode($json);

        // Get values
        /** @var stdClass $result */
        $result = $obj->result->$idstr;
        $title = uamswp_fad_str($result->title);
        // create authors array, just in case
        $authors = [];
        $authorlist = '';
        // $last_author = end(array_keys($result->authors)); // unused
        /** @var array<int, stdClass> $result_authors */
        $result_authors = uamswp_fad_arr($result->authors);
        foreach ($result_authors as $author) {
            $name = uamswp_fad_str($author->name);
            $authors[] = $name;
            $authorlist .= $name;
            if (next($result_authors) === false) {
                $authorlist .= '.';
            } else {
                $authorlist .= ', ';
            }
        }
        $source = uamswp_fad_str($result->source);
        $volume = uamswp_fad_str($result->volume);
        $issue = uamswp_fad_str($result->issue);
        $pages = uamswp_fad_str($result->pages);
        $date = uamswp_fad_str($result->pubdate);
        $doi = uamswp_fad_str($result->elocationid);

        // create full reference
        if ($title !== '') {
            $full = $authorlist.' '.$title.' '.$source.'. '.$date.'; ';
            $full .= $volume.'('.$issue.'):'.$pages.'. '.$doi.' PMID: '.$idstr.'. <br/> View in Pubmed: <a href="https://www.ncbi.nlm.nih.gov/pubmed/'.$idstr.'" target="_blank">'.$idstr.'</a>';
        } else {
            $full = '';
        }

        // put all the values into an array and return it as json
        $array = [
            'full' => htmlentities($full),
            'title' => $title,
            'authors' => $authors,
            'url' => $url,
            'id' => $result->uid,
        ];
        echo json_encode($array);
        uamswp_fad_exit();
        // }

    } // end public function load_content_from_relationship

    public function enqueue_script(): void
    {
        // enqueue acf extenstion

        // only enqueue the script on the post page where it needs to run
        /* *** THIS IS IMPORTANT
               ACF uses the same scripts as well as the same field identification
               markup (the data-key attribute) if the ACF field group editor
               because of this, if you load and run your custom javascript on
               the field group editor page it can have unintended side effects
               on this page. It is important to always make sure you're only
               loading scripts where you need them.
        */

        // the handle should be changed to your own unique handle
        $handle = 'pubmed_field_on_change';

        // I'm using this method to set the src because
        // I don't know where this file will be located
        // you should alter this to use the correct functions
        // to get the theme, template or plugin path
        // to set the src value to point to the javascript file
        $src = UAMS_FAD_ROOT_URL.'/assets/js/acf-pubmed.js';
        // make this script dependent on acf-input
        $depends = ['acf-input'];

        wp_register_script($handle, $src, $depends);

        wp_enqueue_script($handle);
    } // end public function enqueue_script

} // end class my_dynmamic_field_on_relationship

// Pubmed API shortcode
// Example: [pubmed terms="Chernoff%20R%5BAuthor%5D" count="10"]
function fad_script_register(): void
{
    global $post_type;
    if (! is_admin()) {
        wp_register_script('pubmed-api', UAMS_FAD_ROOT_URL.'assets/js/pubmed-api-async.js', ['jquery'], null, true);
    }
    if ((is_single() && ($post_type === 'location'))) {
        wp_enqueue_style('leaflet-css', UAMS_FAD_ROOT_URL.'assets/leaflet/leaflet.css', [], '1.1', 'all');
        wp_enqueue_script('leaflet-js', UAMS_FAD_ROOT_URL.'assets/leaflet/leaflet.js', [], null, false);
    }
    if ((is_archive() && (($post_type === 'provider') || ($post_type === 'location')))) {
        wp_enqueue_script('mobile-filter-toggle', UAMS_FAD_ROOT_URL.'assets/js/mobile-filter-toggle.js', ['jquery'], null, false);
    }
    wp_enqueue_style('fad-app-css', UAMS_FAD_ROOT_URL.'assets/css/app.css', [], UAMS_FAD_VERSION, 'all');
    wp_enqueue_style('fad-css', UAMS_FAD_ROOT_URL.'assets/css/style.css', [], UAMS_FAD_VERSION, 'all');
}
add_action('wp_enqueue_scripts', 'fad_script_register');
/**
 * @param  mixed  $atts
 */
function uams_pubmed_shortcode($atts): string
{

    /* call the javascript to support the api */
    wp_enqueue_script('pubmed-api');

    $atts = shortcode_atts([
        'terms' => '',
        'count' => '20',
    ], uamswp_fad_arr($atts), 'pubmed');

    return "<ul class=\"pubmed-list\" data-terms=\"{$atts['terms']}\" data-count=\"{$atts['count']}\"></ul>";
}
add_shortcode('pubmed', 'uams_pubmed_shortcode');

// Admin Columns
add_filter('manage_provider_posts_columns', 'posts_provider_columns', 10);
add_action('manage_provider_posts_custom_column', 'posts_provider_custom_columns', 10, 2);

/**
 * @param  array<string, string>  $columns
 * @return array<string, string>
 */
function posts_provider_columns($columns): array
{
    $custom_columns = [];
    $title = 'title';
    foreach ($columns as $key => $value) {
        if ($key === $title) {
            $custom_columns['provider_post_thumbs'] = __('Headshot');   // Move before title column
        }
        $custom_columns[$key] = $value;
    }

    return $custom_columns;
}

/**
 * @param  mixed  $column_name
 * @param  mixed  $id
 */
function posts_provider_custom_columns($column_name, $id): void
{
    if ($column_name === 'provider_post_thumbs') {
        echo get_the_post_thumbnail(uamswp_fad_int($id), [80, 80]);
    }
}

/**
 * @param  array<string, array{interval: int, display: string}>  $schedules
 * @return array<string, array{interval: int, display: string}>
 */
function uamswp_cron_every_two_hours($schedules)
{
    // 2 hours * 60 minutes * 60 seconds = 7200 seconds
    $schedules['every_two_hours'] = [
        'interval' => 7200,
        'display' => esc_html__('Every 2 Hours'),
    ];

    return $schedules;
}
add_filter('cron_schedules', 'uamswp_cron_every_two_hours');

// NRC JSON API Call
// function wp_nrc_cached_api( $npi ) {
// 	// Namespace in case of collision, since transients don't support groups like object caching.
// 	$url = 'https://transparency.nrchealth.com/widget/api/org-profile/uams/npi/' . $npi . '/6';
// 	$cache_key = 'nrc_backup_' . $npi;
// 	$request = get_transient( $cache_key );

// 	if ( false === $request ) {
// 		$request = wp_remote_retrieve_body( wp_remote_get( $url ) );

// 		if ( is_wp_error( $request ) ) {
// 			// Cache failures for a short time, will speed up page rendering in the event of remote failure.
// 			set_transient( $cache_key, $request, MINUTE_IN_SECONDS * 15 );
// 		} else {
// 			// Success, cache for a longer time.
// 			set_transient( $cache_key, $request, DAY_IN_SECONDS );
// 		}
// 	}
// 	return $request;
// }

/**
 * 1. Safe API Fetcher with Correct JSON Parsing
 *
 * @param  string  $url
 * @param  int  $max_retries
 * @param  int  $delay_seconds
 * @return mixed
 */
function fetch_pg_api_with_retry($url, $max_retries = 3, $delay_seconds = 2)
{
    $attempts = 0;
    $token = wp_pg_get_token();  // PressGaney requires Access-Token

    while ($attempts < $max_retries) {
        $attempts++;

        $response = wp_remote_get($url, [
            'timeout' => 15,
            'headers' => [
                'Content-Type' => 'application/json',
                'Access-Token' => $token,
            ],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = uamswp_fad_arr(json_decode($response_body, true));

        // Check if we hit the 429 Spike Arrest
        $data_code = uamswp_fad_arr($data['status'] ?? null)['code'] ?? null;
        $is_rate_limited = ($response_code === 429 || $data_code == 429);

        if ($is_rate_limited) {
            if ($attempts < $max_retries) {
                sleep($delay_seconds * $attempts);

                continue;
            }

            return new WP_Error('pg_rate_limited', 'PressGaney API rate limited after max retries.');
        }

        // Non-200 that isn't a rate limit — treat as failure, don't cache it as data
        if ($response_code !== 200) {
            return new WP_Error('pg_bad_response', "Unexpected response code: {$response_code}", $response_body);
        }

        // Malformed JSON — bail rather than store garbage
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('pg_json_error', 'Failed to decode PressGaney response: '.json_last_error_msg());
        }

        return $data; // decoded array
    }

    return false;
}

/**
 * 2. Automatic Cron Scheduler (No Activation Hook Required)
 * This hooks into 'init' and verifies the cron event exists.
 */
add_action('init', 'uamswp_fad_check_and_schedule_cron');

function uamswp_fad_check_and_schedule_cron(): void
{
    // Only check in the admin dashboard to save server resources
    if (is_admin()) {
        if (! wp_next_scheduled('uamswp_provider_pg_sync_hook')) {
            wp_schedule_event(time(), 'every_two_hours', 'uamswp_provider_pg_sync_hook');
        }
    }
}

/**
 * 3. Hook the Action and Run the Data Sync
 */
add_action('uamswp_provider_pg_sync_hook', 'sync_provider_pg_data');

function sync_provider_pg_data(): void
{
    $count = 10;
    $lock_key = 'uamswp_pg_sync_lock';

    // A full run can outlast the schedule interval under rate limiting; never overlap two runs.
    if (get_transient($lock_key)) {
        return;
    }

    $providers = get_posts([
        'post_type' => 'provider',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);

    if (empty($providers)) {
        return;
    }

    set_transient($lock_key, time(), 2 * HOUR_IN_SECONDS);

    foreach (uamswp_fad_ids($providers) as $provider_id) {
        // Using get_field assumes Advanced Custom Fields (ACF) is active
        $npi = absint(uamswp_fad_str(get_field('physician_npi', $provider_id)));
        if (! $npi) {
            continue;
        }

        $api_url = add_query_arg(
            [
                'personId' => $npi,
                'perPage' => $count,
                'days' => 540,
                'additionalFields' => 'reviewSummary',
            ],
            'https://api1.consumerism.pressganey.com/api/bsr/comments'
        );

        $external_data = fetch_pg_api_with_retry($api_url);

        if (is_wp_error($external_data)) {
            // Keep the last good payload; a failed fetch is not review data.
            error_log(sprintf('UAMSWP Find-a-Doc: Press Ganey sync skipped provider %d: %s', $provider_id, $external_data->get_error_message()));

            if ($external_data->get_error_code() === 'pg_rate_limited') {
                // The upstream quota is exhausted; stop this run and let the next scheduled run retry.
                break;
            }
        } elseif ($external_data) {
            update_post_meta($provider_id, '_syndicated_api_data', $external_data);
        }

        // Standard half-second pause to prevent our own cron loop from trigger a SpikeArrest
        usleep(500000);
    }

    delete_transient($lock_key);
}

// Clear the sync when the plugin is deactivated so the event does not keep firing.
register_deactivation_hook(UAMS_FAD_PATH.'uamswp-find-a-doc.php', function (): void {
    wp_clear_scheduled_hook('uamswp_provider_pg_sync_hook');
    delete_transient('uamswp_pg_sync_lock');
});

// Get PressGaney Access Token
/**
 * @return mixed
 */
function wp_pg_get_token()
{
    $pg_cache_key = 'pg_api_token';
    $pg_token = get_transient($pg_cache_key);
    if (! $pg_token) {
        // PressGaney API credentials are read at runtime from server-side
        // configuration -- never hardcoded here. Define them in wp-config.php:
        //     define( 'UAMSWP_PG_APP_ID', '...' );
        //     define( 'UAMSWP_PG_APP_SECRET', '...' );
        // or provide them via the UAMSWP_PG_APP_ID / UAMSWP_PG_APP_SECRET
        // environment variables. The previously committed credential remains in
        // git history and must be rotated by the site owner.
        $pg_app_id = defined('UAMSWP_PG_APP_ID') ? UAMSWP_PG_APP_ID : getenv('UAMSWP_PG_APP_ID');
        $pg_app_secret = defined('UAMSWP_PG_APP_SECRET') ? UAMSWP_PG_APP_SECRET : getenv('UAMSWP_PG_APP_SECRET');

        // Fail safe: without both credentials, do not call the API with empty
        // or placeholder values. Return the (missing) token as before.
        if (empty($pg_app_id) || empty($pg_app_secret)) {
            return $pg_token;
        }

        $pg_token_url = add_query_arg(
            [
                'appId' => $pg_app_id,
                'appSecret' => $pg_app_secret,
            ],
            'https://api1.consumerism.pressganey.com/api/service/v1/token/create'
        );

        $pg_response = wp_remote_post($pg_token_url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'Access-Token' => 'Content-Type',
            ],
        ]);
        $pg_status_code = (int) wp_remote_retrieve_response_code($pg_response);
        $pg_body = wp_remote_retrieve_body($pg_response);
        $pg_data = uamswp_fad_arr(json_decode($pg_body, true));
        if ($pg_status_code === 200 && $pg_data) {
            // Process data
            set_transient($pg_cache_key, $pg_data['accessToken'], MINUTE_IN_SECONDS * 25);
            $pg_token = $pg_data['accessToken'];
        }
    }

    return $pg_token;
}

// PressGaney JSON API Call
/**
 * @param  int|string  $npi
 * @param  int|string  $count
 * @return mixed
 */
function wp_pg_cached_api($npi, $count = 6)
{
    // PressGaney requires Access-Token to retrieve data
    $token = wp_pg_get_token();

    // Namespace in case of collision, since transients don't support groups like object caching.
    $url = 'https://api1.consumerism.pressganey.com/api/bsr/comments?personId='.$npi.'&perPage='.$count.'&days=540';
    $cache_key = 'pg_'.$npi;
    $request = get_transient($cache_key);

    if ($request === false || (is_array($request) && (uamswp_fad_arr($request['status'] ?? null)['code'] !== '200'))) {
        $request = wp_remote_get($url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'Access-Token' => $token,
            ],
        ]);

        // Check for WordPress errors first
        if (is_wp_error($request)) {
            return false;
        }

        $response_code = wp_remote_retrieve_response_code($request);
        $response_body = wp_remote_retrieve_body($request);
        $data = uamswp_fad_arr(json_decode($response_body, true));
        // CRITICAL: Check if Spike Arrest or Rate Limit was hit
        $data_code = uamswp_fad_arr($data['status'] ?? null)['code'] ?? null;
        if ($response_code === 429 || $data_code == 429) {
            // DO NOT cache this. Fail gracefully or serve the OLD cache if available.
            return false;
            // set_transient( $cache_key, $response_body, MINUTE_IN_SECONDS );
        } else {
            // Success, cache for a longer time.
            set_transient($cache_key, $response_body, MINUTE_IN_SECONDS * 15);
        }
    } else {
        $response_body = get_transient($cache_key);
    }

    return $response_body;
}

add_action('wp_ajax_pg_ajax_api_action', 'pg_ajax_api');
add_action('wp_ajax_nopriv_pg_ajax_api_action', 'pg_ajax_api');
function pg_ajax_api(): void
{
    check_ajax_referer('pg_pagination_posts', 'nonce');

    $post_id = isset($_POST['post_id']) ? absint(uamswp_fad_str(wp_unslash($_POST['post_id']))) : 0;
    $current_page = isset($_POST['page']) ? max(1, absint(uamswp_fad_str(wp_unslash($_POST['page'])))) : 1;

    // Only published providers have public reviews; the NPI is read server-side so the caller cannot choose it.
    if (! $post_id || get_post_type($post_id) !== 'provider' || get_post_status($post_id) !== 'publish') {
        wp_send_json_error('invalid request', 400);
    }

    $npi = absint(uamswp_fad_str(get_field('physician_npi', $post_id)));
    if (! $npi) {
        wp_send_json_error('invalid request', 400);
    }

    // PressGaney requires Access-Token to retrieve data
    $token = wp_pg_get_token();
    if (! $token) {
        wp_send_json_error('upstream unavailable', 502);
    }

    $url = add_query_arg(
        [
            'personId' => $npi,
            'perPage' => 10,
            'days' => 540,
            'page' => $current_page,
        ],
        'https://api1.consumerism.pressganey.com/api/bsr/comments'
    );

    $response = wp_remote_get($url, [
        'timeout' => 15,
        'headers' => [
            'Content-Type' => 'application/json',
            'Access-Token' => $token,
        ],
    ]);

    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        wp_send_json_error('upstream unavailable', 502);
    }

    $pg_rating_data = uamswp_fad_arr(json_decode(wp_remote_retrieve_body($response), true));
    $pg_entities = uamswp_fad_arr(uamswp_fad_arr($pg_rating_data['data'] ?? null)['entities'] ?? null);
    $reviews = uamswp_fad_arr(uamswp_fad_arr($pg_entities[0] ?? null)['comments'] ?? null);

    foreach ($reviews as $review) {
        $review = uamswp_fad_arr($review);
        $rating = uamswp_fad_float(uamswp_fad_arr($review['overallRating'] ?? null)['value'] ?? 0);
        $comment = uamswp_fad_str($review['comment'] ?? '');
        $when = isset($review['mentionTime']) ? strtotime(uamswp_fad_str($review['mentionTime'])) : false;
        ?>
		<div class="card">
			<div class="card-header bg-transparent">
				<div class="rating rating-center" aria-label="Average Rating">
					<div class="star-ratings-sprite"><div class="star-ratings-sprite-percentage" style="width: <?php echo esc_attr((string) ($rating / 5 * 100)); ?>%;"></div></div>
					<div class="ratings-score-lg" itemprop="ratingValue"><?php echo esc_html((string) $rating); ?><span class="sr-only"> out of 5</span></div>
				</div>
			</div>
			<div class="card-body">
				<h4 class="sr-only">Comment</h4>
				<p class="card-text"><?php echo esc_html($comment); ?></p>
			</div>
			<div class="card-footer bg-transparent text-muted small">
				<h4 class="sr-only">Date</h4>
				<?php echo $when ? esc_html(date('M d, Y', $when)) : ''; ?>
			</div>
		</div>
		<?php
    }

    wp_die();
}

/**
 * @param  array<string, mixed>  $args
 * @param  array<string, mixed>  $field
 * @param  int  $post
 * @return array<string, mixed>
 */
function limit_to_post_parent($args, $field, $post)
{

    $args['post_parent'] = 0;
    // $args['post_status'] = 'publish';
    $args['post__not_in'] = [$post];

    return $args;
}

add_action('admin_init', 'uamswp_remove_genesis_term_meta', 11); // hook in after genesis adds the tax meta
function uamswp_remove_genesis_term_meta(): void
{
    $taxonomies = ['condition', 'treatment', 'portal'];
    foreach ($taxonomies as $taxonomy) {
        remove_action("{$taxonomy}_edit_form", 'genesis_taxonomy_archive_options', 10);
        remove_action("{$taxonomy}_edit_form", 'genesis_taxonomy_seo_options', 10);
        remove_action("{$taxonomy}_edit_form", 'genesis_taxonomy_layout_options', 10);
        //  add_action( "{$taxonomy}_edit_form", 'genesis_taxonomy_archive_options', 20, 2 );
        //  add_action( "{$taxonomy}_edit_form", 'genesis_taxonomy_seo_options', 20, 2 );
        //  add_action( "{$taxonomy}_edit_form", 'genesis_taxonomy_layout_options', 20, 2 );
        add_action("{$taxonomy}_edit_form", 'remove_description_form');
        add_action("{$taxonomy}_add_form", 'remove_description_form');
    }
}
function remove_description_form(): void
{
    echo '<style> .term-description-wrap { display:none; } </style>';
}

add_filter('manage_edit-condition_columns', function ($columns) {
    if (isset(uamswp_fad_arr($columns)['description'])) {
        /** @var array<string, mixed> $columns */
        unset($columns['description']);
    }

    return $columns;
});
add_filter('manage_edit-treatment_columns', function ($columns) {
    if (isset(uamswp_fad_arr($columns)['description'])) {
        /** @var array<string, mixed> $columns */
        unset($columns['description']);
    }

    return $columns;
});

/* Relevanssi Functions */
add_filter('relevanssi_tax_term_additional_content', 'rlv_tax_excerpt_term_fields', 10, 2);
add_filter('relevanssi_pre_excerpt_content', 'rlv_tax_excerpt_term_fields', 10, 2);
/**
 * @param  mixed  $content
 * @param  stdClass  $term
 * @return mixed
 */
function rlv_tax_excerpt_term_fields($content, $term)
{
    if (! isset($term->term_id)) {
        return $content;
    }    // not a taxonomy term, skip
    if (isset($term->term_id) && ! isset($term->taxonomy)) {
        // this is excerpt-building, where the taxonomy is in $term->post_type
        $term->taxonomy = $term->post_type;
    }
    $content = uamswp_fad_str($content);
    $post_id = uamswp_fad_str($term->taxonomy).'_'.uamswp_fad_str($term->term_id);
    if (get_field('condition_alternate', $post_id) || get_field('condition_content', $post_id)) {
        $content .= uamswp_fad_str(get_field('condition_alternate', $post_id));
        $content .= ' '.uamswp_fad_str(get_field('condition_content', $post_id));
    }
    if (get_field('treatment_procedure_alternate', $post_id) || get_field('treatment_procedure_content', $post_id)) {
        $content .= uamswp_fad_str(get_field('treatment_procedure_alternate', $post_id));
        $content .= ' '.uamswp_fad_str(get_field('treatment_procedure_content', $post_id));
    }

    return $content;
}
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
    $page = $_POST['page'];
    // $type = (isset($_POST["posttype"])) ? $_POST["posttype"] : 'post'; // Assume its post if not set

    header('Content-Type: text/html');
    // if ('post' == $type) {
    $ids = $_POST['postid'] ?? '';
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

/**
 * @param  string  $code
 * @param  string  $type
 * @return mixed
 */
function get_medline_api_data($code, $type)
{
    // if ( 'none' == $type ) {
    // 	 //
    // }
    // Build the $id
    $id = 'medline-api-'.$type.'-'.$code;

    // Get API data
    $transient = get_transient($id);

    if (! empty($transient)) {

        return $transient;

    }
    $url = 'https://connect.medlineplus.gov/service?';
    $arguments = [];
    if ($type === 'icd') {
        $arguments = [
            'mainSearchCriteria.v.cs' => '2.16.840.1.113883.6.90',
            'knowledgeResponseType' => 'application/javascript',
            'mainSearchCriteria.v.c' => $code,
        ];
    } elseif ($type === 'ndc') {
        $arguments = [
            'mainSearchCriteria.v.cs' => '2.16.840.1.113883.6.69',
            'knowledgeResponseType' => 'application%2Fjavascript',
            'mainSearchCriteria.v.c' => $code,
        ];
    } elseif ($type === 'lonic') {
        $arguments = [
            'mainSearchCriteria.v.cs' => '2.16.840.1.113883.6.1',
            'knowledgeResponseType' => 'application%2Fjavascript',
            'mainSearchCriteria.v.c' => $code,
        ];
    }
    $url_parameters = [];
    foreach ($arguments as $key => $value) {
        $url_parameters[] = $key.'='.$value;
    }
    $url .= implode('&', $url_parameters);
    // echo $url .'<br/>';
    $response = wp_remote_retrieve_body(wp_remote_get($url));
    $response = str_replace('None(', '', $response);
    $response = str_replace('});', '}', $response);
    // var_dump( $response );
    // Note that we decode the body's response since it's the actual JSON feed.
    // A body that is not JSON decodes to null; json_decode() throws nothing without JSON_THROW_ON_ERROR.
    $json = json_decode($response);
    set_transient($id, $json, DAY_IN_SECONDS);

    return $json;
}
/**
 * @param  string  $code
 * @param  string  $type
 */
function display_medline_api_data($code, $type): void
{
    // Get data for api
    $json = get_medline_api_data($code, $type);

    // The stored feed is an object tree; read it as arrays, which the code below can type.
    // The file declares no strict types, so json_decode() reads the false of a failed encoding as empty text and decodes nothing, as the cast does.
    // @pest-mutate-ignore: RemoveStringCast
    $feed = uamswp_fad_arr(uamswp_fad_arr(json_decode((string) wp_json_encode($json), true))['feed'] ?? null);
    $entry = uamswp_fad_arr($feed['entry'] ?? null);
    // echo (count($entry->title));
    if (isset($entry['title'])) {
        // echo ('<h2>'. $entry->title->_value .'</h2>');
        // echo '<br>';
        $summary = uamswp_fad_arr($entry['summary'] ?? null);
        $href = uamswp_fad_str(uamswp_fad_arr($entry['link'] ?? null)['href'] ?? '');
        echo '<p>'.uamswp_fad_str($summary['_value'] ?? '').'</p>';
        echo '<div class="cite">';
        echo '<p><em>Courtesy of <a href="https://medlineplus.gov/">MedlinePlus</a> from the <a href="https://www.nlm.nih.gov/">National Library of Medicine</a>.</em></p>';
        echo '<p><strong>Syndicated Content Details:</strong><br />';
        echo 'Source URL: <a href="'.esc_url($href).'">'.esc_html($href).'</a><br />';
        echo 'Source Agency: <a href="https://www.nlm.nih.gov/">National Library of Medicine</a></p>';
        echo '</div>';
    } else {
        // Counting down never ends the loop, so a test can only see a timeout; starting one early or ending one late reads an entry that is not there, which has no link and prints nothing.
        // @pest-mutate-ignore: PostIncrementToPostDecrement, SmallerToSmallerOrEqual, DecrementInteger
        for ($a = 0; $a < count($entry); $a++) {
            $item = uamswp_fad_arr($entry[$a] ?? null);
            // Without a link the entry prints nothing, whatever text stands in for the address.
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $href = uamswp_fad_str(uamswp_fad_arr($item['link'] ?? null)['href'] ?? '');
            if (str_contains($href, 'medlineplus.gov')) {
                if ($a) {
                    echo '<h2>'.uamswp_fad_str(uamswp_fad_arr($item['title'] ?? null)['_value'] ?? '').'</h2>'; // Add heading if there is more than one
                }
                echo '<p>'.uamswp_fad_str(uamswp_fad_arr($item['summary'] ?? null)['_value'] ?? '').'</p>';
                echo '<div class="cite">';
                echo '<p><em>Courtesy of <a href="https://medlineplus.gov/">MedlinePlus</a> from the <a href="https://www.nlm.nih.gov/">National Library of Medicine</a>.</em></p>';
                echo '<p><strong>Syndicated Content Details:</strong><br />';
                echo 'Source URL: <a href="'.esc_url($href).'">'.esc_html($href).'</a><br />';
                echo 'Source Agency: <a href="https://www.nlm.nih.gov/">National Library of Medicine</a></p>';
                echo '</div>';
            }
        }
    }
}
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
    if (isset($_COOKIE['wp_filter_region']) || isset($_GET['_filter_region'])) {
        $provider_region = $_GET['_filter_region'] ?? $_COOKIE['wp_filter_region'];
    }
    // PHP 8 finds a whole-number key unequal to text that is not a number, so the starting value never selects an option.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $provider_title = '';
    if (isset($_COOKIE['_provider_title'])) {
        $provider_title = $_COOKIE['_provider_title'];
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
							<option value="<?= $key; ?>"<?php echo (! empty($provider_title) && $key == $provider_title) ? ' selected' : ''; ?>><?= $title; ?></option>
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
							<option value="<?php echo $region->slug; ?>"<?php echo in_array($region->term_id, $provider_regions, true) ? '' : ' disabled'; ?><?php echo ($region->slug === $provider_region) ? ' selected' : ''; ?>><?php echo $region->name; ?></option>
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
        $provider_title = $_COOKIE['_provider_title'];
    } elseif (isset($_POST['provider_title'])) {
        $provider_title = sanitize_text_field(uamswp_fad_str($_POST['provider_title']));
    }

    $provider_region = '';
    if (isset($_GET['_filter_region'])) {
        // Filter this request by the query-string region as well: setcookie() does not add it to $_COOKIE.
        $provider_region = htmlspecialchars(uamswp_fad_str($_GET['_filter_region']));
        setcookie('wp_filter_region', $provider_region, ['expires' => 0, 'path' => '/', 'domain' => uamswp_fad_str($_SERVER['HTTP_HOST'] ?? '')]);
    } elseif (isset($_COOKIE['wp_filter_region'])) {
        $provider_region = $_COOKIE['wp_filter_region'];
    } elseif (isset($_POST['provider_region'])) {
        $provider_region = sanitize_text_field(uamswp_fad_str($_POST['provider_region']));
    }

    $providers = [];
    if (isset($_POST['providers'])) {
        $providers = sanitize_text_field(uamswp_fad_str($_POST['providers']));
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
        echo '<data id="provider_ids" data-postids="'.implode(',', $provider_ids).'," data-regions="'.implode(',', $region_list).'," data-titles="'.$titles.',"></data>';
        // var_dump($tax_query_title);
        // var_dump($tax_query_region);
        // var_dump($tax_query);
    } else {
        // var_dump($args);
        echo '<span class="no-results">Sorry, there are no providers matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
        // Still output availability data so the UI can disable invalid options
        echo '<data id="provider_ids" data-postids="" data-regions="'.implode(',', $region_list).'," data-titles="'.$titles.',"></data>';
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
        $provider_title = $_COOKIE['_provider_title'];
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
							<option value="<?= $key; ?>"<?php echo (! empty($provider_title) && $key == $provider_title) ? ' selected' : ''; ?>><?= $title; ?></option>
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
    if (isset($_POST['provider_title'])) {
        $provider_title = sanitize_text_field(uamswp_fad_str($_POST['provider_title']));
    }

    $providers = [];
    if (isset($_POST['providers'])) {
        $providers = sanitize_text_field(uamswp_fad_str($_POST['providers']));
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
        echo '<data id="provider_ids" data-postids="'.implode(',', $provider_ids).'," data-titles="'.implode(',', array_unique(array_map(uamswp_fad_str(...), $title_list))).',"></data>';
    } else {
        // var_dump($args);
        echo '<span class="no-results">Sorry, there are no providers matching your filter criteria. Please adjust your filter options or reset the filters.</span>';
    }
    wp_die();
}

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
    if (isset($_COOKIE['wp_filter_region']) || isset($_GET['_filter_region'])) {
        $location_region = $_GET['_filter_region'] ?? $_COOKIE['wp_filter_region'];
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
							<option value="<?php echo $region->slug; ?>"<?php echo in_array((string) $region->term_id, $location_regions_ids, true) ? '' : ' disabled'; ?><?php echo ($region->slug === $location_region) ? ' selected' : ''; ?>><?php echo $region->name; ?></option>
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
    if (isset($_GET['_filter_region'])) {
        // Filter this request by the query-string region as well: setcookie() does not add it to $_COOKIE.
        $location_region = htmlspecialchars(uamswp_fad_str($_GET['_filter_region']));
        setcookie('wp_filter_region', $location_region, ['expires' => 0, 'path' => '/', 'domain' => uamswp_fad_str($_SERVER['HTTP_HOST'] ?? '')]);
    } elseif (isset($_COOKIE['wp_filter_region'])) {
        $location_region = $_COOKIE['wp_filter_region'];
    } elseif (isset($_POST['location_region'])) {
        $location_region = sanitize_text_field(uamswp_fad_str($_POST['location_region']));
    }

    $locations = [];
    if (isset($_POST['locations'])) {
        $locations = sanitize_text_field(uamswp_fad_str($_POST['locations']));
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
        echo '<data id="location_ids" data-postids="'.implode(',', $location_ids).'," data-regions="'.implode(',', $region_list).',"></data>';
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
        if (isset($_GET['_filter_region'])) {
            $trenchQS = $_GET['_filter_region'];
        }
        if ((isset($trench) && $trench) || $trenchQS) {
            $region = ($trench instanceof WP_Term ? uamswp_fad_str($trench->slug) : '') ?: htmlspecialchars(uamswp_fad_str($trenchQS));
            ?>
			<script type="text/javascript">
				// Set cookie to expire at end of session
    			document.cookie = "wp_filter_region=<?php echo uamswp_fad_str($region); ?>; path=/; domain="+window.location.hostname;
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

    $pid = isset($_POST['pid']) ? absint(uamswp_fad_str(wp_unslash($_POST['pid']))) : 0;
    $schedule_key = isset($_POST['schedule_options']) ? absint(uamswp_fad_str(wp_unslash($_POST['schedule_options']))) : 0;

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

// Remove unused / overly agressive scripts
function uamswp_fad_disable_scripts(): void
{
    // Add pages Ajax Search is used
    if (! is_post_type_archive('location') && ! is_post_type_archive('provider') && ! is_post_type_archive('clinical-resource')) {
        wp_dequeue_script('wd-asp-async-loader');
        wp_dequeue_script('wd-asp-ajaxsearchpro');
    }
}

add_action('wp_enqueue_scripts', 'uamswp_fad_disable_scripts', 100);

// Convert text string to HTML attribute-friendly text string
/**
 * @param  mixed  $input
 */
function uamswp_attr_conversion($input): string
{

    $input_attr = is_array($input) ? '' : uamswp_fad_str(($input ?? ''));

    if (empty($input_attr)) {
        return '';
    }

    $input_attr = str_replace('&nbsp;', ' ', $input_attr); // Replace non-breaking space with normal space
    $input_attr = str_replace('&#8220;', "'", $input_attr); // Replace left double quotation mark with normal space
    $input_attr = str_replace('&#8221;', "'", $input_attr); // Replace right double quotation mark with normal space
    $input_attr = str_replace('&#8216;', "'", $input_attr); // Replace left single quotation mark with normal space
    $input_attr = str_replace('&#8217;', "'", $input_attr); // Replace right single quotation mark with normal space
    $input_attr = str_replace('"', "'", $input_attr); // Replace double quotes with single quote
    // The entities are decoded again two lines down, so the flags only change how quotes travel between them.
    // @pest-mutate-ignore: IncrementInteger
    $input_attr = htmlentities($input_attr, 0, 'UTF-8'); // Convert all applicable characters to HTML entities
    $input_attr = str_replace('&nbsp;', ' ', $input_attr); // Replace non-breaking space with normal space
    $input_attr = html_entity_decode($input_attr); // Convert HTML entities to their corresponding characters

    return $input_attr;

}

// Resolve which post supplies each address and parking component for a location
/**
 * A location with a parent location inherits that parent's street address,
 * its facility, its floor and suite within that facility, its entrance map
 * pin, its parking and its directions. A child may override any of those six
 * groups independently, through the toggles on its own Address and Parking
 * Information tabs.
 *
 * The hierarchy is two levels deep by construction -- the Parent Location
 * picker is filtered to top-level locations by limit_post_top_level() in
 * class.fad-acf-functions.php -- so this resolves in a single hop rather than
 * walking a chain.
 *
 * Every returned value is the post ID to read that component group from: the
 * location's own ID where it overrides the group or has no parent, and the
 * parent's ID where it inherits.
 *
 * @param  int|WP_Post  $post_id  Location to resolve. Defaults to the current post.
 * @return array<mixed> {
 *
 * @type int $self       The location's own ID.
 * @type int $parent     The parent location's ID, or 0 when top-level.
 * @type int $street     location_address_1, _city, _state, _zip, _region
 *           -- where the building stands.
 * @type int $facility   location_building_query, _building -- which
 *           building. Separate from the street address
 *           because a parent that is itself the facility
 *           names none, while its children must name it.
 * @type int $unit       location_building_floor, _suite -- where inside
 *           that building.
 * @type int $map        location_map.
 * @type int $parking    location_parking_map, location_parking.
 * @type int $directions location_direction.
 *           }
 */
function uamswp_fad_location_source_ids($post_id = 0)
{

    $post_id = $post_id instanceof WP_Post ? $post_id->ID : (int) $post_id;

    if (! $post_id) {
        $post_id = (int) get_the_ID();
    }

    if (! $post_id) {
        return [
            'self' => 0,
            'parent' => 0,
            'street' => 0,
            'facility' => 0,
            'unit' => 0,
            'map' => 0,
            'parking' => 0,
            'directions' => 0,
        ];
    }

    // Location cards loop over the same locations repeatedly, so resolve once per request

    static $cache = [];

    if (isset($cache[$post_id])) {
        return $cache[$post_id];
    }

    // Resolve the parent location

    $parent_id = 0;

    if (get_field('location_parent', $post_id)) {

        /**
         * field_location_parent_id returns an ID, but get_post() accepts
         * either that or a WP_Post, so a changed return format cannot
         * silently break this.
         */
        /** @var mixed $parent */
        $parent = get_field('location_parent_id', $post_id);
        $parent = $parent instanceof WP_Post ? $parent : get_post(uamswp_fad_int($parent));

        if ($parent && (int) $parent->ID !== $post_id) {

            $parent_id = (int) $parent->ID;

        }

    }

    // A top-level location supplies every component itself

    if (! $parent_id) {

        $cache[$post_id] = [
            'self' => $post_id,
            'parent' => 0,
            'street' => $post_id,
            'facility' => $post_id,
            'unit' => $post_id,
            'map' => $post_id,
            'parking' => $post_id,
            'directions' => $post_id,
        ];

        return $cache[$post_id];

    }

    // A child inherits each group unless both its master and its group toggle are on

    /**
     * Unset on every location that predates these fields, which reads
     * falsy and so inherits -- the behaviour before the override existed.
     */
    $address_override = get_field('location_address_override_parent', $post_id);
    $parking_override = get_field('location_parking_override_parent', $post_id);

    $overrides = [
        'street' => $address_override && get_field('location_address_override_parent_street', $post_id),
        'facility' => $address_override && get_field('location_address_override_parent_facility', $post_id),
        'unit' => $address_override && get_field('location_address_override_parent_unit', $post_id),
        'map' => $address_override && get_field('location_address_override_parent_map', $post_id),
        'parking' => $parking_override && get_field('location_parking_override_parent_parking', $post_id),
        'directions' => $parking_override && get_field('location_parking_override_parent_directions', $post_id),
    ];

    $ids = [
        'self' => $post_id,
        'parent' => $parent_id,
    ];

    foreach ($overrides as $group => $override) {

        $ids[$group] = $override ? $post_id : $parent_id;

    }

    $cache[$post_id] = $ids;

    return $ids;

}
