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
 * Capability definitions for tool_mooload.
 *
 * A dedicated capability keeps metric access separate from any existing
 * administrative role, so a site admin can grant the web-service user only
 * the minimum privilege needed.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // Capability tool/mooload:readmetrics.
    /*
     * Grants the holder the right to call the get_metrics web-service function.
     * Assign this to the dedicated web-service user account (or a custom role)
     * in the system context.
     */
    'tool/mooload:readmetrics' => [
        'captype'      => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            // Only site managers get it by default; ordinary users never do.
            'manager' => CAP_ALLOW,
        ],
    ],

    // Capability tool/mooload:setuptests.
    /*
     * Grants the holder the right to prepare the load test material : commit uploaded files, restore the test
     * courses and create the test users. The core capabilities of each operation are required as well.
     */
    'tool/mooload:setuptests' => [
        'riskbitmask'  => RISK_SPAM | RISK_PERSONAL | RISK_XSS | RISK_DATALOSS,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager' => CAP_ALLOW,
        ],
    ],
];
