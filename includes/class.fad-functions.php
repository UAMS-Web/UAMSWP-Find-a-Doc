<?php

declare(strict_types=1);
// Ajax Search Pro modifications
add_filter('asp_results', 'asp_custom_link_meta_results', 1);
/**
 * @param  array<int|string, stdClass>  $results
 * @return array<int|string, stdClass>
 */
function asp_custom_link_meta_results($results)
{

    // Parse through each result item
    $full_name = '';
    $new_desc = '';
    foreach ($results as $k => $v) {
        $v_id = uamswp_fad_int($v->id);
        if (($v->content_type === 'pagepost') && (get_post_type($v_id) === 'provider')) {
            $degrees = get_field('physician_degree', $v_id);
            $degree_list = '';
            $i = 1;
            if ($degrees) {
                foreach (uamswp_fad_arr($degrees) as $degree) {
                    $degree_name = get_term(uamswp_fad_int($degree), 'degree');
                    $degree_list .= uamswp_fad_str(($degree_name->name ?? ''));
                    if (count(uamswp_fad_arr($degrees)) > $i) {
                        $degree_list .= ', ';
                    }

                    $i++;
                }
            }

            // $new_url = '/directory/physician/' . get_post_field( 'post_name', $v->id ) .'/';
            $full_name = uamswp_fad_str(get_field('physician_first_name', $v_id)).' '.(uamswp_fad_str(get_field('physician_middle_name', $v_id)) ? uamswp_fad_str(get_field('physician_middle_name', $v_id)).' ' : '').uamswp_fad_str(get_field('physician_last_name', $v_id)).($degree_list ? ', '.$degree_list : '');
            $new_desc = get_field('physician_short_clinical_bio', $v_id);
        }

        // Change only, if the meta is specified
        // if ( !empty($new_url) )
        //    		$results[$k]->link  = $new_url;
        if (! empty($full_name)) {
            $results[$k]->title = $full_name;
        }

        if (! empty($new_desc)) {
            $results[$k]->content = $new_desc;
        }

        // $new_url = ''; //Reset
        $full_name = ''; // Reset
        $new_desc = ''; // Reset
    }

    return $results;
    // }
}

// Enqueue for Admin

/**
 * @param  mixed  $hook
 */
function uamswp_admin_scripts($hook): void
{

    if (
        in_array($hook, ['post.php', 'edit-tags.php', 'term.php']) // Taxonomy term
    ) {

        wp_enqueue_script('acf-admin-js', UAMS_FAD_ROOT_URL.'admin/js/acf-admin.js', ['jquery'], null, true);
        wp_enqueue_script('medline-acf-js', UAMS_FAD_ROOT_URL.'admin/js/acf-medline.js', ['jquery'], null, true);
        // wp_enqueue_stylesheet( 'plugin-main-style', plugins_url( 'css/plugin-main.css', dirname( __FILE__) ) );

    }

    // if (
    // 	$hook == 'term.php'
    // 	||
    // 	$hook == 'edit-tags.php'
    // ) {
    //
    // 	wp_enqueue_script( 'medline-acf-js', UAMS_FAD_ROOT_URL . 'admin/js/acf-medline.js', array('jquery'), null, true );
    //
    // }

}

add_action('admin_enqueue_scripts', 'uamswp_admin_scripts');

// pubmed finder
new pubmed_field_on_change;

class pubmed_field_on_change
{
    public function __construct()
    {
        // enqueue js extension for acf
        // do this when ACF in enqueuing scripts
        add_action('acf/input/admin_enqueue_scripts', [$this, 'enqueue_script']);
        // ajax action for loading values
        add_action('wp_ajax_load_content_from_pubmed', [$this, 'load_content_from_pubmed']);
    } // end public function __construct

