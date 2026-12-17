<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var string|false|null $accept_new
 * @var 0|string|false|null $eligible_appt
 * @var array<int, int|string>|false|null $expertises
 * @var non-falsy-string $full_name
 * @var string $full_name_attr
 * @var bool $hide_medical_ontology
 * @var int|string $image_age Set in content-classes.php when the post has a thumbnail, the only case it is read.
 * @var int<0, max> $language_count
 * @var string $language_list
 * @var array<int, int|string>|false|null $languages
 * @var int<0, max> $location_count
 * @var bool $location_valid
 * @var array<int, int|string>|false|null $locations
 * @var array<int, int|string>|false|null $patients
 * @var PressGaneyRatingData $pg_rating_data
 * @var ''|bool $pg_rating_valid
 * @var string $primary_appointment_title
 * @var string $primary_appointment_title_attr
 * @var ''|(literal-string&lowercase-string&non-falsy-string) $provider_field_classes
 * @var string $provider_occupation_title
 * @var string|false|null $refer_req
 * @var string|false|null $second_opinion
 * @var int|string|false|null $service_line
 * @var bool $show_academic_section
 * @var bool $show_aoe_section
 * @var bool $show_appointment_section
 * @var bool $show_clinical_bio_section
 * @var bool $show_conditions_section
 * @var bool $show_jump_links_section
 * @var bool $show_locations_section
 * @var bool $show_podcast_section
 * @var bool $show_ratings_section
 * @var bool $show_related_resource_section
 * @var bool $show_research_section
 * @var bool $show_treatments_section
 */
?>

<div class="content-sidebar-wrap">
    <main class="doctor-item<?php echo esc_attr($provider_field_classes); ?>" id="genesis-content"<?php echo has_post_thumbnail() ? ' data-image-age="'.esc_attr(uamswp_fad_str($image_age)).'"' : ''; ?><?php echo $service_line ? ' data-service-line="'.esc_attr(uamswp_fad_term_name($service_line, 'service_line')).'"' : ''; ?>>
        <section class="container-fluid p-0 p-xs-8 p-sm-10 doctor-info bg-white">
            <div class="row mx-0 mx-xs-n4 mx-sm-n8">
                <div class="col-12 col-xs p-4 py-xs-0 px-xs-4 px-sm-8 order-2 text">
                    <h1 class="page-title">
                        <span class="name"><?php echo uamswp_provider_name_html($full_name); ?></span>
                        <?php

                        if ($provider_occupation_title) { ?>
                            <span class="subtitle"><?php echo esc_html(uamswp_fad_str($provider_occupation_title)); ?></span>
                        <?php } ?>
                    </h1>
                    <?php
                        $l = 1;
