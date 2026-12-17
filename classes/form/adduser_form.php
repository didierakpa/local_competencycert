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
 * Form to pick a person.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

/**
 * Choose a person to assess who is not listed yet.
 */
class adduser_form extends \moodleform {
    /**
     * Fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('autocomplete', 'userid', get_string('assessperson', 'local_competencycert'), [], [
            'multiple' => false,
            'ajax' => 'core_user/form_user_selector',
            'valuehtmlcallback' => function ($userid) {
                global $OUTPUT;
                $user = \core_user::get_user($userid, '*', MUST_EXIST);
                return $OUTPUT->render_from_template('core_user/form_user_selector_suggestion', [
                    'id' => $user->id,
                    'fullname' => fullname($user),
                    'extrafields' => [],
                ]);
            },
        ]);
        $mform->addRule('userid', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('assess', 'local_competencycert'));
    }
}
