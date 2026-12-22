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
 * Library callbacks of tool_mooload.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Legacy after_config callback, for Moodle 4.3 only : from 4.4 the core\hook\after_config hook (db/hooks.php) replaces
 * it and this function is not called.
 */
function tool_mooload_after_config() {
    \tool_mooload\local\node::start_probe();
}

/**
 * Callback of the core profiling, called when a run has been stored : tags the run with the tag of its request.
 * @param stdClass $run the profiling record, with its raw data
 */
function tool_mooload_store_profiling_data($run) {
    \tool_mooload\profiling::tag_run((string) ($run->runid ?? ''));
}
