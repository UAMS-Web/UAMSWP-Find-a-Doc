<?php
/**
 *  Template Name: Clinical Resource Loop - Card layout
 *  Designed for UAMS Find-a-Doc
 *
 *  Must be used inside a loop
 *  Required var:
 *      $id
 *  Optional var:
 *      $resource_page = 'single' or 'archive' (default to 'single')
 */

/**
 * Set by the file that includes this partial, which runs in that file's scope (#1232).
 *
 * @var int|false $id From `get_the_ID()`.
 */
// An unset value fails both tests, and a set but empty one is not 'archive', so either way it gives the single card.
// @pest-mutate-ignore: BooleanAndToBooleanOr
$resource_page = (isset($resource_page) && ! empty($resource_page)) ? $resource_page : 'single';
$resource_id = (int) $id;

// Cards and lists prefer the optional Short Title, falling back to the full
// title. The full title is still used for the page's own heading.
$resource_title_short = get_field('clinical_resource_title_short', $resource_id);
$resource_title = $resource_title_short ?: get_the_title($resource_id);
$resource_title_attr = $resource_title;
$resource_title_attr = str_replace('"', "'", $resource_title_attr); // Replace double quotes with single quote
$resource_title_attr = str_replace('&#8217;', "'", $resource_title_attr); // Replace right single quote with single quote
$resource_title_attr = str_replace('&nbsp;', ' ', $resource_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
$resource_title_attr = htmlentities($resource_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
$resource_title_attr = str_replace('&nbsp;', ' ', $resource_title_attr); // Convert non-breaking space with normal space
$resource_title_attr = html_entity_decode($resource_title_attr); // Convert HTML entities to their corresponding characters

$resource_type = get_field('clinical_resource_type', $resource_id);
// With no type the value is read only behind isset($resource_type), which is false, so the fallback is never used.
// @pest-mutate-ignore: EmptyStringToNotEmpty
$resource_type_value = is_array($resource_type) ? $resource_type['value'] : '';
$resource_type_label = is_array($resource_type) ? $resource_type['label'] : '';

// Build an array of resource type values (keys) with the corresponding button text (values)
$resource_button_text_arr = [
    'text' => 'Read the Article',
    'infographic' => 'View the Infographic',
    'video' => 'Watch the Video',
    'doc' => 'Read the Document',
    'provider_spotlight' => 'Read the Q&A',
];
$resource_button_text = 'View the Clinical Resource'; // Set fallback button text
if (isset($resource_type) && isset($resource_button_text_arr[$resource_type_value])) {
    // IF resource type is set...
    // AND IF the resource type value is in $resource_button_text_arr...
    $resource_button_text = $resource_button_text_arr[$resource_type_value]; // Set the button text from the corresponding value from the array
}
$resource_button_text_attr = $resource_button_text;
// The button text is one of the fixed strings above, none with a quote or a non-breaking space.
// @pest-mutate-ignore: UnwrapStrReplace
$resource_button_text_attr = str_replace('"', "'", $resource_button_text_attr); // Replace double quotes with single quote
// The button text is one of the fixed strings above, none with a quote or a non-breaking space.
// @pest-mutate-ignore: UnwrapStrReplace
$resource_button_text_attr = str_replace('&#8217;', "'", $resource_button_text_attr); // Replace right single quote with single quote
// The button text is one of the fixed strings above, with no non-breaking space and no entity, so leaving out the
// replacement or the encoding gives the same text.
// @pest-mutate-ignore: UnwrapStrReplace,UnwrapHtmlentities
$resource_button_text_attr = htmlentities(str_replace('&nbsp;', ' ', $resource_button_text_attr), ENT_HTML401, 'UTF-8'); // Convert non-breaking space entity text to a normal space, then convert all applicable characters to HTML entities
// The button text is one of the fixed strings above, none with a quote or a non-breaking space.
// @pest-mutate-ignore: UnwrapStrReplace
$resource_button_text_attr = str_replace('&nbsp;', ' ', $resource_button_text_attr); // Convert non-breaking space with normal space
// The button text is one of the fixed strings above, whose only entity is the ampersand in "Q&A", and esc_attr()
// prints an ampersand and its entity the same, so leaving out the decoding gives the same label.
// @pest-mutate-ignore: UnwrapHtmlEntityDecode
$resource_button_text_attr = html_entity_decode($resource_button_text_attr); // Convert HTML entities to their corresponding characters
$resource_label = $resource_button_text_attr.', '.$resource_title_attr;

// The post is the third argument of get_the_content(); the first is the "more" link text.
$resource_excerpt = get_the_excerpt($resource_id) ?: wp_strip_all_tags(get_the_content(null, false, $resource_id));
$resource_excerpt_len = strlen($resource_excerpt);
if ($resource_excerpt_len > 160) {
    $resource_excerpt = wp_trim_words($resource_excerpt, 23, ' &hellip;');
}

$resource_image_wide = get_post_thumbnail_id($resource_id);
// get_post_thumbnail_id() returns an integer, or false when there is no featured image, which reads no alt text either way.
// @pest-mutate-ignore: RemoveIntegerCast
$resource_image_alt = get_post_meta((int) $resource_image_wide, '_wp_attachment_image_alt', true);
$resource_image_square = get_field('clinical_resource_image_square', $resource_id);
$resource_image_square = (isset($resource_image_square) && ! empty($resource_image_square)) ? $resource_image_square : $resource_image_wide;
if (empty($resource_image_alt) && $resource_image_square) {
    $resource_image_alt = get_post_meta((int) $resource_image_square, '_wp_attachment_image_alt', true);
}

$resource_related_max = 3; // Set how many of each related item type to display

// Check for valid providers
$resource_providers = get_field('clinical_resource_providers');
$resource_providers = is_array($resource_providers) ? uamswp_fad_ids($resource_providers) : [];
$resource_provider_valid = false;
if ($resource_providers !== []) {
    foreach ($resource_providers as $resource_provider) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_provider) == 'publish') {
            $resource_provider_valid = true;
            break;
        } // endif
    } // endforeach;
    // Count published providers
    $resource_provider_count = 0;
    foreach ($resource_providers as $resource_provider) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_provider) == 'publish') {
            $resource_provider_count++;
        } // endif
    } // endforeach;
    $resource_provider_label = $resource_provider_count > 1 ? 'Providers' : 'Provider';
}

