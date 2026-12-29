<?php

declare(strict_types=1);

/**
 * The provider name, occupation title, pronoun, spotlight and indefinite-article helpers. Split from
 * class.fad-helper-functions.php (UAMS-Web/UAMSWP-Find-a-Doc#1668); each function is moved unchanged.
 */

// Escape a provider name variant for an HTML text context
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_provider_name_html')
) {

    /**
     * The name variants returned by uamswp_provider_names() are built by
     * concatenating plain-text ACF fields (physician_first_name, _last_name,
     * _pedigree, ...). Those fields receive no kses filtering on save, so a name
     * containing markup persists verbatim and would execute if echoed raw. Escape
     * it here for any text or heading context.
     *
     * The short, possessive, and full variants embed a literal non-breaking-space
     * entity between a prefix or pedigree and the surname; esc_html() would turn
     * that into a visible "&amp;nbsp;", so restore it after escaping.
     *
     * @param  string  $name  A provider name variant.
     * @return string Escaped for HTML text output, with &nbsp; preserved.
     */
    function uamswp_provider_name_html($name): string
    {

        return str_replace('&amp;nbsp;', '&nbsp;', esc_html((string) $name));

    }

}

/**
 * Shared provider-derived strings.
 *
 * Extracted verbatim from templates/single-physicians.php, which is the canonical
 * runtime construction of these values. The GMB call site
 * (includes/class.fad-gmb-provider-table.php)
 * builds superficially similar strings from different sources -- it uses the
 * raw clinical_title term name rather than the term's
 * clinical_specialization_title override, and it has no resident special case
 * or indefinite-article exception list. Migrating it onto these helpers would
 * change GMB output, so it is deliberately left alone, except for the "Dr."
 * prefix: it and the clinical resource card take that from the 'prefix' value
 * below, the degree rule, not from the physician_prefix field.
 */

