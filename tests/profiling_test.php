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

namespace tool_mooload;

/**
 * Tests of the profiling sharing helpers.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\profiling
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class profiling_test extends \advanced_testcase {
    /**
     * Splits a pattern setting through the protected helper.
     * @param string $value
     * @return array
     */
    protected static function patterns(string $value): array {
        $method = new \ReflectionMethod(profiling::class, 'patterns');
        return $method->invoke(null, $value);
    }

    /**
     * Patterns are separated by new lines or commas, trimmed, empty ones dropped.
     */
    public function test_patterns(): void {
        $this->assertSame([], self::patterns(''));
        $this->assertSame([], self::patterns(" \n , \n"));
        $this->assertSame(['/course/view.php'], self::patterns('/course/view.php'));
        $this->assertSame(
            ['/course/*', '/mod/quiz/*', '/my/', '/login/index.php'],
            self::patterns(" /course/* , /mod/quiz/*\n\n/my/,,\r\n/login/index.php ")
        );
    }

    /**
     * The call graphs are shared only when the list of the runs is shared too.
     */
    public function test_sharing_levels(): void {
        $this->resetAfterTest();

        set_config('profilingshare', 0, 'tool_mooload');
        set_config('profilingsharedata', 1, 'tool_mooload');
        $this->assertFalse(profiling::is_shared());
        $this->assertFalse(profiling::is_data_shared());

        set_config('profilingshare', 1, 'tool_mooload');
        set_config('profilingsharedata', 0, 'tool_mooload');
        $this->assertTrue(profiling::is_shared());
        $this->assertFalse(profiling::is_data_shared());

        set_config('profilingsharedata', 1, 'tool_mooload');
        $this->assertTrue(profiling::is_data_shared());
    }

    /**
     * Only the known profiling extensions are reported, with their version.
     */
    public function test_loaded_extensions(): void {
        $loaded = profiling::loaded_extensions();
        foreach ($loaded as $name => $version) {
            $this->assertContains($name, profiling::EXTENSIONS);
            $this->assertTrue(extension_loaded($name));
            $this->assertIsString($version);
        }
    }
}
