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
 * MUC (Moodle Universal Cache) area definitions for tool_mooload.
 *
 * The "metrics" application cache holds a brief snapshot of /proc/stat CPU
 * counters between web-service calls.  Using an application cache (not a
 * session cache) means that all PHP workers on the same host share the same
 * snapshot, which improves the accuracy of the CPU-delta calculation when
 * requests arrive from different workers.
 *
 * The TTL is kept deliberately short (default 5 s, configurable in settings)
 * so the snapshot stays fresh enough to give meaningful CPU deltas without
 * hammering the /proc filesystem.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$definitions = [

    // Metrics.
    /*
     * Application-level cache (shared across all users and sessions).
     * Stores a single CPU-jiffies snapshot array under the key 'cpu_snapshot'.
     */
    'metrics' => [
        'mode'           => cache_store::MODE_APPLICATION,
        /*
         * 5-second TTL gives a reasonable balance between accuracy and I/O.
         * The admin can override this in the plugin settings.
         */
        'ttl'            => 5,
        // No user-specific data – the snapshot is the same for every caller.
        'simplekeys'     => true,
        'simpledata'     => true,
        // Invalidate when the plugin is upgraded.
        'invalidationevents' => ['tool_mooload_upgrade'],
    ],
];