// Construct the variants of a provider's name
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_provider_names')
) {

    /**
     * @param  int  $provider_id  Provider post ID.
     * @return array<mixed> prefix ("Dr." for an M.D. or D.O., otherwise empty), short, medium, medium_no_prefix, full,
     *                      short_possessive, sort, sort_param, and _attr variants.
     */
    function uamswp_provider_names($provider_id): array
    {

        $empty = [
            'full' => '',
            'full_attr' => '',
            'prefix' => '',
            'medium' => '',
            'medium_attr' => '',
            'medium_no_prefix' => '',
            'medium_no_prefix_attr' => '',
            'short' => '',
            'short_attr' => '',
            'short_possessive' => '',
            'short_possessive_attr' => '',
            'sort' => '',
            'sort_param' => '',
        ];

        if (! $provider_id) {
            return $empty;
        }

        // Get the elements of the provider's name

        $first_name = uamswp_fad_str(get_field('physician_first_name', $provider_id));

        $middle_name = uamswp_fad_str(get_field('physician_middle_name', $provider_id));

        $last_name = uamswp_fad_str(get_field('physician_last_name', $provider_id));

        // Generational suffix (e.g., Jr.)
        $pedigree = uamswp_fad_str(get_field('physician_pedigree', $provider_id));

        // Degrees and credentials (e.g., M.D., Ph.D.)
        /** @var mixed $degrees A list of IDs, or anything else when the field was never saved as one. */
        $degrees = get_field('physician_degree', $provider_id);

        // Clean up degrees value

        if (
            $degrees
            &&
            is_array($degrees)
        ) {

            $degrees = array_filter($degrees);
            $degrees = array_unique($degrees, SORT_REGULAR);
            // The degrees are read with foreach and count(), which ignore the keys.
            // @pest-mutate-ignore: UnwrapArrayValues
            $degrees = array_values($degrees);

        }

        // The count is read only when there are degrees, so the fallback value never shows.
        // @pest-mutate-ignore: DecrementInteger,IncrementInteger
        $degree_count = $degrees ? count(uamswp_fad_arr($degrees)) : 0;
        $degree_list = '';
        $degree_attr_array = [];
        $i = 1;

        if ($degrees) {

            foreach (uamswp_fad_arr($degrees) as $degree) {

                $degree_term = get_term(uamswp_fad_int($degree), 'degree');

                if (is_object($degree_term)) {

                    $degree_name = ($degree_term->name ?? '');
                    $degree_list .= uamswp_fad_str($degree_name);
                    $degree_attr_array[] = uamswp_attr_conversion($degree_name);

                    if ($degree_count > $i) {

                        $degree_list .= ', ';

                    }

                    $i++;

                }

            } // endforeach

        } // endif ( $degrees )

        // Set the "Dr." prefix

        // Define list of degrees or credentials needed for the "Dr." prefix
        // (per UAMS Health clinical administration)

        $prefix_degrees = [
            'M.D.',
            'D.O.',
        ];

        $prefix = '';

        if (
            array_intersect(
                $prefix_degrees, // The array with master values to check.
                $degree_attr_array // Arrays to compare values against.
            )
        ) {

            $prefix = 'Dr.';

        }

        // Construct the variants of the provider's name

        // Full name (e.g., "Leonard H. McCoy, M.D.")

        $full_name = $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '').($degree_list ? ', '.$degree_list : '');

        // Medium name (e.g., "Dr. Leonard H. McCoy")

        $medium_name = ($prefix ? $prefix.' ' : '').$first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name;

        // Medium name without the "Dr." prefix or any degrees (e.g.,
        // "Leonard H. McCoy"). Useful where the prefix and credentials get
        // in the way -- e.g. building a clean URL slug.

        $medium_no_prefix_name = trim($first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name);

        // Short name (e.g., "Dr. McCoy")

        $short_name = $prefix ? $prefix.'&nbsp;'.$last_name : $first_name.' '.($middle_name ? $middle_name.' ' : '').$last_name.($pedigree ? '&nbsp;'.$pedigree : '');

        // Short name possessive (e.g., "Dr. McCoy's")

        if (str_ends_with($short_name, 's')) {

            // If the provider's name ends in "s", use an apostrophe with no "s"
            $short_name_possessive = $short_name."'";

        } else {

            $short_name_possessive = $short_name."'s";

        }

        // Sort name (e.g., "McCoy, Leonard H.")

        $sort_name = $last_name.', '.$first_name.' '.$middle_name;

        // Sort name parameter (e.g., "mccoy-leonard-h")

        $sort_name_param_value = sanitize_title_with_dashes($sort_name);

        return [
            'full' => $full_name,
            'full_attr' => uamswp_attr_conversion($full_name),
            'prefix' => $prefix,
            'medium' => $medium_name,
            'medium_attr' => uamswp_attr_conversion($medium_name),
            'medium_no_prefix' => $medium_no_prefix_name,
            'medium_no_prefix_attr' => $medium_no_prefix_name ? uamswp_attr_conversion($medium_no_prefix_name) : '',
            'short' => $short_name,
            'short_attr' => uamswp_attr_conversion($short_name),
            'short_possessive' => $short_name_possessive,
            'short_possessive_attr' => uamswp_attr_conversion($short_name_possessive),
            'sort' => $sort_name,
            'sort_param' => $sort_name_param_value,
        ];

    }

}

// Get a provider's clinical occupation title
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_provider_occupation_title')
) {

    /**
     * Residents get a fixed title. Otherwise the clinical_title term's
     * clinical_specialization_title field wins, falling back to the term name.
     *
     * @param  int  $provider_id  Provider post ID.
     * @return string Occupation title, or '' when none can be resolved.
     */
    function uamswp_provider_occupation_title($provider_id): string
    {

        if (! $provider_id) {
            return '';
        }

        $resident = uamswp_provider_is_resident($provider_id);
        $resident_title_name = 'Resident Physician';

        $provider_occupation_title = '';

        if ($resident) {

            $provider_occupation_title = $resident_title_name;

        } else {

            // Clinical Specialty

            $provider_specialty = get_field('physician_title', $provider_id);

            // Clinical Occupation Title

            if ($provider_specialty) {

                $provider_specialty_term = get_term(uamswp_fad_int($provider_specialty), 'clinical_title');

                if (is_object($provider_specialty_term)) {

                    // Get term name

                    $provider_specialty_name = ($provider_specialty_term->name ?? '');

                    // Get occupational title field from term

                    $provider_occupation_title = get_field('clinical_specialization_title', $provider_specialty_term);

                    // Set occupational title from term name as a fallback

                    if (! $provider_occupation_title) {

                        $provider_occupation_title = $provider_specialty_name;

                    }

                }

            }

        }

        return uamswp_fad_str($provider_occupation_title) ?: '';

    }

}

