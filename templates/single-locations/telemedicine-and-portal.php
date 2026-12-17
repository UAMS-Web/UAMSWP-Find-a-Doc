<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var bool $location_appointment_phone_query
 * @var bool $location_clinic_phone_query
 * @var string $location_closing_date
 * @var bool $location_closing_date_past
 * @var bool $location_closing_display
 * @var string|false|null $location_closing_length
 * @var string|false|null $location_closing_telemed
 * @var LocationHoursGroup $location_hours_group
 * @var string $location_new_appointments_phone_link
 * @var string $location_phone_link
 * @var string $location_return_appointments_phone_link
 * @var bool $show_portal_section
 * @var bool $show_telemed_section
 * @var list<array{day: string, closed: bool|string, open: string, close: string, comment: string}>|null $telemed_hours
 * @var bool|string|null $telemed_hours247
 * @var string|false|null $telemed_info
 * @var bool|string|null $telemed_modified
 * @var bool|string|null $telemed_modified_end
 * @var string $telemed_modified_end_date
 * @var bool|string|null $telemed_modified_hours247
 * @var string $telemed_modified_reason
 * @var string $telemed_modified_start
 * @var string|null $telemed_patients
 */

// Begin Telemedicine Information Section
if ($show_telemed_section) { ?>
		<section class="uams-module bg-auto" aria-label="Telemedicine Information" id="telemedicine-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Telemedicine Information</span></h2>
						<?php if ($location_closing_display && ! $location_closing_telemed) { ?>
							<div class="module-body">
								<p class="text-center"><strong>
									<?php if ($location_closing_date_past) { ?>
										Telemedicine is not available while this location is <?php echo $location_closing_length === 'temporary' ? 'temporarily' : 'permanently'; ?> closed.
									<?php } else { ?>
										Telemedicine will not be available after this location closes <?php echo $location_closing_length === 'temporary' ? 'temporarily beginning' : 'permanently'; ?> on <?php echo esc_html(uamswp_fad_str($location_closing_date)); ?>.
									<?php } // endif?>
								</strong></p>
							</div>
						<?php } else { ?>
							<div class="row content-split-lg">
								<div class="col-xs-12 col-lg-7">
									<div class="content-width">
										<?php echo uamswp_fad_rich_text($telemed_info); ?>
										<p>
											<?php // Declare which patients can use the service.
                                        if ($telemed_patients === 'all') { ?>
												This service is available to both new and existing patients.
											<?php } elseif ($telemed_patients === 'new') { ?>
												This service is available to new patients only.
											<?php } elseif ($telemed_patients === 'existing') { ?>
												This service is available to existing patients only.
											<?php } // endif

						    // Declare which phone number should be called.

						    if (! $location_clinic_phone_query) { // If there is only one phone number?>
													Patients should call <?php echo $location_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link from escaped parts.?> to schedule a telemedicine appointment.
												<?php } elseif (! $location_appointment_phone_query) { // If there is only one appointment number?>
													Patients should call <?php echo $location_new_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link from escaped parts.?> to schedule a telemedicine appointment.
												<?php } else { // If there are two appointment numbers (one for new, one for existing)
												    if ($telemed_patients === 'all') { ?>
														New patients should call <?php echo $location_new_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link from escaped parts.?> to schedule a telemedicine appointment, while existing patients should call <?php echo $location_return_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link from escaped parts.?>.
													<?php } elseif ($telemed_patients === 'new') { ?>
														Patients should call <?php echo $location_new_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link from escaped parts.?> to schedule a telemedicine appointment.
													<?php } elseif ($telemed_patients === 'existing') { ?>
														Patients should call <?php echo $location_return_appointments_phone_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/blocks/locations-phone.php builds this link from escaped parts.?> to schedule a telemedicine appointment.
													<?php }
													} // endif?>
										</p>
									</div>
								</div>
								<div class="col-xs-12 col-lg-5">
									<div class="content-width">
									<?php
                                    $telemed_modified_text = '';
						    $telemed_active_start = null;
						    $telemed_active_end = null;
						    if ($telemed_modified) {
						        ?>
									<?php

						            $telemed_modified_day = null; // Previous Day

						        $telemed_today = strtotime('today');
						        $telemed_today_30 = strtotime('+30 days');

						        // A start date is midnight and the cut-off is the current time thirty days on, so they are never equal.
						        // @pest-mutate-ignore: SmallerOrEqualToSmaller
						        if (strtotime($telemed_modified_start) <= $telemed_today_30 && (strtotime($telemed_modified_end_date) >= $telemed_today || ! $telemed_modified_end)) {
						            $telemed_modified_text = uamswp_fad_rich_text($telemed_modified_reason);
						            $telemed_modified_text .= '<p class="small font-italic">These modified hours start on '.esc_html(uamswp_fad_str($telemed_modified_start)).', ';
						            $telemed_modified_text .= $telemed_modified_end && $telemed_modified_end_date ? 'and are scheduled to end after '.esc_html(uamswp_fad_str($telemed_modified_end_date)).'.' : 'and will remain in effect until further notice.';
						            $telemed_modified_text .= '</p>';

						            if ($telemed_modified_hours247) {
						                $telemed_modified_text .= '<strong>Open 24/7</strong>';
						            } else {
						                $telemed_modified_times = $location_hours_group['location_telemed_modified_hours_times'];
						                $telemed_active_start = strtotime($telemed_modified_start);
						                $telemed_active_end = $telemed_modified_end ? strtotime($telemed_modified_end_date) : 'TBD';

						                if (is_array($telemed_modified_times)) {
						                    $telemed_modified_text .= '<dl class="hours">';
						                    foreach ($telemed_modified_times as $telemed_modified_time) {

						                        $telemed_modified_text .= $telemed_modified_day !== $telemed_modified_time['location_telemed_modified_hours_day'] ? '<dt>'.esc_html(uamswp_fad_str($telemed_modified_time['location_telemed_modified_hours_day'])).'</dt> ' : '';
						                        $telemed_modified_text .= '<dd>';

						                        if ($telemed_modified_time['location_telemed_modified_hours_closed']) {
						                            $telemed_modified_text .= 'Closed ';
						                        } else {
						                            $telemed_modified_text .= ($telemed_modified_time['location_telemed_modified_hours_open'] && $telemed_modified_time['location_telemed_modified_hours_open'] !== '00:00:00') ? ap_time_span(strtotime($telemed_modified_time['location_telemed_modified_hours_open']), strtotime($telemed_modified_time['location_telemed_modified_hours_close'])) : '';
						                        }
						                        if ($telemed_modified_time['location_telemed_modified_hours_comment']) {
						                            $telemed_modified_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($telemed_modified_time['location_telemed_modified_hours_comment'])).'</span>';
						                        }
						                        $telemed_modified_text .= '</dd>';
						                        $telemed_modified_day = $telemed_modified_time['location_telemed_modified_hours_day']; // Reset the day

						                    } // endforeach
						                    $telemed_modified_text .= '</dl>';

						                } // End if (array)
						            }
						        }

						        if ($telemed_modified_text !== '') {
						            echo '<h3>Modified Hours</h3>'.$telemed_modified_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
						        }

						    } // End Modified Hours
						    // The typical hours give way to a window that has started and has no end or ends more than 30 days out, as for the location hours.
						    // An end date is a midnight and the 30-day mark is the time of the request, so the two never fall on the same second.
						    // @pest-mutate-ignore: GreaterToGreaterOrEqual
						    if ($telemed_active_start !== null && $telemed_active_start <= $telemed_today && ($telemed_active_end === 'TBD' || $telemed_active_end > $telemed_today_30)) {
						        // Do Nothing;
						        // Future Option
						    } else {
						        if ($telemed_hours247 || ! empty($telemed_hours[0]['day'])) { ?>
										<h3><?php echo $telemed_modified_text ? 'Typical ' : ''; ?>Hours</h3>
										<?php
						            if ($telemed_hours247) {
						                echo '<strong>Open 24/7</strong>';
						            } else {
						                echo '<dl class="hours">';
						                $telemed_hours_text = '';
						                $telemed_day = null; // Previous Day
						                foreach ($telemed_hours as $telemed_hour) {
						                    $telemed_hours_text .= $telemed_day !== $telemed_hour['day'] ? '<dt>'.esc_html(uamswp_fad_str($telemed_hour['day'])).'</dt> ' : '';
						                    $telemed_hours_text .= '<dd>';

						                    if ($telemed_hour['closed']) {
						                        $telemed_hours_text .= 'Closed ';
						                    } else {
						                        $telemed_hours_text .= ($telemed_hour['open'] && $telemed_hour['open'] !== '00:00:00') ? ap_time_span(strtotime($telemed_hour['open']), strtotime($telemed_hour['close'])) : '';
						                    }
						                    if ($telemed_hour['comment']) {
						                        $telemed_hours_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($telemed_hour['comment'])).'</span>';
						                    }
						                    $telemed_hours_text .= '</dd>';
						                    $telemed_day = $telemed_hour['day']; // Reset the day
						                }
						                echo $telemed_hours_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
						                echo '</dl>';
						            }
						        }
						    }
						    ?>
									</div>
								</div>
							</div>
						<?php } // endif?>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Telemedicine Information Section

