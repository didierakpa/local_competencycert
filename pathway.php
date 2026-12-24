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
 * Create or edit a pathway.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_competencycert\local\pathway;

require_login();
$context = context_system::instance();
require_capability('local/competencycert:manage', $context);

$id = optional_param('id', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_BOOL);
$path = $id ? pathway::get($id) : null;
$self = new moodle_url('/local/competencycert/pathway.php', $id ? ['id' => $id] : []);
$home = new moodle_url('/local/competencycert/index.php');

$PAGE->set_url($self);
$PAGE->set_context($context);
$title = get_string($path ? 'editpathway' : 'addpathway', 'local_competencycert');
$PAGE->set_title($title);
$PAGE->set_heading(get_string('pluginname', 'local_competencycert'));

if ($path && $delete) {
    require_sesskey();
    if (!pathway::delete($id)) {
        redirect($self, get_string('cannotdelete', 'local_competencycert'), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect($home, get_string('pathwaydeleted', 'local_competencycert'));
}

$form = new \local_competencycert\form\pathway_form($self, ['path' => $path]);
if ($path) {
    $form->set_data($path);
}
if ($form->is_cancelled()) {
    redirect($home);
}
if ($data = $form->get_data()) {
    $data->id = $id;
    $savedid = pathway::save($data);
    if ($path) {
        $levels = [];
        foreach ((array)$data as $key => $value) {
            if (strpos($key, 'level_') === 0) {
                $levels[(int)substr($key, 6)] = (int)$value;
            }
        }
        pathway::set_competencies(pathway::get($savedid), $levels);
        redirect($home, get_string('saved', 'local_competencycert'));
    }
    // New pathway: choose its competencies right away.
    redirect(new moodle_url('/local/competencycert/pathway.php', ['id' => $savedid]));
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if (!pathway::frameworks()) {
    echo $OUTPUT->notification(get_string('noframeworks', 'local_competencycert'), 'warning');
    echo $OUTPUT->single_button(new moodle_url(
        '/admin/tool/lp/competencyframeworks.php',
        ['pagecontextid' => $context->id]
    ), get_string('manageframeworks', 'local_competencycert'), 'get');
} else {
    $form->display();
    if ($path) {
        echo $OUTPUT->single_button(
            new moodle_url($self, ['delete' => 1, 'sesskey' => sesskey()]),
            get_string('deletepathway', 'local_competencycert'),
            'post',
            ['class' => 'mt-3']
        );
    }
}
echo $OUTPUT->footer();
