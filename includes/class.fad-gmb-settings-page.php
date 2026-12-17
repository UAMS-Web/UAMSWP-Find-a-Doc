<?php
/*
 *
 *
 *
 */
function uamswp_add_gmb_export_page(): void
{
    add_submenu_page('fad-settings', 'UAMSWP CSV Export', 'CSV Export', 'manage_options', 'uamswp-gmb-export', 'uamswp_fad_gmb_export_page', 90);
}

function uamswp_fad_gmb_export_page(): void
{
    ?>
    <h1><?php echo esc_html(uamswp_fad_str($GLOBALS['title'])) ?></h1>
    <p>These will take a little time to generate, please be patient.</p>
    <h2 id="csv-header-doximity">U.S. News Doctor Finder Profiles and Doximity Profiles</h2>
    <p>Generate a spreadsheet for updating U.S. News Doctor Finder Profiles and Doximity Profiles.</p>
    <p>Copy the data from the generated CSV into the <a href="https://app.box.com/s/sufb1jpvhzcw1stzez0ch0t7i88teovi" title="Doximity Template" target="_blank" download>U.S. News & Doximity upload template</a>. Email that populated template file to <a href="mailto:hospitals@doximity.com">hospitals@doximity.com</a> to have the profiles updated.</p>
    <p><a aria-describedby="csv-header-doximity" class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=uamswp-gmb-export')) ?>&action=download_doximity_csv&_wpnonce=<?php echo esc_attr(wp_create_nonce('download_doximity_csv'))?>" class="page-title-action"><?php esc_html_e('Export to CSV', 'uamswp-find-a-doc'); ?></a></p>
    <h2 id="csv-header-mychart">MyChart Provider List</h2>
    <p>Generate a spreadsheet for the MyChart team to use when associating provider profile URLs with the relevant providers in Epic/MyChart, so that users can click through to the provider's profile from within MyChart.</p>
    <p>Each URL is automatically tagged using a UTM structure crafted to indicate that the web traffic came from the specific provider's record within MyChart without passing through any protected health information (PHI).</p>
    <p><a aria-describedby="csv-header-mychart" class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=uamswp-gmb-export')) ?>&action=download_mychart_csv&_wpnonce=<?php echo esc_attr(wp_create_nonce('download_mychart_csv'))?>" class="page-title-action"><?php esc_html_e('Export to CSV', 'uamswp-find-a-doc'); ?></a></p>
    <?php
}

/**
 * Hook the export page, and the export a request asks for.
 *
 * Called once as the file loads. An export is hooked only when the request's `action` names it.
 */
function uamswp_fad_gmb_register_export_hooks(): void
{
    add_action('admin_menu', 'uamswp_add_gmb_export_page', 105);

    // Add action hook only if action=download_doximity_csv
    // Both sides are strings (or the request value is an array), so a loose and a strict comparison agree.
    // @pest-mutate-ignore: EqualToIdentical
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses which export to register; the export handler verifies its own nonce before it writes the CSV.
    if (isset($_GET['action']) && $_GET['action'] == 'download_doximity_csv') {
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        // Handle CSV Export
        add_action('admin_init', 'doximity_csv_export');
    }

    // Add action hook only if action=download_mychart_csv
    // @pest-mutate-ignore: EqualToIdentical
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses which export to register; the export handler verifies its own nonce before it writes the CSV.
    if (isset($_GET['action']) && $_GET['action'] == 'download_mychart_csv') {
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        // Handle CSV Export
        add_action('admin_init', 'mychart_csv_export');
    }
}
uamswp_fad_gmb_register_export_hooks();
