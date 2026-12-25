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

$id = required_param('id', PARAM_INT);
$show = optional_param('show', 'all', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 100;
$path = pathway::get($id);
$self = new moodle_url('/local/competencycert/track.php', ['id' => $id]);
$view = new moodle_url($self, $show === 'all' ? [] : ['show' => $show]);
$here = new moodle_url($view, $page ? ['page' => $page] : []);
$PAGE->set_context($context);
$PAGE->set_url($here);

// Actions. The levels changed in the table are saved first, whatever the button.
if (data_submitted() && optional_param('grid', 0, PARAM_BOOL)) {
    require_sesskey();
    \core_competency\api::require_enabled();
    core_php_time_limit::raise();
    $messages = [];
    $grades = [];
    foreach (optional_param_array('grade', [], PARAM_INT) as $key => $value) {
        // The key is the user id and the competency id.
        [$uid, $cid] = array_map('intval', explode('_', $key . '_'));
        $grades[$uid][$cid] = $value;
    }
    if ($saved = pathway::rate_group($path, $grades)) {
        $messages[] = get_string('levelssaved', 'local_competencycert', $saved);
    }
    if ($canmanage) {
        if (optional_param('issueall', 0, PARAM_BOOL)) {
            $issued = count(certificate::issue_ready($path, (int)$USER->id));
            $messages[] = get_string('issuedcount', 'local_competencycert', $issued);
        } else if ($uid = optional_param('issue', 0, PARAM_INT)) {
            $cert = certificate::issue($path, $uid, (int)$USER->id);
            $messages[] = get_string('issuedok', 'local_competencycert', $cert->number);
        } else if ($uid = optional_param('renew', 0, PARAM_INT)) {
            $cert = certificate::renew($path, $uid, (int)$USER->id);
            $messages[] = get_string('issuedok', 'local_competencycert', $cert->number);
        }
    }
    redirect($here, implode(' ', $messages));
}
if (optional_param('action', '', PARAM_ALPHA) === 'revoke' && $canmanage) {
    require_sesskey();
    certificate::revoke(required_param('certid', PARAM_INT), optional_param('reason', '', PARAM_TEXT));
    redirect($here, get_string('revokedok', 'local_competencycert'));
}

// CSV export.
if (optional_param('download', 0, PARAM_BOOL)) {
    pathway::csv($path)->download_file();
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

$users = pathway::participants($path);
$progress = pathway::progress($path, array_keys($users));
$competencies = pathway::competencies($id);
$count = count($competencies);
$needed = pathway::needed($path, $count);
$current = certificate::current_for_path($id);
$members = $path->cohortid
    ? array_flip($DB->get_fieldset_select('cohort_members', 'userid', 'cohortid = ?', [$path->cohortid]))
    : $users;

// Who is ready, whose certificate ends soon.
$ready = [];
$expiring = [];
foreach ($users as $uid => $user) {
    if (certificate::state($progress[$uid], $current[$uid] ?? null) === 'ready') {
        $ready[$uid] = $user;
    }
    if (certificate::expiring($current[$uid] ?? null)) {
        $expiring[$uid] = $user;
    }
}
uksort($expiring, fn($a, $b) => $current[$a]->timeexpires <=> $current[$b]->timeexpires ?: $a <=> $b);
$lists = ['all' => $users, 'ready' => $ready];
if ($path->validity || $expiring) {
    $lists['expiring'] = $expiring;
}
if (!isset($lists[$show])) {
    $show = 'all';
}
$shown = array_slice($lists[$show], $page * $perpage, $perpage, true);

// Buttons of the table all belong to one form, so that no change is lost.
$gridbutton = function (string $name, int $value, string $label, string $class, array $attributes = []): string {
    return html_writer::tag('button', $label, $attributes + [
        'type' => 'submit', 'form' => 'cc-grid', 'name' => $name, 'value' => $value, 'class' => $class,
    ]);
};
$assessurl = fn(int $uid) => new moodle_url('/local/competencycert/assess.php', ['id' => $id, 'userid' => $uid]);
$pdflink = fn(stdClass $cert) => html_writer::link(
    new moodle_url('/local/competencycert/certificate.php', ['id' => $cert->id]),
    get_string('downloadpdf', 'local_competencycert')
);
$fmt = get_string('strftimedatefullshort', 'langconfig');

echo $OUTPUT->header();
echo html_writer::start_div('d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3');
echo html_writer::start_div();
echo $OUTPUT->heading(format_string($path->name), 3);
if (trim((string)$path->description) !== '') {
    echo html_writer::tag('p', s($path->description), ['class' => 'mb-1']);
}
echo html_writer::tag('p', get_string(
    'rule_summary',
    'local_competencycert',
    (object)['needed' => $needed, 'total' => $count]
) . ($path->validity ? ' ' . get_string('validity_summary', 'local_competencycert', $path->validity) : ''), ['class' => 'mb-0']);
echo html_writer::end_div();
echo html_writer::link(
    new moodle_url($self, ['download' => 1]),
    get_string('exportcsv', 'local_competencycert'),
    ['class' => 'btn btn-secondary']
);
echo html_writer::end_div();

// Filters and buttons.
$tabs = '';
foreach ($lists as $name => $list) {
    $tabs .= html_writer::link(
        new moodle_url($self, $name === 'all' ? [] : ['show' => $name]),
        get_string('filter_' . $name, 'local_competencycert', count($list)),
        ['class' => 'btn btn-outline-secondary' . ($name === $show ? ' active' : '')]
            + ($name === $show ? ['aria-current' => 'true'] : [])
    );
}
echo html_writer::start_div('d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3');
echo html_writer::div($tabs, 'd-flex flex-wrap gap-2', [
    'role' => 'group', 'aria-label' => get_string('filter', 'local_competencycert'),
]);
echo html_writer::start_tag('form', ['id' => 'cc-grid', 'method' => 'post', 'action' => $here->out(false),
    'class' => 'd-flex flex-wrap align-items-center gap-2']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'grid', 'value' => 1]);
if ($show !== 'expiring') {
    echo html_writer::span(
        html_writer::span(get_string('unsaved', 'local_competencycert'), 'd-none', ['data-cc' => 'unsaved']),
        'text-muted small',
        ['role' => 'status']
    );
    echo $gridbutton('save', 1, get_string('save', 'local_competencycert'), 'btn btn-secondary', [
        'data-cc' => 'save', 'disabled' => 'disabled',
    ]);
    if ($canmanage) {
        $label = get_string('issueall', 'local_competencycert')
            . ' (' . html_writer::span(count($ready), '', ['data-cc' => 'ready']) . ')';
        echo $gridbutton('issueall', 1, $label, 'btn btn-primary', ['data-cc' => 'issueall']
            + ($ready ? [] : ['disabled' => 'disabled']));
    }
}
echo html_writer::end_tag('form');
echo html_writer::end_div();

$table = new html_table();
if ($show === 'expiring') {
    $table->attributes['class'] = 'generaltable w-100';
    $table->head = [get_string('fullname'), get_string('certificate', 'local_competencycert'),
        get_string('expires', 'local_competencycert'), get_string('due', 'local_competencycert'), get_string('actions')];
    foreach ($shown as $uid => $user) {
        $cert = $current[$uid];
        $delay = $cert->timeexpires - time();
        $length = format_time(abs($delay) < DAYSECS ? abs($delay) : intdiv(abs($delay), DAYSECS) * DAYSECS);
        $due = html_writer::span(
            get_string($delay < 0 ? 'dueago' : 'duein', 'local_competencycert', $length),
            $delay < 0 ? 'fw-bold text-danger' : ''
        );
        $actions = [];
        if ($canmanage && $progress[$uid]['eligible']) {
            $actions[] = $gridbutton('renew', $uid, get_string('renew', 'local_competencycert'), 'btn btn-primary btn-sm', [
                'aria-label' => get_string('renewfor', 'local_competencycert', fullname($user)),
            ]);
        }
        if (isset($members[$uid])) {
            $actions[] = html_writer::link($assessurl($uid), get_string('reassess', 'local_competencycert'));
        }
        $actions[] = $pdflink($cert);
        $table->data[] = [
            fullname($user), s($cert->number), userdate($cert->timeexpires, $fmt), $due,
            html_writer::div(implode('', $actions), 'd-flex flex-wrap align-items-center gap-3'),
        ];
    }
} else {
    $table->attributes['class'] = 'generaltable table-sm w-100';
    $table->attributes['data-needed'] = $needed;
    $head = [get_string('fullname')];
    $scales = [];
    foreach ($competencies as $cid => $info) {
        $head[] = pathway::label($info['competency']) . ($info['required'] ? ' *' : '');
        $scales[$cid] = [0 => ['name' => get_string('notrated', 'local_competencycert'), 'ok' => false]];
        foreach (pathway::scale_items($info['competency']) as $value => $name) {
            $scales[$cid][$value] = [
                'name' => $name, 'ok' => (bool)$info['competency']->get_proficiency_of_grade($value),
            ];
        }
    }
    $head[] = get_string('achieved', 'local_competencycert');
    $head[] = get_string('status', 'local_competencycert');
    $table->head = $head;
    foreach ($shown as $uid => $user) {
        $p = $progress[$uid];
        $cert = $current[$uid] ?? null;
        $state = certificate::state($p, $cert);
        $member = isset($members[$uid]);
        $name = fullname($user);
        $cells = [html_writer::div($name, 'text-nowrap') . ($member ? html_writer::div(
            html_writer::link($assessurl($uid), get_string('comments', 'local_competencycert')),
            'small'
        ) : '')];
        foreach ($competencies as $cid => $info) {
            $item = $p['items'][$cid];
            if (!$member) {
                $cells[] = $item['level'] === '' ? '—' : html_writer::span(
                    s($item['level']),
                    $item['proficient'] ? 'badge bg-success text-white' : 'badge bg-secondary text-dark'
                );
                continue;
            }
            $options = '';
            foreach ($scales[$cid] as $value => $level) {
                $options .= html_writer::tag('option', $level['name'], ['value' => $value]
                    + ($level['ok'] ? ['data-ok' => 1] : [])
                    + ($value === (int)$item['grade'] ? ['selected' => 'selected'] : []));
            }
            // The script names the lists that change: only those are sent.
            $cells[] = html_writer::tag('select', $options, [
                'form' => 'cc-grid',
                'class' => 'form-select form-select-sm' . ($item['proficient'] ? ' border-success bg-success-subtle' : ''),
                'autocomplete' => 'off',
                'data-name' => "grade[{$uid}_{$cid}]",
                'data-value' => (int)$item['grade'],
                'data-required' => (int)$info['required'],
                'aria-label' => get_string('levelfor', 'local_competencycert', (object)[
                    'competency' => pathway::plain_label($info['competency']), 'name' => $name,
                ]),
            ]);
        }
        $cells[] = html_writer::span($p['achieved'], '', ['data-cc' => 'achieved']) . '/' . $count;

        if ($state === 'valid') {
            $status = html_writer::div(
                get_string('status_valid', 'local_competencycert') . ' — ' . s($cert->number),
                'text-nowrap'
            ) . html_writer::div($pdflink($cert));
            if ($canmanage) {
                $form = html_writer::input_hidden_params($here)
                    . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()])
                    . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'revoke'])
                    . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'certid', 'value' => $cert->id])
                    . html_writer::empty_tag('input', ['type' => 'text', 'name' => 'reason', 'required' => 'required',
                        'size' => 12, 'class' => 'form-control form-control-sm w-auto',
                        'placeholder' => get_string('revokereason', 'local_competencycert'),
                        'aria-label' => get_string('revokereason', 'local_competencycert')])
                    . html_writer::tag('button', get_string('revoke', 'local_competencycert'), [
                        'type' => 'submit', 'class' => 'btn btn-link btn-sm p-0']);
                $form = html_writer::tag('form', $form, ['method' => 'post', 'action' => $self->out_omit_querystring(),
                    'class' => 'd-flex align-items-center gap-2 mt-1']);
                $status .= html_writer::tag(
                    'details',
                    html_writer::tag('summary', get_string('revoke', 'local_competencycert'), ['class' => 'small']) . $form
                );
            }
        } else {
            // Both situations are in the page; the script shows the one that matches the levels chosen.
            $last = $cert ? ' (' . get_string('status_' . certificate::status($cert), 'local_competencycert') . ' — '
                . s($cert->number) . ')' : '';
            $expired = $cert && certificate::status($cert) === 'expired';
            $button = $canmanage ? $gridbutton(
                $expired ? 'renew' : 'issue',
                $uid,
                get_string($expired ? 'renew' : 'issueone', 'local_competencycert'),
                'btn btn-outline-primary btn-sm',
                ['aria-label' => get_string($expired ? 'renewfor' : 'issuefor', 'local_competencycert', $name)]
            ) : '';
            $status = html_writer::div(
                html_writer::span(get_string('eligible', 'local_competencycert'), 'fw-bold') . $last
                    . ($button ? html_writer::div($button, 'mt-1') : ''),
                $p['eligible'] ? '' : 'd-none',
                ['data-cc' => 'eligible']
            ) . html_writer::div(
                get_string('inprogress', 'local_competencycert') . $last,
                $p['eligible'] ? 'd-none' : '',
                ['data-cc' => 'inprogress']
            );
        }
        $cells[] = $status;
        $row = new html_table_row($cells);
        $row->attributes['data-group'] = $cert ? 0 : 1;
        $table->data[] = $row;
    }
}
$empty = ['ready' => 'nobodyready', 'expiring' => 'nobodyexpiring'];
if (!$shown && isset($empty[$show])) {
    echo html_writer::tag('p', get_string($empty[$show], 'local_competencycert'));
} else {
    echo html_writer::div(html_writer::table($table), 'table-responsive', ['id' => 'cc-levels']);
}
echo $OUTPUT->paging_bar(count($lists[$show]), $page, $perpage, $view);
if ($show === 'expiring') {
    echo html_writer::tag('p', get_string('renew_legend', 'local_competencycert'), ['class' => 'text-muted small']);
} else {
    if ($competencies) {
        echo html_writer::tag('p', get_string('requiredlegend', 'local_competencycert'), ['class' => 'text-muted small']);
        $PAGE->requires->js_call_amd('local_competencycert/grid', 'init');
    }
    $adduser->display();
}
echo $OUTPUT->footer();
