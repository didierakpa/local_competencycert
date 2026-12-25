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
 * Pathways: the competencies to master to earn a certificate.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\local;

use core_competency\api;
use core_competency\competency;
use core_competency\competency_framework;
use core_competency\evidence;
use core_competency\user_competency;
use stdClass;

/**
 * A pathway is a list of competencies of a Moodle framework, some of them required, and a rule to earn a certificate.
 * Ratings are the ones of Moodle: they are read from, and written to, the user competencies of the core.
 */
class pathway {
    /** @var int The competency is not in the pathway. */
    const NONE = 0;
    /** @var int The competency counts towards the certificate. */
    const OPTIONAL = 1;
    /** @var int The competency must be mastered. */
    const REQUIRED = 2;

    /**
     * All pathways.
     *
     * @return stdClass[] indexed by id
     */
    public static function all(): array {
        global $DB;
        return $DB->get_records('local_competencycert_path', null, 'name, id');
    }

    /**
     * One pathway.
     *
     * @param int $id
     * @return stdClass
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record('local_competencycert_path', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Frameworks that can be used, as id => name.
     *
     * @return string[]
     */
    public static function frameworks(): array {
        $out = [];
        foreach (competency_framework::get_records([], 'shortname') as $framework) {
            $out[$framework->get('id')] = format_string($framework->get('shortname'));
        }
        return $out;
    }

    /**
     * Competencies of a framework, in tree order.
     *
     * @param int $frameworkid
     * @return competency[] indexed by id
     */
    public static function framework_competencies(int $frameworkid): array {
        $out = [];
        foreach (competency::get_records(['competencyframeworkid' => $frameworkid], 'path, sortorder') as $competency) {
            $out[$competency->get('id')] = $competency;
        }
        return $out;
    }

    /**
     * Depth of a competency in its framework (0 for the top level).
     *
     * @param competency $competency
     * @return int
     */
    public static function depth(competency $competency): int {
        return max(0, substr_count((string)$competency->get('path'), '/') - 2);
    }

    /**
     * Display name of a competency.
     *
     * @param competency $competency
     * @return string
     */
    public static function label(competency $competency): string {
        $idnumber = trim((string)$competency->get('idnumber'));
        return format_string($competency->get('shortname')) . ($idnumber !== '' ? ' (' . s($idnumber) . ')' : '');
    }

    /**
     * Name of a competency as plain text, for the PDF and the CSV export.
     *
     * @param competency $competency
     * @return string
     */
    public static function plain_label(competency $competency): string {
        $idnumber = trim((string)$competency->get('idnumber'));
        return format_string($competency->get('shortname'), true, ['escape' => false]) . ($idnumber !== '' ? " ($idnumber)" : '');
    }

    /**
     * Create or update the pathway itself.
     *
     * @param stdClass $data id (0 to create), name, description, frameworkid, cohortid, mincount, validity
     * @return int pathway id
     */
    public static function save(stdClass $data): int {
        global $DB;
        $record = (object)[
            'name' => \core_text::substr(trim($data->name), 0, 200),
            'description' => trim((string)($data->description ?? '')),
            'cohortid' => (int)($data->cohortid ?? 0),
            'mincount' => max(0, (int)($data->mincount ?? 0)),
            'validity' => max(0, (int)($data->validity ?? 0)),
            'certtitle' => \core_text::substr(trim((string)($data->certtitle ?? '')), 0, 200),
            'certtext' => trim((string)($data->certtext ?? '')),
            'showlist' => (int)!empty($data->showlist),
            'timemodified' => time(),
        ];
        if (!empty($data->id)) {
            $record->id = (int)$data->id;
            $DB->update_record('local_competencycert_path', $record);
            return $record->id;
        }
        $record->frameworkid = (int)$data->frameworkid;
        $record->timecreated = $record->timemodified;
        return (int)$DB->insert_record('local_competencycert_path', $record);
    }

