<?php

/**
 * The dead link cleanup: the dry run, the removal, the undo, and who may start them.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Integration;

use UamswpFindADoc\Tests\Support\IntegrationTestCase;
use WPDieException;

require_once __DIR__.'/../Support/acf-post-meta.php';

/**
 * Dead IDs are numbers no post has. Every link field, a provider's or location's
 * `physician_locations` included, is stored as post meta in ACF's shape (see
 * tests/Support/acf-post-meta.php).
 */
final class DeadLinkCleanupTest extends IntegrationTestCase
{
    private const DEAD = 8000001;

    private const DEAD_TWO = 8000002;

    public function set_up(): void
    {
        parent::set_up();

        delete_option(UAMSWP_DEAD_LINKS_RUN_OPTION);
        delete_option(UAMSWP_DEAD_LINKS_ROWS_OPTION);
    }

    public function test_the_dry_run_lists_every_dead_id_stores_the_run_and_changes_nothing(): void
    {
        $world = $this->world();

        $run = uamswp_dead_links_scan();

        $this->assertSame(UAMSWP_DEAD_LINKS_FORMAT, $run['format']);
        $this->assertSame('scanned', $run['status']);
        $this->assertSame(4, $run['counts']['links'], 'Two on the condition, one on the treatment, one on the location.');
        $this->assertSame(3, $run['counts']['records']);
        $this->assertSame(2, $run['counts']['dead_ids'], 'The same deleted ID is listed on three records.');
        $this->assertSame(['link'], array_values(array_unique(array_column($run['items'], 'kind'))));
        $this->assertSame($run, uamswp_dead_links_run());
        $this->assertSame([], get_option(UAMSWP_DEAD_LINKS_ROWS_OPTION), 'The storage backup starts empty.');

        $this->assertSame([(string) $world['provider'], (string) self::DEAD, (string) self::DEAD_TWO], get_field('condition_physicians', $world['condition']));
        $this->assertSame([(string) $world['provider'], (string) self::DEAD], get_field('physician_locations', $world['location']));
    }

    public function test_the_removal_takes_only_dead_ids_and_a_second_dry_run_finds_none(): void
    {
        $world = $this->world();

        $run = uamswp_dead_links_apply_step(uamswp_dead_links_scan());

        $this->assertSame('applied', $run['status']);
        $this->assertSame([$world['provider']], $this->ids(get_field('condition_physicians', $world['condition'])));
        $this->assertSame([], $this->ids(get_field('treatment_procedure_locations', $world['treatment'])));
        $this->assertSame([$world['provider']], $this->ids(get_field('physician_locations', $world['location'])));

        $again = uamswp_dead_links_scan(false);
        $this->assertSame(0, $again['counts']['links']);
    }

    public function test_a_providers_locations_are_read_and_cleaned_in_post_meta(): void
    {
        $location = self::factory()->post->create(['post_type' => 'location']);
        $provider = self::factory()->post->create(['post_type' => 'provider']);
        update_field('physician_locations', [self::DEAD, $location], $provider);

        $run = uamswp_dead_links_scan();

        $this->assertSame([['kind' => 'link', 'post' => $provider, 'field' => 'physician_locations', 'shape' => 'list', 'dead' => [self::DEAD], 'state' => 'pending']], $run['items']);

        $run = uamswp_dead_links_apply_step($run);

        $this->assertSame([$location], $this->ids(get_field('physician_locations', $provider)));

        uamswp_dead_links_undo_step($run);

        $this->assertSame([self::DEAD, $location], $this->ids(get_field('physician_locations', $provider)));
    }

    public function test_the_removal_runs_in_batches(): void
    {
        $world = $this->world();

        $run = uamswp_dead_links_scan();
        $steps = 0;

        while ($run['status'] !== 'applied') {
            $run = uamswp_dead_links_apply_step($run, 1);
            $steps++;
        }

        $this->assertSame(count($run['items']), $steps);
        $this->assertSame([$world['provider']], $this->ids(get_field('condition_physicians', $world['condition'])));
    }

