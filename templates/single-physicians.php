<?php

declare(strict_types=1);
/*
 *  Get ACF fields to use for meta data
 *  Add description from provider short description or full description *
 */

/** @var WP_Post $post */
$profile = new UAMSWP_FAD_Provider_Profile; // The values the parts below share (#1693)

include UAMS_FAD_PATH.'/templates/single-physicians/provider-name.php'; // Provider name, degrees, prefix and name variants
include UAMS_FAD_PATH.'/templates/single-physicians/clinical-titles.php'; // Resident status, clinical specialty and occupation title
include UAMS_FAD_PATH.'/templates/single-physicians/locations-and-meta.php'; // Locations, expertise flags and the meta description
get_header();

while (have_posts()) {
    the_post();
    include UAMS_FAD_PATH.'/templates/single-physicians/acf-fields.php'; // ACF field values
    include UAMS_FAD_PATH.'/templates/single-physicians/content-classes.php'; // Classes that mark which content exists
    include UAMS_FAD_PATH.'/templates/single-physicians/related-content-queries.php'; // Conditions, treatments, expertise, ratings and resource queries
    include UAMS_FAD_PATH.'/templates/single-physicians/section-visibility.php'; // Which sections and jump links display
    include UAMS_FAD_PATH.'/templates/single-physicians/jump-links.php'; // Jump links and the location block
    include UAMS_FAD_PATH.'/templates/single-physicians/clinical-info.php'; // Appointment block, clinical bio, video and podcast
    include UAMS_FAD_PATH.'/templates/single-physicians/academic-info.php'; // Related resources and the academic background
    include UAMS_FAD_PATH.'/templates/single-physicians/research-info.php'; // Research bio
    include UAMS_FAD_PATH.'/templates/single-physicians/conditions-treatments-expertise.php'; // Conditions, treatments and areas of expertise
    include UAMS_FAD_PATH.'/templates/single-physicians/locations-ratings-and-schema.php'; // Locations, patient ratings, the closing appointment block and structured data
} // end of the loop.?>

<?php get_footer(); ?>