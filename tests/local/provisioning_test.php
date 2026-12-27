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

namespace tool_mooload\local;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Tests of the provisioning of the MooLoad engine account.
 *
 * The plugin install creates nothing : every test starts from a site without engine account.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\local\provisioning
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
final class provisioning_test extends \advanced_testcase {
    /**
     * Resets the site after each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Gets the web service of the engine.
     * @return \stdClass
     */
    protected function service(): \stdClass {
        global $DB;
        return $DB->get_record('external_services', ['shortname' => provisioning::SERVICE], '*', MUST_EXIST);
    }

    /**
     * Gets the id of the role giving the right to use the REST protocol, 0 when it does not exist.
     * @return int
     */
    protected function service_roleid(): int {
        global $DB;
        return (int)$DB->get_field('role', 'id', ['shortname' => provisioning::ROLESHORTNAME]);
    }

    /**
     * Counts the role assignments the plugin made to a user.
     * @param int $userid
     * @return int
     */
    protected function count_assignments(int $userid): int {
        global $DB;
        return $DB->count_records('role_assignments', ['userid' => $userid, 'component' => provisioning::COMPONENT]);
    }

    /**
     * The install of the plugin creates no account, no role and no category by itself.
     */
    public function test_nothing_without_request(): void {
        global $DB;

        $this->assertFalse($DB->record_exists('user', ['username' => provisioning::USERNAME]));
        $this->assertEquals(0, $this->service_roleid());
        $this->assertFalse($DB->record_exists('external_tokens', ['externalserviceid' => $this->service()->id]));
        $this->assertFalse(get_config(provisioning::COMPONENT, 'provisionedcategoryid'));
        $this->assertNull(provisioning::get_user());
    }

    /**
     * The provisioning creates the account and gives it everything it needs to call the web service.
     */
    public function test_install_provisions_account(): void {
        global $DB;

        $result = provisioning::install();
        $service = $this->service();

        $user = $DB->get_record('user', ['id' => $result->userid], '*', MUST_EXIST);
        $this->assertEquals(provisioning::USERNAME, $user->username);
        $this->assertEquals(provisioning::EMAIL, $user->email);
        $this->assertEquals('manual', $user->auth);
        $this->assertEquals(1, (int)$user->emailstop);
        $this->assertEquals(0, (int)$user->deleted);

        $this->assertEquals($result->userid, (int)get_config(provisioning::COMPONENT, 'provisioneduserid'));
        $this->assertEquals(1, (int)get_config(provisioning::COMPONENT, 'provisioneduserowned'));

        $conditions = ['userid' => $result->userid, 'externalserviceid' => $service->id];
        $this->assertTrue($DB->record_exists('external_services_users', $conditions));
        $conditions['tokentype'] = EXTERNAL_TOKEN_PERMANENT;
        $this->assertEquals(1, $DB->count_records('external_tokens', $conditions));

        // One dedicated role at system level, and no manager role.
        $roleid = $this->service_roleid();
        $this->assertNotEmpty($roleid);
        $this->assertEquals($roleid, (int)get_config(provisioning::COMPONENT, 'provisionedroleid'));
        $this->assertEquals(1, $this->count_assignments($result->userid));
        $context = \context_system::instance();
        $this->assertTrue(user_has_role_assignment($result->userid, $roleid, $context->id));
        foreach (provisioning::CAPABILITIES as $capability) {
            $this->assertTrue(has_capability($capability, $context, $result->userid), $capability);
        }
        foreach (['moodle/site:config', 'moodle/role:manage', 'moodle/user:delete', 'moodle/user:loginas'] as $capability) {
            $this->assertFalse(has_capability($capability, $context, $result->userid), $capability);
        }

        // The roles the account can give : not the manager.
        $this->setUser($result->userid);
        $course = $this->getDataGenerator()->create_course();
        $roles = get_assignable_roles(\context_course::instance($course->id), ROLENAME_SHORT);
        sort($roles);
        $this->assertSame(['editingteacher', 'student', 'teacher'], $roles);

        // The category of the load test material.
        $categoryid = (int)get_config(provisioning::COMPONENT, 'provisionedcategoryid');
        $category = $DB->get_record('course_categories', ['id' => $categoryid], '*', MUST_EXIST);
        $this->assertEquals(get_string('mooloadcategoryname', provisioning::COMPONENT), $category->name);
        $this->assertEquals(0, (int)$category->parent);
        $this->assertEquals(1, (int)get_config(provisioning::COMPONENT, 'provisionedcategoryowned'));
    }

