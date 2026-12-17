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
 * Event : profiling runs of the site were sent to MooLoad.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload\event;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

/**
 * Logged at each page of profiling runs sent through tool_mooload_get_profiling_runs.
 * other : timestart, timeend, runs, includedata.
 */
class profiling_shared extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Localised event name.
     * @return string
     */
    public static function get_name() {
        return get_string('eventprofilingshared', 'tool_mooload');
    }

    /**
     * Description.
     * @return string
     */
    public function get_description() {
        $runs = (int) ($this->other['runs'] ?? 0);
        $timestart = (int) ($this->other['timestart'] ?? 0);
        $timeend = (int) ($this->other['timeend'] ?? 0);
        $data = empty($this->other['includedata']) ? 'without' : 'with';
        return "The user with id '{$this->userid}' received {$runs} profiling runs of the site "
            ."(range {$timestart} - {$timeend}, {$data} call graphs).";
    }
}
