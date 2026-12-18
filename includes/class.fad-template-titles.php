<?php

/**
 * The page title filters of the page templates.
 *
 * Each template names its own function and registers it on `seopress_titles_title` (a few keep the
 * registration as a comment). The functions live here, and not in the templates, so a template can be run
 * more than once in a process.
 */

declare(strict_types=1);

/**
 * The page title for the archive-clinical-resource template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_archive_clinical_resource($html): string
{
    // you can add here all your conditions as if is_page(), is_category() etc..
    $html = 'Clinical Resources | '.get_bloginfo('name');

    return $html;
}

/**
 * The page title for the archive-condition template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_archive_condition($html): string
{
    /** @var string $condition_title */
    global $condition_title;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $html = $condition_title.' | '.get_bloginfo('name');

    return $html;
}

/**
 * The page title for the archive-expertise template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_archive_expertise($html): string
{
    // you can add here all your conditions as if is_page(), is_category() etc..
    $html = 'Areas of Expertise | '.get_bloginfo('name');

    return $html;
}

/**
 * The page title for the archive-locations template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_archive_locations($html): string
{
    // you can add here all your conditions as if is_page(), is_category() etc..
    $html = 'Locations | '.get_bloginfo('name');

    return $html;
}

/**
 * The page title for the archive-physicians template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_archive_physicians($html): string
{
    // you can add here all your conditions as if is_page(), is_category() etc..
    $html = 'Providers | '.get_bloginfo('name');

    return $html;
}

/**
 * The page title for the archive-treatments template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_archive_treatments($html): string
{
    /** @var string $treatment_title */
    global $treatment_title;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $html = $treatment_title.' | '.get_bloginfo('name');

    return $html;
}

/**
 * The page title for the single-clinical-resource template.
 *
 * @param  string  $html  The title the theme built; replaced.
 * @param  mixed  $context  The second argument the title filter passes; unused.
 */
function uamswp_fad_title_single_clinical_resource($html, $context = null): string
{
    /** @var string $page_title_attr */
    global $page_title_attr;
    /** @var string $resource_archive_title_attr */
    global $resource_archive_title_attr;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $meta_title_chars_max = 60;
    $meta_title_base = $page_title_attr.' | '.get_bloginfo('name');
    $meta_title_enhanced_addition = ' | '.$resource_archive_title_attr;
    $meta_title_enhanced = $page_title_attr.$meta_title_enhanced_addition.' | '.get_bloginfo('name');
    $meta_title_enhanced_chars = strlen($meta_title_enhanced);
    if ($meta_title_enhanced_chars <= $meta_title_chars_max) {
        return $meta_title_enhanced;
    }

    return $meta_title_base;
}

/**
 * The page title for the single-condition template.
 *
 * @param  string  $html  The title the theme built; replaced.
 * @param  mixed  $context  The second argument the title filter passes; unused.
 */
function uamswp_fad_title_single_condition($html, $context = null): string
{
    /** @var string $page_title_attr */
    global $page_title_attr;
    /** @var string $condition_title_attr */
    global $condition_title_attr;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $meta_title_chars_max = 60;
    $meta_title_base = $page_title_attr.' | '.get_bloginfo('name');
    $meta_title_enhanced_addition = ' | '.$condition_title_attr;
    $meta_title_enhanced = $page_title_attr.$meta_title_enhanced_addition.' | '.get_bloginfo('name');
    $meta_title_enhanced_chars = strlen($meta_title_enhanced);
    if ($meta_title_enhanced_chars <= $meta_title_chars_max) {
        return $meta_title_enhanced;
    }

    return $meta_title_base;
}

/**
 * The page title for the single-expertise template.
 *
 * @param  string  $html  The title the theme built; replaced.
 * @param  mixed  $context  The second argument the title filter passes; unused.
 */
function uamswp_fad_title_single_expertise($html, $context = null): string
{
    /** @var string $page_title_attr */
    global $page_title_attr;
    /** @var string $expertise_single_name_attr */
    global $expertise_single_name_attr;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $meta_title_chars_max = 60;
    $meta_title_base = $page_title_attr.' | '.get_bloginfo('name');
    $meta_title_enhanced_addition = ' | '.$expertise_single_name_attr;
    $meta_title_enhanced = $page_title_attr.$meta_title_enhanced_addition.' | '.get_bloginfo('name');
    $meta_title_enhanced_chars = strlen($meta_title_enhanced);
    if ($meta_title_enhanced_chars <= $meta_title_chars_max) {
        return $meta_title_enhanced;
    }

    return $meta_title_base;
}

/**
 * The page title for the single-locations template.
 *
 * @param  string  $html  The title the theme built; replaced.
 */
function uamswp_fad_title_single_locations($html): string
{
    /** @var string $page_title_attr */
    global $page_title_attr;
    /** @var string $location_city */
    global $location_city;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $meta_title_chars_max = 60; // Set the maximum number of characters to be used in the <title /> value.
    $meta_title_base = $page_title_attr.' | '.get_bloginfo('name'); // Define the base <title /> value: "[location name] | [site name]"
    // A mobile unit has no city to name (#1725)
    $city = uamswp_fad_location_hides_address(uamswp_fad_int(get_the_ID())) ? '' : uamswp_fad_str($location_city);
    $meta_title_enhanced_addition = ' | '.$city; // Define a string with the location's city that may be injected into the <title /> value
    $meta_title_enhanced = $page_title_attr.$meta_title_enhanced_addition.' | '.get_bloginfo('name'); // Define the enhanced <title /> value: "[location name] | [city] | [site name]"
    $meta_title_enhanced_chars = strlen($meta_title_enhanced); // Count the number of characters in the enhanced <title /> value
    // Without a city (a mobile unit, #1725), the enhanced value would carry an empty segment
    if ($city !== '' && $meta_title_enhanced_chars <= $meta_title_chars_max) { // If the enhanced <title /> value is less than or equal to the maximum number of characters to be used in the <title /> value...
        $html = $meta_title_enhanced; // ... use the enhanced <title /> value
    } else { // Otherwise...
        $html = $meta_title_base; // ... use the base <title /> value
    }

    return $html;
}

