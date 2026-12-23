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

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

namespace tool_mooload\external;

defined('MOODLE_INTERNAL') || die();

// Moodle 4.1 : aliases of the core_external classes (loads lib/externallib.php).
require_once(__DIR__.'/../../externallib_compat.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Publishes the parameter definitions of web service functions, so that MooLoad can propose an adaptive form
 * to the author of a web service step (name of the parameters, types, required or not, structures and lists).
 * No standard web service gives this information : the documentation page of Moodle works with a web session.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wsdoc_api extends external_api {
    /** @var string Capability required to call the function. */
    const CAPABILITY = 'tool/mooload:setuptests';

    /** @var int Maximum number of functions described by one call. */
    const MAXFUNCTIONS = 20;

    /** @var int Maximum depth of the described structures. */
    const MAXDEPTH = 8;

    /**
     * Describes the parameters of get_function_definitions().
     * @return external_function_parameters
     */
    public static function get_function_definitions_parameters(): external_function_parameters {
        return new external_function_parameters([
            'names' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Name of a web service function.'),
                'Names of the functions to describe.'
            ),
        ]);
    }

    /**
     * Gets the definition of the parameters of web service functions.
     * Each definition is a JSON tree : {type: value|object|list, valuetype, desc, required, default, allownull,
     * children (object, keyed by name), content (list)}.
     *
     * @param string[] $names function names.
     * @return array one entry per requested function.
     */
    public static function get_function_definitions(array $names): array {
        $params = self::validate_parameters(self::get_function_definitions_parameters(), ['names' => $names]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability(self::CAPABILITY, $context);

        $result = [];
        foreach (array_slice(array_unique($params['names']), 0, self::MAXFUNCTIONS) as $name) {
            $entry = ['name' => $name, 'found' => 0, 'description' => '', 'definition' => ''];
            try {
                $info = external_api::external_function_info($name, IGNORE_MISSING);
                if ($info && !empty($info->parameters_desc)) {
                    $entry['found'] = 1;
                    $entry['description'] = (string)($info->description ?? '');
                    $entry['definition'] = json_encode(self::describe($info->parameters_desc, 0));
                }
            } catch (\Throwable $e) {
                debugging('Cannot describe web service function '.$name.' : '.$e->getMessage(), DEBUG_DEVELOPER);
            }
            $result[] = $entry;
        }
        return $result;
    }

    /**
     * Describes the result of get_function_definitions().
     * @return external_multiple_structure
     */
    public static function get_function_definitions_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'Name of the function.'),
                'found' => new external_value(PARAM_INT, '1 if the function exists and has been described.'),
                'description' => new external_value(PARAM_RAW, 'Description of the function.'),
                'definition' => new external_value(PARAM_RAW, 'JSON tree describing the parameters.'),
            ])
        );
    }

    /**
     * Converts an external description into a plain tree.
     * @param external_description $desc
     * @param int $depth
     * @return array
     */
    protected static function describe($desc, int $depth): array {
        $node = [
            'desc' => (string)($desc->desc ?? ''),
            'required' => (($desc->required ?? VALUE_REQUIRED) == VALUE_REQUIRED) ? 1 : 0,
        ];
        if (isset($desc->default) && !is_null($desc->default)) {
            $node['default'] = is_scalar($desc->default) ? $desc->default : json_encode($desc->default);
        }
        if (!empty($desc->allownull)) {
            $node['allownull'] = 1;
        }

        if ($depth >= self::MAXDEPTH) {
            $node['type'] = 'value';
            $node['valuetype'] = 'raw';
            return $node;
        }

        if (
            $desc instanceof \core_external\external_function_parameters ||
            $desc instanceof \core_external\external_single_structure
        ) {
            $node['type'] = 'object';
            $node['children'] = [];
            foreach ($desc->keys as $key => $child) {
                $node['children'][$key] = self::describe($child, $depth + 1);
            }
        } else if ($desc instanceof \core_external\external_multiple_structure) {
            $node['type'] = 'list';
            $node['content'] = self::describe($desc->content, $depth + 1);
        } else {
            $node['type'] = 'value';
            $node['valuetype'] = (string)($desc->type ?? 'raw');
        }
        return $node;
    }
}
