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
 * Privacy null provider for tool_mooload.
 *
 * This plugin collects **host-level system metrics only** (CPU, memory,
 * network I/O, process count).  It does not store, transmit, or process
 * any personally-identifiable information about Moodle users.
 *
 * Implementing \core_privacy\local\metadata\null_provider satisfies the
 * Moodle privacy API requirement and signals to the Privacy and Policies
 * tool that the plugin holds no user data.  This declaration is also a
 * prerequisite for Moodle Marketplace approval.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\privacy;

use core_privacy\local\metadata\null_provider;

/**
 * Privacy provider declaring that tool_mooload holds no user data.
 */
class provider implements null_provider {
    /**
     * Return the language-string key that describes why no user data is stored.
     *
     * The string 'privacy:metadata' must exist in lang/en/tool_mooload.php.
     *
     * @return string  Component-relative string identifier.
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
