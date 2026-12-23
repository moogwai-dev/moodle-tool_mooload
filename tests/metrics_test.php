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

namespace tool_mooload;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Tests of the parsing of the /proc files by the metrics collector.
 *
 * The /proc files are replaced by fixtures through read_file(), so that the tests run on any host.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\metrics
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
final class metrics_test extends \advanced_testcase {
    /**
     * Each test starts without any previous CPU or network snapshot.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        \cache::make(metrics::CACHE_AREA, 'metrics')->purge();
    }

    /**
     * Builds a collector reading fixtures instead of the /proc files.
     *
     * @param array $files path => content, or path => list of contents served one per read.
     * @return metrics the collector, its $reads property listing the paths read.
     */
    protected function make_metrics(array $files): metrics {
        return new class ($files) extends metrics {
            /** @var array Fixtures by path. */
            public array $files;

            /** @var string[] Paths read, in order. */
            public array $reads = [];

            /**
             * Constructor.
             * @param array $files
             */
            public function __construct(array $files) {
                $this->files = $files;
            }

            /**
             * Serves the fixtures.
             * @param string $path
             * @return string|null
             */
            protected function read_file(string $path): ?string {
                $this->reads[] = $path;
                if (!array_key_exists($path, $this->files)) {
                    $this->lasterror = 'File not readable: '.$path;
                    return null;
                }
                if (!is_array($this->files[$path])) {
                    return $this->files[$path];
                }
                return array_shift($this->files[$path]);
            }
        };
    }

    /**
     * A /proc/stat content with the given aggregate jiffies.
     * @param int[] $jiffies user, nice, system, idle, iowait.
     * @return string
     */
    protected static function stat(array $jiffies): string {
        return 'cpu  '.implode(' ', $jiffies)." 0 0 0 0 0\n"
            .'cpu0 '.implode(' ', $jiffies)." 0 0 0 0 0\n"
            ."intr 12345 0 0\nprocs_running 3\nprocs_blocked 1\n";
    }

    /**
     * Stores a previous CPU snapshot, as a former call would have done.
     * @param int[] $jiffies
     */
    protected static function set_previous_cpu(array $jiffies): void {
        $cache = \cache::make(metrics::CACHE_AREA, 'metrics');
        $cache->set(metrics::CACHE_KEY_CPU_SNAP, array_merge($jiffies, [0, 0, 0, 0, 0]));
    }

    /**
     * Memory figures are converted from kB, the used memory being what is not available.
     */
    public function test_memory_info(): void {
        $metrics = $this->make_metrics(['/proc/meminfo' => file_get_contents(__DIR__.'/fixtures/proc_meminfo.txt')]);
        $info = $metrics->memory_info();

        $this->assertSame(8192000000, $info->total);
        $this->assertSame(2048000000, $info->available);
        $this->assertSame(6144000000, $info->used);
        $this->assertSame(75.0, $info->used_percent);
        $this->assertNull($metrics->lasterror);
    }

    /**
     * Without MemAvailable (old kernels) or without the file, no memory figures.
     */
    public function test_memory_info_unavailable(): void {
        $metrics = $this->make_metrics(['/proc/meminfo' => "MemTotal: 8000000 kB\nMemFree: 500000 kB\n"]);
        $this->assertNull($metrics->memory_info());
        $this->assertStringContainsString('MemAvailable', $metrics->lasterror);

        $metrics = $this->make_metrics([]);
        $this->assertNull($metrics->memory_info());
        $this->assertStringContainsString('/proc/meminfo', $metrics->lasterror);
    }

    /**
     * With a previous snapshot, the usage is the share of the non idle jiffies, iowait counting as idle.
     */
    public function test_cpu_usage_from_previous_snapshot(): void {
        self::set_previous_cpu([100, 0, 100, 700, 100]);
        $metrics = $this->make_metrics(['/proc/stat' => [self::stat([150, 0, 150, 750, 150])]]);

        $this->assertSame(50.0, $metrics->cpu_usage_percent());
        // No in-request sample was needed.
        $this->assertCount(1, $metrics->reads);
        // The current reading becomes the previous one of the next call.
        $snapshot = \cache::make(metrics::CACHE_AREA, 'metrics')->get(metrics::CACHE_KEY_CPU_SNAP);
        $this->assertSame([150, 0, 150, 750, 150, 0, 0, 0, 0, 0], $snapshot);
    }

    /**
     * Fully busy and fully idle intervals.
     */
    public function test_cpu_usage_bounds(): void {
        self::set_previous_cpu([0, 0, 0, 1000, 0]);
        $metrics = $this->make_metrics(['/proc/stat' => [self::stat([100, 0, 0, 1000, 0])]]);
        $this->assertSame(100.0, $metrics->cpu_usage_percent());

        self::set_previous_cpu([0, 0, 0, 1000, 0]);
        $metrics = $this->make_metrics(['/proc/stat' => [self::stat([0, 0, 0, 1100, 0])]]);
        $this->assertSame(0.0, $metrics->cpu_usage_percent());
    }

