<?php
/**
 *  Template Name: Physician Loop
 *  Designed for physicians
 */

/**
 * WordPress' global `$post`, set by `the_post()` in the loop below (FacetWP runs this file from its
 * stored template code, in global scope).
 *
 * @var WP_Post $post
 */
?>
	<?php if (have_posts()) {
	    while (have_posts()) {
	        the_post(); ?>
	<?php
    $degrees = get_field('physician_degree');
	        $degree_list = '';
	        $i = 1;
	        if ($degrees) {
	            foreach (uamswp_fad_arr($degrees) as $degree) {
	                $degree_list .= uamswp_fad_term_name($degree, 'degree');
	                if (count($degrees) > $i) {
	                    $degree_list .= ', ';
	                }
	                $i++;
	            }
	        } ?>
	<?php
	            $full_name = get_field('physician_first_name').' '.(get_field('physician_middle_name') ? get_field('physician_middle_name').' ' : '').get_field('physician_last_name').(get_field('physician_pedigree') ? '&nbsp;'.get_field('physician_pedigree') : '').($degree_list ? ', '.$degree_list : '');
	        $full_name_attr = $full_name;
	        $full_name_attr = str_replace('"', "'", $full_name_attr); // Replace double quotes with single quote
	        $full_name_attr = str_replace('&#8217;', "'", $full_name_attr); // Replace right single quote with single quote
	        $full_name_attr = str_replace('&nbsp;', ' ', $full_name_attr); // Convert non-breaking space entity text to a normal space before it is encoded
	        $full_name_attr = htmlentities($full_name_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
	        $full_name_attr = str_replace('&nbsp;', ' ', $full_name_attr); // Convert non-breaking space with normal space
	        $full_name_attr = html_entity_decode($full_name_attr); // Convert HTML entities to their corresponding characters

	        // Get resident values

	        $physician_resident = uamswp_provider_is_resident();
	        $physician_resident_title_name = 'Resident Physician';
	        $physician_service_line = get_field('physician_service_line');

	        // Get clinical specialty and occupation title values

	        // Eliminate PHP errors

	        $provider_occupation_title = '';

	        if ($physician_resident) {

	            // Clinical Occupation Title

	            $provider_occupation_title = $physician_resident_title_name;

	        } else {

	            // Clinical Specialty

	            $provider_specialty = get_field('physician_title');

	            // Clinical Occupation Title

	            if ($provider_specialty) {

	                $provider_specialty_term = get_term(uamswp_fad_int($provider_specialty), 'clinical_title');

	                if (is_object($provider_specialty_term) && ! is_wp_error($provider_specialty_term)) {

	                    // Get term name

	                    $provider_specialty_name = uamswp_fad_str($provider_specialty_term->name);

	                    // Get occupational title field from term

	                    $provider_occupation_title = uamswp_fad_str(get_field('clinical_specialization_title', $provider_specialty_term));

	                    // Set occupational title from term name as a fallback

	                    if (! $provider_occupation_title) {

	                        $provider_occupation_title = $provider_specialty_name;

	                    }

	                }

	            }

	        }

	        ?>
	<div class="col item-container">
		<div class="item">
			<div class="row">
				<div class="col image">
					<a href="<?php echo esc_url(uamswp_fad_str(get_permalink())); ?>" aria-label="Full profile for <?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" class="stretched-link" data-categorytitle="Photo" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>">
						<picture>
						<?php if (has_post_thumbnail() && function_exists('bis_get_attachment_image')) { ?>
							<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 243, 324, 'center', 'center', 'portrait-3-4'))); ?>"
								media="(min-width: 2054px)">
							<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 184, 245, 'center', 'center', 'portrait-3-4'))); ?>"
								media="(min-width: 1784px)">
							<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 243, 324, 'center', 'center', 'portrait-3-4'))); ?>"
								media="(min-width: 1200px)">
							<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 184, 245, 'center', 'center', 'portrait-3-4'))); ?>"
								media="(min-width: 768px)">
							<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 95, 127, 'center', 'center', 'portrait-3-4'))); ?>"
								media="(min-width: 576px)">
							<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 184, 245, 'center', 'center', 'portrait-3-4'))); ?>"
								media="(min-width: 1px)">
							<img src="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 184, 245, 'center', 'center', 'portrait-3-4'))); ?>" alt="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" />
						<?php } elseif (has_post_thumbnail()) { ?>
							<?php
	                        // Reached only without the image sizing function, which the Unit suite defines once and cannot undefine.
	                        // @pest-mutate-ignore: RemoveFunctionCall,RemoveArrayItem
	                        the_post_thumbnail('medium', ['itemprop' => 'image']); ?>
						<?php } else { ?>
							<source srcset="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_3-4.svg" media="(min-width: 1px)">
							<img src="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_3-4.jpg" alt="" role="presentation" />
						<?php } ?>
						</picture>
					</a>
				</div>
				<div class="col text">
					<div class="row">
						<div class="col-12 primary">
						<h3 class="h4">
							<a href="<?php echo esc_url(uamswp_fad_str(get_permalink())); ?>" aria-label="Full profile for <?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" data-categorytitle="Name" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>"><span class="name"><?php echo esc_html(uamswp_fad_str($full_name)); ?></span></a>
							<?php

	                                if ($provider_occupation_title) {
	                                    ?>
								<span class="subtitle"><?php echo esc_html(uamswp_fad_str($provider_occupation_title)); ?></span>
								<?php

	                                }

	        ?>
						</h3>
						<?php
	        if (get_field('physician_npi')) {

	            $npi = get_field('physician_npi');
	            // $request = wp_nrc_cached_api( $npi );

	            // $data = json_decode( $request );

	            $pg_rating_valid = false;
	            if ($npi) {
	                /** @var object{data: object{entities: list<object{totalRatingCount: int, totalCommentCount: int, overallRating: object{value: float|int|string}}>}}|null $pg_rating_data */
	                $pg_rating_data = uamswp_fad_pg_payload(get_post_meta(uamswp_fad_int(get_the_ID()), '_syndicated_api_data', true));
	                // The count check guards a payload with no count; for an object it gives the same answer as the count itself.
	                // @pest-mutate-ignore: BooleanAndToBooleanOr
	                if (is_object($pg_rating_data) && ! empty($pg_rating_data->data->entities[0]->totalRatingCount)) {
	                    $pg_rating_valid = (($pg_rating_data->data->entities[0]->totalRatingCount) >= 30);
	                }
	            }

	            if (! empty($pg_rating_data)) {

	                if ($pg_rating_valid) {
	                    $avg_rating = $pg_rating_data->data->entities[0]->overallRating->value;
	                    $review_count = $pg_rating_data->data->entities[0]->totalRatingCount;
	                    $comment_count = $pg_rating_data->data->entities[0]->totalCommentCount;
	                    echo '<div class="rating">';
	                    echo '<div class="star-ratings-sprite" title="'.esc_attr(uamswp_fad_str($avg_rating)).' out of 5"><div class="star-ratings-sprite-percentage" style="width: '.(floatval($avg_rating) / 5) * 100  .'%;"></div></div>';
	                    echo '<div class="ratings-count">'.esc_html(uamswp_fad_str($review_count)).' Ratings</div>';
	                    echo '</div>';
	                } else { ?>
									<p class="small"><em>Patient ratings are not available for this provider. <a data-toggle="modal" data-target="#why_not_modal" class="no-break" tabindex="0" href="#" data-categorytitle="Ratings Modal" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" aria-label="Learn why ratings are not available for this provider"><span aria-hidden="true">Why not?</span></a></em></p>
									<?php
	                }

	            }
	            // if( ! empty( $data ) ) {
	            //
	            // 	$rating_valid = $data->valid;
	            //
	            // 	if ( $rating_valid ){
	            // 		echo '<div class="rating">';
	            // 		echo '<div>NRC Data:</div>';
	            // 		echo '<div class="ratings-count">Rating: '. $data->profile->averageRatingStr . ' - ' . $data->profile->reviewcount .' Ratings</div>';
	            // 		echo '</div>';
	            // 	}
	            // }
	        } else { ?>
								<p class="small"><em>Patient ratings are not available for this provider. <a data-toggle="modal" data-target="#why_not_modal" class="no-break" tabindex="0" href="#" data-categorytitle="Ratings Modal" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" aria-label="Learn why ratings are not available for this provider"><span aria-hidden="true">Why not?</span></a></em></p>
							<?php
	        }
	        ?>

							<p><?php echo uamswp_fad_rich_text(get_field('physician_short_clinical_bio') ?: wp_trim_words(uamswp_fad_str(get_field('physician_clinical_bio')), 30, ' &hellip;')); ?></p>
						<a class="btn btn-primary" href="<?php echo esc_url(uamswp_fad_str(get_permalink($post->ID))); ?>" aria-label="Full profile for <?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" data-categorytitle="View Full Profile" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>">Full Profile</a>
						</div>
						<?php
	                    // Check for valid locations
	                    $locations = uamswp_fad_arr(get_field('physician_locations'));
	        $location_valid = false;
	        foreach ($locations as $location) {
	            // get_post_status() returns a string or false, so == and === agree; PublishedLocationLoopsTest reads this line as written.
	            // @pest-mutate-ignore: EqualToIdentical
	            if (get_post_status(uamswp_fad_int($location)) == 'publish') {
	                $location_valid = true;
	                break;
	            }
	        }
	        if ($locations && $location_valid) { ?>
							<div class="col-12 secondary">
								<h4 class="h5">Locations</h4>
									<ul>
										<?php foreach ($locations as $location) {
										    // get_post_status() returns a string or false, so == and === agree; PublishedLocationLoopsTest reads this line as written.
										    // @pest-mutate-ignore: EqualToIdentical
										    if (get_post_status(uamswp_fad_int($location)) == 'publish') {
										        $related_location = get_the_title(uamswp_fad_int($location));
										        $related_location_attr = $related_location;
										        $related_location_attr = str_replace('"', "'", $related_location_attr); // Replace double quotes with single quote
										        $related_location_attr = str_replace('&#8217;', "'", $related_location_attr); // Replace right single quote with single quote
										        $related_location_attr = str_replace('&nbsp;', ' ', $related_location_attr); // Convert non-breaking space entity text to a normal space before it is encoded
										        $related_location_attr = htmlentities($related_location_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
										        $related_location_attr = str_replace('&nbsp;', ' ', $related_location_attr); // Convert non-breaking space with normal space
										        $related_location_attr = html_entity_decode($related_location_attr); // Convert HTML entities to their corresponding characters
										        ?>
											<li>
												<a href="<?php echo esc_url(uamswp_fad_str(get_permalink(uamswp_fad_int($location)))); ?>" data-categorytitle="Related Location" data-typetitle="<?php echo esc_attr(uamswp_fad_str($related_location_attr)); ?>" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>">
													<?php echo esc_html(get_the_title(uamswp_fad_int($location))); ?>
												</a>
											</li>
										<?php } // endif
										} ?>
									</ul>
								<a class="btn btn-primary" href="<?php echo esc_url(uamswp_fad_str(get_permalink($post->ID))); ?>" aria-label="Full profile for <?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" data-categorytitle="View Full Profile" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>">Full Profile</a>
							</div>
						<?php } // endif?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php } ?>
		<link rel="stylesheet" type="text/css" href="https://www.docscores.com/resources/css/docscores-lotw.v1330-2018121714.css" />

	<?php } else { ?>
	<p><?php esc_html_e('Sorry, no providers matched your criteria.'); ?></p>
	<?php } ?>