<?php

/**
 * Business Profile sync: the settings screen.
 *
 * Shows whether the credentials are present (never their values), lets an administrator set
 * each silo to off, dry-run or live, and lists what the sync did recently.
 */

declare(strict_types=1);

/**
 * The names of the credentials the sync reads.
 *
 * @return array<int, string>
 */
function uamswp_fad_gbp_credential_names(): array
{
    return ['GOOGLE_BUSINESS_PROFILE_CLIENT_ID', 'GOOGLE_BUSINESS_PROFILE_CLIENT_SECRET', 'GOOGLE_BUSINESS_PROFILE_REFRESH_TOKEN'];
}

/**
 * Reduce a posted set of modes to the known silos and modes. Anything else is dry-run.
 *
 * @param  array<string, mixed>  $posted
 * @return array<string, string>
 */
function uamswp_fad_gbp_sanitize_modes(array $posted): array
{
    $modes = [];

    foreach (array_keys(uamswp_fad_gbp_silos()) as $silo) {
        // A missing mode is not a known one whatever it reads as, so the silo is in dry-run either way.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $mode = $posted[$silo] ?? '';
        $modes[$silo] = is_string($mode) && in_array($mode, UAMSWP_FAD_GBP_Logic::MODES, true) ? $mode : 'dry-run';
    }

    return $modes;
}

/**
 * Save the posted silo modes, then return to the settings screen.
 *
 * @param  bool  $exit  Whether to stop after the redirect. Off only in tests.
 */
function uamswp_fad_gbp_save_modes(bool $exit = true): void
{
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to change these settings.', 'uamswp-find-a-doc'), '', ['response' => 403]);
    }

    check_admin_referer('uamswp_fad_gbp_modes');

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- uamswp_fad_gbp_sanitize_modes() keeps only the known silos and modes.
    $posted = isset($_POST['modes']) && is_array($_POST['modes']) ? wp_unslash($_POST['modes']) : [];

    update_option('uamswp_fad_gbp_modes', uamswp_fad_gbp_sanitize_modes(uamswp_fad_assoc($posted)), false);

    wp_safe_redirect(add_query_arg('saved', '1', admin_url('admin.php?page=uamswp-fad-gbp')));

    if ($exit) {
        uamswp_fad_exit();
    }
}

/**
 * Queue a sync for every published provider and location, then return to the settings screen.
 *
 * @param  bool  $exit  Whether to stop after the redirect. Off only in tests.
 * @param  (callable(string): string)|null  $lookup  Credential lookup; for tests.
 */
function uamswp_fad_gbp_queue_all_action(bool $exit = true, ?callable $lookup = null): void
{
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to run this sync.', 'uamswp-find-a-doc'), '', ['response' => 403]);
    }

    check_admin_referer('uamswp_fad_gbp_queue_all');

    $queued = uamswp_fad_gbp_queue_all($lookup);

    wp_safe_redirect(add_query_arg('queued', $queued, admin_url('admin.php?page=uamswp-fad-gbp')));

    if ($exit) {
        uamswp_fad_exit();
    }
}

/**
 * Start the run totals over, then return to the settings screen.
 *
 * @param  bool  $exit  Whether to stop after the redirect. Off only in tests.
 */
function uamswp_fad_gbp_reset_counts_action(bool $exit = true): void
{
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to reset these totals.', 'uamswp-find-a-doc'), '', ['response' => 403]);
    }

    check_admin_referer('uamswp_fad_gbp_reset_counts');

    delete_option('uamswp_fad_gbp_run_counts');

    wp_safe_redirect(add_query_arg('counts_reset', '1', admin_url('admin.php?page=uamswp-fad-gbp')));

    if ($exit) {
        uamswp_fad_exit();
    }
}

/**
 * Print the run totals: how many entries of each outcome each silo and mode has logged since the last reset.
 *
 * @param  array<string, mixed>  $stored  The stored option: `since` and `counts`.
 * @param  array<string, string>  $labels  Silo => display name.
 */
