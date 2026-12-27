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

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

namespace tool_mooload\local;

/**
 * Provisioning of the account used by the MooLoad engine to talk to this site.
 *
 * Nothing is done at install or upgrade : the sequence only runs when an administrator asks for it (account.php).
 * Every step is idempotent, so it can be replayed, to get a new token or to complete the role after an upgrade.
 * What the plugin creates itself is recorded in its configuration, and only that is removed at uninstall :
 * an account or a role that the plugin did not create is never used nor deleted, the sequence refuses to run.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provisioning {
    /** @var string The component name. */
    const COMPONENT = 'tool_mooload';

    /** @var string Username of the engine account. */
    const USERNAME = 'mooload';

    /** @var string First name of the engine account (the full name reads "MooLoad Test Engine"). */
    const FIRSTNAME = 'MooLoad Test';

    /** @var string Last name of the engine account. */
    const LASTNAME = 'Engine';

    /** @var string Fake address : the .invalid top level domain is reserved (RFC 2606), nothing is ever delivered. */
    const EMAIL = 'mooload@mooload.invalid';

    /** @var string Shortname of the web service the account is allowed to call. */
    const SERVICE = 'mooload_monitor';

    /** @var string Shortname of the role holding the rights of the account. */
    const ROLESHORTNAME = 'mooloadws';

    /** @var string Lifetime of the initial token, as understood by strtotime(). */
    const TOKENLIFETIME = '+3 months';

    /** @var string[] Archetypes of the roles the account can give to the test users, in the test courses. */
    const ASSIGNABLE_ARCHETYPES = ['student', 'teacher', 'editingteacher'];

    /** @var string[] Capabilities of the role : what the functions of the web service need, nothing more. */
    const CAPABILITIES = [
        // Access to the web service.
        'webservice/rest:use',
        'tool/mooload:readmetrics',
        'tool/mooload:setuptests',
        // Finding the test courses and users, checking the enrolments.
        'moodle/category:viewhiddencategories',
        'moodle/course:view',
        'moodle/course:viewhiddencourses',
        'moodle/course:viewparticipants',
        'moodle/user:viewdetails',
        'moodle/user:viewalldetails',
        // Restoring a complete course backup, replacing and resetting the test courses.
        'moodle/course:create',
        'moodle/course:delete',
        'moodle/course:reset',
        'moodle/course:update',
        'moodle/course:changefullname',
        'moodle/course:changeshortname',
        'moodle/course:changeidnumber',
        'moodle/course:changesummary',
        'moodle/course:setforcedlanguage',
        'moodle/restore:restorecourse',
        'moodle/restore:configure',
        'moodle/restore:rolldates',
        'moodle/restore:userinfo',
        'moodle/restore:createuser',
        'moodle/question:add',
        'moodle/question:managecategory',
        // Creating and enrolling the test users.
        'moodle/user:create',
        'moodle/user:update',
        'moodle/role:assign',
        'moodle/course:enrolconfig',
        'moodle/course:managegroups',
        'enrol/manual:config',
        'enrol/manual:enrol',
    ];

    /**
     * Runs the whole provisioning sequence. Nothing is changed when the account or the role belong to somebody else.
     *
     * @return \stdClass userid, usercreated (bool) and token (string, null when a valid token already existed).
     * @throws \moodle_exception when a user or a role that the plugin did not create has the expected name.
     */
    public static function install(): \stdClass {
        global $CFG;
        require_once($CFG->dirroot.'/webservice/lib.php');

        self::check_conflicts();

        $service = self::get_service();
        [$user, $created] = self::ensure_user();
        self::ensure_authorised($user, $service);
        self::ensure_roles($user);
        self::ensure_category();

        $result = new \stdClass();
        $result->userid = (int)$user->id;
        $result->usercreated = $created;
        $result->token = self::ensure_token($user, $service);
        return $result;
    }

    /**
     * Gets the engine account created by the plugin.
     * @return \stdClass|null the user record, null when the account has not been created.
     */
    public static function get_user(): ?\stdClass {
        global $DB;

        $userid = (int)get_config(self::COMPONENT, 'provisioneduserid');
        if (!$userid || !get_config(self::COMPONENT, 'provisioneduserowned')) {
            return null;
        }
        return $DB->get_record('user', ['id' => $userid, 'deleted' => 0]) ?: null;
    }

    /**
     * Refuses to go on when the expected username or role name is used by something the plugin did not create.
     */
    protected static function check_conflicts(): void {
        global $CFG, $DB;

        $conditions = ['username' => self::USERNAME, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0];
        $userid = (int)$DB->get_field('user', 'id', $conditions);
        $owned = self::get_user();
        if ($userid && (!$owned || (int)$owned->id !== $userid)) {
            throw new \moodle_exception('provisionuserexists', 'tool_mooload', '', self::USERNAME);
        }

        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => self::ROLESHORTNAME]);
        if ($roleid && $roleid !== (int)get_config(self::COMPONENT, 'provisionedroleid')) {
            throw new \moodle_exception('provisionroleexists', 'tool_mooload', '', self::ROLESHORTNAME);
        }
    }

    /**
     * Removes what the provisioning created : tokens, authorisation, role assignments, role and account.
     * Runs before the service itself is deleted by the uninstall process.
     */
    public static function uninstall(): void {
        global $DB;

        // The committed load test files and the marks of the test users are removed with the plugin.
        material::uninstall();

        $userid = (int)get_config(self::COMPONENT, 'provisioneduserid');
        if ($userid === 0) {
            return;
        }

        $service = $DB->get_record('external_services', ['shortname' => self::SERVICE]);
        if ($service) {
            $DB->delete_records('external_tokens', ['userid' => $userid, 'externalserviceid' => $service->id]);
            $DB->delete_records('external_services_users', ['userid' => $userid, 'externalserviceid' => $service->id]);
        }

        // Every assignment made by the plugin is tied to its component.
        role_unassign_all(['userid' => $userid, 'component' => self::COMPONENT]);

        self::remove_category();

        $roleid = (int)get_config(self::COMPONENT, 'provisionedroleid');
        if ($roleid && $DB->record_exists('role', ['id' => $roleid])) {
            delete_role($roleid);
        }

        if (get_config(self::COMPONENT, 'provisioneduserowned')) {
            $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
            if ($user && !is_siteadmin($user)) {
                delete_user($user);
            }
        }
    }

    /**
     * Creates the category of the load test material, at the top level, when it does not exist.
     * Its name follows the site language ; English when the language pack does not translate it.
     */
    protected static function ensure_category(): void {
        global $CFG, $DB;

        $categoryid = (int)get_config(self::COMPONENT, 'provisionedcategoryid');
        if ($categoryid && $DB->record_exists('course_categories', ['id' => $categoryid])) {
            return;
        }

        $name = get_string_manager()->get_string('mooloadcategoryname', self::COMPONENT, null, $CFG->lang);
        $existing = $DB->get_record('course_categories', ['name' => $name, 'parent' => 0]);
        if ($existing) {
            set_config('provisionedcategoryid', $existing->id, self::COMPONENT);
            set_config('provisionedcategoryowned', 0, self::COMPONENT);
            return;
        }

        $category = \core_course_category::create(['name' => $name, 'parent' => 0]);
        set_config('provisionedcategoryid', $category->id, self::COMPONENT);
        set_config('provisionedcategoryowned', 1, self::COMPONENT);
    }

    /**
     * Removes the category created by the plugin, when it is empty. A category holding courses is kept.
     */
    protected static function remove_category(): void {
        $categoryid = (int)get_config(self::COMPONENT, 'provisionedcategoryid');
        if (!$categoryid || !get_config(self::COMPONENT, 'provisionedcategoryowned')) {
            return;
        }
        $category = \core_course_category::get($categoryid, IGNORE_MISSING);
        if (!$category) {
            return;
        }
        if ($category->get_courses_count() > 0 || $category->has_children()) {
            debugging('tool_mooload: the category of the load tests is not empty, it has been kept.', DEBUG_DEVELOPER);
            return;
        }
        $category->delete_full(false);
    }

    /**
     * Gets the web service record.
     * @return \stdClass
     */
    protected static function get_service(): \stdClass {
        global $DB;
        return $DB->get_record('external_services', ['shortname' => self::SERVICE], '*', MUST_EXIST);
    }

    /**
     * Gets the engine account, creating it when it does not exist.
     *
     * @return array [the user record, true when the account has just been created]
     */
    protected static function ensure_user(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot.'/user/lib.php');

        $user = self::get_user();
        $created = false;

        if (!$user) {
            $newuser = (object)[
                'username' => self::USERNAME,
                'auth' => 'manual',
                'confirmed' => 1,
                'mnethostid' => $CFG->mnet_localhost_id,
                'firstname' => self::FIRSTNAME,
                'lastname' => self::LASTNAME,
                'email' => self::EMAIL,
                // The address is fake : never try to write to it.
                'emailstop' => 1,
                'maildisplay' => 0,
                'lang' => $CFG->lang,
                // Nobody knows this password : the account is only reached through its web service token.
                'password' => generate_password(24),
            ];
            $userid = user_create_user($newuser, true, true);
            $user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
            $created = true;
        }

        if ($created) {
            set_config('provisioneduserid', $user->id, self::COMPONENT);
            set_config('provisioneduserowned', 1, self::COMPONENT);
        }
        return [$user, $created];
    }

    /**
     * Adds the account to the authorised users of the web service.
     *
     * @param \stdClass $user
     * @param \stdClass $service
     */
    protected static function ensure_authorised(\stdClass $user, \stdClass $service): void {
        global $DB;

        $conditions = ['externalserviceid' => $service->id, 'userid' => $user->id];
        if (!$DB->record_exists('external_services_users', $conditions)) {
            (new \webservice())->add_ws_authorised_user((object)$conditions);
        }
    }

    /**
     * Gives the account its dedicated role, at system level. The manager role given by the first versions of the plugin
     * is withdrawn.
     *
     * @param \stdClass $user
     */
    protected static function ensure_roles(\stdClass $user): void {
        $context = \context_system::instance();
        $roleid = self::ensure_service_role($context);
        role_unassign_all(['userid' => $user->id, 'contextid' => $context->id, 'component' => self::COMPONENT]);
        role_assign($roleid, $user->id, $context->id, self::COMPONENT);
    }

    /**
     * Gets the role of the account, creating it when needed. A permission changed by an administrator is kept.
     *
     * @param \context $context the system context.
     * @return int the role id.
     */
    protected static function ensure_service_role(\context $context): int {
        global $DB;

        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => self::ROLESHORTNAME]);
        if (!$roleid) {
            $roleid = (int)create_role(
                get_string('wsrolename', self::COMPONENT),
                self::ROLESHORTNAME,
                get_string('wsroledescription', self::COMPONENT)
            );
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
            set_config('provisionedroleid', $roleid, self::COMPONENT);
        }

        foreach (self::CAPABILITIES as $capability) {
            if (get_capability_info($capability)) {
                assign_capability($capability, CAP_ALLOW, $roleid, $context->id);
            }
        }

        foreach (self::ASSIGNABLE_ARCHETYPES as $archetype) {
            foreach (get_archetype_roles($archetype) as $role) {
                if (!$DB->record_exists('role_allow_assign', ['roleid' => $roleid, 'allowassign' => $role->id])) {
                    core_role_set_assign_allowed($roleid, $role->id);
                }
            }
        }
        return $roleid;
    }
    /**
     * Creates the initial token of the account on the web service, valid for three months.
     *
     * @param \stdClass $user
     * @param \stdClass $service
     * @return string|null the token, or null when the account already has a valid permanent token on the service.
     */
    protected static function ensure_token(\stdClass $user, \stdClass $service): ?string {
        global $DB;

        $select = 'userid = :userid AND externalserviceid = :serviceid AND tokentype = :type
            AND (validuntil IS NULL OR validuntil = 0 OR validuntil > :now)';
        $params = [
            'userid' => $user->id,
            'serviceid' => $service->id,
            'type' => EXTERNAL_TOKEN_PERMANENT,
            'now' => time(),
        ];
        if ($DB->record_exists_select('external_tokens', $select, $params)) {
            return null;
        }

        $name = get_string('initialtokenname', self::COMPONENT);
        if (class_exists('\core_external\util')) {
            return \core_external\util::generate_token(
                EXTERNAL_TOKEN_PERMANENT,
                $service,
                (int)$user->id,
                \context_system::instance(),
                strtotime(self::TOKENLIFETIME),
                '',
                $name
            );
        }

        // Moodle 4.1 has no core_external\util : the token is created by the legacy function, then named, only
        // when the table has the name column (added in Moodle 4.3).
        $token = \external_generate_token(
            EXTERNAL_TOKEN_PERMANENT,
            (int)$service->id,
            (int)$user->id,
            \context_system::instance()->id,
            strtotime(self::TOKENLIFETIME),
            ''
        );
        if (array_key_exists('name', $DB->get_columns('external_tokens'))) {
            $DB->set_field('external_tokens', 'name', $name, ['token' => $token]);
        }
        return $token;
    }
}
