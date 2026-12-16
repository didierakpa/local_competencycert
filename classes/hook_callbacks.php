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
 * Navigation.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert;

/**
 * Adds the entry to the primary navigation.
 */
class hook_callbacks {
    /**
     * Show the entry to assessors, managers and holders of a certificate.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook): void {
        global $DB, $USER;
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        $context = \context_system::instance();
        if (
            has_capability('local/competencycert:assess', $context)
            || has_capability('local/competencycert:manage', $context)
            || $DB->record_exists('local_competencycert_cert', ['userid' => $USER->id])
        ) {
            $hook->get_primaryview()->add(
                get_string('nav', 'local_competencycert'),
                new \moodle_url('/local/competencycert/index.php'),
                \navigation_node::TYPE_CUSTOM,
                null,
                'local_competencycert'
            );
        }
    }
}
