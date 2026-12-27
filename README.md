# MooLoad Monitor (`tool_mooload`)

MooLoad Monitor connects a Moodle site to **MooLoad**, an online load testing service for Moodle. It lets MooLoad
prepare the test courses and the test users on the site, follow the load of the server during a test, and it keeps the
administrator in control: no load test can start on a site that does not allow it.

---

## Features

* **Load authorization**: before any test, MooLoad asks the site for its permission. The administrator can refuse the
  load tests, limit the number of simultaneous users and restrict the hours.
* **Preparation of the tests**: restoration of the test courses from course backups, creation of the test users from a
  CSV file, enrolments and groups, course reset between two tests.
* **Host metrics** during the tests: CPU, memory, load averages, network. A live dashboard is available in Moodle.
* **Technical environment and profiling runs**, shared for the analysis of the results only if the administrator
  enables it, category by category, with a preview of what is sent.
* **Status page**: state of the MooLoad engine and of your scheduled tests, link to the MooLoad platform.

| Metric | Source | Notes |
|---|---|---|
| CPU usage (%) | `/proc/stat` delta | Two-snapshot delta via MUC; `-1` on first call |
| Memory total / available / used | `/proc/meminfo` | Bytes; `-1` if unreadable |
| Load averages (1 / 5 / 15 min) | `sys_getloadavg()` | `null` on Windows |

---

## Requirements

* Moodle **5.1 to 5.3** for this branch (release candidate). Other branches of the plugin cover older versions.
* PHP 8.2 or later
* Linux host with a readable `/proc` filesystem for the CPU and memory metrics
* Web services and the REST protocol enabled, and a site that MooLoad can reach
* A MooLoad account

---

## What the plugin creates on the site

**At install**: its settings, two capabilities, one scheduled task and the web service *MooLoad Monitor*, restricted to
authorised users. No user, no role and no token.

**When an administrator asks for it**, from the page *Site administration > Development > MooLoad load tester: engine
account*:

* the user `mooload`, with a random password that nobody knows and e-mails disabled ;
* the role `mooloadws`, assigned to it in the system context, with only the capabilities listed in
  `classes/local/provisioning.php`. It can give the roles student, teacher and editing teacher, in courses ;
* the course category *Load Tests* ;
* a web service token, valid for three months, displayed once.

If a user or a role of the same name already exists and was not created by the plugin, nothing is done.

**When MooLoad prepares a test**: test courses in the *Load Tests* category, test users, their enrolments and groups.

Everything the plugin created for itself is removed at uninstall. The test courses, their category when it is not empty,
and the test users are kept.

---

## Installation

1. Copy the `mooload` directory into `<moodle_root>/admin/tool/`.
2. Visit **Site administration > Notifications** to install the plugin.
3. Enable the web services (*Advanced features*) and the REST protocol (*Server > Web services > Manage protocols*).
4. Open **Site administration > Development > MooLoad load tester: engine account**, and create the account.
5. Copy the token into the settings of the site in MooLoad. When it expires, come back to this page to get a new one.

### With your own account

Instead of step 4, you can use an account and a role of your own:

1. create a user, and a role assignable in the system context, with the capabilities of the constant `CAPABILITIES` of
   `classes/local/provisioning.php`. For the metrics alone, `webservice/rest:use` and `tool/mooload:readmetrics` are enough ;
2. in *Users > Permissions > Define roles > Allow role assignments*, allow this role to assign those of the test users ;
3. assign the role to the user in the system context, and add the user to the authorised users of *MooLoad Monitor* ;
4. create a token for this user on *MooLoad Monitor* (*Server > Web services > Manage tokens*) ;
5. create a top level category named *Load Tests* (in the site language) for the test courses.

---

## Safety of the preparation functions

* Only the **test users** created by the plugin are updated or enrolled. Any other existing user is refused, and a site
  administrator always is.
* Only the **test courses** restored by the plugin are replaced, reset or given users. A course of the same short name
  that the plugin did not create is refused. The previous test course is deleted only once the new backup is checked.
* The core capabilities of each operation are required, on top of `tool/mooload:setuptests`, and only the roles the
  account may assign are accepted. The enrolment method must let a user enrol another one: use `manual`.
