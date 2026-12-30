<?php

declare(strict_types=1);

/**
 * End the request, printing a message first when one is given.
 *
 * Every `exit` the plugin makes in a request handler or a template goes through here, so the Unit suite can replace
 * it: a test that reaches it fails instead of ending the test process (UAMS-Web/UAMSWP-Find-a-Doc#1416). The
 * file-load guards (`defined('ABSPATH') || exit;`) stay as they are, since they run before any test.
 *
 * The function never returns, but its native return type is `void`: a native `never` makes PHP refuse the
 * replaced function the tests install, which does return. The `never` in the docblock tells static analysis that
 * the request ends here.
 *
 * @param  string  $message  Printed before the request ends, as `exit($message)` prints it.
 * @return never
 */
// The default is only read by an `exit` with no message, which ends the process; ExitFunctionTest runs it in a subprocess that coverage cannot see.
// @pest-mutate-ignore: EmptyStringToNotEmpty
function uamswp_fad_exit(string $message = ''): void
{
    // Each caller passes fixed text of its own, never a value from the request.
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit($message);
}

// Partition / Split Col function
if (
    // This guard runs when tests/bootstrap.php loads the file, before any test starts, so coverage never credits it.
    // @pest-mutate-ignore: RemoveNot
    ! function_exists('partition')
) {
    /**
     * @param  array<mixed>  $list
     * @param  int  $p
     * @return mixed[][]
     */
    function partition($list, $p): array
    {
        $listlen = count($list);
        $partlen = (int) floor($listlen / $p);
        $partrem = $listlen % $p;
        $partition = [];
        $mark = 0;
        // Counting down instead of up never ends the loop, so a test cannot observe it: the harness can only report a timeout.
        // @pest-mutate-ignore: PostIncrementToPostDecrement
        for ($px = 0; $px < $p; $px++) {
            $incr = ($px < $partrem) ? $partlen + 1 : $partlen;
            $partition[$px] = array_slice(uamswp_fad_arr($list), $mark, $incr);
            $mark += $incr;
        }

        return $partition;
    }
}

/**
 * Return anchor link for a single breadcrumb.
 *
 * @param  string  $url  URL for href attribute.
 * @param  string  $content  Linked content.
 * @param  bool|string  $sep  Optional. Separator. Default is empty string.
 * @return string HTML markup for anchor link and optional separator.
 */
// function uamswp_get_breadcrumb_link( $url, $content, $sep = '' ) {
//   $itemprop_item = genesis_html5() ? ' itemprop="item"' : '';
//   $itemprop_name = genesis_html5() ? ' itemprop="name"' : '';
//   $link = sprintf(
//     '<a href="%s"%s><span%s>%s</span></a>',
//     esc_attr( $url ),
//     $itemprop_item,
//     $itemprop_name,
//     $content
//   );
//   if ( genesis_html5() ) {
//     $link = sprintf(
//       '<span %s>',
//       genesis_attr( 'breadcrumb-link-wrap' )
//     ) . $link . '</span>';
//   }
//   if ( $sep ) {
//     $link .= $sep;
//   }
//   return $link;
// }
/**
 * Filter the Genesis CPT breadcrumb.
 *
 * @since 2.5.0
 *
 * @param  string  $crumb  HTML markup for the CPT breadcrumb.
 * @param  array  $args  Arguments used to generate the breadcrumbs. Documented in Genesis_Breadcrumbs::get_output().
 */
