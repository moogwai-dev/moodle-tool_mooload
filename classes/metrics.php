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
 * System metric collection for tool_mooload.
 *
 * All methods read kernel-exported data from the /proc virtual filesystem
 * (Linux only) and from PHP built-ins that are available cross-platform.
 * On non-Linux hosts most methods return null and set an explanatory
 * message in $this->lasterror.
 *
 * CPU usage is calculated as a delta between two /proc/stat snapshots.
 * The first snapshot is stored in the Moodle Universal Cache (MUC) so
 * that subsequent HTTP requests within the same PHP process or across
 * different PHP workers can all contribute to an accurate reading.
 *
 * Usage example:
 *   $collector = new \tool_mooload\metrics();
 *   $data = $collector->collect_all();
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload;

// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Collects host system metrics using /proc and PHP built-ins.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class metrics {
    // MUC cache keys.

    /** Cache area name (defined in db/caches.php). */
    const CACHE_AREA = 'tool_mooload';

    /** Cache key for the previous CPU /proc/stat snapshot. */
    const CACHE_KEY_CPU_SNAP = 'cpu_snapshot';

    /** Cache key for the previous network counters snapshot. */
    const CACHE_KEY_NET_SNAP = 'net_snapshot';

    /** In-request CPU sampling duration (µs) used when no cached snapshot is usable. */
    const CPU_SAMPLE_USEC = 250000;

    /** Minimum jiffies between two snapshots for a meaningful CPU reading. */
    const CPU_MIN_JIFFIES = 10;

    // Internal state.

    /** @var string|null Last error message, or null if everything was fine. */
    public ?string $lasterror = null;

    // Public API.

    /**
     * Collect all available metrics and return them as a plain object.
     * @param bool $includeloopback if true add network stats through the loopback interface (127.0.0.1)
     * @return \stdClass  Keys: cpu_percent, memory, load_avg, processes,
     *                    network, timestamp.
     *                    Any key may be null if the data could not be read.
     */
    public function collect_all(bool $includeloopback = false): \stdClass {
        $result = new \stdClass();
        $result->timestamp    = time();
        $result->cpu_percent  = $this->cpu_usage_percent();
        $result->memory       = $this->memory_info();
        $result->load_avg     = $this->load_averages();
        $result->processes    = $this->process_count();
        $result->network      = $this->network_stats($includeloopback);
        return $result;
    }

    /**
     * Calculate the CPU usage percentage since the last call.
     *
     * The method reads /proc/stat twice (once now, once from the MUC cache),
     * computes the difference in jiffies, and derives a 0-100 percentage.
     *
     * When no usable cached snapshot exists (first call, expired entry, or
     * calls too close together) a short in-request sample (CPU_SAMPLE_USEC)
     * is taken instead, so a value is always returned on Linux.
     *
     * @return float|null  CPU usage percentage (0.0–100.0), or null on error.
     */
    public function cpu_usage_percent(): ?float {
        $current = $this->read_proc_stat_cpu();
        if ($current === null) {
            return null;
        }

        // Load the previous snapshot from MUC.
        $cache    = \cache::make(self::CACHE_AREA, 'metrics');
        $previous = $cache->get(self::CACHE_KEY_CPU_SNAP);

        // Always overwrite the cache with the current reading for next time.
        $cache->set(self::CACHE_KEY_CPU_SNAP, $current);

        $usage = null;
        if (is_array($previous)) {
            $usage = self::cpu_delta_percent($previous, $current);
        }

        if ($usage === null) {
            /*
             * No usable previous snapshot (first call, expired cache entry, or
             * two calls too close together): take a short in-request sample so
             * the caller always gets a meaningful value.
             */
            usleep(self::CPU_SAMPLE_USEC);
            $second = $this->read_proc_stat_cpu();
            if ($second === null) {
                return null;
            }
            $cache->set(self::CACHE_KEY_CPU_SNAP, $second);
            $usage = self::cpu_delta_percent($current, $second);
        }

        return $usage;
    }

    /**
     * Compute CPU usage between two /proc/stat jiffies snapshots.
     *
     * @param  int[] $previous  Older snapshot.
     * @param  int[] $current   Newer snapshot.
     * @return float|null       Usage 0-100, or null if the interval is too short to be meaningful.
     */
    private static function cpu_delta_percent(array $previous, array $current): ?float {
        $totaldelta = array_sum($current) - array_sum($previous);
        if ($totaldelta < self::CPU_MIN_JIFFIES) {
            // Identical reads, counter wrap, or interval too short.
            return null;
        }

        // The "idle" field is index 3 and "iowait" index 4 in the /proc/stat cpu line.
        $idledelta = (($current[3] ?? 0) + ($current[4] ?? 0))
                    - (($previous[3] ?? 0) + ($previous[4] ?? 0));

        // Usage = 1 - (idle / total).
        $usage = (1.0 - ($idledelta / $totaldelta)) * 100.0;

        return round(min(max($usage, 0.0), 100.0), 2);
    }

    /**
     * Read memory statistics from /proc/meminfo.
     *
     * @return \stdClass|null  Object with fields (all in bytes):
     *                         total, available, used, used_percent.
     *                         Returns null if /proc/meminfo is unreadable.
     */
    public function memory_info(): ?\stdClass {
        $raw = $this->read_file('/proc/meminfo');
        if ($raw === null) {
            return null;
        }

        // Parse "Key:   value kB" lines into an associative array.
        $values = [];
        foreach (explode("\n", $raw) as $line) {
            if (preg_match('/^(\w+):\s+(\d+)/', $line, $m)) {
                // Values in /proc/meminfo are in kibibytes; convert to bytes.
                $values[$m[1]] = (int)$m[2] * 1024;
            }
        }

        $total = $values['MemTotal'] ?? null;
        $available = $values['MemAvailable'] ?? null;

        if ($total === null || $available === null) {
            $this->lasterror = 'Could not parse MemTotal or MemAvailable from /proc/meminfo.';
            return null;
        }

        $used = $total - $available;
        $usedpercent = ($total > 0) ? round(($used / $total) * 100.0, 2) : 0.0;

        $info = new \stdClass();
        $info->total = $total;
        $info->available = $available;
        $info->used = $used;
        $info->used_percent = $usedpercent;

        return $info;
    }

    /**
     * Return the 1-, 5- and 15-minute system load averages.
     *
     * Uses PHP's built-in sys_getloadavg(), which is cross-platform on
     * POSIX systems and returns false on Windows.
     *
     * @return \stdClass|null  Object with fields: avg1, avg5, avg15.
     *                         Returns null on unsupported platforms.
     */
    public function load_averages(): ?\stdClass {
        $avgs = sys_getloadavg();
        if ($avgs === false) {
            $this->lasterror = 'sys_getloadavg() is not supported on this platform.';
            return null;
        }

        $result        = new \stdClass();
        $result->avg1  = round($avgs[0], 2);
        $result->avg5  = round($avgs[1], 2);
        $result->avg15 = round($avgs[2], 2);

        return $result;
    }

    /**
     * Return the number of running processes on the host.
     *
     * Reads the "procs_running" and "procs_blocked" counters from /proc/stat,
     * and the total process count from the number of entries in /proc that
     * are numeric directories (one per PID).
     *
     * @return \stdClass|null  Object with fields:
     *                           total   – total PIDs visible in /proc
     *                           running – processes in R state (CPU-runnable)
     *                           blocked – processes in D state (uninterruptible I/O)
     *                         Returns null if /proc is unavailable.
     */
    public function process_count(): ?\stdClass {
        /*
         * Total PIDs.
         * Each numeric sub-directory of /proc corresponds to one process.
         */
        if (!is_dir('/proc')) {
            $this->lasterror = '/proc is not available on this host.';
            return null;
        }

        $total = 0;
        $dh    = opendir('/proc');
        if ($dh === false) {
            $this->lasterror = 'Cannot open /proc directory.';
            return null;
        }
        while (($entry = readdir($dh)) !== false) {
            if (ctype_digit($entry)) {
                $total++;
            }
        }
        closedir($dh);

        // Running / blocked from /proc/stat.
        $running = 0;
        $blocked = 0;
        $raw     = $this->read_file('/proc/stat');
        if ($raw !== null) {
            foreach (explode("\n", $raw) as $line) {
                if (str_starts_with($line, 'procs_running')) {
                    $running = (int)trim(substr($line, strlen('procs_running')));
                } else if (str_starts_with($line, 'procs_blocked')) {
                    $blocked = (int)trim(substr($line, strlen('procs_blocked')));
                }
            }
        }

        $result          = new \stdClass();
        $result->total   = $total;
        $result->running = $running;
        $result->blocked = $blocked;

        return $result;
    }

    /**
     * Return cumulative and delta network I/O statistics for each interface.
     *
     * Reads /proc/net/dev, which exposes per-interface byte and packet
     * counters since boot.  To compute bandwidth between two calls the method
     * stores the previous snapshot in the MUC (same area as CPU), then
     * returns both absolute counters and deltas.
     *
     * Loopback (lo) is excluded by default because it is rarely a bottleneck
     * and inflates the numbers when the database is on the same host.
     *
     * Returned structure per interface:
     *   rx_bytes, rx_packets, rx_errors, rx_dropped   (received)
     *   tx_bytes, tx_packets, tx_errors, tx_dropped   (transmitted)
     *   delta_rx_bytes, delta_tx_bytes                (since last call, bytes)
     *   delta_seconds                                 (wall-clock interval, s)
     *   rx_bps, tx_bps                                (bytes per second)
     *
     * @param  bool  $includeloopback  Include the loopback interface (default false).
     * @return array<string,\stdClass>|null  Keyed by interface name, or null on error.
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function network_stats(bool $includeloopback = false): ?array {
        $raw = $this->read_file('/proc/net/dev');
        if ($raw === null) {
            return null;
        }

        $now      = microtime(true);
        $current  = [];

        /*
         * /proc/net/dev format (two header lines, then one line per interface):
         * Inter-|   Receive                                                |  Transmit
         *  face |bytes    packets errs drop fifo frame compressed multicast|bytes
         *            packets errs drop fifo colls carrier compressed
         *    lo: 1234 5678 0 0 0 0 0 0  1234 5678 0 0 0 0 0 0
         */
        foreach (explode("\n", $raw) as $line) {
            // Lines with interface data contain a colon after the name.
            if (!str_contains($line, ':')) {
                continue;
            }

            [$ifacepart, $statspart] = explode(':', $line, 2);
            $iface = trim($ifacepart);

            if (!$includeloopback && $iface === 'lo') {
                continue;
            }

            $values = preg_split('/\s+/', trim($statspart));
            if (count($values) < 16) {
                continue;
            }

            /*
             * Columns: rx_bytes rx_packets rx_errs rx_drop rx_fifo rx_frame rx_compressed rx_multicast
             *          tx_bytes tx_packets tx_errs tx_drop tx_fifo tx_colls tx_carrier tx_compressed
             */
            $current[$iface] = [
                'rx_bytes'   => (int)$values[0],
                'rx_packets' => (int)$values[1],
                'rx_errors'  => (int)$values[2],
                'rx_dropped' => (int)$values[3],
                'tx_bytes'   => (int)$values[8],
                'tx_packets' => (int)$values[9],
                'tx_errors'  => (int)$values[10],
                'tx_dropped' => (int)$values[11],
                '_ts'        => $now,
            ];
        }

        // Load previous snapshot from MUC.
        $cache    = \cache::make(self::CACHE_AREA, 'metrics');
        $previous = $cache->get(self::CACHE_KEY_NET_SNAP);

        // Store current snapshot for next call.
        $cache->set(self::CACHE_KEY_NET_SNAP, $current);

        // Build result objects, adding delta fields when a previous snapshot exists.
        $result = [];
        foreach ($current as $iface => $counters) {
            $obj             = new \stdClass();
            $obj->rx_bytes   = $counters['rx_bytes'];
            $obj->rx_packets = $counters['rx_packets'];
            $obj->rx_errors  = $counters['rx_errors'];
            $obj->rx_dropped = $counters['rx_dropped'];
            $obj->tx_bytes   = $counters['tx_bytes'];
            $obj->tx_packets = $counters['tx_packets'];
            $obj->tx_errors  = $counters['tx_errors'];
            $obj->tx_dropped = $counters['tx_dropped'];

            if ($previous !== false && isset($previous[$iface])) {
                $prev             = $previous[$iface];
                $dt               = max($now - $prev['_ts'], 0.001); // Avoid division by zero.
                $obj->delta_rx_bytes = $counters['rx_bytes'] - $prev['rx_bytes'];
                $obj->delta_tx_bytes = $counters['tx_bytes'] - $prev['tx_bytes'];
                $obj->delta_seconds  = round($dt, 3);
                $obj->rx_bps         = round($obj->delta_rx_bytes / $dt, 1);
                $obj->tx_bps         = round($obj->delta_tx_bytes / $dt, 1);
            } else {
                // No previous snapshot: return sentinel values.
                $obj->delta_rx_bytes = -1;
                $obj->delta_tx_bytes = -1;
                $obj->delta_seconds  = -1.0;
                $obj->rx_bps         = -1.0;
                $obj->tx_bps         = -1.0;
            }

            $result[$iface] = $obj;
        }

        return $result ?: null;
    }

    // Private helpers.

    /**
     * Parse the first "cpu" line of /proc/stat into an array of jiffies.
     *
     * A typical line looks like:
     *   cpu  123456 789 234567 890123 1234 0 567 0 0 0
     * Fields: user, nice, system, idle, iowait, irq, softirq, steal, guest, guest_nice
     *
     * @return int[]|null  Array of integer jiffy counts, or null on failure.
     */
    private function read_proc_stat_cpu(): ?array {
        $content = $this->read_file('/proc/stat');
        if ($content === null) {
            return null;
        }

        foreach (explode("\n", $content) as $line) {
            if (str_starts_with($line, 'cpu ')) {
                // Strip the "cpu" label and split on whitespace.
                $parts = preg_split('/\s+/', trim(substr($line, 3)));
                return array_map('intval', $parts);
            }
        }

        $this->lasterror = 'Could not find aggregate cpu line in /proc/stat.';
        return null;
    }

    /**
     * Read a file from the filesystem, returning its contents or null.
     *
     * A dedicated wrapper so that unit tests can override it via a subclass.
     *
     * @param  string      $path  Absolute path to the file.
     * @return string|null        File contents, or null if unreadable.
     */
    protected function read_file(string $path): ?string {
        if (!is_readable($path)) {
            $this->lasterror = "File not readable: {$path}";
            return null;
        }
        $content = file_get_contents($path);
        if ($content === false) {
            $this->lasterror = "Could not read file: {$path}";
            return null;
        }
        return $content;
    }
}
