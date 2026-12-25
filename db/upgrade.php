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
 * Upgrade steps.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_competencycert_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026121701) {
        $table = new xmldb_table('local_competencycert_path');
        $fields = [
            new xmldb_field('certtitle', XMLDB_TYPE_CHAR, '200', null, null, null, null, 'validity'),
            new xmldb_field('certtext', XMLDB_TYPE_TEXT, null, null, null, null, null, 'certtitle'),
            new xmldb_field('showlist', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'certtext'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026121701, 'local', 'competencycert');
    }

    if ($oldversion < 2026122500) {
        // Comments already written were not meant for learners: the site decides when to show them.
        if (get_config('local_competencycert', 'learnerview') === false) {
            set_config('learnerview', 0, 'local_competencycert');
        }
        upgrade_plugin_savepoint(true, 2026122500, 'local', 'competencycert');
    }
    return true;
}
