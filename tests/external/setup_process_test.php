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

namespace tool_mooload\external;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use tool_mooload\local\material;
use tool_mooload\local\provisioning;

/**
 * Tests of the preparation of a load test, played by the engine account with its own rights, as MooLoad does.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\external\setup_api
 * @covers     \tool_mooload\local\material
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
final class setup_process_test extends \advanced_testcase {
    /** @var int Id of the engine account. */
    protected $engineid;

    /**
     * Creates the engine account, and plays the test with it.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot.'/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot.'/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->engineid = provisioning::install()->userid;
        $this->setUser($this->engineid);
    }

    /**
     * Commits a content as MooLoad does : draft file, then commit.
     * @param string $purpose
     * @param string|\stored_file $content a text, or a file to copy.
     * @return int the id of the committed file.
     */
    protected function commit(string $purpose, $content): int {
        $record = [
            'contextid' => \context_user::instance($this->engineid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => file_get_unused_draft_itemid(),
            'filepath' => '/',
            'filename' => $purpose.'.dat',
        ];
        $fs = get_file_storage();
        if (is_string($content)) {
            $fs->create_file_from_string($record, $content);
        } else {
            $fs->create_file_from_storedfile($record, $content);
        }
        return setup_api::commit($record['itemid'], $purpose)['storedfileid'];
    }

    /**
     * Makes the backup of a course with a forum, a group and a quiz using a question of the course.
     * @param string $shortname
     * @return \stored_file the backup, the course is deleted.
     */
    protected function make_backup(string $shortname): \stored_file {
        global $USER;

        $previous = $USER;
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['shortname' => $shortname, 'fullname' => 'Load '.$shortname, 'idnumber' => 'mdt_c']);
        $forum = $generator->create_module('forum', ['course' => $course->id, 'cmidnumber' => 'mdt_forum']);
        $student = $generator->create_and_enrol($course, 'student', ['username' => 'seed'.strtolower($shortname)]);
        $generator->get_plugin_generator('mod_forum')->create_discussion(
            ['course' => $course->id, 'forum' => $forum->id, 'userid' => $student->id]
        );
        $generator->create_group(['courseid' => $course->id, 'idnumber' => 'mdt_group']);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'cmidnumber' => 'mdt_quiz']);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        $question = $questions->create_question('truefalse', null, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);

        $controller = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            get_admin()->id
        );
        $controller->execute_plan();
        $file = $controller->get_results()['backup_destination'];
        $controller->destroy();
        // The backup is stored in the course : it is copied before the course is deleted.
        $copy = get_file_storage()->create_file_from_storedfile([
            'contextid' => \context_system::instance()->id,
            'component' => 'phpunit',
            'filearea' => 'backup',
            'itemid' => $course->id,
        ], $file);
        delete_course($course, false);
        delete_user($student);
        $this->setUser($previous);
        return $copy;
    }

    /**
     * Restores a backup through the web service functions.
     * @param \stored_file $backup
     * @return array the answer of restore_course().
     */
    protected function restore(\stored_file $backup): array {
        return setup_api::restore_course($this->commit('testcourse', $backup));
    }

    /**
     * Imports users through the web service functions.
     * @param string $rows the rows, without header.
     * @param bool $keep keep the passwords of the existing users.
     * @return array the answer of bulk_create_install_users().
     */
    protected function import(string $rows, bool $keep = false): array {
        $header = "username,firstname,lastname,email,password,enrol1,enrolcourse1,role1,groupname1\n";
        return setup_api::bulk_create_install_users($this->commit('testusers', $header.$rows), 0, 0, $keep);
    }

    /**
     * The whole process : restoration, ids, users by blocks, replacement of the course, new enrolment, reset.
     */
    public function test_whole_process(): void {
        global $DB;

        $backup = $this->make_backup('MDT1');
        $first = $this->restore($backup);
        $this->assertSame('MDT1', $first['shortname']);
        $this->assertSame((int)get_config('tool_mooload', 'provisionedcategoryid'), $first['categoryid']);
        $course = get_course($first['courseid']);
        $this->assertSame('Load MDT1', $course->fullname);
        $this->assertEquals(1, $course->visible);
        // The user data of the backup are restored too.
        $this->assertEquals(1, $DB->count_records('forum_discussions', ['course' => $course->id]));

        $ids = setup_api::get_course_ids($first['courseid']);
        $this->assertEqualsCanonicalizing(
            ['mdt_c', 'mdt_forum', 'mdt_group', 'mdt_quiz'],
            array_column($ids['objects'], 'idnumber')
        );
        $this->assertSame([], $ids['duplicates']);

        // Users, by blocks of 2.
        $rows = '';
        for ($i = 1; $i <= 5; $i++) {
            $rows .= "load{$i},Load,User{$i},load{$i}@example.com,Test-pass*{$i},manual,MDT1,student,team\n";
        }
        $header = "username,firstname,lastname,email,password,enrol1,enrolcourse1,role1,groupname1\n";
        $fileid = $this->commit('testusers', $header.$rows);
        $offset = 0;
        $created = 0;
        $enrolled = 0;
        while ($offset >= 0) {
            $this->assertNotFalse(get_file_storage()->get_file_by_id($fileid));
            $result = setup_api::bulk_create_install_users($fileid, $offset, 2);
            $this->assertSame([], $result['errors']);
            $created += $result['created'];
            $enrolled += $result['enrolled'];
            $offset = $result['next'];
        }
        $this->assertSame(5, $created);
        $this->assertSame(5, $enrolled);
        // The file, with its passwords, is gone.
        $this->assertFalse(get_file_storage()->get_file_by_id($fileid));

        $user = $DB->get_record('user', ['username' => 'load3'], '*', MUST_EXIST);
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $user));
        $this->assertTrue(validate_internal_user_password($user, 'Test-pass*3'));
        $this->assertNotEmpty(groups_get_group_by_name($course->id, 'team'));

        // Replacement of the course : same names, new id, one course only, a quiz still linked to its question.
        $second = $this->restore($backup);
        $this->assertNotEquals($first['courseid'], $second['courseid']);
        $this->assertSame('MDT1', $second['shortname']);
        $this->assertFalse($DB->record_exists('course', ['id' => $first['courseid']]));
        $course = get_course($second['courseid']);
        $this->assertSame('Load MDT1', $course->fullname);
        $this->assertSame('mdt_c', $course->idnumber);
        $quiz = $DB->get_record('quiz', ['course' => $course->id], '*', MUST_EXIST);
        $structure = \mod_quiz\quiz_settings::create($quiz->id)->get_structure();
        $this->assertCount(1, $structure->get_slots());
        $this->assertSame('truefalse', $structure->get_question_type_for_slot(1));

        // The users are enrolled again, passwords kept.
        $result = $this->import($rows, true);
        $this->assertSame([], $result['errors']);
        $this->assertSame(5, $result['updated']);
        $this->assertSame(5, $result['enrolled']);

        // Reset, with the students unenrolled.
        $reset = setup_api::reset_courses([$course->id])['courses'][0];
        $this->assertSame('', $reset['error']);
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));
    }

    /**
     * The standard functions MooLoad uses for its checks answer to the engine account.
     */
    public function test_core_checks(): void {
        global $CFG;
        require_once($CFG->dirroot.'/user/externallib.php');
        require_once($CFG->dirroot.'/enrol/externallib.php');
        require_once($CFG->dirroot.'/course/externallib.php');

        $restored = $this->restore($this->make_backup('MDT1'));
        $this->import("load1,Load,User,load1@example.com,Test-pass*1,manual,MDT1,student,\n");

        $users = \core_user_external::get_users_by_field('username', ['load1']);
        $this->assertCount(1, $users);
        $enrolled = \core_enrol_external::get_users_courses($users[0]['id']);
        $this->assertSame(['MDT1'], array_column($enrolled, 'shortname'));

        // The course is found, even hidden.
        course_change_visibility($restored['courseid'], false);
        $courses = \core_course_external::get_courses_by_field('shortname', 'MDT1')['courses'];
        $this->assertCount(1, $courses);
    }

    /**
     * An administrator, even a former test user, and any user the plugin did not create are never changed nor enrolled.
     */
    public function test_other_users_are_refused(): void {
        global $CFG, $DB;

        $this->restore($this->make_backup('MDT1'));
        $this->import("load1,Load,User,load1@example.com,Test-pass*1,,,,\n");
        $promoted = $DB->get_record('user', ['username' => 'load1'], '*', MUST_EXIST);
        set_config('siteadmins', $CFG->siteadmins.','.$promoted->id);
        $this->getDataGenerator()->create_user(['username' => 'realuser']);

        $names = ['admin', 'load1', 'realuser', provisioning::USERNAME];
        $before = $DB->get_records_list('user', 'username', $names, 'id');
        $rows = '';
        foreach ($names as $name) {
            $rows .= "{$name},Hacked,Hacked,hacked@example.com,Hacked-pass*1,manual,MDT1,student,\n";
        }
        $result = $this->import($rows);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(0, $result['enrolled']);
        $this->assertCount(4, $result['errors']);
        $this->assertEquals($before, $DB->get_records_list('user', 'username', $names, 'id'));
    }

    /**
     * A course the plugin did not create is neither replaced, nor reset, nor given users.
     */
    public function test_other_courses_are_refused(): void {
        global $DB;

        $backup = $this->make_backup('MDT1');
        $real = $this->getDataGenerator()->create_course(['shortname' => 'MDT1']);
        try {
            $this->restore($backup);
            $this->fail('A moodle_exception was expected.');
        } catch (\moodle_exception $ex) {
            $this->assertSame('setupcoursenottest', $ex->errorcode);
        }
        $this->assertTrue($DB->record_exists('course', ['id' => $real->id]));
        $this->assertEquals(2, $DB->count_records('course'));

        $result = $this->import("load1,Load,User,load1@example.com,Test-pass*1,manual,MDT1,student,\n");
        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['enrolled']);
        $this->assertCount(1, $result['errors']);

        $reset = setup_api::reset_courses([$real->id])['courses'][0];
        $this->assertNotSame('', $reset['error']);

        // Once declared, the course follows the process.
        material::mark_course((int)$real->id);
        $this->assertSame('MDT1', $this->restore($backup)['shortname']);
        $this->assertFalse($DB->record_exists('course', ['id' => $real->id]));
    }

    /**
     * A bad backup of the same short name leaves the previous test course in place, and no other course.
     */
    public function test_bad_backup_keeps_course(): void {
        global $DB;

        $backup = $this->make_backup('MDT1');
        $restored = $this->restore($backup);

        // The same backup, given as the one of a front page : refused by the checks of the restoration.
        $packer = get_file_packer('application/vnd.moodle.backup');
        $dir = make_request_directory();
        $backup->extract_to_pathname($packer, $dir);
        $xml = file_get_contents($dir.'/moodle_backup.xml');
        $bad = preg_replace('~(<original_course_format>)[^<]*~', '$1site', $xml);
        $this->assertNotSame($xml, $bad);
        file_put_contents($dir.'/moodle_backup.xml', $bad);
        $files = [];
        foreach (array_diff(scandir($dir), ['.', '..']) as $name) {
            $files[$name] = $dir.'/'.$name;
        }
        $path = make_request_directory().'/bad.mbz';
        $packer->archive_to_pathname($files, $path);

        $courses = $DB->count_records('course');
        try {
            setup_api::restore_course($this->commit('testcourse', file_get_contents($path)));
            $this->fail('A moodle_exception was expected.');
        } catch (\moodle_exception $ex) {
            $this->assertSame('setupbadbackup', $ex->errorcode);
        }
        $this->assertTrue($DB->record_exists('course', ['id' => $restored['courseid'], 'shortname' => 'MDT1']));
        $this->assertEquals($courses, $DB->count_records('course'));
    }

    /**
     * The core capabilities of the caller are checked, on top of the capability of the plugin.
     */
    public function test_core_capabilities(): void {
        global $DB;

        $backup = $this->make_backup('MDT1');
        $restored = $this->restore($backup);
        $context = \context_system::instance();
        $roleid = (int)get_config('tool_mooload', 'provisionedroleid');
        $row = "load1,Load,User,load1@example.com,Test-pass*1,manual,MDT1,student,team\n";

        // A role the account cannot give.
        $result = $this->import(str_replace('student', 'manager', $row));
        $this->assertSame(0, $result['enrolled']);
        $this->assertCount(1, $result['errors']);

        // A method that does not enrol another user.
        set_config('enrol_plugins_enabled', 'manual,self');
        $result = $this->import(str_replace('manual', 'self', $row));
        $this->assertSame(0, $result['enrolled']);

        unassign_capability('enrol/manual:enrol', $roleid, $context->id);
        $this->assertSame(0, $this->import($row)['enrolled']);

        unassign_capability('moodle/course:delete', $roleid, $context->id);
        try {
            $this->restore($backup);
            $this->fail('A required_capability_exception was expected.');
        } catch (\required_capability_exception $ex) {
            $this->assertTrue($DB->record_exists('course', ['id' => $restored['courseid']]));
        }

        unassign_capability('moodle/user:update', $roleid, $context->id);
        $this->expectException(\required_capability_exception::class);
        $this->import($row);
    }

    /**
     * The cleanup task deletes the files of the preparations never completed, not the current ones.
     */
    public function test_cleanup_files(): void {
        global $DB;

        $old = $this->commit('testcourse', 'old');
        $new = $this->commit('testusers', 'new');
        $fs = get_file_storage();
        $DB->set_field('files', 'timecreated', time() - 2 * DAYSECS, ['id' => $old]);

        $this->expectOutputRegex('/^1 load test file/');
        (new \tool_mooload\task\cleanup_files())->execute();
        $this->assertFalse($fs->get_file_by_id($old));
        $this->assertNotFalse($fs->get_file_by_id($new));
    }
}
