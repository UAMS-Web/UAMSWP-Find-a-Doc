<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */
?>        <?php
        if ($profile->show_locations_section && ! empty($profile->locations)) { ?>
        <section class="uams-module location-list bg-auto" id="locations">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <h2 class="module-title"><span class="title">Locations Where <?php echo uamswp_provider_name_html($profile->short_name); ?> Practices</span></h2>
                        <div class="card-list-container location-card-list-container">
                            <div class="card-list">
                            <?php $l = 1;
            $profile->location_schema = ',
    "address": [';
            ?>
                            <?php foreach ($profile->locations as $location) {
                                if (get_post_status(uamswp_fad_int($location)) === 'publish') {

                                    $id = $location;
                                    include UAMS_FAD_PATH.'/templates/loops/location-card.php';
                                    /**
                                     * Set by the location card partial.
                                     *
                                     * @var string|false|null $location_address_1
                                     * @var string $location_address_2_schema
                                     * @var string|false|null $location_city
                                     * @var string|false|null $location_state
                                     * @var string|false|null $location_zip
                                     * @var string|false|null $location_phone
                                     * @var bool $card_hides_address
                                     */
                                    // Schema data: no address for a mobile unit (#1725)
                                    if ($card_hides_address) {
                                        continue;
                                    }
                                    if ($l > 1) {
                                        $profile->location_schema .= ',';
                                    }
                                    $profile->location_schema .= '
                                        {
                                        "@type": "PostalAddress",
                                        "streetAddress": "'.uamswp_fad_schema_text($location_address_1).' '.uamswp_fad_schema_text($location_address_2_schema).'",
                                        "addressLocality": "'.uamswp_fad_schema_text($location_city).'",
                                        "addressRegion": "'.uamswp_fad_schema_text($location_state).'",
                                        "postalCode": "'.uamswp_fad_schema_text($location_zip).'",
                                        "telephone": "'.uamswp_fad_schema_text(format_phone_dash($location_phone)).'"
                                        }
                                        ';
                                    ?>

                                    <?php $l++; ?>
                                <?php } ?>
                            <?php }
                            $profile->location_schema .= ']
                                ';
            ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php } ?>
        <?php if ($profile->show_ratings_section && is_object($profile->pg_rating_data)) { ?>
        <section class="uams-module ratings-and-reviews bg-auto" id="ratings">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <h2 class="module-title"><span class="title">Patient Ratings &amp; Reviews</span></h2>
                        <div class="card overall-ratings text-center">
                            <div class="card-body">
                                <h3 class="sr-only">Average Ratings</h3>
                                <dl>
                                    <?php
                    $questionRatings = $profile->pg_rating_data->data->entities[0]->overallRating->questionRatings;
            $questionKey = array_search('Likelihood of recommending this provider', array_column($questionRatings, 'name')); // Find the key for 'Likelihood' question
            // A missing question gives false, which as a key reads as 0, so the first question moves to where it already is.
            // @pest-mutate-ignore: FalseToTrue
            if ($questionKey !== false) {
                $questionRatings = [$questionKey => $questionRatings[$questionKey]] + $questionRatings; // Move 'Likelihood' question to front of the array
            }
            foreach ($questionRatings as $questionRating) {
                if ($questionRating->responseCount > 0) { ?>
                                        <?php if (count($questionRatings) < 6 || ((stripos($questionRating->name, 'Would Recommend') === false) && (stripos($questionRating->name, 'Listened Carefully') === false) && (stripos($questionRating->name, 'Knew Medical History') === false) && (stripos($questionRating->name, 'Gave Enough Information') === false) && (stripos($questionRating->name, 'Trust Provider') === false))) { ?>
                                            <dt><?php echo esc_html(uamswp_fad_str($questionRating->name)); ?></dt>
                                            <dd>
                                                <div class="rating" aria-label="Patient Rating">
                                                    <div class="star-ratings-sprite"><div class="star-ratings-sprite-percentage" style="width: <?php echo floatval($questionRating->value) / 5 * 100; ?>%;"></div></div>
                                                    <div class="ratings-score-lg"><?php echo esc_html(uamswp_fad_str($questionRating->value)); ?><span class="sr-only"> out of 5</span></div>
                                                </div>
                                            </dd>
                                    <?php } ?>
                                    <?php }
                } ?>
                                </dl>
                            </div>
                            <div class="card-footer bg-transparent text-muted small">
                                <p class="h5">Overall: <?php echo esc_html(uamswp_fad_str($profile->pg_rating_data->data->entities[0]->overallRating->value)); ?> out of 5</p>
                                <p>(<?php
                                // The section is shown only for thirty ratings or more, so the count is never empty here.
                                // @pest-mutate-ignore: EmptyStringToNotEmpty
                                echo $profile->pg_rating_data->data->entities[0]->totalRatingCount ? esc_html(uamswp_fad_str($profile->pg_rating_data->data->entities[0]->totalRatingCount)).' Ratings' : ''; ?><?php echo $profile->pg_rating_data->data->entities[0]->totalCommentCount ? ', '.esc_html(uamswp_fad_str($profile->pg_rating_data->data->entities[0]->totalCommentCount)).' Comments' : ''; ?>)</p>
                            </div>
                        </div>
                        <?php /* -- AI Review Summary --  ** Disabled until further testing **
                        * if ( isset($profile->pg_rating_data->data->entities[0]->reviewSummary) && !empty($profile->pg_rating_data->data->entities[0]->reviewSummary) ) {
                        * <div class="card review-summary text-center" aria-label="Review Summary" itemprop="reviewSummary" itemscope itemtype="https://schema.org/ReviewSummary" itemref="overall-ratings" itemid="review-summary" style="margin: 0 auto 2rem; max-width: 100%; text-align: center; width: 33em;">
                        *    <div class="card-body">
                        *         <h3 class="h5 card-title">Comment Summary</h3>
                        *         <p class="card-text"><?php echo $profile->pg_rating_data->data->entities[0]->reviewSummary; ?></p>
                        *     </div>
                        *     <div class="card-footer bg-transparent text-muted small">
                        *         <p>AI Generated from the text of customer reviews</p>
                        *     </div>
                        * </div>
                        * } -- */ ?>
                        <?php
                        $reviews = $profile->pg_rating_data->data->entities[0]->comments;
            // if ( $reviews ) :?>
                        <?php // print_r($rating_data);
                $i = 0;
            ?>
                        <h3 class="sr-only">Individual Reviews</h3>
                        <div class="card-list-container">
                            <div class="card-list">
                                <?php foreach ($reviews as $review) {
                                    if ($i >= 6) {
                                        // Once six are shown every later review is skipped here too, so going on prints nothing more.
                                        // @pest-mutate-ignore: BreakToContinue
                                        break;
                                    }
                                    $i++; ?>
                                <div class="card">
                                    <div class="card-header bg-transparent">
                                        <div class="rating rating-center" aria-label="Average Rating">
                                            <div class="star-ratings-sprite"><div class="star-ratings-sprite-percentage" style="width: <?php echo floatval($review->overallRating->value) / 5 * 100; ?>%;"></div></div>
                                            <div class="ratings-score-lg" itemprop="ratingValue"><?php echo esc_html(uamswp_fad_str($review->overallRating->value)); ?><span class="sr-only"> out of 5</span></div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h4 class="sr-only">Comment</h4>
                                        <p class="card-text"><?php echo esc_html(uamswp_fad_str($review->comment)); ?></p>
                                    </div>
                                    <div class="card-footer bg-transparent text-muted small">
                                        <h4 class="sr-only">Date</h4>
                                        <?php
                                        // The template is not in strict mode, so date() reads a false time as 0, as the cast does.
                                        // @pest-mutate-ignore: RemoveIntegerCast
                                        echo esc_html(date('M d, Y', (int) strtotime($review->mentionTime))) ?>
                                    </div>
                                </div>
                                <?php } ?>
                            </div>
                        </div>
                        <?php if (count($reviews) > 6) { ?>
                        <div class="view-more text-center mt-8 mt-sm-10">
                            <button class="btn btn-secondary" data-toggle="modal" data-target="#MoreReviews" aria-label="View more individual reviews">View More</button>
                        </div>
                        <!-- Modal -->
                        <div class="modal fade" id="MoreReviews" tabindex="-1" role="dialog" aria-labelledby="more-reviews-title" aria-modal="true">
                            <div class="modal-dialog" role="document">
                                <style>
                                    .modal-pagination {
                                        display: flex;
                                        justify-content: center;
                                        margin-top: 20px;
                                    }
                                    .modal-pagination button {
                                        margin: 5px;
                                        padding: 10px 20px;
                                        background-color: #f4f4f4;
                                        border: none;
                                        cursor: pointer;
                                    }
                                    .modal-pagination button.active, .modal-pagination button:hover {
                                        background-color: #ddd;
                                    }

                                    /* Loading spinner styles */
                                    .loading-spinner {
                                        display: none; /* Initially hidden */
                                        margin: 20px auto;
                                        width: 40px;
                                        height: 40px;
                                        border-radius: 50%;
                                        border: 3px solid rgba(0, 0, 0, 0.1);
                                        border-top-color: #09ad75; /* Color of the spinner */
                                        animation: spin 1s ease-in-out infinite;
                                    }

                                    @keyframes spin {
                                        to { transform: rotate(360deg); }
                                    }
                                </style>
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="more-reviews-title">More Recent Reviews</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div id="comment-list" class="card-list" data-postid="<?php echo esc_attr(uamswp_fad_str(get_the_ID())); ?>" data-npi="<?php echo esc_attr(uamswp_fad_str($profile->npi)); ?>" data-commentcount="<?php echo esc_attr(uamswp_fad_str($profile->pg_total_comment_count)); ?>">
                                            <?php foreach ($reviews as $review) {
                                                ?>
                                            <div class="card">
                                                <div class="card-header bg-transparent">
                                                    <div class="rating rating-center" aria-label="Average Rating">
                                                        <div class="star-ratings-sprite"><div class="star-ratings-sprite-percentage" style="width: <?php echo floatval($review->overallRating->value) / 5 * 100; ?>%;"></div></div>
                                                        <div class="ratings-score-lg" itemprop="ratingValue"><?php echo esc_html(uamswp_fad_str($review->overallRating->value)); ?><span class="sr-only"> out of 5</span></div>
                                                    </div>
                                                </div>
                                                <div class="card-body">
                                                    <h4 class="sr-only">Comment</h4>
                                                    <p class="card-text"><?php echo esc_html(uamswp_fad_str($review->comment)); ?></p>
                                                </div>
                                                <div class="card-footer bg-transparent text-muted small">
                                                    <h4 class="sr-only">Date</h4>
                                                    <?php
                                                    // The template is not in strict mode, so date() reads a false time as 0, as the cast does.
                                                    // @pest-mutate-ignore: RemoveIntegerCast
                                                    echo esc_html(date('M d, Y', (int) strtotime($review->mentionTime))); ?>
                                                </div>
                                            </div>
                                            <?php } ?>
                                        </div>
                                        <div class="loading-spinner"></div> <!-- Loading spinner -->
                                        <div class="modal-pagination" id="pagination-controls">
                                            <!-- Pagination buttons will be inserted here -->
                                        </div>
                                    <!-- </div> -->
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                </div>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                        <?php // endif;?>

                    </div>
                </div>
            </div>
        </section>
        <?php } ?>
        <!-- <section class="uams-module news-list bg-auto" id="news">
            <div class="container-fluid"
                <div class="row">
                    <div class="col-12">
                        <h2 class="module-title"><span class="title">Latest News for {Name}</span></h2>
                        <div class="card-list-container">
                            <div class="card-list">
                                <div class="card">
                                    <img srcset="https://picsum.photos/434/244?image=1066" src="https://picsum.photos/434/244?image=1066" class="card-img-top" alt="Image description or Story title">
                                    <div class="card-body">
                                        <h3 class="card-title">
                                            <span class="name">Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.</span>
                                        </h3>
                                        <p class="card-text">Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor. Aenean massa. Cum sociis natoque.&nbsp;...</p>
                                        <a href="javascript:void(0)" class="btn btn-primary stretched-link" aria-label="Story title">Read Full Story</a>
                                    </div>
                                </div>
                                <div class="card">
                                    <img srcset="https://picsum.photos/434/244?image=348" src="https://picsum.photos/434/244?image=348" class="card-img-top" alt="Image description or Story title">
                                    <div class="card-body">
                                        <h3 class="card-title">
                                            <span class="name">Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.</span>
                                        </h3>
                                        <p class="card-text">Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor. Aenean massa. Cum sociis natoque.&nbsp;...</p>
                                        <a href="javascript:void(0)" class="btn btn-primary stretched-link" aria-label="Story title">Read Full Story</a>
                                    </div>
                                </div>
                                <div class="card">
                                    <img srcset="https://picsum.photos/434/244?image=823" src="https://picsum.photos/434/244?image=823" class="card-img-top" alt="Image description or Story title">
                                    <div class="card-body">
                                        <h3 class="card-title">
                                            <span class="name">Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.</span>
                                        </h3>
                                        <p class="card-text">Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor. Aenean massa. Cum sociis natoque.&nbsp;...</p>
                                        <a href="javascript:void(0)" class="btn btn-primary stretched-link" aria-label="Story title">Read Full Story</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section> -->
        <?php if (
            $profile->show_appointment_section &&
            (
                $profile->show_clinical_bio_section
                || $profile->show_academic_section
                || $profile->show_podcast_section
                || $profile->show_research_section
                || $profile->show_conditions_section
                || $profile->show_treatments_section
                || $profile->show_aoe_section
                || $profile->show_locations_section
                || $profile->show_ratings_section
            )
        ) {
            $appointment_block_instance = 2;
            // templates/blocks/appointment-provider.php reads these from the scope it is included in.
            $accept_new = $profile->accept_new;
            $location_count = $profile->location_count;
            $location_valid = $profile->location_valid;
            $primary_appointment_title = $profile->primary_appointment_title;
            $refer_req = $profile->refer_req;
            $short_name = $profile->short_name;
            include UAMS_FAD_PATH.'/templates/blocks/appointment-provider.php';
        } ?>
    </main>
</div>

<?php // Schema Data
    if (! function_exists('uams_physician_schema')) { ?>
<script type='application/ld+json'>
{
  "@context": "https://schema.org",
  "@type": "Physician",
  "name": "<?php echo uamswp_fad_schema_text($profile->full_name_attr); ?>",
  "url": "<?php echo uamswp_fad_schema_text(get_permalink()); ?>",
  "logo": "<?php echo uamswp_fad_schema_text(get_stylesheet_directory_uri().'/assets/svg/uams-logo_health_horizontal_dark_386x50.png'); ?>",
  "image": "<?php echo uamswp_fad_schema_text($profile->docphoto); ?>",
  "description": "<?php echo uamswp_fad_schema_text($profile->schema_description); ?>"
  <?php
        if ($profile->condition_schema || $profile->treatment_schema) {
            echo ',';
            echo '"medicalSpecialty": [';
            echo $profile->condition_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built.
            echo $profile->treatment_schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built.
            echo ']';
        }
        echo $profile->location_schema ?: ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value in it is encoded with uamswp_fad_schema_text() where the schema is built.?>
  <?php if ($profile->pg_rating_valid) { ?>
,
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": "<?php echo uamswp_fad_schema_text($profile->avg_rating); ?>",
    "ratingCount": "<?php echo uamswp_fad_schema_text($profile->review_count); ?>"
    <?php echo $profile->comment_count ? ',
"reviewCount": "'.uamswp_fad_schema_text($profile->comment_count).'"' : ''; ?>
   }
  <?php } ?>
}
</script>
<?php
    } // End if for schema data