// Get a provider's pronouns
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_provider_pronouns')
) {

    /**
     * Derived from the required physician_gender radio (female|male|other).
     * "other" -- and an unexpectedly empty value -- map to the singular they,
     * which takes a plural verb ("they share", not "they shares"); callers that
     * build prose should branch on the 'plural' key for verb agreement.
     *
     * @param  int  $provider_id  Provider post ID.
     * @return array<mixed> subject, object, possessive, possessive_pronoun, reflexive, plural.
     */
    function uamswp_provider_pronouns($provider_id): array
    {

        // Without a provider any value that is not female or male reaches the same default arm.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $gender = $provider_id ? get_field('physician_gender', $provider_id) : '';

        return match ($gender) {
            'female' => [
                'subject' => 'she',
                'object' => 'her',
                'possessive' => 'her',
                'possessive_pronoun' => 'hers',
                'reflexive' => 'herself',
                'plural' => false,
            ],
            'male' => [
                'subject' => 'he',
                'object' => 'him',
                'possessive' => 'his',
                'possessive_pronoun' => 'his',
                'reflexive' => 'himself',
                'plural' => false,
            ],
            default => [
                'subject' => 'they',
                'object' => 'them',
                'possessive' => 'their',
                'possessive_pronoun' => 'theirs',
                'reflexive' => 'themselves',
                'plural' => true,
            ],
        };

    }

}

// The generated Short Description for a Provider Spotlight
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_spotlight_default_excerpt')
) {

    /**
     * Used when an editor leaves the Short Description blank. Written to the
     * clinical_resource_excerpt field on save so it flows through the existing
     * custom_excerpt_acf() pipeline into post_excerpt, and from there into the
     * social sharing description and the resource cards.
     *
     * Deliberately pronoun-free, so it is safe for any provider. Plain text,
     * 160 characters or fewer, matching the field's own maxlength.
     *
     * @param  int  $provider_id  Provider post ID.
     * @return string
     */
    function uamswp_spotlight_default_excerpt($provider_id)
    {

        if (! $provider_id) {

            return '';

        }

        $names = uamswp_provider_names($provider_id);

        // Lowercase the clinical title for the generated prose (e.g. "optometrist")
        $title = mb_strtolower(uamswp_provider_occupation_title($provider_id));

        // The name variants carry a non-breaking space; the excerpt is plain text
        $name = $names['medium_attr'];

        // Guard the trimmed value: the name is concatenated, so an all-empty
        // provider (e.g. deleted post) yields spaces rather than an empty string.
        if (trim(uamswp_fad_str($name)) === '') {

            return '';

        }

        if ($title) {

            $excerpt = sprintf(
                'Meet %1$s, %2$s at UAMS Health, in this provider spotlight Q&A.',
                uamswp_fad_str($name),
                $title
            );

        } else {

            $excerpt = sprintf(
                'Meet %1$s of UAMS Health in this provider spotlight Q&A.',
                uamswp_fad_str($name)
            );

        }

        $excerpt = apply_filters('uamswp_spotlight_default_excerpt', $excerpt, $provider_id, $names, $title);

        // Neutralize any markup a provider name might carry: the excerpt is stored
        // in post_excerpt and echoed as plain text in resource cards.
        $excerpt = wp_strip_all_tags(uamswp_fad_str($excerpt));

        // Match the truncation used by custom_excerpt_acf()
        $excerpt = strlen($excerpt) > 160 ? mb_strimwidth($excerpt, 0, 156, '...') : $excerpt;

        return $excerpt;

    }

}