if ($location_valid) { ?>
                        <div data-sectiontitle="Primary Location">
                            <?php if ($eligible_appt) { ?>
                                <h2 class="h3">Primary Appointment Location</h2>
                            <?php } else { ?>
                                <h2 class="h3">Primary Location</h2>
                            <?php } // endif?>
                            <?php foreach (uamswp_fad_arr($locations) as $location) {
                                if ($l < 2) {
                                    if (get_post_status(uamswp_fad_int($location)) === 'publish') {

                                        // Reset variables

                                        /**
                                         * Which location supplies each address component. A
                                         * child location may override any one of them, so this
                                         * replaces the flat swap to the parent ID that the
                                         * address fields used to read through.
                                         */
                                        $location_source_ids = uamswp_fad_location_source_ids(uamswp_fad_int($location));

                                        // Parent Location
                                        $location_has_parent = get_field('location_parent', $location);
                                        $location_parent_id = get_field('location_parent_id', $location);
                                        $parent_location = ''; // Eliminate PHP errors
                                        // Read only when there is a parent, which sets each of them first.
                                        $parent_title = null;
                                        $parent_url = null;
                                        $parent_title_prepend = null;

                                        if ($location_has_parent && $location_parent_id) {
                                            $parent_location = get_post(uamswp_fad_int($location_parent_id));
                                        }
                                        // Get Post ID for Address & Image fields
                                        if ($parent_location) {
                                            $parent_id = $parent_location->ID;
                                            $parent_title = $parent_location->post_title;
                                            $parent_url = get_permalink($parent_id) ?: '';
                                            $parent_location_prepend_the = get_field('location_prepend_the', $parent_id);
                                            $parent_title_prepend = $parent_location_prepend_the ? 'the ' : '';
                                        }

                                        $location_address_1 = get_field('location_address_1', $location_source_ids['street']);
                                        $location_building = get_field('location_building', $location_source_ids['facility']);
                                        // A building counts only when its term still exists and is not the _none term, so a deleted building adds no empty line.
                                        $has_building = false;
                                        // uamswp_location_address_2() reads the name only when there is a building, which sets it below.
                                        // @pest-mutate-ignore: EmptyStringToNotEmpty
                                        $building_name = '';
                                        if ($location_building) {
                                            $building = get_term(uamswp_fad_int($location_building), 'building');
                                            if (is_object($building) && ! is_wp_error($building) && $building->slug !== '_none') {
                                                $has_building = true;
                                                $building_name = $building->name;
                                            }
                                        }
                                        /** @var array{value: int|string, choices: array<int|string, string>}|false $location_floor */
                                        $location_floor = get_field_object('location_building_floor', $location_source_ids['unit']);
                                        // Read only with a floor, which sets both.
                                        $location_floor_value = null;
                                        // The label is a string for the address helper; without a floor it is never read.
                                        // @pest-mutate-ignore: EmptyStringToNotEmpty
                                        $location_floor_label = '';
                                        if ($location_floor) {
                                            $location_floor_value = $location_floor['value'];
                                            $location_floor_label = $location_floor['choices'][$location_floor_value] ?? '';
                                        }
                                        $location_suite = get_field('location_suite', $location_source_ids['unit']);
                                        $location_address_2 = uamswp_location_address_2($has_building, esc_html(uamswp_fad_str($building_name)), $location_floor, $location_floor_value, esc_html(uamswp_fad_str($location_floor_label)), $location_suite ? esc_html(uamswp_fad_str($location_suite)) : false, '<br />', ', ');

                                        $location_address_2_deprecated = get_field('location_address_2', $location_source_ids['street']);
                                        if (! $location_address_2) {
                                            $location_address_2 = esc_html(uamswp_fad_str($location_address_2_deprecated));
                                        }

                                        $location_city = get_field('location_city', $location_source_ids['street']);
                                        $location_state = get_field('location_state', $location_source_ids['street']);
                                        $location_zip = get_field('location_zip', $location_source_ids['street']);

                                        ?>
                                <p><strong><?php echo esc_html(uamswp_fad_str($primary_appointment_title)); ?></strong><br />
                                <?php if ($parent_location) { ?>
                                    (Part of <?php echo esc_html(uamswp_fad_str($parent_title_prepend)); ?><a href="<?php echo esc_url($parent_url); ?>" data-categorytitle="Parent Name"><?php echo esc_html(uamswp_fad_str($parent_title)); ?></a>)<br />
                                <?php } // endif?>
                                <?php echo esc_html(uamswp_fad_str($location_address_1)); ?><br/>
                                <?php echo $location_address_2 ? $location_address_2.'<br/>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part of the address is escaped where it is read above.?>
                                <?php echo esc_html(uamswp_fad_str($location_city).', '.uamswp_fad_str($location_state).' '.uamswp_fad_str($location_zip)); ?>
                                </p>
                                <?php
                                        // Phone values
                                        $phone_output_id = $location;
                                        $phone_output = 'associated_locations';
                                        include UAMS_FAD_PATH.'/templates/blocks/locations-phone.php';
                                        ?>
                                <div class="btn-container">
                                    <a class="btn btn-primary" href="<?php echo esc_url(uamswp_fad_str(get_the_permalink(uamswp_fad_int($location)))); ?>" data-itemtitle="<?php echo esc_attr(uamswp_fad_str($primary_appointment_title_attr)); ?>" data-categorytitle="View Location">
                                        View Location
                                    </a>
                                    <?php if ($location_count > 1) { ?>
                                        <a class="btn btn-outline-primary" href="#locations" aria-label="Jump to list of locations for this provider" data-categorytitle="View All Locations">
                                            View All Locations
                                        </a>
                                    <?php } ?>
                                </div>
                                <?php $l++;
                                    }
                                } ?>
                            <?php }
                            // wp_reset_postdata();?>
                        </div>
						<?php } ?>
                    <h2 class="h3">Overview</h2>
                    <dl data-sectiontitle="Overview">
                    <?php // Display area(s) of expertise
                    $expertise_valid = false;
