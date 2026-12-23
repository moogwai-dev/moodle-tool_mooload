<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace tool_mooload\external;

/**
 * Tests of the pure helpers of the load authorization handshake.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\external\link_api
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class link_api_test extends \advanced_testcase {
    /**
     * Hour windows and the expected answer.
     * @return array
     */
    public static function in_allowed_hours_provider(): array {
        return [
            'empty : any time' => ['', 3, true],
            'blank : any time' => ['   ', 15, true],
            'day range, start included' => ['8-18', 8, true],
            'day range, inside' => ['8-18', 12, true],
            'day range, end excluded' => ['8-18', 18, false],
            'day range, before' => ['8-18', 7, false],
            'over midnight, evening' => ['20-6', 22, true],
            'over midnight, start included' => ['20-6', 20, true],
            'over midnight, night' => ['20-6', 0, true],
            'over midnight, end excluded' => ['20-6', 6, false],
            'over midnight, day' => ['20-6', 12, false],
            'several ranges, first' => ['20-6,12-14', 23, true],
            'several ranges, second' => ['20-6,12-14', 13, true],
            'several ranges, none' => ['20-6,12-14', 15, false],
            'spaces around' => [' 8 - 10 , 14 - 16 ', 15, true],
            'same bounds : full day' => ['5-5', 17, true],
            'modulo 24' => ['22-26', 1, true],
            'modulo 24, outside' => ['22-26', 3, false],
            'malformed only : never' => ['abc', 10, false],
            'single value ignored' => ['8', 8, false],
            'three bounds ignored' => ['8-9-10', 8, false],
            'malformed range skipped' => ['x-y,9-11', 10, true],
        ];
    }

    /**
     * Test the allowed hours windows.
     *
     * @dataProvider in_allowed_hours_provider
     * @param string $allowedhours
     * @param int $hour
     * @param bool $expected
     */
    public function test_in_allowed_hours(string $allowedhours, int $hour, bool $expected): void {
        $this->assertSame($expected, link_api::in_allowed_hours($allowedhours, $hour));
    }

    /**
     * Without an explicit hour, the current server hour is used : an empty window or a full day always matches.
     */
    public function test_in_allowed_hours_current_hour(): void {
        $this->assertTrue(link_api::in_allowed_hours(''));
        $this->assertTrue(link_api::in_allowed_hours('0-0'));
        $this->assertTrue(link_api::in_allowed_hours('0-12,12-0'));
    }

    /**
     * The signed string is the contract shared with MooLoad : order of the fields and int casts.
     */
    public function test_signed_string(): void {
        $fields = [
            'protocol' => 1,
            'nonce' => 'abcdef0123456789',
            'wwwroot' => 'https://moodle.example.com',
            'timestamp' => 1700000000,
            'allowload' => true,
            'maxload' => '200',
            'allowedhours' => '20-6',
            'inallowedhours' => 0,
            // Fields out of the signature are ignored.
            'message' => 'whatever',
            'signature' => 'whatever',
        ];
        $this->assertSame(
            '1|abcdef0123456789|https://moodle.example.com|1700000000|1|200|20-6|0',
            link_api::signed_string($fields)
        );

        $fields['allowload'] = false;
        $fields['maxload'] = '';
        $fields['inallowedhours'] = true;
        $fields['allowedhours'] = '';
        $this->assertSame(
            '1|abcdef0123456789|https://moodle.example.com|1700000000|0|0||1',
            link_api::signed_string($fields)
        );
    }
}