// Where a Provider Spotlight says the provider works
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_spotlight_place')
) {

    /**
     * "UAMS Health" unless the editor picked a location to feature. A picked
     * location counts only while it is published and still on the provider's
     * profile, so the page never names a clinic the provider has left.
     *
     * The location's name takes "the" from its own setting, and "UAMS Health"
     * where its Google Business Profile listing would take it. That keeps the
     * brand off places UAMS does not run (e.g., Arkansas Children's Hospital).
     * A name that already says UAMS is left alone.
     *
     * @param  int  $provider_id  Provider post ID.
     * @param  int  $location_id  Location post ID, or 0 for none.
     * @return string HTML.
     */
    function uamswp_spotlight_place($provider_id, $location_id): string
    {

        $default = 'UAMS Health';

        if (
            ! $location_id
            ||
            ! in_array($location_id, uamswp_spotlight_to_ids(get_field('physician_locations', $provider_id)), true)
            ||
            get_post_status($location_id) !== 'publish'
        ) {

            return $default;

        }

        $name = trim(get_the_title($location_id));

        if ($name === '') {

            return $default;

        }

        // An excluded location has no saved prefix, and ACF then reads the
        // field's default of Yes, so the exclusion has to be checked as well.
        $brand = '';

        if (
            ! str_contains($name, 'UAMS')
            &&
            ! UAMSWP_FAD_GBP_Logic::is_yes(get_field('location_gmb_exclude', $location_id))
            &&
            UAMSWP_FAD_GBP_Logic::is_yes(get_field('location_gmb_prefix', $location_id))
        ) {

            $brand = uamswp_fad_gbp_location_prefix_for_location($location_id);

        }

        return (get_field('location_prepend_the', $location_id) ? 'the ' : '')
            .($brand !== '' ? esc_html($brand).' ' : '')
            .esc_html($name);

    }

}

// The generated introduction for a Provider Spotlight
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_spotlight_default_intro')
) {

    /**
     * Used when an editor leaves the Introduction blank. Built at render time
     * rather than persisted on save, so it always reflects the provider's
     * current name and clinical title.
     *
     * The provider's name is the subject of the second sentence, so it takes a
     * singular verb regardless of pronouns; only the possessive pronoun varies.
     *
     * @param  int  $provider_id  Provider post ID.
     * @param  int  $location_id  Location to name in place of "UAMS Health", or 0 for none.
     * @return string HTML.
     */
    function uamswp_spotlight_default_intro($provider_id, $location_id = 0): string
    {

        if (! $provider_id) {

            return '';

        }

        $names = uamswp_provider_names($provider_id);

        // Lowercase the clinical title for the generated prose (e.g. "an optometrist")
        $title = mb_strtolower(uamswp_provider_occupation_title($provider_id));
        $pronouns = uamswp_provider_pronouns($provider_id);

        // Guard the trimmed value: the medium variant is built by concatenation,
        // so a provider with every name part empty (e.g. deleted post) yields a
        // string of spaces, not an empty string.
        if (trim(uamswp_fad_str($names['medium'])) === '') {

            return '';

        }

        // Escape the name and title parts: they come from plain-text ACF fields
        // and taxonomy term names, none kses-filtered, and land in an HTML string.
        $medium_html = uamswp_provider_name_html(uamswp_fad_str($names['medium']));
        $short_html = uamswp_provider_name_html(uamswp_fad_str($names['short']));
        $place_html = uamswp_spotlight_place($provider_id, $location_id);

        if ($title) {

            $opening = sprintf(
                'Get to know %1$s, %2$s %3$s at %4$s.',
                $medium_html,
                uamswp_indefinite_article($title),
                esc_html($title),
                $place_html
            );

        } else {

            $opening = sprintf(
                'Get to know %1$s of %2$s.',
                uamswp_fad_str($medium_html),
                $place_html
            );

        }

        $intro = sprintf(
            '<p>%1$s In the Q&amp;A below, %2$s shares what inspired %3$s work in healthcare, %3$s life outside of medicine, and more.</p>',
            uamswp_fad_str($opening),
            uamswp_fad_str($short_html),
            uamswp_fad_str($pronouns['possessive'])
        );

        return uamswp_fad_str(apply_filters('uamswp_spotlight_intro', $intro, $provider_id, $names, $title, $pronouns));

    }

}

