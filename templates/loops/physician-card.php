<?php
/**
 *  Template Name: Provider Loop - Card layout
 *  Designed for UAMS Find-a-Doc
 *
 *  Must be used inside a loop
 *  Required var: $id
 */

/**
 * Set by the file that includes this partial, which runs in that file's scope (#1232).
 *
 * @var int|false $id From `get_the_ID()`.
 */
$card_post_id = uamswp_fad_int($id);
?>
<?php
$degrees = get_field('physician_degree', $id);
$degree_list = '';
$i = 1;
if ($degrees) {
    foreach (uamswp_fad_arr($degrees) as $degree) {
        $degree_name = uamswp_fad_term_name($degree, 'degree');
        if ($degree_name !== '') {
            $degree_list .= $degree_name;
            if (count(uamswp_fad_arr($degrees)) > $i) {
                $degree_list .= ', ';
            }
        }
        $i++;
    }
}
?>
	<?php
    $full_name = get_field('physician_first_name', $id).' '.(get_field('physician_middle_name', $id) ? get_field('physician_middle_name', $id).' ' : '').get_field('physician_last_name', $id).(get_field('physician_pedigree', $id) ? '&nbsp;'.get_field('physician_pedigree', $id) : '').($degree_list ? ', '.$degree_list : '');
$full_name_attr = $full_name;
$full_name_attr = str_replace('"', "'", $full_name_attr); // Replace double quotes with single quote
$full_name_attr = str_replace('&#8217;', "'", $full_name_attr); // Replace right single quote with single quote
$full_name_attr = str_replace('&nbsp;', ' ', $full_name_attr); // Convert non-breaking space entity text to a normal space before it is encoded
$full_name_attr = htmlentities($full_name_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
$full_name_attr = str_replace('&nbsp;', ' ', $full_name_attr); // Convert non-breaking space with normal space
$full_name_attr = html_entity_decode($full_name_attr); // Convert HTML entities to their corresponding characters

// Get resident values

$physician_resident = uamswp_provider_is_resident($id);
$physician_resident_title_name = 'Resident Physician';

// Get clinical specialty and occupation title values

// Eliminate PHP errors

$provider_occupation_title = '';

if ($physician_resident) {

    // Clinical Occupation Title

    $provider_occupation_title = $physician_resident_title_name;

} else {

    // Clinical Specialty

    $provider_specialty = get_field('physician_title', $id);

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
	<div class="card">
		<picture>
			<?php if (has_post_thumbnail() && function_exists('bis_get_attachment_image')) { ?>
				<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id($card_post_id), 253, 337, 'center', 'center', 'portrait-3-4'))); ?>"
					media="(min-width: 1px)">
				<img src="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 253, 337, 'center', 'center', 'portrait-3-4'))); ?>" itemprop="image" class="card-img-top" alt="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" loading="lazy" />
			<?php } elseif (has_post_thumbnail()) { ?>
				<?php
                // Reached only without the image sizing function, which the Unit suite defines once and cannot undefine.
                echo get_the_post_thumbnail($card_post_id, 'medium', [
                    // As above.
                    // @pest-mutate-ignore: RemoveArrayItem
                    'itemprop' => 'image',
                    // As above.
                    // @pest-mutate-ignore: RemoveArrayItem
                    'class' => 'card-img-top',
                    // As above.
                    // @pest-mutate-ignore: RemoveArrayItem
                    'loading' => 'lazy',
                ]); ?>
			<?php } else { ?>
				<source srcset="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_3-4.svg" media="(min-width: 1px)">
				<img src="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_3-4.jpg" alt="" role="presentation" loading="lazy" />
			<?php } ?>
		</picture>
		<div class="card-body">
				<h3 class="card-title h6">
					<span class="name"><?php echo esc_html(uamswp_fad_str($full_name)); ?></span>
					<?php

                if ($provider_occupation_title) {
                    ?>
						<span class="subtitle"><?php echo esc_html(uamswp_fad_str($provider_occupation_title)); ?></span>
						<?php

                }

?>
				</h3>
		</div>
		<div class="btn-container">
			<div class="inner-container">
				<a href="<?php the_permalink($card_post_id); ?>" class="btn btn-primary stretched-link" aria-label="View profile for <?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($full_name_attr)); ?>">View Profile</a>
			</div>
		</div>
	</div>