/**
 * The page title for the single-physicians template.
 *
 * The template runs at global scope and keeps the values it computes on `$profile` (#1693), so the
 * title is read from there. Outside a provider page there is no profile, and the title SEOPress
 * built is kept.
 *
 * @param  string  $html  The title the theme built; returned when there is no provider profile.
 * @param  mixed  $context  The second argument the title filter passes; unused.
 */
function uamswp_fad_title_single_physicians($html, $context = null): string
{
    /** @var mixed $profile */
    global $profile;

    if (! $profile instanceof UAMSWP_FAD_Provider_Profile) {
        return uamswp_fad_str($html);
    }

    return uamswp_fad_provider_meta_title(
        uamswp_fad_str($profile->full_name_attr),
        uamswp_fad_str($profile->provider_occupation_title_attr),
        uamswp_fad_str($profile->primary_appointment_city_attr),
        uamswp_fad_str($profile->expertise_primary_name),
        get_bloginfo('name'),
    );
}

/**
 * Build a provider page title, adding parts only while the whole title fits in 60 characters.
 *
 * The forms, longest first: "{name} | {clinical title} | {primary area of expertise} | {city} |
 * {site}", then without the area of expertise, then without the city, then "{name} | {site}".
 * A form that needs an empty area of expertise or city is skipped, so a provider whose primary location
 * is a mobile unit (no city, #1725) gets no empty segment.
 *
 * @param  string  $name  The provider's full display name, attribute-safe.
 * @param  string  $occupation_title  The clinical title, attribute-safe.
 * @param  string  $city  The city of the primary location, attribute-safe.
 * @param  string  $expertise  The name of the primary area of expertise.
 * @param  string  $site_name  The site name.
 */
function uamswp_fad_provider_meta_title(string $name, string $occupation_title, string $city, string $expertise, string $site_name): string
{
    $meta_title_chars_max = 60; // The recommended length for meta titles is 50-60 characters. Sets the max to 60.
    $meta_title_separator = ' | '; // Characters separating components of the meta title

    // "{Full display name} | {Clinical title} | {Primary area of expertise} | {City of primary location} | UAMS Health"
    $with_expertise = implode($meta_title_separator, [$name, $occupation_title, $expertise, $city, $site_name]);
    if ($expertise && $city && strlen($with_expertise) <= $meta_title_chars_max) {
        return $with_expertise;
    }

    // "{Full display name} | {Clinical title} | {City of primary location} | UAMS Health"
    $with_city = implode($meta_title_separator, [$name, $occupation_title, $city, $site_name]);
    if ($city && strlen($with_city) <= $meta_title_chars_max) {
        return $with_city;
    }

    // "{Full display name} | {Clinical title} | UAMS Health"
    $with_title = implode($meta_title_separator, [$name, $occupation_title, $site_name]);
    if (strlen($with_title) <= $meta_title_chars_max) {
        return $with_title;
    }

    // "{Full display name} | UAMS Health"
    return $name.$meta_title_separator.$site_name;
}

/**
 * The meta description for the single-physicians template: the excerpt the template put on `$profile`.
 *
 * SEOPress also builds `og:description` and `twitter:description` from this description when the
 * post sets no social description of its own. Outside a provider page, or with an empty excerpt,
 * the description SEOPress built is kept.
 *
 * @param  mixed  $html  The description SEOPress built.
 * @return mixed
 */
function uamswp_fad_description_single_physicians($html)
{
    /** @var mixed $profile */
    global $profile;

    if (! $profile instanceof UAMSWP_FAD_Provider_Profile || ! is_string($profile->excerpt) || $profile->excerpt === '') {
        return $html;
    }

    return $profile->excerpt;
}

/**
 * The page title for the single-treatment template.
 *
 * @param  string  $html  The title the theme built; replaced.
 * @param  mixed  $context  The second argument the title filter passes; unused.
 */
function uamswp_fad_title_single_treatment($html, $context = null): string
{
    /** @var string $page_title_attr */
    global $page_title_attr;
    /** @var string $treatment_title_attr */
    global $treatment_title_attr;
    // you can add here all your conditions as if is_page(), is_category() etc..
    $meta_title_chars_max = 60;
    $meta_title_base = $page_title_attr.' | '.get_bloginfo('name');
    $meta_title_enhanced_addition = ' | '.$treatment_title_attr;
    $meta_title_enhanced = $page_title_attr.$meta_title_enhanced_addition.' | '.get_bloginfo('name');
    $meta_title_enhanced_chars = strlen($meta_title_enhanced);
    if ($meta_title_enhanced_chars <= $meta_title_chars_max) {
        return $meta_title_enhanced;
    }

    return $meta_title_base;
}
