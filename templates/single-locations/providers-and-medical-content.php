<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var WP_Query $conditions_cpt_query
 * @var WP_Query $expertise_query
 * @var string $page_title_phrase
 * @var bool $show_aoe_section
 * @var bool $show_conditions_section
 * @var bool $show_providers_section
 * @var bool $show_treatments_section
 * @var WP_Query $treatments_cpt_query
 */

// Begin Providers Section
if ($show_providers_section) {
    /** @var list<int> $provider_ids */
    ?>
		<section class="uams-module bg-auto" id="providers">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Providers at <?php echo esc_html($page_title_phrase); ?></span></h2>
						<?php echo do_shortcode('[uamswp_provider_title_ajax_filter providers="'.implode(',', $provider_ids).'"]'); ?>
						<div class="card-list-container">
							<div class="card-list card-list-doctors">
								<?php
                                    $title_list = [];
    /** @var WP_Query $physicians_query */
    while ($physicians_query->have_posts()) {
        $physicians_query->the_post();
        $id = get_the_ID();
        include UAMS_FAD_PATH.'/templates/loops/physician-card.php';
        $title_list[] = get_field('physician_title', $id);
    }
    echo '<data id="provider_ids" data-postids="'.esc_attr(implode(',', uamswp_fad_ids($provider_ids))).'," data-titles="'.esc_attr(implode(',', array_unique($title_list))).',"></data>';
    wp_reset_postdata();
    ?>
							</div>
						</div>
						<div class="ajax-filter-load-more">
							<button class="btn btn-lg btn-primary" aria-label="Load all providers">Load All</button>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Providers Section

// Begin Conditions Section
if ($show_conditions_section) {
    $condition_context = 'single-location';
    $condition_heading_related_name = $page_title_phrase; // To what is it related?

    include UAMS_FAD_PATH.'/templates/loops/conditions-cpt-loop.php';
    $condition_schema = '';
    /** @var WP_Post $condition */
    foreach ($conditions_cpt_query->posts as $condition) {
        $condition_schema .= '{
			"@type": "MedicalSpecialty",
			"name": "'.uamswp_fad_schema_text($condition->post_title).'",
			"url":"'.uamswp_fad_schema_text(get_the_permalink($condition->ID)).'"
			},';
    } // endforeach
} // endif
// End Conditions Section

// Begin Treatments and Procedures Section
if ($show_treatments_section) {
    $treatment_context = 'single-location';
    $treatment_heading_related_name = $page_title_phrase; // To what is it related?
    include UAMS_FAD_PATH.'/templates/loops/treatments-cpt-loop.php';
    $treatment_schema = '';
    /** @var WP_Post $treatment */
    foreach ($treatments_cpt_query->posts as $treatment) {
        $treatment_schema .= '{
			"@type": "MedicalSpecialty",
			"name": "'.uamswp_fad_schema_text($treatment->post_title).'",
			"url":"'.uamswp_fad_schema_text(get_the_permalink($treatment->ID)).'"
			},';
    } // endforeach
} // endif
// End Treatments and Procedures Section

// Begin Areas of Expertise Section
if ($show_aoe_section) { ?>
		<section class="uams-module expertise-list bg-auto" id="expertise">
			<div class="container-fluid">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><span class="title">Areas of Expertise Represented at <?php echo esc_html($page_title_phrase); ?></span></h2>
						<div class="card-list-container">
							<div class="card-list card-list-expertise">
							<?php
                        while ($expertise_query->have_posts()) {
                            $expertise_query->the_post();
                            $id = get_the_ID();
                            include UAMS_FAD_PATH.'/templates/loops/expertise-card.php';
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
// End Areas of Expertise Section