    /**
     * Set the competencies of a pathway.
     *
     * @param stdClass $path
     * @param array $levels competency id => NONE, OPTIONAL or REQUIRED
     */
    public static function set_competencies(stdClass $path, array $levels): void {
        global $DB;
        $valid = self::framework_competencies((int)$path->frameworkid);
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('local_competencycert_comp', ['pathid' => $path->id]);
        $order = 0;
        foreach ($valid as $id => $competency) {
            $level = (int)($levels[$id] ?? self::NONE);
            if ($level === self::OPTIONAL || $level === self::REQUIRED) {
                $DB->insert_record('local_competencycert_comp', (object)[
                    'pathid' => $path->id,
                    'competencyid' => $id,
                    'required' => (int)($level === self::REQUIRED),
                    'sortorder' => ++$order,
                ]);
            }
        }
        $transaction->allow_commit();
    }

    /**
     * Competencies of a pathway.
     *
     * @param int $pathid
     * @return array competency id => ['competency' => competency, 'required' => bool], in framework order
     */
    public static function competencies(int $pathid): array {
        global $DB;
        $rows = $DB->get_records('local_competencycert_comp', ['pathid' => $pathid], 'sortorder', 'competencyid, required');
        $out = [];
        foreach ($rows as $row) {
            try {
                $competency = new competency((int)$row->competencyid);
            } catch (\moodle_exception $e) {
                // The competency was deleted from its framework.
                continue;
            }
            $out[(int)$row->competencyid] = ['competency' => $competency, 'required' => (bool)$row->required];
        }
        return $out;
    }

    /**
     * Number of competencies to master, from the rule of the pathway.
     *
     * @param stdClass $path
     * @param int $total competencies in the pathway
     * @return int
     */
    public static function needed(stdClass $path, int $total): int {
        return $path->mincount > 0 ? min((int)$path->mincount, $total) : $total;
    }

    /**
     * Levels of a scale, in order.
     *
     * @param competency $competency
     * @param bool $escape false for plain text
     * @return string[] grade value (1 to n) => name
     */
    public static function scale_items(competency $competency, bool $escape = true): array {
        $scale = $competency->get_scale();
        $scale->load_items();
        $out = [];
        foreach (array_values($scale->scale_items) as $index => $name) {
            $out[$index + 1] = format_string($name, true, ['escape' => $escape]);
        }
        return $out;
    }

    /**
     * Progress of users in a pathway.
     *
     * @param stdClass $path
     * @param int[] $userids
     * @return array user id => ['items' => competency id => ['grade' => ?int, 'level' => plain text, 'proficient' => bool],
     *                'achieved' => int, 'needed' => int, 'missing' => int required competencies not mastered, 'eligible' => bool]
     */
    public static function progress(stdClass $path, array $userids): array {
        global $DB;
        $competencies = self::competencies((int)$path->id);
        $result = [];
        foreach ($userids as $userid) {
            $result[(int)$userid] = ['items' => [], 'achieved' => 0, 'needed' => self::needed($path, count($competencies)),
                'missing' => 0, 'eligible' => false];
        }
        if (!$competencies || !$userids) {
            return $result;
        }
        [$inusers, $userparams] = $DB->get_in_or_equal(array_keys($result), SQL_PARAMS_NAMED, 'u');
        [$incomps, $compparams] = $DB->get_in_or_equal(array_keys($competencies), SQL_PARAMS_NAMED, 'c');
        $ratings = [];
        $select = "userid $inusers AND competencyid $incomps";
        foreach (user_competency::get_records_select($select, $userparams + $compparams) as $uc) {
            $ratings[$uc->get('userid')][$uc->get('competencyid')] = $uc;
        }
        $scales = [];
        foreach ($competencies as $id => $info) {
            $scales[$id] = self::scale_items($info['competency'], false);
        }
        foreach ($result as $userid => &$row) {
            foreach ($competencies as $id => $info) {
                $uc = $ratings[$userid][$id] ?? null;
                $grade = $uc ? $uc->get('grade') : null;
                $proficient = $uc && $grade !== null && $uc->get('proficiency');
                $row['items'][$id] = [
                    'grade' => $grade === null ? null : (int)$grade,
                    'level' => $grade === null ? '' : ($scales[$id][(int)$grade] ?? (string)$grade),
                    'proficient' => (bool)$proficient,
                ];
                if ($proficient) {
                    $row['achieved']++;
                } else if ($info['required']) {
                    $row['missing']++;
                }
            }
            $row['eligible'] = $row['missing'] === 0 && $row['achieved'] >= $row['needed'] && $row['needed'] > 0;
        }
        return $result;
    }

