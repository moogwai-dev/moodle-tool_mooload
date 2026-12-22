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

/**
 * Engine and injectors status view. Site administrators only.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once(dirname(__DIR__, 3).'/config.php');
require_once($CFG->libdir.'/adminlib.php');

// Login, capability check and admin navigation (entry declared in settings.php).
admin_externalpage_setup('tool_mooload_status');

// The view is strictly reserved to site administrators, whatever the capability assignments.
if (!is_siteadmin()) {
    throw new required_capability_exception(context_system::instance(), 'moodle/site:config', 'nopermissions', '');
}

$PAGE->set_url(new moodle_url('/admin/tool/mooload/view.php'));
$PAGE->set_title(get_string('status', 'tool_mooload'));
$PAGE->set_heading(get_string('pluginname', 'tool_mooload'));

$status = null;
$error = null;
$jobs = null;
$jobserror = null;
$notconfigured = !\tool_mooload\client::is_configured();

if (!$notconfigured) {
    // The two calls are independent : a failure of one must not hide the other.
    try {
        $status = \tool_mooload\client::get_engine_status();
    } catch (moodle_exception $ex) {
        $error = $ex->getMessage();
    }
    try {
        $jobs = \tool_mooload\client::get_my_jobs();
    } catch (moodle_exception $ex) {
        $jobserror = $ex->getMessage();
    }
}

$renderable = new \tool_mooload\output\status_page($status, $error, $notconfigured, $jobs, $jobserror);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('status', 'tool_mooload'));
echo $OUTPUT->render_from_template('tool_mooload/status', $renderable->export_for_template($OUTPUT));
echo $OUTPUT->footer();
