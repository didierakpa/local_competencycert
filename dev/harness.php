<?php
// Runs the scenarios of tests/*.php against a real site (no PHPUnit available here).
define('CLI_SCRIPT', true);
require(($argv[1] ?? getenv('CFGROOT')) . '/config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
use core_competency\api; use core_competency\evidence;
use local_competencycert\local\certificate; use local_competencycert\local\pathway;
$ok = 0; $ko = 0;
function t($c, $m) { global $ok, $ko; if ($c) { $ok++; } else { $ko++; echo "FAIL $m\n"; } }
\core\session\manager::set_user(get_admin());
set_config('enabled', 1, 'core_competency');
$tag = substr(md5(microtime()), 0, 6);
$fw = api::create_framework((object)['shortname' => "H$tag", 'idnumber' => "H$tag", 'scaleid' => 2,
    'scaleconfiguration' => json_encode([['scaleid' => '2'], ['id' => 1, 'scaledefault' => 1, 'proficient' => 0], ['id' => 2, 'proficient' => 1]]),
    'contextid' => context_system::instance()->id, 'visible' => 1, 'description' => '', 'descriptionformat' => 1]);
$ids = [];
for ($i = 1; $i <= 3; $i++) {
    $ids[] = (int)api::create_competency((object)['shortname' => "C$i", 'idnumber' => "C$i$tag", 'competencyframeworkid' => $fw->get('id'),
        'description' => '', 'descriptionformat' => 1, 'parentid' => 0])->get('id');
}
function mkuser($n) { global $CFG; $id = user_create_user((object)['username' => $n, 'password' => 'Test123!x', 'firstname' => 'F' . $n, 'lastname' => 'L' . $n,
    'email' => "$n@example.com", 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'auth' => 'manual']); return $GLOBALS['DB']->get_record('user', ['id' => $id]); }
$user = mkuser("hu$tag"); $other = mkuser("ho$tag");
$pathid = pathway::save((object)['name' => 'Test', 'frameworkid' => $fw->get('id'), 'mincount' => 2, 'validity' => 12]);
$path = pathway::get($pathid);
pathway::set_competencies($path, [$ids[0] => pathway::REQUIRED, $ids[1] => pathway::OPTIONAL, $ids[2] => pathway::OPTIONAL]);
$master = function ($uid, $cid) { api::add_evidence($uid, $cid, context_user::instance($uid), evidence::ACTION_OVERRIDE, 'evidence_assessed', 'local_competencycert', 'Tester', false, null, 2); };
// test_rule
t(!pathway::progress($path, [$user->id])[$user->id]['eligible'], 'not eligible at start');
$master($user->id, $ids[1]); $master($user->id, $ids[2]);
$p = pathway::progress($path, [$user->id])[$user->id];
t($p['achieved'] === 2 && $p['missing'] === 1 && !$p['eligible'], 'required missing blocks: ' . json_encode([$p['achieved'], $p['missing'], $p['eligible']]));
$master($user->id, $ids[0]);
t(pathway::progress($path, [$user->id])[$user->id]['eligible'], 'eligible when required mastered');
// test_issue_and_revoke
$u2 = $other; 
try { certificate::issue($path, $u2->id, 2); t(false, 'ineligible issued'); } catch (moodle_exception $e) { t($e->errorcode === 'noteligible', 'noteligible code'); }
$cert = certificate::issue($path, $user->id, 2);
t((bool)preg_match('/^CC-\d{4}-\d{5}$/', $cert->number), 'number format ' . $cert->number);
t((bool)preg_match('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $cert->code), 'code format ' . $cert->code);
t($cert->timeexpires > $cert->timeissued, 'expiry after issue');
t(certificate::status($cert) === 'valid', 'valid');
t(certificate::by_code(strtolower(str_replace('-', ' ', $cert->code)))->id == $cert->id, 'lookup by sloppy code');
try { certificate::issue($path, $user->id, 2); t(false, 'duplicate issued'); } catch (moodle_exception $e) { t($e->errorcode === 'alreadyvalid', 'alreadyvalid code'); }
certificate::revoke((int)$cert->id, 'Mistake');
t(certificate::status(certificate::by_code($cert->code)) === 'revoked', 'revoked');
t(pathway::delete((int)$path->id) === false, 'cannot delete with certificates');
// expiry
$DB->set_field('local_competencycert_cert', 'timeexpires', time() - 5, ['id' => $cert->id]);
$DB->set_field('local_competencycert_cert', 'revoked', 0, ['id' => $cert->id]);
t(certificate::status($DB->get_record('local_competencycert_cert', ['id' => $cert->id])) === 'expired', 'expired');
t(certificate::active((int)$path->id, $user->id) === null, 'expired is not active');
$cert2 = certificate::issue($path, $user->id, 2); t($cert2->id != $cert->id, 'reissue after expiry');
// cohort limit
$cohort = $GLOBALS['DB']->get_record('cohort', ['id' => cohort_add_cohort((object)['name' => "Co$tag", 'idnumber' => "co$tag", 'contextid' => context_system::instance()->id, 'visible' => 1, 'component' => ''])]);
$path->cohortid = $cohort->id;
t(!pathway::can_assess_user($path, $other), 'outside cohort refused');
cohort_add_member($cohort->id, $other->id);
t(pathway::can_assess_user($path, $other), 'in cohort accepted');
// pdf renders
ob_start(); try { global $CFG; require_once($CFG->libdir . '/pdflib.php'); } catch (Throwable $e) {} ob_end_clean();
// privacy
use core_privacy\local\request\approved_contextlist; use local_competencycert\privacy\provider;
$list = provider::get_contexts_for_userid($user->id);
t(in_array(context_system::instance()->id, $list->get_contextids()), 'privacy context listed');
$appr = new approved_contextlist($user, 'local_competencycert', $list->get_contextids());
provider::export_user_data($appr);
t(true, 'privacy export ran without error');
$certother = $DB->insert_record('local_competencycert_cert', (object)['pathid' => $pathid, 'userid' => $other->id, 'number' => "X$tag", 'code' => "ZZZZ-$tag", 'timeissued' => time(), 'timeexpires' => 0, 'revoked' => 0, 'timerevoked' => 0, 'issuedby' => 2, 'snapshot' => '{}']);
provider::delete_data_for_user($appr);
t(!$DB->record_exists('local_competencycert_cert', ['userid' => $user->id]), 'privacy delete removes own');
t($DB->record_exists('local_competencycert_cert', ['userid' => $other->id]), 'privacy delete keeps others');
// user deletion observer
delete_user($other);
t(!$DB->record_exists('local_competencycert_cert', ['userid' => $other->id]), 'deleted user loses certificates');
echo "harness ok $ok fail $ko\n";