    /**
     * Users of a pathway: members of its cohort, users rated on one of its competencies and holders of a certificate.
     *
     * @param stdClass $path
     * @return stdClass[] users with name fields, indexed by id, sorted by name
     */
    public static function participants(stdClass $path): array {
        global $DB;
        $ids = [];
        if ($path->cohortid) {
            $ids = $DB->get_fieldset_select('cohort_members', 'userid', 'cohortid = ?', [$path->cohortid]);
        }
        $competencyids = array_keys(self::competencies((int)$path->id));
        if ($competencyids) {
            [$in, $params] = $DB->get_in_or_equal($competencyids);
            $rated = $DB->get_fieldset_select('competency_usercomp', 'userid', "competencyid $in AND grade IS NOT NULL", $params);
            $ids = array_merge($ids, $rated);
        }
        $ids = array_merge($ids, $DB->get_fieldset_select('local_competencycert_cert', 'userid', 'pathid = ?', [$path->id]));
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($ids);
        $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        return $DB->get_records_sql(
            "SELECT u.id, u.deleted, u.suspended, $fields
               FROM {user} u
              WHERE u.id $in AND u.deleted = 0
           ORDER BY u.lastname, u.firstname, u.id",
            $params
        );
    }

    /**
     * Pathways a person follows: those of the cohorts of the person, and those open to everybody where the person was rated.
     *
     * @param int $userid
     * @return stdClass[] indexed by id
     */
    public static function for_user(int $userid): array {
        global $DB;
        return $DB->get_records_sql(
            "SELECT p.*
               FROM {local_competencycert_path} p
              WHERE (p.cohortid > 0 AND EXISTS (
                        SELECT 1 FROM {cohort_members} m WHERE m.cohortid = p.cohortid AND m.userid = :member))
                 OR (p.cohortid = 0 AND EXISTS (
                        SELECT 1
                          FROM {local_competencycert_comp} c
                          JOIN {competency_usercomp} uc ON uc.competencyid = c.competencyid
                         WHERE c.pathid = p.id AND uc.userid = :rated AND uc.grade IS NOT NULL))
           ORDER BY p.name, p.id",
            ['member' => $userid, 'rated' => $userid]
        );
    }

    /**
     * What a person can read about the ratings: date of the last one, last comment and last evidence given on the pathways.
     *
     * @param int $userid
     * @param int[] $competencyids
     * @return array competency id => ['time' => int, 'note' => string, 'url' => string]
     */
    public static function feedback(int $userid, array $competencyids): array {
        global $DB;
        $out = array_fill_keys($competencyids, ['time' => 0, 'note' => '', 'url' => '']);
        if (!$competencyids) {
            return $out;
        }
        [$in, $params] = $DB->get_in_or_equal($competencyids, SQL_PARAMS_NAMED);
        $rows = $DB->get_records_sql(
            "SELECT e.id, uc.competencyid, e.desccomponent, e.grade, e.note, e.url, e.timecreated
               FROM {competency_evidence} e
               JOIN {competency_usercomp} uc ON uc.id = e.usercompetencyid
              WHERE uc.userid = :userid AND uc.competencyid $in
           ORDER BY e.timecreated DESC, e.id DESC",
            $params + ['userid' => $userid]
        );
        foreach ($rows as $row) {
            $item = &$out[$row->competencyid];
            if (!$item['time'] && $row->grade !== null) {
                $item['time'] = (int)$row->timecreated;
            }
            if ($row->desccomponent === 'local_competencycert') {
                $item['note'] = $item['note'] !== '' ? $item['note'] : trim((string)$row->note);
                $item['url'] = $item['url'] !== '' ? $item['url'] : clean_param((string)$row->url, PARAM_URL);
            }
            unset($item);
        }
        return $out;
    }

    /**
     * Rate a person on a competency, in the competency system of Moodle. Nothing is written when nothing changes.
     *
     * @param int $userid
     * @param int $competencyid
     * @param int $grade value on the scale, 0 for not rated
     * @param string $note
     * @param string $url
     * @return bool whether something was written
     */
    public static function rate(int $userid, int $competencyid, int $grade, string $note = '', string $url = ''): bool {
        global $USER;
        $uc = user_competency::get_record(['userid' => $userid, 'competencyid' => $competencyid]);
        $changed = $grade !== ($uc ? (int)$uc->get('grade') : 0);
        if (!$changed && $note === '' && $url === '') {
            return false;
        }
        api::add_evidence(
            $userid,
            $competencyid,
            \context_user::instance($userid),
            $changed ? evidence::ACTION_OVERRIDE : evidence::ACTION_LOG,
            'evidence_assessed',
            'local_competencycert',
            fullname($USER),
            false,
            $url !== '' ? $url : null,
            $changed && $grade ? $grade : null,
            $USER->id,
            $note !== '' ? $note : null
        );
        return true;
    }

