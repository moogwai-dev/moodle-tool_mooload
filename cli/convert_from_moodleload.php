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
 * Converts the configuration and the data of the former tool_moodleload plugin to tool_mooload.
 *
 * To run after tool_mooload is installed and BEFORE tool_moodleload is uninstalled : the uninstall of the former
 * plugin removes what it believes it owns, the conversion takes back what must survive it.
 *
 * Converted :
 * - the plugin settings (provisioning records excepted, tool_mooload keeps its own engine account and role) ;
 * - the committed load test material (files of the app_moodleload component, testcourse and testusers areas) ;
 * - the load test category and the courses it holds : tool_mooload adopts it, the former plugin no longer owns it ;
 * - the role overrides of the capabilities tool/moodleload:readmetrics and tool/moodleload:setuptests ;
 * - the authorised users and the tokens of the moodleload_monitor service, moved to mooload_monitor (the tokens of the
 *   former engine account are given to the new one, so the MooLoad engine keeps its token) ;
 * - optionally (--logs), the standard log records of the former component.
 *
 * Dry run by default : nothing is written without --run.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

define('CLI_SCRIPT', true);

require(__DIR__.'/../../../../config.php');
require_once($CFG->libdir.'/clilib.php');
require_once($CFG->libdir.'/accesslib.php');

[$options, $unrecognized] = cli_get_params(
    ['run' => false, 'logs' => false, 'force' => false, 'help' => false],
    ['r' => 'run', 'l' => 'logs', 'f' => 'force', 'h' => 'help']
);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)));
}

if ($options['help']) {
    $help = "Converts the configuration and the data of tool_moodleload to tool_mooload.

Run it after tool_mooload is installed and before tool_moodleload is uninstalled.
Without --run, only displays what would be converted.

Options:
-r, --run     Performs the conversion.
-l, --logs    Also renames the component and the event names in the standard log (may be long on big sites).
-f, --force   Runs again a conversion already done (the settings of tool_mooload are overwritten again).
-h, --help    Prints this help.

Example:
\$ sudo -u www-data /usr/bin/php admin/tool/mooload/cli/convert_from_moodleload.php --run
";
    echo $help;
    exit(0);
}

/** Former component. */
const OLD_COMPONENT = 'tool_moodleload';
/** New component. */
const NEW_COMPONENT = 'tool_mooload';
/** Component of the committed load test files in the former plugin. */
const OLD_FILECOMPONENT = 'app_moodleload';
/** Component of the committed load test files in the new plugin. */
const NEW_FILECOMPONENT = 'tool_mooload';
/** Former web service. */
const OLD_SERVICE = 'moodleload_monitor';
/** New web service. */
const NEW_SERVICE = 'mooload_monitor';

$dryrun = empty($options['run']);
$prefix = $dryrun ? '[dry run] ' : '';

$oldconfig = (array)get_config(OLD_COMPONENT);
if (empty($oldconfig)) {
    cli_error('No configuration of '.OLD_COMPONENT.' found : nothing to convert (already uninstalled ?).');
}
if (empty(get_config(NEW_COMPONENT, 'version'))) {
    cli_error(NEW_COMPONENT.' is not installed : run the Moodle upgrade first.');
}
if (get_config(NEW_COMPONENT, 'convertedfrommoodleload') && empty($options['force'])) {
    cli_error('The conversion was already done on '.userdate(get_config(NEW_COMPONENT, 'convertedfrommoodleload')).
        '. Use --force to run it again.');
}
if (!empty($CFG->forced_plugin_settings[OLD_COMPONENT])) {
    cli_writeln('WARNING : config.php forces settings of '.OLD_COMPONENT.
        ' ($CFG->forced_plugin_settings) : rename them to '.NEW_COMPONENT.' by hand.');
}
if (!file_exists($CFG->dirroot.'/admin/tool/moodleload/version.php')) {
    cli_writeln('WARNING : the code of '.OLD_COMPONENT.' is no longer on disk : its uninstall will not remove its '.
        'engine account and its role, remove them by hand.');
}

