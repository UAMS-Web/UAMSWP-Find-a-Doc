<?php

/**
 * A provider's Business Profile listing is titled with the provider and the location it is for.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Unit;

use UAMSWP_FAD_GBP_Logic;
use UamswpFindADoc\Tests\Support\UnitTestCase;

final class GbpProviderTitleTest extends UnitTestCase
{
    private const MASADA = 'Kendall M. Masada, M.D.';

    private function provider_table_source(): string
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/includes/class.fad-gmb-provider-table.php');

        $start = strpos($source, 'function uamswp_fad_gmb_provider_table(');
        $this->assertNotFalse($start, 'the provider table builder exists');

        $end = strpos($source, "\nfunction ", $start + 1);

        return substr($source, $start, $end === false ? null : $end - $start);
    }

    public function test_the_title_names_the_provider_and_the_location(): void
    {
        $this->assertSame(
            'UAMS Health - Kendall M. Masada, M.D. - Specialty Clinic in the Orthopaedic and Spine Hospital',
            UAMSWP_FAD_GBP_Logic::provider_listing_title(self::MASADA, 'Specialty Clinic in the Orthopaedic and Spine Hospital')
        );
    }

    public function test_a_silo_brand_replaces_the_default_in_the_title(): void
    {
        $title = UAMSWP_FAD_GBP_Logic::provider_listing_title('Tariq Parray, M.D.', "Arkansas Children's Hospital", "Arkansas Children's");

        $this->assertSame("Arkansas Children's - Tariq Parray, M.D. - Arkansas Children's Hospital", $title);
        $this->assertSame("Arkansas Children's - Pat Lee, M.D.", UAMSWP_FAD_GBP_Logic::provider_listing_title('Pat Lee, M.D.', '', "Arkansas Children's"), 'a blank location name leaves no trailing separator');
    }

    public function test_the_arkansas_childrens_brand_has_a_straight_apostrophe(): void
    {
        $brand = UAMSWP_FAD_GBP_Logic::title_brand('arkansas-childrens', ['arkansas-childrens' => ['title_brand' => "Arkansas Children's"]]);

        $this->assertSame("Arkansas Children's", $brand);
        $this->assertSame(['27'], array_map(dechex(...), array_map(mb_ord(...), array_values(array_filter(mb_str_split($brand), fn (string $c): bool => ! ctype_alnum($c) && $c !== ' ')))), 'one punctuation mark, U+0027');
        $this->assertStringNotContainsString("\u{2019}", $brand);
    }

    public function test_the_brand_is_each_silos_own_and_defaults_to_uams_health(): void
    {
        $silos = [
            'uams' => ['title_brand' => 'UAMS Health'],
            'arkansas-childrens' => ['title_brand' => "Arkansas Children's"],
            'baptist-health' => ['title_brand' => 'UAMS Health'],
            'bare' => ['brand' => 'bare'],
            'blank' => ['title_brand' => '   '],
        ];

        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::title_brand('uams', $silos));
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::title_brand('baptist-health', $silos), 'Baptist Health keeps the structure');
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::title_brand('bare', $silos), 'a silo with no brand set');
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::title_brand('blank', $silos), 'a blank brand');
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::title_brand('missing', $silos), 'an unknown silo');
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::title_brand(null, $silos), 'no silo');
        $this->assertSame('Brand', UAMSWP_FAD_GBP_Logic::title_brand('x', ['x' => ['title_brand' => ' Brand ']]), 'surrounding space is trimmed');
    }

    public function test_only_the_uams_silo_prefixes_a_location(): void
    {
        $silos = [
            'uams' => ['location_prefix' => 'UAMS Health'],
            'arkansas-childrens' => ['location_prefix' => ''],
            'baptist-health' => ['location_prefix' => ''],
            'bare' => ['brand' => 'bare'],
        ];

        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::location_prefix('uams', $silos));
        $this->assertSame('', UAMSWP_FAD_GBP_Logic::location_prefix('arkansas-childrens', $silos));
        $this->assertSame('', UAMSWP_FAD_GBP_Logic::location_prefix('baptist-health', $silos));
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::location_prefix('bare', $silos), 'a silo that sets none keeps the default');
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::location_prefix('missing', $silos), 'an unknown silo');
        $this->assertSame('UAMS Health', UAMSWP_FAD_GBP_Logic::location_prefix(null, $silos), 'no silo');
        $this->assertSame('Brand', UAMSWP_FAD_GBP_Logic::location_prefix('x', ['x' => ['location_prefix' => ' Brand ']]), 'surrounding space is trimmed');
    }

    public function test_a_provider_at_two_locations_gets_two_different_titles(): void
    {
        $first = UAMSWP_FAD_GBP_Logic::provider_listing_title(self::MASADA, 'Specialty Clinic in the Orthopaedic and Spine Hospital');
        $second = UAMSWP_FAD_GBP_Logic::provider_listing_title(self::MASADA, 'Orthopaedic and Spine Clinic - Little Rock');

        $this->assertNotSame($first, $second);
        $this->assertStringStartsWith('UAMS Health - Kendall M. Masada, M.D. - ', $second);
    }

    public function test_surrounding_space_is_trimmed(): void
    {
        $this->assertSame(
            'UAMS Health - Pat Lee, M.D. - Clinic',
            UAMSWP_FAD_GBP_Logic::provider_listing_title(' Pat Lee, M.D. ', ' Clinic ')
        );
    }

    public function test_a_blank_location_name_leaves_no_trailing_separator(): void
    {
        $this->assertSame('UAMS Health - Pat Lee, M.D.', UAMSWP_FAD_GBP_Logic::provider_listing_title('Pat Lee, M.D.', ''));
        $this->assertSame('UAMS Health - Pat Lee, M.D.', UAMSWP_FAD_GBP_Logic::provider_listing_title('Pat Lee, M.D.', '   '));
    }

    public function test_the_row_title_reaches_the_listing_title_field(): void
    {
        $row = [1 => UAMSWP_FAD_GBP_Logic::provider_listing_title(self::MASADA, 'Specialty Clinic in the Orthopaedic and Spine Hospital')];

        $fields = UAMSWP_FAD_GBP_Logic::fields_from_row($row, []);

        $this->assertSame('UAMS Health - Kendall M. Masada, M.D. - Specialty Clinic in the Orthopaedic and Spine Hospital', $fields['title']);
    }

    public function test_the_provider_table_titles_each_row_from_the_location_in_its_store_code(): void
    {
        $source = $this->provider_table_source();

        $this->assertStringContainsString('$row[1] = UAMSWP_FAD_GBP_Logic::provider_listing_title(', $source);
        $this->assertStringContainsString('html_entity_decode(get_the_title(uamswp_fad_int($location)))', $source);
        $this->assertStringContainsString('UAMSWP_FAD_GBP_Logic::provider_store_code($profile_slug.\'_\'.$location_slug, $post_id, uamswp_fad_int($location))', $source);
        $this->assertStringNotContainsString("'UAMS Health - '.html_entity_decode(\$full_name)", $source, 'the provider-only title is gone');
    }
}
