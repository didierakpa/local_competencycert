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
 * Privacy provider tests.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;

/**
 * Privacy tests: certificates are exported and erased.
 *
 * @covers \local_competencycert\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Export and delete.
     */
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        foreach ([$user, $other] as $i => $u) {
            $DB->insert_record('local_competencycert_cert', (object)[
                'pathid' => 1, 'userid' => $u->id, 'number' => 'CC-2026-0000' . $i, 'code' => 'AAAA-BBBB-CCC' . $i,
                'timeissued' => time(), 'timeexpires' => 0, 'revoked' => 0, 'timerevoked' => 0, 'issuedby' => 2,
                'snapshot' => json_encode(['pathway' => 'Test', 'items' => []]),
            ]);
        }
        $list = provider::get_contexts_for_userid($user->id);
        $this->assertContainsEquals(\context_system::instance()->id, $list->get_contextids());

        $approved = new approved_contextlist($user, 'local_competencycert', $list->get_contextids());
        provider::export_user_data($approved);
        $this->assertTrue(\core_privacy\local\request\writer::with_context(\context_system::instance())->has_any_data());

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('local_competencycert_cert', ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists('local_competencycert_cert', ['userid' => $other->id]));
    }

    /**
     * Store an evidence file for a user.
     *
     * @param \stdClass $user
     * @return \context_user
     */
    private function add_file(\stdClass $user): \context_user {
        $context = \context_user::instance($user->id);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'local_competencycert', 'filearea' => 'evidence',
            'itemid' => 1, 'filepath' => '/', 'filename' => 'evidence.txt',
        ], 'Evidence');
        return $context;
    }

    /**
     * Evidence files are found and erased in bulk, and removed with the user.
     */
    public function test_evidence_files(): void {
        $this->resetAfterTest();
        $fs = get_file_storage();
        $user = $this->getDataGenerator()->create_user();
        $context = $this->add_file($user);

        $list = new userlist($context, 'local_competencycert');
        provider::get_users_in_context($list);
        $this->assertEquals([$user->id], $list->get_userids());
        provider::delete_data_for_users(new approved_userlist($context, 'local_competencycert', [$user->id]));
        $this->assertTrue($fs->is_area_empty($context->id, 'local_competencycert', 'evidence'));

        $this->add_file($user);
        delete_user($user);
        $this->assertTrue($fs->is_area_empty($context->id, 'local_competencycert', 'evidence'));
    }

    /**
     * Erasing the issuer keeps the certificate of the holder.
     */
    public function test_issuer(): void {
        global $DB;
        $this->resetAfterTest();
        $holder = $this->getDataGenerator()->create_user();
        $issuer = $this->getDataGenerator()->create_user();
        $id = $DB->insert_record('local_competencycert_cert', (object)[
            'pathid' => 1, 'userid' => $holder->id, 'number' => 'CC-2026-00001', 'code' => 'AAAA-BBBB-CCCC',
            'timeissued' => time(), 'issuedby' => $issuer->id, 'snapshot' => '{}',
        ]);
        $context = \context_system::instance();
        $list = new userlist($context, 'local_competencycert');
        provider::get_users_in_context($list);
        $this->assertEqualsCanonicalizing([$holder->id, $issuer->id], $list->get_userids());

        provider::delete_data_for_users(new approved_userlist($context, 'local_competencycert', [$issuer->id]));
        $this->assertEquals(0, $DB->get_field('local_competencycert_cert', 'issuedby', ['id' => $id], MUST_EXIST));
    }
}
