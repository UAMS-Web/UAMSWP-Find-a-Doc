<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var 'Jump to the section of this page about Affiliation'|'Jump to the section of this page about Prescription Information'|'Jump to the section of this page with the location description' $about_section_label
 * @var bool $about_section_submenu
 * @var ''|'About'|'Affiliation'|'Prescription Information' $about_section_title_short
 * @var string|false|null $location_affiliation
 * @var string|false|null $location_alert_color
 * @var string|false|null $location_alert_text
 * @var string|false|null $location_alert_title
 * @var string|false|null $location_closing_info
 * @var string $location_scheduling_title
 * @var string|false|null $prescription
 * @var bool $show_about_section
 * @var bool $show_aoe_section
 * @var bool $show_appointment_section
 * @var bool $show_child_locations_section
 * @var bool $show_closing_section
 * @var bool $show_conditions_section
 * @var bool $show_jump_links_section
 * @var bool $show_location_alert_section
 * @var bool $show_mychart_scheduling_section
 * @var bool $show_parking_section
 * @var bool $show_portal_section
 * @var bool $show_providers_section
 * @var bool $show_related_resource_section
 * @var bool $show_telemed_section
 * @var bool $show_treatments_section
 */
?>	<?php // Begin Jump Links Section
    if ($show_jump_links_section) { ?>
		<nav class="uams-module less-padding navbar navbar-dark navbar-expand-xs jump-links" id="jump-links">
			<h2><?php echo esc_html(uamswp_fad_jump_links_title()); ?></h2>
			<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#jump-link-nav" aria-controls="jump-link-nav" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse inner-container" id="jump-link-nav">
				<ul class="nav navbar-nav">
					<?php if ($show_location_alert_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#location-alert" title="Jump to the section of this page with the alert regarding this location"><?php echo esc_html(uamswp_fad_str($location_alert_title) ?: 'Alert'); ?></a>
						</li>
					<?php } ?>
					<?php if ($show_closing_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#closing-info" title="Jump to the section of this page with the closing information">Closing Information</a>
						</li>
					<?php } ?>
					<?php if ($show_about_section) { ?>
						<li class="nav-item<?php echo $about_section_submenu ? ' dropdown' : '' ?>">
							<a class="nav-link" href="#description" title="<?php echo esc_attr($about_section_label); ?>"><?php echo esc_html(uamswp_fad_str($about_section_title_short)); ?></a>
							<?php if ($about_section_submenu) { ?>
								<ul class="dropdown-menu">
								<?php if ($location_affiliation) { ?>
									<li class="nav-item">
										<a class="nav-link" href="#affiliation" title="Jump to the section of this page about Affiliation">Affiliation</a>
									</li>
								<?php }
								if ($prescription) { ?>
									<li class="Prescription Information">
										<a class="nav-link" href="#prescription-info" title="Jump to the section of this page about Prescription Information">Prescription Information</a>
									</li>
								<?php } ?>
								</ul>
							<?php }?>
						</li>
					<?php } ?>
					<?php if ($show_parking_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#parking-info" title="Jump to the section of this page about Parking Information">Parking Information</a>
						</li>
					<?php } ?>
					<?php if ($show_appointment_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#appointment-info" title="Jump to the section of this page about Appointment Information">Appointment Information</a>
						</li>
					<?php } ?>
					<?php if ($show_mychart_scheduling_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#scheduling" title="Jump to the section of this page about scheduling an appointment in MyChart"><?php echo esc_html(uamswp_fad_str($location_scheduling_title)); ?></a>
						</li>
					<?php } ?>
					<?php if ($show_telemed_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#telemedicine-info" title="Jump to the section of this page about Telemedicine Information">Telemedicine</a>
						</li>
					<?php } ?>
					<?php if ($show_portal_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#portal-info" title="Jump to the section of this page about the Patient Portal">Patient Portal</a>
						</li>
					<?php } ?>
					<?php if ($show_providers_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#providers" title="Jump to the section of this page about Providers">Providers</a>
						</li>
					<?php } ?>
					<?php if ($show_conditions_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#conditions" title="Jump to the section of this page about Conditions">Conditions</a>
						</li>
					<?php } ?>
					<?php if ($show_treatments_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#treatments" title="Jump to the section of this page about Treatments and Procedures">Treatments &amp; Procedures</a>
						</li>
					<?php } ?>
					<?php if ($show_aoe_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#expertise" title="Jump to the section of this page about Areas of Expertise">Areas of Expertise</a>
						</li>
					<?php } ?>
					<?php if ($show_child_locations_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#sub-clinics" title="Jump to the section of this page about additional clinics within this location">Clinics Within This Location</a>
						</li>
					<?php } ?>
					<?php if ($show_related_resource_section) { ?>
						<li class="nav-item">
							<a class="nav-link" href="#related-resources" title="Jump to the section of this page about Resources">Resources</a>
						</li>
					<?php } ?>
				</ul>
			</div>
		</nav>
	<?php } // endif
// End Jump Links Section

// Begin Location Alert Section
if ($show_location_alert_section) { ?>
	<section class="uams-module location-alert location-<?php echo esc_attr(uamswp_fad_str($location_alert_color) ?: 'alert-warning'); ?>" id="location-alert">
		<div class="container-fluid">
			<div class="row">
				<div class="col-xs-12">
					<h2 class="module-title<?php echo empty($location_alert_title) ? ' sr-only' : ''; ?>"><?php echo esc_html(uamswp_fad_str($location_alert_title) ?: 'Alert'); ?></h2>
					<?php echo $location_alert_text ? '<div class="module-body"><p>'.uamswp_fad_rich_text($location_alert_text).'</p></div>' : ''; ?>
				</div>
			</div>
		</div>
	</section>
	<?php } // endif
// End Location Alert Section

// Beginning Closing Information Section
if ($show_closing_section) { ?>
		<section class="uams-module location-alert location-alert-warning" id="closing-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title">Closing Information</span></h2>
						<div class="module-body">
							<?php echo uamswp_fad_rich_text($location_closing_info); ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Closing Information Section
