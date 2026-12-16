<?php

declare(strict_types=1);
/**
 * Delete cleanup.
 *
 * Permanently deleting a provider or a location used to leave its ID in the relationship lists
 * of the records linked to it. This file removes it when the post is deleted for good. A post in
 * the trash is still a post, so trashing, restoring and editing change no list.
 *
 * The links are post meta, as a serialized array of ID strings (or one plain ID for a single
 * post-object field). They are found with direct SQL, so no query filter (editor groups,
 * FacetWP) can hide a linked record from the cleanup, and written back through ACF.
 */
// The guard exits the process when ABSPATH is missing. A mutant of it exits the test child before any test runs,
// so no test can score it; the guard is plain WordPress boilerplate with no logic to pin.
// @pest-mutate-ignore: BooleanOrToBooleanAnd
defined('ABSPATH') || exit;

/**
 * Where each deletable post type is linked from.
 *
 * `meta` lists the post types that link to it, each with its fields as `[meta key, shape]`, where
 * the shape is `list` (a relationship or multiple post-object field) or `single` (one post object).
 *
 * @return array<string, array{meta: array<string, array<int, array{0: string, 1: string}>>}>
 */
function uamswp_delete_cleanup_map(): array
{

    return [
        'provider' => [
            'meta' => [
                'clinical-resource' => [['clinical_resource_providers', 'list'], ['clinical_resource_spotlight_provider', 'single']],
                'condition' => [['condition_physicians', 'list']],
                'treatment' => [['treatment_procedure_physicians', 'list']],
                'expertise' => [['physician_expertise', 'list']],
                'location' => [['physician_locations', 'list']],
            ],
        ],
        'location' => [
            'meta' => [
                'clinical-resource' => [['clinical_resource_locations', 'list']],
                'condition' => [['condition_locations', 'list']],
                'treatment' => [['treatment_procedure_locations', 'list']],
                'expertise' => [['location_expertise', 'list']],
                'provider' => [['physician_locations', 'list']],
            ],
        ],
    ];

}

/**
 * Turn a raw ACF value into a list of integer IDs.
 *
 * @param  mixed  $value  An array of IDs (integers or strings), one ID, or an empty value.
 * @return array<int, int>
 */
function uamswp_delete_cleanup_ids($value): array
{

    $ids = [];

    foreach ((array) $value as $item) {

        if (is_object($item) && isset($item->ID)) {

            $item = $item->ID;

        }

        if (is_numeric($item) && (int) $item > 0) {

            $ids[] = (int) $item;

        }

    }

    return $ids;

}

/**
 * The IDs of posts of one type whose post meta links to an ID.
 *
 * Direct SQL on purpose: no query filter applies, and every status counts, trash included.
 * A list is serialized, with each ID either a string (`s:3:"123"`) or an integer (`i:123;`),
 * so both are matched with the quoted or terminated form that cannot hit a longer number.
 *
 * @return array<int, int>
 */
function uamswp_delete_cleanup_meta_post_ids(string $post_type, string $meta_key, string $shape, int $id): array
{

    /** @var wpdb $wpdb */
    global $wpdb;

    if ($shape === 'single') {

        $sql = $wpdb->prepare(
            "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type = %s AND m.meta_key = %s AND m.meta_value = %s",
            $post_type,
            $meta_key,
            (string) $id
        );

    } else {

        $sql = $wpdb->prepare(
            "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type = %s AND m.meta_key = %s AND (m.meta_value LIKE %s OR m.meta_value LIKE %s)",
            $post_type,
            $meta_key,
            '%'.$wpdb->esc_like('"'.$id.'"').'%',
            '%'.$wpdb->esc_like('i:'.$id.';').'%'
        );

    }

    // wpdb::get_col() always returns a list, so neither the cast nor array_values() changes it.
    // @pest-mutate-ignore: RemoveArrayCast, UnwrapArrayValues
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is the result of prepare() in either branch above.
    return array_values(array_map(uamswp_fad_int(...), (array) $wpdb->get_col($sql)));

}

/**
 * Remove an ID from one linked field of one post.
 *
 * Reads the stored IDs unformatted, and writes only when the ID is in the field.
 *
 * @return bool Whether the field was changed.
 */
function uamswp_delete_cleanup_unlink(int $linked_post_id, string $field, string $shape, int $id): bool
{

    // Without ACF there are no fields to read or write. ACF defines both functions or neither, so either test gives
    // the same answer.
    // @pest-mutate-ignore: BooleanOrToBooleanAnd
    if (! function_exists('get_field') || ! function_exists('update_field')) {

        // Both functions always exist in the Unit suite, so this return is never reached there.
        // @pest-mutate-ignore: FalseToTrue
        return false;

    }

    $stored = uamswp_delete_cleanup_ids(get_field($field, $linked_post_id, false));

    if (! in_array($id, $stored, true)) {

        return false;

    }

    update_field($field, $shape === 'single' ? '' : array_values(array_diff($stored, [$id])), $linked_post_id);

    return true;

}

/**
 * Write a cleanup failure to the PHP error log.
 */
function uamswp_delete_cleanup_log(string $message): void
{

    error_log('UAMSWP Find-a-Doc: '.$message);

}

/**
 * Before a provider or location is deleted for good, remove it from everything linked to it.
 *
 * A failure on one linked record is logged and the rest still run: the delete must not be
 * blocked by a cleanup, and what is left behind is what the cleanup screen (#838) finds.
 *
 * @param  int|string  $post_id
 */
function uamswp_delete_cleanup_before_delete($post_id): void
{

    $map = uamswp_delete_cleanup_map();
    // For an ID that is not a number either default fails the string test below.
    // @pest-mutate-ignore: FalseToTrue
    $post_type = is_numeric($post_id) ? get_post_type((int) $post_id) : false;

    if (! is_string($post_type) || ! isset($map[$post_type])) {

        return;

    }

    $id = (int) $post_id;
    $targets = [];

    foreach ($map[$post_type]['meta'] as $linked_type => $fields) {

        foreach ($fields as [$field, $shape]) {

            foreach (uamswp_delete_cleanup_meta_post_ids($linked_type, $field, $shape, $id) as $linked_id) {

                $targets[] = [$linked_id, $field, $shape];

            }

        }

    }

    foreach ($targets as [$linked_id, $field, $shape]) {

        try {

            uamswp_delete_cleanup_unlink($linked_id, $field, $shape, $id);

        } catch (Throwable $throwable) {

            uamswp_delete_cleanup_log(sprintf('could not remove deleted %s %d from %s on post %d: %s', $post_type, $id, $field, $linked_id, $throwable->getMessage()));

        }

    }

}

/**
 * Register the delete hook.
 *
 * `before_delete_post` runs only for a permanent delete, from every route: the list screen,
 * the edit screen, `wp_delete_post( $id, true )` and the scheduled emptying of the trash.
 */
function uamswp_delete_cleanup_register(): void
{

    add_action('before_delete_post', 'uamswp_delete_cleanup_before_delete');

}

// The Unit suite's bootstrap loads this file before any test runs, so no Unit test is credited with this call. Under
// WordPress, tests/Integration/DeleteLinksTest.php fails without it, since the delete hook is then never added.
// @pest-mutate-ignore: RemoveFunctionCall
uamswp_delete_cleanup_register();