    public function test_an_id_that_is_back_by_the_removal_is_left_alone(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_scan();

        // The post a dead ID names is created after the dry run.
        wp_insert_post(['import_id' => self::DEAD, 'post_type' => 'provider', 'post_status' => 'publish', 'post_title' => 'Back']);

        $run = uamswp_dead_links_apply_step($run);

        $this->assertSame([$world['provider'], self::DEAD], array_map(intval(...), (array) get_field('condition_physicians', $world['condition'])), 'Only the ID that is still missing is removed.');
        $this->assertContains('skipped', array_column($run['items'], 'state'));
    }

    public function test_the_undo_puts_back_the_ids(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_apply_step(uamswp_dead_links_scan());

        $run = uamswp_dead_links_undo_step($run);

        $this->assertSame('undone', $run['status']);
        $this->assertSame([$world['provider'], self::DEAD, self::DEAD_TWO], array_map(intval(...), (array) get_field('condition_physicians', $world['condition'])));
        $this->assertSame([self::DEAD], array_map(intval(...), (array) get_field('treatment_procedure_locations', $world['treatment'])));
        $this->assertSame([$world['provider'], self::DEAD], array_map(intval(...), (array) get_field('physician_locations', $world['location'])));
    }

    public function test_the_undo_leaves_a_field_edited_since_the_removal(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_apply_step(uamswp_dead_links_scan());

        $other = self::factory()->post->create(['post_type' => 'provider']);
        update_field('condition_physicians', [$world['provider'], $other], $world['condition']);

        $run = uamswp_dead_links_undo_step($run);

        $this->assertSame([(string) $world['provider'], (string) $other], get_field('condition_physicians', $world['condition']), 'The later edit is kept.');
        $this->assertContains('kept', array_column($run['items'], 'state'));
    }

    public function test_the_undo_restores_a_renumbered_list_exactly(): void
    {
        $world = $this->world();

        // A list stored with 1-based keys and a blank entry.
        update_post_meta($world['condition'], 'condition_physicians', [1 => (string) $world['provider'], 2 => (string) self::DEAD, 3 => '']);

        $before = $this->storage();
        $run = uamswp_dead_links_apply_step(uamswp_dead_links_scan());

        $this->assertNotSame($before, $this->storage(), 'The removal changed the stored values.');

        $run = uamswp_dead_links_undo_step($run);

        $this->assertSame('undone', $run['status']);
        $this->assertSame($before, $this->storage());
    }

