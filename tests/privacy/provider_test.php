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

namespace tool_mooload\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use tool_mooload\local\material;

/**
 * Tests of the privacy provider.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\privacy\provider
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The preference, the files and the external service are declared, with existing strings.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('tool_mooload'))->get_collection();
        $this->assertCount(3, $items);
        foreach ($items as $item) {
            $strings = array_merge([$item->get_summary()], array_values($item->get_privacy_fields() ?? []));
            foreach ($strings as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'tool_mooload'), $string);
            }
        }
    }

    /**
     * Only the test users have a preference to export.
     */
    public function test_export_user_preferences(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $context = \context_system::instance();

        provider::export_user_preferences($user->id);
        $this->assertFalse(writer::with_context($context)->has_any_data());

        material::mark_user((int)$user->id);
        provider::export_user_preferences($user->id);
        $preferences = writer::with_context($context)->get_user_preferences('tool_mooload');
        $this->assertEquals(1, $preferences->{material::USERPREFERENCE}->value);
    }
}
