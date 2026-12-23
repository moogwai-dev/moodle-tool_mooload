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
 * Compatibility of the web services with Moodle 4.1.
 *
 * The external classes moved to the core_external namespace in Moodle 4.2. On Moodle 4.1, the legacy classes of
 * lib/externallib.php are aliased to their 4.2 names, so that the web service classes of this plugin can use the
 * core_external names on every supported version. Nothing is done on Moodle 4.2 and later.
 * core_external\util is not aliased : its 4.1 counterpart (external_util) has another API, callers test its existence.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

if (!class_exists('core_external\\external_api')) {
    // Moodle 4.1 only : from Moodle 4.2, lib/externallib.php is useless here, and refuses to be loaded by unit tests that
    // are not run in an isolated process.
    // This file is included by the autoloader, from a function scope.
    global $CFG;
    require_once("{$CFG->libdir}/externallib.php");

    $toolmooloadexternalclasses = [
        'external_api',
        'external_description',
        'external_value',
        'external_format_value',
        'external_single_structure',
        'external_multiple_structure',
        'external_function_parameters',
        'external_warnings',
        'external_files',
        'external_settings',
    ];
    foreach ($toolmooloadexternalclasses as $toolmooloadexternalclass) {
        if (class_exists($toolmooloadexternalclass) && !class_exists('core_external\\'.$toolmooloadexternalclass, false)) {
            class_alias($toolmooloadexternalclass, 'core_external\\'.$toolmooloadexternalclass);
        }
    }
    unset($toolmooloadexternalclasses, $toolmooloadexternalclass);
}
