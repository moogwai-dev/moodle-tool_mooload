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
 * External web-service implementation for tool_mooload.
 *
 * This class is a pure sensor: it collects host metrics and returns them to
 * the caller. No data is stored inside Moodle; persistence is the caller's
 * responsibility (e.g. the Moogwai load-testing engine stores snapshots in
 * its own database).
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\external;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

defined('MOODLE_INTERNAL') || die();

// phpcs:disable moodle.Commenting.ValidTags.Invalid

// Moodle 4.1 : aliases of the core_external classes (loads lib/externallib.php).
require_once(__DIR__.'/../../externallib_compat.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use tool_mooload\metrics;
use context_system;

/**
 * External API class exposing host system metrics over Moodle web services.
 *
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class metrics_api extends external_api {
    // Parameter description.

    /**
     * Get function signature.
     */
    public static function get_metrics_parameters(): external_function_parameters {
        return new external_function_parameters([
            'include_loopback' => new external_value(
                PARAM_BOOL,
                'Include the loopback (lo) interface in network statistics.',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Function impleentation
     * @param bool $includeloopback
     */
    public static function get_metrics(bool $includeloopback = false): array {
        $params = self::validate_parameters(
            self::get_metrics_parameters(),
            ['include_loopback' => $includeloopback]
        );
        $includeloopback = (bool)$params['include_loopback'];

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('tool/mooload:readmetrics', $context);

        // Collect.
        $collector = new metrics();
        /*
         * Single collection pass: reading network stats twice would overwrite the
         * MUC snapshot and make the second delta meaningless (dt ~ 0).
         */
        $data      = $collector->collect_all($includeloopback);

        // Build return array.
        $cpu     = $data->cpu_percent;
        $memory  = $data->memory;
        $load    = $data->load_avg;
        $procs   = $data->processes;
        $network = $data->network;

        $result = [
            'timestamp'   => $data->timestamp,
            'cpu_percent' => ($cpu !== null && $cpu >= 0) ? $cpu : -1.0,
            'error'       => $collector->lasterror ?? '',
            'hostname'    => substr((string)(gethostname() ?: ''), 0, 64),
            'nodeid'      => \tool_mooload\local\node::get_id(),
        ];

        $result['memory'] = $memory ? [
            'total'        => $memory->total,
            'available'    => $memory->available,
            'used'         => $memory->used,
            'used_percent' => $memory->used_percent,
        ] : ['total' => -1, 'available' => -1, 'used' => -1, 'used_percent' => -1.0];

        $result['load_avg'] = $load
            ? ['avg1' => $load->avg1, 'avg5' => $load->avg5, 'avg15' => $load->avg15]
            : ['avg1' => -1.0, 'avg5' => -1.0, 'avg15' => -1.0];

        $result['processes'] = $procs ? [
            'total'   => $procs->total,
            'running' => $procs->running,
            'blocked' => $procs->blocked,
        ] : ['total' => -1, 'running' => -1, 'blocked' => -1];

        $netlist = [];
        if ($network !== null) {
            foreach ($network as $iface => $stats) {
                $netlist[] = [
                    'interface'      => $iface,
                    'rx_bytes'       => $stats->rx_bytes,
                    'rx_packets'     => $stats->rx_packets,
                    'rx_errors'      => $stats->rx_errors,
                    'rx_dropped'     => $stats->rx_dropped,
                    'tx_bytes'       => $stats->tx_bytes,
                    'tx_packets'     => $stats->tx_packets,
                    'tx_errors'      => $stats->tx_errors,
                    'tx_dropped'     => $stats->tx_dropped,
                    'delta_rx_bytes' => $stats->delta_rx_bytes,
                    'delta_tx_bytes' => $stats->delta_tx_bytes,
                    'delta_seconds'  => $stats->delta_seconds,
                    'rx_bps'         => $stats->rx_bps,
                    'tx_bps'         => $stats->tx_bps,
                ];
            }
        }
        $result['network'] = $netlist;

        // Live counters (PHP-FPM, database), only when the administrator shares the runtime category.
        $runtime = \tool_mooload\environment::runtime_counters();
        if ($runtime !== null) {
            $result['runtime'] = $runtime;
        }

        return $result;
    }

    /**
     * Return value description.
     */
    public static function get_metrics_returns(): external_single_structure {

        $ifacestruct = new external_single_structure([
            'interface'      => new external_value(PARAM_TEXT, 'Interface name.'),
            'rx_bytes'       => new external_value(PARAM_INT, 'Total bytes received since boot.'),
            'rx_packets'     => new external_value(PARAM_INT, 'Total packets received since boot.'),
            'rx_errors'      => new external_value(PARAM_INT, 'Receive errors since boot.'),
            'rx_dropped'     => new external_value(PARAM_INT, 'Dropped receive packets since boot.'),
            'tx_bytes'       => new external_value(PARAM_INT, 'Total bytes transmitted since boot.'),
            'tx_packets'     => new external_value(PARAM_INT, 'Total packets transmitted since boot.'),
            'tx_errors'      => new external_value(PARAM_INT, 'Transmit errors since boot.'),
            'tx_dropped'     => new external_value(PARAM_INT, 'Dropped transmit packets since boot.'),
            'delta_rx_bytes' => new external_value(PARAM_INT, 'Bytes received since last call. -1 on first call.'),
            'delta_tx_bytes' => new external_value(PARAM_INT, 'Bytes transmitted since last call. -1 on first call.'),
            'delta_seconds'  => new external_value(PARAM_FLOAT, 'Interval between snapshots (s). -1 on first call.'),
            'rx_bps'         => new external_value(PARAM_FLOAT, 'Receive throughput bytes/s. -1 on first call.'),
            'tx_bps'         => new external_value(PARAM_FLOAT, 'Transmit throughput bytes/s. -1 on first call.'),
        ], 'Statistics for one network interface.');

        return new external_single_structure([

            'timestamp'   => new external_value(PARAM_INT, 'Unix timestamp of the snapshot.'),
            'cpu_percent' => new external_value(PARAM_FLOAT, 'CPU usage 0-100. -1 if /proc/stat is unavailable.'),

            'memory' => new external_single_structure([
                'total'        => new external_value(PARAM_INT, 'Total RAM bytes. -1 if unavailable.'),
                'available'    => new external_value(PARAM_INT, 'Available RAM bytes. -1 if unavailable.'),
                'used'         => new external_value(PARAM_INT, 'Used RAM bytes. -1 if unavailable.'),
                'used_percent' => new external_value(PARAM_FLOAT, 'RAM usage %. -1 if unavailable.'),
            ], 'Memory usage.'),

            'load_avg' => new external_single_structure([
                'avg1'  => new external_value(PARAM_FLOAT, '1-min load average. -1 if unavailable.'),
                'avg5'  => new external_value(PARAM_FLOAT, '5-min load average. -1 if unavailable.'),
                'avg15' => new external_value(PARAM_FLOAT, '15-min load average. -1 if unavailable.'),
            ], 'System load averages.'),

            'processes' => new external_single_structure([
                'total'   => new external_value(PARAM_INT, 'Total PIDs. -1 if unavailable.'),
                'running' => new external_value(PARAM_INT, 'Runnable processes. -1 if unavailable.'),
                'blocked' => new external_value(PARAM_INT, 'I/O-blocked processes. -1 if unavailable.'),
            ], 'Process count.'),

            'network' => new external_multiple_structure(
                $ifacestruct,
                'Per-interface network I/O. Empty if /proc/net/dev is unavailable.'
            ),

            'error' => new external_value(
                PARAM_TEXT,
                'Non-empty if any metric could not be collected.',
                VALUE_OPTIONAL,
                ''
            ),
            'hostname' => new external_value(
                PARAM_TEXT,
                'Name of the host that produced the snapshot (cluster nodes).',
                VALUE_OPTIONAL,
                ''
            ),
            'nodeid' => new external_value(
                PARAM_ALPHANUM,
                'Stable id of the node that produced the snapshot (salted hash of the host name).',
                VALUE_OPTIONAL,
                ''
            ),
            'runtime' => new external_single_structure([
                'fpm_active' => new external_value(PARAM_INT, 'PHP-FPM active processes. -1 if unavailable.'),
                'fpm_idle' => new external_value(PARAM_INT, 'PHP-FPM idle processes. -1 if unavailable.'),
                'fpm_total' => new external_value(PARAM_INT, 'PHP-FPM total processes. -1 if unavailable.'),
                'fpm_queue' => new external_value(PARAM_INT, 'PHP-FPM listen queue. -1 if unavailable.'),
                'fpm_maxchildren' => new external_value(
                    PARAM_INT,
                    'PHP-FPM max children reached (cumulative). -1 if unavailable.'
                ),
                'fpm_slow' => new external_value(PARAM_INT, 'PHP-FPM slow requests (cumulative). -1 if unavailable.'),
                'db_threads' => new external_value(PARAM_INT, 'Database connections. -1 if unavailable.'),
                'db_running' => new external_value(PARAM_INT, 'Database active queries. -1 if unavailable.'),
                'db_queries' => new external_value(
                    PARAM_INT,
                    'Database queries (MySQL) or transactions (PostgreSQL), cumulative. -1 if unavailable.'
                ),
                'db_slow' => new external_value(PARAM_INT, 'Database slow queries (MySQL), cumulative. -1 if unavailable.'),
            ], 'Live counters, present only when the administrator shares the runtime category.', VALUE_OPTIONAL),
        ]);
    }
}
