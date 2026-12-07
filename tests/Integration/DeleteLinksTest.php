<?php

/**
 * Permanently deleting a provider or a location removes it from the records linked to it.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Integration;

use UamswpFindADoc\Tests\Support\IntegrationTestCase;

require_once __DIR__.'/../Support/acf-post-meta.php';

/**
 * A permanent delete removes the deleted ID from the relationship lists of the records that link
 * to it. Before the cleanup the lists stayed, and the spotlight sync was the only plugin hook on a
 * delete; the first version of this test file pinned that.
 *
 * Linked records hold the lists as post meta in ACF's storage shape (see
 * tests/Support/acf-post-meta.php).
 */
final class DeleteLinksTest extends IntegrationTestCase
{
    public function test_deleting_a_provider_removes_its_id_from_the_lists_that_link_to_it(): void
    {
        $provider = self::factory()->post->create(['post_type' => 'provider']);
        $condition = self::factory()->post->create(['post_type' => 'condition']);
        $location = self::factory()->post->create(['post_type' => 'location']);

        update_field('condition_physicians', [$provider], $condition);
        update_field('physician_locations', [$provider], $location);

        wp_delete_post($provider, true);

        $this->assertNull(get_post($provider), 'The provider is deleted.');
        $this->assertSame([], get_field('condition_physicians', $condition));
        $this->assertSame([], get_field('physician_locations', $location));
    }

    public function test_deleting_a_location_removes_its_id_from_the_lists_that_link_to_it(): void
    {
        $location = self::factory()->post->create(['post_type' => 'location']);
        $treatment = self::factory()->post->create(['post_type' => 'treatment']);
        $provider = self::factory()->post->create(['post_type' => 'provider']);

        update_field('treatment_procedure_locations', [$location], $treatment);
        update_field('physician_locations', [$location, 77], $provider);

        wp_delete_post($location, true);

        $this->assertNull(get_post($location), 'The location is deleted.');
        $this->assertSame([], get_field('treatment_procedure_locations', $treatment));
        $this->assertSame(['77'], get_field('physician_locations', $provider), 'The other location in the list stays.');
    }

    public function test_deleting_a_provider_spotlight_releases_the_featured_provider_link(): void
    {
        $provider = self::factory()->post->create(['post_type' => 'provider']);
        $spotlight = self::factory()->post->create(['post_type' => 'clinical-resource']);

        update_field('clinical_resource_type', 'provider_spotlight', $spotlight);
        update_field('clinical_resource_spotlight_provider', (string) $provider, $spotlight);
        update_field('clinical_resource_providers', [$provider], $spotlight);
        update_field('physician_clinical_resources', [$spotlight], $provider);

        $this->assertNotFalse(has_action('before_delete_post', 'uamswp_spotlight_delete_sync'), 'The sync is hooked.');

        wp_delete_post($spotlight, true);

        $this->assertSame([], get_field('physician_clinical_resources', $provider));
    }

    public function test_the_plugin_delete_hooks_are_the_spotlight_sync_and_the_cleanup(): void
    {
        $this->assertSame(['uamswp_spotlight_delete_sync', 'uamswp_delete_cleanup_before_delete'], $this->pluginCallbacks('before_delete_post'));
        $this->assertSame([], $this->pluginCallbacks('deleted_post'));
    }

    /**
     * The names of the plugin's own functions hooked to an action, in priority order.
     *
     * @return array<int, string>
     */
    private function pluginCallbacks(string $hook): array
    {
        global $wp_filter;

        $names = [];

        foreach ($wp_filter[$hook]->callbacks ?? [] as $callbacks) {
            foreach ($callbacks as $callback) {
                if (is_string($callback['function']) && str_starts_with($callback['function'], 'uamswp_')) {
                    $names[] = $callback['function'];
                }
            }
        }

        return $names;
    }
}

// cspell:ignore uamswp
