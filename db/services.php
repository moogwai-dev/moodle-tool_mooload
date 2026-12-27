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
 * Web-service function and service definitions for tool_mooload.
 *
 * After installing or upgrading the plugin, visit
 *   Site administration → Server → Web services → External functions
 * to confirm that tool_mooload_get_metrics is listed, then add it to
 * the "MooLoad Monitor" service (created automatically below).
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// phpcs:disable moodle.Commenting.ValidTags.Invalid
// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

/*
 * External function declarations.
 *
 * Each entry maps a web-service function name to the PHP class and method
 * that implements it, together with capability and context requirements.
 */

$functions = [

    'tool_mooload_get_metrics' => [
        // Fully-qualified class name of the external API class.
        'classname'     => 'tool_mooload\external\metrics_api',
        // Static method that implements the function (Moodle 4.x style).
        'methodname'    => 'get_metrics',
        // Human-readable description (resolved via lang string at runtime).
        'description'   => 'Get current host system metrics (CPU, memory, load averages).',
        // HTTP verb – GET because the function is read-only and has no side effects.
        'type'          => 'read',
        /*
         * Whether the function may be called without a login session.
         * Must be false: the capability check inside the function enforces auth.
         */
        'loginrequired' => true,
        // Allow AJAX calls with the Moodle session : the live dashboard (amd/src/dashboard.js) refreshes through it.
        'ajax'          => true,
        // Capabilities required in the system context.
        'capabilities'  => 'tool/mooload:readmetrics',
    ],

    // Load authorization handshake : MooLoad refuses to fire a load on a site that does not answer it.
    'tool_mooload_authorize_load' => [
        'classname'     => 'tool_mooload\external\link_api',
        'methodname'    => 'authorize_load',
        'description'   => 'Load authorization handshake with MooLoad (signed answer, administrator limits).',
        'type'          => 'read',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:readmetrics',
    ],

    // Technical environment of the site, limited to the categories the administrator shares (none by default).
    'tool_mooload_get_environment' => [
        'classname'     => 'tool_mooload\\external\\environment_api',
        'methodname'    => 'get_environment',
        'description'   => 'Technical environment of the site (versions, Moodle, PHP, database), limited to the '.
            'categories the administrator shares, for the analysis of load tests.',
        'type'          => 'read',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:readmetrics',
    ],

    // Profiling status : availability and activation of the profiling extensions, sharing levels. Always answered.
    'tool_mooload_get_profiling_status' => [
        'classname'     => 'tool_mooload\\external\\profiling_api',
        'methodname'    => 'get_profiling_status',
        'description'   => 'Whether a profiling extension is loaded and enabled, and what the administrator shares '.
            'of the profiling runs.',
        'type'          => 'read',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:readmetrics',
    ],

    // Profiling runs of a time range, only if the administrator shares them (disabled by default).
    'tool_mooload_get_profiling_runs' => [
        'classname'     => 'tool_mooload\\external\\profiling_api',
        'methodname'    => 'get_profiling_runs',
        'description'   => 'Profiling runs of a time range (totals, optional call graphs), only if the '.
            'administrator shares them, for the analysis of load tests.',
        'type'          => 'read',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:readmetrics',
    ],

    'tool_mooload_commit' => [
        'classname'     => 'tool_mooload\\external\\setup_api',
        'methodname'    => 'commit',
        'description'   => 'Commits a file uploaded in a draft area as the load test material of a purpose.',
        'type'          => 'write',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:setuptests',
    ],

    'tool_mooload_restore_course' => [
        'classname'     => 'tool_mooload\\external\\setup_api',
        'methodname'    => 'restore_course',
        'description'   => 'Restores a committed course backup into a category, '.
            'replacing the test course of the same shortname.',
        'type'          => 'write',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:setuptests',
    ],

    'tool_mooload_get_course_ids' => [
        'classname'     => 'tool_mooload\\external\\setup_api',
        'methodname'    => 'get_course_ids',
        'description'   => 'Gets the ids and context ids of the objects of a restored course that carry an idnumber.',
        'type'          => 'read',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:setuptests',
    ],

    'tool_mooload_reset_courses' => [
        'classname'     => 'tool_mooload\\external\\setup_api',
        'methodname'    => 'reset_courses',
        'description'   => 'Resets the user data of test courses (activities and structure kept), '.
            'with the defaults of the course reset form.',
        'type'          => 'write',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:setuptests',
    ],

    'tool_mooload_get_function_definitions' => [
        'classname'     => 'tool_mooload\\external\\wsdoc_api',
        'methodname'    => 'get_function_definitions',
        'description'   => 'Describes the parameters of web service functions (types, required, '.
            'structures), for the web service steps of MooLoad.',
        'type'          => 'read',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:setuptests',
    ],

    'tool_mooload_bulk_create_install_users' => [
        'classname'     => 'tool_mooload\\external\\setup_api',
        'methodname'    => 'bulk_create_install_users',
        'description'   => 'Creates or updates the test users listed in a committed CSV file, and enrols them '.
            'in the test courses.',
        'type'          => 'write',
        'loginrequired' => true,
        'ajax'          => false,
        'capabilities'  => 'tool/mooload:setuptests',
    ],
];

/*
 * Pre-built service definition.
 *
 * Moodle will create this service automatically on install/upgrade.
 * A site admin still needs to:
 *   1. Enable web services (Site admin → Advanced features).
 *   2. Enable the REST (or similar) protocol.
 *   3. Create the engine account and its token (account.php), or a dedicated user and a token for this service.
 */

$services = [

    'MooLoad Monitor' => [
        // Internal shortname used in tokens and logs.
        'shortname'     => 'mooload_monitor',
        // Functions included in this service by default.
        'functions'     => [
            'tool_mooload_get_metrics',
            'tool_mooload_authorize_load',
            'tool_mooload_get_environment',
            'tool_mooload_get_profiling_status',
            'tool_mooload_get_profiling_runs',
            'tool_mooload_commit',
            'tool_mooload_restore_course',
            'tool_mooload_bulk_create_install_users',
            'tool_mooload_get_course_ids',
            'tool_mooload_reset_courses',
            // Discovery of the functions the token can call, and of their parameters (web service steps).
            'core_webservice_get_site_info',
            'tool_mooload_get_function_definitions',
            // Standard functions used by MooLoad to prepare a test (existence and enrolment checks).
            'core_course_get_courses_by_field',
            'core_user_get_users_by_field',
            'core_enrol_get_users_courses',
        ],
        /*
         * 0 = unrestricted (any authorised user may create a token).
         * 1 = restricted (only admins may create tokens for this service).
         */
        'restrictedusers' => 1,
        // Whether the service is enabled immediately after installation.
        'enabled'       => 1,
        // Download-files permission (not needed for metrics).
        'downloadfiles' => 0,
        // Upload-files permission : allows the front end to push files to webservice/upload.php.
        'uploadfiles'   => 1,
    ],
];
