<?php

declare(strict_types=1);

/*
 *
 * Custom ACF Blocks
 *
 */

/**
 * Attributes for a link button's target, for printing inside an anchor tag.
 *
 * Returns ` target="..."` for a non-empty target, plus ` rel="noopener"` when the target is
 * `_blank`, and an empty string when no target is set.
 *
 * @param  mixed  $target  Link target from an ACF link field, or null when unset.
 */
function uams_fad_link_target_attributes($target): string
{
    if (! is_string($target) || $target === '') {

        return '';

    }

    $attributes = ' target="'.esc_attr($target).'"';

    if ($target === '_blank') {

        $attributes .= ' rel="noopener"';

    }

    return $attributes;
}

/**
 * Build the call-to-action button anchor for an ACF link field.
 *
 * Prints the link target stored on the field, and `rel="noopener"` with a `_blank` target. Every value is escaped
 * here, so `phpcs.xml.dist` lists this function as returning safe markup.
 *
 * @param  mixed  $link  The ACF link field array (`url`, `target`), or a falsy value when unset.
 * @param  string  $text  The button text.
 * @param  string  $description  The accessible label.
 * @param  string  $button_color  The Bootstrap button color suffix.
 * @param  string  $size  `large` adds the `btn-lg` class.
 * @param  string  $heading  The module title for the tracking attribute.
 */
function uams_fad_cta_button_anchor($link, string $text, string $description, string $button_color, string $size, string $heading): string
{
    $link = is_array($link) ? $link : [];
    $url = is_string($link['url'] ?? null) ? $link['url'] : '';
    $target = $link['target'] ?? null;

    return '<a href="'.esc_url($url).'" aria-label="'.esc_attr($description).'" class=" btn btn-'.esc_attr($button_color).($size === 'large' ? ' btn-lg' : '').'"'.uams_fad_link_target_attributes($target).' data-moduletitle="'.esc_attr($heading).'">'.esc_html($text).'</a>';
}

/**
 * Editor placeholder for a newly inserted, still-empty ACF block (ACF Blocks V3
 * always render a preview). Returns true after printing the placeholder.
 * Returns false outside block previews ($block / $is_preview not set).
 *
 * @param  mixed  $block
 * @param  mixed  $is_preview
 */
function uams_fad_block_placeholder($block = null, $is_preview = false): bool
{
    if (empty($is_preview) || empty($block) || ! is_array($block)) {
        return false;
    }

    $data = isset($block['data']) && is_array($block['data']) ? $block['data'] : [];
    foreach ($data as $key => $value) {
        if (is_string($key) && str_starts_with($key, '_')) {
            continue;
        }

        if (! in_array($value, ['', null, [], false, '0'], true)) {
            return false;
        }
    }

    printf(
        '<div class="uams-block-placeholder" style="padding:1.5rem;border:1px dashed currentColor;text-align:center;"><strong>%s</strong><br>%s</div>',
        esc_html(uamswp_fad_str(! empty($block['title']) ? $block['title'] : __('Find-a-Doc block'))),
        esc_html__('Click the pencil icon in the block toolbar to add content.')
    );

    return true;
}

add_action('acf/init', 'uams_fad_register_blocks');
function uams_fad_register_blocks(): void
{

    // check function exists.
    if (function_exists('acf_register_block_type')) {
        acf_register_block_type([
            'name' => 'fad-locations',
            'title' => __('UAMS Find-a-Doc Locations'),
            'description' => __('Filtered Clinical Locations'),
            'category' => 'common',
            'icon' => 'location',
            'keywords' => ['uams', 'clinical', 'locations', 'clinics'],
            'acf_block_version' => 3,
            'align' => 'full',
            'render_template' => UAMS_FAD_PATH.'/templates/blocks/locations.php',
        ]);
        acf_register_block_type([
            'name' => 'fad-providers',
            'title' => __('UAMS Find-a-Doc Providers'),
            'description' => __('Filtered Providers'),
            'category' => 'common',
            'icon' => 'id',
            'keywords' => ['uams', 'providers', 'doctors', 'physicians'],
            'acf_block_version' => 3,
            'align' => 'full',
            'render_template' => UAMS_FAD_PATH.'templates/blocks/providers.php',
        ]);
        acf_register_block_type([
            'name' => 'fad-recognitions',
            'title' => __('Provider Recognition List'),
            'description' => __('List of providers from a Recognition List'),
            'category' => 'common',
            'icon' => 'awards',
            'keywords' => ['uams', 'providers', 'doctors', 'awards'],
            'acf_block_version' => 3,
            'align' => '',
            'render_template' => UAMS_FAD_PATH.'templates/blocks/recognitions.php',
        ]);
    }
}

