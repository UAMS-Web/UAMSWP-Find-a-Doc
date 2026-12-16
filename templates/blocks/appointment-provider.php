<?php
/**
 *  Template Name: Appointments loop / text block on provider profiles
 *  Designed for UAMS Find-a-Doc
 */

/**
 * Set by the file that includes this partial, which runs in that file's scope (#1232).
 *
 * @var mixed $accept_new From `get_field()`.
 * @var mixed $refer_req From `get_field()`.
 * @var mixed $physician_portal From `get_field()`.
 * @var int $appointment_block_instance
 * @var int $location_count
 * @var bool $location_valid
 * @var string $primary_appointment_title
 * @var string|false $primary_appointment_url
 * @var string $short_name
 */
$appointment_show_main_line_sys = get_field('provider_mainline', 'option');

$appointment_phone_name = 'the UAMS&nbsp;Health appointment line'; // default (UAMS)
$appointment_phone_name_attr = 'the UAMS Health appointment line'; // The line's name for an attribute: no entity, no quotes
$appointment_phone = '5016868000'; // default (UAMS)
$show_portal = false;
$portal_url = '';
// Portal
if ($physician_portal) {
    $portal = get_term(uamswp_fad_int($physician_portal), 'portal');
    $portal_found = is_object($portal) && ! is_wp_error($portal);
    // A portal that is not found has a slug that names no hospital and is not '_none' whatever it reads as.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $portal_slug = $portal_found ? uamswp_fad_str($portal->slug) : '';
    $portal_name = $portal_found ? uamswp_fad_str($portal->name) : '';
    $portal_name_attr = $portal_name;
    $portal_name_attr = str_replace('"', "'", $portal_name_attr); // Replace double quotes with single quote
    $portal_name_attr = str_replace('&#8217;', "'", $portal_name_attr); // Replace right single quote with single quote
    $portal_name_attr = str_replace('&nbsp;', ' ', $portal_name_attr); // Convert non-breaking space entity text to a normal space before it is encoded
    $portal_name_attr = htmlentities($portal_name_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
    $portal_name_attr = str_replace('&nbsp;', ' ', $portal_name_attr); // Convert non-breaking space with normal space
    $portal_name_attr = html_entity_decode($portal_name_attr); // Convert HTML entities to their corresponding characters
    $portal_link = uamswp_fad_assoc(get_field('portal_url', $portal));
    if ($portal_link !== []) {
        $portal_url = uamswp_fad_str($portal_link['url'] ?? null);
    }

    if ($location_valid && $portal && $portal_slug !== '_none') {
        $show_portal = true;
    }
    if ($portal_slug === 'ach-mychart') {
        $appointment_phone_name = "the main Arkansas Children's Hospital appointment line";
        $appointment_phone_name_attr = $appointment_phone_name;
        $appointment_phone = '5013644000';
    } elseif ($portal_slug === 'my-healthevet') {
        $appointment_phone_name = 'the main Central Arkansas Veterans Healthcare System appointment line';
        $appointment_phone_name_attr = $appointment_phone_name;
        $appointment_phone = '5012573999';
    }
}

$appointment_phone_tel = preg_replace('/^(\+?\d)?(\d{3})(\d{3})(\d{4})$/', '$2-$3-$4', $appointment_phone);
$appointment_phone_text = preg_replace('/^(\+?\d)?(\d{3})(\d{3})(\d{4})$/', '($2) $3-$4', $appointment_phone);

if ($location_count === 1) {
    $appointment_location_url = $primary_appointment_url;
    $appointment_location_title = $primary_appointment_title;
    $appointment_location_data = 'Contact the Clinic Directly | Direct Link | '.$primary_appointment_title;
} else {
    $appointment_location_url = '#locations';
    $appointment_location_title = 'Jump to list of locations for this provider';
    $appointment_location_data = 'Contact the Clinic Directly | Anchor Link';
}
$appointment_reference_referral = 'Appointments for new patients are by referral only.';
$appointment_reference_portal = ! empty($portal_url) ? '<a href="'.esc_url($portal_url).'" target="_blank" data-categorytitle="Make an Appointment | Block '.esc_attr(uamswp_fad_str($appointment_block_instance)).'" data-typetitle="Request an Appointment Online | '.esc_attr($portal_name_attr).'">requesting an appointment online</a> through '.esc_html($portal_name) : '';
$appointment_reference_direct = 'by <a href="'.esc_url(uamswp_fad_str($appointment_location_url)).'" data-categorytitle="Make an Appointment | Block '.esc_attr(uamswp_fad_str($appointment_block_instance)).'" data-typetitle="'.esc_attr(uamswp_fad_str($appointment_location_data)).'">contacting the clinic&nbsp;directly</a>';
$appointment_reference_main = 'by calling '.$appointment_phone_name.' at <a href="tel:'.esc_attr(uamswp_fad_str($appointment_phone_tel)).'" class="no-break" data-categorytitle="Make an Appointment | Block '.esc_attr(uamswp_fad_str($appointment_block_instance)).'" data-typetitle="Main Appointment Line | '.esc_attr($appointment_phone_name_attr).'">'.esc_html(uamswp_fad_str($appointment_phone_text)).'</a>';
?>
<section class="uams-module cta-bar cta-bar-1 bg-auto" id="appointment-info-<?php echo esc_attr(uamswp_fad_str($appointment_block_instance)); ?>">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xs-12">
                <h2>Make an Appointment With <?php echo esc_html(uamswp_fad_str($short_name)); ?></h2>
                <?php if ($location_valid && $refer_req && $accept_new && $show_portal) { ?>
                    <p><?php echo esc_html($appointment_reference_referral); ?></p>
                    <p>Existing patients can make an appointment by <?php if ($appointment_show_main_line_sys) { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_portal; ?>, <?php echo $appointment_reference_direct; ?> or <?php echo $appointment_reference_main; ?>.
                    <?php } else { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_portal; ?> or <?php echo $appointment_reference_direct; ?>.
                    <?php } ?></p>
                <?php } elseif (! $location_valid && $refer_req && $accept_new) {
                    // Showing main appointment line reference here regardless of
                    // decision on main appointment line, as there is no valid location
                    // in this scenario. There would otherwise be no manner to make an
                    // appointment with this provider.
                    ?>
                    <p><?php echo esc_html($appointment_reference_referral); ?></p>
                    <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                    <p>Existing patients can make an appointment <?php echo $appointment_reference_main; ?>.</p>
                <?php } elseif ($location_valid && $refer_req && $accept_new && ! $show_portal) { ?>
                    <p><?php echo esc_html($appointment_reference_referral); ?></p>
                    <p>Existing patients can make an appointment <?php if ($appointment_show_main_line_sys) { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?> or <?php echo $appointment_reference_main; ?>.
                    <?php } else { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?>.
                    <?php } ?></p>
                <?php } elseif (! $refer_req && $accept_new && $show_portal) {
                    // The portal is shown only for a valid location (above), so this is the valid-location case.
                    ?>
                    <p>New patients can make an appointment <?php if ($appointment_show_main_line_sys) { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?> or <?php echo $appointment_reference_main; ?>.
                    <?php } else { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?>.
                    <?php } ?></p>
                    <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                    <p>Existing patients also have the option of <?php echo $appointment_reference_portal; ?>.</p>
                <?php } elseif (! $location_valid && ! $refer_req && $accept_new) {
                    // Showing main appointment line reference here regardless of
                    // decision on main appointment line, as there is no valid location
                    // in this scenario. There would otherwise be no manner to make an
                    // appointment with this provider.
                    ?>
                    <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                    <p>New and existing patients can make an appointment <?php echo $appointment_reference_main; ?>.</p>
                <?php } elseif (! $refer_req && $accept_new && ! $show_portal) {
                    // A provider with no valid location who needs no referral and takes new patients matched above, so the location is valid here.
                    ?>
                    <p>New and existing patients can make an appointment <?php if ($appointment_show_main_line_sys) { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?> or <?php echo $appointment_reference_main; ?>.
                    <?php } else { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?>.
                    <?php } ?></p>
                <?php } elseif ($location_valid && ! $refer_req && ! $accept_new && $show_portal) { ?>
                    <p>This provider is not currently accepting new patients.</p>
                    <p>Existing patients can make an appointment by <?php if ($appointment_show_main_line_sys) { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_portal; ?>, <?php echo $appointment_reference_direct; ?> or <?php echo $appointment_reference_main; ?>.</p>
                    <?php } else { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_portal; ?> or <?php echo $appointment_reference_direct; ?>.</p>
                    <?php } ?>
                <?php } elseif (! $location_valid && ! $refer_req && ! $accept_new) {
                    // Showing main appointment line reference here regardless of
                    // decision on main appointment line, as there is no valid location
                    // in this scenario. There would otherwise be no manner to make an
                    // appointment with this provider.
                    ?>
                    <p>This provider is not currently accepting new patients.</p>
                    <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                    <p>Existing patients can make an appointment <?php echo $appointment_reference_main; ?>.</p>
                <?php } else { // if ($location_valid && !$refer_req && !$accept_new && !$show_portal)?>
                    <p>This provider is not currently accepting new patients.</p>
                    <p>Existing patients can make an appointment <?php if ($appointment_show_main_line_sys) { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?> or <?php echo $appointment_reference_main; ?>.
                    <?php } else { ?>
                        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The appointment references are built above from escaped parts.?>
                        <?php echo $appointment_reference_direct; ?>.
                    <?php } ?></p>
                <?php } ?>
            </div>
        </div>
    </div>
</section>