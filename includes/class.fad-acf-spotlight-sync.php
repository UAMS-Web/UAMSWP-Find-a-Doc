<?php

declare(strict_types=1);

// Reconcile the featured provider into the shared Related Providers field
//
// Runs at priority 5, which is before resources_save_post() at 6 and before
// ACF writes the submitted values at 10. Both of those matter:
//
//  - resources_save_post() builds the Ajax Search Pro filter string by
//    reading uamswp_fad_posted('field_clinical_resource_providers') directly,
//    not the database, so the featured provider has to be injected into the
//    submitted values rather than written with update_field(). Otherwise the
//    spotlight is not findable by the provider's name.
//  - ACF then saves that same array at priority 10, and the field's
//    bidirectional partner (physician_clinical_resources) is updated as part
//    of that write, so the provider gains the spotlight in its own Related
//    Clinical Resources list with no second mechanism.
//
// The featured provider is added to the existing set, never over it: the
// editor's own Related Providers entries survive. The previously featured
// provider is dropped when the featured provider changes, or when the
// resource stops being a spotlight, so the stale bidirectional link is
// subtracted rather than left behind.

add_action('acf/save_post', 'uamswp_spotlight_reconcile_providers', 5);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_reconcile_providers($post_id): void
{

    // Bail early if no data sent or not clinical resource post type

    if (
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted.
        empty($_POST['acf'])
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        ||
        ! is_numeric($post_id)
        ||
        get_post_type(uamswp_fad_int($post_id)) !== 'clinical-resource'
    ) {

        return;

    }

    $submitted_type = uamswp_spotlight_current_type();

    // The submitted provider, and the one this resource featured before
    // this save. At priority 5 the database still holds the old value.

    $new_provider = 0;

    if (uamswp_fad_posted('field_clinical_resource_spotlight_provider') !== null) {

        $new_provider_value = uamswp_fad_posted('field_clinical_resource_spotlight_provider');
        $new_provider_value = is_array($new_provider_value) ? reset($new_provider_value) : $new_provider_value;
        $new_provider = uamswp_fad_int($new_provider_value);

    }

    $old_provider = uamswp_fad_int(get_field('clinical_resource_spotlight_provider', $post_id));

    // Nothing to reconcile if this resource has never had a featured
    // provider and is not gaining one now

    if (! $new_provider && ! $old_provider) {

        return;

    }

    // Start from the submitted Related Providers value. When the field
    // was not submitted at all, ACF will leave the stored value alone,
    // so start from the database instead -- starting from an empty array
    // would wipe the editor's providers.

    $field_submitted = uamswp_fad_posted_has('field_clinical_resource_providers');

    if ($field_submitted) {

        $providers = uamswp_spotlight_to_ids(uamswp_fad_posted('field_clinical_resource_providers'));

    } else {

        $providers = uamswp_spotlight_to_ids(get_field('clinical_resource_providers', $post_id));

    }

    $original = $providers;

    // Drop the previously featured provider when it is being replaced,
    // or when this resource is no longer a spotlight -- but only when the
    // Related Providers field was NOT submitted. When it was, its value is
    // the editor's explicit intent: a provider they kept there survives,
    // even if it was the one previously featured. The bidirectional pass
    // still subtracts any provider the editor actually removed, since it
    // will simply be absent from the submitted set.

    if (
        ! $field_submitted
        &&
        $old_provider
        &&
        (
            $submitted_type !== 'provider_spotlight'
            ||
            $new_provider !== $old_provider
        )
    ) {

        $providers = array_values(array_diff($providers, [$old_provider]));

    }

    // Add the featured provider

    if (
        $submitted_type === 'provider_spotlight'
        &&
        $new_provider
        &&
        ! in_array($new_provider, $providers, true)
    ) {

        $providers[] = $new_provider;

    }

    // Only rewrite the submitted value when it actually changed

    if ($providers !== $original) {

        uamswp_fad_post_set('field_clinical_resource_providers', array_map(strval(...), $providers));

    }

}

