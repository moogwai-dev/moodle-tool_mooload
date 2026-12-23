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

/**
 * Tests of the file helpers of the test material setup : users CSV parsing and backup information.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\external\setup_api
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class setup_api_test extends \advanced_testcase {
    /**
     * A comma separated file : rows keyed by their line number, header names lowered.
     */
    public function test_parse_csv_comma(): void {
        $content = "Username,FirstName,LastName,Email,enrol1\n"
            ."user1,Ann,One,ann@example.com,manual\n"
            ."user2,Bob,Two,bob@example.com,\n";
        $rows = setup_api::parse_csv($content);

        $this->assertSame([2, 3], array_keys($rows));
        $this->assertSame([
            'username' => 'user1',
            'firstname' => 'Ann',
            'lastname' => 'One',
            'email' => 'ann@example.com',
            'enrol1' => 'manual',
        ], $rows[2]);
        $this->assertSame('', $rows[3]['enrol1']);
    }

    /**
     * The separator is the one the header uses most ; BOM, CRLF and blank lines are handled.
     */
    public function test_parse_csv_semicolon_bom_crlf(): void {
        $content = "\xEF\xBB\xBF\r\n"
            ."username;firstname;lastname;email;city\r\n"
            ."user1;Ann;One;ann@example.com;Paris, France\r\n"
            ."\r\n"
            ."  user2 ; Bob ; Two ; bob@example.com ; Lyon \r\n";
        $rows = setup_api::parse_csv($content);

        // Line 1 is blank, the header is line 2, line 4 is blank.
        $this->assertSame([3, 5], array_keys($rows));
        $this->assertSame('Paris, France', $rows[3]['city']);
        $this->assertSame('user2', $rows[5]['username']);
        $this->assertSame('Lyon', $rows[5]['city']);
    }

    /**
     * Old Mac line endings (CR only) are split as well.
     */
    public function test_parse_csv_cr_only(): void {
        $rows = setup_api::parse_csv("username,firstname,lastname,email\ru1,A,B,a@example.com\ru2,C,D,c@example.com");
        $this->assertSame([2, 3], array_keys($rows));
        $this->assertSame('u2', $rows[3]['username']);
    }

    /**
     * A row shorter than the header gets empty values for the missing columns.
     */
    public function test_parse_csv_short_row(): void {
        $rows = setup_api::parse_csv("username,firstname,lastname,email,city\nuser1,Ann\n");
        $this->assertSame([
            'username' => 'user1',
            'firstname' => 'Ann',
            'lastname' => '',
            'email' => '',
            'city' => '',
        ], $rows[2]);
    }

    /**
     * An empty file gives no row, a file with a header only too.
     */
    public function test_parse_csv_empty(): void {
        $this->assertSame([], setup_api::parse_csv(''));
        $this->assertSame([], setup_api::parse_csv("\n  \n"));
        $this->assertSame([], setup_api::parse_csv("username,firstname,lastname,email\n"));
    }

    /**
     * A missing required column is reported with its name.
     */
    public function test_parse_csv_missing_columns(): void {
        try {
            setup_api::parse_csv("username,firstname,city\nuser1,Ann,Paris\n");
            $this->fail('A moodle_exception was expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('setupcsvcolumns', $e->errorcode);
            $this->assertSame('lastname, email', $e->a);
        }
    }

    /**
     * Writes a moodle_backup.xml file in a fresh directory.
     * @param string|null $information content of the information element, null for no element at all.
     * @return string the directory.
     */
    protected function make_backup_dir(?string $information): string {
        $dir = make_request_directory();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<moodle_backup>';
        if ($information !== null) {
            $xml .= '<information>'.$information.'</information>';
        }
        $xml .= '</moodle_backup>';
        file_put_contents($dir.'/moodle_backup.xml', $xml);
        return $dir;
    }

    /**
     * The course identity is read from the backup description.
     */
    public function test_read_backup_information(): void {
        $dir = $this->make_backup_dir(
            '<original_course_shortname> MDT1 </original_course_shortname>'
            .'<original_course_fullname> Load test course </original_course_fullname>'
        );
        $info = setup_api::read_backup_information($dir);
        $this->assertSame('MDT1', $info->shortname);
        $this->assertSame('Load test course', $info->fullname);
    }

    /**
     * A missing full name falls back to the short name.
     */
    public function test_read_backup_information_no_fullname(): void {
        $dir = $this->make_backup_dir('<original_course_shortname>MDT1</original_course_shortname>');
        $info = setup_api::read_backup_information($dir);
        $this->assertSame('MDT1', $info->fullname);
    }

    /**
     * Bad backups : no short name, no information, invalid XML, no file.
     */
    public function test_read_backup_information_bad_backups(): void {
        $dirs = [
            'no shortname' => $this->make_backup_dir('<original_course_fullname>Name</original_course_fullname>'),
            'no information' => $this->make_backup_dir(null),
            'no file' => make_request_directory(),
        ];
        $invalid = make_request_directory();
        file_put_contents($invalid.'/moodle_backup.xml', '<moodle_backup><information>');
        $dirs['invalid xml'] = $invalid;

        foreach ($dirs as $case => $dir) {
            try {
                // Invalid XML raises warnings in simplexml_load_file().
                @setup_api::read_backup_information($dir);
                $this->fail('A moodle_exception was expected: '.$case);
            } catch (\moodle_exception $e) {
                $this->assertSame('setupbadbackup', $e->errorcode, $case);
            }
        }
    }
}
