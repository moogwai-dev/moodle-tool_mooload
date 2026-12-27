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
 * Upgrade steps of tool_mooload.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * @param int $oldversion the version the plugin is upgraded from.
 * @return bool
 */
function xmldb_tool_mooload_upgrade($oldversion) {
    if ($oldversion < 2026122700) {
        // The users files, which may hold passwords, are no longer kept after the import.
        get_file_storage()->delete_area_files(context_system::instance()->id, 'tool_mooload', 'testusers');
        upgrade_plugin_savepoint(true, 2026122700, 'tool', 'mooload');
    }

    return true;
}