    public function test_only_an_administrator_may_start_a_step(): void
    {
        $this->world();
        wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));

        $handlers = [
            'uamswp_dead_links_scan' => 'uamswp_dead_links_handle_scan',
            'uamswp_dead_links_apply' => 'uamswp_dead_links_handle_apply',
            'uamswp_dead_links_undo' => 'uamswp_dead_links_handle_undo',
        ];

        foreach ($handlers as $action => $handler) {
            // A valid nonce, so only the capability check can refuse the step.
            $_REQUEST['_wpnonce'] = wp_create_nonce($action);

            try {
                $handler();
                $this->fail("{$handler} ran for a subscriber.");
            } catch (WPDieException) {
                $this->assertNull(uamswp_dead_links_run(), 'Nothing was stored.');
            }
        }

        unset($_REQUEST['_wpnonce']);
    }

    public function test_a_step_without_its_nonce_is_refused(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $this->expectException(WPDieException::class);

        uamswp_dead_links_handle_scan();
    }

    public function test_a_check_after_the_removal_keeps_the_undo(): void
    {
        $world = $this->world();
        uamswp_dead_links_apply_step(uamswp_dead_links_scan());

        $this->actAs('administrator');
        $_REQUEST['_wpnonce'] = wp_create_nonce('uamswp_dead_links_scan');

        $location = $this->redirectOf('uamswp_dead_links_handle_scan');

        $this->assertStringContainsString('notice=checked', $location);
        $this->assertSame('applied', uamswp_dead_links_run()['status'], 'The run is not replaced.');
        $this->assertSame(0, get_transient('uamswp_fad_dead_links_check')['links']);

        uamswp_dead_links_undo_step(uamswp_dead_links_run());

        $this->assertSame([$world['provider'], self::DEAD, self::DEAD_TWO], $this->ids(get_field('condition_physicians', $world['condition'])), 'The storage backup survived the check.');
    }

    public function test_a_step_that_ended_after_recording_its_items_finishes_without_losing_the_undo(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_apply_step(uamswp_dead_links_scan());

        // As if the request died after the fields were written: the items are recorded but still pending, at the start.
        foreach ($run['items'] as $i => $item) {
            $run['items'][$i]['state'] = 'pending';
        }

        $run['cursor'] = 0;
        $run['status'] = 'applying';

        $run = uamswp_dead_links_apply_step($run);

        $this->assertSame(['done'], array_values(array_unique(array_column($run['items'], 'state'))), 'Written items are recognized as done, not skipped.');

        uamswp_dead_links_undo_step($run);

        $this->assertSame([$world['provider'], self::DEAD, self::DEAD_TWO], $this->ids(get_field('condition_physicians', $world['condition'])));
    }

    public function test_a_single_post_object_field_is_listed_cleared_and_restored(): void
    {
        $spotlight = self::factory()->post->create(['post_type' => 'clinical-resource']);
        update_field('clinical_resource_spotlight_provider', (string) self::DEAD, $spotlight);

        $run = uamswp_dead_links_scan();

        $this->assertSame(1, $run['counts']['links']);
        $this->assertSame('single', $run['items'][0]['shape']);

        $run = uamswp_dead_links_apply_step($run);

        $this->assertSame([], $this->ids(get_field('clinical_resource_spotlight_provider', $spotlight)));

        uamswp_dead_links_undo_step($run);

        $this->assertSame([self::DEAD], $this->ids(get_field('clinical_resource_spotlight_provider', $spotlight)));
    }

    public function test_nothing_is_written_when_the_backup_cannot_be_saved(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_scan();

        // The run record is refused: the option keeps its old value, as a write that failed would.
        add_filter('pre_update_option_'.UAMSWP_DEAD_LINKS_RUN_OPTION, static fn ($value, $old) => $old, 10, 2);

        $result = uamswp_dead_links_apply_step($run);

        $this->assertSame('failed', $result['status']);
        $this->assertSame([$world['provider'], self::DEAD, self::DEAD_TWO], $this->ids(get_field('condition_physicians', $world['condition'])));
    }

    public function test_a_step_is_refused_while_another_holds_the_lock(): void
    {
        $this->world();
        uamswp_dead_links_scan();
        $this->actAs('administrator');

        $this->assertTrue(uamswp_dead_links_lock());
        $this->assertFalse(uamswp_dead_links_lock(), 'A second step cannot take it.');

        $_REQUEST['_wpnonce'] = wp_create_nonce('uamswp_dead_links_apply');
        $_GET['run'] = (string) uamswp_dead_links_run()['scanned_at'];

        $this->assertStringContainsString('notice=busy', $this->redirectOf('uamswp_dead_links_handle_apply'));
        $this->assertSame('scanned', uamswp_dead_links_run()['status']);

        uamswp_dead_links_unlock();
        $this->assertTrue(uamswp_dead_links_lock());
        uamswp_dead_links_unlock();
    }

    public function test_a_step_from_an_earlier_dry_run_is_refused(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_scan();
        $this->actAs('administrator');

        $_REQUEST['_wpnonce'] = wp_create_nonce('uamswp_dead_links_apply');
        $_GET['run'] = (string) ($run['scanned_at'] - 60);

        $this->assertStringContainsString('notice=stale', $this->redirectOf('uamswp_dead_links_handle_apply'));
        $this->assertSame([$world['provider'], self::DEAD, self::DEAD_TWO], $this->ids(get_field('condition_physicians', $world['condition'])));
    }

    public function test_the_removal_through_its_handler_continues_until_the_list_is_done(): void
    {
        $world = $this->world();
        $run = uamswp_dead_links_scan();
        $this->actAs('administrator');

        $steps = 0;

        do {
            $_REQUEST['_wpnonce'] = wp_create_nonce('uamswp_dead_links_apply');
            $_GET['run'] = (string) $run['scanned_at'];
            $location = $this->redirectOf('uamswp_dead_links_handle_apply');
            $steps++;
        } while (str_contains($location, 'admin-post.php') && $steps < 50);

        $this->assertStringContainsString('notice=applied', $location);
        $this->assertSame('applied', uamswp_dead_links_run()['status']);
        $this->assertSame([$world['provider']], $this->ids(get_field('condition_physicians', $world['condition'])));
    }

    public function test_a_stored_run_of_the_wrong_shape_is_not_used(): void
    {
        update_option(UAMSWP_DEAD_LINKS_RUN_OPTION, ['status' => 'scanned']);

        $this->assertNull(uamswp_dead_links_run());

        update_option(UAMSWP_DEAD_LINKS_RUN_OPTION, 'garbage');

        $this->assertNull(uamswp_dead_links_run());
    }

    public function test_a_stored_run_of_an_earlier_format_is_not_used(): void
    {
        $this->world();
        $run = uamswp_dead_links_scan();

        $this->assertSame($run, uamswp_dead_links_run());

        $earlier = $run;
        unset($earlier['format']);
        update_option(UAMSWP_DEAD_LINKS_RUN_OPTION, $earlier);

        $this->assertNull(uamswp_dead_links_run(), 'A run with no format predates the move to post meta.');

        update_option(UAMSWP_DEAD_LINKS_RUN_OPTION, ['format' => 1] + $earlier);

        $this->assertNull(uamswp_dead_links_run());
    }

    public function test_the_screen_escapes_what_the_records_contain(): void
    {
        $condition = self::factory()->post->create(['post_type' => 'condition', 'post_title' => '<b>Bold</b>']);
        update_field('condition_physicians', [self::DEAD], $condition);
        uamswp_dead_links_scan();
        $this->actAs('administrator');

        ob_start();
        uamswp_dead_links_screen();
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Bold</b>', $html);
        $this->assertStringContainsString((string) self::DEAD, $html);
    }

    public function test_the_screen_is_refused_to_a_subscriber(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));

        $this->expectException(WPDieException::class);

        uamswp_dead_links_screen();
    }

    /**
     * A live provider, and a condition, a treatment and a location with dead IDs.
     *
     * @return array{provider: int, condition: int, treatment: int, location: int}
     */
    private function world(): array
    {
        $provider = self::factory()->post->create(['post_type' => 'provider']);
        $condition = self::factory()->post->create(['post_type' => 'condition']);
        $treatment = self::factory()->post->create(['post_type' => 'treatment']);
        $location = self::factory()->post->create(['post_type' => 'location']);

        update_field('condition_physicians', [$provider, self::DEAD, self::DEAD_TWO], $condition);
        update_field('treatment_procedure_locations', [self::DEAD], $treatment);
        update_field('physician_locations', [$provider, self::DEAD], $location);

        return ['provider' => $provider, 'condition' => $condition, 'treatment' => $treatment, 'location' => $location];
    }

    private function actAs(string $role): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => $role]));
    }

    /**
     * The address a handler redirects to. A filter on the redirect throws, so the handler's exit is never reached.
     */
    private function redirectOf(string $handler): string
    {
        $catch = static function (string $location): never {
            throw new RedirectCaught($location);
        };
        add_filter('wp_redirect', $catch);

        try {
            $handler();
        } catch (RedirectCaught $redirectCaught) {
            return $redirectCaught->getMessage();
        } finally {
            remove_filter('wp_redirect', $catch);
            unset($_REQUEST['_wpnonce'], $_GET['run']);
        }

        $this->fail("{$handler} did not redirect.");
    }

    /**
     * A stored link field as integers: ACF keeps the IDs as strings, and an emptied field as false.
     *
     * @return array<int, int>
     */
    private function ids(mixed $value): array
    {
        return array_map(intval(...), (array) ($value ?: []));
    }

    /**
     * Every stored value the link fields of the test world hold, exactly as the database keeps it.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function storage(): ?array
    {
        global $wpdb;

        return $wpdb->get_results("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('condition_physicians', 'treatment_procedure_locations', 'physician_locations') ORDER BY post_id, meta_key, meta_id", ARRAY_A);
    }
}

/**
 * Thrown by a redirect filter in place of the redirect.
 */
final class RedirectCaught extends \RuntimeException {}

// cspell:ignore uamswp
