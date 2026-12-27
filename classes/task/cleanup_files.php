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

namespace tool_mooload\task;

use tool_mooload\local\material;

/**
 * Deletes the committed load test files left by the preparations never completed.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_files extends \core\task\scheduled_task {
    /**
     * Name of the task.
     * @return string
     */
    public function get_name(): string {
        return get_string('taskcleanupfiles', 'tool_mooload');
    }

    /**
     * Runs the task.
     */
    public function execute(): void {
        $count = material::delete_files(time() - material::FILELIFETIME);
        mtrace("{$count} load test file(s) deleted.");
    }
}
