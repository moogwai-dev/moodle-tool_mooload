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
 * Plugin version metadata.
 *
 * This admin tool exposes a Moodle web-service endpoint that collects
 * real-time system metrics (CPU load, memory usage) from the host running
 * Moodle, so that external load-testing tools (e.g. Moogwai) can monitor
 * server health during a test run. It also expose webservice allowing the test tool
 * to install test material and test users in moodle.
 *
 * @package     tool_mooload
 * @author      2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2026 Valery Fremaux <https://www.activeprolearn.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'tool_mooload';   // Frankenstyle name.
$plugin->version   = 2026120401;          // YYYYMMDDXX – bump on every release.
$plugin->requires  = 2023100900;          // Minimum Moodle core version (4.3).
$plugin->maturity  = MATURITY_RC;      // Change to MATURITY_STABLE before marketplace submission.
$plugin->release   = '5.1.0025';
$plugin->supported = [501, 503];

// Non moodle attributes.
$plugin->codeincrement = '5.1.0029';
$plugin->privacy = 'public';
