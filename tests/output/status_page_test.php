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

namespace tool_mooload\output;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

/**
 * Tests of the ordering of the jobs tree of the status page.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\output\status_page
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class status_page_test extends \advanced_testcase {
    /**
     * Builds a job as the get_my_jobs web service returns it.
     * @param int $id
     * @param int $parentid
     * @param int $timestart
     * @return \stdClass
     */
    protected static function job(int $id, int $parentid = 0, int $timestart = 0): \stdClass {
        return (object)['id' => $id, 'parentid' => $parentid, 'timestart' => $timestart];
    }

    /**
     * Orders the jobs and returns "id:level" for each, to compare easily.
     * @param array $jobs
     * @return string[]
     */
    protected static function order(array $jobs): array {
        $method = new \ReflectionMethod(status_page::class, 'order_jobs');
        $ordered = $method->invoke(null, $jobs);
        return array_map(fn($entry) => $entry[0]->id.':'.$entry[1], $ordered);
    }

    /**
     * Roots by start time then id, each followed by its children, children sorted the same way.
     */
    public function test_order_jobs_tree(): void {
        $jobs = [
            self::job(5, 1, 300),
            self::job(1, 0, 200),
            self::job(4, 1, 100),
            self::job(2, 0, 100),
            self::job(3, 0, 100),
            self::job(6, 4, 50),
        ];
        $this->assertSame(['2:0', '3:0', '1:0', '4:1', '6:2', '5:1'], self::order($jobs));
    }

    /**
     * A job whose parent is not in the list, or which is its own parent, is a root.
     */
    public function test_order_jobs_orphans(): void {
        $jobs = [
            self::job(1, 99, 20),
            self::job(2, 2, 10),
        ];
        $this->assertSame(['2:0', '1:0'], self::order($jobs));
    }

    /**
     * Circular parent references do not loop and every job is listed once.
     */
    public function test_order_jobs_circular(): void {
        $jobs = [
            self::job(1, 2, 10),
            self::job(2, 1, 20),
            self::job(3, 0, 30),
        ];
        $ordered = self::order($jobs);
        $this->assertCount(3, $ordered);
        $this->assertSame('3:0', $ordered[0]);
        // The cycle is walked from its first job in the input order.
        $this->assertSame(['1:0', '2:1'], array_slice($ordered, 1));
    }

    /**
     * Branches deeper than the max level are cut, the rest being listed afterwards as roots.
     */
    public function test_order_jobs_max_level(): void {
        $max = status_page::MAX_JOB_LEVEL;
        $jobs = [self::job(1)];
        for ($id = 2; $id <= $max + 3; $id++) {
            $jobs[] = self::job($id, $id - 1);
        }
        $ordered = self::order($jobs);

        $this->assertCount(count($jobs), $ordered);
        $this->assertSame(($max + 1).':'.$max, $ordered[$max]);
        // The jobs under the max level come back at level 0.
        $this->assertSame(($max + 2).':0', $ordered[$max + 1]);
        $this->assertSame(($max + 3).':1', $ordered[$max + 2]);
    }

    /**
     * No job, no row.
     */
    public function test_order_jobs_empty(): void {
        $this->assertSame([], self::order([]));
    }
}
