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
 * Post install steps of tool_mooload : provisioning of the MooLoad engine account.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Creates the engine account, authorises it on the web service, gives it its roles and its initial token.
 * The token is not displayed here : it is listed in Site administration > Server > Web services > Manage tokens.
 *
 * @return bool
 */
function xmldb_tool_mooload_install() {
    \tool_mooload\local\provisioning::install();
    return true;
}

/**
 * Replays the provisioning when an install was interrupted. The sequence is idempotent.
 *
 * @return bool
 */
function xmldb_tool_mooload_install_recovery() {
    return xmldb_tool_mooload_install();
}
