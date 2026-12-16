<?php

/**
 * Pins the date and time helpers, the list splitter, the taxonomy archive link and breadcrumbs, the custom
 * table query, the name escaper, the indefinite article and the typed readers (class.fad-helper-functions.php).
 *
 * The provider name, occupation, pronoun and spotlight helpers in the same file have their own tests.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use UamswpFindADoc\Tests\Support\RequestFunctions;
use UamswpFindADoc\Tests\Support\UnitTestCase;

use function Brain\Monkey\Filters\expectApplied;
use function Brain\Monkey\Functions\expect;
use function Brain\Monkey\Functions\when;

require_once __DIR__.'/../Support/wp-classes.php';

final class HelperFunctionsTest extends UnitTestCase
{
    private string $timezone_before = '';

    /** @var array<string, mixed> */
    private array $post_before = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone_before = date_default_timezone_get();
        date_default_timezone_set('UTC');
        $this->post_before = $_POST;
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone_before);
        $_POST = $this->post_before;

        parent::tearDown();
    }

    private function at(int $year, int $month, int $day, int $hour = 12, int $minute = 0): int
    {
        return gmmktime($hour, $minute, 0, $month, $day, $year);
    }

    /**
     * A timestamp in the current year that is not today.
     */
    private function this_year_not_today(): int
    {
        $today = new \DateTimeImmutable('today 12:00');
        $other = ($today->format('m-d') === '12-31') ? $today->modify('-1 day') : $today->modify('+1 day');

        return $other->getTimestamp();
    }

    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function past_dates(): array
    {
        return [
            'January' => [1578225600, 'Sunday, Jan.  5, 2020'],
            'February' => [1581854400, 'Sunday, Feb.  16, 2020'],
            'March' => [1584446400, 'Tuesday, March 17, 2020'],
            'April' => [1587124800, 'Friday, April 17, 2020'],
            'May' => [1589716800, 'Sunday, May 17, 2020'],
            'June' => [1592395200, 'Wednesday, June 17, 2020'],
            'July' => [1594987200, 'Friday, July 17, 2020'],
            'August' => [1597665600, 'Monday, Aug.  17, 2020'],
            'September' => [1600344000, 'Thursday, Sept.  17, 2020'],
            'October' => [1602936000, 'Saturday, Oct.  17, 2020'],
            'November' => [1605614400, 'Tuesday, Nov.  17, 2020'],
            'December' => [1608206400, 'Thursday, Dec.  17, 2020'],
        ];
    }

    #[DataProvider('past_dates')]
    public function test_a_past_date_prints_the_weekday_the_ap_month_the_day_and_the_year(int $timestamp, string $expected): void
    {
        $this->assertSame($expected, \ap_date($timestamp));
    }

    public function test_the_weekday_and_the_year_can_be_left_off_for_a_past_date(): void
    {
        $this->assertSame(' Jan.  5, 2020', \ap_date(1578225600, true, true, true, false));
        $this->assertSame('Sunday, Jan.  5, 2020', \ap_date('1578225600', false, false, false, true), 'a past year keeps its year');
    }

    public function test_a_date_this_year_can_leave_the_year_off(): void
    {
        $timestamp = $this->this_year_not_today();
        $with = \ap_date($timestamp, true, true, true, false);
        $without = \ap_date($timestamp, true, true, false, false);

        $this->assertSame($with, $without.', '.date('Y', $timestamp));
        $this->assertStringNotContainsString(date('Y', $timestamp), $without);
    }

    public function test_today_is_written_as_today_in_either_case(): void
    {
        $now = time();

        $this->assertSame('Today', \ap_date($now));
        $this->assertSame('today', \ap_date($now, true, false));
    }

    public function test_today_is_written_as_a_date_when_asked_not_to_say_today(): void
    {
        $now = time();
        $date = \ap_date($now, false);

        $this->assertStringStartsWith(date('l,', $now), $date);
        $this->assertStringContainsString(date('Y', $now), $date);
        $this->assertStringNotContainsString('oday', $date);
    }

    /**
     * @return array<string, array{0: int, 1: bool, 2: string}>
     */
    public static function times(): array
    {
        return [
            'midnight' => [0, true, 'Midnight'],
            'midnight lower case' => [0, false, 'midnight'],
            'noon' => [43200, true, 'Noon'],
            'noon lower case' => [43200, false, 'noon'],
            'the top of the morning hour' => [32400, true, '9 a.m.'],
            'a morning time' => [32700, true, '9:05 a.m.'],
            'the top of an afternoon hour' => [46800, true, '1 p.m.'],
            'an afternoon time' => [55800, true, '3:30 p.m.'],
            'just after midnight' => [60, true, '12:01 a.m.'],
            'just after noon' => [43260, true, '12:01 p.m.'],
            'late evening' => [84600, true, '11:30 p.m.'],
        ];
    }

    #[DataProvider('times')]
    public function test_a_time_is_written_in_ap_style(int $seconds, bool $capitalize, string $expected): void
    {
        $this->assertSame($expected, \ap_time($seconds, $capitalize));
        $this->assertSame($expected, \apStyleTime(gmdate('H:i', $seconds), $capitalize));
    }

    public function test_a_time_span_in_one_half_of_the_day_names_the_meridian_once(): void
    {
        $this->assertSame('9 &ndash; 11:30 a.m.', \ap_time_span($this->at(2020, 1, 5, 9), $this->at(2020, 1, 5, 11, 30)));
        $this->assertSame('1 &ndash; 4:30 p.m.', \ap_time_span($this->at(2020, 1, 5, 13), $this->at(2020, 1, 5, 16, 30)));
    }

    public function test_a_time_span_across_noon_names_both_meridians(): void
    {
        $this->assertSame('9 a.m. &ndash; 1 p.m.', \ap_time_span($this->at(2020, 1, 5, 9), $this->at(2020, 1, 5, 13)));
        $this->assertSame('Noon &ndash; 3 p.m.', \ap_time_span($this->at(2020, 1, 5, 12), $this->at(2020, 1, 5, 15)));
    }

    /**
     * @return array<string, array{0: mixed, 1: bool}>
     */
    public static function dates(): array
    {
        return [
            'a date' => ['2020-02-29', true],
            'a date with a time' => ['2020-02-29 10:30', true],
            'a leap day in a common year' => ['2021-02-29', false],
            'a month that does not exist' => ['2020-13-01', false],
            'a day that does not exist' => ['2020-02-30', false],
            'text' => ['not a date', false],
            'empty' => ['', false],
            'zero' => ['0', false],
            'null' => [null, false],
            'false' => [false, false],
        ];
    }

    #[DataProvider('dates')]
    public function test_a_value_is_a_date_only_when_it_parses_without_warnings_and_exists(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, \isDate($value));
    }

    /**
     * @return array<string, array{0: list<int>, 1: int, 2: list<list<int>>}>
     */
    public static function partitions(): array
    {
        return [
            'an uneven split gives the extras to the first parts' => [[1, 2, 3, 4, 5, 6, 7], 3, [[1, 2, 3], [4, 5], [6, 7]]],
            'an even split' => [[1, 2, 3, 4], 2, [[1, 2], [3, 4]]],
            'fewer items than parts' => [[1, 2], 3, [[1], [2], []]],
            'one part holds everything' => [[1, 2, 3], 1, [[1, 2, 3]]],
            'an empty list' => [[], 2, [[], []]],
        ];
    }

    /**
     * @param  list<int>  $list
     * @param  list<list<int>>  $expected
     */
    #[DataProvider('partitions')]
    public function test_a_list_is_split_into_parts_that_differ_by_at_most_one_item(array $list, int $parts, array $expected): void
    {
        $this->assertSame($expected, \partition($list, $parts));
    }

    private function metaDatabase(mixed $rows = ['4', '9']): object
    {
        return new class($rows)
        {
            public function __construct(private readonly mixed $rows) {}

            public string $posts = 'wp_posts';

            public string $postmeta = 'wp_postmeta';

            public string $sql = '';

            public function esc_like(string $text): string
            {
                return addcslashes($text, '_%\\');
            }

            public function prepare(string $query, mixed ...$args): string
            {
                foreach ($args as $arg) {
                    $query = (string) preg_replace('/%s/', "'".str_replace(['\\', '$'], ['\\\\', '\\$'], (string) $arg)."'", $query, 1);
                }

                return $query;
            }

            public function get_col(string $sql): mixed
            {
                $this->sql = $sql;

                return $this->rows;
            }
        };
    }

    public function test_the_query_reads_the_relationship_from_post_meta(): void
    {
        global $wpdb;
        $previous = $wpdb;
        $wpdb = $this->metaDatabase();

        try {
            $ids = \uamswp_fad_relationship_meta_query('provider', 'physician_locations', ['12', 7, ['x'], null, '']);
            $sql = $wpdb->sql;
        } finally {
            $wpdb = $previous;
        }

        $this->assertSame(['4', '9'], $ids);
        $this->assertSame(
            "SELECT DISTINCT p.ID FROM wp_posts p INNER JOIN wp_postmeta m ON m.post_id = p.ID WHERE p.post_type = 'provider' AND m.meta_key = 'physician_locations' AND (m.meta_value LIKE '%\"12\"%' OR m.meta_value = '12' OR m.meta_value LIKE '%\"7\"%' OR m.meta_value = '7') ORDER BY p.ID ASC",
            $sql
        );
    }

    public function test_a_location_relationship_is_read_from_location_posts(): void
    {
        global $wpdb;
        $previous = $wpdb;
        $wpdb = $this->metaDatabase();

        try {
            \uamswp_fad_relationship_meta_query('location', 'location_expertise', [31]);
            $sql = $wpdb->sql;
        } finally {
            $wpdb = $previous;
        }

        $this->assertStringContainsString("WHERE p.post_type = 'location' AND m.meta_key = 'location_expertise'", $sql);
    }

    public function test_the_post_meta_query_runs_no_sql_for_no_usable_values_or_no_post_type(): void
    {
        global $wpdb;
        $previous = $wpdb;
        $wpdb = $this->metaDatabase();

        try {
            $none = \uamswp_fad_relationship_meta_query('provider', 'physician_locations', [null, '', ['x']]);
            $unknown = \uamswp_fad_relationship_meta_query('', 'specialty', ['12']);
            $sql = $wpdb->sql;
        } finally {
            $wpdb = $previous;
        }

        $this->assertSame([], $none);
        $this->assertSame([], $unknown);
        $this->assertSame('', $sql);
    }

    public function test_an_empty_value_does_not_end_the_search_for_the_values_after_it(): void
    {
        global $wpdb;
        $previous = $wpdb;
        $wpdb = $this->metaDatabase();

        try {
            $ids = \uamswp_fad_relationship_meta_query('provider', 'physician_locations', ['', null, ['x'], '12']);
            $sql = $wpdb->sql;
        } finally {
            $wpdb = $previous;
        }

        $this->assertSame(['4', '9'], $ids);
        $this->assertStringContainsString("(m.meta_value LIKE '%\"12\"%' OR m.meta_value = '12')", $sql);
    }

    public function test_the_post_meta_query_returns_ids_as_strings_whatever_the_database_returns(): void
    {
        global $wpdb;
        $previous = $wpdb;
        $wpdb = $this->metaDatabase([4, 9]);

        try {
            $ids = \uamswp_fad_relationship_meta_query('provider', 'physician_locations', ['12']);
        } finally {
            $wpdb = $previous;
        }

        $this->assertSame(['4', '9'], $ids);
    }

    public function test_a_database_layer_that_returns_no_list_gives_an_empty_result_instead_of_a_type_error(): void
    {
        // `wpdb::get_col()` always returns an array, but a drop-in database layer can answer a failed query with null.
        global $wpdb;
        $previous = $wpdb;
        $wpdb = $this->metaDatabase(null);

        try {
            $ids = \uamswp_fad_relationship_meta_query('provider', 'physician_locations', ['12']);
        } finally {
            $wpdb = $previous;
        }

        $this->assertSame([], $ids);
    }

    public function test_a_provider_name_is_escaped_but_keeps_its_non_breaking_space(): void
    {
        when('esc_html')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES));

        $this->assertSame('Dr.&nbsp;McCoy &lt;b&gt;', \uamswp_provider_name_html('Dr.&nbsp;McCoy <b>'));
        $this->assertSame('&lt;script&gt;', \uamswp_provider_name_html('<script>'));
        $this->assertSame('42', \uamswp_provider_name_html(42));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function phrases(): array
    {
        return [
            'empty' => ['', 'a'],
            'zero' => ['0', 'a'],
            'a vowel' => ['Audiology', 'an'],
            'e' => ['Endocrinology', 'an'],
            'i' => ['Internal medicine', 'an'],
            'o' => ['Oncology', 'an'],
            'u' => ['Uterine care', 'an'],
            'lower case vowel' => ['oncology', 'an'],
            'a consonant' => ['Cardiology', 'a'],
            'an exception for a consonant start' => ['SNF unit', 'an'],
            'an exception for a vowel start' => ['Urology', 'a'],
            'an exception in lower case' => ['urology clinic', 'a'],
            'another exception' => ['Uveitis clinic', 'a'],
            'a phrase that only starts like an exception' => ['Uro', 'an'],
        ];
    }

    #[DataProvider('phrases')]
    public function test_the_indefinite_article_follows_the_first_letter_and_the_exception_list(string $phrase, string $expected): void
    {
        $this->assertSame($expected, \uamswp_indefinite_article($phrase));
    }

    public function test_the_exception_list_can_be_filtered_and_the_last_matching_key_wins(): void
    {
        expectApplied('uamswp_indefinite_article_exceptions')->times(4)->andReturn(
            ['Hon' => 'an'],
            ['Ab' => 'a', 'Abc' => 'an'],
            [],
            'not a list'
        );

        $this->assertSame('an', \uamswp_indefinite_article('Honor'));
        $this->assertSame('an', \uamswp_indefinite_article('Abcd'));
        $this->assertSame('a', \uamswp_indefinite_article('Banana'));
        $this->assertSame('an', \uamswp_indefinite_article('Apple'));
    }

    /**
     * @return array<string, array{0: mixed, 1: string, 2: int, 3: float}>
     */
    public static function readings(): array
    {
        return [
            'a string' => ['12.5', '12.5', 12, 12.5],
            'an integer' => [7, '7', 7, 7.0],
            'a float' => [2.5, '2.5', 2, 2.5],
            'true' => [true, '1', 1, 1.0],
            'false' => [false, '', 0, 0.0],
            'null' => [null, '', 0, 0.0],
            'text' => ['abc', 'abc', 0, 0.0],
            'an array' => [[1], '', 0, 0.0],
            'an object' => [new \stdClass, '', 0, 0.0],
        ];
    }

    #[DataProvider('readings')]
    public function test_a_value_is_read_as_a_string_an_integer_or_a_float(mixed $value, string $string, int $int, float $float): void
    {
        $this->assertSame($string, \uamswp_fad_str($value));
        $this->assertSame($int, \uamswp_fad_int($value));
        $this->assertSame($float, \uamswp_fad_float($value));
    }

    public function test_a_stored_review_payload_is_read_as_an_object_whichever_shape_it_was_stored_in(): void
    {
        when('wp_json_encode')->alias(static fn (mixed $value): string|false => json_encode($value));
        $payload = ['status' => ['code' => '200'], 'data' => ['entities' => [['totalRatingCount' => 31]]]];

        $fromArray = \uamswp_fad_pg_payload($payload);
        $fromText = \uamswp_fad_pg_payload((string) json_encode($payload));
        $object = json_decode((string) json_encode($payload));

        $this->assertSame('200', $fromArray?->status->code);
        $this->assertSame(31, $fromArray->data->entities[0]->totalRatingCount);
        $this->assertEquals($fromArray, $fromText);
        $this->assertSame($object, \uamswp_fad_pg_payload($object));
    }

    public function test_a_stored_review_payload_that_is_empty_or_not_an_object_is_null(): void
    {
        when('wp_json_encode')->alias(static fn (mixed $value): string|false => json_encode($value));

        foreach (['', [], null, false, 'not json', '5', '[1,2]', [1, 2], 7] as $stored) {
            $this->assertNull(\uamswp_fad_pg_payload($stored), var_export($stored, true));
        }
    }

    // The helper calls `strftime()`, which PHP has deprecated since 8.1; the deprecation is the function's, not the test's.
    #[IgnoreDeprecations]
    #[DataProvider('apStyleTimes')]
    public function test_an_ap_style_date_is_a_twelve_hour_time_without_empty_minutes(string $input, string $expected): void
    {
        // `%l` is not supported by `strftime()` on Windows, where the helper answers with an empty string.
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('strftime() does not support %l on Windows.');
        }

        $this->assertSame($expected, \apStyleDate($input));
    }

    /** @return array<string, array{string, string}> */
    public static function apStyleTimes(): array
    {
        return [
            'on the hour drops the minutes' => ['2:00 pm', ' 2 PM'],
            'minutes stay' => ['9:30 am', ' 9:30 AM'],
            'noon' => ['12:00 pm', '12 PM'],
            'a time that cannot be read is midnight at the epoch' => ['not a time', '12 AM'],
        ];
    }

    public function test_a_stored_array_is_encoded_only_when_it_has_items(): void
    {
        // An empty array and a scalar are answered without encoding anything.
        expect('wp_json_encode')->never();

        foreach ([[], 7, 1.5, true] as $stored) {
            $this->assertNull(\uamswp_fad_pg_payload($stored), var_export($stored, true));
        }
    }

    public function test_an_array_the_encoder_refuses_is_null_instead_of_a_type_error(): void
    {
        // `wp_json_encode()` returns `false` for a value it cannot encode, and `json_decode()` takes a string.
        when('wp_json_encode')->justReturn(false);

        $this->assertNull(\uamswp_fad_pg_payload(['a' => 1]));
    }

    public function test_an_array_is_returned_as_it_is_and_anything_else_is_empty(): void
    {
        $this->assertSame(['a' => 1, 2 => 'b'], \uamswp_fad_arr(['a' => 1, 2 => 'b']));
        $this->assertSame([], \uamswp_fad_arr('text'));
        $this->assertSame([], \uamswp_fad_arr(null));
    }

    public function test_an_associative_reading_keeps_the_values_and_reads_each_key_as_a_string(): void
    {
        $this->assertSame(['a' => 1, 'b' => [2]], \uamswp_fad_assoc(['a' => 1, 'b' => [2]]));
        $this->assertSame([5 => 'x'], \uamswp_fad_assoc([5 => 'x']));
        $this->assertSame([], \uamswp_fad_assoc('text'));
    }

    public function test_ids_are_read_from_posts_terms_and_plain_values(): void
    {
        $post = new \WP_Post;
        $post->ID = 11;

        $term = new \WP_Term;
        $term->term_id = 22;

        $this->assertSame([11, 22, 33, 44, 5, 0], \uamswp_fad_ids([$post, $term, '33', 44, 5.9, 'x']));
        $this->assertSame([], \uamswp_fad_ids([]));
    }

    public function test_a_querys_posts_keep_only_post_objects_in_order(): void
    {
        $first = new \WP_Post;
        $first->ID = 1;

        $second = new \WP_Post;
        $second->ID = 2;

        $query = new \WP_Query;
        $query->posts = [3 => $first, 5, new \stdClass, 9 => $second];

        $this->assertSame([$first, $second], \uamswp_fad_query_posts($query));
    }

    public function test_the_post_type_of_a_numeric_id_is_read_and_a_non_id_is_not(): void
    {
        expect('get_post_type')->once()->with(\Mockery::mustBe(12))->andReturn('provider');
        expect('get_post_type')->once()->with(\Mockery::mustBe(0))->andReturn(false);

        $this->assertSame('provider', \uamswp_fad_post_type_of('12'));
        $this->assertFalse(\uamswp_fad_post_type_of(0));
        $this->assertFalse(\uamswp_fad_post_type_of('options'));
        $this->assertFalse(\uamswp_fad_post_type_of('term_5'));
        $this->assertFalse(\uamswp_fad_post_type_of(null));
    }

    public function test_the_name_of_a_term_is_read_and_a_missing_or_failed_lookup_gives_an_empty_string(): void
    {
        $term = new \stdClass;
        $term->name = 'Cardiology';

        when('is_wp_error')->alias(static fn (mixed $thing): bool => $thing instanceof \WP_Error);
        expect('get_term')->once()->with(\Mockery::mustBe(7), 'degree')->andReturn($term);
        expect('get_term')->once()->with(\Mockery::mustBe(8), 'degree')->andReturn(null);
        expect('get_term')->once()->with(\Mockery::mustBe(9), 'degree')->andReturn(new \WP_Error);
        expect('get_term')->once()->with(\Mockery::mustBe(0), 'degree')->andReturn(null);

        $this->assertSame('Cardiology', \uamswp_fad_term_name('7', 'degree'));
        $this->assertSame('', \uamswp_fad_term_name(8, 'degree'));
        $this->assertSame('', \uamswp_fad_term_name(9, 'degree'));
        $this->assertSame('', \uamswp_fad_term_name(false, 'degree'));
    }

    public function test_the_slug_of_a_term_is_read_and_a_missing_or_failed_lookup_gives_an_empty_string(): void
    {
        $term = new \stdClass;
        $term->slug = 'north';

        when('is_wp_error')->alias(static fn (mixed $thing): bool => $thing instanceof \WP_Error);
        expect('get_term_by')->once()->with('ID', \Mockery::mustBe(7), 'region')->andReturn($term);
        expect('get_term_by')->once()->with('ID', \Mockery::mustBe(8), 'region')->andReturn(false);
        expect('get_term_by')->once()->with('ID', \Mockery::mustBe(9), 'region')->andReturn(new \WP_Error);
        expect('get_term_by')->once()->with('ID', \Mockery::mustBe(0), 'region')->andReturn(false);

        $this->assertSame('north', \uamswp_fad_term_slug('7', 'region'));
        $this->assertSame('', \uamswp_fad_term_slug(8, 'region'));
        $this->assertSame('', \uamswp_fad_term_slug(9, 'region'));
        $this->assertSame('', \uamswp_fad_term_slug(false, 'region'));
    }

    public function test_a_property_of_a_field_object_is_read_as_a_string(): void
    {
        $term = new \stdClass;
        $term->name = 'Cardiology';
        $term->count = 4;

        $this->assertSame('Cardiology', \uamswp_fad_object_str($term, 'name'));
        $this->assertSame('4', \uamswp_fad_object_str($term, 'count'));
        $this->assertSame('', \uamswp_fad_object_str($term, 'slug'));
        $this->assertSame('', \uamswp_fad_object_str(12, 'name'));
        $this->assertSame('', \uamswp_fad_object_str(null, 'name'));
    }

    public function test_a_submitted_acf_value_is_read_by_field_key(): void
    {
        $_POST['acf'] = ['field_a' => 'x', 'field_b' => null, 'field_c' => ['y']];

        $this->assertSame('x', \uamswp_fad_posted('field_a'));
        $this->assertSame(['y'], \uamswp_fad_posted('field_c'));
        $this->assertNull(\uamswp_fad_posted('field_missing'));
        $this->assertNull(\uamswp_fad_posted('field_b'));
        $this->assertTrue(\uamswp_fad_posted_has('field_b'));
        $this->assertFalse(\uamswp_fad_posted_has('field_missing'));
    }

    public function test_no_submitted_acf_values_read_as_absent(): void
    {
        unset($_POST['acf']);
        $this->assertNull(\uamswp_fad_posted('field_a'));
        $this->assertFalse(\uamswp_fad_posted_has('field_a'));

        $_POST['acf'] = 'not an array';
        $this->assertNull(\uamswp_fad_posted('field_a'));
        $this->assertFalse(\uamswp_fad_posted_has('field_a'));
    }

    public function test_setting_a_submitted_acf_value_keeps_the_others_and_starts_a_missing_set(): void
    {
        $_POST['acf'] = ['field_a' => 'x'];
        \uamswp_fad_post_set('field_b', 'y');
        $this->assertSame(['field_a' => 'x', 'field_b' => 'y'], $_POST['acf']);

        \uamswp_fad_post_set('field_a', null);
        $this->assertSame(['field_a' => null, 'field_b' => 'y'], $_POST['acf']);

        unset($_POST['acf']);
        \uamswp_fad_post_set('field_c', 'z');
        $this->assertSame(['field_c' => 'z'], $_POST['acf']);
    }

    public function test_the_ap_date_flags_take_any_true_value(): void
    {
        $now = time();
        $past = $this->at(2020, 1, 5);
        $this_year = $this->this_year_not_today();

        $this->assertSame('Today', \ap_date($now, 1, 1, 1, 1));
        $this->assertSame('today', \ap_date($now, 1, 0, 1, 1));
        $this->assertSame('Sunday, Jan.  5, 2020', \ap_date($past, 1, 1, 1, 1));
        $this->assertSame(\ap_date($this_year, true, true, true, true), \ap_date($this_year, 1, 1, 1, 1));
        $this->assertStringEndsWith(', '.date('Y', $this_year), \ap_date($this_year, 1, 1, 1, 1));
    }

    public function test_the_time_flags_take_any_true_value(): void
    {
        $this->assertSame('Midnight', \ap_time(0, 1));
        $this->assertSame('Noon', \ap_time(43200, 1));
        $this->assertSame('Midnight', \apStyleTime('00:00', 1));
        $this->assertSame('Noon', \apStyleTime('12:00', 1));
    }

    public function test_a_time_that_cannot_be_read_is_the_start_of_the_epoch(): void
    {
        $this->assertSame('Midnight', \apStyleTime('not a time'));
    }

    public function test_a_provider_name_that_is_not_text_is_escaped_as_text(): void
    {
        expect('esc_html')->once()->with(\Mockery::mustBe('42'))->andReturn('42');

        $this->assertSame('42', \uamswp_provider_name_html(42));
    }

    /**
     * @return array<string, array{array<mixed>, string, string}>
     */
    public static function requestTextCases(): array
    {
        return [
            'a plain value comes back unchanged' => [['k' => 'Central Arkansas'], 'k', 'Central Arkansas'],
            'markup is stripped' => [['k' => '<b>north</b><br>'], 'k', 'north'],
            'slashes that WordPress added are removed' => [['k' => 'Children\\\'s \\"q\\"'], 'k', 'Children\'s "q"'],
            'edge whitespace and line breaks are trimmed' => [['k' => "  north\n"], 'k', 'north'],
            'a number is read as text' => [['k' => 42], 'k', '42'],
            'a missing key is empty' => [['other' => 'x'], 'k', ''],
            'an array is empty, not the word Array' => [['k' => ['a', 'b']], 'k', ''],
            'null is empty' => [['k' => null], 'k', ''],
        ];
    }

    /**
     * @param  array<mixed>  $source
     */
    #[DataProvider('requestTextCases')]
    public function test_a_request_value_is_read_without_slashes_or_markup(array $source, string $key, string $expected): void
    {
        RequestFunctions::stub();

        $this->assertSame($expected, \uamswp_fad_request_text($source, $key));
    }

    /**
     * @return array<string, array{array<mixed>, int}>
     */
    public static function requestIntCases(): array
    {
        return [
            'a number comes back unchanged' => [['k' => '1735689600'], 1735689600],
            'a number with markup or slashes is read clean' => [['k' => '<b>12</b>\\'], 12],
            'a negative number reads as its absolute value' => [['k' => '-5'], 5],
            'text is zero' => [['k' => 'abc'], 0],
            'a missing key is zero' => [[], 0],
            'an array is zero' => [['k' => ['7']], 0],
            'a number with text after it keeps the number' => [['k' => '42abc'], 42],
        ];
    }

    /**
     * @param  array<mixed>  $source
     */
    #[DataProvider('requestIntCases')]
    public function test_a_request_value_is_read_as_a_non_negative_integer(array $source, int $expected): void
    {
        RequestFunctions::stub();
        when('absint')->alias(static fn (mixed $value): int => abs((int) (is_scalar($value) ? $value : 0)));

        $this->assertSame($expected, \uamswp_fad_request_int($source, 'k'));
    }

    public function test_rich_text_keeps_the_post_markup_and_an_embedded_frame(): void
    {
        when('wp_kses_allowed_html')->justReturn(['p' => []]);
        $allowed = [];
        when('wp_kses')->alias(static function (string $html, array $tags) use (&$allowed): string {
            $allowed = $tags;

            return 'kses:'.$html;
        });

        $this->assertSame('kses:<p>Text.</p>', \uamswp_fad_rich_text('<p>Text.</p>'));
        $this->assertSame(['p', 'iframe'], array_keys($allowed));
        $this->assertSame(array_fill_keys(['src', 'title', 'width', 'height', 'frameborder', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy', 'class', 'style'], true), $allowed['iframe']);
        $this->assertSame('kses:', \uamswp_fad_rich_text(null));
    }
}