    public function load_content_from_pubmed(): bool
    {
        // this is the ajax function that gets the related values and returns them

        // check for our other required values
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Only logged-in editors reach this action (wp_ajax_ without nopriv), and it reads PubMed and writes nothing.
        if (! isset($_POST['pmid'])) {
            // phpcs:enable WordPress.Security.NonceVerification.Missing
            // echo json_encode(false);
            uamswp_fad_exit();
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Only logged-in editors reach this action (wp_ajax_ without nopriv), and it reads PubMed and writes nothing.
        $idstr = uamswp_fad_request_int($_POST, 'pmid'); // '22703441';
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        // make json api call
        $host = 'http://eutils.ncbi.nlm.nih.gov/entrez/eutils/esummary.fcgi?db=pubmed&retmode=json&id={IDS}';
        // insert the pmid
        // The file declares no strict types, so the integer is turned into text by str_replace() itself.
        // @pest-mutate-ignore: RemoveStringCast
        $url = str_replace('{IDS}', (string) $idstr, $host);
        // get json data
        $request = wp_remote_get($url);

        $json = wp_remote_retrieve_body($request);
        if (is_wp_error($request)) {
            return false; // Bail early
        }

        // make the data readable
        /** @var object{result: stdClass} $obj */
        $obj = json_decode($json);

        // Get values
        /** @var stdClass $result */
        $result = $obj->result->$idstr;
        $title = uamswp_fad_str($result->title);
        // create authors array, just in case
        $authors = [];
        $authorlist = '';
        // $last_author = end(array_keys($result->authors)); // unused
        /** @var array<int, stdClass> $result_authors */
        $result_authors = uamswp_fad_arr($result->authors);
        foreach ($result_authors as $author) {
            $name = uamswp_fad_str($author->name);
            $authors[] = $name;
            $authorlist .= $name;
            if (next($result_authors) === false) {
                $authorlist .= '.';
            } else {
                $authorlist .= ', ';
            }
        }

        $source = uamswp_fad_str($result->source);
        $volume = uamswp_fad_str($result->volume);
        $issue = uamswp_fad_str($result->issue);
        $pages = uamswp_fad_str($result->pages);
        $date = uamswp_fad_str($result->pubdate);
        $doi = uamswp_fad_str($result->elocationid);

        // create full reference
        if ($title !== '') {
            $full = $authorlist.' '.$title.' '.$source.'. '.$date.'; ';
            $full .= $volume.'('.$issue.'):'.$pages.'. '.$doi.' PMID: '.$idstr.'. <br/> View in Pubmed: <a href="https://www.ncbi.nlm.nih.gov/pubmed/'.$idstr.'" target="_blank">'.$idstr.'</a>';
        } else {
            $full = '';
        }

        // put all the values into an array and return it as json
        $array = [
            'full' => htmlentities($full),
            'title' => $title,
            'authors' => $authors,
            'url' => $url,
            'id' => $result->uid,
        ];
        echo json_encode($array);
        uamswp_fad_exit();
        // }

    } // end public function load_content_from_relationship

    public function enqueue_script(): void
    {
        // enqueue acf extenstion

        // only enqueue the script on the post page where it needs to run
        /* *** THIS IS IMPORTANT
               ACF uses the same scripts as well as the same field identification
               markup (the data-key attribute) if the ACF field group editor
               because of this, if you load and run your custom javascript on
               the field group editor page it can have unintended side effects
               on this page. It is important to always make sure you're only
               loading scripts where you need them.
        */

        // the handle should be changed to your own unique handle
        $handle = 'pubmed_field_on_change';

        // I'm using this method to set the src because
        // I don't know where this file will be located
        // you should alter this to use the correct functions
        // to get the theme, template or plugin path
        // to set the src value to point to the javascript file
        $src = UAMS_FAD_ROOT_URL.'/assets/js/acf-pubmed.js';
        // make this script dependent on acf-input
        $depends = ['acf-input'];

        wp_register_script($handle, $src, $depends);

        wp_enqueue_script($handle);
    } // end public function enqueue_script

} // end class my_dynmamic_field_on_relationship

// Pubmed API shortcode
// Example: [pubmed terms="Chernoff%20R%5BAuthor%5D" count="10"]
function fad_script_register(): void
{
    global $post_type;
    if (! is_admin()) {
        wp_register_script('pubmed-api', UAMS_FAD_ROOT_URL.'assets/js/pubmed-api-async.js', ['jquery'], null, true);
    }

    if ((is_single() && ($post_type === 'location'))) {
        wp_enqueue_style('leaflet-css', UAMS_FAD_ROOT_URL.'assets/leaflet/leaflet.css', [], '1.1', 'all');
        wp_enqueue_script('leaflet-js', UAMS_FAD_ROOT_URL.'assets/leaflet/leaflet.js', [], null, false);
    }

    if ((is_archive() && (($post_type === 'provider') || ($post_type === 'location')))) {
        wp_enqueue_script('mobile-filter-toggle', UAMS_FAD_ROOT_URL.'assets/js/mobile-filter-toggle.js', ['jquery'], null, false);
    }

    wp_enqueue_style('fad-app-css', UAMS_FAD_ROOT_URL.'assets/css/app.css', [], UAMS_FAD_VERSION, 'all');
    wp_enqueue_style('fad-css', UAMS_FAD_ROOT_URL.'assets/css/style.css', [], UAMS_FAD_VERSION, 'all');
}

add_action('wp_enqueue_scripts', 'fad_script_register');
/**
 * @param  mixed  $atts
 */
function uams_pubmed_shortcode($atts): string
{

    /* call the javascript to support the api */
    wp_enqueue_script('pubmed-api');

    $atts = shortcode_atts([
        'terms' => '',
        'count' => '20',
    ], uamswp_fad_arr($atts), 'pubmed');

    return "<ul class=\"pubmed-list\" data-terms=\"{$atts['terms']}\" data-count=\"{$atts['count']}\"></ul>";
}

add_shortcode('pubmed', 'uams_pubmed_shortcode');

// Admin Columns
add_filter('manage_provider_posts_columns', 'posts_provider_columns', 10);
add_action('manage_provider_posts_custom_column', 'posts_provider_custom_columns', 10, 2);

/**
 * @param  array<string, string>  $columns
 * @return array<string, string>
 */
function posts_provider_columns($columns): array
{
    $custom_columns = [];
    $title = 'title';
    foreach ($columns as $key => $value) {
        if ($key === $title) {
            $custom_columns['provider_post_thumbs'] = __('Headshot');   // Move before title column
        }

        $custom_columns[$key] = $value;
    }

    return $custom_columns;
}

/**
 * @param  mixed  $column_name
 * @param  mixed  $id
 */
function posts_provider_custom_columns($column_name, $id): void
{
    if ($column_name === 'provider_post_thumbs') {
        echo get_the_post_thumbnail(uamswp_fad_int($id), [80, 80]);
    }
}

require_once __DIR__.'/class.fad-press-ganey.php'; // Press Ganey sync: cron schedule, API fetch, token, cache and ratings AJAX

/**
 * @param  array<string, mixed>  $args
 * @param  array<string, mixed>  $field
 * @param  int  $post
 * @return array<string, mixed>
 */
function limit_to_post_parent($args, $field, $post)
{

    $args['post_parent'] = 0;
    // $args['post_status'] = 'publish';
    $args['post__not_in'] = [$post];

    return $args;
}

add_action('admin_init', 'uamswp_remove_genesis_term_meta', 11); // hook in after genesis adds the tax meta
function uamswp_remove_genesis_term_meta(): void
{
    $taxonomies = ['condition', 'treatment', 'portal'];
    foreach ($taxonomies as $taxonomy) {
        remove_action("{$taxonomy}_edit_form", 'genesis_taxonomy_archive_options', 10);
        remove_action("{$taxonomy}_edit_form", 'genesis_taxonomy_seo_options', 10);
        remove_action("{$taxonomy}_edit_form", 'genesis_taxonomy_layout_options', 10);
        //  add_action( "{$taxonomy}_edit_form", 'genesis_taxonomy_archive_options', 20, 2 );
        //  add_action( "{$taxonomy}_edit_form", 'genesis_taxonomy_seo_options', 20, 2 );
        //  add_action( "{$taxonomy}_edit_form", 'genesis_taxonomy_layout_options', 20, 2 );
        add_action("{$taxonomy}_edit_form", 'remove_description_form');
        add_action("{$taxonomy}_add_form", 'remove_description_form');
    }
}

function remove_description_form(): void
{
    echo '<style> .term-description-wrap { display:none; } </style>';
}

add_filter('manage_edit-condition_columns', function ($columns) {
    if (isset(uamswp_fad_arr($columns)['description'])) {
        /** @var array<string, mixed> $columns */
        unset($columns['description']);
    }

    return $columns;
});
add_filter('manage_edit-treatment_columns', function ($columns) {
    if (isset(uamswp_fad_arr($columns)['description'])) {
        /** @var array<string, mixed> $columns */
        unset($columns['description']);
    }

    return $columns;
});

/* Relevanssi Functions */
add_filter('relevanssi_tax_term_additional_content', 'rlv_tax_excerpt_term_fields', 10, 2);
add_filter('relevanssi_pre_excerpt_content', 'rlv_tax_excerpt_term_fields', 10, 2);
/**
 * @param  mixed  $content
 * @param  stdClass  $term
 * @return mixed
 */
function rlv_tax_excerpt_term_fields($content, $term)
{
    if (! isset($term->term_id)) {
        return $content;
    }

    // not a taxonomy term, skip
    if (isset($term->term_id) && ! isset($term->taxonomy)) {
        // this is excerpt-building, where the taxonomy is in $term->post_type
        $term->taxonomy = $term->post_type;
    }

    $content = uamswp_fad_str($content);
    $post_id = uamswp_fad_str($term->taxonomy).'_'.uamswp_fad_str($term->term_id);
    if (get_field('condition_alternate', $post_id) || get_field('condition_content', $post_id)) {
        $content .= uamswp_fad_str(get_field('condition_alternate', $post_id));
        $content .= ' '.uamswp_fad_str(get_field('condition_content', $post_id));
    }

    if (get_field('treatment_procedure_alternate', $post_id) || get_field('treatment_procedure_content', $post_id)) {
        $content .= uamswp_fad_str(get_field('treatment_procedure_alternate', $post_id));
        $content .= ' '.uamswp_fad_str(get_field('treatment_procedure_content', $post_id));
    }

    return $content;
}

require_once __DIR__.'/class.fad-ajax-load-posts.php'; // Load more posts by AJAX on the single templates

require_once __DIR__.'/class.fad-medlineplus.php'; // MedlinePlus feed
require_once __DIR__.'/class.fad-ajax-provider-filters.php'; // Provider and provider title AJAX filters

require_once __DIR__.'/class.fad-ajax-location-filters.php'; // Location and schedule AJAX filters

// Remove unused / overly agressive scripts
function uamswp_fad_disable_scripts(): void
{
    // Add pages Ajax Search is used
    if (! is_post_type_archive('location') && ! is_post_type_archive('provider') && ! is_post_type_archive('clinical-resource')) {
        wp_dequeue_script('wd-asp-async-loader');
        wp_dequeue_script('wd-asp-ajaxsearchpro');
    }
}

add_action('wp_enqueue_scripts', 'uamswp_fad_disable_scripts', 100);

// Convert text string to HTML attribute-friendly text string
/**
 * @param  mixed  $input
 */
function uamswp_attr_conversion($input): string
{

    $input_attr = is_array($input) ? '' : uamswp_fad_str(($input ?? ''));

    if (empty($input_attr)) {
        return '';
    }

    $input_attr = str_replace('&nbsp;', ' ', $input_attr); // Replace non-breaking space with normal space
    $input_attr = str_replace('&#8220;', "'", $input_attr); // Replace left double quotation mark with normal space
    $input_attr = str_replace('&#8221;', "'", $input_attr); // Replace right double quotation mark with normal space
    $input_attr = str_replace('&#8216;', "'", $input_attr); // Replace left single quotation mark with normal space
    $input_attr = str_replace('&#8217;', "'", $input_attr); // Replace right single quotation mark with normal space
    $input_attr = str_replace('"', "'", $input_attr); // Replace double quotes with single quote
    // The entities are decoded again two lines down, so the flags only change how quotes travel between them.
    // @pest-mutate-ignore: IncrementInteger
    $input_attr = htmlentities($input_attr, 0, 'UTF-8'); // Convert all applicable characters to HTML entities
    $input_attr = str_replace('&nbsp;', ' ', $input_attr); // Replace non-breaking space with normal space
    $input_attr = html_entity_decode($input_attr); // Convert HTML entities to their corresponding characters

    return $input_attr;

}

// Resolve which post supplies each address and parking component for a location
/**
 * A location with a parent location inherits that parent's street address,
 * its facility, its floor and suite within that facility, its entrance map
 * pin, its parking and its directions. A child may override any of those six
 * groups independently, through the toggles on its own Address and Parking
 * Information tabs.
 *
 * The hierarchy is two levels deep by construction -- the Parent Location
 * picker is filtered to top-level locations by limit_post_top_level() in
 * class.fad-acf-functions.php -- so this resolves in a single hop rather than
 * walking a chain.
 *
 * Every returned value is the post ID to read that component group from: the
 * location's own ID where it overrides the group or has no parent, and the
 * parent's ID where it inherits.
 *
 * @param  int|WP_Post  $post_id  Location to resolve. Defaults to the current post.
 * @return array<mixed> {
 *
 * @type int $self       The location's own ID.
 * @type int $parent     The parent location's ID, or 0 when top-level.
 * @type int $street     location_address_1, _city, _state, _zip, _region
 *           -- where the building stands.
 * @type int $facility   location_building_query, _building -- which
 *           building. Separate from the street address
 *           because a parent that is itself the facility
 *           names none, while its children must name it.
 * @type int $unit       location_building_floor, _suite -- where inside
 *           that building.
 * @type int $map        location_map.
 * @type int $parking    location_parking_map, location_parking.
 * @type int $directions location_direction.
 *           }
 */
function uamswp_fad_location_source_ids($post_id = 0)
{

    $post_id = $post_id instanceof WP_Post ? $post_id->ID : (int) $post_id;

    if (! $post_id) {
        $post_id = (int) get_the_ID();
    }

    if (! $post_id) {
        return [
            'self' => 0,
            'parent' => 0,
            'street' => 0,
            'facility' => 0,
            'unit' => 0,
            'map' => 0,
            'parking' => 0,
            'directions' => 0,
        ];
    }

    // Location cards loop over the same locations repeatedly, so resolve once per request

    static $cache = [];

    if (isset($cache[$post_id])) {
        return $cache[$post_id];
    }

    // Resolve the parent location

    $parent_id = 0;

    if (get_field('location_parent', $post_id)) {

        /**
         * field_location_parent_id returns an ID, but get_post() accepts
         * either that or a WP_Post, so a changed return format cannot
         * silently break this.
         */
        /** @var mixed $parent */
        $parent = get_field('location_parent_id', $post_id);
        $parent = $parent instanceof WP_Post ? $parent : get_post(uamswp_fad_int($parent));

        if ($parent && (int) $parent->ID !== $post_id) {

            $parent_id = (int) $parent->ID;

        }

    }

    // A top-level location supplies every component itself

    if (! $parent_id) {

        $cache[$post_id] = [
            'self' => $post_id,
            'parent' => 0,
            'street' => $post_id,
            'facility' => $post_id,
            'unit' => $post_id,
            'map' => $post_id,
            'parking' => $post_id,
            'directions' => $post_id,
        ];

        return $cache[$post_id];

    }

    // A child inherits each group unless both its master and its group toggle are on

    /**
     * Unset on every location that predates these fields, which reads
     * falsy and so inherits -- the behaviour before the override existed.
     */
    $address_override = get_field('location_address_override_parent', $post_id);
    $parking_override = get_field('location_parking_override_parent', $post_id);

    $overrides = [
        'street' => $address_override && get_field('location_address_override_parent_street', $post_id),
        'facility' => $address_override && get_field('location_address_override_parent_facility', $post_id),
        'unit' => $address_override && get_field('location_address_override_parent_unit', $post_id),
        'map' => $address_override && get_field('location_address_override_parent_map', $post_id),
        'parking' => $parking_override && get_field('location_parking_override_parent_parking', $post_id),
        'directions' => $parking_override && get_field('location_parking_override_parent_directions', $post_id),
    ];

    $ids = [
        'self' => $post_id,
        'parent' => $parent_id,
    ];

    foreach ($overrides as $group => $override) {

        $ids[$group] = $override ? $post_id : $parent_id;

    }

    $cache[$post_id] = $ids;

    return $ids;

}

/**
 * The slug of the location type that marks a mobile unit (#1725).
 */
const UAMSWP_FAD_MOBILE_UNIT_TYPE = 'mobile-unit';

/**
 * Whether a location's street address and map pin are left out wherever they would show.
 *
 * True when the location, or the location that supplies its street address, carries the
 * `mobile-unit` location type: a unit that travels has no address to send a patient to. The
 * stored address, pin and region stay as they are; only what is shown changes (#1725).
 *
 * @param  int  $post_id  The location; 0 means the current post.
 */
function uamswp_fad_location_hides_address(int $post_id): bool
{
    $ids = uamswp_fad_location_source_ids($post_id);

    foreach (array_unique([uamswp_fad_int($ids['self']), uamswp_fad_int($ids['street'])]) as $id) {

        if ($id && uamswp_fad_location_is_mobile_unit($id)) {
            return true;
        }

    }

    return false;
}

/**
 * Whether a location's hours group says it is typically open 24/7.
 *
 * The editor hides the 24/7 field while the hours vary, and ACF keeps a hidden field's value, so a
 * location switched to variable hours can still carry a stored 24/7 value. Variable hours win (#1740).
 *
 * @param  mixed  $hours_group  The location's `location_hours_group` field value.
 */
function uamswp_fad_location_open_24_7(mixed $hours_group): bool
{
    $hours_group = uamswp_fad_arr($hours_group);

    return ! empty($hours_group['location_24_7']) && empty($hours_group['location_hours_variable']);
}

/**
 * Whether a location's hours group says its hours vary and are represented on a calendar (#1746).
 *
 * The editor hides the calendar question while the hours do not vary, and ACF keeps a hidden field's value, so a
 * stored Yes counts only while the hours vary.
 *
 * @param  mixed  $hours_group  The location's `location_hours_group` field value.
 */
function uamswp_fad_location_hours_on_calendar(mixed $hours_group): bool
{
    $hours_group = uamswp_fad_arr($hours_group);

    return ! empty($hours_group['location_hours_variable']) && ! empty($hours_group['location_hours_variable_calendar']);
}

/**
 * The LiveWhale calendar widget ID that shows a location's hours, or 0 when it has none (#1747).
 *
 * An ID counts only while the hours vary and are represented on a calendar, and only when it is a whole number from 1,
 * as the editor requires.
 *
 * @param  mixed  $hours_group  The location's `location_hours_group` field value.
 * @return int<0, max>
 */
function uamswp_fad_location_calendar_id(mixed $hours_group): int
{
    if (! uamswp_fad_location_hours_on_calendar($hours_group)) {
        return 0;
    }

    $id = uamswp_fad_arr($hours_group)['location_hours_variable_calendar_id'] ?? null;

    if (\is_string($id) && ctype_digit($id)) {
        $id = (int) $id;
    }

    return \is_int($id) ? max($id, 0) : 0;
}

/**
 * Whether one location carries the `mobile-unit` location type itself.
 *
 * @param  int  $post_id  The location.
 */
function uamswp_fad_location_is_mobile_unit(int $post_id): bool
{
    foreach (uamswp_fad_arr(get_field('location_type', $post_id)) as $type) {

        $term = get_term(uamswp_fad_int($type), 'location_type');

        // A missing term reads as false and an error carries no slug, so neither matches
        if (isset($term->slug) && $term->slug === UAMSWP_FAD_MOBILE_UNIT_TYPE) {
            return true;
        }

    }

    return false;
}