if ($expertises && ! $hide_medical_ontology) {
    foreach ($expertises as $expertise) {
        if (get_post_status(uamswp_fad_int($expertise)) === 'publish') {
            $expertise_valid = true;
            // The flag is already set, so going on through the loop would set it again.
            // @pest-mutate-ignore: BreakToContinue
            break;
        }
    }
    if ($expertise_valid) {
        ?>
                        <dt>Area<?php echo count($expertises) > 1 ? 's' : ''; ?> of Expertise</dt>
                        <?php foreach ($expertises as $expertise) {
                            if (get_post_status(uamswp_fad_int($expertise)) === 'publish' && $expertise !== 0) {
                                echo '<dd><a href="'.esc_url(uamswp_fad_str(get_permalink(uamswp_fad_int($expertise)))).'" target="_self" data-sectiontitle="Overview" data-categorytitle="View Area of Expertise">'.esc_html(get_the_title(uamswp_fad_int($expertise))).'</a></dd>';
                            }
                        } ?>
                        <?php }
    } ?>
                    <?php // Display if they accept new patients
    if ($eligible_appt) { ?>
                        <dt>Accepting New Patients</dt>
                        <?php
        if ($accept_new) {
            // Display if they require referrals for new patients
            if ($refer_req) { ?>
                                <dd>Yes (Referral Required)</dd>
                            <?php } else { ?>
                                <dd>Yes</dd>
                            <?php }
                            } else { ?>
                            <dd>No</dd>
                        <?php } // endif
    } // endif?>
                    <?php // Display if they will provide second opinions
    if ($second_opinion) { ?>
                        <dt>Provides Second Opinion</dt>
                        <dd>Yes</dd>
                    <?php } ?>
                    <?php // Display all patient types
        if ($patients) {
            ?>
                            <dt>Patient Type<?php echo count($patients) > 1 ? 's' : ''; ?></dt>
                            <?php foreach ($patients as $patient) { ?>
                                <?php echo '<dd>'.esc_html(uamswp_fad_term_name($patient, 'patient_type')).'</dd>';
                                ?>
                            <?php } ?>
                    <?php } // endif?>
                    <?php // Display all languages
                        if ($languages && $language_list === 'English') {
                            ?>
                        <dt class="sr-only">Language</dt>
                        <?php echo '<dd class="sr-only">'.esc_html($language_list).'</dd>'; ?>
                    <?php } else { ?>
                        <dt>Language<?php echo $language_count > 1 ? 's' : ''; ?></dt>
                        <?php echo '<dd>'.esc_html($language_list).'</dd>'; ?>
                    <?php } // endif?>
                    </dl>
                    <?php
                            echo '<div class="rating" aria-label="Patient Rating">';
