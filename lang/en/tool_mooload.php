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
 * English language strings for tool_mooload.
 *
 * @package tool_mooload
 * @copyright 2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accountcreate'] = 'Create the engine account';
$string['accountexists'] = 'The account {$a} has been created by the plugin.';
$string['accountintro'] = '<p>MooLoad talks to this site through a dedicated account. On your request, this page creates:</p><ul><li>the user <strong>{$a->username}</strong>, with a random password that nobody knows;</li><li>the system role <strong>{$a->role}</strong>, limited to what the preparation of the load tests needs: creating, restoring, resetting and deleting courses, creating and updating users, enrolling them;</li><li>the course category of the load tests;</li><li>a web service token, valid for three months.</li></ul><p>The web services of the plugin only change the courses and the users they have created.</p>';
$string['accountlink'] = 'MooLoad load tester: engine account';
$string['accountmissing'] = 'The engine account has not been created yet.';
$string['accountnows'] = 'The web services or the REST protocol are not enabled: MooLoad cannot reach this site. See the <a href="{$a}">web services overview</a>.';
$string['accountready'] = 'The engine account is ready.';
$string['accountsetting_desc'] = 'MooLoad needs an account and a token on this site. Nothing is created without your request: see the page <a href="{$a}">engine account</a>.';
$string['accounttoken'] = 'Copy this token in the settings of the site in MooLoad. It is displayed only once, and expires in three months.';
$string['accounttokenkept'] = 'The account already has a valid token, which cannot be displayed again. If you have lost it, delete it in <a href="{$a}">Manage tokens</a>, then come back here.';
$string['accountupdate'] = 'Update the engine account';
$string['allowedhours'] = 'Allowed hours';
$string['allowedhours_desc'] = 'Time windows (server time) in which load tests may run, as hour ranges separated by commas, ie "20-6" or "12-14,20-23". A range ending before its start runs over midnight. Empty for any time.';
$string['allowload'] = 'Allow load tests';
$string['allowload_desc'] = 'When unchecked, MooLoad refuses to start any load test on this site, and stops the running ones at their next check.';
$string['availability'] = 'Availability';
$string['cache_ttl'] = 'CPU snapshot cache TTL (seconds)';
$string['cache_ttl_desc'] = 'How long (in seconds) the CPU usage snapshot is kept in the Moodle Universal Cache between two metric requests. A shorter value gives more accurate deltas but increases /proc read frequency. Default: 5 seconds.';
$string['cachedef_metrics'] = 'Snapshot of the CPU counters of the host';
$string['capacity'] = 'Session capacity';
$string['capacityfree'] = '{$a->free} free of {$a->max} slots';
$string['dashboard_autopolling'] = 'Auto-refreshing every {$a->interval} s.';
$string['dashboard_intro'] = 'Live host metrics for the Moodle server under test.';
$string['dashboard_last_updated'] = 'Last updated:';
$string['dashboardlink'] = 'MooLoad load tester: host metrics (CPU, memory, load, network)';
$string['engine'] = 'Engine';
$string['enginefailedrequests'] = 'Failed requests';
$string['enginefutures'] = 'Registered futures';
$string['enginelistento'] = 'Listening address';
$string['enginemessage'] = 'Engine message';
$string['engineport'] = 'Port';
$string['engineprocessedmessages'] = 'Processed messages';
$string['enginerunning'] = 'Running';
$string['enginerunningjobs'] = 'Running jobs';
$string['enginerunningsince'] = 'Running since';
$string['engineshuttingdown'] = 'Shutting down';
$string['enginestopped'] = 'Stopped';
$string['enginestoppedjobs'] = 'Stopped jobs';
$string['engineunreachable'] = 'Unreachable';
$string['engineversion'] = 'Version';
$string['environment'] = 'Environment load metrics';
$string['envnotshared'] = 'Not shared';
$string['envpreview'] = 'Environment shared with MooLoad';
$string['envpreview_desc'] = 'Exactly what this site would send to MooLoad for each category. Nothing is sent from this page.';
$string['envpreview_settings'] = 'Choose the shared categories in the plugin settings';
$string['envshare_database'] = 'Share the database configuration';
$string['envshare_database_desc'] = 'Selected server variables (buffers, connections, logs), status counters (connections, slow queries, buffer pool, temporary tables), size of the largest tables (names without prefix).';
$string['envshare_moodle'] = 'Share the Moodle configuration';
$string['envshare_moodle_desc'] = 'Results of the performance and status checks (security checks are never shared), performance related settings (caching, debugging, task concurrency, log stores), session handler class, cache stores (plugin types only) and their mapping, site size (number of users, courses, active users, queued adhoc tasks).';
$string['envshare_pageprobe'] = 'Add probe headers to the requests of the load tests';
$string['envshare_pageprobe_desc'] = 'Only on the requests sent by the MooLoad injectors (X-Mooload-Probe request header): the response gets the node id (X-Mooload-Node, a hash of the host name), the peak memory used by the request (X-Mooload-Mem, bytes), the PHP time (X-Mooload-Time, ms) and the number of database queries (X-Mooload-Db). Lets MooLoad attribute each request to the cluster node that served it. The response of those requests is buffered until its end to add the last three headers.';
$string['envshare_php'] = 'Share the PHP configuration';
$string['envshare_php_desc'] = 'Selected ini settings (memory, limits, OPcache, realpath cache, xdebug), presence of performance related extensions, OPcache and APCu statistics.';
$string['envshare_runtime'] = 'Share live counters during tests';
$string['envshare_runtime_desc'] = 'Added to the metrics collected during a test: PHP-FPM pool (active, idle, queue, max children reached, slow requests) and database activity (connections, running queries, queries, slow queries).';
$string['envshare_versions'] = 'Share the versions';
$string['envshare_versions_desc'] = 'Moodle, PHP, database and web server versions, operating system family.';
$string['envshared'] = 'Shared';
$string['envshareheading'] = 'Technical environment shared with MooLoad';
$string['envshareheading_desc'] = 'For the AI analysis of load tests, MooLoad can receive a snapshot of the technical environment of this site, taken at the start of each test, and live counters during the test. The data is collected with PHP and Moodle internal APIs only, from an explicit allow list: no password, secret, host name, IP address, path, token or user data. MooLoad may send it to the Claude API (Anthropic) when an analysis is requested. Each category is shared only if enabled below; nothing is shared by default. Every snapshot sent is logged (event "Environment shared with MooLoad"). <a href="{$a}">Preview the data</a>.';
$string['error_permission_denied'] = 'You do not have permission to read system metrics.';
$string['error_proc_unavailable'] = 'The /proc filesystem is not available on this host. CPU and memory metrics cannot be collected.';
$string['eventenvironmentshared'] = 'Environment shared with MooLoad';
$string['eventprofilingshared'] = 'Profiling runs shared with MooLoad';
$string['frontendurl'] = 'MooLoad front URL';
$string['frontendurl_desc'] = 'Base URL of the MooLoad front end that serves the web services, without trailing slash. Example: https://load.example.com';
$string['gotosettings'] = 'Open the MooLoad settings';
$string['httpautherror'] = 'The MooLoad front end refused the HTTP authentication (HTTP 401). Check the HTTP user, password and method in the settings.';
$string['httpauthheading'] = 'HTTP authentication of the front end (optional)';
$string['httpauthheading_desc'] = 'Only needed when the MooLoad front end is itself protected by an HTTP authentication (a preproduction behind a .htpasswd for instance). Leave the user empty otherwise.';
$string['httpauthmethod'] = 'HTTP authentication method';
$string['httpauthmethod_any'] = 'Automatic';
$string['httpauthmethod_basic'] = 'Basic';
$string['httpauthmethod_desc'] = 'Authentication scheme expected by the web server of the front end. "Automatic" lets curl negotiate it, at the cost of an extra request.';
$string['httpauthmethod_digest'] = 'Digest';
$string['httpauthpassword'] = 'HTTP password';
$string['httpauthpassword_desc'] = 'Password of the HTTP authentication protecting the front end.';
$string['httpauthuser'] = 'HTTP user';
$string['httpauthuser_desc'] = 'User of the HTTP authentication protecting the front end. When empty, no HTTP authentication is sent.';
$string['httperror'] = 'The MooLoad front end answered with HTTP error {$a}.';
$string['initialtokenname'] = 'MooLoad Monitor (initial token)';
$string['injectoractive'] = 'Active';
$string['injectordisabled'] = 'Disabled';
$string['injectorfreeslots'] = 'Free slots';
$string['injectorglobal'] = 'Global';
$string['injectorhost'] = 'Host';
$string['injectormaxthreads'] = 'Max threads';
$string['injectormessage'] = 'Message';
$string['injectorowner'] = 'Owner';
$string['injectorresponsetime'] = 'Response time';
$string['injectors'] = 'Injectors';
$string['injectorsactive'] = 'Active';
$string['injectorsenabled'] = 'Enabled';
$string['injectorsessions'] = 'Running sessions';
$string['injectorsnoneactive'] = 'No injector is currently active : no load session can be started.';
$string['injectorstate'] = 'State';
$string['injectorstotal'] = 'Declared';
$string['injectorunreachable'] = 'Unreachable';
$string['invalidresponse'] = 'The MooLoad front end sent an unexpected response.';
$string['jobid'] = 'Id';
$string['jobinstance'] = 'Instance';
$string['jobname'] = 'Name';
$string['jobparent'] = 'parent';
$string['jobs'] = 'My jobs';
$string['jobscampains'] = 'Campaigns';
$string['jobsite'] = 'Site id';
$string['jobsize'] = 'Size';
$string['jobsmixes'] = 'Mixes';
$string['jobsnone'] = 'No scheduled job.';
$string['jobssites'] = 'Target sites';
$string['jobstatus'] = 'Status';
$string['jobstatus_installed'] = 'Installed';
$string['jobstatus_pending'] = 'Pending';
$string['jobstatus_scheduled'] = 'Scheduled';
$string['jobstatus_waiting'] = 'Waiting';
$string['jobstests'] = 'Tests';
$string['jobstruncated'] = 'Only the first {$a} jobs are displayed.';
$string['jobswwwroot'] = 'Site';
$string['jobtimecreated'] = 'Created';
$string['jobtimestart'] = 'Planned start';
$string['jobtype'] = 'Type';
$string['jobtype_campain'] = 'Campaign';
$string['jobtype_mix'] = 'Mix';
$string['jobtype_scenario'] = 'Scenario';
$string['jobtype_test'] = 'Test';
$string['jobuser'] = 'User';
$string['loadauthheading'] = 'Load test authorization';
$string['loadauthheading_desc'] = 'MooLoad fires a load test on this site only after a signed handshake with this plugin (web service tool_mooload_authorize_load, service "MooLoad Monitor"). These settings limit the exposure of the site.';
$string['loadnotallowed'] = 'Load tests are not allowed on this site by its administrator.';
$string['loadoutofhours'] = 'Load tests are only allowed on this site in these hours (server time): {$a}.';
$string['maxload'] = 'Maximum load';
$string['maxload_desc'] = 'Maximum number of simultaneous user sessions MooLoad may run on this site. 0 for no limit.';
$string['metric_cpu'] = 'CPU usage';
$string['metric_cpu_hint'] = 'delta since previous poll';
$string['metric_load'] = 'Load averages';
$string['metric_memory'] = 'Memory';
$string['metric_network'] = 'Network I/O';
$string['metric_processes'] = 'Processes';
$string['metric_procs_detail'] = '{$a->running} running, {$a->blocked} blocked';
$string['mooload:readmetrics'] = 'Read host system metrics via web service';
$string['mooload:setuptests'] = 'Prepare the load test material (courses, users)';
$string['mooloadcategoryname'] = 'Load Tests';
$string['net_interface'] = 'Interface';
$string['net_rx_bps'] = 'RX (bytes/s)';
$string['net_rx_err'] = 'RX errors';
$string['net_rx_total'] = 'RX total';
$string['net_tx_bps'] = 'TX (bytes/s)';
$string['net_tx_err'] = 'TX errors';
$string['net_tx_total'] = 'TX total';
$string['noinjectors'] = 'No injector is declared.';
$string['notconfigured'] = 'The MooLoad front URL or token is not configured.';
$string['platformlink'] = 'Open the MooLoad test platform';
$string['platformlink_desc'] = 'Opens the test platform in a new tab, logged in with the account of the owner of this site (one time link, valid two minutes).';
$string['platformloginfailed'] = 'The MooLoad test platform could not be opened : {$a}';
$string['pluginname'] = 'MooLoad Monitor';
$string['privacy:metadata:core_files'] = 'The users file sent by MooLoad (names, email addresses and passwords of the test accounts) is stored for the time of its import, then deleted. A file never imported and the course backups are deleted after one day.';
$string['privacy:metadata:mooload'] = 'The MooLoad load testing service calls the web services of this plugin to prepare and follow the load tests.';
$string['privacy:metadata:mooload:profilingurl'] = 'The script of the profiled requests, without its parameters, only if the administrator shares the profiling runs.';
$string['privacy:metadata:mooload:testaccount'] = 'The username, the profile and the courses of the test accounts, to check that they are ready.';
$string['privacy:metadata:preference:testuser'] = 'Marks an account created by MooLoad for the load tests.';
$string['profilingdatanotshared'] = 'The administrator of this site does not share the call graphs of the profiling runs.';
$string['profilingnotshared'] = 'The administrator of this site does not share the profiling runs.';
$string['profilingshare'] = 'Share the profiling runs';
$string['profilingshare_desc'] = 'MooLoad can read the list of the profiling runs of a time range (typically the time of a load test) with their totals: profiled script (without query string), wall time, CPU time, number of calls, memory, reference flag and comment. MooLoad can also read the profiling settings and the number of stored runs.';
$string['profilingsharedata'] = 'Share the call graphs of the profiling runs';
$string['profilingsharedata_desc'] = 'Adds the full call graph of each run: names of the PHP functions called (core and plugins code) with their counters (calls, wall time, CPU, memory). Needs the runs to be shared.';
$string['profilingshareheading'] = 'Profiling runs shared with MooLoad';
$string['profilingshareheading_desc'] = 'When the core profiling is enabled (<a href="{$a}">profiling settings</a>, needs the tideways_xhprof, tideways or xhprof PHP extension), MooLoad can fetch the runs recorded during a load test for its analysis, and may send them to the Claude API (Anthropic) when an analysis is requested. The runs hold no user data. MooLoad can always know whether a profiling extension is loaded and enabled; the runs are shared only if enabled below. Every page of runs sent is logged (event "Profiling runs shared with MooLoad"). Runs older than the profiling lifetime are purged by the core: fetch them before.';
$string['provisionroleexists'] = 'A role with the short name {$a} already exists and was not created by this plugin. Nothing has been changed. Rename it, or set up your own account as described in the README file.';
$string['provisionuserexists'] = 'A user named {$a} already exists and was not created by this plugin. Nothing has been changed. Rename it, or set up your own account as described in the README file.';
$string['refreshstatus'] = 'Refresh';
$string['requestfailed'] = 'The MooLoad front end could not be reached: {$a}';
$string['settings'] = 'MooLoad Monitor settings';
$string['setupbadbackup'] = 'The file is not a valid Moodle course backup.';
$string['setupbadpurpose'] = 'The purpose of the file must be testcourse or testusers.';
$string['setupcoursenotfound'] = 'Course not found: {$a}.';
$string['setupcoursenottest'] = 'The course {$a} was not created by MooLoad: it cannot be replaced, reset nor receive test users.';
$string['setupcsvcolumns'] = 'The CSV file lacks the required columns: {$a}.';
$string['setupenrolinstance'] = 'The course cannot receive an instance of the enrolment method {$a}.';
$string['setupenrolmethod'] = 'The enrolment method {$a} is not installed or not enabled.';
$string['setupenrolnorole'] = 'An enrolment needs a role (role column of the same number).';
$string['setupenrolnotallowed'] = 'The enrolment method {$a} does not allow a user to be enrolled by another one. Use manual.';
$string['setupnocategory'] = 'The category of the load tests does not exist. Create it from the engine account page of the plugin, or give a category.';
$string['setupnofile'] = 'The file is not a committed load test file of the expected kind.';
$string['setuprolenotassignable'] = 'The web service account is not allowed to assign the role {$a}.';
$string['setuprolenotfound'] = 'Role not found: {$a}.';
$string['setuprowerror'] = 'Invalid row: {$a}.';
$string['setupsinglefile'] = 'Exactly one file must be uploaded in the draft area.';
$string['setupusernottest'] = 'The user {$a} was not created by MooLoad: it cannot be updated.';
$string['status'] = 'Engine status';
$string['status_unavailable'] = 'N/A';
$string['statusbuiltat'] = 'Status built at {$a}';
$string['statuslink'] = 'MooLoad load tester: engine and injectors status';
$string['taskcleanupfiles'] = 'Deletion of the load test files left by unfinished preparations';
$string['timeout'] = 'Request timeout (seconds)';
$string['timeout_desc'] = 'Maximum time to wait for the MooLoad front end.';
$string['token'] = 'Web service token';
$string['token_desc'] = 'The token provided by MooLoad to query the engine status and jobs web services. It must be generated for the "MooLoad Monitoring API" service (a token of the "MooLoad Collector API" service is refused).';
$string['ws_get_metrics'] = 'Get current host system metrics';
$string['ws_get_metrics_description'] = 'Returns CPU load, memory usage and system load averages for the host running this Moodle instance. Intended for use by external load-testing tools that need real-time server health data.';
$string['wserror'] = 'The MooLoad web service refused the call: {$a}';
$string['wsroledescription'] = 'Rights of the MooLoad engine account: REST web service, preparation of the test courses and users, host metrics. Created by tool_mooload, removed with it.';
$string['wsrolename'] = 'MooLoad web service';