* The users file is deleted at the end of its import. A file left by an unfinished preparation, and the course backups,
  are deleted after one day by a scheduled task.

To use courses or users that the plugin did not record (created by hand, or before X.X.0032), declare them once. A declared
course can be deleted and replaced by MooLoad:

```
php admin/tool/mooload/cli/declare_test_material.php --courses=MDT1,MDT2 --usersfile=/path/to/users.csv --run
```

---

## Data exchanged with MooLoad

MooLoad calls the site through its web services, with the token. It receives:

* the site address, identifier and plugin version, and the limits set by the administrator ;
* the host metrics during the tests ;
* the ids of the test courses and of their activities, the profile and the courses of the test users ;
* the technical environment and the profiling runs, **only** if the administrator shares them (disabled by default).

The status page calls the MooLoad front end set in the settings, with the site address and the token given by MooLoad.
MooLoad does not request the data of the real users of the site.

---

## Calling the endpoint

```
GET /webservice/rest/server.php
  ?wstoken=<TOKEN>
  &wsfunction=tool_mooload_get_metrics
  &moodlewsrestformat=json
```

### Sample response

```json
{
  "timestamp": 1727600000,
  "cpu_percent": 14.73,
  "memory": {
    "total":        16777216000,
    "available":     9663676416,
    "used":          7113539584,
    "used_percent":  42.40
  },
  "load_avg": {
    "avg1":  0.85,
    "avg5":  1.02,
    "avg15": 0.97
  },
  "error": ""
}
```

> **Note:** `cpu_percent` is `-1` on the very first call because the CPU delta
> requires two snapshots.  Call the endpoint twice (at least ~5 s apart) to
> get a meaningful reading.

---

## Capabilities

| Capability | Default | Description |
|---|---|---|
| `tool/mooload:readmetrics` | Manager | Load authorization, host metrics, shared environment and profiling runs |
| `tool/mooload:setuptests` | Manager | Preparation of the test courses and users, with the core capabilities of each operation |

---

## Settings

| Setting | Default | Description |
|---|---|---|
| `allowload` | yes | Allow load tests on this site |
| `maxload` | 0 | Max number of simultaneous users, 0 for no limit |
| `allowedhours` | (empty) | Time windows of the load tests, empty for any time |
| `cache_ttl` | 5 s | How long the CPU snapshot is kept in MUC |
| `frontendurl` | (empty) | Base URL of the MooLoad front end |
| `token` | (empty) | Web service token given by MooLoad |
| `timeout` | 10 s | Request timeout towards the front end |
| `httpauthuser`, `httpauthpassword`, `httpauthmethod` | (empty), basic | Optional HTTP authentication of the front end |
| `envshare_*` | no | Categories of the technical environment shared with MooLoad |
| `profilingshare`, `profilingsharedata` | no | Profiling runs and call graphs shared with MooLoad |

---

## Engine status view

`view.php` (Site administration > Development > MooLoad load tester: engine and injectors status) shows the state of a
MooLoad engine and its injectors, read from the MooLoad front end through the web service
`app_mooload_get_engine_status` (REST, POST, token in the body). The view is reserved to site administrators.

Set the front URL and the token in the plugin settings (`tool_mooload/frontendurl`, `tool_mooload/token`,
`tool_mooload/timeout`). If the front is on an internal network, allow it in Moodle's
`curlsecurityblockedhosts` / `curlsecurityallowedport` settings.

When the front end is protected by an HTTP authentication (a preproduction behind a .htpasswd for instance),
fill the optional HTTP user / password / method settings : they are sent with every web service call.

---

## License

