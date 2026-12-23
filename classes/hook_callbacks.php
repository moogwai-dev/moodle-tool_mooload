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
 * Hook callbacks of tool_mooload.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload;

// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Hook callbacks.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class hook_callbacks {
    /**
     * Starts the page probe as soon as the configuration is loaded.
     * @param \core\hook\after_config $hook the hook (signature imposed by the hook manager, not used)
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public static function after_config(\core\hook\after_config $hook): void {
        \tool_mooload\local\node::start_probe();
    }
}
