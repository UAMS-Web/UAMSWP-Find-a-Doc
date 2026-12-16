<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Set Conditions variables
$args = ([
    'post_type' => 'condition',
    'post_status' => 'publish',
    'orderby' => 'title',
    'order' => 'ASC',
    'posts_per_page' => -1,
    'post__in' => $profile->conditions_cpt,
]);
$profile->conditions_cpt_query = new WP_Query($args);
$profile->condition_schema = '';

// Set Treatments variables
$args = ([
    'post_type' => 'treatment',
    'post_status' => 'publish',
    'orderby' => 'title',
    'order' => 'ASC',
    'posts_per_page' => -1,
    'post__in' => $profile->treatments_cpt,
]);
$profile->treatments_cpt_query = new WP_Query($args);
$profile->treatment_schema = '';

// Set Areas of Expertise Variables
$profile->expertise_valid = false;
if ($profile->expertises) {
    foreach ($profile->expertises as $expertise) {
        if (get_post_status(uamswp_fad_int($expertise)) === 'publish') {
            $profile->expertise_valid = true;
            // The flag is already set, so going on through the loop would set it again.
            // @pest-mutate-ignore: BreakToContinue
            break;
        }
    }
}

// Set Ratings variables
// $rating_request = '';
// $rating_data = '';
// $rating_valid = '';
// if ( $profile->npi ) {
//     $rating_request = wp_nrc_cached_api( $profile->npi );
//     $rating_data = json_decode( $rating_request );
//     if ( !empty( $rating_data ) ) {
//         $rating_valid = $rating_data->valid;
//     }
// }
// if ($rating_valid) { $profile->provider_field_classes = $profile->provider_field_classes . ' has-ratings'; }

$profile->pg_rating_valid = '';
$profile->pg_total_comment_count = '';
// Read only when the rating is valid, which sets each of them first.
$profile->avg_rating = null;
$profile->review_count = null;
$profile->comment_count = null;
// if ( $profile->npi ) {
// $pg_rating_request = get_post_meta( get_the_ID(), '_syndicated_api_data', true ); // wp_pg_cached_api( $profile->npi, 10 );
// $profile->pg_rating_data = json_decode( $pg_rating_request ); // Remove the redundant decode
/** @var PressGaneyRatingData|null $pg_payload */
$pg_payload = uamswp_fad_pg_payload(get_post_meta(uamswp_fad_int(get_the_ID()), '_syndicated_api_data', true));
$profile->pg_rating_data = $pg_payload;
if (is_object($profile->pg_rating_data) && ($profile->pg_rating_data->status->code == '200')) {
    $profile->pg_rating_valid = (($profile->pg_rating_data->data->entities[0]->totalRatingCount) >= 30);
    $profile->pg_total_comment_count = $profile->pg_rating_data->data->entities[0]->totalCommentCount;
}

// }
if ($profile->pg_rating_valid) {
    $profile->provider_field_classes .= ' has-ratings';
}

// Clinical Resources
$profile->resources = get_field('physician_clinical_resources');
$resource_postsPerPage = 4; // Set this value to preferred value (-1, 4, 6, 8, 10, 12)
$args = ([
    'post_type' => 'clinical-resource',
    'order' => 'DESC',
    'orderby' => 'post_date',
    'posts_per_page' => $resource_postsPerPage,
    'post_status' => 'publish',
    'post__in' => $profile->resources,
]);
$profile->resource_query = new WP_Query($args);