if ($pg_rating_valid && is_object($pg_rating_data)) {
    $avg_rating = $pg_rating_data->data->entities[0]->overallRating->value;
    $avg_rating_dec = $pg_rating_data->data->entities[0]->overallRating->value;
    $review_count = $pg_rating_data->data->entities[0]->totalRatingCount;
    $comment_count = $pg_rating_data->data->entities[0]->totalCommentCount;
    echo '<div class="star-ratings-sprite"><div class="star-ratings-sprite-percentage" style="width: '.esc_attr(uamswp_fad_str(uamswp_fad_float($avg_rating_dec) / 5 * 100)).'%;"></div></div>';
    echo '<div class="ratings-score">'.esc_html(uamswp_fad_str($avg_rating)).'<span class="sr-only"> out of 5</span></div>';
    echo '<div class="w-100"></div>';
    echo '<a href="#ratings" aria-label="Jump to Patient Ratings and Reviews" data-sectiontitle="Overview">';
    echo '<div class="ratings-count-lg" aria-hidden="true">'.esc_html(uamswp_fad_str($review_count)).' Patient Satisfaction Ratings</div>';
    echo '<div class="ratings-comments-lg" aria-hidden="true">'.esc_html(uamswp_fad_str($comment_count)).' comments</div>';
    echo '</a>';
} else { ?>
                            <p class="small"><em>Patient ratings are not available for this provider. <a data-toggle="modal" data-target="#why_not_modal" class="no-break" tabindex="0" href="#" aria-label="Learn why ratings are not available for this provider" data-sectiontitle="Overview"><span aria-hidden="true">Why not?</span></a></em></p>
                        <?php
}
echo '</div>';
?>
                    <?php if (! $pg_rating_valid) { ?>
                        <div id="why_not_modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="why_not_modal" aria-modal="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="WhyNotTitle">Why are there no ratings?</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p>There is no publicly available rating for this medical professional for one of three reasons:</p>
                                        <ul>
                                            <li>He or she does not see patients</li>
                                            <li>He or she sees patients but has not yet received the minimum number of Patient Satisfaction Reviews. To be eligible for display, we require a minimum of 30 surveys. This ensures that the rating is statistically reliable and a true reflection of patient satisfaction.</li>
                                            <li>He or she is a resident physician.</li>
                                        </ul>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <?php
            $docphoto = '/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_3-4.jpg';
if (has_post_thumbnail()) { ?>
                <div class="col-12 col-xs px-0 px-xs-4 px-sm-8 order-1 image">
                    <picture>
                    <?php if (function_exists('bis_get_attachment_image')) { ?>
                        <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 389, 519, 'center', 'center', 'portrait-3-4'))); ?>"
                            media="(min-width: 1200px)">
                        <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 306, 408, 'center', 'center', 'portrait-3-4'))); ?>"
                            media="(min-width: 992px)">
                        <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 182, 243, 'center', 'center', 'portrait-3-4'))); ?>"
                            media="(min-width: 768px)">
                        <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 86, 115, 'center', 'center', 'portrait-3-4'))); ?>"
                            media="(min-width: 576px)">
                        <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 380, 507, 'center', 'center', 'portrait-3-4'))); ?>"
                            media="(min-width: 1px)">
                        <img src="<?php echo esc_url(uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 778, 1038, 'center', 'center', 'portrait-3-4'))); ?>" alt="<?php echo esc_attr($full_name_attr); ?>" />
                        <?php $docphoto = uamswp_fad_str(image_sizer(get_post_thumbnail_id(), 778, 1038, 'center', 'center', 'portrait-3-4'));
                    } else {
                        // Every test process defines image_sizer(), so this fallback for a site without it cannot run under test.
                        // @pest-mutate-ignore: RemoveArrayItem,RemoveFunctionCall
                        the_post_thumbnail('large', ['itemprop' => 'image']);
                        // Every test process defines image_sizer(), so this fallback for a site without it cannot run under test.
                        // @pest-mutate-ignore: TernaryNegated
                        $docphoto = get_the_post_thumbnail_url(null, 'large') ?: $docphoto;
                    } // endif?>
                    </picture>
                </div>
                <?php } // endif?>
            </div>
        </section>
        <?php // Begin Jump Links Section
        if ($show_jump_links_section) { ?>
            <nav class="uams-module less-padding navbar navbar-dark navbar-expand-xs jump-links" id="jump-links">
                <h2>Contents</h2>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#jump-link-nav" aria-controls="jump-link-nav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse inner-container" id="jump-link-nav">
                    <ul class="nav navbar-nav">
                        <?php if ($show_appointment_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#appointment-info-1">Make an Appointment</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_clinical_bio_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#clinical-info">About</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_podcast_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#podcast">Podcast</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_related_resource_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#related-resources" title="Jump to the section of this page about Resources">Resources</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_academic_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#academic-info">Academic Background</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_research_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#research-info">Research</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_conditions_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#conditions">Conditions</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_treatments_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#treatments">Treatments &amp; Procedures</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_aoe_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#expertise">Areas of Expertise</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_locations_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#locations">Locations</a>
                            </li>
                        <?php } ?>
                        <?php if ($show_ratings_section) { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="#ratings">Ratings &amp; Reviews</a>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </nav>
        <?php } // endif
