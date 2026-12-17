<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var string|false|null $location_appointment
 * @var string|false|null $location_appointment_bring
 * @var string|false|null $location_appointment_expect
 * @var string $location_scheduling_intro
 * @var list<array{location_scheduling_title: string, location_scheduling_intro: string, location_scheduling_item_title_nested: string, location_scheduling_ser: string, location_scheduling_dep: string, location_scheduling_vt: string, location_scheduling_fallback: string}> $location_scheduling_options
 * @var bool|null $location_scheduling_query
 * @var string $location_scheduling_title
 * @var string $mychart_scheduling_domain
 * @var string $mychart_scheduling_instance
 * @var non-falsy-string $mychart_scheduling_linksource
 * @var bool $show_appointment_section
 * @var bool $show_mychart_scheduling_section
 */

// Begin Appointment Information Section
if ($show_appointment_section) {
    $location_appointment_heading = 'Appointment Information';
    $location_appointment_bring_heading = 'What to Bring to Your Appointment';
    $location_appointment_expect_heading = 'What to Expect at Your Appointment';
    ?>
		<section class="uams-module bg-auto" id="appointment-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<?php if ($location_appointment) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_heading)); ?></span></h2>
							<div class="module-body">
								<?php echo uamswp_fad_rich_text($location_appointment); ?>
								<?php if ($location_appointment_bring) { ?>
									<h3><?php echo esc_html(uamswp_fad_str($location_appointment_bring_heading)); ?></h3>
									<?php echo uamswp_fad_rich_text($location_appointment_bring); ?>
								<?php } // endif?>
								<?php if ($location_appointment_expect) { ?>
									<h3><?php echo esc_html(uamswp_fad_str($location_appointment_expect_heading)); ?></h3>
									<?php echo uamswp_fad_rich_text($location_appointment_expect); ?>
								<?php } // endif?>
							</div>

						<?php } elseif ($location_appointment_bring && $location_appointment_expect) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_heading)); ?></span></h2>
							<div class="module-body">
								<h3><?php echo esc_html(uamswp_fad_str($location_appointment_bring_heading)); ?></h3>
								<?php echo uamswp_fad_rich_text($location_appointment_bring); ?>
								<h3><?php echo esc_html(uamswp_fad_str($location_appointment_expect_heading)); ?></h3>
								<?php echo uamswp_fad_rich_text($location_appointment_expect); ?>
							</div>
						<?php } elseif ($location_appointment_bring) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_bring_heading)); ?></span></h2>
							<div class="module-body">
								<?php echo uamswp_fad_rich_text($location_appointment_bring); ?>
							</div>
						<?php } elseif ($location_appointment_expect) { ?>
							<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_appointment_expect_heading)); ?></span></h2>
							<div class="module-body">
								<?php echo uamswp_fad_rich_text($location_appointment_expect); ?>
							</div>
						<?php } // endif?>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Appointment Information Section

// Begin MyChart Scheduling Section
if ($show_mychart_scheduling_section) { ?>
		<section class="uams-module mychart-scheduling-module bg-auto" id="scheduling">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($location_scheduling_title)); ?></span></h2>
						<?php if (! empty($location_scheduling_intro)) { ?>
							<p class="note"><?php echo uamswp_fad_rich_text($location_scheduling_intro); ?></p>
						<?php } ?>
						<div class="module-body">
							<?php if ($location_scheduling_query && (count((array) $location_scheduling_options) > 1)) { ?>
								<form action="" method="get" class="mychart-scheduling-select">
									<div class="form-group">
										<label for="schedule_options" class="lead">Available Services</label>
										<select name="schedule_options" id="schedule_options" class="form-control">
											<option value="">Select an option</option>
											<?php foreach ($location_scheduling_options as $key => $title) {
											    $location_scheduling_item_title_nested = $title['location_scheduling_item_title_nested'];
											    $location_scheduling_item_title_nested = (! empty($location_scheduling_item_title_nested)) ? $location_scheduling_item_title_nested : 'Schedule an Appointment Online';
											    ?>
												<option value="<?php echo esc_attr(uamswp_fad_str($key)); ?>"<?php // echo ($key == $provider_title) ? ' selected' : '';?>><?php echo esc_html(uamswp_fad_str($location_scheduling_item_title_nested)); ?></option>
											<?php } ?>
										</select>
										<input type="hidden" id="pid" name="pid" value="<?php echo esc_attr(uamswp_fad_str(get_the_id())); ?>">
									</div>
								</form>
								<div class="mychart-scheduling"></div>
								<?php // var_dump($location_scheduling_options);?>
							<?php } else {
							    $row = $location_scheduling_options[0];
							    $location_scheduling_ser = $row['location_scheduling_ser'];
							    $location_scheduling_dep = $row['location_scheduling_dep'];
							    $location_scheduling_vt = $row['location_scheduling_vt'];
							    $location_scheduling_fallback = $row['location_scheduling_fallback'];
							    ?>
								<div id="scheduleContainer">
									<iframe id="openSchedulingFrame" title="MyChart Scheduling" class="widgetframe" scrolling="no" src="https://<?php echo esc_attr($mychart_scheduling_domain); ?>/<?php echo esc_attr($mychart_scheduling_instance); ?>/SignupAndSchedule/EmbeddedSchedule?id=<?php echo esc_attr(rawurlencode(uamswp_fad_str($location_scheduling_ser))); ?>&dept=<?php echo esc_attr(rawurlencode(uamswp_fad_str($location_scheduling_dep))); ?>&vt=<?php echo esc_attr(rawurlencode(uamswp_fad_str($location_scheduling_vt))); ?>&linksource=<?php echo esc_attr(rawurlencode(uamswp_fad_str($mychart_scheduling_linksource))); ?>"></iframe>
								</div>

								<!-- <link href="https://<?php echo esc_attr($mychart_scheduling_domain); ?>/<?php echo esc_attr($mychart_scheduling_instance); ?>/Content/EmbeddedWidget.css" rel="stylesheet" type="text/css"> -->

								<script src="https://<?php echo esc_attr($mychart_scheduling_domain); ?>/<?php echo esc_attr($mychart_scheduling_instance); ?>/Content/EmbeddedWidgetController.js" type="text/javascript"></script>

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
								<?php if (! empty($location_scheduling_fallback)) { ?>
									<div class="more">
										<?php echo uamswp_fad_rich_text($location_scheduling_fallback); ?>
									</div>
								<?php } ?>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php }
// End MyChart Scheduling Section
