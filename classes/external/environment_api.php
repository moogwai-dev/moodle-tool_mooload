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
 * Web service sharing the technical environment of the site with MooLoad.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\external;

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

// Moodle 4.1 : aliases of the core_external classes (loads lib/externallib.php).
require_once(__DIR__.'/../../externallib_compat.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use context_system;
use tool_mooload\environment;

/**
 * Returns the environment snapshot, limited to the categories the administrator shares (none by default).
 */
class environment_api extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function get_environment_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Collects the shared categories. Every call that returns data is logged (event environment_shared).
     * @return array
     */
    public static function get_environment(): array {
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('tool/mooload:readmetrics', $context);

        $snapshot = (new environment())->collect();
        $shared = environment::shared_categories();

        if (!empty($snapshot['categories'])) {
            $event = \tool_mooload\event\environment_shared::create([
                'context' => $context,
                'other' => ['categories' => implode(',', array_keys($snapshot['categories']))],
            ]);
            $event->trigger();
        }

        return [
            'shared' => implode(',', $shared),
            'environment' => json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Return value.
     * @return external_single_structure
     */
    public static function get_environment_returns(): external_single_structure {
        return new external_single_structure([
            'shared' => new external_value(PARAM_TEXT, 'Comma separated list of the shared categories (empty if none).'),
            'environment' => new external_value(PARAM_RAW, 'JSON encoded snapshot of the shared categories.'),
        ]);
    }
}
