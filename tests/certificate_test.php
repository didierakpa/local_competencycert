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
 * Tests of pathways and certificates.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert;

use core_competency\api;
use core_competency\evidence;
use local_competencycert\local\certificate;
use local_competencycert\local\pathway;

/**
 * Tests of the rule of a pathway and of the certificates.
 *
 * @covers \local_competencycert\local\pathway
 * @covers \local_competencycert\local\certificate
 */
final class certificate_test extends \advanced_testcase {
    /**
     * A pathway of three competencies, the first one required, two to master.
     *
     * @return array [pathway, competency ids, user]
     */
    private function setup_pathway(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled', 1, 'core_competency');
        $generator = $this->getDataGenerator()->get_plugin_generator('core_competency');
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Not competent,Competent']);
        $framework = $generator->create_framework([
            'scaleid' => $scale->id,
            'scaleconfiguration' => json_encode([
                ['scaleid' => (string)$scale->id],
                ['id' => 1, 'scaledefault' => 1, 'proficient' => 0],
                ['id' => 2, 'scaledefault' => 0, 'proficient' => 1],
            ]),
        ]);
        $ids = [];
        for ($i = 1; $i <= 3; $i++) {
            $ids[] = (int)$generator->create_competency(['competencyframeworkid' => $framework->get('id')])->get('id');
        }
        $pathid = pathway::save((object)[
            'name' => 'Test', 'frameworkid' => $framework->get('id'), 'mincount' => 2, 'validity' => 12,
        ]);
        $path = pathway::get($pathid);
        pathway::set_competencies($path, [
            $ids[0] => pathway::REQUIRED, $ids[1] => pathway::OPTIONAL, $ids[2] => pathway::OPTIONAL,
        ]);
        return [$path, $ids, $this->getDataGenerator()->create_user()];
    }

    /**
     * Rate a user as proficient on a competency.
     *
     * @param int $userid
     * @param int $competencyid
     */
    private function master(int $userid, int $competencyid): void {
        $context = \context_user::instance($userid);
        api::add_evidence(
            $userid,
            $competencyid,
            $context,
            evidence::ACTION_OVERRIDE,
            'evidence_assessed',
            'local_competencycert',
            'Tester',
            false,
            null,
            2
        );
    }

    /**
     * Required competencies must be mastered whatever the count.
     */
    public function test_rule(): void {
        [$path, $ids, $user] = $this->setup_pathway();
        $this->assertFalse(pathway::progress($path, [$user->id])[$user->id]['eligible']);

        $this->master($user->id, $ids[1]);
        $this->master($user->id, $ids[2]);
        $progress = pathway::progress($path, [$user->id])[$user->id];
        $this->assertSame(2, $progress['achieved']);
        $this->assertSame(1, $progress['missing']);
        $this->assertFalse($progress['eligible']);

        $this->master($user->id, $ids[0]);
        $this->assertTrue(pathway::progress($path, [$user->id])[$user->id]['eligible']);
    }

    /**
     * Issue, verify and revoke.
     */
    public function test_issue_and_revoke(): void {
        global $USER;
        [$path, $ids, $user] = $this->setup_pathway();
        try {
            certificate::issue($path, $user->id, $USER->id);
            $this->fail('A person who does not meet the rule must not get a certificate.');
        } catch (\moodle_exception $e) {
            $this->assertSame('noteligible', $e->errorcode);
        }
        $this->master($user->id, $ids[0]);
        $this->master($user->id, $ids[1]);
        $cert = certificate::issue($path, $user->id, $USER->id);
        $this->assertMatchesRegularExpression('/^CC-\d{4}-\d{5,}$/', $cert->number);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $cert->code);
        $this->assertGreaterThan($cert->timeissued, $cert->timeexpires);
        $this->assertSame('valid', certificate::status($cert));
        $this->assertEquals($cert->id, certificate::by_code(strtolower(str_replace('-', ' ', $cert->code)))->id);

        try {
            certificate::issue($path, $user->id, $USER->id);
            $this->fail('A second valid certificate must not be issued.');
        } catch (\moodle_exception $e) {
            $this->assertSame('alreadyvalid', $e->errorcode);
        }

        certificate::revoke((int)$cert->id, 'Mistake');
        $this->assertSame('revoked', certificate::status(certificate::by_code($cert->code)));
        $this->assertFalse(pathway::delete((int)$path->id));
    }

    /**
     * A person outside the cohort cannot be assessed.
     */
    public function test_cohort_limit(): void {
        [$path, , $user] = $this->setup_pathway();
        $cohort = $this->getDataGenerator()->create_cohort();
        $path->cohortid = $cohort->id;
        $this->assertFalse(pathway::can_assess_user($path, $user));
        cohort_add_member($cohort->id, $user->id);
        $this->assertTrue(pathway::can_assess_user($path, $user));
    }
}