    /**
     * Replaying the install creates nothing more.
     */
    public function test_install_is_idempotent(): void {
        global $DB;

        $first = provisioning::install();
        $categories = $DB->count_records('course_categories');
        $second = provisioning::install();

        $this->assertEquals($first->userid, $second->userid);
        $this->assertFalse($second->usercreated);
        // A permanent token already exists : no new one.
        $this->assertNull($second->token);

        $service = $this->service();
        $conditions = ['userid' => $second->userid, 'externalserviceid' => $service->id];
        $this->assertEquals(1, $DB->count_records('external_services_users', $conditions));
        $this->assertEquals(1, $DB->count_records('external_tokens', $conditions));
        $this->assertEquals(1, $DB->count_records('user', ['username' => provisioning::USERNAME, 'deleted' => 0]));
        $this->assertEquals(1, $DB->count_records('role', ['shortname' => provisioning::ROLESHORTNAME]));
        $this->assertEquals(1, $this->count_assignments($second->userid));
        $this->assertEquals($categories, $DB->count_records('course_categories'));
    }

    /**
     * On a site never provisioned, the install creates the account and returns its initial token.
     */
    public function test_install_from_scratch(): void {
        global $DB;

        $before = time();
        $result = provisioning::install();

        $this->assertTrue($result->usercreated);
        $this->assertIsString($result->token);
        $this->assertNotEmpty($result->token);

        $token = $DB->get_record('external_tokens', ['token' => $result->token], '*', MUST_EXIST);
        $this->assertEquals($result->userid, (int)$token->userid);
        $this->assertEquals($this->service()->id, $token->externalserviceid);
        if (property_exists($token, 'name')) {
            // The tokens have a name from Moodle 4.3 only.
            $this->assertEquals(get_string('initialtokenname', provisioning::COMPONENT), $token->name);
        }
        // Three months, whatever the months.
        $this->assertGreaterThan($before + 85 * DAYSECS, (int)$token->validuntil);
        $this->assertLessThan(time() + 95 * DAYSECS, (int)$token->validuntil);
    }

    /**
     * A missing token is created again by the next install.
     */
    public function test_install_recreates_missing_token(): void {
        global $DB;

        $first = provisioning::install();
        $DB->delete_records('external_tokens', ['userid' => $first->userid]);

        $second = provisioning::install();
        $this->assertIsString($second->token);
        $this->assertTrue($DB->record_exists('external_tokens', ['token' => $second->token, 'userid' => $first->userid]));
    }

    /**
     * An expired token is replaced by a new one.
     */
    public function test_install_replaces_expired_token(): void {
        global $DB;

        $first = provisioning::install();
        $DB->set_field('external_tokens', 'validuntil', time() - 10, ['token' => $first->token]);
        $second = provisioning::install();
        $this->assertIsString($second->token);
        $this->assertNotEquals($first->token, $second->token);
    }

    /**
     * The manager role given by the first versions of the plugin is withdrawn, the one given by hand is kept.
     */
    public function test_install_withdraws_manager_role(): void {
        $result = provisioning::install();
        $managers = get_archetype_roles('manager');
        $managerid = reset($managers)->id;
        $systemid = \context_system::instance()->id;

        role_assign($managerid, $result->userid, $systemid, provisioning::COMPONENT);
        provisioning::install();
        $this->assertFalse(user_has_role_assignment($result->userid, $managerid, $systemid));

        role_assign($managerid, $result->userid, $systemid);
        provisioning::install();
        $this->assertTrue(user_has_role_assignment($result->userid, $managerid, $systemid));
    }

    /**
     * The uninstall removes everything the provisioning created.
     */
    public function test_uninstall_removes_provisioning(): void {
        global $DB;

        $result = provisioning::install();
        $roleid = $this->service_roleid();
        $categoryid = (int)get_config(provisioning::COMPONENT, 'provisionedcategoryid');

        provisioning::uninstall();

        $this->assertEquals(1, (int)$DB->get_field('user', 'deleted', ['id' => $result->userid]));
        $this->assertFalse($DB->record_exists('external_tokens', ['userid' => $result->userid]));
        $this->assertFalse($DB->record_exists('external_services_users', ['userid' => $result->userid]));
        $this->assertEquals(0, $this->count_assignments($result->userid));
        $this->assertFalse($DB->record_exists('role', ['id' => $roleid]));
        $this->assertFalse($DB->record_exists('course_categories', ['id' => $categoryid]));
    }

