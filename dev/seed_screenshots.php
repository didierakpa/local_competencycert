<?php
define('CLI_SCRIPT', true);
require(getenv('CFGROOT') . '/config.php');
require_once($CFG->dirroot . '/user/lib.php'); require_once($CFG->dirroot . '/cohort/lib.php');
use core_competency\api; use core_competency\evidence;
use local_competencycert\local\pathway; use local_competencycert\local\certificate;
\core\session\manager::set_user(get_admin());
foreach (['cert', 'comp', 'path'] as $t) { $DB->delete_records("local_competencycert_$t"); }
$DB->delete_records('competency_usercomp'); $DB->delete_records('competency_evidence');
$fs = get_file_storage();
foreach (['logo', 'signature'] as $a) { $fs->delete_area_files(context_system::instance()->id, 'local_competencycert', $a); }
$DB->delete_records('files', ['component' => 'local_competencycert', 'filearea' => 'evidence']);
set_config('issuer', 'Riverside Training Centre', 'local_competencycert');
set_config('signer', 'Dr Helen Carter, Director', 'local_competencycert');
set_config('colour', '#1d4e89', 'local_competencycert');
set_config('footer', "Riverside Training Centre - Registered training provider no. 2026-0417", 'local_competencycert');
foreach ($DB->get_records('competency_framework') as $old) { api::delete_framework($old->id); }
// Scale and framework.
$sid = $DB->insert_record('scale', (object)['courseid' => 0, 'userid' => 2, 'name' => 'Skill level ' . time(),
    'scale' => 'Not yet competent,Developing,Competent,Advanced', 'description' => '', 'descriptionformat' => 1, 'timemodified' => time()]);
$cfg = json_encode([['scaleid' => (string)$sid], ['id' => 1, 'scaledefault' => 1, 'proficient' => 0], ['id' => 2, 'proficient' => 0],
    ['id' => 3, 'proficient' => 1], ['id' => 4, 'proficient' => 1]]);
$fw = api::create_framework((object)['shortname' => 'Accounting and finance skills', 'idnumber' => 'acc-' . time(), 'scaleid' => $sid,
    'scaleconfiguration' => $cfg, 'contextid' => context_system::instance()->id, 'visible' => 1, 'description' => '', 'descriptionformat' => 1]);
$names = ['Record journal entries' => 'ACC1', 'Prepare a trial balance' => 'ACC2', 'Reconcile bank statements' => 'ACC3',
    'Analyse financial statements' => 'ACC4', 'Communicate results to stakeholders' => 'ACC5'];
$cids = [];
foreach ($names as $n => $i) {
    $cids[] = (int)api::create_competency((object)['shortname' => $n, 'idnumber' => $i, 'competencyframeworkid' => $fw->get('id'),
        'description' => '', 'descriptionformat' => 1, 'parentid' => 0])->get('id');
}
// Cohort of English-named learners.
$cohortid = (int)$DB->get_field('cohort', 'id', ['idnumber' => 'acc2026']);
if (!$cohortid) {
    $cohortid = cohort_add_cohort((object)['name' => 'Accounting 2026 cohort', 'idnumber' => 'acc2026',
        'contextid' => context_system::instance()->id, 'visible' => 1, 'component' => '']);
}
$people = [['Emma', 'Clarke'], ['Liam', 'Walker'], ['Olivia', 'Turner'], ['Noah', 'Bennett'], ['Ava', 'Foster'],
    ['Ethan', 'Hughes'], ['Mia', 'Patel'], ['Lucas', 'Murray']];
$users = [];
foreach ($people as $k => [$f, $l]) {
    $un = 'learner' . ($k + 1);
    $u = $DB->get_record('user', ['username' => $un]);
    if (!$u) {
        $id = user_create_user((object)['username' => $un, 'password' => 'Test123!', 'firstname' => $f, 'lastname' => $l,
            'email' => "$un@example.com", 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'auth' => 'manual']);
        $u = $DB->get_record('user', ['id' => $id]);
    }
    if (!$DB->record_exists('cohort_members', ['cohortid' => $cohortid, 'userid' => $u->id])) { cohort_add_member($cohortid, $u->id); }
    $users[] = $u;
}
$pid = pathway::save((object)['name' => 'Accounting assistant certificate', 'description' => 'Core bookkeeping and reporting skills for junior accounting roles.',
    'frameworkid' => $fw->get('id'), 'cohortid' => $cohortid, 'mincount' => 4, 'validity' => 36,
    'certtitle' => 'Certificate of Competence', 'certtext' => '', 'showlist' => 1]);
