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
 * Identity of the cluster node serving the request, and per request probe headers.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\local;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use Throwable;

/**
 * Node identity and page probe.
 *
 * Behind a load balancer every request may be served by another node. The node id lets MooLoad attribute each
 * metrics sample and each request of a scenario to the node that served it. It is a salted hash of the host name :
 * stable for a node, it reveals neither the host name nor the address.
 *
 * Page probe : when the administrator shares the pageprobe category and the request carries the X-Mooload-Probe
 * header (sent by the MooLoad injectors only), the response gets :
 * - X-Mooload-Node : the node id (sent at once) ;
 * - X-Mooload-Mem : the peak memory used by the request, in bytes ;
 * - X-Mooload-Time : the time spent by PHP on the request, in milliseconds ;
 * - X-Mooload-Db : the number of database queries of the request.
 * The last three are only known at the end of the request : the response is buffered so that headers can still be
 * added when the buffer is flushed. When a script flushes its output earlier (NO_OUTPUT_BUFFERING, progress pages),
 * they are missing.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class node {
    /** Request header asking for the probe headers. */
    const PROBE_REQUEST_HEADER = 'HTTP_X_MOOLOAD_PROBE';

    /** Length of the node id (hex chars). */
    const NODEID_LENGTH = 12;

    /** @var string|null cached node id. */
    protected static $nodeid = null;

    /**
     * The id of the node running this PHP process.
     * @return string
     */
    public static function get_id(): string {
        if (self::$nodeid === null) {
            $hostname = (string) (gethostname() ?: php_uname('n'));
            self::$nodeid = substr(hash('sha256', get_site_identifier().'|'.$hostname), 0, self::NODEID_LENGTH);
        }
        return self::$nodeid;
    }

    /**
     * Should the probe headers be added to this request ?
     * @return bool
     */
    public static function probe_requested(): bool {
        if (CLI_SCRIPT || empty($_SERVER[self::PROBE_REQUEST_HEADER]) || headers_sent()) {
            return false;
        }
        return \tool_mooload\environment::is_shared('pageprobe');
    }

    /**
     * Starts the page probe (after_config hook). Never throws : the page must not fail because of the probe.
     */
    public static function start_probe(): void {
        try {
            if (!self::probe_requested()) {
                return;
            }
            header('X-Mooload-Node: '.self::get_id());
            if (defined('NO_OUTPUT_BUFFERING') && NO_OUTPUT_BUFFERING) {
                // The script streams its output : buffering it would break it.
                return;
            }
            ob_start([self::class, 'flush_probe']);
        } catch (Throwable $e) {
            unset($e);
        }
    }

    /**
     * Output handler : adds the end of request headers when the buffer is finally flushed.
     * @param string $buffer
     * @param int $phase PHP_OUTPUT_HANDLER_* flags
     * @return string the buffer, unchanged
     */
    public static function flush_probe(string $buffer, int $phase): string {
        global $DB;

        if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || headers_sent()) {
            return $buffer;
        }
        header('X-Mooload-Mem: '.memory_get_peak_usage());
        if (!empty($_SERVER['REQUEST_TIME_FLOAT'])) {
            header('X-Mooload-Time: '.round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000));
        }
        if (isset($DB) && method_exists($DB, 'perf_get_queries')) {
            header('X-Mooload-Db: '.(int) $DB->perf_get_queries());
        }
        return $buffer;
    }
}
