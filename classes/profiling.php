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
 * Profiling runs of the site (core profiling, table profiling), shared with MooLoad for the analysis of load tests.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload;

use Throwable;
use tool_mooload\local\node;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Reads the profiling runs stored by the core profiling (lib/xhprof/xhprof_moodle.php, table profiling).
 *
 * Two levels, each approved by the administrator (settings, both disabled by default) :
 * - profilingshare : list of the runs of a time range, with their totals (url without query string, wall time, CPU,
 *   calls, memory) ;
 * - profilingsharedata : full call graph of the runs (parent==>child function names and their counters).
 * The stored url never carries the query string ; the call graph only holds function names and counters.
 *
 * The core identifies a run by its script and its time only. The MooLoad injectors send a tag with each request
 * (X-Mooload-Probe header) ; it is copied to the comment of the run, so that each run can be attributed to the shot,
 * the step and the simulated user that fired the request.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class profiling {
    /** Profiling extensions known by the core, in the order the core uses them. */
    const EXTENSIONS = ['tideways_xhprof', 'tideways', 'xhprof'];

    /** Max runs returned per call without the call graph. */
    const MAX_RUNS = 500;

    /** Max runs returned per call with the call graph (each graph may weigh several hundred KB). */
    const MAX_RUNS_WITH_DATA = 20;

    /**
     * Valid tag of a request : ml:<shot>:<step>:<user>. Strict on purpose, as it comes from a request header and the
     * comment of a run is displayed by the profiling pages of the site.
     */
    const TAG_PATTERN = '/^ml:[A-Za-z0-9:._@-]{1,200}$/D';

    /** Light columns of the profiling table (never the data column). */
    const LIGHT_FIELDS = 'id, runid, url, totalexecutiontime, totalcputime, totalcalls, totalmemory, '.
        'runreference, runcomment, timecreated';

    /**
     * Whether the administrator shares the list of the runs.
     * @return bool
     */
    public static function is_shared(): bool {
        return !empty(get_config('tool_mooload', 'profilingshare'));
    }

    /**
     * Whether the administrator shares the call graphs (needs the list to be shared too).
     * @return bool
     */
    public static function is_data_shared(): bool {
        return self::is_shared() && !empty(get_config('tool_mooload', 'profilingsharedata'));
    }

    /**
     * Loaded profiling extensions with their version.
     * @return array [name => version]
     */
    public static function loaded_extensions(): array {
        $loaded = [];
        foreach (self::EXTENSIONS as $extension) {
            if (extension_loaded($extension)) {
                $loaded[$extension] = (string) phpversion($extension);
            }
        }
        return $loaded;
    }

    /**
     * Profiling status, for the front end to know whether profiling can be used and fetched.
     *
     * The availability, the activation and the sharing levels are always returned (no site data in them). The
     * configuration of the profiling and the stored runs window are returned only when the runs are shared.
     *
     * @return array
     */
    public static function status(): array {
        global $CFG, $DB;

        $extensions = self::loaded_extensions();
        $status = [
            'available' => !empty($extensions),
            'enabled' => !empty($extensions) && (!empty($CFG->profilingenabled) || !empty($CFG->earlyprofilingenabled)),
            'shared' => self::is_shared(),
            'datashared' => self::is_data_shared(),
            'tagged' => true,
            'extension' => (string) array_key_first($extensions),
            'extensionversion' => (string) reset($extensions),
            'config' => null,
            'runs' => null,
        ];

        if (!$status['shared']) {
            return $status;
        }

        $status['config'] = [
            'profilingenabled' => !empty($CFG->profilingenabled),
            'earlyprofilingenabled' => !empty($CFG->earlyprofilingenabled),
            'profilingautofrec' => (int) ($CFG->profilingautofrec ?? 0),
            'profilingslow' => (float) ($CFG->profilingslow ?? 0),
            'profilingallowme' => !empty($CFG->profilingallowme),
            'profilingallowall' => !empty($CFG->profilingallowall),
            'profilingincluded' => self::patterns($CFG->profilingincluded ?? ''),
            'profilingexcluded' => self::patterns($CFG->profilingexcluded ?? ''),
            'profilinglifetime' => (int) ($CFG->profilinglifetime ?? 0),
            'disableprofilingtodatabase' => !empty($CFG->disableprofilingtodatabase),
        ];

        $window = $DB->get_record_sql(
            'SELECT COUNT(id) AS total, MIN(timecreated) AS oldest, MAX(timecreated) AS newest FROM {profiling}'
        );
        $status['runs'] = [
            'total' => (int) $window->total,
            'oldest' => (int) $window->oldest,
            'newest' => (int) $window->newest,
        ];

        return $status;
    }

    /**
     * Runs created in a time range, oldest first.
     *
     * @param int $timestart first second of the range (included)
     * @param int $timeend last second of the range (included), 0 = now
     * @param bool $includedata adds the call graph of each run (needs profilingsharedata)
     * @param int $from offset in the range
     * @param int $limit max runs (capped to MAX_RUNS or MAX_RUNS_WITH_DATA)
     * @param string $urlprefix only the runs whose url starts with this prefix (empty = all)
     * @param string $tagprefix only the runs whose tag starts with this prefix (empty = all)
     * @param array $runids only these runs (empty = all)
     * @return array ['total' => runs in the range, 'from' => offset, 'runs' => [run]]
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public static function get_runs(
        int $timestart,
        int $timeend,
        bool $includedata,
        int $from,
        int $limit,
        string $urlprefix = '',
        string $tagprefix = '',
        array $runids = []
    ): array {
        global $DB;

        $timeend = $timeend > 0 ? $timeend : time();
        $max = $includedata ? self::MAX_RUNS_WITH_DATA : self::MAX_RUNS;
        $limit = ($limit <= 0 || $limit > $max) ? $max : $limit;
        $from = max(0, $from);

        $select = 'timecreated >= :timestart AND timecreated <= :timeend';
        $params = ['timestart' => $timestart, 'timeend' => $timeend];
        if ($urlprefix !== '') {
            $select .= ' AND '.$DB->sql_like('url', ':urlprefix', true, true);
            $params['urlprefix'] = $DB->sql_like_escape($urlprefix).'%';
        }

        if ($tagprefix !== '') {
            $select .= ' AND '.$DB->sql_like('runcomment', ':tagprefix', true, true);
            $params['tagprefix'] = $DB->sql_like_escape($tagprefix).'%';
        }
        if (!empty($runids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($runids, SQL_PARAMS_NAMED, 'run');
            $select .= ' AND runid '.$insql;
            $params += $inparams;
        }

        $total = $DB->count_records_select('profiling', $select, $params);
        $records = $DB->get_records_select(
            'profiling',
            $select,
            $params,
            'timecreated ASC, id ASC',
            self::LIGHT_FIELDS,
            $from,
            $limit
        );

        $runs = [];
        foreach ($records as $record) {
            $run = [
                'runid' => $record->runid,
                'url' => $record->url,
                'timecreated' => (int) $record->timecreated,
                'totalexecutiontime' => (int) $record->totalexecutiontime,
                'totalcputime' => (int) $record->totalcputime,
                'totalcalls' => (int) $record->totalcalls,
                'totalmemory' => (int) $record->totalmemory,
                'runreference' => !empty($record->runreference),
                'runcomment' => (string) $record->runcomment,
                'data' => '',
            ];
            if ($includedata) {
                $run['data'] = self::get_run_data($record->runid);
            }
            $runs[] = $run;
        }

        return ['total' => $total, 'from' => $from, 'runs' => $runs];
    }

    /**
     * Call graph of a run, JSON encoded ({"parent==>child": {"ct":..,"wt":..,"cpu":..,"mu":..,"pmu":..}}).
     *
     * The stored data is decoded here (serialized PHP, gz compressed or not, base64) without allowing any class, and
     * sent as JSON : the receiver never has to unserialize data coming from another site.
     *
     * @param string $runid
     * @return string JSON, empty if the data cannot be decoded
     */
    public static function get_run_data(string $runid): string {
        global $DB;

        $raw = $DB->get_field('profiling', 'data', ['runid' => $runid]);
        if ($raw === false || $raw === null || $raw === '') {
            return '';
        }
        $decoded = base64_decode($raw);
        $uncompressed = @gzuncompress($decoded);
        if ($uncompressed !== false) {
            $decoded = $uncompressed;
        }
        $info = @unserialize_object($decoded, ['allowed_classes' => false]);
        if (!is_array($info)) {
            return '';
        }
        $json = json_encode($info, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return $json === false ? '' : $json;
    }

    /**
     * Tags a run the core has just stored with the tag of its request. Never throws : it runs at the end of a page.
     * Nothing is done when the runs are not shared, nor for a request without a valid tag.
     * @param string $runid
     */
    public static function tag_run(string $runid): void {
        global $DB;

        try {
            $tag = (string) ($_SERVER[node::PROBE_REQUEST_HEADER] ?? '');
            if (!preg_match(self::TAG_PATTERN, $tag) || !self::is_shared()) {
                return;
            }
            $DB->set_field('profiling', 'runcomment', $tag, ['runid' => $runid]);
        } catch (Throwable $e) {
            unset($e);
        }
    }

    /**
     * Splits a pattern setting (one pattern per line or comma separated).
     * @param string $value
     * @return array
     */
    protected static function patterns(string $value): array {
        return array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $value))));
    }
}
