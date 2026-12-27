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
 * Engine account : creation, at the request of an administrator, of the account, role, category and token MooLoad needs.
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

use tool_mooload\local\provisioning;

// Login, capability check and admin navigation (entry declared in settings.php).
admin_externalpage_setup('tool_mooload_account');

$create = optional_param('create', 0, PARAM_BOOL);
$result = null;
$error = '';
if ($create && data_submitted() && confirm_sesskey()) {
    try {
        $result = provisioning::install();
    } catch (moodle_exception $ex) {
        $error = $ex->getMessage();
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('accountlink', 'tool_mooload'));

if ($error !== '') {
    echo $OUTPUT->notification($error, 'error');
}
$tokensurl = new moodle_url('/admin/webservice/tokens.php');
if ($result) {
    echo $OUTPUT->notification(get_string('accountready', 'tool_mooload'), 'success');
    if ($result->token) {
        // The only time the token is displayed : Moodle does not show it again.
        echo $OUTPUT->notification(get_string('accounttoken', 'tool_mooload'), 'info');
        echo html_writer::tag('pre', s($result->token), ['class' => 'border p-2 user-select-all']);
    } else {
        echo $OUTPUT->notification(get_string('accounttokenkept', 'tool_mooload', $tokensurl->out()), 'info');
    }
}
if (empty($CFG->enablewebservices) || !in_array('rest', explode(',', (string)($CFG->webserviceprotocols ?? '')))) {
    $url = new moodle_url('/admin/settings.php', ['section' => 'webservicesoverview']);
    echo $OUTPUT->notification(get_string('accountnows', 'tool_mooload', $url->out()), 'warning');
}

echo get_string('accountintro', 'tool_mooload', (object)[
    'username' => provisioning::USERNAME,
    'role' => provisioning::ROLESHORTNAME,
]);
$user = provisioning::get_user();
$status = $user ? get_string('accountexists', 'tool_mooload', s($user->username)) : get_string('accountmissing', 'tool_mooload');
echo html_writer::tag('p', $status);

$url = new moodle_url('/admin/tool/mooload/account.php', ['create' => 1]);
echo $OUTPUT->single_button($url, get_string($user ? 'accountupdate' : 'accountcreate', 'tool_mooload'), 'post');

echo $OUTPUT->footer();
