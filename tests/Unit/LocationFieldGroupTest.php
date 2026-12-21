<?php

/**
 * Pins the fields of the locations ACF field group that other code reads by
 * key, name and type.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocationFieldGroupTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function fields(): array
    {
        return [
            'street address' => ['location_address_1', 'field_location_address_1', 'text'],
            'facility' => ['location_building', 'field_location_building', 'taxonomy'],
            'building floor' => ['location_building_floor', 'field_location_building_floor', 'select'],
            'suite' => ['location_suite', 'field_location_suite', 'text'],
            'city' => ['location_city', 'field_location_city', 'text'],
            'state' => ['location_state', 'field_location_state', 'select'],
            'ZIP code' => ['location_zip', 'field_location_zip', 'maskfield'],
            'NPI' => ['location_npi_item', 'field_location_npi_item', 'number'],
            'Press Ganey Location IDs' => ['location_press_ganey_ids', 'field_location_press_ganey_ids', 'repeater'],
            'Press Ganey Location ID' => ['location_press_ganey_id_item', 'field_location_press_ganey_id_item', 'text'],
        ];
    }

    #[DataProvider('fields')]
    public function test_field_keeps_its_key_and_type(string $name, string $key, string $type): void
    {
        $found = $this->findAll($name);

        $this->assertCount(1, $found, "field {$name} appears once in the group");
        $this->assertSame($key, $found[0]['key']);
        $this->assertSame($type, $found[0]['type']);
    }

    public function test_group_loads(): void
    {
        $group = $this->group();

        $this->assertSame('group_uamswp_locations', $group['key']);
        $this->assertNotEmpty($group['fields']);
    }

    /**
     * ACF applies a field's default on the edit screen of every location with no stored value, so a non-empty default
     * would be saved unchosen; while ACF Custom Database Tables was active it also changed what published locations
     * showed. The default stays empty (#1383).
     */
    public function test_the_appointments_choice_has_no_default_value(): void
    {
        $found = $this->findAll('location_appointments_query');

        $this->assertCount(1, $found, 'field location_appointments_query appears once in the group');
        $this->assertArrayHasKey('default_value', $found[0]);
        $this->assertSame('', $found[0]['default_value']);
    }

    /**
     * The Press Ganey location IDs are an optional list an editor fills in beside the Epic department IDs (#1637), a
     * repeater like them because a location may hold one Press Ganey ID or several: the list itself is not required,
     * it is not tied to any condition that would hide it, and each row holds one required text value.
     */
    public function test_the_press_ganey_location_ids_are_an_optional_repeater_after_the_epic_department_ids(): void
    {
        $found = $this->findAll('location_press_ganey_ids');

        $this->assertCount(1, $found, 'field location_press_ganey_ids appears once in the group');
        $this->assertSame('Press Ganey Location IDs', $found[0]['label']);
        $this->assertSame(0, $found[0]['required']);
        $this->assertSame(0, $found[0]['conditional_logic']);
        $this->assertStringContainsString('Press Ganey', $found[0]['instructions']);

        $this->assertCount(1, $found[0]['sub_fields']);
        $this->assertSame('field_location_press_ganey_id_item', $found[0]['sub_fields'][0]['key']);
        $this->assertSame('Individual Press Ganey Location ID', $found[0]['sub_fields'][0]['label']);
        $this->assertSame(1, $found[0]['sub_fields'][0]['required']);
        $this->assertSame('field_location_press_ganey_id_item', $found[0]['collapsed']);

        $keys = array_column($this->group()['fields'], 'key');
        $epic = array_search('field_location_epic_dep_ids', $keys, true);
        $this->assertIsInt($epic);
        $this->assertSame('field_location_press_ganey_ids', $keys[$epic + 1], 'the field follows the Epic department IDs');
    }

    /**
     * The Mobile Unit type also hides the location's address (#1725), so the field tells the editor who sets it (#1743).
     */
    public function test_the_location_type_says_the_mobile_unit_type_hides_the_address(): void
    {
        $found = $this->findAll('location_type');

        $this->assertCount(1, $found, 'field location_type appears once in the group');
        $this->assertSame('field_location_type', $found[0]['key']);
        $this->assertSame('taxonomy', $found[0]['type']);
        $this->assertStringContainsString('Used for filtering.', $found[0]['instructions']);
        $this->assertStringContainsString("Mobile Unit type also hides the location's address, map pin and Get Directions buttons", $found[0]['instructions']);
    }

    /**
     * A location whose hours vary can name the LiveWhale calendar that shows them instead of describing them (#1746).
     * The question is a required Yes/No like its neighbor, and the calendar ID is the same kind of input as the theme's
     * LiveWhale calendar block: a required whole number from 1.
     */
    public function test_the_variable_hours_calendar_fields_follow_the_variable_hours_question(): void
    {
        $question = $this->findAll('location_hours_variable_calendar');
        $this->assertCount(1, $question, 'field location_hours_variable_calendar appears once in the group');
        $this->assertSame('field_location_hours_variable_calendar', $question[0]['key']);
        $this->assertSame('button_group', $question[0]['type']);
        $this->assertSame("Are the location's in-person hours represented on a calendar?", $question[0]['label']);
        $this->assertSame(['0' => 'No', '1' => 'Yes'], $question[0]['choices']);
        $this->assertSame(1, $question[0]['required']);
        $this->assertSame('', $question[0]['default_value'], 'an empty default saves nothing unchosen (#1383)');

        $calendar = $this->findAll('location_hours_variable_calendar_id');
        $this->assertCount(1, $calendar, 'field location_hours_variable_calendar_id appears once in the group');
        $this->assertSame('field_location_hours_variable_calendar_id', $calendar[0]['key']);
        $this->assertSame('number', $calendar[0]['type']);
        $this->assertSame(1, $calendar[0]['required']);
        $this->assertSame(1, $calendar[0]['min']);
        $this->assertSame(1, $calendar[0]['step']);
        $this->assertStringContainsString('data-options="id=<b>2</b>&format=html"', $calendar[0]['instructions']);

        $siblings = array_column($this->hoursFields(), 'key');
        $variable = array_search('field_location_hours_variable', $siblings, true);
        $this->assertIsInt($variable);
        $this->assertSame(
            ['field_location_hours_variable_calendar', 'field_location_hours_variable_calendar_id', 'field_location_hours_variable_info'],
            \array_slice($siblings, $variable + 1, 3),
            'the two fields sit between the variable hours question and its description',
        );
    }

    /**
     * Which of the variable hours fields the editor shows, for each answer, worked out from the stored conditional
     * logic the way ACF reads it: a field shows when every rule of any one of its groups holds. A location saved
     * before #1746 has no calendar answer, and it still shows its description and no calendar ID.
     *
     * @return array<string, array{0: array<string, string>, 1: list<string>}>
     */
    public static function variableHoursStates(): array
    {
        return [
            'hours do not vary' => [['location_hours_variable' => '0'], []],
            'hours vary, saved before the calendar question' => [['location_hours_variable' => '1'], ['location_hours_variable_calendar', 'location_hours_variable_info']],
            'hours vary without a calendar' => [['location_hours_variable' => '1', 'location_hours_variable_calendar' => '0'], ['location_hours_variable_calendar', 'location_hours_variable_info']],
            'hours vary with a calendar' => [['location_hours_variable' => '1', 'location_hours_variable_calendar' => '1'], ['location_hours_variable_calendar', 'location_hours_variable_calendar_id']],
            'hours do not vary, with a calendar answer left from before' => [['location_hours_variable' => '0', 'location_hours_variable_calendar' => '1'], []],
        ];
    }

    /**
     * @param  array<string, string>  $values
     * @param  list<string>  $expected
     */
    #[DataProvider('variableHoursStates')]
    public function test_the_variable_hours_fields_show_for_each_answer(array $values, array $expected): void
    {
        $names = ['location_hours_variable_calendar', 'location_hours_variable_calendar_id', 'location_hours_variable_info'];
        $byKey = [];
        foreach ($this->hoursFields() as $field) {
            if (isset($field['key'], $field['name'])) {
                $byKey[$field['key']] = $values[$field['name']] ?? '';
            }
        }

        $shown = [];
        foreach ($this->hoursFields() as $field) {
            if (\in_array($field['name'] ?? null, $names, true) && $this->shows($field['conditional_logic'], $byKey)) {
                $shown[] = $field['name'];
            }
        }

        $this->assertSame($expected, $shown);
    }

    /**
     * Whether ACF shows a field with this conditional logic, given the value of each field by key. Only the two
     * operators the hours fields use are read; any other fails the test rather than being guessed at.
     *
     * @param  mixed  $logic
     * @param  array<string, string>  $byKey
     */
    private function shows($logic, array $byKey): bool
    {
        if ($logic === 0) {
            return true;
        }

        $this->assertIsArray($logic);
        foreach ($logic as $group) {
            $this->assertIsArray($group);
            $holds = true;
            foreach ($group as $rule) {
                $this->assertArrayHasKey($rule['field'], $byKey, "rule field {$rule['field']} is a field of the hours group");
                $value = $byKey[$rule['field']];
                $holds = $holds && match ($rule['operator']) {
                    '==' => $value === $rule['value'],
                    '!=' => $value !== $rule['value'],
                    default => $this->fail("unexpected operator {$rule['operator']}"),
                };
            }

            if ($holds) {
                return true;
            }
        }

        return false;
    }

    /**
     * The fields beside the variable hours question, in their stored order.
     *
     * @return list<array<string, mixed>>
     */
    private function hoursFields(): array
    {
        $parents = [];
        $walk = static function (array $node) use (&$walk, &$parents): void {
            foreach ($node['sub_fields'] ?? $node['fields'] ?? [] as $child) {
                if (($child['key'] ?? null) === 'field_location_hours_variable') {
                    $parents[] = $node['sub_fields'] ?? $node['fields'];
                }

                if (\is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($this->group());

        $this->assertCount(1, $parents, 'one group holds the variable hours question');

        return array_values($parents[0]);
    }

    /**
     * @return array<string, mixed>
     */
    private function group(): array
    {
        $path = \dirname(__DIR__, 2).'/assets/json/acf-json/group_uamswp_locations.json';
        $decoded = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($decoded);

        return $decoded;
    }

    /**
     * Every field named $name, at any depth.
     *
     * @return array<int, array<string, mixed>>
     */
    private function findAll(string $name): array
    {
        $found = [];
        $walk = static function (array $node) use (&$walk, &$found, $name): void {
            if (($node['name'] ?? null) === $name && isset($node['key'], $node['type'])) {
                $found[] = $node;
            }

            foreach ($node as $child) {
                if (\is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($this->group());

        return $found;
    }
}
