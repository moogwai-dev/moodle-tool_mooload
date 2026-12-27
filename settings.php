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
 * Admin settings page for tool_mooload.
 *
 * Adds a single "MooLoad Monitor" node under
 *   Site administration → Plugins → Admin tools.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/*
 * $hassiteconfig is set by Moodle's admin settings framework before this file
 * is included; only add settings when the current user is a site admin.
 */
if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'tool_mooload',
        new lang_string('settings', 'tool_mooload')
    );

    // Engine account : created from its own page, at the request of the administrator.
    $settings->add(new admin_setting_heading(
        'tool_mooload/accountheading',
        new lang_string('accountlink', 'tool_mooload'),
        new lang_string(
            'accountsetting_desc',
            'tool_mooload',
            (new moodle_url('/admin/tool/mooload/account.php'))->out(false)
        )
    ));

    // CPU snapshot cache TTL.
    $settings->add(new admin_setting_configtext(
        'tool_mooload/cache_ttl',
        new lang_string('cache_ttl', 'tool_mooload'),
        new lang_string('cache_ttl_desc', 'tool_mooload'),
        5, // Default: 5 seconds.
        PARAM_INT   // Validate as a positive integer.
    ));

    // Load authorization (handshake answered to MooLoad before any load test).
    $settings->add(new admin_setting_heading(
        'tool_mooload/loadauthheading',
        new lang_string('loadauthheading', 'tool_mooload'),
        new lang_string('loadauthheading_desc', 'tool_mooload')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'tool_mooload/allowload',
        new lang_string('allowload', 'tool_mooload'),
        new lang_string('allowload_desc', 'tool_mooload'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'tool_mooload/maxload',
        new lang_string('maxload', 'tool_mooload'),
        new lang_string('maxload_desc', 'tool_mooload'),
        0,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'tool_mooload/allowedhours',
        new lang_string('allowedhours', 'tool_mooload'),
        new lang_string('allowedhours_desc', 'tool_mooload'),
        '',
        '/^\s*(\d{1,2}\s*-\s*\d{1,2}\s*(,\s*\d{1,2}\s*-\s*\d{1,2}\s*)*)?$/'
    ));

    // MooLoad front end (engine status view).
    $settings->add(new admin_setting_configtext(
        'tool_mooload/frontendurl',
        new lang_string('frontendurl', 'tool_mooload'),
        new lang_string('frontendurl_desc', 'tool_mooload'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'tool_mooload/token',
        new lang_string('token', 'tool_mooload'),
        new lang_string('token_desc', 'tool_mooload'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'tool_mooload/timeout',
        new lang_string('timeout', 'tool_mooload'),
        new lang_string('timeout_desc', 'tool_mooload'),
        10,
        PARAM_INT
    ));

    // Optional HTTP authentication of the front end (protected preprod, etc.).
    $settings->add(new admin_setting_heading(
        'tool_mooload/httpauthheading',
        new lang_string('httpauthheading', 'tool_mooload'),
        new lang_string('httpauthheading_desc', 'tool_mooload')
    ));

    $settings->add(new admin_setting_configtext(
        'tool_mooload/httpauthuser',
        new lang_string('httpauthuser', 'tool_mooload'),
        new lang_string('httpauthuser_desc', 'tool_mooload'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'tool_mooload/httpauthpassword',
        new lang_string('httpauthpassword', 'tool_mooload'),
        new lang_string('httpauthpassword_desc', 'tool_mooload'),
        ''
    ));

    $settings->add(new admin_setting_configselect(
        'tool_mooload/httpauthmethod',
        new lang_string('httpauthmethod', 'tool_mooload'),
        new lang_string('httpauthmethod_desc', 'tool_mooload'),
        'basic',
        [
            'basic' => new lang_string('httpauthmethod_basic', 'tool_mooload'),
            'digest' => new lang_string('httpauthmethod_digest', 'tool_mooload'),
            'any' => new lang_string('httpauthmethod_any', 'tool_mooload'),
        ]
    ));

    // Technical environment shared with MooLoad for the analysis of load tests (all disabled by default).
    $settings->add(new admin_setting_heading(
        'tool_mooload/envshareheading',
        new lang_string('envshareheading', 'tool_mooload'),
        new lang_string(
            'envshareheading_desc',
            'tool_mooload',
            (new moodle_url('/admin/tool/mooload/environment.php'))->out(false)
        )
    ));
    foreach (\tool_mooload\environment::CATEGORIES as $category) {
        $settings->add(new admin_setting_configcheckbox(
            'tool_mooload/envshare_' . $category,
            new lang_string('envshare_' . $category, 'tool_mooload'),
            new lang_string('envshare_' . $category . '_desc', 'tool_mooload'),
            0
        ));
    }

    // Profiling runs shared with MooLoad (both disabled by default, the call graphs need the runs list).
    $settings->add(new admin_setting_heading(
        'tool_mooload/profilingshareheading',
        new lang_string('profilingshareheading', 'tool_mooload'),
        new lang_string(
            'profilingshareheading_desc',
            'tool_mooload',
            (new moodle_url('/admin/settings.php', ['section' => 'profiling']))->out(false)
        )
    ));
    $settings->add(new admin_setting_configcheckbox(
        'tool_mooload/profilingshare',
        new lang_string('profilingshare', 'tool_mooload'),
        new lang_string('profilingshare_desc', 'tool_mooload'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'tool_mooload/profilingsharedata',
        new lang_string('profilingsharedata', 'tool_mooload'),
        new lang_string('profilingsharedata_desc', 'tool_mooload'),
        0
    ));
    $settings->hide_if('tool_mooload/profilingsharedata', 'tool_mooload/profilingshare');

    // Register the settings page in the admin tree.
    $ADMIN->add('tools', $settings);

    /*
     * Engine and injectors status view (site administrators only, see view.php),
     * listed under Site administration > Development, next to the other test tools.
     */
    $ADMIN->add('development', new admin_externalpage(
        'tool_mooload_status',
        new lang_string('statuslink', 'tool_mooload'),
        new moodle_url('/admin/tool/mooload/view.php'),
        'moodle/site:config'
    ));

    // Creation of the account MooLoad uses on this site.
    $ADMIN->add('development', new admin_externalpage(
        'tool_mooload_account',
        new lang_string('accountlink', 'tool_mooload'),
        new moodle_url('/admin/tool/mooload/account.php'),
        'moodle/site:config'
    ));

    // Preview of the technical environment that can be shared with MooLoad.
    $ADMIN->add('development', new admin_externalpage(
        'tool_mooload_environment',
        new lang_string('envpreview', 'tool_mooload'),
        new moodle_url('/admin/tool/mooload/environment.php'),
        'moodle/site:config'
    ));

    // Host metrics dashboard (CPU, memory, load, network), next to the status view.
    $ADMIN->add('development', new admin_externalpage(
        'tool_mooload_dashboard',
        new lang_string('dashboardlink', 'tool_mooload'),
        new moodle_url('/admin/tool/mooload/index.php'),
        'tool/mooload:readmetrics'
    ));
}
