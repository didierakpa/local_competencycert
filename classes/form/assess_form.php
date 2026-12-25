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
 * Assessment form.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\form;

use core_competency\user_competency;
use local_competencycert\local\pathway;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

/**
 * Rate a person on every competency of a pathway. Only what changes is saved.
 */
class assess_form extends \moodleform {
    /**
     * Fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $path = $this->_customdata['path'];
        $user = $this->_customdata['user'];
        $mform->addElement('hidden', 'id', $path->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'userid', $user->id);
        $mform->setType('userid', PARAM_INT);

        $visible = get_config('local_competencycert', 'learnerview') ? get_string('commentvisible', 'local_competencycert') : '';
        foreach (pathway::competencies((int)$path->id) as $id => $info) {
            $competency = $info['competency'];
            $uc = user_competency::get_record(['userid' => $user->id, 'competencyid' => $id]);
            $grade = $uc ? $uc->get('grade') : null;
            $items = [0 => get_string('notrated', 'local_competencycert')] + pathway::scale_items($competency);

            $title = pathway::label($competency);
            if ($info['required']) {
                $title .= ' — ' . get_string('required', 'local_competencycert');
            }
            $mform->addElement('header', 'h' . $id, $title);
            $mform->setExpanded('h' . $id, true);
            $mform->addElement('select', 'grade_' . $id, get_string('level', 'local_competencycert'), $items);
            $mform->setType('grade_' . $id, PARAM_INT);
            $mform->setDefault('grade_' . $id, $grade === null ? 0 : (int)$grade);
            $mform->addElement('text', 'note_' . $id, get_string('comment', 'local_competencycert'), ['size' => 70]);
            $mform->setType('note_' . $id, PARAM_TEXT);
            if ($visible) {
                $mform->addElement('static', 'visible_' . $id, '', \html_writer::span($visible, 'text-muted small'));
            }
            $mform->addElement('filemanager', 'file_' . $id, get_string('evidencefile', 'local_competencycert'), null, [
                'subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => get_user_max_upload_file_size(\context_system::instance()),
                'accepted_types' => '*']);
            $mform->addElement('text', 'url_' . $id, get_string('evidenceurl', 'local_competencycert'), ['size' => 70]);
            $mform->setType('url_' . $id, PARAM_URL);
        }
        $this->add_action_buttons(true, get_string('save', 'local_competencycert'));
    }
}