// function uamswp_cpt_breadcrumb( $crumb, $args ) {
//     global $wp_query;
//     if ( !is_singular( 'expertise' ) ) {
//       return $crumb;
//     }
//     $post = $wp_query->get_queried_object();
//     $crumb = $crumb = '<a href="'. get_post_type_archive_link( 'expertise' ) .'">'. get_post_type_object( 'expertise' )->labels->name .'</a>' . $args['sep'];
//     // If this is a top level Page, it's simple to output the breadcrumb.
//     if ( ! $post->post_parent ) {
//       $crumb .= get_the_title();
//     } else {
//       // Get the IDs of all parents and ancestors in an array.
//       $ancestors = get_post_ancestors( $post->ID );
//       // Add ancestor breacrumb links to $crumbs array
//       // get_breadcrumb_link() https://gist.github.com/natenault/af861546ab8a3468d12a09e89437ed54
//       $crumbs = array();
//       foreach ( $ancestors as $ancestor ) {
//         array_unshift(
//           $crumbs,
//           uamswp_get_breadcrumb_link( get_permalink( $ancestor ), get_the_title( $ancestor ) )
//         );
//       }
//       // Add the current page title.
//       $crumbs[] = get_the_title( $post->ID );
//       $crumb .= implode( $args['sep'], $crumbs );
//     }
//     return $crumb;
//   }
// add_filter( 'genesis_cpt_crumb', 'uamswp_cpt_breadcrumb', 10, 2 );
/**
 * The posts of one type whose relationship field lists any of the values.
 *
 * Used by the Providers and Locations blocks to filter by location and by area of expertise. ACF
 * stores a relationship as a serialized list of ID strings (`a:2:{i:0;s:3:"123";i:1;s:2:"45";}`), so
 * each value is matched in quotes, which cannot hit a longer number; the `i:123;` form is not matched
 * because it is also how every list writes its own index keys. A field holding one ID is matched
 * exactly. Posts in every status are returned.
 *
 * @param  string  $post_type  The post type whose field is read: `provider` or `location`.
 * @param  string  $field_name  The meta key.
 * @param  array<mixed>  $query_values  The IDs to look for; empty and non-scalar values are skipped.
 * @return array<string> The matching post IDs, ascending.
 */
function uamswp_fad_relationship_meta_query($post_type, $field_name, $query_values): array
{
    /** @var wpdb $wpdb */
    global $wpdb;

    $matches = [];
    $args = [$post_type, $field_name];

    foreach ($query_values as $value) {
        $value = uamswp_fad_str($value);

        if ($value === '') {
            continue;
        }

        $matches[] = 'm.meta_value LIKE %s OR m.meta_value = %s';
        $args[] = '%'.$wpdb->esc_like('"'.$value.'"').'%';
        $args[] = $value;
    }

    if ($post_type === '' || $matches === []) {
        return [];
    }

    // The number of placeholders follows the number of values, and $args holds one value for each of them.
    // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $matches holds only the fixed text of placeholders, built above.
    $sql = $wpdb->prepare(
        "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type = %s AND m.meta_key = %s AND (".implode(' OR ', $matches).') ORDER BY p.ID ASC',
        ...$args
    );
    // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is the result of prepare() above.
    return array_map(uamswp_fad_str(...), (array) $wpdb->get_col($sql));
}

/**
 * The IDs of a list returned by `get_posts()` or `get_terms()` with `fields` set to an ID field.
 *
 * Those functions are typed as returning objects or IDs whichever `fields` says, so a caller that
 * only wants integers passes the result through here instead of casting each item.
 *
 * @param  array<int|string|WP_Post|WP_Term>  $items  The posts, terms or IDs to read.
 * @return list<int>
 */
function uamswp_fad_ids(array $items): array
{
    $ids = [];

    foreach ($items as $item) {
        if ($item instanceof WP_Post) {
            $ids[] = $item->ID;
        } elseif ($item instanceof WP_Term) {
            $ids[] = $item->term_id;
        } else {
            $ids[] = (int) $item;
        }
    }

    return $ids;
}

/**
 * The posts a query found, as post objects.
 *
 * `WP_Query::$posts` is typed as post objects or IDs because `fields` can ask for IDs. A caller
 * that reads post properties passes the query through here, which keeps the objects.
 *
 * @return list<WP_Post>
 */
function uamswp_fad_query_posts(WP_Query $query): array
{
    return array_values(array_filter($query->posts, static fn ($post): bool => $post instanceof WP_Post));
}

/**
 * The post type of a post ID that ACF or WordPress may pass as a non-ID.
 *
 * ACF hands `'options'`, `'term_5'` and `'user_3'` to the same hooks as a post ID; none of those is a post.
 */
function uamswp_fad_post_type_of(mixed $id): string|false
{
    return is_numeric($id) ? get_post_type((int) $id) : false;
}

/**
 * The name of a term that ACF or WordPress may hand over as an ID, a numeric string or nothing.
 *
 * `get_term()` returns a term, an error or null, and a template that reads `->name` straight off the result
 * reads a property of an error or of null whenever the ID is stale or empty. This gives an empty string then.
 *
 * @param  mixed  $term_id  The term ID, as ACF returns it.
 * @param  string  $taxonomy  The taxonomy the term belongs to.
 */
function uamswp_fad_term_name(mixed $term_id, string $taxonomy): string
{
    $term = get_term(uamswp_fad_int($term_id), $taxonomy);

    return (is_object($term) && ! is_wp_error($term)) ? uamswp_fad_str($term->name) : '';
}

