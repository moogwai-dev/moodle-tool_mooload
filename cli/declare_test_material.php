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
 * Declares existing courses and users as load test material of tool_mooload.
 *
 * The web services only change the courses and the users they have created. This script is for the material created
 * otherwise : by a version of the plugin that did not record it, or by hand. Dry run by default.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

define('CLI_SCRIPT', true);

require(__DIR__.'/../../../../config.php');
require_once($CFG->libdir.'/clilib.php');

use tool_mooload\external\setup_api;
use tool_mooload\local\material;
use tool_mooload\local\provisioning;

[$options, $unrecognized] = cli_get_params(
    ['courses' => '', 'usersfile' => '', 'run' => false, 'help' => false],
    ['c' => 'courses', 'u' => 'usersfile', 'r' => 'run', 'h' => 'help']
);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)));
}

if ($options['help'] || ($options['courses'] === '' && $options['usersfile'] === '')) {
    echo "Declares existing courses and users as load test material, so that MooLoad can replace, reset and update them.

A declared course can be DELETED and replaced by MooLoad, a declared user can get a new password.
Without --run, only displays what would be declared.

Options:
-c, --courses=LIST     Short names of the courses, separated by commas.
-u, --usersfile=PATH   Users CSV file, the one given to MooLoad. Administrators are never declared.
-r, --run              Performs the declaration.
-h, --help             Prints this help.

Example:
\$ sudo -u www-data /usr/bin/php admin/tool/mooload/cli/declare_test_material.php --courses=MDT1,MDT2 --usersfile=/tmp/users.csv
";
    exit(0);
}

$prefix = $options['run'] ? '' : '[dry run] ';

foreach (array_filter(array_map('trim', explode(',', $options['courses'])), 'strlen') as $shortname) {
    $course = $DB->get_record('course', ['shortname' => $shortname]);
    if (!$course || (int)$course->id === (int)SITEID) {
        cli_writeln('Course '.$shortname.' : not found.');
        continue;
    }
    cli_writeln($prefix.'Course '.$shortname.' (id '.$course->id.') declared.');
    if ($options['run']) {
        material::mark_course((int)$course->id);
    }
}

if ($options['usersfile'] !== '') {
    if (!is_readable($options['usersfile'])) {
        cli_error('The users file cannot be read.');
    }
    $engine = provisioning::get_user();
    $count = 0;
    foreach (setup_api::parse_csv(file_get_contents($options['usersfile'])) as $line => $row) {
        $username = core_text::strtolower($row['username']);
        $conditions = ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0];
        $user = $DB->get_record('user', $conditions);
        if (!$user) {
            continue;
        }
        if (is_siteadmin($user) || isguestuser($user) || ($engine && (int)$engine->id === (int)$user->id)) {
            cli_writeln('Line '.$line.', user '.$username.' : refused.');
            continue;
        }
        if ($options['run']) {
            material::mark_user((int)$user->id);
        }
        $count++;
    }
    cli_writeln($prefix.$count.' user(s) declared.');
}
exit(0);
