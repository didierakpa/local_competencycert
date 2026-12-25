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
     * Names are plain text in the CSV export and on the certificate.
     */
    public function test_csv_and_plain_names(): void {
        global $USER;
        [$path, $ids, $user] = $this->setup_pathway();
        $competency = new \core_competency\competency($ids[0]);
        $competency->set('shortname', 'Research & development');
        $competency->update();
        $this->master($user->id, $ids[0]);
        $this->master($user->id, $ids[1]);
        $cert = certificate::issue($path, $user->id, $USER->id);

        $csv = pathway::csv($path)->print_csv_data(true);
        $this->assertStringContainsString('Research & development', $csv);
        $this->assertStringContainsString($user->email, $csv);
        $this->assertStringContainsString($cert->number, $csv);
        $this->assertStringNotContainsString('&amp;', $csv);

        $this->assertStringStartsWith('Research & development', certificate::snapshot($cert)['items'][0]['name']);
        $old = (object)['snapshot' => json_encode(['issuer' => 'A &amp; B', 'items' => [['name' => 'C &amp; D', 'level' => 'E']]])];
        $this->assertSame('A & B', certificate::snapshot($old)['issuer']);
        $this->assertSame('C & D', certificate::snapshot($old)['items'][0]['name']);
    }

    /**
     * A long list of competencies goes to a second page.
     */
    public function test_pdf_pages(): void {
        global $USER;
        [$path, $ids, $user] = $this->setup_pathway();
        $this->master($user->id, $ids[0]);
        $this->master($user->id, $ids[1]);
        $cert = certificate::issue($path, $user->id, $USER->id);
        $this->assertSame(1, certificate::pdf($cert)->getNumPages());

        $data = certificate::snapshot($cert);
        $data['showlist'] = 1;
        $data['items'] = array_fill(0, 20, ['name' => str_repeat('Long name ', 8), 'level' => 'Competent']);
        $cert->snapshot = json_encode($data);
        $this->assertSame(2, certificate::pdf($cert)->getNumPages());

        $data['showlist'] = 0;
        $cert->snapshot = json_encode($data);
        $this->assertSame(1, certificate::pdf($cert)->getNumPages());
    }

    /**
     * Group rating writes what changed, and ignores values that do not belong to the pathway.
     */
    public function test_rate_group(): void {
        [$path, $ids, $user] = $this->setup_pathway();
        $grades = [$user->id => [$ids[0] => 2, $ids[1] => 1, $ids[2] => 0, 999999 => 2]];
        $this->assertSame(2, pathway::rate_group($path, $grades));
        $this->assertSame(0, pathway::rate_group($path, $grades));
        $this->assertSame(0, pathway::rate_group($path, [$user->id => [$ids[2] => 9]]));
        $progress = pathway::progress($path, [$user->id])[$user->id];
        $this->assertSame(1, $progress['achieved']);
        $this->assertNull($progress['items'][$ids[2]]['grade']);

        // Back to not rated.
        $this->assertSame(1, pathway::rate_group($path, [$user->id => [$ids[0] => 0]]));
        $this->assertSame(0, pathway::progress($path, [$user->id])[$user->id]['achieved']);

        // Outside the cohort.
        $path->cohortid = $this->getDataGenerator()->create_cohort()->id;
        $this->assertSame(0, pathway::rate_group($path, [$user->id => [$ids[0] => 2]]));
    }

    /**
     * Issuing to the group leaves out people in progress and people who already had a certificate, even revoked or expired.
     */
    public function test_issue_ready(): void {
        global $DB, $USER;
        [$path, $ids, $ready] = $this->setup_pathway();
        $generator = $this->getDataGenerator();
        [$progress, $valid, $revoked, $expired] = array_map(fn() => $generator->create_user(), range(1, 4));
        foreach ([$ready, $valid, $revoked, $expired] as $user) {
            $this->master($user->id, $ids[0]);
            $this->master($user->id, $ids[1]);
        }
        $this->master($progress->id, $ids[1]);
        certificate::issue($path, $valid->id, $USER->id);
        certificate::revoke((int)certificate::issue($path, $revoked->id, $USER->id)->id, 'Mistake');
        $old = certificate::issue($path, $expired->id, $USER->id);
        $DB->set_field('local_competencycert_cert', 'timeexpires', time() - DAYSECS, ['id' => $old->id]);

        $issued = certificate::issue_ready($path, $USER->id);
        $this->assertCount(1, $issued);
        $this->assertEquals($ready->id, $issued[0]->userid);
        $this->assertCount(0, certificate::issue_ready($path, $USER->id));
    }

    /**
     * Renewing issues a new certificate and does not change the previous one.
     */
    public function test_renew(): void {
        global $DB, $USER;
        [$path, $ids, $user] = $this->setup_pathway();
        $this->master($user->id, $ids[0]);
        $this->master($user->id, $ids[1]);
        $old = certificate::issue($path, $user->id, $USER->id);
        $this->assertFalse(certificate::expiring($old));
        try {
            certificate::renew($path, $user->id, $USER->id);
            $this->fail('A certificate that does not expire soon must not be renewed.');
        } catch (\moodle_exception $e) {
            $this->assertSame('notrenewable', $e->errorcode);
        }

        $soon = time() + 10 * DAYSECS;
        $DB->set_field('local_competencycert_cert', 'timeexpires', $soon, ['id' => $old->id]);
        $new = certificate::renew($path, $user->id, $USER->id);
        $this->assertGreaterThan($soon, $new->timeexpires);
        $current = certificate::current_for_path((int)$path->id)[$user->id];
        $this->assertEquals($new->id, $current->id);
        $this->assertFalse(certificate::expiring($current));
        $old = certificate::by_code($old->code);
        $this->assertSame('valid', certificate::status($old));
        $this->assertEquals($soon, $old->timeexpires);

        // The levels must still meet the rule.
        $DB->set_field('local_competencycert_cert', 'timeexpires', time() - DAYSECS, ['userid' => $user->id]);
        pathway::rate_group($path, [$user->id => [$ids[0] => 1]]);
        try {
            certificate::renew($path, $user->id, $USER->id);
            $this->fail('A person who does not meet the rule any more must be assessed again.');
        } catch (\moodle_exception $e) {
            $this->assertSame('noteligible', $e->errorcode);
        }
    }

    /**
     * What a learner sees: own pathways, last comment and evidence.
     */
    public function test_learner(): void {
        [$path, $ids, $user] = $this->setup_pathway();
        $this->assertCount(0, pathway::for_user($user->id));
        pathway::rate($user->id, $ids[0], 2, 'Good work', 'https://example.com/file');
        pathway::rate($user->id, $ids[0], 1);
        $this->assertArrayHasKey($path->id, pathway::for_user($user->id));
        $feedback = pathway::feedback($user->id, $ids);
        $this->assertSame('Good work', $feedback[$ids[0]]['note']);
        $this->assertSame('https://example.com/file', $feedback[$ids[0]]['url']);
        $this->assertGreaterThan(0, $feedback[$ids[0]]['time']);
        $this->assertSame(['time' => 0, 'note' => '', 'url' => ''], $feedback[$ids[1]]);

        // A pathway limited to a cohort is shown to its members, even before any rating.
        $cohort = $this->getDataGenerator()->create_cohort();
        $path->cohortid = $cohort->id;
        pathway::save($path);
        $this->assertCount(0, pathway::for_user($user->id));
        $member = $this->getDataGenerator()->create_user();
        cohort_add_member($cohort->id, $member->id);
        $this->assertArrayHasKey($path->id, pathway::for_user($member->id));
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
