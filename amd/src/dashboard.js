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

/* eslint camelcase: "off" */

/**
 * Live refresh of the host metrics dashboard.
 *
 * Polls the tool_mooload_get_metrics web service through the Moodle session and re-renders the
 * tool_mooload/dashboard_metrics template. The context built here mirrors the one built by
 * \tool_mooload\output\dashboard_page : keep both in sync.
 *
 * @module     tool_mooload/dashboard
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Templates from 'core/templates';
import Log from 'core/log';

const SELECTORS = {
    METRICS: '[data-region="tool_mooload-metrics"]',
};

const TEMPLATE = 'tool_mooload/dashboard_metrics';
const UNAVAILABLE = '—';

/**
 * Rounds like PHP round(), without trailing zeros.
 *
 * @param {Number} value
 * @param {Number} decimals
 * @returns {Number}
 */
const round = (value, decimals) => Number(Math.round(Number(`${value}e${decimals}`)) + `e-${decimals}`);

/**
 * Formats a byte count into a human readable string (mirrors dashboard_page::format_bytes()).
 *
 * @param {Number} bytes a size in bytes, negative when unavailable.
 * @returns {String}
 */
export const formatBytes = (bytes) => {
    if (bytes < 0) {
        return UNAVAILABLE;
    }
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1048576) {
        return `${round(bytes / 1024, 1)} KB`;
    }
    if (bytes < 1073741824) {
        return `${round(bytes / 1048576, 1)} MB`;
    }
    return `${round(bytes / 1073741824, 2)} GB`;
};

/**
 * Returns the Bootstrap text class matching a percentage.
 *
 * @param {Number} percent
 * @param {Number} danger threshold over which the class is text-danger.
 * @param {Number} warning threshold over which the class is text-warning.
 * @returns {String}
 */
const percentClass = (percent, danger, warning) => {
    if (percent > danger) {
        return 'text-danger';
    }
    return percent > warning ? 'text-warning' : 'text-success';
};

/**
 * Formats a throughput. Negative values mean "not measured yet".
 *
 * @param {Number} bps bytes per second.
 * @returns {String}
 */
const formatRate = (bps) => (bps >= 0 ? `${formatBytes(Math.trunc(bps))}/s` : UNAVAILABLE);

/**
 * Builds the context of the dashboard_metrics template from a tool_mooload_get_metrics response.
 * The web service answers -1 for every value it could not read.
 *
 * @param {Object} data the web service response.
 * @returns {Object}
 */
export const buildContext = (data) => {
    const cpu = {available: data.cpu_percent >= 0};
    if (cpu.available) {
        cpu.value = `${data.cpu_percent.toFixed(1)}%`;
        cpu.cssclass = percentClass(data.cpu_percent, 80, 50);
    }

    const memory = {available: data.memory.used_percent >= 0};
    if (memory.available) {
        memory.value = `${data.memory.used_percent.toFixed(1)}%`;
        memory.cssclass = percentClass(data.memory.used_percent, 90, 70);
        memory.used = formatBytes(data.memory.used);
        memory.total = formatBytes(data.memory.total);
    }

    const load = {available: data.load_avg.avg1 >= 0};
    if (load.available) {
        load.items = [['avg1', '1m'], ['avg5', '5m'], ['avg15', '15m']].map(([key, label]) => ({
            label,
            value: data.load_avg[key].toFixed(2),
        }));
    }

    const processes = {available: data.processes.total >= 0};
    if (processes.available) {
        Object.assign(processes, {
            total: data.processes.total,
            running: data.processes.running,
            blocked: data.processes.blocked,
        });
    }

    const rows = (data.network || []).map((stats) => ({
        'interface': stats.interface,
        rxrate: formatRate(stats.rx_bps),
        txrate: formatRate(stats.tx_bps),
        rxtotal: formatBytes(stats.rx_bytes),
        txtotal: formatBytes(stats.tx_bytes),
        rxerrors: stats.rx_errors,
        txerrors: stats.tx_errors,
        rxerrorclass: stats.rx_errors > 0 ? 'text-danger' : '',
        txerrorclass: stats.tx_errors > 0 ? 'text-danger' : '',
    }));

    return {
        error: data.error || '',
        cpu,
        memory,
        load,
        processes,
        network: {hasrows: rows.length > 0, rows},
        lastupdated: new Date(data.timestamp * 1000).toLocaleString(),
    };
};

/**
 * Fetches fresh metrics and re-renders the metrics region.
 *
 * @param {HTMLElement} region the region to refresh.
 * @returns {Promise}
 */
const refresh = async(region) => {
    const [data] = await fetchMany([{
        methodname: 'tool_mooload_get_metrics',
        args: {include_loopback: false},
    }]);
    const {html, js} = await Templates.renderForPromise(TEMPLATE, buildContext(data));
    Templates.replaceNodeContents(region, html, js);
};

/**
 * Starts the periodic refresh of the metrics region.
 *
 * The next refresh is scheduled once the previous one is over, so slow answers never pile up.
 *
 * @param {Number} interval refresh interval in seconds.
 */
export const init = (interval) => {
    const region = document.querySelector(SELECTORS.METRICS);
    if (!region) {
        return;
    }

    const schedule = () => {
        window.setTimeout(async() => {
            try {
                await refresh(region);
            } catch (error) {
                // A failed refresh keeps the previous values on screen and is retried at the next tick.
                Log.warn(`tool_mooload: metrics refresh failed (${error.message || error.error || error})`);
            }
            schedule();
        }, interval * 1000);
    };
    schedule();
};
