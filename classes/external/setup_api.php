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
// phpcs:disable moodle.Commenting.ValidTags.Invalid

namespace tool_mooload\external;

defined('MOODLE_INTERNAL') || die();

// Moodle 4.1 : aliases of the core_external classes (loads lib/externallib.php).
require_once(__DIR__.'/../../externallib_compat.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use core_text;
use tool_mooload\local\material;

require_once($CFG->dirroot.'/course/lib.php');

/**
 * Web service functions preparing the load test material : course backups and users.
 *
 * The material is uploaded through webservice/upload.php into a draft area, committed here into a file area of
 * the system context, then used by the two other functions. Only one file is kept per purpose. The users file is deleted
 * once imported, and any file left is deleted after one day (scheduled task cleanup_files).
 *
 * The functions only change the courses and the users created by the plugin (see tool_mooload\local\material), with the
 * core capabilities of the caller on top of the capability of the plugin.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class setup_api extends external_api {
    /** @var string[] Purposes a committed file can have. */
    const PURPOSES = ['testcourse', 'testusers'];

    /** @var string Component of the file areas holding the committed files. */
    const FILECOMPONENT = 'tool_mooload';

    /** @var string Capability required to call the functions. */
    const CAPABILITY = 'tool/mooload:setuptests';

    /** @var string[] Columns the users CSV file must contain. */
    const REQUIRED_COLUMNS = ['username', 'firstname', 'lastname', 'email'];

    /** @var int Number of enrolment slots (enrol1..enrol4) of the users CSV file. */
    const ENROL_SLOTS = 4;

    /** @var string Default prefix of the idnumbers published to MooLoad by get_course_ids(). */
    const IDNUMBER_PREFIX = 'mdt_';

    // Commit.
    /**
     * Describes the parameters of commit().
     * @return external_function_parameters
     */
    public static function commit_parameters(): external_function_parameters {
        return new external_function_parameters([
            'draftitemid' => new external_value(PARAM_INT, 'Draft item id of the uploaded file.'),
            'purpose' => new external_value(PARAM_ALPHA, 'Purpose of the file : testcourse or testusers.'),
        ]);
    }

    /**
     * Commits the single file of a draft area as the load test material of a purpose.
     * The file replaces the previous one of the same purpose.
     *
     * @param int $draftitemid draft item id of the upload.
     * @param string $purpose testcourse or testusers.
     * @return array the committed file.
     */
    public static function commit(int $draftitemid, string $purpose): array {
        global $USER;

        $params = self::validate_parameters(self::commit_parameters(), [
            'draftitemid' => $draftitemid,
            'purpose' => $purpose,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability(self::CAPABILITY, $context);

        if (!in_array($params['purpose'], self::PURPOSES, true)) {
            throw new \moodle_exception('setupbadpurpose', 'tool_mooload');
        }

        $fs = get_file_storage();
        $usercontext = \context_user::instance($USER->id);
        $draftfiles = $fs->get_area_files($usercontext->id, 'user', 'draft', $params['draftitemid'], 'id', false);
        if (count($draftfiles) !== 1) {
            throw new \moodle_exception('setupsinglefile', 'tool_mooload');
        }
        $draft = reset($draftfiles);

        // Only one file per purpose at a time : the previous one is replaced.
        $fs->delete_area_files($context->id, self::FILECOMPONENT, $params['purpose'], 0);
        $stored = $fs->create_file_from_storedfile([
            'contextid' => $context->id,
            'component' => self::FILECOMPONENT,
            'filearea' => $params['purpose'],
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $draft->get_filename(),
            'timecreated' => time(),
        ], $draft);
        $fs->delete_area_files($usercontext->id, 'user', 'draft', $params['draftitemid']);

        return [
            'storedfileid' => (int)$stored->get_id(),
            'purpose' => $params['purpose'],
            'filename' => $stored->get_filename(),
            'filesize' => (int)$stored->get_filesize(),
        ];
    }

    /**
     * Describes the return value of commit().
     * @return external_single_structure
     */
    public static function commit_returns(): external_single_structure {
        return new external_single_structure([
            'storedfileid' => new external_value(PARAM_INT, 'Id of the committed file.'),
            'purpose' => new external_value(PARAM_ALPHA, 'Purpose of the file.'),
            'filename' => new external_value(PARAM_TEXT, 'Name of the file.'),
            'filesize' => new external_value(PARAM_INT, 'Size of the file in bytes.'),
        ]);
    }

    // Restore_course.
    /**
     * Describes the parameters of restore_course().
     * @return external_function_parameters
     */
    public static function restore_course_parameters(): external_function_parameters {
        return new external_function_parameters([
            'storedfileid' => new external_value(PARAM_INT, 'Id of the committed course backup (purpose testcourse).'),
            'categoryid' => new external_value(
                PARAM_INT,
                'Id of the category receiving the course. 0 : the category of the load tests.',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Restores a committed course backup into a category. A test course of the same shortname, created by a previous
     * call, is replaced : it is deleted only once the backup has been checked. A course of the same shortname that the
     * plugin did not create is never touched, the call is refused.
     *
     * @param int $storedfileid id of the committed backup.
     * @param int $categoryid id of the target category, 0 for the category of the load tests.
     * @return array the restored course.
     */
    public static function restore_course(int $storedfileid, int $categoryid = 0): array {
        global $CFG, $DB;
        require_once($CFG->dirroot.'/course/lib.php');
        require_once($CFG->dirroot.'/backup/util/includes/restore_includes.php');

        $params = self::validate_parameters(self::restore_course_parameters(), [
            'storedfileid' => $storedfileid,
            'categoryid' => $categoryid,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability(self::CAPABILITY, $context);

        $file = self::get_committed_file($params['storedfileid'], 'testcourse');
        $category = \core_course_category::get($params['categoryid'] ?: self::get_test_category_id());
        require_capability('moodle/course:create', $category->get_context());
        require_capability('moodle/restore:restorecourse', $category->get_context());

        $tempdir = 'tool_mooload_restore_'.$file->get_id().'_'.time();
        $backuppath = make_backup_temp_directory($tempdir);
        try {
            $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $backuppath);
            $info = self::read_backup_information($backuppath);

            // Update of the test material : only a course restored by a previous run can be replaced.
            $existing = $DB->get_record('course', ['shortname' => $info->shortname]);
            if ($existing) {
                if (!material::is_test_course($existing)) {
                    throw new \moodle_exception('setupcoursenottest', 'tool_mooload', '', $info->shortname);
                }
                require_capability('moodle/course:delete', \context_course::instance($existing->id));
            }

            $courseid = self::restore_new_course($tempdir, $info, (int)$category->id, $existing ?: null);
            self::restore_course_idnumber($courseid, $backuppath);
        } finally {
            fulldelete($backuppath);
        }

        return [
            'courseid' => $courseid,
            'shortname' => $DB->get_field('course', 'shortname', ['id' => $courseid], MUST_EXIST),
            'categoryid' => (int)$category->id,
        ];
    }

    /**
     * Restores an extracted backup into a new course, recorded as a test course. The course to replace is deleted between
     * the check of the backup and the restoration itself, which then finds its names free, and cannot link the new course
     * to the questions of the previous one. Nothing remains of the new course when the restoration fails.
     *
     * @param string $tempdir name of the backup temp directory.
     * @param \stdClass $info identity of the course, see read_backup_information().
     * @param int $categoryid id of the target category.
     * @param \stdClass|null $replaced the test course to replace.
     * @return int the id of the new course.
     */
    protected static function restore_new_course(
        string $tempdir,
        \stdClass $info,
        int $categoryid,
        ?\stdClass $replaced
    ): int {
        global $USER;

        // Temporary names if the course to replace still exists : the restoration sets those of the backup.
        [$fullname, $shortname] = \restore_dbops::calculate_course_names(0, $info->fullname, $info->shortname);
        $courseid = (int)\restore_dbops::create_new_course($fullname, $shortname, $categoryid);
        // Recorded at once : a restoration killed by the server must stay replaceable.
        material::mark_course($courseid);
        $controller = null;
        try {
            $controller = new \restore_controller(
                $tempdir,
                $courseid,
                \backup::INTERACTIVE_NO,
                \backup::MODE_GENERAL,
                $USER->id,
                \backup::TARGET_NEW_COURSE
            );
            // The temporary tables are dropped after the check : deleting the replaced course may use them (recycle bin).
            $controller->execute_precheck(true);
            if (array_key_exists('errors', $controller->get_precheck_results())) {
                throw new \moodle_exception('setupbadbackup', 'tool_mooload');
            }
            if ($replaced) {
                delete_course($replaced, false);
                material::forget_course((int)$replaced->id);
            }
            $controller->execute_plan();
            // The restoration may have changed the creation time of the course.
            material::mark_course($courseid);
        } catch (\Throwable $ex) {
            delete_course($courseid, false);
            material::forget_course($courseid);
            throw $ex;
        } finally {
            if ($controller) {
                $controller->destroy();
            }
        }
        return $courseid;
    }

    /**
     * Describes the return value of restore_course().
     * @return external_single_structure
     */
    public static function restore_course_returns(): external_single_structure {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, 'Id of the restored course.'),
            'shortname' => new external_value(PARAM_TEXT, 'Shortname of the restored course.'),
            'categoryid' => new external_value(PARAM_INT, 'Id of the category of the course.'),
        ]);
    }

    // Bulk_create_install_users.
    /**
     * Describes the parameters of bulk_create_install_users().
     * @return external_function_parameters
     */
    public static function bulk_create_install_users_parameters(): external_function_parameters {
        return new external_function_parameters([
            'storedfileid' => new external_value(PARAM_INT, 'Id of the committed users CSV file (purpose testusers).'),
            'offset' => new external_value(
                PARAM_INT,
                'Index (from 0) of the first data row to process. The header is not counted.',
                VALUE_DEFAULT,
                0
            ),
            'limit' => new external_value(
                PARAM_INT,
                'Max number of data rows to process in this call. 0 : all the remaining rows.',
                VALUE_DEFAULT,
                0
            ),
            'keeppasswords' => new external_value(
                PARAM_BOOL,
                'If true, the password of an already existing user is left untouched (no costly hashing).',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Creates or updates the users listed in a committed CSV file. Users are matched on their username. Only the users
     * created by a previous call can be updated : the row of any other existing user is reported in error.
     * Then, for each slot 1 to 4, a row can enrol the user : enrol<n> (enrolment method, installed and enabled),
     * enrolcourse<n> (course shortname), role<n> (role shortname) and groupname<n> (group, created when missing).
     * Only the test courses restored by the plugin are accepted, with a role the caller can assign.
     * A failing user or enrolment is reported and does not stop the other rows.
     * The file can be processed by blocks (offset and limit), so that a call stays short : the caller loops
     * until 'next' is -1. The operation is idempotent : replaying a block creates nothing twice, and plays again
     * the enrolments and the groups. The file, which may hold passwords, is deleted with its last block.
     *
     * @param int $storedfileid id of the committed CSV file.
     * @param int $offset index (from 0) of the first data row to process.
     * @param int $limit max number of rows to process, 0 for all the remaining rows.
     * @param bool $keeppasswords leave the password of existing users untouched.
     * @return array counts of created, updated and enrolled, the rows in error, and the position in the file.
     */
    public static function bulk_create_install_users(
        int $storedfileid,
        int $offset = 0,
        int $limit = 0,
        $keeppasswords = false
    ): array {
        global $CFG;
        require_once($CFG->libdir.'/enrollib.php');

        $params = self::validate_parameters(self::bulk_create_install_users_parameters(), [
            'storedfileid' => $storedfileid,
            'offset' => $offset,
            'limit' => $limit,
            'keeppasswords' => $keeppasswords,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability(self::CAPABILITY, $context);
        require_capability('moodle/user:create', $context);
        require_capability('moodle/user:update', $context);

        $file = self::get_committed_file($params['storedfileid'], 'testusers');
        $allrows = self::parse_csv($file->get_content());

        // Rows are keyed by their line number in the file : the block is cut by position, keeping the keys.
        $total = count($allrows);
        $start = max(0, $params['offset']);
        $rows = array_slice($allrows, $start, $params['limit'] > 0 ? $params['limit'] : null, true);
        $end = $start + count($rows);

        $result = [
            'created' => 0,
            'updated' => 0,
            'enrolled' => 0,
            'errors' => [],
            'total' => $total,
            'processed' => count($rows),
            'next' => ($end >= $total) ? -1 : $end,
        ];
        foreach ($rows as $line => $row) {
            try {
                if (!empty($params['keeppasswords'])) {
                    $row['keeppassword'] = 1;
                }
                $saved = self::save_user($row);
                $result[$saved->action]++;
            } catch (\moodle_exception $ex) {
                $result['errors'][] = ['line' => $line, 'message' => $ex->getMessage()];
                continue;
            }

            for ($slot = 1; $slot <= self::ENROL_SLOTS; $slot++) {
                if (trim($row['enrol'.$slot] ?? '') === '') {
                    continue;
                }
                try {
                    self::enrol_slot((int)$saved->userid, $row, $slot);
                    $result['enrolled']++;
                } catch (\moodle_exception $ex) {
                    $result['errors'][] = ['line' => $line, 'message' => $ex->getMessage()];
                }
            }
        }
        if ($result['next'] === -1) {
            // The file may hold names, addresses and passwords : never kept after the import.
            $file->delete();
        }
        return $result;
    }

    /**
     * Describes the return value of bulk_create_install_users().
     * @return external_single_structure
     */
    public static function bulk_create_install_users_returns(): external_single_structure {
        return new external_single_structure([
            'created' => new external_value(PARAM_INT, 'Number of created users.'),
            'updated' => new external_value(PARAM_INT, 'Number of updated users.'),
            'enrolled' => new external_value(PARAM_INT, 'Number of enrolments made.'),
            'errors' => new external_multiple_structure(
                new external_single_structure([
                    'line' => new external_value(PARAM_INT, 'Line of the file.'),
                    'message' => new external_value(PARAM_TEXT, 'Reason of the error.'),
                ]),
                'Rows which could not be saved.'
            ),
            'total' => new external_value(PARAM_INT, 'Number of data rows of the file.'),
            'processed' => new external_value(PARAM_INT, 'Number of rows processed by this call.'),
            'next' => new external_value(PARAM_INT, 'Offset of the next block to process, -1 when the file is done.'),
        ]);
    }

    // Helpers.
    // Course ids.
    /**
     * Describes the parameters of get_course_ids().
     * @return external_function_parameters
     */
    public static function get_course_ids_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Id of the course, as returned by tool_mooload_restore_course.'),
            'prefix' => new external_value(
                PARAM_RAW_TRIMMED,
                'Only the objects whose idnumber starts with this prefix are returned. Empty : all the non empty idnumbers.',
                VALUE_DEFAULT,
                self::IDNUMBER_PREFIX
            ),
        ]);
    }

    /**
     * Gets the ids of the objects of a restored course that carry an idnumber (course, activities, groups, groupings).
     * The idnumbers survive the backup and restore, so the author of a scenario marks the objects MooLoad needs
     * (for instance mtd_forum1) and gets back their ids and context ids, to feed the site variables of the scenario.
     * Ids are new at each restore : they must be read again after each restoration.
     * Course sections have no idnumber in Moodle and cannot be published this way.
     *
     * @param int $courseid the course.
     * @param string $prefix idnumber prefix filter. Empty for all.
     * @return array the flat list of objects, and the idnumbers found more than once.
     */
    public static function get_course_ids(int $courseid, string $prefix = self::IDNUMBER_PREFIX): array {
        global $DB;

        $params = self::validate_parameters(self::get_course_ids_parameters(), [
            'courseid' => $courseid,
            'prefix' => $prefix,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability(self::CAPABILITY, $context);

        $course = $DB->get_record('course', ['id' => $params['courseid']], '*', MUST_EXIST);
        $coursecontext = \context_course::instance($course->id);
        require_capability('moodle/course:view', $coursecontext);

        $prefix = $params['prefix'];
        $objects = [];
        $add = function (
            string $type,
            $idnumber,
            int $id,
            int $contextid,
            string $name,
            string $modname = '',
            array $attributes = [],
            int $instanceid = 0,
            string $shortname = ''
        ) use (
            &$objects,
            $prefix
        ) {
            $idnumber = (string)$idnumber;
            if ($idnumber === '' || ($prefix !== '' && core_text::strpos($idnumber, $prefix) !== 0)) {
                return;
            }
            $objects[] = [
                'type' => $type,
                'idnumber' => $idnumber,
                'id' => $id,
                'contextid' => $contextid,
                'name' => $name,
                'modname' => $modname,
                'instanceid' => $instanceid,
                'shortname' => $shortname,
                'attributes' => self::format_attributes($attributes),
            ];
        };

        $add(
            'course',
            $course->idnumber,
            (int)$course->id,
            (int)$coursecontext->id,
            $course->fullname,
            '',
            [],
            0,
            $course->shortname
        );

        $modinfo = get_fast_modinfo($course);
        foreach ($modinfo->cms as $cm) {
            if (!empty($cm->deletioninprogress)) {
                continue;
            }
            $cmcontext = \context_module::instance($cm->id);
            $attributes = ((string)$cm->idnumber === '') ? [] : self::get_module_attributes($cm);
            $add(
                'module',
                $cm->idnumber,
                (int)$cm->id,
                (int)$cmcontext->id,
                $cm->name,
                $cm->modname,
                $attributes,
                (int)$cm->instance
            );
        }

        $groups = $DB->get_records('groups', ['courseid' => $course->id], 'id', 'id, idnumber, name');
        foreach ($groups as $group) {
            $add('group', $group->idnumber, (int)$group->id, 0, $group->name);
        }

        $groupings = $DB->get_records('groupings', ['courseid' => $course->id], 'id', 'id, idnumber, name');
        foreach ($groupings as $grouping) {
            $add('grouping', $grouping->idnumber, (int)$grouping->id, 0, $grouping->name);
        }

        // An idnumber must designate one object : those found several times are reported.
        $counts = [];
        foreach ($objects as $object) {
            $counts[$object['idnumber']] = ($counts[$object['idnumber']] ?? 0) + 1;
        }
        $duplicates = array_keys(array_filter($counts, fn($count) => $count > 1));

        return ['objects' => $objects, 'duplicates' => array_map('strval', $duplicates)];
    }

    /**
     * Turns an associative array of derived values into the key/value list of the web service answer.
     * @param array $attributes
     * @return array
     */
    protected static function format_attributes(array $attributes): array {
        $list = [];
        foreach ($attributes as $key => $value) {
            $list[] = ['key' => (string)$key, 'value' => (string)$value];
        }
        return $list;
    }

    /**
     * Values derived from a course module that the scenario needs and that no idnumber can designate, because the
     * objects behind (SCOs...) are created by the module itself. One resolver by module type.
     * @param \cm_info $cm
     * @return array key => value
     */
    protected static function get_module_attributes(\cm_info $cm): array {
        global $DB;

        $attributes = [];
        switch ($cm->modname) {
            case 'scorm':
                $attributes['scorm'] = (int)$cm->instance;
                // Launchable SCOs only (assets and organizations are not played), in the order of the manifest.
                $scoes = $DB->get_records(
                    'scorm_scoes',
                    ['scorm' => $cm->instance, 'scormtype' => 'sco'],
                    'sortorder, id',
                    'id, launch'
                );
                $scoes = array_filter($scoes, fn($sco) => trim((string)$sco->launch) !== '');
                $attributes['scocount'] = count($scoes);
                if (!empty($scoes)) {
                    // The package parser stores the first launchable SCO in the scorm record : it is the one the player starts.
                    $launch = (int)$DB->get_field('scorm', 'launch', ['id' => $cm->instance]);
                    $attributes['scoid'] = isset($scoes[$launch]) ? $launch : (int)reset($scoes)->id;
                }
                break;
        }
        return $attributes;
    }

    /**
     * Describes the return value of get_course_ids().
     * @return external_single_structure
     */
    public static function get_course_ids_returns(): external_single_structure {
        return new external_single_structure([
            'objects' => new external_multiple_structure(
                new external_single_structure([
                    'type' => new external_value(PARAM_ALPHA, 'course, module, group or grouping.'),
                    'idnumber' => new external_value(PARAM_RAW, 'The idnumber of the object.'),
                    'id' => new external_value(PARAM_INT, 'Id of the object (course id, course module id, group id, grouping id).'),
                    'contextid' => new external_value(
                        PARAM_INT,
                        'Context id of the course or the module. 0 for groups and groupings.'
                    ),
                    'name' => new external_value(PARAM_TEXT, 'Name of the object.'),
                    'modname' => new external_value(
                        PARAM_ALPHANUMEXT,
                        'Module type (forum, quiz...) for a module, empty otherwise.'
                    ),
                    'instanceid' => new external_value(
                        PARAM_INT,
                        'Id of the module instance (id in the table of the module, e.g. forum.id) for a module, 0 otherwise.',
                        VALUE_DEFAULT,
                        0
                    ),
                    'shortname' => new external_value(
                        PARAM_RAW,
                        'Shortname of the course for a course object, empty otherwise.',
                        VALUE_DEFAULT,
                        ''
                    ),
                    'attributes' => new external_multiple_structure(
                        new external_single_structure([
                            'key' => new external_value(PARAM_ALPHANUMEXT, 'Name of the derived value (scoid...).'),
                            'value' => new external_value(PARAM_RAW, 'The value.'),
                        ]),
                        'Values derived from the object that have no idnumber of their own (the SCO of a SCORM...).',
                        VALUE_OPTIONAL
                    ),
                ]),
                'Flat list of the objects carrying an idnumber.'
            ),
            'duplicates' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'An idnumber found on several objects.'),
                'Idnumbers found on several objects : the scenario must fix them.'
            ),
        ]);
    }

    // Course reset.

    /**
     * Describes the parameters of reset_courses().
     * @return external_function_parameters
     */
    public static function reset_courses_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Id of a course to reset.'),
                'Courses to reset.'
            ),
            'unenrol' => new external_value(
                PARAM_BOOL,
                'If true, the students are unenrolled, as the reset form does by default.',
                VALUE_DEFAULT,
                1
            ),
        ]);
    }

    /**
     * Resets the user data of courses : the activities, their structure and settings are kept. The options are the
     * defaults of the Moodle course reset form (events, local role overrides, grades, notes, and the default options
     * of each activity : attempts, submissions...), plus the unenrolment of the students when asked.
     * Only the test courses restored by the plugin can be reset.
     * A course which cannot be reset is reported and does not stop the others.
     *
     * @param int[] $courseids the courses to reset.
     * @param bool $unenrol unenrol the students.
     * @return array the result of each course : error (empty when reset) and the tasks done.
     */
    public static function reset_courses(array $courseids, bool $unenrol = true): array {
        global $DB;

        $params = self::validate_parameters(self::reset_courses_parameters(), [
            'courseids' => $courseids,
            'unenrol' => $unenrol,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability(self::CAPABILITY, $context);

        $results = [];
        foreach (array_unique($params['courseids']) as $courseid) {
            $result = ['courseid' => (int)$courseid, 'error' => '', 'items' => []];
            $course = $DB->get_record('course', ['id' => (int)$courseid]);
            if (!$course || (int)$course->id === SITEID) {
                $result['error'] = get_string('setupcoursenotfound', 'tool_mooload', (string)$courseid);
                $results[] = $result;
                continue;
            }
            if (!material::is_test_course($course)) {
                $result['error'] = get_string('setupcoursenottest', 'tool_mooload', $course->shortname);
                $results[] = $result;
                continue;
            }
            $coursecontext = \context_course::instance($course->id);
            if (!has_capability('moodle/course:reset', $coursecontext)) {
                $result['error'] = get_string('nopermissions', 'error', 'moodle/course:reset');
                $results[] = $result;
                continue;
            }

            $data = self::reset_defaults($course);
            $data->id = (int)$course->id;
            $data->courseid = (int)$course->id;
            $data->reset_start_date_old = $course->startdate;
            $data->reset_end_date_old = $course->enddate;
            $data->unenrol_users = $params['unenrol'] ? array_keys(get_archetype_roles('student')) : [];

            foreach (reset_course_userdata($data) as $item) {
                $result['items'][] = [
                    'component' => (string)$item['component'],
                    'item' => (string)$item['item'],
                    'error' => ($item['error'] === false) ? '' : (string)$item['error'],
                ];
            }
            $results[] = $result;
        }
        return ['courses' => $results];
    }

    /**
     * The default options of the course reset form : the general ones, then those each activity declares.
     * @param \stdClass $course the course.
     * @return \stdClass the options.
     */
    protected static function reset_defaults(\stdClass $course): \stdClass {
        global $CFG, $DB;

        $defaults = [
            'reset_events' => 1,
            'reset_roles_local' => 1,
            'reset_gradebook_grades' => 1,
            'reset_notes' => 1,
        ];
        foreach ($DB->get_records('modules') as $module) {
            $modfile = $CFG->dirroot.'/mod/'.$module->name.'/lib.php';
            $function = $module->name.'_reset_course_form_defaults';
            if (!file_exists($modfile)) {
                continue;
            }
            include_once($modfile);
            if (function_exists($function) && ($moddefaults = $function($course))) {
                $defaults = $defaults + $moddefaults;
            }
        }
        return (object)$defaults;
    }

    /**
     * Describes the return value of reset_courses().
     * @return external_single_structure
     */
    public static function reset_courses_returns(): external_single_structure {
        return new external_single_structure([
            'courses' => new external_multiple_structure(
                new external_single_structure([
                    'courseid' => new external_value(PARAM_INT, 'Id of the course.'),
                    'error' => new external_value(PARAM_TEXT, 'Why the course was not reset, empty otherwise.'),
                    'items' => new external_multiple_structure(
                        new external_single_structure([
                            'component' => new external_value(PARAM_TEXT, 'Component of the task.'),
                            'item' => new external_value(PARAM_TEXT, 'Task of the reset.'),
                            'error' => new external_value(PARAM_TEXT, 'Error of the task, empty when done.'),
                        ]),
                        'Tasks of the reset.'
                    ),
                ]),
                'Result of each course.'
            ),
        ]);
    }

    /**
     * Gets a committed file, checking it is in the expected file area of the system context.
     *
     * @param int $fileid id of the stored file.
     * @param string $purpose expected purpose.
     * @return \stored_file
     */
    protected static function get_committed_file(int $fileid, string $purpose): \stored_file {
        $context = \context_system::instance();
        $file = get_file_storage()->get_file_by_id($fileid);
        $expected = $file
            && !$file->is_directory()
            && (int)$file->get_contextid() === (int)$context->id
            && $file->get_component() === self::FILECOMPONENT
            && $file->get_filearea() === $purpose;
        if (!$expected) {
            throw new \moodle_exception('setupnofile', 'tool_mooload');
        }
        return $file;
    }

    /**
     * Keeps the idnumber of the course : a restore into a course created beforehand does not set it (the course is created
     * with an empty one). It is read in course/course.xml and applied unless another course already carries it.
     *
     * @param int $courseid restored course.
     * @param string $path directory of the extracted backup.
     */
    protected static function restore_course_idnumber(int $courseid, string $path): void {
        global $DB;

        $xmlfile = $path.'/course/course.xml';
        $xml = is_readable($xmlfile) ? simplexml_load_file($xmlfile, null, LIBXML_NONET) : false;
        if ($xml === false) {
            return;
        }
        $idnumber = trim((string)$xml->idnumber);
        if ($idnumber === '' || $DB->record_exists_select('course', 'idnumber = ? AND id <> ?', [$idnumber, $courseid])) {
            return;
        }
        $DB->set_field('course', 'idnumber', $idnumber, ['id' => $courseid]);
        rebuild_course_cache($courseid, true);
    }

    /**
     * Reads the course identity from the moodle_backup.xml file of an extracted backup.
     *
     * @param string $path directory of the extracted backup.
     * @return \stdClass shortname and fullname.
     */
    public static function read_backup_information(string $path): \stdClass {
        $xmlfile = $path.'/moodle_backup.xml';
        $xml = is_readable($xmlfile) ? simplexml_load_file($xmlfile, null, LIBXML_NONET) : false;
        if ($xml === false || !isset($xml->information)) {
            throw new \moodle_exception('setupbadbackup', 'tool_mooload');
        }

        $info = new \stdClass();
        $info->shortname = trim((string)$xml->information->original_course_shortname);
        $info->fullname = trim((string)$xml->information->original_course_fullname);
        if ($info->shortname === '') {
            throw new \moodle_exception('setupbadbackup', 'tool_mooload');
        }
        if ($info->fullname === '') {
            $info->fullname = $info->shortname;
        }
        return $info;
    }

    /**
     * Parses the users CSV content. The separator is ';' or ',' (whichever the header uses most).
     * The first line is the header ; each returned row is indexed by its line number in the file.
     *
     * @param string $content the file content.
     * @return array rows keyed by line number, each row an array column => value.
     */
    public static function parse_csv(string $content): array {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', $content);

        $headerline = '';
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $headerline = $line;
                break;
            }
        }
        if ($headerline === '') {
            return [];
        }

        $delimiter = substr_count($headerline, ';') > substr_count($headerline, ',') ? ';' : ',';
        $header = array_map(fn($name) => strtolower(trim($name)), str_getcsv($headerline, $delimiter));
        $missing = array_diff(self::REQUIRED_COLUMNS, $header);
        if (!empty($missing)) {
            throw new \moodle_exception('setupcsvcolumns', 'tool_mooload', '', implode(', ', $missing));
        }

        $rows = [];
        $headerfound = false;
        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            if (!$headerfound) {
                $headerfound = true;
                continue;
            }
            $values = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($header as $position => $name) {
                $row[$name] = isset($values[$position]) ? trim($values[$position]) : '';
            }
            $rows[$index + 1] = $row;
        }
        return $rows;
    }

    /**
     * Creates the user of a row, or updates it when it is a test user created before. Any other existing user is refused.
     *
     * @param array $row the row of the CSV file.
     * @return \stdClass the action ('created' or 'updated') and the user id.
     */
    protected static function save_user(array $row): \stdClass {
        global $CFG, $DB;
        // The functions user_create_user() and user_update_user() are not loaded by default.
        require_once($CFG->dirroot.'/user/lib.php');

        $username = \core_text::strtolower($row['username']);
        if ($username === '') {
            throw new \moodle_exception('setuprowerror', 'tool_mooload', '', 'username');
        }
        if (!validate_email($row['email'])) {
            throw new \moodle_exception('setuprowerror', 'tool_mooload', '', $row['email']);
        }

        $conditions = ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0];
        $existing = $DB->get_record('user', $conditions);
        if ($existing && !material::is_test_user($existing)) {
            throw new \moodle_exception('setupusernottest', 'tool_mooload', '', $username);
        }
        $user = $existing ?: (object)[
            'username' => $username,
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ];
        foreach (['firstname', 'lastname', 'email', 'city', 'country'] as $field) {
            if (isset($row[$field]) && $row[$field] !== '') {
                $user->$field = $row[$field];
            }
        }
        $password = $row['password'] ?? '';

        if ($existing) {
            $updatepassword = ($password !== '') && empty($row['keeppassword']);
            if ($updatepassword) {
                $user->password = $password;
            }
            user_update_user($user, $updatepassword, false);
            return (object)['action' => 'updated', 'userid' => (int)$existing->id];
        }

        if (empty($user->firstname) || empty($user->lastname)) {
            throw new \moodle_exception('setuprowerror', 'tool_mooload', '', $username);
        }
        $user->password = ($password !== '') ? $password : generate_password(20);
        $userid = user_create_user($user, true, false);
        material::mark_user((int)$userid);
        return (object)['action' => 'created', 'userid' => (int)$userid];
    }

    /**
     * Enrols the user in the course of a slot, with the role of the slot, and adds it to the group of the slot.
     * The course must be a test course, and the caller needs the core capabilities of each operation in it.
     *
     * @param int $userid the user to enrol.
     * @param array $row the row of the CSV file.
     * @param int $slot the slot number (1 to ENROL_SLOTS).
     */
    protected static function enrol_slot(int $userid, array $row, int $slot): void {
        global $CFG, $DB;

        $enrolname = strtolower(trim($row['enrol'.$slot]));
        $plugin = enrol_get_plugin($enrolname);
        if (!$plugin || !enrol_is_enabled($enrolname)) {
            throw new \moodle_exception('setupenrolmethod', 'tool_mooload', '', $enrolname);
        }

        // The course column is named enrolcourse<n>, or course<n> as well.
        $shortname = trim($row['enrolcourse'.$slot] ?? ($row['course'.$slot] ?? ''));
        $course = ($shortname !== '') ? $DB->get_record('course', ['shortname' => $shortname]) : false;
        if (!$course || (int)$course->id === SITEID) {
            throw new \moodle_exception('setupcoursenotfound', 'tool_mooload', '', $shortname);
        }
        if (!material::is_test_course($course)) {
            throw new \moodle_exception('setupcoursenottest', 'tool_mooload', '', $shortname);
        }
        $context = \context_course::instance($course->id);
        $capability = 'enrol/'.$enrolname.':enrol';
        if (!get_capability_info($capability)) {
            // The method does not let a user enrol another one (self enrolment, cohorts...).
            throw new \moodle_exception('setupenrolnotallowed', 'tool_mooload', '', $enrolname);
        }
        require_capability($capability, $context);

        $rolename = trim($row['role'.$slot] ?? '');
        if ($rolename === '') {
            throw new \moodle_exception('setupenrolnorole', 'tool_mooload');
        }
        $role = $DB->get_record('role', ['shortname' => $rolename]);
        if (!$role) {
            throw new \moodle_exception('setuprolenotfound', 'tool_mooload', '', $rolename);
        }

        if (!array_key_exists($role->id, get_assignable_roles($context))) {
            throw new \moodle_exception('setuprolenotassignable', 'tool_mooload', '', $rolename);
        }

        $instance = self::get_enrol_instance($plugin, $course, $enrolname);
        if (!$plugin->allow_enrol($instance)) {
            throw new \moodle_exception('setupenrolnotallowed', 'tool_mooload', '', $enrolname);
        }
        $plugin->enrol_user($instance, $userid, (int)$role->id);

        $groupname = trim($row['groupname'.$slot] ?? '');
        if ($groupname !== '') {
            // Not loaded by a web service request.
            require_once($CFG->dirroot.'/group/lib.php');
            require_capability('moodle/course:managegroups', $context);
            groups_add_member(self::get_or_create_group((int)$course->id, $groupname), $userid);
        }
    }

    /**
     * Gets the enabled instance of an enrolment method in a course, adding a default one when the course has none.
     *
     * @param \enrol_plugin $plugin the enrolment method.
     * @param \stdClass $course the course.
     * @param string $enrolname the name of the method.
     * @return \stdClass the enrolment instance.
     */
    protected static function get_enrol_instance(\enrol_plugin $plugin, \stdClass $course, string $enrolname): \stdClass {
        global $DB;

        $conditions = ['courseid' => $course->id, 'enrol' => $enrolname, 'status' => ENROL_INSTANCE_ENABLED];
        $instances = $DB->get_records('enrol', $conditions, 'sortorder, id', '*', 0, 1);
        if (!$instances) {
            if (!$plugin->can_add_instance($course->id)) {
                throw new \moodle_exception('setupenrolinstance', 'tool_mooload', '', $enrolname);
            }
            $plugin->add_default_instance($course);
            $instances = $DB->get_records('enrol', $conditions, 'sortorder, id', '*', 0, 1);
            if (!$instances) {
                throw new \moodle_exception('setupenrolinstance', 'tool_mooload', '', $enrolname);
            }
        }
        return reset($instances);
    }

    /**
     * Gets the id of a group of a course, creating the group when it does not exist.
     *
     * @param int $courseid the course.
     * @param string $name the group name.
     * @return int the group id.
     */
    protected static function get_or_create_group(int $courseid, string $name): int {
        $groupid = groups_get_group_by_name($courseid, $name);
        if ($groupid) {
            return (int)$groupid;
        }
        return (int)groups_create_group((object)[
            'courseid' => $courseid,
            'name' => $name,
            'description' => '',
            'descriptionformat' => FORMAT_HTML,
        ]);
    }

    /**
     * Gets the id of the category of the load tests : the one recorded with the engine account, or the top level category
     * carrying the name of the load tests in the site language.
     *
     * @return int the category id.
     */
    protected static function get_test_category_id(): int {
        global $CFG, $DB;

        $categoryid = (int)get_config('tool_mooload', 'provisionedcategoryid');
        if ($categoryid && $DB->record_exists('course_categories', ['id' => $categoryid])) {
            return $categoryid;
        }
        $name = get_string('mooloadcategoryname', 'tool_mooload', null, $CFG->lang);
        $category = $DB->get_record('course_categories', ['name' => $name, 'parent' => 0]);
        if (!$category) {
            throw new \moodle_exception('setupnocategory', 'tool_mooload');
        }
        return (int)$category->id;
    }
}