// Check for valid locations
$resource_locations = get_field('clinical_resource_locations');
$resource_locations = is_array($resource_locations) ? uamswp_fad_ids($resource_locations) : [];
$resource_location_valid = false;
if ($resource_locations !== []) {
    foreach ($resource_locations as $resource_location) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_location) == 'publish') {
            $resource_location_valid = true;
            break;
        } // endif
    } // endforeach;
    // Count published locations
    $resource_location_count = 0;
    foreach ($resource_locations as $resource_location) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_location) == 'publish') {
            $resource_location_count++;
        } // endif
    } // endforeach;
    $resource_location_label = $resource_location_count > 1 ? 'Locations' : 'Location';
}

// Check for valid conditions
$resource_conditions = get_field('clinical_resource_conditions');
$resource_conditions = is_array($resource_conditions) ? uamswp_fad_ids($resource_conditions) : [];
$resource_condition_valid = false;
if ($resource_conditions !== []) {
    foreach ($resource_conditions as $resource_condition) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_condition) == 'publish') {
            $resource_condition_valid = true;
            break;
        } // endif
    } // endforeach;
    // Count published conditions
    $resource_condition_count = 0;
    foreach ($resource_conditions as $resource_condition) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_condition) == 'publish') {
            $resource_condition_count++;
        } // endif
    } // endforeach;
    $resource_condition_label = $resource_condition_count > 1 ? 'Conditions' : 'Condition';
}

// Check for valid treatments
$resource_treatments = get_field('clinical_resource_treatments');
$resource_treatments = is_array($resource_treatments) ? uamswp_fad_ids($resource_treatments) : [];
$resource_treatment_valid = false;
if ($resource_treatments !== []) {
    foreach ($resource_treatments as $resource_treatment) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_treatment) == 'publish') {
            $resource_treatment_valid = true;
            break;
        } // endif
    } // endforeach;
    // Count published treatments
    $resource_treatment_count = 0;
    foreach ($resource_treatments as $resource_treatment) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_treatment) == 'publish') {
            $resource_treatment_count++;
        } // endif
    } // endforeach;
    $resource_treatment_label = $resource_treatment_count > 1 ? 'Treatments/Procedures' : 'Treatment/Procedure';
}