// Keep a spotlight's title and slug in sync with its featured provider
//
// The title is derived so it never drifts from the provider profile and
// never collides with it in search or SEO:
//
//  - Title: "Get to Know {full name}" (e.g. "Get to Know W. Ryan Wood,
//    O.D."), refreshed on every save so a provider rename flows through.
//  - Slug: built from the prefix- and degree-free name ("W. Ryan Wood" ->
//    get-to-know-w-ryan-wood) and then frozen once the resource is
//    published, since changing a live URL breaks inbound links. While the
//    resource is still a draft the slug tracks the provider.
//
// Runs at priority 20, after ACF writes the submitted values at 10, so
// get_field() returns the values saved in this same request.

add_action('acf/save_post', 'uamswp_spotlight_sync_title', 20);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_sync_title($post_id): void
{

    // Only clinical resources that are (still) a spotlight with a
    // featured provider

    if (
        ! is_numeric($post_id)
        ||
        get_post_type(uamswp_fad_int($post_id)) !== 'clinical-resource'
        ||
        uamswp_spotlight_stored_type($post_id) !== 'provider_spotlight'
    ) {

        return;

    }

    $provider_id = uamswp_fad_int(get_field('clinical_resource_spotlight_provider', $post_id));

    if (! $provider_id) {

        return;

    }

    $names = uamswp_provider_names($provider_id);

    // The name variants can carry &nbsp; (for a generational suffix), so
    // normalize it to a regular space for these plain-text fields.

    $full = trim(str_replace('&nbsp;', ' ', uamswp_fad_str($names['full'])));

    // The provider-name ACF fields are plain-text and receive no kses
    // filtering, so strip any markup before it is persisted into the
    // spotlight's post_title (rendered on the public spotlight page).

    $full = wp_strip_all_tags($full);

    if ($full === '') {

        return;

    }

    $post = get_post(uamswp_fad_int($post_id));

    if (! $post) {

        return;

    }

    $update = [];

    // Title: always track the provider

    $new_title = 'Get to Know '.$full;

    if ($post->post_title !== $new_title) {

        $update['post_title'] = $new_title;

    }

    // Slug: derive it once, then freeze so a later provider change or
    // rename never rewrites a live URL. Freezing is tracked with a meta
    // flag set at publish -- not the publish state itself -- because a
    // direct publish (no prior draft save) reaches this hook already
    // published, and gating on !$published would skip derivation entirely,
    // leaving the permalink on a placeholder slug. Drafts keep tracking the
    // provider until the flag is set.

    if (! get_post_meta(uamswp_fad_int($post_id), '_uamswp_spotlight_slug_locked', true)) {

        $slug_name = trim(str_replace('&nbsp;', ' ', uamswp_fad_str($names['medium_no_prefix'])));

        if ($slug_name !== '') {

            $new_slug = sanitize_title('Get to Know '.$slug_name);

            if ($new_slug && $post->post_name !== $new_slug) {

                $update['post_name'] = $new_slug;

            }

            // Once published, freeze: the permalink is now live.
            if (in_array($post->post_status, ['publish', 'future', 'private'], true)) {

                update_post_meta(uamswp_fad_int($post_id), '_uamswp_spotlight_slug_locked', '1');

            }

        }

    }

    if ($update === []) {

        return;

    }

    $update['ID'] = uamswp_fad_int($post_id);

    // Unhook around the nested save so this does not re-enter

    remove_action('acf/save_post', 'uamswp_spotlight_sync_title', 20);

    wp_update_post($update);

    add_action('acf/save_post', 'uamswp_spotlight_sync_title', 20);

}

// Resolve the 16:9 image a spotlight uses for social sharing and cards
//
// Precedence: the override image, then the provider's wide portrait, then
// the provider's headshot. Validation (see above) refuses to save a
// spotlight for which all three are missing.

