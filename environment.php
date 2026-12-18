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
 * Preview of the technical environment that can be shared with MooLoad.
 *
 * Shows, for each category, whether it is shared and exactly what would be sent. Nothing is sent from this page.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once(__DIR__.'/../../../config.php');
require_once($CFG->libdir.'/adminlib.php');

admin_externalpage_setup('tool_mooload_environment');

$collector = new \tool_mooload\environment();
$snapshot = $collector->collect(true);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('envpreview', 'tool_mooload'));
echo $OUTPUT->notification(get_string('envpreview_desc', 'tool_mooload'), 'info');

$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'tool_mooload']);
echo html_writer::tag('p', html_writer::link($settingsurl, get_string('envpreview_settings', 'tool_mooload')));

foreach (\tool_mooload\environment::CATEGORIES as $category) {
    $shared = \tool_mooload\environment::is_shared($category);
    $badge = $shared
        ? html_writer::span(get_string('envshared', 'tool_mooload'), 'badge bg-success text-white')
        : html_writer::span(get_string('envnotshared', 'tool_mooload'), 'badge bg-secondary text-white');
    echo $OUTPUT->heading(get_string('envshare_'.$category, 'tool_mooload').' '.$badge, 3);
    echo html_writer::tag('p', get_string('envshare_'.$category.'_desc', 'tool_mooload'), ['class' => 'text-muted']);

    if ($category === 'runtime') {
        // Live counters, computed for the preview whatever the setting.
        $data = \tool_mooload\environment::runtime_counters(true);
    } else if ($category === 'pageprobe') {
        // Headers added to the requests of the injectors (values of this page as an example).
        $data = [
            'X-Mooload-Node' => \tool_mooload\local\node::get_id(),
            'X-Mooload-Mem' => memory_get_peak_usage(),
            'X-Mooload-Time' => round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000),
            'X-Mooload-Db' => $DB->perf_get_queries(),
        ];
    } else {
        $data = $snapshot['categories'][$category] ?? [];
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo html_writer::tag('pre', s($json), ['class' => 'border p-2 small', 'style' => 'max-height: 30em; overflow: auto;']);
}

echo $OUTPUT->footer();
