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
 * Rate a person on the competencies of a pathway.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use core_competency\api;
use core_competency\evidence;
use core_competency\user_competency;
use local_competencycert\local\pathway;

require_login();
$context = context_system::instance();
require_capability('local/competencycert:assess', $context);
api::require_enabled();

$id = required_param('id', PARAM_INT);
$userid = required_param('userid', PARAM_INT);
$path = pathway::get($id);
$user = core_user::get_user($userid, '*', MUST_EXIST);
if (!pathway::can_assess_user($path, $user)) {
    throw new moodle_exception('cannotassess', 'local_competencycert');
}

$back = new moodle_url('/local/competencycert/track.php', ['id' => $id]);
$PAGE->set_url('/local/competencycert/assess.php', ['id' => $id, 'userid' => $userid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('assess', 'local_competencycert'));
$PAGE->set_heading(get_string('pluginname', 'local_competencycert'));

$form = new \local_competencycert\form\assess_form($PAGE->url, ['path' => $path, 'user' => $user]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $usercontext = context_user::instance($userid);
    $fs = get_file_storage();
    $changed = 0;
    foreach (pathway::competencies($id) as $cid => $info) {
        $uc = user_competency::get_record(['userid' => $userid, 'competencyid' => $cid]);
        $old = $uc && $uc->get('grade') !== null ? (int)$uc->get('grade') : 0;
        $new = (int)$data->{'grade_' . $cid};
        $note = trim((string)$data->{'note_' . $cid});
        $url = trim((string)$data->{'url_' . $cid});
        $hasfile = !empty($data->{'file_' . $cid}) && count($fs->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $data->{'file_' . $cid},
            'id',
            false
        )) > 0;
        if ($new === $old && $note === '' && $url === '' && !$hasfile) {
            continue;
        }
        if ($hasfile) {
            // The file is kept with the person assessed; the evidence links to it and the link, if any, goes in the comment.
            $itemid = (int)$DB->get_field_sql("SELECT COALESCE(MAX(itemid), 0) + 1 FROM {files}
                WHERE component = 'local_competencycert' AND filearea = 'evidence'");
            file_save_draft_area_files(
                $data->{'file_' . $cid},
                $usercontext->id,
                'local_competencycert',
                'evidence',
                $itemid,
                ['subdirs' => 0, 'maxfiles' => 1]
            );
            $stored = $fs->get_area_files($usercontext->id, 'local_competencycert', 'evidence', $itemid, 'id', false);
            $file = reset($stored);
            if ($url !== '') {
                $note = trim($note . ' ' . $url);
            }
            $url = moodle_url::make_pluginfile_url(
                $usercontext->id,
                'local_competencycert',
                'evidence',
                $itemid,
                $file->get_filepath(),
                $file->get_filename()
            )->out(false);
        }
        $action = $new !== $old ? evidence::ACTION_OVERRIDE : evidence::ACTION_LOG;
        api::add_evidence(
            $userid,
            $cid,
            $usercontext,
            $action,
            'evidence_assessed',
            'local_competencycert',
            fullname($USER),
            false,
            $url !== '' ? $url : null,
            $new !== $old ? ($new ?: null) : null,
            $USER->id,
            $note !== '' ? $note : null
        );
        $changed++;
    }
    redirect($back, get_string('assessed', 'local_competencycert', $changed));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(fullname($user) . ' — ' . format_string($path->name), 3);
$form->display();
echo $OUTPUT->footer();