/**
 * @param  mixed  $post_id
 * @param  mixed  $provider_id
 */
function uamswp_spotlight_resolve_image($post_id, $provider_id): int
{

    $override = get_field('clinical_resource_spotlight_image_wide', $post_id);

    if ($override) {

        return uamswp_fad_int($override);

    }

    $wide = get_field('physician_image_wide', $provider_id);

    if ($wide) {

        return uamswp_fad_int($wide);

    }

    return (int) get_post_thumbnail_id(uamswp_fad_int($provider_id));

}

// Derive a spotlight's featured image and short description on save
//
// Runs at priority 20: after ACF has written the submitted values at 10, so
// the override image and excerpt can be read back, and before
// custom_excerpt_acf() at 50, so a generated Short Description still flows
// through into post_excerpt.
//
// clinical_resource_image_square is deliberately left empty. resource-card.php
// falls back to the wide image for its 1:1 crop, so the same source image is
// used at both aspect ratios with no per-surface code.

add_action('acf/save_post', 'uamswp_spotlight_save', 20);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_save($post_id): void
{

    if (
        ! is_numeric($post_id)
        ||
        get_post_type(uamswp_fad_int($post_id)) !== 'clinical-resource'
        ||
        uamswp_spotlight_stored_type($post_id) !== 'provider_spotlight'
    ) {

        return;

    }

    $provider_id = uamswp_fad_int(get_field('clinical_resource_spotlight_provider', $post_id));

    if (! $provider_id) {

        return;

    }

    // Featured image, which SEOPress also reads for og:image

    $image_id = uamswp_spotlight_resolve_image($post_id, $provider_id);

    if (
        $image_id
        &&
        $image_id != get_post_thumbnail_id(uamswp_fad_int($post_id))
    ) {

        set_post_thumbnail(uamswp_fad_int($post_id), $image_id);

    }

    // Short description: always regenerated from the provider. The input is
    // hidden for spotlights, so it is fully provider-driven -- overwriting
    // also clears any stale value and picks up changes to the generated
    // prose. custom_excerpt_acf() copies it to post_excerpt at priority 50.

    $generated = uamswp_spotlight_default_excerpt($provider_id);

    if ($generated) {

        update_field('clinical_resource_excerpt', $generated, $post_id);

    }

}

// Assert or release the link between a spotlight and its featured provider
//
// Writing either side of the bidirectional pair updates the other, so these
// touch one side and let ACF propagate. Both sides are checked first, so a
// half-broken link heals and an already-correct one costs nothing.

/**
 * @param  mixed  $post_id
 * @param  mixed  $provider_id
 */
function uamswp_spotlight_assert_link($post_id, $provider_id): void
{

    $providers = uamswp_spotlight_to_ids(get_field('clinical_resource_providers', $post_id));

    if (! in_array($provider_id, $providers, true)) {

        $providers[] = $provider_id;

        update_field('clinical_resource_providers', $providers, $post_id);

    }

    $resources = uamswp_spotlight_to_ids(get_field('physician_clinical_resources', $provider_id));

    if (! in_array($post_id, $resources, true)) {

        $resources[] = $post_id;

        update_field('physician_clinical_resources', $resources, $provider_id);

    }

}

/**
 * @param  mixed  $post_id
 * @param  mixed  $provider_id
 */
function uamswp_spotlight_release_link($post_id, $provider_id): void
{

    $providers = uamswp_spotlight_to_ids(get_field('clinical_resource_providers', $post_id));

    if (in_array($provider_id, $providers, true)) {

        update_field('clinical_resource_providers', array_values(array_diff($providers, [$provider_id])), $post_id);

    }

    $resources = uamswp_spotlight_to_ids(get_field('physician_clinical_resources', $provider_id));

    if (in_array($post_id, $resources, true)) {

        update_field('physician_clinical_resources', array_values(array_diff($resources, [$post_id])), $provider_id);

    }

}