    /**
     * Rate several people. Values that do not belong to the pathway are ignored.
     *
     * @param stdClass $path
     * @param array $grades user id => [competency id => value on the scale]
     * @return int number of levels changed
     */
    public static function rate_group(stdClass $path, array $grades): int {
        global $DB;
        $max = array_map(fn($info) => count(self::scale_items($info['competency'])), self::competencies((int)$path->id));
        $users = $DB->get_records_list('user', 'id', array_map('intval', array_keys($grades)));
        $count = 0;
        foreach ($users as $userid => $user) {
            if (!self::can_assess_user($path, $user)) {
                continue;
            }
            foreach ((array)$grades[$userid] as $cid => $grade) {
                if (isset($max[$cid]) && (int)$grade >= 0 && (int)$grade <= $max[$cid]) {
                    $count += (int)self::rate((int)$userid, (int)$cid, (int)$grade);
                }
            }
        }
        return $count;
    }

    /**
     * Tracking table of a pathway as a CSV file.
     *
     * @param stdClass $path
     * @return \csv_export_writer
     */
    public static function csv(stdClass $path): \csv_export_writer {
        global $CFG, $DB;
        require_once($CFG->libdir . '/csvlib.class.php');
        $id = (int)$path->id;
        $fmt = get_string('strftimedatefullshort', 'langconfig');
        $users = self::participants($path);
        $progress = self::progress($path, array_keys($users));
        $competencies = self::competencies($id);
        $emails = $users ? $DB->get_records_list('user', 'id', array_keys($users), '', 'id, email') : [];

        $head = [get_string('fullname'), get_string('email')];
        foreach ($competencies as $info) {
            $head[] = self::plain_label($info['competency']);
        }
        foreach (['achieved', 'status', 'number', 'issued', 'expires'] as $name) {
            $head[] = get_string($name, 'local_competencycert');
        }
        $writer = new \csv_export_writer();
        $writer->set_filename('pathway-' . $id);
        $writer->add_data($head);
        $current = certificate::current_for_path($id);
        foreach ($users as $uid => $user) {
            $p = $progress[$uid];
            $state = certificate::state($p, $current[$uid] ?? null);
            $cert = $state === 'valid' || $state === 'expired' ? $current[$uid] : null;
            $row = [fullname($user), $emails[$uid]->email];
            foreach (array_keys($competencies) as $cid) {
                $row[] = $p['items'][$cid]['level'];
            }
            $row[] = $p['achieved'] . '/' . count($competencies);
            $row[] = get_string($cert ? "status_$state" : ($p['eligible'] ? 'eligible' : 'inprogress'), 'local_competencycert');
            $row[] = $cert ? $cert->number : '';
            $row[] = $cert ? userdate($cert->timeissued, $fmt) : '';
            $row[] = $cert && $cert->timeexpires ? userdate($cert->timeexpires, $fmt) : '';
            $writer->add_data($row);
        }
        return $writer;
    }

    /**
     * Can a user be assessed on this pathway?
     *
     * @param stdClass $path
     * @param stdClass $user
     * @return bool
     */
    public static function can_assess_user(stdClass $path, stdClass $user): bool {
        global $DB;
        if ($user->deleted || isguestuser($user)) {
            return false;
        }
        return !$path->cohortid || $DB->record_exists('cohort_members', ['cohortid' => $path->cohortid, 'userid' => $user->id]);
    }

    /**
     * Delete a pathway. Not possible once certificates have been issued.
     *
     * @param int $id
     * @return bool false when certificates exist
     */
    public static function delete(int $id): bool {
        global $DB;
        if ($DB->record_exists('local_competencycert_cert', ['pathid' => $id])) {
            return false;
        }
        $DB->delete_records('local_competencycert_comp', ['pathid' => $id]);
        $DB->delete_records('local_competencycert_path', ['id' => $id]);
        return true;
    }
}
