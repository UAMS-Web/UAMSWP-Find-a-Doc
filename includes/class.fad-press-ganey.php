<?php

declare(strict_types=1);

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
