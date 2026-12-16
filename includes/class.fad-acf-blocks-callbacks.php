<?php

declare(strict_types=1);

// Register Custom Blocks

if (function_exists('acf_register_block_type')) {

    // Register "FacetWP Cards" block

    acf_register_block_type([
        'name' => 'uamswp_fad_facetwp_cards',
        'title' => 'FacetWP Cards',
        'description' => '',
        'category' => 'common',
        'keywords' => [
            0 => 'provider',
            1 => 'location',
            2 => 'facetwp',
        ],
        'acf_block_version' => 3,
        'align' => '',
        'render_template' => '',
        'render_callback' => 'fad_facetwp_cards_callback',
        'enqueue_style' => '',
        'enqueue_script' => '',
        'enqueue_assets' => '',
        'icon' => 'id',
        'supports' => [
            'align' => ['full'],
            'mode' => true,
            'multiple' => true,
        ],
    ]);

    // Register "FacetWP Block" block

    acf_register_block_type([
        'name' => 'uamswp_fad_facetwp_blocks',
        'title' => 'FacetWP Block',
        'description' => '',
        'category' => 'common',
        'keywords' => [
            0 => 'facetwp',
            1 => 'shortcode',
        ],
        'acf_block_version' => 3,
        'align' => '',
        'render_template' => '',
        'render_callback' => 'fad_facetwp_blocks_callback',
        'enqueue_style' => '',
        'enqueue_script' => '',
        'enqueue_assets' => '',
        'icon' => 'list-view',
        'supports' => [
            'align' => true,
            'mode' => true,
            'multiple' => true,
        ],
    ]);

} // endif

// FacetWP Cards Callback Function

/**
 * @param  array<mixed>  $block  The block settings and attributes.
 * @param  string  $content  The block inner HTML (empty).
 * @param  bool  $is_preview  True during AJAX preview.
 * @param  (int|string)  $post_id  The post ID this block is saved to.
 */
function fad_facetwp_cards_callback(
    $block, // array // Required // The block settings and attributes.
    // ACF passes every argument to a block callback, and this one reads only the block, so no default is used.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $content = '', // string // Optional // The block inner HTML (empty).
    // As for the content: ACF always passes the preview flag, and the callback does not read it.
    // @pest-mutate-ignore: FalseToTrue
    $is_preview = false, // bool // Optional // True during AJAX preview.
    // As for the content: ACF always passes the post ID, and the callback does not read it.
    // @pest-mutate-ignore: DecrementInteger, IncrementInteger
    $post_id = 0 // (int|string) // Optional // The post ID this block is saved to.
): void {

    // Create class attribute allowing for custom "className" and "align" values.

    $className = 'facetwp-cards';

    if (! empty($block['className'])) {

        $className .= ' '.uamswp_fad_str($block['className']);

    }

    if (! empty($block['align'])) {

        $className .= ' align'.uamswp_fad_str($block['align']);

    }

    // Load values and assign defaults.

    $heading = get_field('facetwp_heading') ?: 'Cards List';
    $template = get_field('facetwp_template_name');
    $background_color = get_field('facetwp_background_color') ?: 'bg-white';

    ?>
			<section class="uams-module container-fluid p-8 p-sm-10 <?php echo esc_attr(uamswp_fad_str($className)); ?> <?php echo esc_attr(uamswp_fad_str($background_color)); ?>">
				<div class="row">
					<div class="col-12">
						<h2 class="module-title"><?php echo esc_html(uamswp_fad_str($heading)); ?></h2>
						<div class="card-list-container">
							<?php echo uamswp_fad_str(facetwp_display('template', $template)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- FacetWP builds this markup and escapes the values in it.?>
						</div>
					</div>
				</div>
			</section>
			<?php

}

// FacetWP Block Callback Function

/**
 * @param  array<mixed>  $block  The block settings and attributes.
 * @param  string  $content  The block inner HTML (empty).
 * @param  bool  $is_preview  True during AJAX preview.
 * @param  (int|string)  $post_id  The post ID this block is saved to.
 */
function fad_facetwp_blocks_callback(
    $block, // array // RequiredThe block settings and attributes.
    // ACF passes every argument to a block callback, and this one reads only the block, so no default is used.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $content = '', // string // Optional // The block inner HTML (empty).
    // As for the content: ACF always passes the preview flag, and the callback does not read it.
    // @pest-mutate-ignore: FalseToTrue
    $is_preview = false, // bool // Optional // True during AJAX preview.
    // As for the content: ACF always passes the post ID, and the callback does not read it.
    // @pest-mutate-ignore: DecrementInteger, IncrementInteger
    $post_id = 0 // (int|string) // Optional // The post ID this block is saved to.
): void {

    // Create class attribute allowing for custom "className" and "align" values.

    $className = 'facetwp-blocks';

    if (! empty($block['className'])) {

        $className .= ' '.uamswp_fad_str($block['className']);

    }

    if (! empty($block['align'])) {

        $className .= ' align'.uamswp_fad_str($block['align']);

    }

    // Load values and assign defaults.

    $heading = get_field('facetwp_block_heading') ?: 'Cards List';
    $hideheading = get_field('facetwp_block_hide_heading');
    $prefacets = get_field('facetwp_block_pre_template_facets');
    $template = get_field('facetwp_block_facet_template');
    $postfacets = get_field('facetwp_block_post_template_facets');
    $pager = get_field('facetwp_block_include_pager');
    $background_color = get_field('facetwp_block_background_color') ?: 'bg-white';

    ?>
			<section class="uams-module <?php echo esc_attr(uamswp_fad_str($className)); ?> <?php echo esc_attr(uamswp_fad_str($background_color)); ?>">
				<div class="container-fluid">
					<div class="row">
						<div class="col-12">
							<h2 class="module-title<?php echo $hideheading == '1' ? ' sr-only' : ''; ?>" ><?php echo esc_html(uamswp_fad_str($heading)); ?></h2>
							<div class="">
								<?php
                        if ($prefacets) {
                            foreach (uamswp_fad_arr($prefacets) as $prefacet) {
                                echo '<div class="text-'.esc_attr(uamswp_fad_str(uamswp_fad_arr($prefacet)['alignment'])).'">'.uamswp_fad_str(facetwp_display('facet', uamswp_fad_arr($prefacet)['facet_name'])).'</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- FacetWP builds this markup and escapes the values in it.
                            }
                        }
    ?>
								<?php echo uamswp_fad_str(facetwp_display('template', $template)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- FacetWP builds this markup and escapes the values in it.?>
								<?php
    if ($postfacets) {
        foreach (uamswp_fad_arr($postfacets) as $postfacet) {
            echo '<div class="text-'.esc_attr(uamswp_fad_str(uamswp_fad_arr($postfacet)['alignment'])).'">'.uamswp_fad_str(facetwp_display('facet', uamswp_fad_arr($postfacet)['facet_name'])).'</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- FacetWP builds this markup and escapes the values in it.
        }
    }
    echo $pager ? uamswp_fad_str(facetwp_display('pager')) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- FacetWP builds this markup and escapes the values in it.
    ?>
							</div>
						</div>
					</div>
				</div>
			</section>
			<?php

}
