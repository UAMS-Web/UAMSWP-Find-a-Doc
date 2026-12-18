<?php
/*
 *
 * UAMS Find-a-Doc Locations Block
 *
 */

/**
 * Optional: an including file may set these to override the block's fields. When `$more` is on, the
 * partial reads each one it finds empty from the block, so each is set before it is printed.
 *
 * @var mixed $more_text
 * @var mixed $more_button_text
 * @var mixed $more_button_url
 * @var mixed $more_button_color
 */

// Editor placeholder for a newly inserted, still-empty block (ACF Blocks V3).
if (function_exists('uams_fad_block_placeholder') && uams_fad_block_placeholder($block ?? null, $is_preview ?? false)) {
    return;
}

// Create the id attribute from the id ACF gives the block.
$block_data = uamswp_fad_assoc($block ?? null);
$id = 'locations-'.uamswp_fad_str($block_data['id'] ?? null);

// Load values.
if (empty($heading)) {
    /** @var string|false|null $heading */
    $heading = get_field('block_fad_locations_heading');
}
if (empty($content_block)) {
    /** @var string|false|null $content_block */
    $content_block = get_field('block_fad_locations_description');
}
if (empty($background_color)) {
    /** @var string|false|null $background_color */
    $background_color = get_field('block_fad_locations_background_color');
}
if (empty($more)) {
    /** @var bool|null $more */
    $more = get_field('block_fad_locations_more');
}
// Read only by the button, which prints only when $more holds and the value is set below; PHPStan needs it defined.
// @pest-mutate-ignore: EmptyStringToNotEmpty
$more_button_description_attr = '';
if ($more) {
    if (empty($more_text)) {
        /** @var string|false|null $more_text */
        $more_text = get_field('block_fad_locations_more_text');
    }
    if (empty($more_button_text)) {
        /** @var string|false|null $more_button_text */
        $more_button_text = get_field('block_fad_locations_more_button_text');
    }
    if (empty($more_button_url)) {
        /** @var array{title: string, url: string, target: string}|false|null $more_button_url */
        $more_button_url = get_field('block_fad_locations_more_button_url');
    }
    if (empty($more_button_target) && is_array($more_button_url)) {
        $more_button_target = $more_button_url['target'];
    }
    if (is_array($more_button_url) && isset($more_button_url['url'])) {
        $more_button_url = $more_button_url['url'];
    }
    if (empty($more_button_description)) {
        /** @var string|false|null $more_button_description */
        $more_button_description = get_field('block_fad_locations_more_button_description');
    }
    $more_button_description_attr = uamswp_fad_str($more_button_description);
    $more_button_description_attr = str_replace('"', "'", $more_button_description_attr); // Replace double quotes with single quote
    $more_button_description_attr = str_replace('&#8217;', "'", $more_button_description_attr); // Replace right single quote with single quote
    $more_button_description_attr = str_replace('&nbsp;', ' ', $more_button_description_attr); // Convert non-breaking space entity text to a normal space before it is encoded
    $more_button_description_attr = htmlentities($more_button_description_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
    $more_button_description_attr = str_replace('&nbsp;', ' ', $more_button_description_attr); // Convert non-breaking space with normal space
    $more_button_description_attr = html_entity_decode($more_button_description_attr); // Convert HTML entities to their corresponding characters
    if (empty($more_button_color) && ($background_color === 'bg-white' || $background_color === 'bg-gray')) {
        $more_button_color = 'primary';
    } else {
        $more_button_color = 'white';
    }
}

/** @var array<int, int|string> $filter_ids */
$filter_ids = get_field('block_fad_locations_filter_ids') ?: [];
/** @var array<int, int|string>|false|null $filter_type */
$filter_type = get_field('block_fad_locations_filter_type');
/** @var array<int, int|string>|false|null $filter_region */
$filter_region = get_field('block_fad_locations_filter_region');
/** @var array<int, int|string> $filter_aoe */
$filter_aoe = get_field('block_fad_locations_filter_aoe') ?: [];

$post_ids = [];
// An area of expertise filter limits the locations to the ones it links, so one that links none leaves none (#1735)
if (! empty($filter_aoe)) {
    $post_ids = uamswp_fad_relationship_meta_query('location', 'location_expertise', $filter_aoe);
}

$tax_query = [];
if (! empty($filter_region) && ! empty($filter_type)) {
    $tax_query[] = ['relation' => 'AND'];
}
if (! empty($filter_type)) {
    $tax_query[] = [
        'taxonomy' => 'location_type',
        'terms' => $filter_type,
    ];
}
if (! empty($filter_region)) {
    $tax_query[] = [
        'taxonomy' => 'region',
        'terms' => $filter_region,
    ];
}

if ($filter_type || $filter_region || $filter_aoe || $filter_ids) {
    // WP_Query reads an empty post__in as no limit, so an expertise filter that leaves no locations runs no query
    if ($filter_aoe && $post_ids === []) {
        $post_ids = $filter_ids;
    } elseif ($filter_type || $filter_region || $filter_aoe) {
        // Build Query to get Ids from filters
        $args = ([
            'post_type' => 'location',
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'post__in' => $post_ids,
            'tax_query' => $tax_query,
            'fields' => 'ids',
        ]);
        $filtered_query = new WP_Query($args);
        $post_ids = array_unique(array_merge($filter_ids, uamswp_fad_ids($filtered_query->posts)));
    } else {
        $post_ids = $filter_ids;
    }

    // Build Main Query from Post Ids (Filtered IDs + Specific IDs)
    $args = ([
        'post_type' => 'location',
        'order' => 'ASC',
        'orderby' => 'title',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'post__in' => $post_ids,
    ]);
    $location_query = $post_ids === [] ? null : new WP_Query($args);

    if ($location_query instanceof WP_Query && $location_query->have_posts()) { ?>
        <section class="uams-module location-list alignfull <?php echo esc_attr(uamswp_fad_str($background_color) ?: 'bg-auto'); ?>" id="<?php echo esc_attr($id); ?>">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($heading)); ?></span></h2>
                        <?php echo $content_block ? '<div class="module-description"><p>'.uamswp_fad_rich_text($content_block).'</p></div>' : ''; ?>
                        <div class="card-list-container location-card-list-container">
                            <div class="card-list">
                            <?php while ($location_query->have_posts()) {
                                $location_query->the_post();
                                $id = get_the_ID();
                                include UAMS_FAD_PATH.'/templates/loops/location-card.php';
                            }
        wp_reset_postdata(); ?>
                        </div>
                        <?php if ($more) { ?>
                            <div class="more">
                                <p class="lead"><?php echo esc_html(uamswp_fad_str($more_text)); ?></p>
                                <div class="cta-container">
                                    <a href="<?php echo esc_url(uamswp_fad_str($more_button_url)); ?>" class="btn btn-outline-<?php echo esc_attr(uamswp_fad_str($more_button_color)); ?>" aria-label="<?php echo esc_attr($more_button_description_attr); ?>"<?php echo uams_fad_link_target_attributes($more_button_target ?? null); ?>><?php echo esc_html(uamswp_fad_str($more_button_text)); ?></a>
                                </div>
                            </div>
                        <?php } // endif?>
                    </div>
                </div>
            </div>
            </div>
        </section>
    <?php
    }
}
