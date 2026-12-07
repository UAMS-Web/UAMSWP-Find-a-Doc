<?php

/**
 * Unit tests for the delete cleanup: what a permanent delete removes, and what it leaves alone.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Unit;

use UamswpFindADoc\Tests\Support\UnitTestCase;

use function Brain\Monkey\Actions\expectAdded;
use function Brain\Monkey\Functions\expect;
use function Brain\Monkey\Functions\when;

final class DeleteCleanupTest extends UnitTestCase
{
    private object $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = new class
        {
            public $prefix = 'wp_';

            public $posts = 'wp_posts';

            public $postmeta = 'wp_postmeta';

            /** @var array<int, string> */
            public $queries = [];

            /** @var array<int, mixed> */
            public $col = [];

            public function esc_like($text): string
            {
                // wpdb documents the text as a string, so the stand-in holds the caller to that contract. The real
                // method would coerce a number, so a call that breaks the contract fails here and not in production.
                if (! is_string($text)) {
                    throw new \TypeError('esc_like() got '.get_debug_type($text));
                }

                return addcslashes($text, '_%\\');
            }

            public function prepare($sql, ...$args)
            {
                foreach ($args as $arg) {
                    $sql = preg_replace('/%[sd]/', is_int($arg) ? (string) $arg : "'".$arg."'", $sql, 1);
                }

                return $sql;
            }

            public function get_col($sql)
            {
                $this->queries[] = $sql;

                return $this->col;
            }
        };

        $GLOBALS['wpdb'] = $this->db;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['wpdb']);

        parent::tearDown();
    }

    /**
     * @param  array<string, array<int, int>>  $meta  Linked post IDs by meta key.
     */
    private function links(array $meta): void
    {
        when('uamswp_delete_cleanup_meta_post_ids')->alias(fn (string $type, string $key): array => $meta[$key] ?? []);
    }

    public function test_the_hook_fires_on_a_permanent_delete_and_never_on_the_trash(): void
    {
        expectAdded('before_delete_post')->once()->with('uamswp_delete_cleanup_before_delete');
        expectAdded('deleted_post')->never();
        expectAdded('wp_trash_post')->never();
        expectAdded('trashed_post')->never();
        expectAdded('transition_post_status')->never();

        uamswp_delete_cleanup_register();
    }

    public function test_a_deleted_provider_leaves_the_lists_that_named_it(): void
    {
        when('get_post_type')->justReturn('provider');
        $this->links(['condition_physicians' => [10, 11]]);
        when('get_field')->alias(fn (string $field, int $post_id) => $post_id === 10 ? ['5', '12', '7'] : ['5', '7']);
        expect('update_field')->once()->with('condition_physicians', [5, 7], 10);

        uamswp_delete_cleanup_before_delete(12);
    }

    public function test_a_deleted_provider_is_cleared_from_a_single_post_object_field(): void
    {
        when('get_post_type')->justReturn('provider');
        $this->links(['clinical_resource_spotlight_provider' => [20]]);
        when('get_field')->justReturn('12');
        expect('update_field')->once()->with('clinical_resource_spotlight_provider', '', 20);

        uamswp_delete_cleanup_before_delete(12);
    }

    public function test_a_deleted_location_leaves_the_provider_lists_kept_in_post_meta(): void
    {
        when('get_post_type')->justReturn('location');

        $lookups = [];
        when('uamswp_delete_cleanup_meta_post_ids')->alias(function (string $type, string $key, string $shape, int $id) use (&$lookups): array {
            $lookups[] = [$type, $key, $shape, $id];

            return $key === 'physician_locations' ? [30] : [];
        });
        when('get_field')->justReturn(['12', '40']);
        expect('update_field')->once()->with('physician_locations', [40], 30);

        uamswp_delete_cleanup_before_delete(12);

        $this->assertContains(['provider', 'physician_locations', 'list', 12], $lookups);
    }

    public function test_a_deleted_provider_leaves_the_location_lists_kept_in_post_meta(): void
    {
        when('get_post_type')->justReturn('provider');

        $lookups = [];
        when('uamswp_delete_cleanup_meta_post_ids')->alias(function (string $type, string $key, string $shape, int $id) use (&$lookups): array {
            $lookups[] = [$type, $key, $shape, $id];

            return $key === 'physician_locations' ? [40] : [];
        });
        when('get_field')->justReturn(['12', '30']);
        expect('update_field')->once()->with('physician_locations', [30], 40);

        uamswp_delete_cleanup_before_delete(12);

        $this->assertContains(['location', 'physician_locations', 'list', 12], $lookups);
    }

    public function test_a_post_type_that_is_not_a_provider_or_location_touches_nothing(): void
    {
        when('get_post_type')->justReturn('condition');
        expect('uamswp_delete_cleanup_meta_post_ids')->never();
        expect('update_field')->never();

        uamswp_delete_cleanup_before_delete(12);

        $this->assertSame([], $this->db->queries);
    }

    public function test_a_record_that_nothing_links_to_completes_without_a_write(): void
    {
        when('get_post_type')->justReturn('provider');
        $this->links([]);
        expect('update_field')->never();
        expect('uamswp_delete_cleanup_log')->never();

        uamswp_delete_cleanup_before_delete(12);
    }

    public function test_a_field_that_no_longer_holds_the_id_is_not_rewritten(): void
    {
        when('get_post_type')->justReturn('provider');
        $this->links(['condition_physicians' => [10]]);
        when('get_field')->justReturn(['5', '7']);
        expect('update_field')->never();

        uamswp_delete_cleanup_before_delete(12);
    }

    public function test_one_failing_record_is_logged_and_the_others_are_still_cleaned(): void
    {
        when('get_post_type')->justReturn('provider');
        $this->links(['condition_physicians' => [10, 11]]);
        when('get_field')->justReturn(['12', '7']);
        when('update_field')->alias(function (string $field, $value, int $post_id) {
            if ($post_id === 10) {
                throw new \RuntimeException('write failed');
            }

            return true;
        });
        expect('uamswp_delete_cleanup_log')->once()->with(\Mockery::pattern('/post 10: write failed/'));

        uamswp_delete_cleanup_before_delete(12);

        $this->assertTrue(true);
    }

    public function test_the_meta_query_matches_a_quoted_or_terminated_id_and_never_a_longer_number(): void
    {
        $this->db->col = ['10', '11'];

        $ids = uamswp_delete_cleanup_meta_post_ids('condition', 'condition_physicians', 'list', 12);

        $this->assertSame([10, 11], $ids);
        $this->assertStringContainsString("LIKE '%\"12\"%'", $this->db->queries[0]);
        $this->assertStringContainsString("LIKE '%i:12;%'", $this->db->queries[0]);
        $this->assertStringContainsString("meta_key = 'condition_physicians'", $this->db->queries[0]);
    }

    public function test_a_single_field_is_matched_exactly(): void
    {
        $this->db->col = ['20'];

        uamswp_delete_cleanup_meta_post_ids('clinical-resource', 'clinical_resource_spotlight_provider', 'single', 12);

        $this->assertStringContainsString("meta_value = '12'", $this->db->queries[0]);
        $this->assertStringNotContainsString('LIKE', $this->db->queries[0]);
    }

    public function test_ids_are_read_from_strings_integers_objects_and_empties(): void
    {
        $this->assertSame([5, 7], uamswp_delete_cleanup_ids(['5', 7, 'x', 0, -3]));
        $this->assertSame([9], uamswp_delete_cleanup_ids([(object) ['ID' => 9]]));
        $this->assertSame([12], uamswp_delete_cleanup_ids('12'));
        $this->assertSame([], uamswp_delete_cleanup_ids(''));
        $this->assertSame([], uamswp_delete_cleanup_ids(false));
        $this->assertSame([], uamswp_delete_cleanup_ids(null));
    }

    public function test_the_map_says_where_each_deletable_type_is_linked_from(): void
    {
        $this->assertSame([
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
        ], uamswp_delete_cleanup_map());
    }

    public function test_ids_skip_an_object_with_no_id_a_fraction_and_keep_one(): void
    {
        $this->assertSame([1], uamswp_delete_cleanup_ids([(object) ['name' => 'x'], '0.5', 1, true]));
    }

    public function test_unlinking_reads_the_stored_ids_unformatted_and_says_whether_it_wrote(): void
    {
        expect('get_field')->twice()->with('condition_physicians', 10, false)->andReturn(['5', '12'], ['5']);
        expect('update_field')->once()->with('condition_physicians', [5], 10);

        $this->assertTrue(uamswp_delete_cleanup_unlink(10, 'condition_physicians', 'list', 12));
        $this->assertFalse(uamswp_delete_cleanup_unlink(10, 'condition_physicians', 'list', 12));
    }

    public function test_an_id_given_as_a_string_is_cleaned_up_as_the_number(): void
    {
        $asked = [];
        when('get_post_type')->alias(static function ($id) use (&$asked): string {
            $asked[] = $id;

            return 'provider';
        });
        $this->links(['condition_physicians' => [10]]);
        when('get_field')->justReturn(['12', '7']);
        expect('update_field')->once()->with('condition_physicians', [7], 10);

        uamswp_delete_cleanup_before_delete('12');

        $this->assertSame([12], $asked);
    }

    public function test_a_failure_is_written_to_the_php_error_log_with_the_plugin_name(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'delete-cleanup-log');
        $previous = ini_set('error_log', $file);

        try {
            uamswp_delete_cleanup_log('could not remove');
            $logged = (string) file_get_contents($file);
        } finally {
            ini_set('error_log', (string) $previous);
            unlink($file);
        }

        // PHP ends each line it writes to an error log file with the platform's line ending.
        $this->assertStringEndsWith('UAMSWP Find-a-Doc: could not remove'.PHP_EOL, $logged);
    }
}