// Begin Portal Section
/**
 * Set above for a location with a portal.
 *
 * @var string $portal_name
 * @var string $portal_name_attr
 * @var string $portal_content
 * @var string $portal_link
 * @var string $portal_url
 * @var string $portal_link_title
 */
if ($show_portal_section) { ?>
		<section class="uams-module cta-bar cta-bar-weighted bg-blue" aria-label="Patient Portal" id="portal-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<div class="inner-container">
							<div class="cta-heading">
								<h2><?php echo esc_html(uamswp_fad_str($portal_name)); ?></h2>
							</div>
							<?php if ($portal_content || $portal_link) { ?>
							<div class="cta-body">
								<?php if ($portal_content) { ?>
								<div class="text-container">
									<?php echo uamswp_fad_rich_text($portal_content); ?>
								</div>
								<?php }
								if ($portal_link) { ?>
								<div class="btn-container">
									<a href="<?php echo esc_url($portal_url); ?>" aria-label="Log in to <?php echo esc_attr($portal_name_attr); ?> to view your patient information and medical records" class="btn btn-white" target="_blank" data-moduletitle="<?php echo esc_attr($portal_name_attr); ?>"><?php echo esc_html($portal_link_title ?: 'Log in to '.$portal_name); ?></a>
								</div>
								<?php } ?>
							</div>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Portal Section
