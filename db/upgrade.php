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
    if ($oldversion < 2026102200) {
        // Sites installed before the provisioning existed get the engine account the same way as a new install.
        \tool_mooload\local\provisioning::install();
        upgrade_plugin_savepoint(true, 2026102200, 'tool', 'mooload');
    }

    if ($oldversion < 2026102202) {
        // The load test category and the functions preparing the load test material come with this version.
        \tool_mooload\local\provisioning::install();
        upgrade_plugin_savepoint(true, 2026102202, 'tool', 'mooload');
    }

    if ($oldversion < 2026110502) {
        // The course reset web service comes with this version : the services descriptions are updated.
        \tool_mooload\local\provisioning::install();
        upgrade_plugin_savepoint(true, 2026110502, 'tool', 'mooload');
    }

    if ($oldversion < 2026111300) {
        // The environment web service (tool_mooload_get_environment) comes with this version.
        \tool_mooload\local\provisioning::install();
        upgrade_plugin_savepoint(true, 2026111300, 'tool', 'mooload');
    }

    if ($oldversion < 2026120300) {
        // The profiling web services (tool_mooload_get_profiling_status, _get_profiling_runs) come with this version.
        \tool_mooload\local\provisioning::install();
        upgrade_plugin_savepoint(true, 2026120300, 'tool', 'mooload');
    }

    return true;
}
