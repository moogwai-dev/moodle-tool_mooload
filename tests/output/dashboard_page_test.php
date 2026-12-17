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

namespace tool_mooload\output;

/**
 * Tests of the formatting helpers of the metrics dashboard.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\output\dashboard_page
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dashboard_page_test extends \advanced_testcase {
    /**
     * Byte counts and their display. Keep in line with formatBytes() in amd/src/dashboard.js.
     * @return array
     */
    public static function format_bytes_provider(): array {
        return [
            'unavailable' => [-1, '—'],
            'zero' => [0, '0 B'],
            'bytes' => [1023, '1023 B'],
            'one KB' => [1024, '1 KB'],
            'KB' => [1536, '1.5 KB'],
            'one MB' => [1048576, '1 MB'],
            'MB' => [5 * 1048576 + 104858, '5.1 MB'],
            'one GB' => [1073741824, '1 GB'],
            'GB' => [1610612736, '1.5 GB'],
            'GB, two decimals' => [1073741824 + 13421773, '1.01 GB'],
        ];
    }

    /**
     * Test format_bytes().
     *
     * @dataProvider format_bytes_provider
     * @param int $bytes
     * @param string $expected
     */
    public function test_format_bytes(int $bytes, string $expected): void {
        $this->assertSame($expected, dashboard_page::format_bytes($bytes));
    }

    /**
     * Calls a protected static method of the dashboard page.
     * @param string $name
     * @param array $args
     * @return mixed
     */
    protected static function call(string $name, array $args) {
        $method = new \ReflectionMethod(dashboard_page::class, $name);
        return $method->invokeArgs(null, $args);
    }

    /**
     * The colour class follows the thresholds, which are exclusive.
     */
    public function test_percent_class(): void {
        $this->assertSame('text-success', self::call('percent_class', [10.0, 90, 70]));
        $this->assertSame('text-success', self::call('percent_class', [70.0, 90, 70]));
        $this->assertSame('text-warning', self::call('percent_class', [70.1, 90, 70]));
        $this->assertSame('text-warning', self::call('percent_class', [90.0, 90, 70]));
        $this->assertSame('text-danger', self::call('percent_class', [90.5, 90, 70]));
    }

    /**
     * A negative throughput is not measured yet.
     */
    public function test_format_rate(): void {
        $this->assertSame('—', self::call('format_rate', [-1.0]));
        $this->assertSame('0 B/s', self::call('format_rate', [0.0]));
        $this->assertSame('2 KB/s', self::call('format_rate', [2048.0]));
    }
}