$path = pathway::get($pid);
pathway::set_competencies($path, [$cids[0] => pathway::REQUIRED, $cids[1] => pathway::REQUIRED, $cids[2] => pathway::OPTIONAL,
    $cids[3] => pathway::OPTIONAL, $cids[4] => pathway::OPTIONAL]);
$pid2 = pathway::save((object)['name' => 'Payroll and tax basics', 'description' => '', 'frameworkid' => $fw->get('id'), 'cohortid' => 0,
    'mincount' => 0, 'validity' => 0, 'certtitle' => '', 'certtext' => '', 'showlist' => 1]);
pathway::set_competencies(pathway::get($pid2), [$cids[1] => pathway::REQUIRED, $cids[3] => pathway::OPTIONAL]);
$admin = get_admin();
$grade = function ($u, $cid, $g, $note = null) use ($admin) {
    api::add_evidence($u->id, $cid, context_user::instance($u->id), evidence::ACTION_OVERRIDE, 'evidence_assessed', 'local_competencycert',
        'Dr Helen Carter', false, null, $g, $admin->id, $note);
};
// Emma: complete, certificate issued. Liam: complete, ready. Olivia: in progress, required missing. Noah: partial. Others: none or few.
foreach ($cids as $c) { $grade($users[0], $c, 4); }
foreach ([0, 1, 2, 3] as $i) { $grade($users[1], $cids[$i], $i == 3 ? 4 : 3); }
$grade($users[2], $cids[0], 3, 'Accurate and fast in the workshop.'); $grade($users[2], $cids[2], 3); $grade($users[2], $cids[3], 3);
$grade($users[2], $cids[1], 2, 'Check the credit balances again.'); $grade($users[2], $cids[4], 3, 'Clear talk, figures explained.');
$grade($users[3], $cids[0], 3); $grade($users[3], $cids[1], 2); $grade($users[3], $cids[2], 2);
$grade($users[4], $cids[0], 2);
$grade($users[5], $cids[0], 3); $grade($users[5], $cids[1], 3); $grade($users[5], $cids[2], 3); $grade($users[5], $cids[4], 3);
$cert = certificate::issue($path, (int)$users[0]->id, (int)$admin->id);
foreach (['timeissued', 'timeexpires'] as $field) {
    $DB->set_field('local_competencycert_cert', $field, $cert->$field - 20 * DAYSECS, ['id' => $cert->id]);
}
// Former participants whose certificates end soon.
foreach ([['Grace', 'Palmer', -9], ['Oscar', 'Reid', 12], ['Hannah', 'Doyle', 28], ['Samuel', 'Grant', 51]] as $k => [$f, $l, $days]) {
    $u = $DB->get_record('user', ['username' => "former$k"]) ?: $DB->get_record('user', ['id' => user_create_user((object)[
        'username' => "former$k", 'password' => 'Test123!', 'firstname' => $f, 'lastname' => $l, 'email' => "former$k@example.com",
        'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'auth' => 'manual'])]);
    foreach ($cids as $c) { $grade($u, $c, 3); }
    $old = certificate::issue($path, (int)$u->id, (int)$admin->id);
    $end = time() + $days * DAYSECS + ($days <=> 0) * HOURSECS;
    $DB->update_record('local_competencycert_cert', (object)['id' => $old->id, 'timeexpires' => $end,
        'timeissued' => strtotime('-36 months', $end)]);
}
set_config('learnerview', 1, 'local_competencycert');
file_put_contents("/tmp/seedids.json", json_encode(["pid"=>$pid,"pid2"=>$pid2,"olivia"=>(int)$users[2]->id,"acc1"=>$cids[0]]));
echo "pid=$pid pid2=$pid2 cert={$cert->id} first={$users[0]->id} liam={$users[1]->id} olivia={$users[2]->id}\n";