/**
 * The slug of a term that ACF or WordPress may hand over as an ID, a numeric string or nothing.
 *
 * `get_term_by()` returns a term, an error or `false`, and reading `->slug` off the result reads a property
 * of `false` whenever the ID is stale or empty. This gives an empty string then.
 *
 * @param  mixed  $term_id  The term ID, as ACF returns it.
 * @param  string  $taxonomy  The taxonomy the term belongs to.
 */
function uamswp_fad_term_slug(mixed $term_id, string $taxonomy): string
{
    $term = get_term_by('ID', uamswp_fad_int($term_id), $taxonomy);

    return (is_object($term) && ! is_wp_error($term)) ? uamswp_fad_str($term->slug) : '';
}

/**
 * A property of an object that ACF or Meta Box may hand over, as a string.
 *
 * A term field holds a term object, an ID or nothing, and a template that reads `->name` off it reads a property
 * of a non-object whenever the field is empty. This gives an empty string then, or when the object lacks the property.
 *
 * @param  mixed  $value  The field value.
 * @param  string  $property  The property to read.
 */
function uamswp_fad_object_str(mixed $value, string $property): string
{
    return is_object($value) ? uamswp_fad_str(get_object_vars($value)[$property] ?? null) : '';
}

/**
 * A stored Press Ganey review payload, as the object the provider templates read.
 *
 * The sync stores the decoded response as an array, and an earlier version stored an object or
 * the JSON text. An object comes back as it is, an array or the JSON text of an object is
 * converted to an object (lists stay arrays), and anything else, including an empty value,
 * gives null.
 */
function uamswp_fad_pg_payload(mixed $stored): ?object
{
    if (is_object($stored)) {
        return $stored;
    }

    if (is_string($stored)) {
        $stored = json_decode($stored);

        return is_object($stored) ? $stored : null;
    }

    if (is_array($stored) && $stored !== []) {
        $decoded = json_decode((string) wp_json_encode($stored));

        return is_object($decoded) ? $decoded : null;
    }

    return null;
}

/**
 * A value read from post meta, an ACF field, a request or an option, as an array.
 *
 * An array comes back as it is; anything else gives an empty array.
 *
 * @return array<mixed>
 */
function uamswp_fad_arr(mixed $value): array
{
    return is_array($value) ? $value : [];
}

/**
 * A value read from post meta, an ACF field, a request or an option, as an array keyed by string.
 *
 * An array comes back with its keys read as strings; anything else gives an empty array.
 *
 * @return array<string, mixed>
 */
function uamswp_fad_assoc(mixed $value): array
{
    $out = [];
    foreach (uamswp_fad_arr($value) as $key => $item) {
        // PHP turns a numeric string key back into an integer, so the cast changes nothing.
        // @pest-mutate-ignore: RemoveStringCast
        $out[(string) $key] = $item;
    }

    return $out;
}

/**
 * One submitted ACF field value, read from `$_POST['acf']` by its field key.
 */
function uamswp_fad_posted(string $key): mixed
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted. They are read as ACF posted them, slashes included, because a value written back through uamswp_fad_post_set() has its slashes removed by ACF's own save.
    $acf = uamswp_fad_arr($_POST['acf'] ?? null);
    // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    return $acf[$key] ?? null;
}

/**
 * Whether the submitted ACF values carry a field key.
 */
function uamswp_fad_posted_has(string $key): bool
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted. They are read as ACF posted them, slashes included, because a value written back through uamswp_fad_post_set() has its slashes removed by ACF's own save.
    return array_key_exists($key, uamswp_fad_arr($_POST['acf'] ?? null));
    // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
}

/**
 * Set one submitted ACF field value in `$_POST['acf']` by its field key.
 */
function uamswp_fad_post_set(string $key, mixed $value): void
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- ACF verifies its nonce before it validates or saves a submission, and this reads the fields ACF posted. They are read as ACF posted them, slashes included, because a value written back through uamswp_fad_post_set() has its slashes removed by ACF's own save.
    $acf = uamswp_fad_arr($_POST['acf'] ?? null);
    // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $acf[$key] = $value;
    $_POST['acf'] = $acf;
}

/**
 * A value read from post meta, an ACF field, a request or an option, as a string.
 *
 * Scalars and null convert as a `(string)` cast does; an array or an object, which a cast would
 * turn into a notice and the text "Array", gives an empty string.
 */
function uamswp_fad_str(mixed $value): string
{
    return is_scalar($value) ? (string) $value : '';
}

