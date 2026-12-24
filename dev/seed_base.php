<?php
define('CLI_SCRIPT', true);
require(getenv('CFGROOT') . '/config.php');
require_once($CFG->dirroot . '/user/lib.php'); require_once($CFG->dirroot . '/cohort/lib.php');
set_config('enabled', 1, 'core_competency');
\core\session\manager::set_user(get_admin());
$sid = $DB->insert_record('scale', (object)['courseid' => 0, 'userid' => 2, 'name' => 'Niveau', 'scale' => 'Non acquis,En cours,Acquis,Maitrise', 'description' => '', 'descriptionformat' => 1, 'timemodified' => time()]);
$cfg = json_encode([['scaleid' => (string)$sid], ['id' => 1, 'scaledefault' => 1, 'proficient' => 0], ['id' => 2, 'proficient' => 0], ['id' => 3, 'proficient' => 1], ['id' => 4, 'proficient' => 1]]);
$fw = \core_competency\api::create_framework((object)['shortname' => 'Comptabilite BTS', 'idnumber' => 'compta', 'scaleid' => $sid, 'scaleconfiguration' => $cfg,
    'contextid' => context_system::instance()->id, 'visible' => 1, 'description' => '', 'descriptionformat' => 1]);
foreach (['Saisir les ecritures' => 'C1', 'Etablir une balance' => 'C2', 'Analyser un bilan' => 'C3', 'Communiquer les resultats' => 'C4'] as $n => $i) {
    \core_competency\api::create_competency((object)['shortname' => $n, 'idnumber' => $i, 'competencyframeworkid' => $fw->get('id'), 'description' => '', 'descriptionformat' => 1, 'parentid' => 0]);
}
function mk($u, $f, $l) { global $CFG; return user_create_user((object)['username' => $u, 'password' => 'Test123!', 'firstname' => $f, 'lastname' => $l, 'email' => "$u@example.com", 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'auth' => 'manual']); }
$prof = mk('prof', 'Paul', 'Prof'); $ass = mk('assesseur', 'Claire', 'Assesseur');
$cid = cohort_add_cohort((object)['name' => '1re AGORA', 'idnumber' => 'agora', 'contextid' => context_system::instance()->id, 'visible' => 1, 'component' => '']);
foreach (range(0, 5) as $i) { cohort_add_member($cid, mk("s$i", "Eleve$i", "Nom$i")); }
role_assign($DB->get_field('role', 'id', ['shortname' => 'manager']), $prof, context_system::instance()->id);
$rid = create_role('Assesseur', 'assesseur', ''); set_role_contextlevels($rid, [CONTEXT_SYSTEM]);
assign_capability('local/competencycert:assess', CAP_ALLOW, $rid, context_system::instance()->id); role_assign($rid, $ass, context_system::instance()->id);
echo "seeded50\n";