// Re-assert the featured link when a provider is saved
//
// The bidirectional pair is symmetric and the provider's Related Clinical
// Resources list is editor-editable, so removing a spotlight from the
// provider's side would otherwise subtract the provider from the spotlight,
// leaving it out of step with the featured provider it still names.
//
// A spotlight owns its featured-provider link, so it wins: this runs at
// priority 20, after ACF has written the provider's values and applied the
// bidirectional pass at 10, and puts any published spotlight that names this
// provider back. A spotlight cannot be unlinked from the provider's generic
// list, by design.

add_action('acf/save_post', 'uamswp_spotlight_provider_guard', 20);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_provider_guard($post_id): void
{

    if (
        ! is_numeric($post_id)
        ||
        get_post_type(uamswp_fad_int($post_id)) !== 'provider'
    ) {

        return;

    }

    $spotlights = uamswp_spotlight_posts_for_provider(uamswp_fad_int($post_id));

    foreach ($spotlights as $spotlight_id) {

        uamswp_spotlight_assert_link($spotlight_id, uamswp_fad_int($post_id));
        uamswp_spotlight_sync_ontology($spotlight_id, uamswp_fad_int($post_id));

    }

}

// Every published spotlight that names the given provider
//
// Clinical resources are not mapped to an ACF custom database table, so
// their values are in post meta and can be queried directly. (Providers and
// locations are mapped, which is why their fields are only ever written
// through update_field().)

/**
 * @param  mixed  $provider_id
 * @return array<int, int>
 */
function uamswp_spotlight_posts_for_provider($provider_id): array
{

    if (! $provider_id) {

        return [];

    }

    return uamswp_fad_ids(get_posts(
        [
            'post_type' => 'clinical-resource',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields' => 'ids',
            'suppress_filters' => false,
            'meta_query' => [
                'relation' => 'AND',
                [
                    'key' => 'clinical_resource_type',
                    'value' => 'provider_spotlight',
                ],
                [
                    'key' => 'clinical_resource_spotlight_provider',
                    'value' => $provider_id,
                ],
            ],
        ]
    ));

}

// Release the provider association when a spotlight leaves publication
//
// ACF's bidirectional pass only runs when a post's fields are saved, so
// trashing or unpublishing a spotlight would otherwise leave it listed on
// the provider's profile. Re-publishing re-asserts the link, which also
// covers untrashing and bulk or quick edits, where no ACF values are posted
// and the save-time reconcile above bails out.

add_action('transition_post_status', 'uamswp_spotlight_status_sync', 10, 3);

/**
 * @param  mixed  $new_status
 * @param  mixed  $old_status
 * @param  WP_Post  $post
 */
function uamswp_spotlight_status_sync($new_status, $old_status, $post): void
{

    if (
        empty($post->ID)
        ||
        $post->post_type !== 'clinical-resource'
        ||
        $new_status === $old_status
        ||
        wp_is_post_revision($post->ID)
        ||
        wp_is_post_autosave($post->ID)
    ) {

        return;

    }

    if (uamswp_spotlight_stored_type($post->ID) !== 'provider_spotlight') {

        return;

    }

    $provider_id = uamswp_fad_int(get_field('clinical_resource_spotlight_provider', $post->ID));

    if (! $provider_id) {

        return;

    }

    if ($new_status === 'publish') {

        uamswp_spotlight_assert_link(uamswp_fad_int($post->ID), $provider_id);
        uamswp_spotlight_sync_ontology(uamswp_fad_int($post->ID), $provider_id);

    } elseif ($old_status === 'publish') {

        // Unpublished, trashed, or otherwise taken out of publication
        uamswp_spotlight_release_link(uamswp_fad_int($post->ID), $provider_id);
        uamswp_spotlight_sync_ontology(uamswp_fad_int($post->ID), 0);

    }

}

