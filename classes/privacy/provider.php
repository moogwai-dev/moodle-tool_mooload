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

/**
 * Privacy provider for tool_mooload.
 *
 * The plugin marks the test accounts it creates with a user preference. The users file it receives is deleted at the
 * end of its import, or after one day when the import is never completed. The answers of its web services may name the
 * test accounts, and the scripts of the profiled requests when the administrator shares them.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use tool_mooload\local\material;

/**
 * Privacy provider : metadata and user preference.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describes the personal data handled by the plugin.
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(material::USERPREFERENCE, 'privacy:metadata:preference:testuser');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        $collection->add_external_location_link('mooload', [
            'testaccount' => 'privacy:metadata:mooload:testaccount',
            'profilingurl' => 'privacy:metadata:mooload:profilingurl',
        ], 'privacy:metadata:mooload');
        return $collection;
    }

    /**
     * Exports the user preference.
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        $value = get_user_preferences(material::USERPREFERENCE, null, $userid);
        if ($value !== null) {
            writer::export_user_preference(
                'tool_mooload',
                material::USERPREFERENCE,
                $value,
                get_string('privacy:metadata:preference:testuser', 'tool_mooload')
            );
        }
    }
}
