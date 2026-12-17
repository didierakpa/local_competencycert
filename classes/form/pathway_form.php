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
 * Pathway form.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\form;

use local_competencycert\local\pathway;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

/**
 * Create or edit a pathway. The competencies are chosen once the pathway exists.
 */
class pathway_form extends \moodleform {
    /**
     * Fields.
     */
    protected function definition() {
        global $DB;
        $mform = $this->_form;
        $path = $this->_customdata['path'] ?? null;

        $mform->addElement('text', 'name', get_string('name', 'local_competencycert'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', null, 'maxlength', 200, 'client');

        $mform->addElement(
            'textarea',
            'description',
            get_string('description', 'local_competencycert'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('description', PARAM_TEXT);

        $frameworks = pathway::frameworks();
        $mform->addElement('select', 'frameworkid', get_string('framework', 'local_competencycert'), $frameworks);
        $mform->addRule('frameworkid', null, 'required', null, 'client');
        $mform->setType('frameworkid', PARAM_INT);

        $cohorts = [0 => get_string('everybody', 'local_competencycert')];
        foreach ($DB->get_records('cohort', null, 'name', 'id, name') as $cohort) {
            $cohorts[$cohort->id] = format_string($cohort->name);
        }
        $mform->addElement('select', 'cohortid', get_string('cohort', 'local_competencycert'), $cohorts);
        $mform->addHelpButton('cohortid', 'cohort', 'local_competencycert');
        $mform->setType('cohortid', PARAM_INT);

        $mform->addElement('text', 'mincount', get_string('mincount', 'local_competencycert'), ['size' => 4]);
        $mform->setType('mincount', PARAM_INT);
        $mform->setDefault('mincount', 0);
        $mform->addHelpButton('mincount', 'mincount', 'local_competencycert');

        $mform->addElement('text', 'validity', get_string('validity', 'local_competencycert'), ['size' => 4]);
        $mform->setType('validity', PARAM_INT);
        $mform->setDefault('validity', 0);
        $mform->addHelpButton('validity', 'validity', 'local_competencycert');

        $mform->addElement('header', 'certheader', get_string('certificate', 'local_competencycert'));
        $mform->setExpanded('certheader', false);
        $mform->addElement('text', 'certtitle', get_string('certtitle', 'local_competencycert'), ['size' => 60]);
        $mform->setType('certtitle', PARAM_TEXT);
        $mform->addElement('textarea', 'certtext', get_string('certtext', 'local_competencycert'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('certtext', PARAM_TEXT);
        $mform->addHelpButton('certtext', 'certtext', 'local_competencycert');
        $mform->addElement('advcheckbox', 'showlist', get_string('showlist', 'local_competencycert'));
        $mform->setDefault('showlist', 1);
        if ($path) {
            $mform->addElement('static', 'previewlink', '', \html_writer::link(
                new \moodle_url('/local/competencycert/certificate.php', ['preview' => $path->id]),
                get_string('previewcert', 'local_competencycert'),
                ['target' => '_blank']
            ));
        }

        if ($path) {
            $mform->hardFreeze('frameworkid');
            $mform->addElement('header', 'competenciesheader', get_string('competencies', 'local_competencycert'));
            $mform->addElement('static', 'competencieshelp', '', get_string('competencies_help', 'local_competencycert'));
            $options = [
                pathway::NONE => get_string('level_none', 'local_competencycert'),
                pathway::OPTIONAL => get_string('level_optional', 'local_competencycert'),
                pathway::REQUIRED => get_string('level_required', 'local_competencycert'),
            ];
            $current = [];
            foreach (pathway::competencies((int)$path->id) as $id => $info) {
                $current[$id] = $info['required'] ? pathway::REQUIRED : pathway::OPTIONAL;
            }
            foreach (pathway::framework_competencies((int)$path->frameworkid) as $id => $competency) {
                $label = str_repeat('— ', pathway::depth($competency)) . pathway::label($competency);
                $mform->addElement('select', 'level_' . $id, $label, $options);
                $mform->setType('level_' . $id, PARAM_INT);
                $mform->setDefault('level_' . $id, $current[$id] ?? pathway::NONE);
            }
        }
        $this->add_action_buttons(true, get_string('save', 'local_competencycert'));
    }

    /**
     * Checks.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ((int)$data['mincount'] < 0) {
            $errors['mincount'] = get_string('err_negative', 'local_competencycert');
        }
        if ((int)$data['validity'] < 0) {
            $errors['validity'] = get_string('err_negative', 'local_competencycert');
        }
        return $errors;
    }
}