// Release the provider association when a spotlight is deleted
//
// transition_post_status does not fire on a permanent delete, so a site with
// the trash disabled (EMPTY_TRASH_DAYS === 0), or any direct
// wp_delete_post( $id, true ), would leave the spotlight dangling in the
// provider's Related Clinical Resources. before_delete_post runs while the
// post and its meta still exist, so the featured provider is still readable.

add_action('before_delete_post', 'uamswp_spotlight_delete_sync');

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_delete_sync($post_id): void
{

    if (
        ! is_numeric($post_id)
        ||
        get_post_type(uamswp_fad_int($post_id)) !== 'clinical-resource'
    ) {

        return;

    }

    if (uamswp_spotlight_stored_type($post_id) !== 'provider_spotlight') {

        return;

    }

    $provider_id = uamswp_fad_int(get_field('clinical_resource_spotlight_provider', $post_id));

    if (! $provider_id) {

        return;

    }

    uamswp_spotlight_release_link(uamswp_fad_int($post_id), $provider_id);
    uamswp_spotlight_sync_ontology(uamswp_fad_int($post_id), 0);

}

// --- Ontology mirroring: a spotlight inherits its provider's ontology ---
//
// Locations, Areas of Expertise, Conditions, and Treatments are copied from
// the featured provider onto the spotlight and kept in step continuously, so
// editors never curate them by hand (the fields and their tabs are hidden for
// spotlights). Each clinical-resource field is bidirectional with its ontology
// post, so the same machinery behind the provider mirror also carries the
// spotlight into each location/expertise/condition/treatment post's own
// Related Clinical Resources. The set is an exact copy of the provider's
// (overwrite, not union) -- unlike clinical_resource_providers, which unions
// the featured provider with the editor's own picks.

// clinical-resource field key => the field name, the provider source
// field, and the ontology post's reverse-relationship field key.
/**
 * @return array<string, array{name: string, provider: string, reverse: string}>
 */
function uamswp_spotlight_ontology_map(): array
{

    return [
        'field_clinical_resource_locations' => ['name' => 'clinical_resource_locations',  'provider' => 'physician_locations',      'reverse' => 'field_location_clinical_resources'],
        'field_clinical_resource_aoe' => ['name' => 'clinical_resource_aoe',         'provider' => 'physician_expertise',      'reverse' => 'field_expertise_clinical_resources'],
        'field_clinical_resource_conditions' => ['name' => 'clinical_resource_conditions',  'provider' => 'physician_conditions_cpt', 'reverse' => 'field_condition_clinical_resources'],
        'field_clinical_resource_treatments' => ['name' => 'clinical_resource_treatments',  'provider' => 'physician_treatments_cpt', 'reverse' => 'field_treatment_procedure_clinical_resources'],
    ];

}

// Overwrite a spotlight's ontology relationships with its provider's set, and
// keep each ontology post's reverse Related Clinical Resources list in step. A
// provider of 0 clears the mirror (used when a spotlight leaves publication or
// stops being a spotlight). Both sides are written through update_field, like
// uamswp_spotlight_assert_link(): this runs outside a spotlight's own save, so
// ACF's save-time bidirectional pass is not available to propagate for us.

/**
 * @param  mixed  $cr_id
 * @param  mixed  $provider_id
 */