GNU General Public License v3.0 — see [COPYING](https://www.gnu.org/licenses/gpl-3.0.html).

Copyright © 2026 Valery Fremaux <valery.fremaux@gmail.com>

---

## Changes

X.X.002 - 2026-10-13
Adds the engine / injectors status view (view.php, classes/client.php, classes/output/status_page.php,
templates/status.mustache), the front URL, token and timeout settings, and the strings (en, fr).

X.X.003 - 2026-10-13
Adds the display of the jobs of the token owner (tool_mooload_get_my_jobs) in the status view : counters, target
sites, and the scheduled jobs as a tree (children under their parent), independent from the engine status call.

X.X.004 - 2026-10-13
Adds an optional HTTP authentication (user, password, basic / digest / any) sent with the web service calls, for front
ends protected by a web server authentication (preproductions), with a dedicated message on HTTP 401. Moves the status
view link to Site administration > Development, with a more explicit label naming the MooLoad load tester.
The format parameter sent to the front end is moogwaiwsrestformat (the Moogwai REST server ignores moodlewsrestformat
and answered in XML). An XML web service exception envelope is now decoded and reported as a web service error.
In developer debug mode, the status view now gives the technical details of an unexpected response (HTTP code, content
type, final URL, redirects, JSON error, start of the body, or the missing properties). A UTF-8 BOM or noise output around
the JSON document (PHP notices of the front end) is tolerated and reported through debugging().
When local_advancedperfs is installed (debug_trace() available), each call to the front end is traced at TRACE_DEBUG
level : URL, POST parameters, curl options, request headers actually sent, curl info, response headers and the start
of the body. The token, the HTTP password and the Authorization header are masked.
tool_mooload_get_my_jobs now receives the wwwroot parameter it requires (the wwwroot of this Moodle). On an HTTP error
status, a web service error envelope in the body is reported as such, otherwise the response details are given as debug
info (developer debug mode).

X.X.005 - 2026-10-13
Adds a link to the MooLoad test platform at the bottom of the status view (login.php). When followed, the plugin
asks the front end for a one time login url (tool_mooload_get_site_login_url, MooLoad Monitoring API) and
redirects the browser to it : the user lands on the platform logged in with the account of the owner of the site
registered with this wwwroot. The url is only followed when it points to the configured front end host, and the
login ticket is masked in the debug traces. Requires on the front end : auth_ticket enabled, and the
app/mooload:loginassiteowner capability for the web service user.
The browser url is built on the front end url setting (tool_mooload/frontendurl) with the ticket given by the front
end (field ticket, or extracted from loginurl for older front ends) : the url computed by the front end may carry
another host. The ticket target page is site relative (/app/mooload/sites.php) on the front end side.

X.X.006 - 2026-10-20
Rewrites the host metrics dashboard (index.php) following Moodle coding guidelines : no more HTML nor script in the
page. The page only does the access control and the page setup ; the data is prepared by
\tool_mooload\output\dashboard_page, the markup lives in the templates tool_mooload/dashboard and
tool_mooload/dashboard_metrics, and the live refresh is the AMD module tool_mooload/dashboard (source in
amd/src, rebuild with `grunt amd`). The server and the module render the metrics with the same template.
The refresh now calls tool_mooload_get_metrics with the Moodle session (the function is declared ajax) : the web
service token is no longer looked up nor written in the page, and the string dashboard_no_token is removed.
Fixes the capability checked by the page (`tool/mooload:readmetrics`, the previous name did not exist) and the
Bootstrap classes, that were Bootstrap 4 only. Upgrade needed (services definition changed), then purge caches.
Code style (Moodle phpcs standard) : variables and member variables no longer contain underscores, so the public
property \tool_mooload\metrics::$last_error is now $lasterror ; inline comments follow the capital letter / single
space rules and multi line comments use the block syntax. Web service parameter and return names are unchanged.

X.X.007 - 2026-10-22
Install sequence : the plugin now provisions the account used by the MooLoad engine (class
\tool_mooload\local\provisioning, called by db/install.php, replayed by db/upgrade.php on sites installed before,
and by the install recovery). In order :
1. creates the user `mooload` "MooLoad Test Engine" (manual auth, random unknown password, fake address
   mooload@mooload.invalid, e-mails disabled) when it does not exist ;
2. adds it to the authorised users of the MooLoad Monitor service ;
3. assigns it the manager role in the system context (so it can handle courses, categories and users) and a small
   dedicated role "MooLoad web service" (shortname mooloadws) carrying webservice/rest:use, which no default role
   has : without it the token is refused for a user who is not a site administrator. Both assignments are tied to the
   plugin component ;
4. creates a permanent token on the service for this user, valid for 3 months. The token is not printed : read it in
   Site administration > Server > Web services > Manage tokens, and give it to the MooLoad front end. It is not
   renewed automatically : create a new one when it expires ;
5. everything is removed at uninstall (tokens, authorisation, role assignments, the dedicated role, and the account when
   the plugin created it). An account named `mooload` that existed before is kept, only what the plugin added to it is
   removed.
Web services and the REST protocol still have to be enabled on the site (Site administration > Server > Web services).
Upgrade needed. New strings (en, fr) : wsrolename, wsroledescription, initialtokenname.

X.X.008 - 2026-10-22
The MooLoad Monitor service now allows file uploads (uploadfiles = 1, webservice/upload.php). The service
definition changed : upgrade needed. Downloads stay disabled.

X.X.009 - 2026-10-22
Load test material. The install creates the category "Load Tests" (fr : "Tests de charge") at the top level, named
after the site language (mooloadcategoryname). It is removed at uninstall when empty.
New web service functions in classes/external/setup_api.php, on the MooLoad Monitor service, capability
tool/mooload:setuptests (manager archetype) :
- tool_mooload_commit(draftitemid, purpose) : commits the single file of a draft area into the file area
  (system context, tool_mooload, purpose, 0). purpose is testcourse or testusers ; a new file replaces the previous one
  of the same purpose.
- tool_mooload_restore_course(storedfileid, categoryid) : restores a committed course backup into the category. A
  course with the same shortname is deleted first.
- tool_mooload_bulk_create_install_users(storedfileid, offset = 0, limit = 0, keeppasswords = 0) : creates or updates the users of a committed CSV file (columns
  username, firstname, lastname, email required ; password, city, country optional ; separator ; or ,). Matched on
  username. Returns created, updated and the rows in error, and the position in the file (total, processed, next: the
  offset of the next block, -1 when done) : a big file is processed by blocks of `limit` rows. keeppasswords leaves the
  password of existing users untouched.
Upgrade needed.

X.X.010 - 2026-10-22
tool_mooload_restore_course : the category is optional (categoryid 0 or absent) and defaults to the category of the
load tests (recorded at install, or found by its name in the site language).
tool_mooload_bulk_create_install_users : enrolment columns, for n from 1 to 4 :
- enrol<n> : enrolment method (must be installed and enabled on the site) ;
- enrolcourse<n> : course shortname ;
- role<n> : role shortname (required with enrol<n>) ;
- groupname<n> : group of the course, created when it does not exist (optional).
The user is enrolled in each course with the role, and added to the group. When the course has no enabled instance of
the method, a default instance is added. A failing enrolment is reported with its line and does not stop the others ;
the user of the row is still created or updated. The result gives the number of enrolments made (enrolled).

X.X.011 - 2026-10-25
New web service function tool_mooload_get_course_ids(courseid, prefix), on the MooLoad Monitor service, capability
tool/mooload:setuptests. Returns the flat list of the objects of a (restored) course that carry an idnumber starting
with the prefix (default `mtd_`, empty prefix for every non empty idnumber) : the course, the activities, the groups and
the groupings, each with type, idnumber, id, contextid (course and modules), name and modname. The idnumbers found on
several objects are listed in `duplicates`. The ids are new at each restore : read them again after each restoration.
Course sections have no idnumber in Moodle and are not published. Upgrade needed.

X.X.0018 - 2026-11-19
get_course_ids() now also returns `instanceid` for the modules carrying a prefixed idnumber (mdt_) : the id of the
module instance in its own table (forum.id, quiz.id...), needed by some web services. 0 for the other objects.

X.X.0019 - 2026-11-23
restore_course() keeps the idnumber of the course : the course is created empty before the restore, and the idnumber
of course/course.xml was not applied. It is now set after the restore, unless another course already carries it.

X.X.0020 - 2026-11-23
get_course_ids() now also returns `shortname` for the course object (empty for the other objects).

X.X.0021 - 2026-11-23
reset_courses() loads course/lib.php : the reset of the activities failed with "Call to undefined function
course_module_bulk_update_calendar_events()" when the function was called by a web service.

X.X.0022 - 2026-12-01
Cluster nodes and page probe. get_metrics (and the versions category of the environment) now returns `nodeid`, a stable
salted hash of the host name, so that MooLoad can attribute each metrics sample to the node of a cluster that served
it. New shared category "pageprobe" (setting envshare_pageprobe, disabled by default): on the requests of the injectors
only (X-Mooload-Probe request header), the response gets X-Mooload-Node, X-Mooload-Mem (peak memory, bytes),
X-Mooload-Time (PHP time, ms) and X-Mooload-Db (database queries). The page is buffered to add the last three
headers at its end (core\hook\after_config, legacy callback for Moodle 4.3). Version bump to register the hook.

X.X.0024 - 2026-12-04
Adds the Spanish (es) and German (de) translations of the language strings.

X.X.0025 - 2026-12-04
Profiling runs of a load test attributed to their step. The core identifies a profiling run by its script and its time
only; the MooLoad injectors now send a tag in the X-Mooload-Probe request header (shot, step, hashed simulated user)
and it is copied to the comment of the run (callback store_profiling_data), only when the profiling runs are shared.
get_profiling_runs: new optional filters tagprefix and runids. get_profiling_status: new field tagged. Version bump to
register the callback.

X.X.0026 - 2026-12-14
Adds a first set of PHPUnit tests (tests/): load authorization hour windows and signed string (link_api), users CSV
parsing and backup information (setup_api), dashboard formatting and status page jobs tree, front end client response
helpers, profiling sharing levels, and the /proc parsing of the metrics collector (CPU, memory, network) through fixtures.
Also covers the provisioning of the engine account: install from scratch and replayed, initial token, and uninstall
removing only what the plugin created (pre-existing account, role and category, non-empty category are kept).

X.X.0027 - 2026-12-14
Adds cli/convert_from_moodleload.php, converting a site from the former tool_moodleload plugin: settings, committed
load test files (app_moodleload component), load test category adopted (and no longer owned by the former plugin, so
its uninstall keeps it), role overrides of the tool/moodleload capabilities, authorised users and tokens of the
moodleload_monitor service moved to mooload_monitor (the engine keeps its token), and optionally (--logs) the standard
log records. Dry run by default (--run to convert). To run after installing tool_mooload, before uninstalling
tool_moodleload.

X.X.0028 - 2026-12-14
Install failed on Moodle 4.1 and 4.2 (Unknown column 'name' in external_tokens). The initial token of the engine
account is named only when the table has the name column (Moodle 4.3 and later).

X.X.0029 - 2026-12-22
Fix: unit tests of the web service classes failed on Moodle 4.2 and later (coding error: test must be run in an isolated
process). lib/externallib.php is now loaded on Moodle 4.1 only, where the core_external classes do not exist.

X.X.0030 - 2026-12-26
Fix: the status page and the link to the MooLoad front failed ("Can't find data record in database table
external_functions"): the client called tool_mooload_get_engine_status, get_my_jobs and get_site_login_url, while
the MooLoad application declares these functions with the app_mooload_ prefix.
The engine address and port rows and the injector list are hidden when the front does not give them (client view).

X.X.0031 - 2026-12-26
Change: the status page no longer shows the disabled injectors, nor the count of declared injectors: a disabled
injector is not exposed to client platforms. Unreachable injectors stay listed when the front gives the list.

X.X.0032 - 2026-12-27
Security review of the Moodle plugins directory. Upgrade needed.
- Users import: only the test users created by the plugin are updated or enrolled, never an administrator. Requires
  moodle/user:create and moodle/user:update.
- Course restoration: only a test course restored by the plugin is replaced, with moodle/course:delete, once the backup is
  checked. Course reset: test courses only.
- Enrolments: test courses only, with the enrolment, role assignment and group capabilities of the caller.
- cli/declare_test_material.php declares the courses and users created before this version, or by hand.
- The install and the upgrade no longer create the engine account. It is created on request from the new page
  account.php, with a dedicated role instead of the manager role ; an existing user or role is never taken over. The token
  is displayed once. An existing engine account goes on working ; updating it from the page withdraws its manager role.
- The users file is deleted after the import, the files left are deleted after one day (scheduled task). Privacy provider.
- The answer of the login ticket request is no longer written in the debug trace.
- Fix: the users import stopped ("Call to undefined function groups_add_member()") when a row had a groupname column.
- Adds the missing cachedef_metrics string. cli/convert_from_moodleload.php deletes the old files instead of moving them.
