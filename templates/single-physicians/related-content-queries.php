<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var array<int, int|string>|false|null $conditions_cpt
 * @var array<int, int|string>|false|null $expertises
 * @var ''|(literal-string&lowercase-string&non-falsy-string) $provider_field_classes
 * @var array<int, int|string>|false|null $treatments_cpt
 */

// Set Conditions variables
$args = ([
    'post_type' => 'condition',
    'post_status' => 'publish',
    'orderby' => 'title',
    'order' => 'ASC',
    'posts_per_page' => -1,
    'post__in' => $conditions_cpt,
]);
$conditions_cpt_query = new WP_Query($args);
$condition_schema = '';

// Set Treatments variables
$args = ([
    'post_type' => 'treatment',
    'post_status' => 'publish',
    'orderby' => 'title',
    'order' => 'ASC',
    'posts_per_page' => -1,
    'post__in' => $treatments_cpt,
]);
$treatments_cpt_query = new WP_Query($args);
$treatment_schema = '';

// Set Areas of Expertise Variables
$expertise_valid = false;
if ($expertises) {
    foreach ($expertises as $expertise) {
        if (get_post_status(uamswp_fad_int($expertise)) === 'publish') {
            $expertise_valid = true;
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
// if ( $npi ) {
//     $rating_request = wp_nrc_cached_api( $npi );
//     $rating_data = json_decode( $rating_request );
//     if ( !empty( $rating_data ) ) {
//         $rating_valid = $rating_data->valid;
//     }
// }
// if ($rating_valid) { $provider_field_classes = $provider_field_classes . ' has-ratings'; }

$pg_rating_valid = '';
$pg_total_comment_count = '';
// Read only when the rating is valid, which sets each of them first.
$avg_rating = null;
$review_count = null;
$comment_count = null;
// if ( $npi ) {
// $pg_rating_request = get_post_meta( get_the_ID(), '_syndicated_api_data', true ); // wp_pg_cached_api( $npi, 10 );
// $pg_rating_data = json_decode( $pg_rating_request ); // Remove the redundant decode
/** @var object{status: object{code: string}, data: object{entities: list<object{totalRatingCount: int, totalCommentCount: int, overallRating: object{value: float|int, questionRatings: list<object{name: string, responseCount: int, value: float|int}>}, comments: list<object{overallRating: object{value: float|int}, comment: string, mentionTime: string}>}>}}|null $pg_rating_data */
$pg_rating_data = uamswp_fad_pg_payload(get_post_meta(uamswp_fad_int(get_the_ID()), '_syndicated_api_data', true));
if (is_object($pg_rating_data) && ($pg_rating_data->status->code == '200')) {
    $pg_rating_valid = (($pg_rating_data->data->entities[0]->totalRatingCount) >= 30);
    $pg_total_comment_count = $pg_rating_data->data->entities[0]->totalCommentCount;
}

// }
if ($pg_rating_valid) {
    $provider_field_classes .= ' has-ratings';
}

// Clinical Resources
$resources = get_field('physician_clinical_resources');
$resource_postsPerPage = 4; // Set this value to preferred value (-1, 4, 6, 8, 10, 12)
$args = ([
    'post_type' => 'clinical-resource',
    'order' => 'DESC',
    'orderby' => 'post_date',
    'posts_per_page' => $resource_postsPerPage,
    'post_status' => 'publish',
    'post__in' => $resources,
]);
$resource_query = new WP_Query($args);