cli_heading($prefix.'Conversion of '.OLD_COMPONENT.' to '.NEW_COMPONENT);

$transaction = $dryrun ? null : $DB->start_delegated_transaction();

tool_mooload_convert_settings($oldconfig, $dryrun, $prefix);
tool_mooload_convert_files($dryrun, $prefix);
tool_mooload_convert_category($oldconfig, $dryrun, $prefix);
tool_mooload_convert_capabilities($dryrun, $prefix);
tool_mooload_convert_service($oldconfig, $dryrun, $prefix);
if (!empty($options['logs'])) {
    tool_mooload_convert_logs($dryrun, $prefix);
}

if (!$dryrun) {
    set_config('convertedfrommoodleload', time(), NEW_COMPONENT);
    $transaction->allow_commit();
    cli_writeln('');
    cli_writeln('Conversion done. '.OLD_COMPONENT.' can now be uninstalled.');
} else {
    cli_writeln('');
    cli_writeln('Dry run : nothing was written. Use --run to convert.');
}
exit(0);

/**
 * Copies the settings of the former plugin. The provisioning records stay those of tool_mooload : the category is
 * handled apart, the engine account and the role of the former plugin are removed by its uninstall.
 *
 * @param array $oldconfig the configuration of the former plugin.
 * @param bool $dryrun
 * @param string $prefix prefix of the output lines.
 */
function tool_mooload_convert_settings(array $oldconfig, bool $dryrun, string $prefix): void {
    $excluded = [
        'version',
        'provisioneduserid',
        'provisioneduserowned',
        'provisionedroleid',
        'provisionedcategoryid',
        'provisionedcategoryowned',
    ];

    cli_writeln('');
    cli_writeln('Settings :');
    $newconfig = (array)get_config(NEW_COMPONENT);
    $count = 0;
    foreach ($oldconfig as $name => $value) {
        if (in_array($name, $excluded)) {
            continue;
        }
        if (array_key_exists($name, $newconfig) && (string)$newconfig[$name] === (string)$value) {
            continue;
        }
        $shown = in_array($name, ['token', 'httpauthpassword']) ? '********' : $value;
        cli_writeln('  '.$prefix.$name.' = '.$shown);
        if (!$dryrun) {
            set_config($name, $value, NEW_COMPONENT);
        }
        $count++;
    }
    cli_writeln('  '.$count.' setting(s) converted.');
}

/**
 * Moves the committed load test material to the file component of tool_mooload. A purpose already committed in
 * tool_mooload is kept, the former file is left to the uninstall of the former plugin.
 *
 * @param bool $dryrun
 * @param string $prefix prefix of the output lines.
 */
function tool_mooload_convert_files(bool $dryrun, string $prefix): void {
    $fs = get_file_storage();
    $contextid = context_system::instance()->id;

    cli_writeln('');
    cli_writeln('Load test material :');
    $count = 0;
    foreach (\tool_mooload\external\setup_api::PURPOSES as $purpose) {
        $oldfiles = $fs->get_area_files($contextid, OLD_FILECOMPONENT, $purpose, false, 'itemid, filepath, filename', false);
        if (!$oldfiles) {
            continue;
        }
        if (!$fs->is_area_empty($contextid, NEW_FILECOMPONENT, $purpose)) {
            cli_writeln('  '.$purpose.' : already committed in '.NEW_COMPONENT.', the former file is not converted.');
            continue;
        }
        foreach ($oldfiles as $file) {
            cli_writeln('  '.$prefix.$purpose.' : '.$file->get_filepath().$file->get_filename().
                ' ('.display_size($file->get_filesize()).')');
            if (!$dryrun) {
                $fs->create_file_from_storedfile(['component' => NEW_FILECOMPONENT], $file);
            }
            $count++;
        }
        if (!$dryrun) {
            $fs->delete_area_files($contextid, OLD_FILECOMPONENT, $purpose);
        }
    }
    cli_writeln('  '.$count.' file(s) converted.');
}

