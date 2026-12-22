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
 * Web services giving MooLoad the profiling status and the profiling runs of the site.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\external;

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

// Moodle 4.1 : aliases of the core_external classes (loads lib/externallib.php).
require_once(__DIR__.'/../../externallib_compat.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use context_system;
use tool_mooload\profiling;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Profiling status (always answered) and profiling runs (only if the administrator shares them).
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class profiling_api extends external_api {
    /**
     * Parameters of get_profiling_status.
     * @return external_function_parameters
     */
    public static function get_profiling_status_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Whether a profiling extension is loaded, whether profiling is enabled and what the administrator shares.
     * @return array
     */
    public static function get_profiling_status(): array {
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('tool/mooload:readmetrics', $context);

        $status = profiling::status();
        return [
            'available' => $status['available'],
            'enabled' => $status['enabled'],
            'shared' => $status['shared'],
            'datashared' => $status['datashared'],
            'tagged' => $status['tagged'],
            'extension' => $status['extension'],
            'extensionversion' => $status['extensionversion'],
            'config' => $status['config'] === null ? '' : json_encode($status['config'], JSON_UNESCAPED_SLASHES),
            'runstotal' => $status['runs']['total'] ?? 0,
            'runsoldest' => $status['runs']['oldest'] ?? 0,
            'runsnewest' => $status['runs']['newest'] ?? 0,
        ];
    }

    /**
     * Return value of get_profiling_status.
     * @return external_single_structure
     */
    public static function get_profiling_status_returns(): external_single_structure {
        return new external_single_structure([
            'available' => new external_value(PARAM_BOOL, 'A profiling extension (tideways_xhprof, tideways, xhprof) is loaded.'),
            'enabled' => new external_value(PARAM_BOOL, 'Profiling is available and enabled (profilingenabled or '.
                'earlyprofilingenabled).'),
            'shared' => new external_value(PARAM_BOOL, 'The administrator shares the profiling runs (list and totals).'),
            'datashared' => new external_value(PARAM_BOOL, 'The administrator also shares the call graphs of the runs.'),
            'tagged' => new external_value(PARAM_BOOL, 'The runs are tagged with the tag sent by the MooLoad injectors.'),
            'extension' => new external_value(PARAM_ALPHANUMEXT, 'Profiling extension in use (empty if none).'),
            'extensionversion' => new external_value(PARAM_TEXT, 'Version of the extension in use (empty if none).'),
            'config' => new external_value(PARAM_RAW, 'JSON encoded profiling settings (empty if the runs are not shared).'),
            'runstotal' => new external_value(PARAM_INT, 'Number of stored runs (0 if the runs are not shared).'),
            'runsoldest' => new external_value(PARAM_INT, 'Creation time of the oldest stored run (0 if none or not shared).'),
            'runsnewest' => new external_value(PARAM_INT, 'Creation time of the newest stored run (0 if none or not shared).'),
        ]);
    }

    /**
     * Parameters of get_profiling_runs.
     * @return external_function_parameters
     */
    public static function get_profiling_runs_parameters(): external_function_parameters {
        return new external_function_parameters([
            'timestart' => new external_value(PARAM_INT, 'First second of the range (included).'),
            'timeend' => new external_value(PARAM_INT, 'Last second of the range (included), 0 = now.', VALUE_DEFAULT, 0),
            'includedata' => new external_value(PARAM_BOOL, 'Adds the call graph of each run (needs the call graphs '.
                'to be shared).', VALUE_DEFAULT, false),
            'from' => new external_value(PARAM_INT, 'Offset in the range (pagination).', VALUE_DEFAULT, 0),
            'limit' => new external_value(PARAM_INT, 'Max runs (0 = max : '.profiling::MAX_RUNS.' without call graph, '.
                profiling::MAX_RUNS_WITH_DATA.' with).', VALUE_DEFAULT, 0),
            'urlprefix' => new external_value(PARAM_RAW_TRIMMED, 'Only the runs whose url starts with this prefix '.
                '(e.g. /mod/quiz/), empty = all.', VALUE_DEFAULT, ''),
            'tagprefix' => new external_value(PARAM_RAW_TRIMMED, 'Only the runs whose tag (comment) starts with this '.
                'prefix, empty = all.', VALUE_DEFAULT, ''),
            'runids' => new external_multiple_structure(new external_value(PARAM_ALPHANUM, 'Run id.'), 'Only these runs, '.
                'empty = all.', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Profiling runs of a time range. Refused if the administrator does not share them. Every call that returns runs
     * is logged (event profiling_shared).
     *
     * @param int $timestart
     * @param int $timeend
     * @param bool $includedata
     * @param int $from
     * @param int $limit
     * @param string $urlprefix
     * @param string $tagprefix
     * @param array $runids
     * @return array
     */
    public static function get_profiling_runs(
        int $timestart,
        int $timeend = 0,
        bool $includedata = false,
        int $from = 0,
        int $limit = 0,
        string $urlprefix = '',
        string $tagprefix = '',
        array $runids = []
    ): array {
        $params = self::validate_parameters(self::get_profiling_runs_parameters(), [
            'timestart' => $timestart,
            'timeend' => $timeend,
            'includedata' => $includedata,
            'from' => $from,
            'limit' => $limit,
            'urlprefix' => $urlprefix,
            'tagprefix' => $tagprefix,
            'runids' => $runids,
        ]);
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('tool/mooload:readmetrics', $context);

        if (!profiling::is_shared()) {
            throw new \moodle_exception('profilingnotshared', 'tool_mooload');
        }
        if ($params['includedata'] && !profiling::is_data_shared()) {
            throw new \moodle_exception('profilingdatanotshared', 'tool_mooload');
        }

        $result = profiling::get_runs(
            $params['timestart'],
            $params['timeend'],
            $params['includedata'],
            $params['from'],
            $params['limit'],
            $params['urlprefix'],
            $params['tagprefix'],
            $params['runids']
        );

        if (!empty($result['runs'])) {
            $event = \tool_mooload\event\profiling_shared::create([
                'context' => $context,
                'other' => [
                    'timestart' => $params['timestart'],
                    'timeend' => $params['timeend'],
                    'runs' => count($result['runs']),
                    'includedata' => (int) $params['includedata'],
                ],
            ]);
            $event->trigger();
        }

        return $result;
    }

    /**
     * Return value of get_profiling_runs.
     * @return external_single_structure
     */
    public static function get_profiling_runs_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Number of runs in the range (all pages).'),
            'from' => new external_value(PARAM_INT, 'Offset of this page.'),
            'runs' => new external_multiple_structure(new external_single_structure([
                'runid' => new external_value(PARAM_ALPHANUM, 'Run id.'),
                'url' => new external_value(PARAM_RAW, 'Profiled script, without wwwroot nor query string.'),
                'timecreated' => new external_value(PARAM_INT, 'Creation time of the run.'),
                'totalexecutiontime' => new external_value(PARAM_INT, 'Wall time (microseconds).'),
                'totalcputime' => new external_value(PARAM_INT, 'CPU time (microseconds).'),
                'totalcalls' => new external_value(PARAM_INT, 'Number of function calls.'),
                'totalmemory' => new external_value(PARAM_INT, 'Memory used (bytes).'),
                'runreference' => new external_value(PARAM_BOOL, 'Reference run (kept by the purge).'),
                'runcomment' => new external_value(PARAM_TEXT, 'Comment of the run.'),
                'data' => new external_value(PARAM_RAW, 'JSON encoded call graph (empty if not requested).'),
            ])),
        ]);
    }
}