// The default set of Provider Spotlight questions
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_spotlight_default_questions')
) {

    /**
     * Seeded into the Q&A repeater on new clinical resources. Editors may
     * reorder, edit, add, or remove rows afterwards. This list is expected to
     * grow, so it lives in one place and is filterable.
     *
     * @return array<mixed> List of question strings.
     */
    function uamswp_spotlight_default_questions(): array
    {

        return uamswp_fad_arr(apply_filters(
            'uamswp_spotlight_default_questions',
            [
                'What inspired you to work in healthcare?',
                'What is the best part of your job?',
                'What do you like about working at UAMS?',
                'Who has had the biggest influence on your life, and why?',
                'What book, podcast, TV show, or activity are you enjoying right now, and why?',
                'What is one thing on your bucket list?',
            ]
        ));

    }

}

// The provider-specific appointment CTA for a Provider Spotlight
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_spotlight_appointment_cta')
) {

    /**
     * Builds the Provider Spotlight call-to-action band. On a spotlight clinical
     * resource this renders in the site appointment slot (#appointment-info) in
     * place of the generic "Make an Appointment" module, so it mirrors that
     * module's markup (cta-bar cta-bar-1 bg-auto) and carries the same
     * data-itemtitle attributes on its links.
     *
     * Scheduling prose appears only when the provider is bookable (not a
     * resident, sees patients via appointments, and accepting new patients); a
     * referral note is added when a referral is required. Otherwise the band
     * suppresses scheduling prose and simply invites the reader to the profile.
     * When bookable with a scheduling phone set on the clinical resource, a
     * call-to-schedule action is blended in; the tel: link stays plain (no
     * itemprop) to hold the no-net-new-schema decision.
     *
     * @param  int  $provider_id  Published provider post ID.
     * @return string Section markup, filterable via 'uamswp_spotlight_cta'.
     */
    function uamswp_spotlight_appointment_cta($provider_id): string
    {

        $names = uamswp_provider_names($provider_id);

        $medium_name_attr = $names['medium_attr'];

        // Escaped for HTML text context. The name variants come from plain-text
        // ACF fields with no kses filtering, so they must not be echoed raw.
        $medium_name = uamswp_provider_name_html(uamswp_fad_str($names['medium']));
        $short_possessive = uamswp_provider_name_html(uamswp_fad_str($names['short_possessive']));

        $provider_url = get_permalink($provider_id);

        // Appointment eligibility, mirroring the provider profile's appointment
        // block (templates/blocks/appointment-provider.php): residents never take
        // appointments, and scheduling prose shows only when the provider both
        // sees patients via appointments and is accepting new patients. ACF
        // returns "1"/"0"/"" here, so plain truthy checks match that block.
        $resident = uamswp_provider_is_resident($provider_id);
        $eligible_appt = $resident ? false : get_field('physician_eligible_appointments', $provider_id);
        $accept_new = get_field('physician_accepting_patients', $provider_id);
        $refer_req = get_field('physician_referral_required', $provider_id);
        $can_schedule = $eligible_appt && $accept_new;

        // Reusable links; both carry the same data-itemtitle as the generic band.
        $name_link = sprintf(
            '<a href="%1$s" data-itemtitle="Learn more about %2$s">%3$s</a>',
            esc_url((string) $provider_url),
            esc_attr(uamswp_fad_str($medium_name_attr)),
            $medium_name
        );
        $profile_link = sprintf(
            '<a href="%1$s" data-itemtitle="Learn more about %2$s">visit %3$s provider profile</a>',
            esc_url((string) $provider_url),
            esc_attr(uamswp_fad_str($medium_name_attr)),
            $short_possessive
        );

        if ($can_schedule) {

            $cta_heading = 'Make an Appointment';

            // New patients need a referral: surface the same note the provider
            // profile uses.
            $referral = $refer_req ? 'Appointments for new patients are by referral only. ' : '';

            $phone = get_field('clinical_resource_spotlight_phone');
            // Dashed format for both the tel: href and the visible text (e.g. 501-686-8000)
            // The dashed phone is read only when there is a phone, so the fallback value never shows.
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $phone_dash = $phone ? format_phone_dash($phone) : '';

            if ($phone && $phone_dash) {

                $tel_link = sprintf(
                    '<a href="tel:%1$s" class="no-break" data-itemtitle="Call to schedule with %2$s">%3$s</a>',
                    esc_attr(uamswp_fad_str($phone_dash)),
                    esc_attr(uamswp_fad_str($medium_name_attr)),
                    esc_html(uamswp_fad_str($phone_dash))
                );

                $cta_body = $referral.sprintf(
                    'Ready to schedule an appointment with %1$s? Call&nbsp;%2$s to request an appointment, or %3$s to learn more.',
                    $name_link,
                    $tel_link,
                    $profile_link
                );

            } else {

                $cta_body = $referral.sprintf(
                    'To schedule an appointment with %1$s, %2$s.',
                    $name_link,
                    $profile_link
                );

            }

        } else {

            // Not bookable: no scheduling prose and no appointment heading. One
            // invitation, with the link on the profile it points to. It does not
            // restate the page's opening "Get to know ..." line, so it needs no
            // occupation title and reads the same with or without one.
            $cta_heading = 'Learn More';
            $phone = ''; // no scheduling number is surfaced when not bookable

            $profile_noun_link = sprintf(
                '<a href="%1$s" data-itemtitle="Learn more about %2$s">%3$s provider profile</a>',
                esc_url((string) $provider_url),
                esc_attr(uamswp_fad_str($medium_name_attr)),
                $short_possessive
            );

            $cta_body = sprintf(
                'Learn more about %1$s, including background, specialties and locations, on %2$s.',
                $medium_name,
                $profile_noun_link
            );

        }

        $cta = sprintf(
            '<section class="uams-module cta-bar cta-bar-1 bg-auto extra-padding cta-bar-lg" id="appointment-info" aria-labelledby="spotlight-cta-title">
				<div class="container-fluid">
					<div class="row">
						<div class="col-xs-12">
							<h2 id="spotlight-cta-title">%1$s</h2>
							<p>%2$s</p>
						</div>
					</div>
				</div>
			</section>',
            $cta_heading,
            $cta_body
        );

        return uamswp_fad_str(apply_filters('uamswp_spotlight_cta', $cta, $provider_id, $phone, $names));

    }

}