if (function_exists('acf_add_local_field_group')) {

    // Add local field group for UAMS Location Block
    acf_add_local_field_group([
        'key' => 'group_block_fad_locations',
        'title' => 'Block: UAMS FaD Locations',
        'fields' => [
            [
                'key' => 'field_block_fad_locations_intro',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'message' => '<h2>UAMS Clinical Locations</h2>',
                'new_lines' => '',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_block_fad_locations_heading',
                'label' => 'Heading',
                'name' => 'block_fad_locations_heading',
                'type' => 'text',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
            [
                'key' => 'field_block_fad_locations_description',
                'label' => 'Body',
                'name' => 'block_fad_locations_description',
                'type' => 'textarea',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'maxlength' => '',
                'rows' => '',
                'new_lines' => '',
            ],
            [
                'key' => 'field_block_fad_locations_filter_intro',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'message' => '<h3>Filtering</h3><p>You must fill in at least one filter. Otherwise the block will not be rendered.</p>',
                'new_lines' => '',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_block_fad_locations_filter_type',
                'label' => 'Location Type(s)',
                'name' => 'block_fad_locations_filter_type',
                'type' => 'taxonomy',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => 'location_type',
                'field_type' => 'multi_select',
                'allow_null' => 0,
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'multiple' => 0,
            ],
            [
                'key' => 'field_block_fad_locations_filter_aoe',
                'label' => 'Areas of Expertise',
                'name' => 'block_fad_locations_filter_aoe',
                'type' => 'post_object',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => '',
                'post_type' => [
                    0 => 'expertise',
                ],
                'field_type' => 'multi_select',
                'allow_null' => 0,
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'multiple' => 1,
                'ui' => 1,
            ],
            [
                'key' => 'field_block_fad_locations_filter_region',
                'label' => 'Region(s)',
                'name' => 'block_fad_locations_filter_region',
                'type' => 'taxonomy',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => 'region',
                'field_type' => 'multi_select',
                'allow_null' => 0,
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'multiple' => 0,
            ],
            [
                'key' => 'field_block_fad_locations_filter_ids',
                'label' => 'Locations',
                'name' => 'block_fad_locations_filter_ids',
                'type' => 'relationship',
                'instructions' => 'Will be included regardless of other filters.',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'post_type' => [
                    0 => 'location',
                ],
                'taxonomy' => '',
                'filters' => [
                    0 => 'search',
                ],
                'elements' => '',
                'min' => '',
                'max' => '',
                'return_format' => 'id',
            ],
            [
                'key' => 'field_block_fad_locations_display',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'message' => '<h3>Display Settings</h3>',
                'new_lines' => '',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_block_fad_locations_background_color',
                'label' => 'Background Color',
                'name' => 'block_fad_locations_background_color',
                'type' => 'select',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'choices' => [
                    'bg-white' => 'White',
                    'bg-gray' => 'Gray',
                ],
                'default_value' => [
                    0 => 'bg-white',
                ],
                'allow_null' => 0,
                'multiple' => 0,
                'ui' => 0,
                'return_format' => 'value',
                'ajax' => 0,
                'placeholder' => '',
            ],
            [
                'key' => 'field_block_fad_locations_more',
                'label' => 'Include link to something?',
                'name' => 'block_fad_locations_more',
                'type' => 'true_false',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'acfe_permissions' => '',
                'message' => '',
                'default_value' => 0,
                'ui' => 1,
                'ui_on_text' => '',
                'ui_off_text' => '',
            ],
            [
                'key' => 'field_block_fad_locations_more_text',
                'label' => 'Heading',
                'name' => 'block_fad_locations_more_text',
                'type' => 'text',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_locations_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'acfe_permissions' => '',
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
            [
                'key' => 'field_block_fad_locations_more_button_text',
                'label' => 'Button Text',
                'name' => 'block_fad_locations_more_button_text',
                'type' => 'text',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_locations_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
            [
                'key' => 'field_block_fad_locations_more_button_url',
                'label' => 'Button URL',
                'name' => 'block_fad_locations_more_button_url',
                'type' => 'link',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_locations_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'return_format' => 'array',
            ],
            [
                'key' => 'field_block_fad_locations_more_button_description',
                'label' => 'Button Link Description',
                'name' => 'block_fad_locations_more_button_description',
                'type' => 'text',
                'instructions' => 'This is needed for accessibility. It helps differentiate between multiple links that use the same text like "Learn more". Describe the intent of the link, like "Learn more about the ABC Department".',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_locations_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'block',
                    'operator' => '==',
                    'value' => 'acf/fad-locations',
                ],
            ],
        ],
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
    ]);

    // Add local field group for UAMS Provider Block
    acf_add_local_field_group([
        'key' => 'group_block_fad_providers',
        'title' => 'Block: UAMS FaD Providers',
        'fields' => [
            [
                'key' => 'field_block_fad_providers_intro',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'message' => '<h2>UAMS Clinical Providers</h2>',
                'new_lines' => '',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_block_fad_providers_heading',
                'label' => 'Heading',
                'name' => 'block_fad_providers_heading',
                'type' => 'text',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
            [
                'key' => 'field_block_fad_providers_description',
                'label' => 'Body',
                'name' => 'block_fad_providers_description',
                'type' => 'textarea',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'maxlength' => '',
                'rows' => '',
                'new_lines' => '',
            ],
            [
                'key' => 'field_block_fad_providers_filter_intro',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'message' => '<h3>Filtering</h3><p>You must fill in at least one filter. Otherwise the block will not be rendered.</p>',
                'new_lines' => '',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_block_fad_providers_filter_aoe',
                'label' => 'Areas of Expertise',
                'name' => 'block_fad_providers_filter_aoe',
                'type' => 'post_object',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => '',
                'post_type' => [
                    0 => 'expertise',
                ],
                'field_type' => 'multi_select',
                'allow_null' => 0,
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'multiple' => 1,
                'ui' => 1,
            ],
            [
                'key' => 'field_block_fad_providers_filter_location',
                'label' => 'Location(s)',
                'name' => 'block_fad_providers_filter_location',
                'type' => 'post_object',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => '',
                'post_type' => [
                    0 => 'location',
                ],
                'field_type' => 'multi_select',
                'allow_null' => 0,
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'multiple' => 1,
                'ui' => 1,
            ],
            [
                'key' => 'field_block_fad_providers_filter_region',
                'label' => 'Region(s)',
                'name' => 'block_fad_providers_filter_region',
                'type' => 'taxonomy',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => 'region',
                'field_type' => 'multi_select',
                'allow_null' => 0,
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'multiple' => 0,
            ],
            [
                'key' => 'field_block_fad_providers_filter_ids',
                'label' => 'Providers',
                'name' => 'block_fad_providers_filter_ids',
                'type' => 'relationship',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'post_type' => [
                    0 => 'provider',
                ],
                'taxonomy' => '',
                'filters' => [
                    0 => 'search',
                ],
                'elements' => '',
                'min' => '',
                'max' => '',
                'return_format' => 'id',
            ],
            [
                'key' => 'field_block_fad_providers_display',
                'label' => '',
                'name' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'message' => '<h3>Display Settings</h3>',
                'new_lines' => '',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_block_fad_providers_count',
                'label' => 'Cards Per Row',
                'name' => 'block_fad_providers_count',
                'type' => 'select',
                'instructions' => 'Set the maximum number of provider cards per row at the largest viewport size. Recommend only changing this value to prevent orphaned cards.',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'choices' => [
                    '4' => '4',
                    '6' => '6',
                    '8' => '8',
                    '10' => '10',
                    '12' => '12',
                ],
                'default_value' => [
                    0 => '12',
                ],
                'allow_null' => 0,
                'multiple' => 0,
                'ui' => 0,
                'return_format' => 'value',
                'ajax' => 0,
                'placeholder' => '',
            ],
            // array(
            //     'key' => 'field_block_fad_providers_filter_type',
            //     'label' => 'Provider Type(s)',
            //     'name' => 'block_fad_providers_filter_type',
            //     'type' => 'taxonomy',
            //     'instructions' => '',
            //     'required' => 1,
            //     'conditional_logic' => 0,
            //     'wrapper' => array(
            //         'width' => '',
            //         'class' => '',
            //         'id' => '',
            //     ),
            //     'taxonomy' => 'provider_type',
            //     'field_type' => 'multi_select',
            //     'allow_null' => 0,
            //     'add_term' => 0,
            //     'save_terms' => 0,
            //     'load_terms' => 0,
            //     'return_format' => 'id',
            //     'multiple' => 0,
            // ),
            // array(
            //     'key' => 'field_block_fad_providers_filter_aoe',
            //     'label' => 'Areas of Expertise',
            //     'name' => 'block_fad_providers_filter_aoe',
            //     'type' => 'post_object',
            //     'instructions' => '',
            //     'required' => 1,
            //     'conditional_logic' => 0,
            //     'wrapper' => array(
            //         'width' => '',
            //         'class' => '',
            //         'id' => '',
            //     ),
            //     'taxonomy' => '',
            //     'post_type' => array(
            //         0 => 'expertise',
            //     ),
            //     'field_type' => 'multi_select',
            //     'allow_null' => 0,
            //     'add_term' => 0,
            //     'save_terms' => 0,
            //     'load_terms' => 0,
            //     'return_format' => 'id',
            //     'multiple' => 1,
            //     'ui' => 1,
            // ),
            // array(
            //     'key' => 'field_block_fad_providers_filter_region',
            //     'label' => 'Region(s)',
            //     'name' => 'block_fad_providers_filter_region',
            //     'type' => 'taxonomy',
            //     'instructions' => '',
            //     'required' => 1,
            //     'conditional_logic' => 0,
            //     'wrapper' => array(
            //         'width' => '',
            //         'class' => '',
            //         'id' => '',
            //     ),
            //     'taxonomy' => 'region',
            //     'field_type' => 'multi_select',
            //     'allow_null' => 0,
            //     'add_term' => 0,
            //     'save_terms' => 0,
            //     'load_terms' => 0,
            //     'return_format' => 'id',
            //     'multiple' => 0,
            // ),
            [
                'key' => 'field_block_fad_providers_background_color',
                'label' => 'Background Color',
                'name' => 'block_fad_providers_background_color',
                'type' => 'select',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'choices' => [
                    'bg-white' => 'White',
                    'bg-gray' => 'Gray',
                ],
                'default_value' => [
                    0 => 'bg-white',
                ],
                'allow_null' => 0,
                'multiple' => 0,
                'ui' => 0,
                'return_format' => 'value',
                'ajax' => 0,
                'placeholder' => '',
            ],
            [
                'key' => 'field_block_fad_providers_more',
                'label' => 'Include link to something?',
                'name' => 'block_fad_providers_more',
                'type' => 'true_false',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'acfe_permissions' => '',
                'message' => '',
                'default_value' => 0,
                'ui' => 1,
                'ui_on_text' => '',
                'ui_off_text' => '',
            ],
            [
                'key' => 'field_block_fad_providers_more_text',
                'label' => 'Heading',
                'name' => 'block_fad_providers_more_text',
                'type' => 'text',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_providers_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'acfe_permissions' => '',
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
            [
                'key' => 'field_block_fad_providers_more_button_text',
                'label' => 'Button Text',
                'name' => 'block_fad_providers_more_button_text',
                'type' => 'text',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_providers_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
            [
                'key' => 'field_block_fad_providers_more_button_url',
                'label' => 'Button URL',
                'name' => 'block_fad_providers_more_button_url',
                'type' => 'link',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_providers_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'return_format' => 'array',
            ],
            [
                'key' => 'field_block_fad_providers_more_button_description',
                'label' => 'Button Link Description',
                'name' => 'block_fad_providers_more_button_description',
                'type' => 'text',
                'instructions' => 'This is needed for accessibility. It helps differentiate between multiple links that use the same text like "Learn more". Describe the intent of the link, like "Learn more about the ABC Department".',
                'required' => 1,
                'conditional_logic' => [
                    [
                        [
                            'field' => 'field_block_fad_providers_more',
                            'operator' => '==',
                            'value' => '1',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'default_value' => '',
                'placeholder' => '',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'block',
                    'operator' => '==',
                    'value' => 'acf/fad-providers',
                ],
            ],
        ],
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
    ]);

    // Add local field group for UAMS Recognition List Block
    acf_add_local_field_group([
        'key' => 'group_block_fad_recognition',
        'title' => 'Block: UAMS FaD Recognition List',
        'fields' => [
            [
                'key' => 'field_block_fad_locations_intro',
                'label' => '',
                'name' => '',
                'aria-label' => '',
                'type' => 'message',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'relevanssi_exclude' => 0,
                'message' => '<h2>UAMS Recognition List</h2>',
                'new_lines' => 'wpautop',
                'esc_html' => 0,
            ],
            [
                'key' => 'field_select_recognition_list',
                'label' => 'Recognition List',
                'name' => 'select_recognition_list',
                'aria-label' => '',
                'type' => 'taxonomy',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => [
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ],
                'taxonomy' => 'recognition',
                'add_term' => 0,
                'save_terms' => 0,
                'load_terms' => 0,
                'return_format' => 'id',
                'field_type' => 'select',
                'allow_null' => 0,
                'allow_in_bindings' => 0,
                'bidirectional' => 0,
                'multiple' => 0,
                'min' => '',
                'max' => '',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'block',
                    'operator' => '==',
                    'value' => 'acf/fad-recognitions',
                ],
            ],
        ],
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
    ]);

}
