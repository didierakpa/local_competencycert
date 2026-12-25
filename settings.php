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
 * Site settings.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_competencycert', get_string('pluginname', 'local_competencycert'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_configtext(
        'local_competencycert/issuer',
        get_string('issuer', 'local_competencycert'),
        get_string('issuer_desc', 'local_competencycert'),
        '',
        PARAM_TEXT
    ));
    $settings->add(new admin_setting_configtext(
        'local_competencycert/signer',
        get_string('signer', 'local_competencycert'),
        get_string('signer_desc', 'local_competencycert'),
        '',
        PARAM_TEXT
    ));
    $settings->add(new admin_setting_configstoredfile(
        'local_competencycert/logo',
        get_string('logo', 'local_competencycert'),
        get_string('logo_desc', 'local_competencycert'),
        'logo',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg']]
    ));
    $settings->add(new admin_setting_configstoredfile(
        'local_competencycert/signature',
        get_string('signature', 'local_competencycert'),
        get_string('signature_desc', 'local_competencycert'),
        'signature',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg']]
    ));
    $settings->add(new admin_setting_configcolourpicker(
        'local_competencycert/colour',
        get_string('colour', 'local_competencycert'),
        get_string('colour_desc', 'local_competencycert'),
        '#264678'
    ));
    $settings->add(new admin_setting_configtextarea(
        'local_competencycert/footer',
        get_string('footer', 'local_competencycert'),
        get_string('footer_desc', 'local_competencycert'),
        '',
        PARAM_TEXT,
        60,
        2
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_competencycert/learnerview',
        get_string('learnerview', 'local_competencycert'),
        get_string('learnerview_desc', 'local_competencycert'),
        1
    ));
}
