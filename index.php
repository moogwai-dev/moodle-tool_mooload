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
 * Monitoring dashboard for tool_mooload.
 *
 * Displays real-time host metrics (CPU, memory, load averages, process count,
 * network I/O) directly in the Moodle UI.  The page auto-refreshes every
 * few seconds via a lightweight JavaScript poller that calls the web-service
 * endpoint and updates the DOM without a full page reload.
 *
 * Future extensions (planned):
 *   - Summary data for the designated load-test admin account
 *     (last login, active sessions, running test campaigns).
 *   - Historical sparklines using the MUC ring-buffer of past readings.
 *
 * Access is controlled by the tool_mooload:readmetrics capability.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once(__DIR__.'/../../../config.php');
require_once($CFG->libdir.'/adminlib.php');

require_login();
$context = context_system::instance();
require_capability('tool/mooload:readmetrics', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/admin/tool/mooload/index.php'));
$PAGE->set_title(get_string('pluginname', 'tool_mooload'));
$PAGE->set_heading(get_string('pluginname', 'tool_mooload'));
$PAGE->set_pagelayout('admin');

// First snapshot, taken by the server so that the page is not blank on load.
$collector = new \tool_mooload\metrics();
$snapshot = $collector->collect_all();

// Refresh interval in seconds (cache_ttl setting, 5 s by default).
$interval = (int)get_config('tool_mooload', 'cache_ttl') ?: 5;

$PAGE->requires->js_call_amd('tool_mooload/dashboard', 'init', [$interval]);

$dashboard = new \tool_mooload\output\dashboard_page($snapshot, $collector->lasterror, $interval);

echo $OUTPUT->header();
echo $OUTPUT->render($dashboard);
echo $OUTPUT->footer();
