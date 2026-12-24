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
 * Entry page: pathways and my certificates.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
$canmanage = has_capability('local/competencycert:manage', $context);
$canassess = has_capability('local/competencycert:assess', $context);

$PAGE->set_url('/local/competencycert/index.php');
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_competencycert'));
$PAGE->set_heading(get_string('pluginname', 'local_competencycert'));

echo $OUTPUT->header();

if (!\core_competency\api::is_enabled()) {
    echo $OUTPUT->notification(get_string('competenciesdisabled', 'local_competencycert'), 'warning');
}

if ($canmanage || $canassess) {
    echo $OUTPUT->heading(get_string('pathways', 'local_competencycert'), 3);
    $paths = \local_competencycert\local\pathway::all();
    if (!$paths) {
        echo $OUTPUT->notification(get_string('nopathways', 'local_competencycert'), 'info');
    } else {
        $table = new html_table();
        $table->attributes['class'] = 'generaltable';
        $table->head = [get_string('name', 'local_competencycert'), get_string('framework', 'local_competencycert'),
            get_string('rule', 'local_competencycert'), get_string('certificates', 'local_competencycert'), ''];
        $frameworks = \local_competencycert\local\pathway::frameworks();
        foreach ($paths as $path) {
            $count = count(\local_competencycert\local\pathway::competencies((int)$path->id));
            $actions = [html_writer::link(
                new moodle_url('/local/competencycert/track.php', ['id' => $path->id]),
                get_string('tracking', 'local_competencycert')
            )];
            if ($canmanage) {
                $actions[] = html_writer::link(
                    new moodle_url('/local/competencycert/pathway.php', ['id' => $path->id]),
                    get_string('edit')
                );
            }
            $table->data[] = [
                format_string($path->name),
                $frameworks[$path->frameworkid] ?? '',
                get_string('rule_summary', 'local_competencycert', (object)[
                    'needed' => \local_competencycert\local\pathway::needed($path, $count), 'total' => $count]),
                count(\local_competencycert\local\certificate::for_path((int)$path->id)),
                implode(' | ', $actions),
            ];
        }
        echo html_writer::table($table);
    }
    if ($canmanage) {
        echo $OUTPUT->single_button(
            new moodle_url('/local/competencycert/pathway.php'),
            get_string('addpathway', 'local_competencycert'),
            'get'
        );
    }
}

echo $OUTPUT->heading(get_string('mycertificates', 'local_competencycert'), 3, 'mt-4');
$mine = \local_competencycert\local\certificate::for_user((int)$USER->id);
if (!$mine) {
    echo html_writer::tag('p', get_string('nocertificates', 'local_competencycert'));
} else {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [get_string('pathway', 'local_competencycert'), get_string('number', 'local_competencycert'),
        get_string('issued', 'local_competencycert'), get_string('status', 'local_competencycert'), ''];
    $paths = \local_competencycert\local\pathway::all();
    foreach ($mine as $cert) {
        $state = \local_competencycert\local\certificate::status($cert);
        $table->data[] = [
            format_string($paths[$cert->pathid]->name ?? json_decode($cert->snapshot)->pathway ?? ''),
            s($cert->number),
            userdate($cert->timeissued, get_string('strftimedatefullshort', 'langconfig')),
            get_string('status_' . $state, 'local_competencycert'),
            $state === 'revoked' ? '' : html_writer::link(
                new moodle_url('/local/competencycert/certificate.php', ['id' => $cert->id]),
                get_string('downloadpdf', 'local_competencycert')
            ),
        ];
    }
    echo html_writer::table($table);
}
echo $OUTPUT->footer();
