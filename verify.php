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
 * Public page to verify a certificate from its code.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

// This page is public on purpose: anybody holding a certificate code can check it.
// phpcs:disable moodle.Files.RequireLogin.Missing

use local_competencycert\local\certificate;

$code = optional_param('code', '', PARAM_TEXT);
$context = context_system::instance();
$PAGE->set_url('/local/competencycert/verify.php');
$PAGE->set_context($context);
$PAGE->set_pagelayout('base');
$PAGE->set_title(get_string('verifytitle', 'local_competencycert'));
$PAGE->set_heading(get_string('verifytitle', 'local_competencycert'));

echo $OUTPUT->header();
echo html_writer::tag(
    'form',
    html_writer::tag('label', get_string('code', 'local_competencycert'), ['for' => 'cc-code', 'class' => 'me-2'])
    . html_writer::empty_tag('input', ['type' => 'text', 'name' => 'code', 'id' => 'cc-code', 'size' => 18,
        'value' => s($code), 'class' => 'form-control d-inline-block w-auto me-2', 'placeholder' => 'XXXX-XXXX-XXXX'])
    . html_writer::tag('button', get_string('verify', 'local_competencycert'), ['type' => 'submit', 'class' => 'btn btn-primary']),
    ['method' => 'get', 'action' => $PAGE->url->out(false), 'class' => 'mb-4']
);

if (trim($code) !== '') {
    $cert = certificate::by_code($code);
    if (!$cert) {
        echo $OUTPUT->notification(get_string('verify_unknown', 'local_competencycert'), 'error');
    } else {
        $data = json_decode((string)$cert->snapshot, true);
        $state = certificate::status($cert);
        $fmt = get_string('strftimedatefullshort', 'langconfig');
        echo $OUTPUT->notification(
            get_string('verify_' . $state, 'local_competencycert'),
            $state === 'valid' ? 'success' : 'error'
        );
        $rows = [
            [get_string('holder', 'local_competencycert'), s($data['holder'] ?? '')],
            [get_string('pathway', 'local_competencycert'), s($data['pathway'] ?? '')],
            [get_string('issuedby', 'local_competencycert'), s($data['issuer'] ?? '')],
            [get_string('number', 'local_competencycert'), s($cert->number)],
            [get_string('issued', 'local_competencycert'), userdate($cert->timeissued, $fmt)],
        ];
        if ($cert->timeexpires) {
            $rows[] = [get_string('expires', 'local_competencycert'), userdate($cert->timeexpires, $fmt)];
        }
        if ($cert->revoked) {
            $rows[] = [get_string('revokedon', 'local_competencycert'), userdate($cert->timerevoked, $fmt)];
        }
        $table = new html_table();
        $table->attributes['class'] = 'generaltable w-auto';
        $table->data = $rows;
        echo html_writer::table($table);
    }
}
echo $OUTPUT->footer();
