<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var string $condition_schema
 * @var string $hours_schema
 * @var bool|string|null $hoursvary
 * @var non-falsy-string $location_schema
 * @var string|false|null $locationphoto
 * @var string $modified_hours_schema
 * @var string $page_title
 * @var string $page_title_phrase
 * @var string $phone_schema The phone partial included in location-info.php adds the phone numbers to it.
 * @var WP_Post $post
 * @var bool $show_child_locations_section
 * @var bool $show_related_resource_section
 * @var string $treatment_schema
 */

// Begin Child Locations Section
if ($show_child_locations_section) { ?>
		<section class="uams-module location-list bg-auto" id="sub-clinics" aria-labelledby="sub-location-title" >
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title" id="sub-location-title"><span class="title">Additional Clinics Within <?php echo esc_html($page_title_phrase); ?></span></h2>
						<div class="card-list-container">
							<div class="card-list">
								<?php
                                /** @var WP_Query $children */
                                while ($children->have_posts()) {
                                    $children->the_post();
                                    $id = get_the_ID();
                                    $child_location_list = true; // Indicate that this is a list of child locations within this location
                                    include UAMS_FAD_PATH.'/templates/loops/location-card.php';
                                }
    wp_reset_postdata();
    ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Child Locations Section

// Begin Clinical Resources Section
if ($show_related_resource_section) {
    $resource_heading_related_pre = false; // "Related Resources"
    $resource_heading_related_post = true; // "Resources Related to __"
    $resource_heading_related_name = $page_title_phrase; // To what is it related?
    $resource_more_suppress = false; // Force div.more to not display
    $resource_more_key = '_resource_locations';
    $resource_more_value = $post->post_name;
    include UAMS_FAD_PATH.'/templates/blocks/clinical-resources.php';
}
// End Clinical Resources Section

?>
</main>
</div>

<?php // Schema Data
// Only display if enhanced schema does not exist
if (! function_exists('uams_physician_schema')) { ?>
<script type='application/ld+json'>
{
  "@context": "https://schema.org",
  "@type": "MedicalClinic",
  "name": "<?php echo uamswp_fad_schema_text($page_title); ?>",
  "url": "<?php echo uamswp_fad_schema_text(get_permalink()); ?>",
  "image": "<?php echo uamswp_fad_schema_text($locationphoto); ?>",
  <?php echo $condition_schema !== '' || $treatment_schema !== '' ? '"medicalSpecialty": ['.$condition_schema.$treatment_schema.'"" ],' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $location_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $modified_hours_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $hoursvary ? '' : $hours_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  <?php echo $phone_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built above.?>
  "logo": "<?php echo uamswp_fad_schema_text(get_stylesheet_directory_uri().'/assets/svg/uams-logo_health_horizontal_dark_386x50.png'); ?>"
}
</script>

<?php
} // End if for enhanced schema
