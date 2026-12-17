<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

namespace tool_mooload\output;

// phpcs:disable moodle.Commenting.ValidTags.Invalid

use core\output\named_templatable;
use renderable;
use renderer_base;

/**
 * Prepares the data of the host metrics dashboard for the tool_mooload/dashboard template.
 *
 * The context built here has exactly the shape the amd module tool_mooload/dashboard builds when it
 * refreshes the metrics : both are rendered by the same tool_mooload/dashboard_metrics template.
 * Any change of the context must be reported in amd/src/dashboard.js.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard_page implements named_templatable, renderable {
    /** @var int CPU usage (%) over which the value is displayed as dangerous. */
    const CPU_DANGER = 80;

    /** @var int CPU usage (%) over which the value is displayed as a warning. */
    const CPU_WARNING = 50;

    /** @var int Memory usage (%) over which the value is displayed as dangerous. */
    const MEMORY_DANGER = 90;

    /** @var int Memory usage (%) over which the value is displayed as a warning. */
    const MEMORY_WARNING = 70;

    /** @var \stdClass The snapshot returned by \tool_mooload\metrics::collect_all(). */
    protected $snapshot;

    /** @var string|null The last error reported by the metrics collector. */
    protected $error;

    /** @var int Refresh interval in seconds. */
    protected $interval;

    /**
     * Constructor.
     * @param \stdClass $snapshot the metrics snapshot.
     * @param string|null $error the collector last error, if any.
     * @param int $interval the refresh interval in seconds.
     */
    public function __construct(\stdClass $snapshot, ?string $error, int $interval) {
        $this->snapshot = $snapshot;
        $this->error = $error;
        $this->interval = $interval;
    }

    /**
     * Name of the template used to render the dashboard.
     * @param renderer_base $renderer
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'tool_mooload/dashboard';
    }

    /**
     * Formats a byte count into a human readable string. Mirrored by formatBytes() in amd/src/dashboard.js.
     * @param int $bytes a size in bytes, negative when unavailable.
     * @return string
     */
    public static function format_bytes(int $bytes): string {
        if ($bytes < 0) {
            return '—';
        }
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 1).' MB';
        }
        return round($bytes / 1073741824, 2).' GB';
    }

    /**
     * Returns the Bootstrap text class matching a percentage.
     * @param float $percent
     * @param int $danger threshold over which the class is text-danger.
     * @param int $warning threshold over which the class is text-warning.
     * @return string
     */
    protected static function percent_class(float $percent, int $danger, int $warning): string {
        if ($percent > $danger) {
            return 'text-danger';
        }
        return ($percent > $warning) ? 'text-warning' : 'text-success';
    }

    /**
     * Formats a throughput. Negative values mean "not measured yet".
     * @param float $bps bytes per second.
     * @return string
     */
    protected static function format_rate(float $bps): string {
        return ($bps >= 0) ? self::format_bytes((int)$bps).'/s' : '—';
    }

    /**
     * Builds the context of the tool_mooload/dashboard_metrics template from the snapshot.
     * @return array
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    protected function export_metrics(): array {
        $snapshot = $this->snapshot;

        $cpu = ['available' => false];
        if ($snapshot->cpu_percent !== null && $snapshot->cpu_percent >= 0) {
            $percent = (float)$snapshot->cpu_percent;
            $cpu = [
                'available' => true,
                'value' => number_format($percent, 1).'%',
                'cssclass' => self::percent_class($percent, self::CPU_DANGER, self::CPU_WARNING),
            ];
        }

        $memory = ['available' => false];
        if ($snapshot->memory) {
            $percent = (float)$snapshot->memory->used_percent;
            $memory = [
                'available' => true,
                'value' => number_format($percent, 1).'%',
                'cssclass' => self::percent_class($percent, self::MEMORY_DANGER, self::MEMORY_WARNING),
                'used' => self::format_bytes((int)$snapshot->memory->used),
                'total' => self::format_bytes((int)$snapshot->memory->total),
            ];
        }

        $load = ['available' => false];
        if ($snapshot->load_avg) {
            $load = ['available' => true, 'items' => []];
            foreach (['avg1' => '1m', 'avg5' => '5m', 'avg15' => '15m'] as $key => $label) {
                $load['items'][] = ['label' => $label, 'value' => number_format($snapshot->load_avg->$key, 2)];
            }
        }

        $processes = ['available' => false];
        if ($snapshot->processes && $snapshot->processes->total >= 0) {
            $processes = [
                'available' => true,
                'total' => (int)$snapshot->processes->total,
                'running' => (int)$snapshot->processes->running,
                'blocked' => (int)$snapshot->processes->blocked,
            ];
        }

        $rows = [];
        foreach (($snapshot->network ?? []) as $interface => $stats) {
            $rows[] = [
                'interface' => (string)$interface,
                'rxrate' => self::format_rate((float)$stats->rx_bps),
                'txrate' => self::format_rate((float)$stats->tx_bps),
                'rxtotal' => self::format_bytes((int)$stats->rx_bytes),
                'txtotal' => self::format_bytes((int)$stats->tx_bytes),
                'rxerrors' => (int)$stats->rx_errors,
                'txerrors' => (int)$stats->tx_errors,
                'rxerrorclass' => ($stats->rx_errors > 0) ? 'text-danger' : '',
                'txerrorclass' => ($stats->tx_errors > 0) ? 'text-danger' : '',
            ];
        }

        return [
            'error' => (string)$this->error,
            'cpu' => $cpu,
            'memory' => $memory,
            'load' => $load,
            'processes' => $processes,
            'network' => ['hasrows' => !empty($rows), 'rows' => $rows],
            'lastupdated' => userdate($snapshot->timestamp ?? time()),
        ];
    }

    /**
     * Exports the data for the tool_mooload/dashboard template.
     * @param renderer_base $output
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function export_for_template(renderer_base $output): array {
        return ['interval' => $this->interval] + $this->export_metrics();
    }
}