/**
 * Gives the load test category of the former plugin to tool_mooload, and takes it from the former plugin so that its
 * uninstall does not remove it. An empty category created by the install of tool_mooload is removed in favour of it.
 *
 * @param array $oldconfig the configuration of the former plugin.
 * @param bool $dryrun
 * @param string $prefix prefix of the output lines.
 *
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 */
function tool_mooload_convert_category(array $oldconfig, bool $dryrun, string $prefix): void {
    cli_writeln('');
    cli_writeln('Load test category :');

    $oldid = (int)($oldconfig['provisionedcategoryid'] ?? 0);
    $oldcategory = $oldid ? core_course_category::get($oldid, IGNORE_MISSING, true) : null;
    if (!$oldcategory) {
        cli_writeln('  The former plugin has no category : nothing to convert.');
        return;
    }
    $oldowned = !empty($oldconfig['provisionedcategoryowned']);

    $newid = (int)get_config(NEW_COMPONENT, 'provisionedcategoryid');
    $newowned = (bool)get_config(NEW_COMPONENT, 'provisionedcategoryowned');
    $newcategory = $newid ? core_course_category::get($newid, IGNORE_MISSING, true) : null;

    if ($newcategory && $newid !== $oldid) {
        if (!$newowned || $newcategory->get_courses_count() > 0 || $newcategory->has_children()) {
            cli_writeln('  '.NEW_COMPONENT.' already uses the category "'.$newcategory->get_formatted_name().'" (id '.
                $newid.'), not empty or not its own : it is kept, the courses of "'.$oldcategory->get_formatted_name().
                '" (id '.$oldid.') are to be moved by hand.');
            return;
        }
        cli_writeln('  '.$prefix.'Removes the empty category "'.$newcategory->get_formatted_name().'" (id '.$newid.
            ') created by the install of '.NEW_COMPONENT.'.');
        if (!$dryrun) {
            $newcategory->delete_full(false);
        }
    }

    cli_writeln('  '.$prefix.NEW_COMPONENT.' adopts the category "'.$oldcategory->get_formatted_name().'" (id '.$oldid.
        ', '.$oldcategory->get_courses_count().' course(s)).');
    if (!$dryrun) {
        set_config('provisionedcategoryid', $oldid, NEW_COMPONENT);
        // Owned by the new plugin only if the former one had created it ; an adopted category stays not owned.
        set_config('provisionedcategoryowned', ($oldowned || ($newowned && $newid === $oldid)) ? 1 : 0, NEW_COMPONENT);
        // The former plugin must not remove it at uninstall.
        set_config('provisionedcategoryowned', 0, OLD_COMPONENT);
    }
}

/**
 * Copies the role overrides of the former capabilities to the new ones. An override already defined on the new
 * capability (such as the defaults of the manager archetype) is kept.
 *
 * @param bool $dryrun
 * @param string $prefix prefix of the output lines.
 */
function tool_mooload_convert_capabilities(bool $dryrun, string $prefix): void {
    global $DB;

    cli_writeln('');
    cli_writeln('Capability overrides :');
    $count = 0;
    foreach (['readmetrics', 'setuptests'] as $name) {
        $oldcap = 'tool/moodleload:'.$name;
        $newcap = 'tool/mooload:'.$name;
        $overrides = $DB->get_records('role_capabilities', ['capability' => $oldcap], 'id');
        foreach ($overrides as $override) {
            $conditions = ['roleid' => $override->roleid, 'contextid' => $override->contextid, 'capability' => $newcap];
            if ($DB->record_exists('role_capabilities', $conditions)) {
                continue;
            }
            $role = $DB->get_field('role', 'shortname', ['id' => $override->roleid]);
            cli_writeln('  '.$prefix.$newcap.' : role '.$role.', context '.$override->contextid.
                ', permission '.$override->permission);
            if (!$dryrun) {
                assign_capability($newcap, $override->permission, $override->roleid, $override->contextid);
            }
            $count++;
        }
    }
    cli_writeln('  '.$count.' override(s) converted.');
}