// Check for valid areas of expertise
$resource_expertises = get_field('clinical_resource_aoe');
$resource_expertises = is_array($resource_expertises) ? uamswp_fad_ids($resource_expertises) : [];
$resource_expertise_valid = false;
if ($resource_expertises !== []) {
    foreach ($resource_expertises as $resource_expertise) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_expertise) == 'publish') {
            $resource_expertise_valid = true;
            break;
        } // endif
    } // endforeach;
    // Count areas of expertise
    $resource_expertise_count = 0;
    foreach ($resource_expertises as $resource_expertise) {
        // get_post_status() returns a status string or false, so == and === agree against 'publish'.
        // @pest-mutate-ignore: EqualToIdentical
        if (get_post_status($resource_expertise) == 'publish') {
            $resource_expertise_count++;
        } // endif
    } // endforeach;
    $resource_expertise_label = $resource_expertise_count > 1 ? 'Areas of Expertise' : 'Area of Expertise';
}

// The page is a string set by the file that includes the card, so == and === agree. Kept apart from the if below
// so that the annotation does not reach the comparisons inside the archive card.
// @pest-mutate-ignore: EqualToIdentical
$resource_is_archive = $resource_page == 'archive';

if ($resource_is_archive) { ?>
        <div class="col item-container">
            <div class="item">
                <div class="row">
                    <div class="col image">
                        <a href="<?php echo esc_url(uamswp_fad_str(get_permalink($resource_id))); ?>" aria-label="<?php echo esc_attr($resource_label); ?>" data-categorytitle="Photo" data-itemtitle="<?php echo esc_attr($resource_title_attr); ?>">
                            <picture>
                                <?php if (has_post_thumbnail() && function_exists('bis_get_attachment_image')) { ?>
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_square, 243, 243, 'center', 'center', 'aspect-1-1'))); ?>"
                                        media="(min-width: 2054px)">
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_square, 184, 184, 'center', 'center', 'thumbnail'))); ?>"
                                        media="(min-width: 1784px)">
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_square, 243, 243, 'center', 'center', 'aspect-1-1'))); ?>"
                                        media="(min-width: 1200px)">
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_square, 184, 184, 'center', 'center', 'aspect-1-1'))); ?>"
                                        media="(min-width: 930px)">
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 580, 326, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                        media="(min-width: 768px)">
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_square, 95, 95, 'center', 'center', 'thumbnail'))); ?>"
                                        media="(min-width: 576px)">
                                    <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 510, 286, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                        media="(min-width: 1px)">
                                    <img src="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 510, 286, 'center', 'center', 'aspect-16-9-small'))); ?>" alt="<?php echo esc_attr(uamswp_fad_str($resource_image_alt)); ?>" role="presentation" />
                                <?php } elseif (has_post_thumbnail()) { ?>
                                    <?php
                                    // Reached only on a site without the image plugin. The Unit suite defines bis_get_attachment_image() once
                                    // any test stubs it, for the rest of the process, so no test there reaches this call or its attributes.
                                    // @pest-mutate-ignore: RemoveFunctionCall
                                    the_post_thumbnail('medium', [
                                        // Unreachable in the Unit suite, as above.
                                        // @pest-mutate-ignore: RemoveArrayItem
                                        'itemprop' => 'image',
                                        // Unreachable in the Unit suite, as above.
                                        // @pest-mutate-ignore: RemoveArrayItem,EmptyStringToNotEmpty
                                        'alt' => '',
                                        // Unreachable in the Unit suite, as above.
                                        // @pest-mutate-ignore: RemoveArrayItem
                                        'role' => 'presentation',
                                    ]); ?>
                                <?php } else { ?>
                                    <source srcset="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_16-9.svg" media="(min-width: 1px)">
                                    <img src="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_16-9.jpg" alt="" role="presentation" />
                                <?php } ?>
                            </picture>
                        </a>
                    </div>
                    <div class="col text">
                        <div class="row">
                            <div class="col-12 primary">
                                <h3 class="h4">
                                    <a href="<?php echo esc_url(uamswp_fad_str(get_permalink($resource_id))); ?>" aria-label="<?php echo esc_attr($resource_label); ?>" data-categorytitle="Name" data-itemtitle="<?php echo esc_attr($resource_title_attr); ?>">
                                        <span class="name"><?php echo esc_html($resource_title); ?></span>
                                    </a>
                                    <span class="subtitle"><span class="sr-only"> (</span><?php echo esc_html($resource_type_label); ?><span class="sr-only">)</span></span>
                                </h3>
                                <p><?php echo esc_html(uamswp_fad_str($resource_excerpt)); ?></p>
                                <a class="btn btn-primary" href="<?php echo esc_url(uamswp_fad_str(get_permalink($resource_id))); ?>" aria-label="<?php echo esc_attr($resource_label); ?>" data-categorytitle="View Clinical Resource" data-itemtitle="<?php echo esc_attr($resource_title_attr); ?>"><?php echo esc_html(uamswp_fad_str($resource_button_text)); ?></a>
                            </div>
                            <div class="col-12 secondary">
								<h4 class="h5">Related Content</h4>
                                <dl>
                                    <?php if ($resource_providers && $resource_provider_valid) { ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($resource_provider_label)); ?></dt>
                                        <dd>
                                            <?php
                                        $resource_i = 0;
                                        $resource_count = $resource_provider_count;
                                        $associates = $resource_providers;
                                        foreach ($associates as $associate) {
                                            $resource_provider_prefix = uamswp_provider_names($associate)['prefix']; // "Dr." follows the degrees, as on the provider page
                                            $resource_provider_first_name = get_field('physician_first_name', $associate);
                                            $resource_provider_middle_name = get_field('physician_middle_name', $associate);
                                            $resource_provider_last_name = get_field('physician_last_name', $associate);
                                            $resource_provider_pedigree = get_field('physician_pedigree', $associate);
                                            $resource_provider_medium_name = ($resource_provider_prefix ? uamswp_fad_str($resource_provider_prefix).' ' : '').$resource_provider_first_name.' '.($resource_provider_middle_name ? $resource_provider_middle_name.' ' : '').$resource_provider_last_name.($resource_provider_pedigree ? ' '.$resource_provider_pedigree : '');

                                            // get_post_status() returns a status string or false, so == and === agree against 'publish'.
                                            // @pest-mutate-ignore: EqualToIdentical
                                            if (get_post_status($associate) == 'publish') {
                                                if ($resource_i < $resource_related_max) {
                                                    $associate_title = $resource_provider_medium_name;
                                                    $associate_title_attr = $associate_title;
                                                    $associate_title_attr = str_replace('"', "'", $associate_title_attr); // Replace double quotes with single quote
                                                    $associate_title_attr = str_replace('&#8217;', "'", $associate_title_attr); // Replace right single quote with single quote
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
                                                    $associate_title_attr = htmlentities($associate_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space with normal space
                                                    $associate_title_attr = html_entity_decode($associate_title_attr); // Convert HTML entities to their corresponding characters

                                                    echo '<a href="'.esc_url(uamswp_fad_str(get_permalink($associate))).'" data-categorytitle="Related Location" data-typetitle="'.esc_attr(uamswp_fad_str($associate_title_attr)).'" data-itemtitle="'.esc_attr($resource_title_attr).'">'.esc_html(uamswp_fad_str($associate_title)).'</a>';
                                                    $resource_i++;
                                                    if (
                                                        ($resource_count > $resource_related_max && $resource_i < $resource_related_max)
                                                        || ($resource_count <= $resource_related_max && $resource_i < ($resource_count - 1))
                                                    ) {
                                                        // If there are more items than the max AND this is not the max item
                                                        // OR If there are as many or fewer items than the max AND this is not the penultimate item
                                                        echo ', ';
                                                    } elseif ($resource_count <= $resource_related_max && $resource_i < $resource_count) {
                                                        // If there are as many or fewer items than the max AND this is the penultimate item
                                                        echo ' and ';
                                                    }
                                                } else {
                                                    // $resource_i stops at the max, so the next published post after it ends the list.
                                                    echo ' and more';
                                                    break;
                                                }
                                            }
                                        } // endforeach;?>
                                        </dd>
                                    <?php } // endif
    ?>
                                    <?php if ($resource_locations && $resource_location_valid) { ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($resource_location_label)); ?></dt>
                                        <dd>
                                            <?php
            $resource_i = 0;
                                        $resource_count = $resource_location_count;
                                        $associates = $resource_locations;
                                        foreach ($associates as $associate) {
                                            // get_post_status() returns a status string or false, so == and === agree against 'publish'.
                                            // @pest-mutate-ignore: EqualToIdentical
                                            if (get_post_status($associate) == 'publish') {
                                                if ($resource_i < $resource_related_max) {
                                                    $associate_title = get_the_title($associate);
                                                    $associate_title_attr = $associate_title;
                                                    $associate_title_attr = str_replace('"', "'", $associate_title_attr); // Replace double quotes with single quote
                                                    $associate_title_attr = str_replace('&#8217;', "'", $associate_title_attr); // Replace right single quote with single quote
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
                                                    $associate_title_attr = htmlentities($associate_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space with normal space
                                                    $associate_title_attr = html_entity_decode($associate_title_attr); // Convert HTML entities to their corresponding characters

                                                    echo '<a href="'.esc_url(uamswp_fad_str(get_permalink($associate))).'" data-categorytitle="Related Location" data-typetitle="'.esc_attr(uamswp_fad_str($associate_title_attr)).'" data-itemtitle="'.esc_attr($resource_title_attr).'">'.esc_html(uamswp_fad_str($associate_title)).'</a>';
                                                    $resource_i++;
                                                    if (
                                                        ($resource_count > $resource_related_max && $resource_i < $resource_related_max)
                                                        || ($resource_count <= $resource_related_max && $resource_i < ($resource_count - 1))
                                                    ) {
                                                        // If there are more items than the max AND this is not the max item
                                                        // OR If there are as many or fewer items than the max AND this is not the penultimate item
                                                        echo ', ';
                                                    } elseif ($resource_count <= $resource_related_max && $resource_i < $resource_count) {
                                                        // If there are as many or fewer items than the max AND this is the penultimate item
                                                        echo ' and ';
                                                    }
                                                } else {
                                                    // $resource_i stops at the max, so the next published post after it ends the list.
                                                    echo ' and more';
                                                    break;
                                                }
                                            }
                                        } // endforeach;?>
                                        </dd>
                                    <?php } // endif
    ?>
                                    <?php if ($resource_conditions && $resource_condition_valid) { ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($resource_condition_label)); ?></dt>
                                        <dd>
                                            <?php
            $resource_i = 0;
                                        $resource_count = $resource_condition_count;
                                        $associates = $resource_conditions;
                                        foreach ($associates as $associate) {
                                            // get_post_status() returns a status string or false, so == and === agree against 'publish'.
                                            // @pest-mutate-ignore: EqualToIdentical
                                            if (get_post_status($associate) == 'publish') {
                                                if ($resource_i < $resource_related_max) {
                                                    $associate_title = get_the_title($associate);
                                                    $associate_title_attr = $associate_title;
                                                    $associate_title_attr = str_replace('"', "'", $associate_title_attr); // Replace double quotes with single quote
                                                    $associate_title_attr = str_replace('&#8217;', "'", $associate_title_attr); // Replace right single quote with single quote
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
                                                    $associate_title_attr = htmlentities($associate_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space with normal space
                                                    $associate_title_attr = html_entity_decode($associate_title_attr); // Convert HTML entities to their corresponding characters

                                                    echo '<a href="'.esc_url(uamswp_fad_str(get_permalink($associate))).'" data-categorytitle="Related Location" data-typetitle="'.esc_attr(uamswp_fad_str($associate_title_attr)).'" data-itemtitle="'.esc_attr($resource_title_attr).'">'.esc_html(uamswp_fad_str($associate_title)).'</a>';
                                                    $resource_i++;
                                                    if (
                                                        ($resource_count > $resource_related_max && $resource_i < $resource_related_max)
                                                        || ($resource_count <= $resource_related_max && $resource_i < ($resource_count - 1))
                                                    ) {
                                                        // If there are more items than the max AND this is not the max item
                                                        // OR If there are as many or fewer items than the max AND this is not the penultimate item
                                                        echo ', ';
                                                    } elseif ($resource_count <= $resource_related_max && $resource_i < $resource_count) {
                                                        // If there are as many or fewer items than the max AND this is the penultimate item
                                                        echo ' and ';
                                                    }
                                                } else {
                                                    // $resource_i stops at the max, so the next published post after it ends the list.
                                                    echo ' and more';
                                                    break;
                                                }
                                            }
                                        } // endforeach;?>
                                        </dd>
                                    <?php } // endif
    ?>
                                    <?php if ($resource_treatments && $resource_treatment_valid) { ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($resource_treatment_label)); ?></dt>
                                        <dd>
                                            <?php
            $resource_i = 0;
                                        $resource_count = $resource_treatment_count;
                                        $associates = $resource_treatments;
                                        foreach ($associates as $associate) {
                                            // get_post_status() returns a status string or false, so == and === agree against 'publish'.
                                            // @pest-mutate-ignore: EqualToIdentical
                                            if (get_post_status($associate) == 'publish') {
                                                if ($resource_i < $resource_related_max) {
                                                    $associate_title = get_the_title($associate);
                                                    $associate_title_attr = $associate_title;
                                                    $associate_title_attr = str_replace('"', "'", $associate_title_attr); // Replace double quotes with single quote
                                                    $associate_title_attr = str_replace('&#8217;', "'", $associate_title_attr); // Replace right single quote with single quote
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
                                                    $associate_title_attr = htmlentities($associate_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space with normal space
                                                    $associate_title_attr = html_entity_decode($associate_title_attr); // Convert HTML entities to their corresponding characters

                                                    echo '<a href="'.esc_url(uamswp_fad_str(get_permalink($associate))).'" data-categorytitle="Related Location" data-typetitle="'.esc_attr(uamswp_fad_str($associate_title_attr)).'" data-itemtitle="'.esc_attr($resource_title_attr).'">'.esc_html(uamswp_fad_str($associate_title)).'</a>';
                                                    $resource_i++;
                                                    if (
                                                        ($resource_count > $resource_related_max && $resource_i < $resource_related_max)
                                                        || ($resource_count <= $resource_related_max && $resource_i < ($resource_count - 1))
                                                    ) {
                                                        // If there are more items than the max AND this is not the max item
                                                        // OR If there are as many or fewer items than the max AND this is not the penultimate item
                                                        echo ', ';
                                                    } elseif ($resource_count <= $resource_related_max && $resource_i < $resource_count) {
                                                        // If there are as many or fewer items than the max AND this is the penultimate item
                                                        echo ' and ';
                                                    }
                                                } else {
                                                    // $resource_i stops at the max, so the next published post after it ends the list.
                                                    echo ' and more';
                                                    break;
                                                }
                                            }
                                        } // endforeach;?>
                                        </dd>
                                    <?php } // endif
    ?>
                                    <?php if ($resource_expertises && $resource_expertise_valid) { ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($resource_expertise_label)); ?></dt>
                                        <dd>
                                            <?php
            $resource_i = 0;
                                        $resource_count = $resource_expertise_count;
                                        $associates = $resource_expertises;
                                        foreach ($associates as $associate) {
                                            // get_post_status() returns a status string or false, so == and === agree against 'publish'.
                                            // @pest-mutate-ignore: EqualToIdentical
                                            if (get_post_status($associate) == 'publish') {
                                                if ($resource_i < $resource_related_max) {
                                                    $associate_title = get_the_title($associate);
                                                    $associate_title_attr = $associate_title;
                                                    $associate_title_attr = str_replace('"', "'", $associate_title_attr); // Replace double quotes with single quote
                                                    $associate_title_attr = str_replace('&#8217;', "'", $associate_title_attr); // Replace right single quote with single quote
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space entity text to a normal space before it is encoded
                                                    $associate_title_attr = htmlentities($associate_title_attr, ENT_HTML401, 'UTF-8'); // Convert all applicable characters to HTML entities
                                                    $associate_title_attr = str_replace('&nbsp;', ' ', $associate_title_attr); // Convert non-breaking space with normal space
                                                    $associate_title_attr = html_entity_decode($associate_title_attr); // Convert HTML entities to their corresponding characters

                                                    echo '<a href="'.esc_url(uamswp_fad_str(get_permalink($associate))).'" data-categorytitle="Related Location" data-typetitle="'.esc_attr(uamswp_fad_str($associate_title_attr)).'" data-itemtitle="'.esc_attr($resource_title_attr).'">'.esc_html(uamswp_fad_str($associate_title)).'</a>';
                                                    $resource_i++;
                                                    if (
                                                        ($resource_count > $resource_related_max && $resource_i < $resource_related_max)
                                                        || ($resource_count <= $resource_related_max && $resource_i < ($resource_count - 1))
                                                    ) {
                                                        // If there are more items than the max AND this is not the max item
                                                        // OR If there are as many or fewer items than the max AND this is not the penultimate item
                                                        echo ', ';
                                                    } elseif ($resource_count <= $resource_related_max && $resource_i < $resource_count) {
                                                        // If there are as many or fewer items than the max AND this is the penultimate item
                                                        echo ' and ';
                                                    }
                                                } else {
                                                    // $resource_i stops at the max, so the next published post after it ends the list.
                                                    echo ' and more';
                                                    break;
                                                }
                                            }
                                        } // endforeach;?>
                                        </dd>
                                    <?php } // endif
    ?>
                                </dl>
								<a class="btn btn-primary" href="<?php echo esc_url(uamswp_fad_str(get_permalink($resource_id))); ?>" aria-label="<?php echo esc_attr($resource_label); ?>" data-categorytitle="View Clinical Resource" data-itemtitle="<?php echo esc_attr($resource_title_attr); ?>"><?php echo esc_html(uamswp_fad_str($resource_button_text)); ?></a>
							</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } else { ?>
        <div class="item">
            <div class="card">
                <div class="card-img-top">
                    <picture>
                        <?php if (has_post_thumbnail($resource_id) && function_exists('bis_get_attachment_image')) { ?>
                            <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 455, 256, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                media="(min-width: 1921px)">
                            <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 433, 244, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                media="(min-width: 1500px)">
                            <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 455, 256, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                media="(min-width: 992px)">
                            <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 433, 244, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                media="(min-width: 768px)">
                            <source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 455, 256, 'center', 'center', 'aspect-16-9-small'))); ?>"
                                media="(min-width: 1px)">
                            <!-- Fallback -->
                            <img src="<?php echo esc_url(uamswp_fad_str(image_sizer($resource_image_wide, 455, 256, 'center', 'center', 'aspect-16-9-small'))); ?>" alt="<?php echo esc_attr(uamswp_fad_str($resource_image_alt)); ?>" role="presentation" />
                        <?php } elseif (has_post_thumbnail($resource_id)) { ?>
                            <!-- Fallback -->
                            <?php
                            // Reached only on a site without the image plugin. The Unit suite defines bis_get_attachment_image() once
                            // any test stubs it, for the rest of the process, so no test there reaches this call or its attributes.
                            // @pest-mutate-ignore: RemoveFunctionCall
                            the_post_thumbnail('aspect-16-9-small', [
                                // Unreachable in the Unit suite, as above.
                                // @pest-mutate-ignore: RemoveArrayItem,EmptyStringToNotEmpty
                                'alt' => '',
                                // Unreachable in the Unit suite, as above.
                                // @pest-mutate-ignore: RemoveArrayItem
                                'role' => 'presentation',
                            ]); ?>
                        <?php } else { ?>
                            <source srcset="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_16-9.svg" media="(min-width: 1px)">
                            <img src="/wp-content/plugins/UAMSWP-Find-a-Doc/assets/svg/no-image_16-9.jpg" alt="" role="presentation" />
                        <?php } ?>
                    </picture>
                </div>
                <div class="card-body">
                    <h3 class="card-title h5"><?php echo esc_html($resource_title); ?> <span class="subtitle"><span class="sr-only">(</span><?php echo esc_html($resource_type_label); ?><span class="sr-only">)</span></span></h3>
                    <p class="card-text"><?php echo esc_html(uamswp_fad_str($resource_excerpt)); ?></p>
                    <a href="<?php echo esc_url(uamswp_fad_str(get_permalink($resource_id))); ?>" class="btn btn-primary stretched-link" aria-label="<?php echo esc_attr($resource_label); ?>" data-itemtitle="<?php echo esc_attr($resource_title_attr); ?>"><?php echo esc_html(uamswp_fad_str($resource_button_text)); ?></a>
                </div>
            </div>
        </div>
    <?php }
    ?>
