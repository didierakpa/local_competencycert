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
 * Download a certificate as a PDF.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_competencycert\local\certificate;

require_login();
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url('/local/competencycert/certificate.php');
$preview = optional_param('preview', 0, PARAM_INT);
if ($preview) {
    require_capability('local/competencycert:manage', $context);
    certificate::send_pdf(certificate::sample(\local_competencycert\local\pathway::get($preview)));
    die;
}
$cert = $DB->get_record('local_competencycert_cert', ['id' => required_param('id', PARAM_INT)], '*', MUST_EXIST);
if ((int)$cert->userid !== (int)$USER->id) {
    require_capability('local/competencycert:assess', $context);
}
if ($cert->revoked) {
    throw new moodle_exception('revokedcert', 'local_competencycert');
}
certificate::send_pdf($cert);