// Define the indefinite article to precede a phrase (a or an)
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('uamswp_indefinite_article')
) {

    /**
     * Vowel-based, with an exception list for phrases whose written first letter
     * disagrees with its spoken sound.
     *
     * @param  string  $phrase  Phrase the article will precede (e.g. a clinical title).
     * @return string 'a' or 'an'.
     */
    function uamswp_indefinite_article($phrase): string
    {

        // Guard the empty string: reading offset [0] of '' raises a PHP 8 warning.
        // single-physicians.php never hits this because it always has a title.
        if (! $phrase) {
            return 'a';
        }

        if (
            in_array(
                strtolower($phrase)[0],
                ['a', 'e', 'i', 'o', 'u'],
                true
            )
        ) {

            // If the phrase starts with a vowel, use "an"
            $indef_article = 'an';

        } else {

            // If the phrase does not start with a vowel, use "a"
            $indef_article = 'a';

        }

        // Define a list of exceptions to the vowel-based determination.

        /**
         * - Use "a" before consonant sounds: a historic event, a one-year term.
         * - Use "an" before vowel sounds: an honor, an NBA record.
         * - Write the key as the characters at the beginning of the exception. It can be a complete or incomplete title.
         * - Write the value as the indefinite article to use in that case ('a' or 'an').
         */
        $indef_article_exceptions = apply_filters(
            'uamswp_indefinite_article_exceptions',
            [
                'SNF' => 'an',
                'Urolog' => 'a',
                'Uveitis' => 'a',
            ]
        );

        if (! empty($indef_article_exceptions)) {

            foreach (uamswp_fad_arr($indef_article_exceptions) as $exception => $article) {

                if (
                    substr(
                        strtolower($phrase),
                        0,
                        strlen(uamswp_fad_str($exception))
                    ) === strtolower(uamswp_fad_str($exception))
                ) {

                    // If the phrase begins with the exception key, use the key's value
                    $indef_article = $article;

                }

            }

        }

        return uamswp_fad_str($indef_article);

    }

}