    /**
     * Without a previous snapshot, a short sample is taken within the request.
     */
    public function test_cpu_usage_first_call(): void {
        $metrics = $this->make_metrics(['/proc/stat' => [
            self::stat([100, 0, 100, 800, 0]),
            self::stat([150, 0, 150, 900, 0]),
        ]]);

        $this->assertSame(50.0, $metrics->cpu_usage_percent());
        $this->assertCount(2, $metrics->reads);
        $snapshot = \cache::make(metrics::CACHE_AREA, 'metrics')->get(metrics::CACHE_KEY_CPU_SNAP);
        $this->assertSame([150, 0, 150, 900, 0, 0, 0, 0, 0, 0], $snapshot);
    }

    /**
     * A previous snapshot too close to the current reading is not used : a sample is taken.
     */
    public function test_cpu_usage_interval_too_short(): void {
        self::set_previous_cpu([100, 0, 100, 800, 0]);
        $metrics = $this->make_metrics(['/proc/stat' => [
            self::stat([105, 0, 100, 800, 0]),
            self::stat([155, 0, 150, 850, 0]),
        ]]);

        $this->assertEqualsWithDelta(66.67, $metrics->cpu_usage_percent(), 0.001);
        $this->assertCount(2, $metrics->reads);
    }

    /**
     * No aggregate cpu line, or no /proc/stat : no CPU figure.
     */
    public function test_cpu_usage_unavailable(): void {
        $metrics = $this->make_metrics(['/proc/stat' => "intr 1 2\nprocs_running 3\n"]);
        $this->assertNull($metrics->cpu_usage_percent());
        $this->assertStringContainsString('aggregate cpu line', $metrics->lasterror);

        $metrics = $this->make_metrics([]);
        $this->assertNull($metrics->cpu_usage_percent());
        $this->assertStringContainsString('/proc/stat', $metrics->lasterror);
    }

    /**
     * Network counters per interface, loopback and malformed lines excluded, no rate on the first call.
     */
    public function test_network_stats_first_call(): void {
        $metrics = $this->make_metrics(['/proc/net/dev' => file_get_contents(__DIR__.'/fixtures/proc_net_dev.txt')]);
        $stats = $metrics->network_stats();

        $this->assertSame(['eth0'], array_keys($stats));
        $eth0 = $stats['eth0'];
        $this->assertSame(1000000, $eth0->rx_bytes);
        $this->assertSame(900, $eth0->rx_packets);
        $this->assertSame(1, $eth0->rx_errors);
        $this->assertSame(2, $eth0->rx_dropped);
        $this->assertSame(2000000, $eth0->tx_bytes);
        $this->assertSame(800, $eth0->tx_packets);
        $this->assertSame(3, $eth0->tx_errors);
        $this->assertSame(4, $eth0->tx_dropped);
        $this->assertSame(-1, $eth0->delta_rx_bytes);
        $this->assertSame(-1, $eth0->delta_tx_bytes);
        $this->assertSame(-1.0, $eth0->delta_seconds);
        $this->assertSame(-1.0, $eth0->rx_bps);
        $this->assertSame(-1.0, $eth0->tx_bps);
    }

    /**
     * The loopback interface is reported on demand.
     */
    public function test_network_stats_loopback(): void {
        $metrics = $this->make_metrics(['/proc/net/dev' => file_get_contents(__DIR__.'/fixtures/proc_net_dev.txt')]);
        $stats = $metrics->network_stats(true);

        $this->assertSame(['lo', 'eth0'], array_keys($stats));
        $this->assertSame(5000, $stats['lo']->rx_bytes);
    }

    /**
     * The second call gives the deltas and the rates since the first one.
     */
    public function test_network_stats_deltas(): void {
        $first = file_get_contents(__DIR__.'/fixtures/proc_net_dev.txt');
        $second = str_replace(['1000000', '2000000'], ['1100000', '2050000'], $first);
        $metrics = $this->make_metrics(['/proc/net/dev' => [$first, $second]]);

        $metrics->network_stats();
        $eth0 = $metrics->network_stats()['eth0'];

        $this->assertSame(100000, $eth0->delta_rx_bytes);
        $this->assertSame(50000, $eth0->delta_tx_bytes);
        $this->assertGreaterThan(0, $eth0->delta_seconds);
        $this->assertGreaterThan(0, $eth0->rx_bps);
        $this->assertGreaterThan($eth0->tx_bps, $eth0->rx_bps);
    }

    /**
     * No file, or no interface : no network figures.
     */
    public function test_network_stats_unavailable(): void {
        $this->assertNull($this->make_metrics([])->network_stats());

        $headers = "Inter-|   Receive |  Transmit\n face |bytes packets|bytes packets\n";
        $this->assertNull($this->make_metrics(['/proc/net/dev' => $headers])->network_stats());
    }
}