function uamswp_spotlight_sync_ontology($cr_id, $provider_id): void
{

    $cr_id = uamswp_fad_int($cr_id);

    // Authorization gate for the cross-post writes below.
    //
    // This function writes into the clinical-resource spotlight and into
    // each location/expertise/condition/treatment ontology post. Those are
    // separate post types the acting user may not be entitled to edit, so a
    // low-privilege doc_editor/doc_admin saving a provider could otherwise
    // force writes into posts they cannot edit (CWE-862).
    //
    // current_user_can() is false when there is NO current user, which would
    // wrongly block the userless WP-Cron propagations that legitimately reach
    // here and must still run: scheduled publish (check_and_publish_future_post
    // -> transition_post_status future->publish) and trash-empty
    // (wp_scheduled_delete -> before_delete_post). So only enforce the
    // capability when a user is actually acting. is_user_logged_in() is true
    // for the logged-in doc_editor/doc_admin exploit (still gated) and false
    // for cron/CLI (trusted system-side propagation preserved). Each write is
    // gated on the acting user's edit_post for its own specific target.
    $gate = is_user_logged_in();

    foreach (uamswp_spotlight_ontology_map() as $spec) {

        $target = $provider_id ? uamswp_spotlight_to_ids(get_field($spec['provider'], $provider_id)) : [];
        $current = uamswp_spotlight_to_ids(get_field($spec['name'], $cr_id));

        // The keys are never read: both lists are only tested for emptiness and looped over.
        // @pest-mutate-ignore: UnwrapArrayValues
        $added = array_values(array_diff($target, $current));
        // @pest-mutate-ignore: UnwrapArrayValues
        $removed = array_values(array_diff($current, $target));

        if (! $added && ! $removed) {

            continue;

        }

        // The spotlight's own ontology field: write only for a userless
        // context or an acting user who can edit the spotlight.
        if (! $gate || current_user_can('edit_post', $cr_id)) {

            update_field($spec['name'], $target, $cr_id);

        }

        // Add the spotlight to each newly associated ontology post
        foreach ($added as $ontology_id) {

            // Skip the reverse write into an ontology post an acting user
            // cannot edit; a userless cron/CLI propagation still runs.
            if ($gate && ! current_user_can('edit_post', $ontology_id)) {

                continue;

            }

            $list = uamswp_spotlight_to_ids(get_field($spec['reverse'], $ontology_id));

            if (! in_array($cr_id, $list, true)) {

                $list[] = $cr_id;
                update_field($spec['reverse'], $list, $ontology_id);

            }

        }

        // Remove it from each ontology post it no longer belongs to
        foreach ($removed as $ontology_id) {

            // Skip the reverse write into an ontology post an acting user
            // cannot edit; a userless cron/CLI propagation still runs.
            if ($gate && ! current_user_can('edit_post', $ontology_id)) {

                continue;

            }

            $list = uamswp_spotlight_to_ids(get_field($spec['reverse'], $ontology_id));

            if (in_array($cr_id, $list, true)) {

                update_field($spec['reverse'], array_values(array_diff($list, [$cr_id])), $ontology_id);

            }

        }

    }

}

// Mirror the ontology into the submitted values when a spotlight is saved
//
// Runs at priority 5, before ACF writes the values at 10, so the featured
// provider's locations/expertise/conditions/treatments are saved as the
// spotlight's own and flow through ACF's save-time bidirectional pass, FacetWP
// indexing, and every other consumer exactly as an editor's entries would. The
// fields are hidden for spotlights, so their value only ever comes from here.

add_action('acf/save_post', 'uamswp_spotlight_reconcile_ontology', 5);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_reconcile_ontology($post_id): void
{

    if (
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted.
        empty($_POST['acf'])
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        ||
        ! is_numeric($post_id)
        ||
        get_post_type(uamswp_fad_int($post_id)) !== 'clinical-resource'
    ) {

        return;

    }

    $submitted_type = uamswp_spotlight_current_type();

    $new_provider = 0;

    if (uamswp_fad_posted('field_clinical_resource_spotlight_provider') !== null) {

        $value = uamswp_fad_posted('field_clinical_resource_spotlight_provider');
        $value = is_array($value) ? reset($value) : $value;
        $new_provider = uamswp_fad_int($value);

    }

    if ($submitted_type === 'provider_spotlight' && $new_provider) {

        // Overwrite each ontology field with the provider's current set
        foreach (uamswp_spotlight_ontology_map() as $cr_field => $spec) {

            $ids = uamswp_spotlight_to_ids(get_field($spec['provider'], $new_provider));
            uamswp_fad_post_set($cr_field, array_map(strval(...), $ids));

        }

    } elseif (uamswp_spotlight_stored_type($post_id) === 'provider_spotlight') {

        // The resource was a spotlight and is not one now: drop the mirror
        // rather than leave stale associations behind -- but never clobber a
        // value the editor actually submitted (the fields are visible again
        // once the type changes), mirroring uamswp_spotlight_reconcile_providers.
        foreach (uamswp_spotlight_ontology_map() as $cr_field => $spec) {

            if (! uamswp_fad_posted_has($cr_field)) {

                uamswp_fad_post_set($cr_field, []);

            }

        }

    }

}

