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

namespace tool_mooload\local;

/**
 * Identification of the load test material created by the plugin : courses, users and committed files.
 *
 * The web services only update, replace, enrol or reset what is recorded here, never the other courses and users
 * of the site.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class material {
    /** @var string The component name. */
    const COMPONENT = 'tool_mooload';

    /** @var string User preference carried by the test users. */
    const USERPREFERENCE = 'tool_mooload_testuser';

    /** @var string Prefix of the plugin settings recording the test courses, followed by the course id. */
    const COURSECONFIG = 'testcourse_';

    /** @var string[] File areas of the committed files. */
    const FILEAREAS = ['testcourse', 'testusers'];

    /** @var int Max age of a committed file, in seconds. */
    const FILELIFETIME = DAYSECS;

    /**
     * Records a course as load test material.
     * @param int $courseid
     */
    public static function mark_course(int $courseid): void {
        global $DB;
        // The creation time is kept with the id : some databases may give the id of a deleted course again.
        $timecreated = $DB->get_field('course', 'timecreated', ['id' => $courseid], MUST_EXIST);
        set_config(self::COURSECONFIG.$courseid, $timecreated, self::COMPONENT);
    }

    /**
     * Forgets a deleted course.
     * @param int $courseid
     */
    public static function forget_course(int $courseid): void {
        unset_config(self::COURSECONFIG.$courseid, self::COMPONENT);
    }

    /**
     * Tells if a course is load test material.
     * @param \stdClass $course the course record.
     * @return bool
     */
    public static function is_test_course(\stdClass $course): bool {
        if ((int)$course->id === (int)SITEID) {
            return false;
        }
        $recorded = get_config(self::COMPONENT, self::COURSECONFIG.$course->id);
        return $recorded !== false && (int)$recorded === (int)$course->timecreated;
    }

    /**
     * Records a user as a load test user.
     * @param int $userid
     */
    public static function mark_user(int $userid): void {
        set_user_preference(self::USERPREFERENCE, 1, $userid);
    }

    /**
     * Tells if a user is a load test user. An administrator never is, even when recorded before becoming one.
     * @param \stdClass $user the user record.
     * @return bool
     */
    public static function is_test_user(\stdClass $user): bool {
        if (is_siteadmin($user) || isguestuser($user)) {
            return false;
        }
        return !empty(get_user_preferences(self::USERPREFERENCE, 0, (int)$user->id));
    }

    /**
     * Deletes the committed files older than a given time : those of the preparations never completed.
     * @param int $before timestamp
     * @return int number of deleted files.
     */
    public static function delete_files(int $before): int {
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $count = 0;
        foreach (self::FILEAREAS as $filearea) {
            foreach ($fs->get_area_files($contextid, self::COMPONENT, $filearea, false, 'id', false) as $file) {
                if ((int)$file->get_timecreated() < $before) {
                    $file->delete();
                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Removes the committed files and the marks of the users. The test courses and the test users are kept.
     */
    public static function uninstall(): void {
        global $DB;

        $fs = get_file_storage();
        foreach (self::FILEAREAS as $filearea) {
            $fs->delete_area_files(\context_system::instance()->id, self::COMPONENT, $filearea);
        }
        $DB->delete_records('user_preferences', ['name' => self::USERPREFERENCE]);
    }
}
