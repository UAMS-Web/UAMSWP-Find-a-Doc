<?php

declare(strict_types=1);

session_start();
// The guard exits the process when ABSPATH is missing. A mutant of it exits the test child before any test runs,
// so no test can score it; the guard is plain WordPress boilerplate with no logic to pin.
// @pest-mutate-ignore: BooleanOrToBooleanAnd
defined('ABSPATH') || exit("You can't access this file directly.");

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Stores a visitor's own preference in that visitor's session and writes no site data, and a nonce would break cached pages.
if (isset($_REQUEST['variable']) && isset($_REQUEST['value'])) {
    $variable = htmlspecialchars(uamswp_fad_request_text($_REQUEST, 'variable'));
    $value = htmlspecialchars(uamswp_fad_request_text($_REQUEST, 'value'));
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    $_SESSION[$variable] = $value;
    echo 'Session: '.esc_html($variable).'; Value: '.esc_html($value).';';
}