// Re-sync spotlights when a Condition, Treatment, or Area of Expertise is saved
//
// Those three are bidirectional with the provider, so associating a provider
// from the ontology side writes the provider's own field with a direct meta
// update that never fires the provider's save hook. (Locations are not
// bidirectional, so no location hook is needed.) Only spotlights whose featured
// provider was added to or removed from THIS ontology post can have a changed
// mirror, so just those are re-synced -- not the whole population.

// Ontology post type => the field on it that lists its providers (the
// bidirectional partner of the matching physician_* field). Empty for any
// other post type.
/**
 * @param  string|false  $post_type
 */
function uamswp_spotlight_ontology_provider_field($post_type): string
{

    $fields = [
        'expertise' => 'field_expertise_physicians',
        'condition' => 'field_condition_physicians',
        'treatment' => 'field_treatment_procedure_physicians',
    ];

    return $fields[$post_type] ?? '';

}

// Remember an ontology post's provider list across a single save, so the
// guard can also re-sync a provider that was just REMOVED (and is therefore
// absent from the saved value).
/**
 * @param  mixed  $post_id
 * @param  array<int, int>|null  $set
 * @return array<int, int>
 */
function uamswp_spotlight_ontology_providers_before($post_id, $set = null)
{

    static $store = [];

    $post_id = uamswp_fad_int($post_id);

    if ($set !== null) {

        $store[$post_id] = $set;

    }

    return $store[$post_id] ?? [];

}

// Capture the pre-save provider list at priority 5, before ACF overwrites it
add_action('acf/save_post', 'uamswp_spotlight_capture_ontology_providers', 5);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_capture_ontology_providers($post_id): void
{

    if (! is_numeric($post_id)) {

        return;

    }

    $field = uamswp_spotlight_ontology_provider_field(get_post_type(uamswp_fad_int($post_id)));

    if (! $field) {

        return;

    }

    uamswp_spotlight_ontology_providers_before($post_id, uamswp_spotlight_to_ids(get_field($field, $post_id)));

}

add_action('acf/save_post', 'uamswp_spotlight_ontology_guard', 20);

/**
 * @param  mixed  $post_id
 */
function uamswp_spotlight_ontology_guard($post_id): void
{

    if (! is_numeric($post_id)) {

        return;

    }

    $field = uamswp_spotlight_ontology_provider_field(get_post_type(uamswp_fad_int($post_id)));

    if (! $field) {

        return;

    }

    // Providers on this ontology post after the save, plus any removed
    // since before it: every provider whose mirror could have changed.
    $after = uamswp_spotlight_to_ids(get_field($field, $post_id));
    $before = uamswp_spotlight_ontology_providers_before($post_id);
    // The keys are never read: the list is only looped over.
    // @pest-mutate-ignore: UnwrapArrayValues
    $affected = array_values(array_unique(array_merge($after, $before)));

    foreach ($affected as $provider_id) {

        foreach (uamswp_spotlight_posts_for_provider($provider_id) as $cr_id) {

            uamswp_spotlight_sync_ontology($cr_id, $provider_id);

        }

    }

}