    /**
     * Without a provisioned account the uninstall does nothing.
     */
    public function test_uninstall_without_provisioned_account(): void {
        global $DB;

        $result = provisioning::install();
        unset_config('provisioneduserid', provisioning::COMPONENT);

        provisioning::uninstall();

        $this->assertEquals(0, (int)$DB->get_field('user', 'deleted', ['id' => $result->userid]));
        $this->assertTrue($DB->record_exists('external_tokens', ['userid' => $result->userid]));
        $this->assertNotEmpty($this->service_roleid());
    }

    /**
     * An account of the same name that the plugin did not create is not taken over, and nothing is created.
     */
    public function test_existing_account_is_refused(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user(['username' => provisioning::USERNAME]);
        try {
            provisioning::install();
            $this->fail('A moodle_exception was expected.');
        } catch (\moodle_exception $ex) {
            $this->assertSame('provisionuserexists', $ex->errorcode);
        }
        $this->assertEquals(0, $this->count_assignments((int)$user->id));
        $this->assertFalse($DB->record_exists('external_tokens', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('external_services_users', ['userid' => $user->id]));
        $this->assertEquals(0, $this->service_roleid());

        provisioning::uninstall();
        $this->assertEquals(0, (int)$DB->get_field('user', 'deleted', ['id' => $user->id]));
    }

    /**
     * A role of the same name that the plugin did not create is not taken over, and nothing is created.
     */
    public function test_existing_role_is_refused(): void {
        global $DB;

        $roleid = create_role('Existing REST role', provisioning::ROLESHORTNAME, '');
        try {
            provisioning::install();
            $this->fail('A moodle_exception was expected.');
        } catch (\moodle_exception $ex) {
            $this->assertSame('provisionroleexists', $ex->errorcode);
        }
        $this->assertFalse($DB->record_exists('user', ['username' => provisioning::USERNAME]));
        $this->assertFalse($DB->record_exists('role_capabilities', ['roleid' => $roleid]));

        provisioning::uninstall();
        $this->assertEquals($roleid, $this->service_roleid());
    }

    /**
     * A category of the same name that existed before the plugin is used, and kept at uninstall.
     */
    public function test_existing_category_is_kept(): void {
        global $DB;

        $name = get_string('mooloadcategoryname', provisioning::COMPONENT);
        $category = $this->getDataGenerator()->create_category(['name' => $name, 'parent' => 0]);

        provisioning::install();
        $this->assertEquals($category->id, (int)get_config(provisioning::COMPONENT, 'provisionedcategoryid'));
        $this->assertEquals(0, (int)get_config(provisioning::COMPONENT, 'provisionedcategoryowned'));

        provisioning::uninstall();
        $this->assertTrue($DB->record_exists('course_categories', ['id' => $category->id]));
    }

    /**
     * A category deleted by hand is created again by the next install.
     */
    public function test_install_recreates_missing_category(): void {
        global $DB;

        provisioning::install();
        $categoryid = (int)get_config(provisioning::COMPONENT, 'provisionedcategoryid');
        \core_course_category::get($categoryid)->delete_full(false);

        provisioning::install();
        $newid = (int)get_config(provisioning::COMPONENT, 'provisionedcategoryid');
        $this->assertNotEquals($categoryid, $newid);
        $this->assertTrue($DB->record_exists('course_categories', ['id' => $newid]));
        $this->assertEquals(1, (int)get_config(provisioning::COMPONENT, 'provisionedcategoryowned'));
    }

    /**
     * A category of the plugin holding courses is kept at uninstall.
     */
    public function test_non_empty_category_is_kept(): void {
        global $DB;

        provisioning::install();
        $categoryid = (int)get_config(provisioning::COMPONENT, 'provisionedcategoryid');
        $this->getDataGenerator()->create_course(['category' => $categoryid]);

        provisioning::uninstall();
        $this->assertDebuggingCalled();
        $this->assertTrue($DB->record_exists('course_categories', ['id' => $categoryid]));
    }
}
