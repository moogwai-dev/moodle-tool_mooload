<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

namespace tool_mooload\output;

// phpcs:disable moodle.Commenting.ValidTags.Invalid

use renderable;
use templatable;
use renderer_base;
use moodle_url;

/**
 * Prepares the data of the engine status view for the tool_mooload/status template.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class status_page implements renderable, templatable {
    /** @var \stdClass|null The decoded app_mooload_get_engine_status response. */
    protected $status;

    /** @var string|null Error message to display instead of the status. */
    protected $error;

    /** @var bool True when the front URL or token is missing. */
    protected $notconfigured;

    /** @var \stdClass|null The decoded app_mooload_get_my_jobs response. */
    protected $jobs;

    /** @var string|null Error message of the jobs call. */
    protected $jobserror;

    /** @var int Maximal number of jobs displayed. */
    const MAX_JOBS = 500;

    /** @var int Maximal nesting level of child jobs. */
    const MAX_JOB_LEVEL = 10;

    /**
     * Constructor.
     * @param \stdClass|null $status the web service response.
     * @param string|null $error an error message, when the call failed.
     * @param bool $notconfigured true when the plugin is not configured.
     * @param \stdClass|null $jobs the get_my_jobs web service response.
     * @param string|null $jobserror an error message, when the jobs call failed.
     */
    public function __construct(
        ?\stdClass $status,
        ?string $error = null,
        bool $notconfigured = false,
        ?\stdClass $jobs = null,
        ?string $jobserror = null
    ) {
        $this->status = $status;
        $this->error = $error;
        $this->notconfigured = $notconfigured;
        $this->jobs = $jobs;
        $this->jobserror = $jobserror;
    }

    /**
     * Returns a lang string if it exists, the raw value otherwise (unknown enum values).
     * @param string $key
     * @param string $raw
     * @return string
     */
    protected static function enum_label(string $key, string $raw): string {
        if (get_string_manager()->string_exists($key, 'tool_mooload')) {
            return get_string($key, 'tool_mooload');
        }
        return $raw;
    }

    /**
     * Formats a unix time, '-' when not set.
     * @param int $time
     * @return string
     */
    protected static function format_time(int $time): string {
        return ($time > 0) ? userdate($time, get_string('strftimedatetimeshort', 'langconfig')) : '-';
    }

    /**
     * Orders the jobs as a tree : children follow their parent. Orphans and jobs caught in circular
     * parent references are listed as top level jobs.
     * @param array $jobs list of job objects
     * @return array list of [job, level]
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    protected static function order_jobs(array $jobs): array {
        $byid = [];
        foreach ($jobs as $job) {
            $byid[(int)$job->id] = $job;
        }

        $sorter = function ($a, $b) {
            return (((int)$a->timestart <=> (int)$b->timestart) ?: ((int)$a->id <=> (int)$b->id));
        };

        $children = [];
        $roots = [];
        foreach ($jobs as $job) {
            $parentid = (int)$job->parentid;
            if ($parentid && $parentid !== (int)$job->id && isset($byid[$parentid])) {
                $children[$parentid][] = $job;
            } else {
                $roots[] = $job;
            }
        }
        usort($roots, $sorter);
        foreach (array_keys($children) as $pid) {
            usort($children[$pid], $sorter);
        }

        $ordered = [];
        $seen = [];
        $walk = function ($job, $level) use (&$walk, &$ordered, &$seen, $children) {
            $id = (int)$job->id;
            if (isset($seen[$id])) {
                return;
            }
            $seen[$id] = true;
            $ordered[] = [$job, $level];
            if ($level >= self::MAX_JOB_LEVEL) {
                return;
            }
            foreach ($children[$id] ?? [] as $child) {
                $walk($child, $level + 1);
            }
        };
        foreach ($roots as $job) {
            $walk($job, 0);
        }
        // Whatever is left (circular parent references, too deep branches).
        foreach ($jobs as $job) {
            $walk($job, 0);
        }

        return $ordered;
    }

    /**
     * Exports the jobs part of the template data.
     * @return array
     */
    protected function export_jobs(): array {
        $data = [
            'hasjobserror' => !empty($this->jobserror),
            'jobserror' => $this->jobserror,
            'hasjobs' => false,
        ];
        if (empty($this->jobs)) {
            return $data;
        }

        $j = $this->jobs;
        $statusclasses = [
            'pending' => 'badge-secondary',
            'waiting' => 'badge-warning',
            'scheduled' => 'badge-info',
            'installed' => 'badge-success',
        ];
        $typeclasses = [
            'campain' => 'badge-primary',
            'test' => 'badge-info',
            'scenario' => 'badge-secondary',
            'mix' => 'badge-dark',
        ];

        $sitenames = [];
        foreach ((array)$j->sitenames as $name) {
            $sitenames[] = ['name' => (string)$name];
        }

        $alljobs = is_array($j->scheduledjobs) ? $j->scheduledjobs : [];
        $rows = [];
        foreach (self::order_jobs($alljobs) as [$job, $level]) {
            if (count($rows) >= self::MAX_JOBS) {
                break;
            }
            $jobtype = (string)$job->jobtype;
            $jobstatus = (string)$job->status;
            $rows[] = [
                'id' => (int)$job->id,
                'parentid' => (int)$job->parentid,
                'hasparent' => ((int)$job->parentid > 0),
                'indent' => $level * 1.25,
                'ischild' => ($level > 0),
                'name' => (string)$job->name,
                'jobtypelabel' => self::enum_label('jobtype_'.$jobtype, $jobtype),
                'jobtypeclass' => $typeclasses[$jobtype] ?? 'badge-light',
                'instanceid' => (int)$job->instanceid,
                'siteid' => (int)$job->siteid,
                'statuslabel' => self::enum_label('jobstatus_'.$jobstatus, $jobstatus),
                'statusclass' => $statusclasses[$jobstatus] ?? 'badge-light',
                'hassize' => ((int)$job->size >= 0),
                'size' => (int)$job->size,
                'timestart' => self::format_time((int)$job->timestart),
                'timecreated' => self::format_time((int)$job->timecreated),
                'userid' => (int)$job->userid,
            ];
        }

        $data['hasjobs'] = true;
        $data['jobs'] = [
            'wwwroot' => (string)$j->wwwroot,
            'sitenames' => $sitenames,
            'hassitenames' => !empty($sitenames),
            'campains' => (int)$j->campains,
            'tests' => (int)$j->tests,
            'mixes' => (int)$j->mixes,
            'total' => count($alljobs),
            'hasrows' => !empty($rows),
            'rows' => $rows,
            'truncated' => (count($alljobs) > count($rows)),
            'maxjobs' => self::MAX_JOBS,
        ];

        return $data;
    }

    /**
     * Bootstrap contextual class for a free capacity ratio (percent).
     * @param int $ratio
     * @return string a bg-* class
     */
    protected static function ratio_class(int $ratio): string {
        if ($ratio >= 50) {
            return 'bg-success';
        }
        if ($ratio >= 20) {
            return 'bg-warning';
        }
        return 'bg-danger';
    }

    /**
     * Returns a badge description.
     * @param string $type success, warning, danger or secondary
     * @param string $stringkey lang string identifier
     * @return array
     */
    protected static function badge(string $type, string $stringkey): array {
        return [
            'class' => 'badge-'.$type,
            'label' => get_string($stringkey, 'tool_mooload'),
        ];
    }

    /**
     * Exports the data for the mustache template.
     * @param renderer_base $output
     * @return array
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function export_for_template(renderer_base $output): array {
        $data = [
            'refreshurl' => (new moodle_url('/admin/tool/mooload/view.php'))->out(false),
            'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'tool_mooload']))->out(false),
            // The login url is asked to the front end only when the link is followed (one time, short lived ticket).
            'platformurl' => (new moodle_url('/admin/tool/mooload/login.php', ['sesskey' => sesskey()]))->out(false),
            'notconfigured' => $this->notconfigured,
            'haserror' => !empty($this->error),
            'errormessage' => $this->error,
            'hasstatus' => false,
        ];
        $data += $this->export_jobs();

        if (empty($this->status)) {
            return $data;
        }

        $s = $this->status;
        $e = $s->engine;
        $sum = $s->injectorsummary;

        $data['hasstatus'] = true;
        $data['timestamp'] = userdate((int)$s->timestamp, get_string('strftimedatetimeaccurate', 'langconfig'));

        // Engine. The icon gives the state at a glance next to the card title.
        if (empty($e->reachable)) {
            $global = self::badge('danger', 'engineunreachable');
            $icon = 'fa-times-circle text-danger';
        } else if (!empty($e->shuttingdown)) {
            $global = self::badge('warning', 'engineshuttingdown');
            $icon = 'fa-power-off text-warning';
        } else if (empty($e->running)) {
            $global = self::badge('warning', 'enginestopped');
            $icon = 'fa-stop-circle text-warning';
        } else {
            $global = self::badge('success', 'enginerunning');
            $icon = 'fa-check-circle text-success';
        }
        $data['engine'] = [
            'badgeclass' => $global['class'],
            'badgelabel' => $global['label'],
            'iconclass' => $icon,
            'reachable' => !empty($e->reachable),
            'running' => !empty($e->running),
            'shuttingdown' => !empty($e->shuttingdown),
            'message' => $e->message ?? '',
            'hasmessage' => !empty($e->message),
            'version' => $e->version ?? '',
            'listento' => $e->listento ?? '',
            'port' => $e->port ?? '',
            'runningsince' => $e->runningsince ?? '',
            'runningjobs' => (int)($e->runningjobs ?? 0),
            'stoppedjobs' => (int)($e->stoppedjobs ?? 0),
            'futures' => (int)($e->futures ?? 0),
            'processedmessages' => (int)($e->processedmessages ?? 0),
            'failedrequests' => (int)($e->failedrequests ?? 0),
            'hasfailedrequests' => !empty($e->failedrequests),
        ];

        // Injectors summary.
        $ratio = max(0, min(100, (int)($sum->availabilityratio ?? 0)));
        $data['summary'] = [
            'total' => (int)$sum->total,
            'enabled' => (int)$sum->enabled,
            'active' => (int)$sum->active,
            'maxcapacity' => (int)$sum->maxcapacity,
            'freecapacity' => (int)$sum->freecapacity,
            'usedcapacity' => max(0, (int)$sum->maxcapacity - (int)$sum->freecapacity),
            'ratio' => $ratio,
            'barclass' => self::ratio_class($ratio),
            'noneactive' => ((int)$sum->active === 0),
        ];

        // Injectors.
        $injectors = [];
        foreach ($s->injectors as $i) {
            // A disabled injector is not exposed to the client platforms.
            if (empty($i->enabled)) {
                continue;
            }
            if (empty($i->reachable)) {
                $state = self::badge('danger', 'injectorunreachable');
            } else {
                $state = self::badge('success', 'injectoractive');
            }
            $iratio = max(0, min(100, (int)($i->availabilityratio ?? 0)));
            $usable = !empty($i->reachable);
            $owner = (int)($i->owner ?? 0);
            $injectors[] = [
                'id' => (int)$i->id,
                'hostname' => $i->hostname,
                'port' => $i->port,
                'isglobal' => ($owner === 0),
                'ownerid' => $owner,
                'ownerurl' => ($owner > 0) ? (new moodle_url('/user/profile.php', ['id' => $owner]))->out(false) : '',
                'badgeclass' => $state['class'],
                'badgelabel' => $state['label'],
                'maxthreads' => (int)$i->maxthreads,
                'runningsessions' => (int)$i->runningsessions,
                'sessioncapacity' => (int)$i->sessioncapacity,
                'ratio' => $iratio,
                'barclass' => $usable ? self::ratio_class($iratio) : 'bg-secondary',
                'responsetime' => $usable ? (int)$i->responsetime : null,
                'hasresponsetime' => $usable,
                'message' => $i->message ?? '',
                'hasmessage' => !empty($i->message),
            ];
        }
        $data['injectors'] = $injectors;
        $data['hasinjectors'] = !empty($injectors);
        // The front gives no list to a client platform : the list card is then hidden.
        $data['showinjectorlist'] = !empty($injectors) || empty($sum->total);

        // Optional environment metrics.
        $environment = [];
        foreach (($s->environment ?? []) as $item) {
            $environment[] = ['key' => $item->key, 'value' => $item->value];
        }
        $data['environment'] = $environment;
        $data['hasenvironment'] = !empty($environment);

        return $data;
    }
}
