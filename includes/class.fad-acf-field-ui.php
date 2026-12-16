<?php

declare(strict_types=1);

// Populate ACFE dynamic message fields with current value(s) defined in Find-a-Doc Settings

// Location alert

add_action('acf/render_field/name=location_current_alert', 'location_current_alert_message');

function location_current_alert_message(): void
{

    $alert_title = uamswp_fad_str(get_field('location_alert_heading_system', 'option'));

    $alert_body = get_field('location_alert_body_system', 'option');
    $alert_color = get_field('location_alert_color_system', 'option');

    if (
        ! empty($alert_title)
        &&
        ! empty($alert_body)
    ) {

        $alert_txt = '<blockquote class="notice notice-warning">';
        $alert_txt .= '<h3 class="notice-title">'.$alert_title.'</h3>';
        $alert_txt .= uamswp_fad_str($alert_body);
        $alert_txt .= '<hr />';
        $alert_txt .= '<p><strong>Alert color:</strong> '.ucfirst(str_replace('alert-', '', uamswp_fad_str($alert_color))).'</p>';
        $alert_txt .= '</blockquote>';

        echo wp_kses_post($alert_txt);

    } else {

        echo 'None active';

    }

}

// Location prescription information

// Information instructing patients to call the clinic for prescriptions

add_action('acf/render_field/name=location_current_prescription_clinic', 'location_current_prescription_clinic_message');

function location_current_prescription_clinic_message(): void
{

    $prescription_clinic_sys = get_field('location_prescription_clinic_system', 'option');

    if (! empty($prescription_clinic_sys)) {

        $prescr_txt = '<blockquote class="notice notice-info">';
        $prescr_txt .= uamswp_fad_str($prescription_clinic_sys);
        $prescr_txt .= '</blockquote>';

        echo wp_kses_post($prescr_txt);

    } else {

        echo 'None active';

    }

}

// Information instructing patients to call their pharmacy for prescriptions

add_action('acf/render_field/name=location_current_prescription_pharm', 'location_current_prescription_pharm_message');

function location_current_prescription_pharm_message(): void
{

    $prescription_pharm_sys = get_field('location_prescription_pharm_system', 'option');

    if (! empty($prescription_pharm_sys)) {

        $prescr_txt = '<blockquote class="notice notice-info">';
        $prescr_txt .= uamswp_fad_str($prescription_pharm_sys);
        $prescr_txt .= '</blockquote>';

        echo wp_kses_post($prescr_txt);

    } else {

        echo 'None active';

    }

}

// Limit ACF field results to top-level pages/posts that are published

add_filter('acf/fields/post_object/query/key=field_location_parent_id', 'limit_post_top_level', 10, 3);

/**
 * @param  array<string, mixed>  $args
 * @param  array<string, mixed>  $field
 * @param  mixed  $post
 * @return mixed
 */
function limit_post_top_level($args, $field, $post)
{

    $args['post_parent'] = 0;
    // $args['sort_order'] = 'ASC';
    // $args['orderby'] = 'title';
    // $args['order'] = 'ASC';
    $args['post_status'] = 'publish';

    return $args;

}

// ACF Image Field Image Aspect Ratio Validation

/**
 * Adds a field setting to ACF Image fields and validates images
 * to ensure that they meet image aspect ratio requirement
 *
 * This also serves as an example of how to add multiple settings
 * to a single row when adding settings to an ACF field type
 *
 * side note: after implementing this code clear your browser cache
 * to ensure the needed JS and WP media window is refreshed
 *
 * What is "Margin"?
 *
 * Let's say that you set an aspect ratio of 1:1 with a margin of 10%
 * If the width of the image is 100 pixels, this means that the
 * height of the image can be from 90 pixels to 110 pixels
 * 100 +/- 10% (10px)
 *
 * If the aspect ration is set to 4:3 and the margin at 1%
 * if the width of the uploaded image is 800 pixels
 * then the height can be 594 to 606 pixels
 * 600 +/- 1% (6px)
 */

// Add new settings for aspect ratio to image field

add_action('acf/render_field_settings/type=image', 'acf_image_aspect_ratio_settings', 20);

/**
 * @param  array<string, mixed>  $field
 */
function acf_image_aspect_ratio_settings($field): void
{

    /**
     * The technique used for adding multiple fields to a single setting is copied
     * directly from the ACF Image field code. Anything that ACF does can be
     * replicated, you just need to look at how Elliot does it also, any ACF field
     * type can be used as a setting field for other field types.
     */
    $args = [
        'name' => 'ratio_width',
        'type' => 'number',
        'label' => __('Aspect Ratio'),
        'instructions' => __('Restrict which images can be uploaded'),
        'default_value' => 0,
        'min' => 0,
        'step' => 1,
        'prepend' => __('Width'),
    ];

    acf_render_field_setting($field, $args);

    $args = [
        'name' => 'ratio_height',
        'type' => 'number',
        // notice that there's no label when appending a setting
        'label' => '',
        'default_value' => 0,
        'min' => 0,
        'step' => 1,
        'prepend' => __('Height'),
        // this how we append a setting to the previous one
        'wrapper' => [
            'data-append' => 'ratio_width',
            'width' => '',
            'class' => '',
            'id' => '',
        ],
    ];

    acf_render_field_setting($field, $args);

    $args = [
        'name' => 'ratio_margin',
        'type' => 'number',
        'label' => '',
        'default_value' => 0,
        'min' => 0,
        'step' => .5,
        'prepend' => __('&plusmn;'),
        'append' => __('%'),
        'wrapper' => [
            'data-append' => 'ratio_width',
            'width' => '',
            'class' => '',
            'id' => '',
        ],
    ];

    acf_render_field_setting($field, $args);

} // end function acf_image_aspect_ratio_settings

