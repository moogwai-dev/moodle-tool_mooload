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
 * Opens the MooLoad test platform, logged in with the account of the owner of this site.
 *
 * The one time login url is asked to the front end only now, when the link is followed, so that the
 * ticket never stays in a page. Site administrators only.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once(dirname(__DIR__, 3).'/config.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/admin/tool/mooload/login.php'));

if (!is_siteadmin()) {
    throw new required_capability_exception($context, 'moodle/site:config', 'nopermissions', '');
}
require_sesskey();

$viewurl = new moodle_url('/admin/tool/mooload/view.php');

try {
    $login = \tool_mooload\client::get_site_login_url();
} catch (moodle_exception $ex) {
    redirect(
        $viewurl,
        get_string('platformloginfailed', 'tool_mooload', $ex->getMessage()),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
}

// External redirection to the front end login page (host checked by the client).
redirect($login->loginurl);