/**
 * Moves the authorised users and the tokens of the former web service to the new one. The tokens of the former
 * engine account are given to the engine account of tool_mooload, so the MooLoad engine keeps its token ; the former
 * account is then removed by the uninstall of the former plugin.
 *
 * @param array $oldconfig the configuration of the former plugin.
 * @param bool $dryrun
 * @param string $prefix prefix of the output lines.
 *
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 */
function tool_mooload_convert_service(array $oldconfig, bool $dryrun, string $prefix): void {
    global $DB;

    cli_writeln('');
    cli_writeln('Web service :');
    $oldservice = $DB->get_record('external_services', ['shortname' => OLD_SERVICE]);
    $newservice = $DB->get_record('external_services', ['shortname' => NEW_SERVICE]);
    if (!$oldservice || !$newservice) {
        cli_writeln('  '.(!$oldservice ? OLD_SERVICE : NEW_SERVICE).' does not exist : nothing to convert.');
        return;
    }
    $oldengineid = (int)($oldconfig['provisioneduserid'] ?? 0);
    $newengineid = (int)get_config(NEW_COMPONENT, 'provisioneduserid');

    // Authorised users. The former engine account is not authorised again : it is about to be removed.
    $authorised = $DB->get_records('external_services_users', ['externalserviceid' => $oldservice->id], 'id');
    foreach ($authorised as $record) {
        if ((int)$record->userid === $oldengineid) {
            continue;
        }
        $conditions = ['externalserviceid' => $newservice->id, 'userid' => $record->userid];
        if ($DB->record_exists('external_services_users', $conditions)) {
            continue;
        }
        cli_writeln('  '.$prefix.'Authorises user '.$record->userid.' on '.NEW_SERVICE.'.');
        if (!$dryrun) {
            $record->externalserviceid = $newservice->id;
            unset($record->id);
            $DB->insert_record('external_services_users', $record);
        }
    }

    // Tokens. Same token value, so the clients configured with it go on authenticating.
    $tokens = $DB->get_records('external_tokens', ['externalserviceid' => $oldservice->id], 'id');
    foreach ($tokens as $token) {
        $userid = (int)$token->userid;
        if ($userid === $oldengineid) {
            if (!$newengineid) {
                cli_writeln('  Token '.$token->id.' of the former engine account : '.NEW_COMPONENT.
                    ' has no engine account, the token is not converted.');
                continue;
            }
            $userid = $newengineid;
        }
        $name = $token->name ?? '';
        cli_writeln('  '.$prefix.'Moves token '.$token->id.($name !== '' ? ' ('.$name.')' : '').' to '.NEW_SERVICE.
            ', user '.$userid.'.');
        if (!$dryrun) {
            $DB->update_record('external_tokens', (object)[
                'id' => $token->id,
                'externalserviceid' => $newservice->id,
                'userid' => $userid,
            ]);
        }
    }
}

/**
 * Renames the component and the event names of the former plugin in the standard log.
 *
 * @param bool $dryrun
 * @param string $prefix prefix of the output lines.
 */
function tool_mooload_convert_logs(bool $dryrun, string $prefix): void {
    global $DB;

    cli_writeln('');
    cli_writeln('Standard log :');
    $dbman = $DB->get_manager();
    if (!$dbman->table_exists('logstore_standard_log')) {
        cli_writeln('  No standard log table : nothing to convert.');
        return;
    }
    $count = $DB->count_records('logstore_standard_log', ['component' => OLD_COMPONENT]);
    cli_writeln('  '.$prefix.$count.' log record(s) of '.OLD_COMPONENT.' renamed to '.NEW_COMPONENT.'.');
    if ($dryrun || !$count) {
        return;
    }
    $sql = "UPDATE {logstore_standard_log}
               SET component = :newcomponent,
                   eventname = REPLACE(eventname, :oldnamespace, :newnamespace)
             WHERE component = :oldcomponent";
    $DB->execute($sql, [
        'newcomponent' => NEW_COMPONENT,
        'oldnamespace' => '\\'.OLD_COMPONENT.'\\',
        'newnamespace' => '\\'.NEW_COMPONENT.'\\',
        'oldcomponent' => OLD_COMPONENT,
    ]);
}