/**
 * The first name in the provider's podcast guest name field, which may hold several names separated by
 * semicolons. The player filters on one guest, so only this one goes to it. A comma belongs to a name.
 *
 * @param  mixed  $names  The stored value of `physician_podcast_name`.
 * @return string The first name, or an empty string when the field holds none.
 */
function uamswp_fad_first_podcast_name(mixed $names): string
{
    foreach (explode(';', uamswp_fad_str($names)) as $name) {
        $name = trim($name);

        if ($name !== '') {
            return $name;
        }
    }

    return '';
}

/**
 * Whether a provider is a resident: "Is the Provider a Trainee?" is Resident.
 *
 * Every reader that treats a provider as a resident calls this rather than reading the field.
 *
 * @param  mixed  $post_id  Provider post ID, or false for the current post.
 */
function uamswp_provider_is_resident(mixed $post_id = false): bool
{
    return get_field('physician_trainee_type', $post_id) === 'resident';
}

/**
 * A value read from post meta, an ACF field, a request or an option, as an integer.
 *
 * Scalars and null convert as an `(int)` cast does; an array or an object gives 0.
 */
function uamswp_fad_int(mixed $value): int
{
    return is_scalar($value) ? (int) $value : 0;
}

/**
 * A value read from post meta, an ACF field, a request or an option, as a float.
 *
 * Scalars and null convert as a `(float)` cast does; an array or an object gives 0.0.
 */
function uamswp_fad_float(mixed $value): float
{
    return is_scalar($value) ? (float) $value : 0.0;
}

/**
 * One request value as text: with the slashes WordPress added removed, stripped of tags and extra whitespace, and empty
 * when it is absent or not a scalar.
 *
 * The caller passes the whole request array (`$_GET`, `$_POST`, `$_COOKIE`) and a key, so the value is read and cleaned
 * in this one place. WordPress adds slashes to all three arrays, so a value with a quote reaches the handler escaped
 * until `wp_unslash()` removes them here.
 *
 * @param  array<mixed>  $source  A request array, such as `$_GET`.
 * @param  string  $key  The key to read.
 */
function uamswp_fad_request_text(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    // The cast is for wp_unslash()'s declared type; sanitize_text_field() casts a scalar to a string itself, so removing it changes nothing.
    // @pest-mutate-ignore: RemoveStringCast
    return is_scalar($value) ? sanitize_text_field(wp_unslash((string) $value)) : '';
}

/**
 * One request value as a non-negative integer: 0 when it is absent, not a scalar or not a number.
 *
 * @param  array<mixed>  $source  A request array, such as `$_GET`.
 * @param  string  $key  The key to read.
 */
function uamswp_fad_request_int(array $source, string $key): int
{
    return absint(uamswp_fad_request_text($source, $key));
}

/**
 * Rich text an editor wrote, kept to the markup a post may hold plus an embedded frame.
 *
 * The post allowance drops `iframe`, and a published article embeds a video player in its text, so the frame and
 * the attributes a video embed uses are allowed here too.
 *
 * @param  mixed  $html  The rich text from an ACF field.
 */
function uamswp_fad_rich_text(mixed $html): string
{
    /** @var array<string, array<string, bool>> $allowed */
    $allowed = wp_kses_allowed_html('post');
    $allowed['iframe'] = [
        'src' => true,
        'title' => true,
        'width' => true,
        'height' => true,
        'frameborder' => true,
        'allow' => true,
        'allowfullscreen' => true,
        'loading' => true,
        'referrerpolicy' => true,
        'class' => true,
        'style' => true,
    ];

    return wp_kses(uamswp_fad_str($html), $allowed);
}

/**
 * The heading of a page's jump links section: the Jump Links Title setting, or "Contents" when that is blank.
 */
function uamswp_fad_jump_links_title(): string
{
    $title = trim(uamswp_fad_str(get_field('fad_jump_links_title', 'option')));

    return $title === '' ? 'Contents' : $title;
}

// The functions split out of this file load with it, so every caller of the original still finds them.
// The tests include this file before coverage starts, so no test covers these two lines; the loader tests check that both files load.
// @pest-mutate-ignore: ConcatRemoveLeft,ConcatRemoveRight,ConcatSwitchSides
require_once __DIR__.'/class.fad-date-functions.php';
// @pest-mutate-ignore: ConcatRemoveLeft,ConcatRemoveRight,ConcatSwitchSides
require_once __DIR__.'/class.fad-provider-text-helpers.php';
