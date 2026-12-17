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
 * Tracking of a pathway: progress, issue, revoke, export.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_competencycert\local\certificate;
use local_competencycert\local\pathway;

require_login();
$context = context_system::instance();
require_capability('local/competencycert:assess', $context);
$canmanage = has_capability('local/competencycert:manage', $context);

/**
 * A small POST form with hidden fields and one button.
 *
 * @param moodle_url $url
 * @param array $hidden name => value
 * @param string $button html of the control(s) before the submit button
 * @param string $label
 * @param string $class
 * @return string
 */
function local_competencycert_postform(moodle_url $url, array $hidden, string $button, string $label, string $class): string {
    $html = html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    foreach ($hidden as $name => $value) {
        $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    $html .= $button . html_writer::tag('button', $label, ['type' => 'submit', 'class' => $class]);
    return html_writer::tag('form', $html, ['method' => 'post', 'action' => $url->out(false), 'class' => 'd-inline']);
}

$id = required_param('id', PARAM_INT);
$path = pathway::get($id);
$self = new moodle_url('/local/competencycert/track.php', ['id' => $id]);
$fmt = get_string('strftimedatefullshort', 'langconfig');
$PAGE->set_context($context);
$PAGE->set_url($self);

// Actions.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action && $canmanage) {
    require_sesskey();
    if ($action === 'issue') {
        $cert = certificate::issue($path, required_param('userid', PARAM_INT), (int)$USER->id);
        redirect($self, get_string('issuedok', 'local_competencycert', $cert->number));
    }
    if ($action === 'revoke') {
        certificate::revoke(required_param('certid', PARAM_INT), optional_param('reason', '', PARAM_TEXT));
        redirect($self, get_string('revokedok', 'local_competencycert'));
    }
}

$users = pathway::participants($path);
$progress = pathway::progress($path, array_keys($users));
$competencies = pathway::competencies($id);
$count = count($competencies);
$certs = [];
foreach (certificate::for_path($id) as $cert) {
    $certs[$cert->userid][] = $cert;
}

// CSV export.
if (optional_param('download', 0, PARAM_BOOL)) {
    $head = [get_string('fullname'), get_string('email')];
    foreach ($competencies as $info) {
        $head[] = pathway::label($info['competency']);
    }
    $head = array_merge($head, [get_string('achieved', 'local_competencycert'), get_string('status', 'local_competencycert'),
        get_string('number', 'local_competencycert'), get_string('issued', 'local_competencycert'),
        get_string('expires', 'local_competencycert')]);
    $writer = new csv_export_writer();
    $writer->set_filename('pathway-' . $id);
    $writer->add_data($head);
    foreach ($users as $uid => $user) {
        $p = $progress[$uid];
        $row = [fullname($user), core_user::get_user($uid)->email];
        foreach ($competencies as $cid => $info) {
            $row[] = $p['items'][$cid]['level'];
        }
        $cert = certificate::active($id, $uid);
        $row[] = $p['achieved'] . '/' . $count;
        $row[] = $cert ? get_string('status_valid', 'local_competencycert') :
            ($p['eligible'] ? get_string('eligible', 'local_competencycert') : get_string('inprogress', 'local_competencycert'));
        $row[] = $cert ? $cert->number : '';
        $row[] = $cert ? userdate($cert->timeissued, $fmt) : '';
        $row[] = $cert && $cert->timeexpires ? userdate($cert->timeexpires, $fmt) : '';
        $writer->add_data($row);
    }
    $writer->download_file();
    die;
}

$PAGE->set_title(format_string($path->name));
$PAGE->set_heading(get_string('pluginname', 'local_competencycert'));

$adduser = new \local_competencycert\form\adduser_form(
    new moodle_url('/local/competencycert/track.php', ['id' => $id]),
    ['id' => $id]
);
if ($data = $adduser->get_data()) {
    redirect(new moodle_url('/local/competencycert/assess.php', ['id' => $id, 'userid' => $data->userid]));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($path->name), 3);
if (trim((string)$path->description) !== '') {
    echo html_writer::tag('p', s($path->description));
}
echo html_writer::tag('p', get_string(
    'rule_summary',
    'local_competencycert',
    (object)['needed' => pathway::needed($path, $count), 'total' => $count]
)
    . ($path->validity ? ' ' . get_string('validity_summary', 'local_competencycert', $path->validity) : ''));
echo html_writer::div($OUTPUT->single_button(
    new moodle_url($self, ['download' => 1]),
    get_string('exportcsv', 'local_competencycert'),
    'get'
), 'mb-3');

$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$head = [get_string('fullname')];
foreach ($competencies as $info) {
    $head[] = pathway::label($info['competency']) . ($info['required'] ? ' *' : '');
}
$head[] = get_string('achieved', 'local_competencycert');
$head[] = get_string('status', 'local_competencycert');
$head[] = '';
$table->head = $head;
foreach ($users as $uid => $user) {
    $p = $progress[$uid];
    $row = [fullname($user)];
    foreach ($competencies as $cid => $info) {
        $item = $p['items'][$cid];
        $row[] = $item['level'] === '' ? '—' : html_writer::span(
            s($item['level']),
            $item['proficient'] ? 'badge bg-success text-white' : 'badge bg-secondary text-white'
        );
    }
    $row[] = $p['achieved'] . '/' . $count;
    $active = certificate::active($id, $uid);
    $actions = [html_writer::link(
        new moodle_url('/local/competencycert/assess.php', ['id' => $id, 'userid' => $uid]),
        get_string('assess', 'local_competencycert')
    )];
    $forms = [];
    if ($active) {
        $status = get_string('status_valid', 'local_competencycert') . ' — ' . s($active->number);
        $actions[] = html_writer::link(
            new moodle_url('/local/competencycert/certificate.php', ['id' => $active->id]),
            get_string('downloadpdf', 'local_competencycert')
        );
        if ($canmanage) {
            $reason = html_writer::empty_tag('input', ['type' => 'text', 'name' => 'reason', 'required' => 'required',
                'size' => 14, 'placeholder' => get_string('revokereason', 'local_competencycert')]);
            $forms[] = local_competencycert_postform(
                $self,
                ['action' => 'revoke', 'certid' => $active->id],
                $reason,
                get_string('revoke', 'local_competencycert'),
                'btn btn-link p-0 ms-2'
            );
        }
    } else if ($p['eligible']) {
        $status = get_string('eligible', 'local_competencycert');
        if ($canmanage) {
            $forms[] = local_competencycert_postform(
                $self,
                ['action' => 'issue', 'userid' => $uid],
                '',
                get_string('issue', 'local_competencycert'),
                'btn btn-primary btn-sm'
            );
        }
    } else {
        $status = get_string('inprogress', 'local_competencycert');
        if (!empty($certs[$uid])) {
            $last = reset($certs[$uid]);
            $status .= ' (' . get_string('status_' . certificate::status($last), 'local_competencycert') . ' — '
                . s($last->number) . ')';
        }
    }
    $row[] = $status;
    $cell = implode(' | ', $actions);
    foreach ($forms as $form) {
        $cell .= html_writer::div($form, 'mt-1');
    }
    $row[] = $cell;
    $table->data[] = $row;
}
echo html_writer::table($table);
if ($competencies) {
    echo html_writer::tag('p', get_string('requiredlegend', 'local_competencycert'), ['class' => 'text-muted small']);
}
$adduser->display();
echo $OUTPUT->footer();