function uamswp_fad_gbp_render_run_counts(array $stored, array $labels): void
{
    $outcomes = ['create', 'update', 'close', 'noop', 'hold', 'skip', 'review', 'error'];
    $counts = uamswp_fad_arr($stored['counts'] ?? null);
    $since = uamswp_fad_int($stored['since'] ?? null);

    ?>
    <p><?php echo $since > 0 ? 'Counted since '.esc_html(gmdate('Y-m-d H:i', $since)).' UTC.' : 'Nothing counted yet.'; ?> A hold is a create held back by the daily budget.</p>
    <table class="widefat striped" style="max-width:48rem">
        <thead>
            <tr><th>Silo</th><th>Mode</th><?php foreach ($outcomes as $outcome) { ?><th><?php echo esc_html($outcome); ?></th><?php } ?></tr>
        </thead>
        <tbody>
        <?php foreach ($counts as $silo => $modes) { ?>
            <?php $silo = uamswp_fad_str($silo); ?>
            <?php foreach (uamswp_fad_arr($modes) as $mode => $by_outcome) { ?>
                <tr>
                    <td><?php echo esc_html($labels[$silo] ?? ($silo === '' ? 'No silo' : $silo)); ?></td>
                    <td><?php echo esc_html(uamswp_fad_str($mode)); ?></td>
                    <?php foreach ($outcomes as $outcome) { ?>
                        <td><?php echo esc_html(uamswp_fad_str(uamswp_fad_int(uamswp_fad_arr($by_outcome)[$outcome] ?? null))); ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        <?php } ?>
        <?php foreach (array_diff_key($labels, $counts) as $label) { ?>
            <tr>
                <td><?php echo esc_html($label); ?></td>
                <td>-</td>
                <?php echo str_repeat('<td>0</td>', count($outcomes)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup, repeated once per outcome.?>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    <?php
}

/**
 * The activity filters from a query string: an action and a silo, each only when it is a known one.
 *
 * @param  array<string, mixed>  $query
 * @return array{action: ?string, silo: ?string}
 */
function uamswp_fad_gbp_log_filters(array $query): array
{
    // A missing filter is not a known action or silo whatever it reads as, so it filters nothing either way.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $action = $query['log_action'] ?? '';
    // As above.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $silo = $query['log_silo'] ?? '';

    return [
        'action' => is_string($action) && in_array($action, ['review', 'error', 'create', 'update', 'close', 'skip'], true) ? $action : null,
        'silo' => is_string($silo) && isset(uamswp_fad_gbp_silos()[$silo]) ? $silo : null,
    ];
}

/**
 * Print a table of activity entries.
 *
 * @param  array<int, array<string, mixed>>  $entries
 */
function uamswp_fad_gbp_render_entries(array $entries): void
{
    ?>
    <table class="widefat striped">
        <thead><tr><th>Time</th><th>Store code</th><th>Silo</th><th>Mode</th><th>Action</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $entry) { ?>
            <tr>
                <td><?php
                // wp_date() returns false only for a timezone it cannot build, and esc_html() prints false
                // and an empty string the same.
                // @pest-mutate-ignore: RemoveStringCast
                echo esc_html((string) wp_date('Y-m-d H:i', uamswp_fad_int(($entry['time'] ?? 0)))); ?></td>
                <td><code><?php echo esc_html(uamswp_fad_str(($entry['store_code'] ?? ''))); ?></code></td>
                <td><?php echo esc_html(uamswp_fad_str(($entry['silo'] ?? ''))); ?></td>
                <td><?php echo esc_html(uamswp_fad_str(($entry['mode'] ?? ''))); ?></td>
                <td><?php echo esc_html(uamswp_fad_str(($entry['action'] ?? ''))); ?></td>
                <td>
                    <?php echo esc_html(uamswp_fad_str(($entry['reason'] ?? ''))); ?>
                    <?php if (! empty($entry['post_title'])) { ?>
                        <br><small>For: <?php echo esc_html(uamswp_fad_str($entry['post_title'])); ?></small>
                    <?php } ?>
                    <?php if (! empty($entry['fields'])) { ?>
                        <br><small><?php echo esc_html(implode(', ', array_map(uamswp_fad_str(...), (array) $entry['fields']))); ?></small>
                    <?php } ?>
                    <?php if (! empty($entry['attributes'])) { ?>
                        <br><small>Attributes: <?php echo esc_html(implode(', ', array_map(uamswp_fad_str(...), (array) $entry['attributes']))); ?></small>
                    <?php } ?>
                    <?php if (! empty($entry['attributes_skipped'])) { ?>
                        <br><small>Not taken by this listing: <?php echo esc_html(implode(', ', array_map(uamswp_fad_str(...), (array) $entry['attributes_skipped']))); ?></small>
                    <?php } ?>
                    <?php if (! empty($entry['photos_present'])) { ?>
                        <br><small>Logo already on the listing: <?php echo esc_html(implode(', ', array_map(uamswp_fad_str(...), (array) $entry['photos_present']))); ?></small>
                    <?php } ?>
                    <?php if (! empty($entry['unresolved_categories'])) { ?>
                        <br><small>No Google category for: <?php echo esc_html(implode(', ', array_map(uamswp_fad_str(...), (array) $entry['unresolved_categories']))); ?></small>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    <?php
}

/**
 * Add the screen under Find-a-Doc Settings.
 */
function uamswp_fad_gbp_add_settings_page(): void
{
    add_submenu_page('fad-settings', 'Business Profile Sync', 'Business Profile Sync', 'manage_options', 'uamswp-fad-gbp', 'uamswp_fad_gbp_render_settings_page', 95);
}

/**
 * Print the screen.
 */
function uamswp_fad_gbp_render_settings_page(): void
{
    if (! current_user_can('manage_options')) {
        return;
    }

    $labels = ['uams' => 'UAMS', 'arkansas-childrens' => "Arkansas Children's", 'baptist-health' => 'Baptist Health'];
    $modes = uamswp_fad_gbp_modes();
    $production = uamswp_fad_gbp_is_production();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads a display parameter to show the page, and writes nothing.
    $filters = uamswp_fad_gbp_log_filters(uamswp_fad_assoc($_GET));
    $stored_log = get_option('uamswp_fad_gbp_log', []);
    /** @var array<int|string, array<string, mixed>> $log_entries */
    $log_entries = is_array($stored_log) ? $stored_log : [];
    $log = array_slice(UAMSWP_FAD_GBP_Logic::filter_entries($log_entries, $filters['action'], $filters['silo']), 0, 100);
    $stored_attention = get_option('uamswp_fad_gbp_attention', []);
    /** @var array<int|string, array<string, mixed>> $attention_entries */
    $attention_entries = is_array($stored_attention) ? $stored_attention : [];
    $attention = UAMSWP_FAD_GBP_Logic::filter_entries($attention_entries, $filters['action'], $filters['silo']);
    ?>
    <div class="wrap">
        <h1>Business Profile Sync</h1>
        <?php if (isset($_GET['saved'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads a display parameter to show the page, and writes nothing.?>
            <div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
        <?php } ?>
        <?php if (isset($_GET['queued'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads a display parameter to show the page, and writes nothing.?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf('Queued a sync for %d providers and locations.', uamswp_fad_request_int($_GET, 'queued'))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads a display parameter to show the page, and writes nothing.?></p></div>
        <?php } ?>
        <p>Updates Google Business Profile listings for providers and locations when one is saved, and creates a listing when none exists. Each silo is a set of listings under one account group.</p>

        <h2>Credentials</h2>
        <p>Set in <code>wp-config.php</code> as constants, or as environment variables. Values are never shown or stored in the database.</p>
        <table class="widefat striped" style="max-width:40rem">
            <tbody>
            <?php foreach (uamswp_fad_gbp_credential_names() as $name) { ?>
                <tr>
                    <td><code><?php echo esc_html($name); ?></code></td>
                    <td><?php
                    // The Unit suite cannot define these constants: GbpDashboardTest and GbpRunPostTest read them
                    // as missing for the rest of the process, so the value of a defined one is never compared there.
                    // @pest-mutate-ignore: NotIdenticalToIdentical,EmptyStringToNotEmpty
                    echo (defined($name) && constant($name) !== '') || getenv($name) ? 'Set' : '<strong>Missing</strong>'; ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>

        <h2>Silos</h2>
        <p>
            This site is <strong><?php echo $production ? 'production' : 'not production'; ?></strong>.
            <?php if (! $production) { ?>
                A silo set to Live runs as a dry run here.
            <?php } ?>
            A dry run logs what would change and writes nothing.
        </p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="uamswp_fad_gbp_save_modes">
            <?php wp_nonce_field('uamswp_fad_gbp_modes'); ?>
            <table class="form-table" role="presentation">
                <?php foreach ($modes as $silo => $mode) { ?>
                    <tr>
                        <th scope="row"><label for="gbp-mode-<?php echo esc_attr($silo); ?>"><?php echo esc_html($labels[$silo] ?? $silo); ?></label></th>
                        <td>
                            <select id="gbp-mode-<?php echo esc_attr($silo); ?>" name="modes[<?php echo esc_attr($silo); ?>]">
                                <?php foreach (['off' => 'Off', 'dry-run' => 'Dry run', 'live' => 'Live'] as $value => $text) { ?>
                                    <option value="<?php echo esc_attr($value); ?>" <?php selected($mode, $value); ?>><?php echo esc_html($text); ?></option>
                                <?php } ?>
                            </select>
                        </td>
                    </tr>
                <?php } ?>
            </table>
            <?php submit_button('Save silo modes'); ?>
        </form>

        <h2>Sync every provider and location</h2>
        <p>Queues a sync for every published provider and location, one every 15 seconds, using each silo's mode above. Use it for a silo's first run, or to recheck every listing against Google. A provider already waiting in the queue is not queued again. Results appear under Recent activity as each job runs.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="uamswp_fad_gbp_queue_all">
            <?php wp_nonce_field('uamswp_fad_gbp_queue_all'); ?>
            <?php submit_button('Queue a sync for all providers and locations', 'secondary'); ?>
        </form>

        <h2>Run totals</h2>
        <?php if (isset($_GET['counts_reset'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads a display parameter to show the page, and writes nothing.?>
            <div class="notice notice-success is-dismissible"><p>Run totals reset.</p></div>
        <?php } ?>
        <p>Entries logged by each silo and mode. Unlike the activity below, these are not trimmed to the latest entries, so they hold a whole run.</p>
        <?php uamswp_fad_gbp_render_run_counts(uamswp_fad_assoc(get_option('uamswp_fad_gbp_run_counts', [])), $labels); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="uamswp_fad_gbp_reset_counts">
            <?php wp_nonce_field('uamswp_fad_gbp_reset_counts'); ?>
            <?php submit_button('Reset run totals', 'secondary'); ?>
        </form>

        <h2>Activity</h2>
        <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
            <input type="hidden" name="page" value="uamswp-fad-gbp">
            <label>Action
                <select name="log_action">
                    <option value="">All</option>
                    <?php foreach (['review', 'error', 'create', 'update', 'close', 'skip'] as $action) { ?>
                        <option value="<?php echo esc_attr($action); ?>" <?php selected($filters['action'], $action); ?>><?php echo esc_html($action); ?></option>
                    <?php } ?>
                </select>
            </label>
            <label>Silo
                <select name="log_silo">
                    <option value="">All</option>
                    <?php foreach ($labels as $silo => $text) { ?>
                        <option value="<?php echo esc_attr($silo); ?>" <?php selected($filters['silo'], $silo); ?>><?php echo esc_html($text); ?></option>
                    <?php } ?>
                </select>
            </label>
            <?php submit_button('Filter', 'secondary', '', false); ?>
        </form>

        <h3>Needs attention</h3>
        <p>Listings the sync left for a person (review) or could not write (error). An entry stays until a later run for the same store code settles, and routine activity does not push it out.</p>
        <?php if ($attention === []) { ?>
            <p>Nothing needs attention.</p>
        <?php } else { ?>
            <?php uamswp_fad_gbp_render_entries($attention); ?>
        <?php } ?>

        <h3>Recent activity</h3>
        <?php if ($log === []) { ?>
            <p>Nothing logged yet.</p>
        <?php } else { ?>
            <?php uamswp_fad_gbp_render_entries($log); ?>
        <?php } ?>
    </div>
    <?php
}

/**
 * Register the screen and its save handler.
 */
function uamswp_fad_gbp_register_settings_hooks(): void
{
    add_action('admin_menu', 'uamswp_fad_gbp_add_settings_page', 110);
    add_action('admin_post_uamswp_fad_gbp_save_modes', 'uamswp_fad_gbp_save_modes');
    add_action('admin_post_uamswp_fad_gbp_queue_all', 'uamswp_fad_gbp_queue_all_action');
    add_action('admin_post_uamswp_fad_gbp_reset_counts', 'uamswp_fad_gbp_reset_counts_action');
}
