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
 * Technical environment of the site, shared with MooLoad for the analysis of load tests.
 *
 * @package   tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mooload;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use Throwable;

/**
 * Collects the technical environment of the site with PHP and Moodle internal APIs only (no shell command, no phpinfo).
 *
 * Every value comes from an explicit allow list : $CFG is never dumped, and no password, secret, host name, IP address,
 * path, token or user data is ever returned. Each category is shared only when the administrator enables it
 * (settings envshare_<category>, all disabled by default). The preview page shows what would be sent.
 *
 * Categories :
 * - versions : Moodle, PHP, database and web server versions ;
 * - moodle : performance and status checks of the Check API, performance related settings, caches (MUC) and sessions,
 *   site size ;
 * - php : selected ini settings, extensions, OPcache and APCu statistics ;
 * - database : selected server variables and status counters, largest tables ;
 * - runtime : live counters added to the metrics during a test (PHP-FPM pool, database connections and queries) ;
 * - pageprobe : node id, peak memory, PHP time and database queries of each request of the injectors, as response
 *   headers (see \tool_mooload\local\node).
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class environment {
    /** Shareable categories. */
    const CATEGORIES = ['versions', 'moodle', 'php', 'database', 'runtime', 'pageprobe'];

    /** Max length of a check summary. */
    const SUMMARY_MAXLEN = 200;

    /**
     * Checks never run by the collector : too slow for a call made at the start of a test, and noisy (dbschema loads
     * and compares the install.xml of every plugin, and emits the XMLDB debugging of third party plugins).
     */
    const EXCLUDED_CHECKS = ['dbschema'];

    /** Time budget of the checks (seconds) : the remaining checks are skipped beyond it. */
    const CHECKS_BUDGET = 5.0;

    /** Performance related $CFG settings (values are flags, levels or sizes, never secrets). */
    const CFG_KEYS = [
        'cachejs', 'themedesignermode', 'debug', 'debugdisplay', 'perfdebug', 'debugsqltrace', 'slasharguments',
        'langstringcache', 'cachetemplates', 'enablestats', 'enableanalytics', 'enablecompletion', 'dbsessions',
        'task_scheduled_concurrency_limit', 'task_adhoc_concurrency_limit', 'cronclionly', 'enablewebservices',
        'enablemobilewebservice', 'forcelogin', 'maxbytes', 'filelifetime', 'curlcache', 'enableblogs',
        'enablenotes', 'messaging', 'allowframembedding', 'session_redis_compressor',
        'session_redis_serializer_use_igbinary', 'session_redis_acquire_lock_timeout',
        'session_redis_lock_expire', 'sessiontimeout',
    ];

    /** PHP ini settings of interest. */
    const INI_KEYS = [
        'memory_limit', 'max_execution_time', 'max_input_time', 'max_input_vars', 'post_max_size',
        'upload_max_filesize', 'realpath_cache_size', 'realpath_cache_ttl', 'session.gc_maxlifetime',
        'session.save_handler', 'zend.assertions', 'output_buffering', 'zlib.output_compression',
        'opcache.enable', 'opcache.enable_cli', 'opcache.memory_consumption', 'opcache.interned_strings_buffer',
        'opcache.max_accelerated_files', 'opcache.validate_timestamps', 'opcache.revalidate_freq',
        'opcache.save_comments', 'opcache.jit', 'opcache.jit_buffer_size', 'opcache.preload',
        'apc.enabled', 'apc.shm_size', 'xdebug.mode', 'pcre.jit',
    ];

    /** PHP extensions whose presence matters for performance. */
    const EXTENSIONS = [
        'Zend OPcache', 'apcu', 'redis', 'memcached', 'igbinary', 'zstd', 'lz4', 'xdebug', 'blackfire', 'tideways',
        'newrelic', 'pcov', 'intl', 'sodium', 'curl', 'zip', 'gd', 'imagick', 'mysqli', 'pgsql', 'sqlsrv',
    ];

    /** MySQL / MariaDB server variables of interest. */
    const MYSQL_VARIABLES = [
        'version_comment', 'innodb_buffer_pool_size', 'innodb_buffer_pool_instances', 'innodb_log_file_size',
        'innodb_redo_log_capacity', 'innodb_flush_log_at_trx_commit', 'innodb_flush_method', 'innodb_io_capacity',
        'innodb_file_per_table', 'max_connections', 'thread_cache_size', 'table_open_cache',
        'table_definition_cache', 'tmp_table_size', 'max_heap_table_size', 'query_cache_type', 'query_cache_size',
        'join_buffer_size', 'sort_buffer_size', 'transaction_isolation', 'tx_isolation', 'sync_binlog', 'log_bin',
        'wait_timeout', 'slow_query_log', 'long_query_time', 'performance_schema',
    ];

    /** MySQL / MariaDB status counters of interest (snapshot). */
    const MYSQL_STATUS = [
        'Uptime', 'Threads_connected', 'Threads_running', 'Max_used_connections', 'Slow_queries', 'Questions',
        'Innodb_buffer_pool_read_requests', 'Innodb_buffer_pool_reads', 'Created_tmp_tables',
        'Created_tmp_disk_tables', 'Table_locks_waited', 'Innodb_row_lock_waits', 'Aborted_connects',
    ];

    /** PostgreSQL settings of interest. */
    const PG_SETTINGS = [
        'shared_buffers', 'effective_cache_size', 'work_mem', 'maintenance_work_mem', 'max_connections',
        'random_page_cost', 'effective_io_concurrency', 'synchronous_commit', 'max_wal_size', 'min_wal_size',
        'checkpoint_completion_target', 'default_statistics_target', 'jit', 'max_worker_processes',
        'max_parallel_workers_per_gather', 'autovacuum', 'log_min_duration_statement', 'wal_buffers',
    ];

    /** Number of largest tables reported. */
    const TOP_TABLES = 8;

    /**
     * Is a category shared with MooLoad ?
     * @param string $category
     * @return bool
     */
    public static function is_shared(string $category): bool {
        return in_array($category, self::CATEGORIES) && !empty(get_config('tool_mooload', 'envshare_'.$category));
    }

    /**
     * The categories the administrator shares.
     * @return array
     */
    public static function shared_categories(): array {
        return array_values(array_filter(self::CATEGORIES, [self::class, 'is_shared']));
    }

    /**
     * Collects the environment snapshot (static categories : versions, moodle, php, database).
     * @param bool $all collect every category whatever the settings (preview page only, never sent)
     * @return array ['collected' => time, 'categories' => [category => data], 'notshared' => [categories]]
     */
    public function collect(bool $all = false): array {
        $snapshot = ['collected' => time(), 'categories' => [], 'notshared' => []];
        foreach (['versions', 'moodle', 'php', 'database'] as $category) {
            if (!$all && !self::is_shared($category)) {
                $snapshot['notshared'][] = $category;
                continue;
            }
            try {
                $snapshot['categories'][$category] = $this->{'collect_'.$category}();
            } catch (Throwable $e) {
                $snapshot['categories'][$category] = ['error' => 'Collection failed : '.get_class($e)];
            }
        }
        return $snapshot;
    }

    /**
     * Versions of the software stack.
     * @return array
     */
    protected function collect_versions(): array {
        global $CFG, $DB;

        $server = (string) ($_SERVER['SERVER_SOFTWARE'] ?? '');
        $dbinfo = $DB->get_server_info();
        return [
            'moodle' => (string) ($CFG->release ?? ''),
            'moodlebranch' => (string) ($CFG->branch ?? ''),
            'php' => PHP_VERSION,
            'phpsapi' => PHP_SAPI,
            'nodeid' => \tool_mooload\local\node::get_id(),
            'os' => PHP_OS_FAMILY,
            'webserver' => substr($server, 0, 64),
            'dbfamily' => $DB->get_dbfamily(),
            'dbvendor' => $DB->get_dbvendor(),
            'dbversion' => (string) ($dbinfo['version'] ?? ''),
        ];
    }

    /**
     * Moodle side : checks, performance settings, caches, sessions, site size.
     * @return array
     */
    protected function collect_moodle(): array {
        global $CFG, $DB;

        $data = [];

        // Check API : performance and status checks (security checks are never shared).
        $data['checks'] = [];
        $start = microtime(true);
        foreach (['performance', 'status'] as $type) {
            try {
                $checks = \core\check\manager::get_checks($type);
            } catch (Throwable $e) {
                $data['checks'][] = ['type' => $type, 'error' => get_class($e)];
                continue;
            }
            foreach ($checks as $check) {
                if (in_array($check->get_id(), self::EXCLUDED_CHECKS)) {
                    continue;
                }
                if ((microtime(true) - $start) > self::CHECKS_BUDGET) {
                    $data['checks'][] = ['type' => $type, 'id' => $check->get_ref(), 'status' => 'skipped (time budget)'];
                    continue;
                }
                /*
                 * Checks run code of the core and of third party plugins : any output they make (debugging) is
                 * swallowed, it would break the JSON answer of the web service.
                 */
                ob_start();
                try {
                    $result = $check->get_result();
                    $summary = trim(preg_replace('/\s+/', ' ', strip_tags((string) $result->get_summary())));
                    $data['checks'][] = [
                        'type' => $type,
                        'id' => $check->get_ref(),
                        'status' => $result->get_status(),
                        'summary' => \core_text::substr($summary, 0, self::SUMMARY_MAXLEN),
                    ];
                } catch (Throwable $e) {
                    $data['checks'][] = ['type' => $type, 'id' => $check->get_ref(), 'error' => get_class($e)];
                } finally {
                    ob_end_clean();
                }
            }
        }

        // Performance related settings.
        $settings = [];
        foreach (self::CFG_KEYS as $key) {
            if (isset($CFG->$key) && is_scalar($CFG->$key)) {
                $settings[$key] = $CFG->$key;
            }
        }
        $settings['jsrev_caching'] = (($CFG->jsrev ?? 0) != -1);
        $settings['themerev_caching'] = (($CFG->themerev ?? 0) != -1);
        $settings['xsendfile'] = !empty($CFG->xsendfile);
        // Location of the caches, as relations only (no path).
        $dataroot = rtrim((string) $CFG->dataroot, '/\\');
        foreach (['localcachedir', 'cachedir', 'tempdir', 'localrequestdir'] as $dir) {
            if (!empty($CFG->$dir)) {
                $settings[$dir.'_insidedataroot'] = (strpos((string) $CFG->$dir, $dataroot) === 0);
            }
        }
        $settings['logstores'] = (string) get_config('tool_log', 'enabled_stores');
        $settings['logstore_standard_buffersize'] = get_config('logstore_standard', 'buffersize');
        $settings['logstore_standard_loglifetime'] = get_config('logstore_standard', 'loglifetime');
        $data['settings'] = $settings;

        // Sessions : handler class only (no host, no password).
        $data['sessions'] = [
            'handler' => !empty($CFG->session_handler_class) ? (string) $CFG->session_handler_class
                : (!empty($CFG->dbsessions) ? '\\core\\session\\database' : '\\core\\session\\file'),
        ];

        // Caches (MUC) : store plugins and the default store of each mode (no store configuration).
        $data['caches'] = $this->collect_muc();

        // Site size.
        $data['size'] = [
            'users' => $DB->count_records('user', ['deleted' => 0]),
            'courses' => $DB->count_records('course') - 1,
            'activeusers15min' => $DB->count_records_select('user', 'deleted = 0 AND lastaccess > ?', [time() - 900]),
            'activeusers24h' => $DB->count_records_select('user', 'deleted = 0 AND lastaccess > ?', [time() - 86400]),
            'adhoctasksqueued' => $DB->count_records('task_adhoc'),
        ];

        return $data;
    }

    /**
     * Caches (MUC) : store instances (plugin type only) and mode mappings.
     * @return array
     */
    protected function collect_muc(): array {
        $out = [];
        try {
            $config = \cache_config::instance();
            $stores = $config->get_all_stores();
            $out['stores'] = [];
            foreach ($stores as $name => $store) {
                $out['stores'][$name] = [
                    'plugin' => (string) ($store['plugin'] ?? ''),
                    'default' => !empty($store['default']),
                ];
            }
            $out['modemappings'] = [];
            foreach ($config->get_mode_mappings() as $mapping) {
                $mode = [1 => 'application', 2 => 'session', 4 => 'request'][(int) $mapping['mode']] ?? $mapping['mode'];
                $plugin = $out['stores'][$mapping['store']]['plugin'] ?? '';
                $out['modemappings'][] = ['mode' => $mode, 'store' => $mapping['store'], 'plugin' => $plugin];
            }
            $out['definitionmappings'] = count($config->get_definition_mappings());
        } catch (Throwable $e) {
            $out['error'] = get_class($e);
        }
        return $out;
    }

    /**
     * PHP runtime : ini settings, extensions, OPcache and APCu.
     * @return array
     */
    protected function collect_php(): array {
        $data = ['ini' => []];
        foreach (self::INI_KEYS as $key) {
            $value = ini_get($key);
            if ($value !== false) {
                $data['ini'][$key] = $value;
            }
        }

        $loaded = array_map('strtolower', get_loaded_extensions());
        $data['extensions'] = [];
        foreach (self::EXTENSIONS as $ext) {
            $data['extensions'][$ext] = in_array(strtolower($ext), $loaded);
        }

        $data['realpathcacheused'] = function_exists('realpath_cache_size') ? realpath_cache_size() : null;

        if (function_exists('opcache_get_status')) {
            $status = @opcache_get_status(false);
            if (is_array($status)) {
                $mem = $status['memory_usage'] ?? [];
                $stats = $status['opcache_statistics'] ?? [];
                $strings = $status['interned_strings_usage'] ?? [];
                $data['opcache'] = [
                    'enabled' => !empty($status['opcache_enabled']),
                    'cachefull' => !empty($status['cache_full']),
                    'memoryused' => $mem['used_memory'] ?? null,
                    'memoryfree' => $mem['free_memory'] ?? null,
                    'wastedpercent' => isset($mem['current_wasted_percentage'])
                        ? round($mem['current_wasted_percentage'], 2) : null,
                    'internedstringsused' => $strings['used_memory'] ?? null,
                    'internedstringsfree' => $strings['free_memory'] ?? null,
                    'cachedscripts' => $stats['num_cached_scripts'] ?? null,
                    'maxcachedkeys' => $stats['max_cached_keys'] ?? null,
                    'hitrate' => isset($stats['opcache_hit_rate']) ? round($stats['opcache_hit_rate'], 2) : null,
                    'oomrestarts' => $stats['oom_restarts'] ?? null,
                    'hashrestarts' => $stats['hash_restarts'] ?? null,
                    'manualrestarts' => $stats['manual_restarts'] ?? null,
                    'jitenabled' => !empty($status['jit']['enabled']),
                ];
            }
        }

        if (function_exists('apcu_sma_info') && function_exists('apcu_enabled') && apcu_enabled()) {
            $sma = @apcu_sma_info(true);
            $info = function_exists('apcu_cache_info') ? @apcu_cache_info(true) : null;
            $data['apcu'] = [
                'segmentsize' => is_array($sma) ? (($sma['seg_size'] ?? 0) * ($sma['num_seg'] ?? 1)) : null,
                'available' => is_array($sma) ? ($sma['avail_mem'] ?? null) : null,
                'hits' => is_array($info) ? ($info['num_hits'] ?? null) : null,
                'misses' => is_array($info) ? ($info['num_misses'] ?? null) : null,
                'expunges' => is_array($info) ? ($info['expunges'] ?? null) : null,
            ];
        }

        return $data;
    }

    /**
     * Database : server variables, status counters and largest tables.
     * @return array
     */
    protected function collect_database(): array {
        global $DB, $CFG;

        $family = $DB->get_dbfamily();
        $data = ['family' => $family];

        if ($family === 'mysql') {
            $data['variables'] = $this->mysql_values('SHOW GLOBAL VARIABLES', self::MYSQL_VARIABLES);
            $data['status'] = $this->mysql_values('SHOW GLOBAL STATUS', self::MYSQL_STATUS);
            $sql = "SELECT table_name AS name, (data_length + index_length) AS bytes, table_rows AS nbrows
                      FROM information_schema.tables
                     WHERE table_schema = DATABASE() AND table_name LIKE ?
                  ORDER BY (data_length + index_length) DESC";
            $tables = $DB->get_records_sql($sql, [$CFG->prefix.'%'], 0, self::TOP_TABLES);
        } else if ($family === 'postgres') {
            [$insql, $params] = $DB->get_in_or_equal(self::PG_SETTINGS);
            $rows = $DB->get_records_sql("SELECT name, setting, unit FROM pg_settings WHERE name $insql", $params);
            $data['variables'] = [];
            foreach ($rows as $row) {
                $data['variables'][$row->name] = $row->setting.($row->unit ? ' '.$row->unit : '');
            }
            $stat = $DB->get_record_sql("SELECT numbackends, xact_commit, xact_rollback, blks_read, blks_hit, temp_files,
                                                temp_bytes, deadlocks
                                           FROM pg_stat_database WHERE datname = current_database()");
            $data['status'] = $stat ? (array) $stat : [];
            $sql = "SELECT c.relname AS name, pg_total_relation_size(c.oid) AS bytes, c.reltuples AS nbrows
                      FROM pg_class c
                      JOIN pg_namespace n ON n.oid = c.relnamespace
                     WHERE c.relkind = 'r' AND n.nspname = current_schema() AND c.relname LIKE ?
                  ORDER BY pg_total_relation_size(c.oid) DESC";
            $tables = $DB->get_records_sql($sql, [$CFG->prefix.'%'], 0, self::TOP_TABLES);
        } else {
            return $data;
        }

        $data['largesttables'] = [];
        foreach ($tables as $t) {
            // Table names without the prefix (the prefix is installation specific).
            $name = (strpos($t->name, $CFG->prefix) === 0) ? substr($t->name, strlen($CFG->prefix)) : $t->name;
            $data['largesttables'][] = ['table' => $name, 'bytes' => (int) $t->bytes, 'rows' => (int) $t->nbrows];
        }
        return $data;
    }

    /**
     * Reads allowed MySQL variables or status counters.
     * @param string $statement SHOW GLOBAL VARIABLES or SHOW GLOBAL STATUS
     * @param array $names allowed names
     * @return array name => value
     */
    protected function mysql_values(string $statement, array $names): array {
        global $DB;

        $values = [];
        try {
            $rs = $DB->get_recordset_sql($statement);
            $allowed = array_flip(array_map('strtolower', $names));
            foreach ($rs as $row) {
                $row = array_values((array) $row);
                if (isset($allowed[strtolower($row[0])])) {
                    $values[$row[0]] = $row[1];
                }
            }
            $rs->close();
        } catch (Throwable $e) {
            $values['error'] = get_class($e);
        }
        return $values;
    }

    /**
     * Live counters for the metrics web service (runtime category) : PHP-FPM pool and database activity.
     * Cumulative counters (accepted, maxchildrenreached, slowrequests, queries, slowqueries) are returned raw :
     * the caller computes the deltas.
     * @param bool $force compute even when not shared (preview page only, never sent)
     * @return array|null null when the runtime category is not shared
     */
    public static function runtime_counters(bool $force = false): ?array {
        global $DB;

        if (!$force && !self::is_shared('runtime')) {
            return null;
        }
        $out = [
            'fpm_active' => -1, 'fpm_idle' => -1, 'fpm_total' => -1, 'fpm_queue' => -1, 'fpm_maxchildren' => -1,
            'fpm_slow' => -1, 'db_threads' => -1, 'db_running' => -1, 'db_queries' => -1, 'db_slow' => -1,
        ];

        if (function_exists('fpm_get_status')) {
            $fpm = @fpm_get_status();
            if (is_array($fpm)) {
                $out['fpm_active'] = (int) ($fpm['active-processes'] ?? -1);
                $out['fpm_idle'] = (int) ($fpm['idle-processes'] ?? -1);
                $out['fpm_total'] = (int) ($fpm['total-processes'] ?? -1);
                $out['fpm_queue'] = (int) ($fpm['listen-queue'] ?? -1);
                $out['fpm_maxchildren'] = (int) ($fpm['max-children-reached'] ?? -1);
                $out['fpm_slow'] = (int) ($fpm['slow-requests'] ?? -1);
            }
        }

        try {
            $family = $DB->get_dbfamily();
            if ($family === 'mysql') {
                $names = ['Threads_connected', 'Threads_running', 'Questions', 'Slow_queries'];
                [$insql, $params] = $DB->get_in_or_equal($names);
                $rs = $DB->get_recordset_sql("SHOW GLOBAL STATUS WHERE Variable_name $insql", $params);
                $status = [];
                foreach ($rs as $row) {
                    $row = array_values((array) $row);
                    $status[$row[0]] = (int) $row[1];
                }
                $rs->close();
                $out['db_threads'] = $status['Threads_connected'] ?? -1;
                $out['db_running'] = $status['Threads_running'] ?? -1;
                $out['db_queries'] = $status['Questions'] ?? -1;
                $out['db_slow'] = $status['Slow_queries'] ?? -1;
            } else if ($family === 'postgres') {
                $stat = $DB->get_record_sql("SELECT numbackends, xact_commit + xact_rollback AS xacts
                                               FROM pg_stat_database WHERE datname = current_database()");
                $running = $DB->count_records_sql("SELECT COUNT(1) FROM pg_stat_activity
                                                    WHERE datname = current_database() AND state = 'active'");
                $out['db_threads'] = $stat ? (int) $stat->numbackends : -1;
                $out['db_running'] = (int) $running;
                $out['db_queries'] = $stat ? (int) $stat->xacts : -1;
            }
        } catch (Throwable $e) {
            // Counters stay unavailable (-1) : the metrics answer must not fail because of them.
            unset($e);
        }

        return $out;
    }
}