// Add filter to validate images to ratio

add_filter('acf/validate_attachment/type=image', 'acf_image_aspect_ratio_validate', 10, 5);

/**
 * @param  array<string, mixed>  $errors
 * @param  array<string, mixed>  $file
 * @param  array<string, mixed>  $attachment
 * @param  array<string, mixed>  $field
 * @param  mixed  $content
 * @return mixed
 */
function acf_image_aspect_ratio_validate($errors, $file, $attachment, $field, $content)
{

    // Check to make sure everything has a value

    if (
        empty($field['ratio_width'])
        ||
        empty($field['ratio_height'])
        ||
        empty($file['width'])
        ||
        empty($file['height'])
    ) {

        /**
         * The values we need are not set or otherwise empty.
         *
         * Bail early.
         */

        return $errors;

    }

    // Make sure all values are numbers. You never know.

    $ratio_width = uamswp_fad_int($field['ratio_width']);
    $ratio_height = uamswp_fad_int($field['ratio_height']);

    // Make sure we don't try to divide by 0

    if (
        ! $ratio_width
        ||
        ! $ratio_height
    ) {

        /**
         * You cannot do calculations if something is 0.
         *
         * Bail early.
         */

        return $errors;

    }

    $width = uamswp_fad_int($file['width']);
    $height = uamswp_fad_int($file['height']);

    // Do simple ratio math to see how tall the image is allowed to be based on width

    $allowed_height = $width / $ratio_width * $ratio_height;

    // Get the margin and calculate min/max

    $margin = 0;

    if (! empty($field['ratio_margin'])) {

        $margin = uamswp_fad_float($field['ratio_margin']);

    }

    $margin /= 100; // convert % to decimal
    $min = round($allowed_height - ($allowed_height * $margin));
    $max = round($allowed_height + ($allowed_height * $margin));

    if (
        $height < $min
        ||
        $height > $max
    ) {

        /**
         * It does not meet the requirement.
         *
         * Generate an error.
         */
        $errors['aspect_ratio'] = __('Image does not meet Aspect Ratio Requirements of ').
            $ratio_width.__(':').$ratio_height.__(' (±').($margin * 100).__('%)');

    }

    // Return the errors

    return $errors;

} // end function acf_image_aspect_ratio_validate

// Render shortcode(s) in provider editor's Pubmed Information (HTML) field

/**
 * @param  mixed  $value
 * @param  mixed  $post_id
 * @param  array<string, mixed>  $field
 */
function pubmed_information_format_value($value, $post_id, $field): string
{

    // Render shortcodes in all textarea values.

    return html_entity_decode(uamswp_fad_str($value)); // Convert HTML entities to their corresponding characters

}

add_filter('acf/format_value/key=field_physician_select_publications_pubmed', 'pubmed_information_format_value', 10, 3);

// Modify ACF Relationship fields

/**
 * Field type documentation: https://www.advancedcustomfields.com/resources/relationship/
 */

// Exclude current post/page from ACF Relationship field results

/**
 * Filter documentation: https://www.advancedcustomfields.com/resources/acf-fields-relationship-query/
 */

// 1. Add a filter for each specific relationship field with key=[NAME_OF_RELATIONSHIP_FIELD].

add_filter('acf/fields/relationship/query/key=field_clinical_resource_related', 'relationship_exclude_id', 10, 3);
add_filter('acf/fields/relationship/query/key=field_expertise_associated', 'relationship_exclude_id', 10, 3);

// 2. Add the $field and $post arguments.

/**
 * @param  array<string, mixed>  $args
 * @param  array<string, mixed>  $field
 * @param  mixed  $post_id
 * @return mixed
 */
function relationship_exclude_id($args, $field, $post_id)
{

    // 3. $post argument passed in from the query hook is the $post_id.

    $args['post__not_in'] = [$post_id];

    return $args;

}

// Conditional Logic to check if Find-a-Doc Settings are set to allow MyChart Scheduling

/**
 * @param  array<string, mixed>  $field
 * @return mixed
 */
function uamswp_mychart_scheduling_query($field)
{

    /**
     * Set to field name for option
     */
    if (get_field('mychart_scheduling_query_system', 'option')) {

        return $field;

    }

}

/**
 * Make sure to use correct field key for tab
 */
add_filter('acf/prepare_field/key=field_location_scheduling_tab', 'uamswp_mychart_scheduling_query', 20);
