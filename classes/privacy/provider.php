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
 * Privacy provider.
 *
 * @package    local_competencycert
 * @copyright  2026 Didier AKPA
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_competencycert\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Certificates are the personal data of this plugin. Ratings and evidence belong to the core competency system.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_competencycert_cert', [
            'userid' => 'privacy:metadata:cert:userid',
            'pathid' => 'privacy:metadata:cert:pathid',
            'number' => 'privacy:metadata:cert:number',
            'code' => 'privacy:metadata:cert:code',
            'timeissued' => 'privacy:metadata:cert:timeissued',
            'timeexpires' => 'privacy:metadata:cert:timeexpires',
            'revoked' => 'privacy:metadata:cert:revoked',
            'issuedby' => 'privacy:metadata:cert:issuedby',
            'snapshot' => 'privacy:metadata:cert:snapshot',
        ], 'privacy:metadata:cert');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:files');
        return $collection;
    }

    /**
     * Contexts with data of a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql(
            'SELECT ctx.id FROM {context} ctx JOIN {local_competencycert_cert} c ON c.userid = :userid OR c.issuedby = :issuer
              WHERE ctx.contextlevel = :level',
            ['userid' => $userid, 'issuer' => $userid, 'level' => CONTEXT_SYSTEM]
        );
        $list->add_from_sql(
            "SELECT DISTINCT ctx.id FROM {context} ctx JOIN {files} f ON f.contextid = ctx.id
              WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid AND f.component = 'local_competencycert'
                    AND f.filearea = 'evidence'",
            ['level' => CONTEXT_USER, 'userid' => $userid]
        );
        return $list;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_competencycert_cert}', []);
    }

    /**
     * Export the certificates of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $usercontext = \context_user::instance($userid);
        if (in_array($usercontext->id, $contextlist->get_contextids(), false)) {
            writer::with_context($usercontext)->export_area_files(
                [get_string('pluginname', 'local_competencycert')],
                'local_competencycert',
                'evidence',
                false
            );
        }
        $certs = $DB->get_records('local_competencycert_cert', ['userid' => $userid], 'timeissued');
        if (!$certs || !in_array(SYSCONTEXTID, $contextlist->get_contextids(), false)) {
            return;
        }
        $out = [];
        foreach ($certs as $cert) {
            $data = json_decode((string)$cert->snapshot, true) ?: [];
            $out[] = [
                'number' => $cert->number,
                'code' => $cert->code,
                'pathway' => $data['pathway'] ?? '',
                'items' => $data['items'] ?? [],
                'issued' => \core_privacy\local\request\transform::datetime($cert->timeissued),
                'expires' => $cert->timeexpires ? \core_privacy\local\request\transform::datetime($cert->timeexpires) : '',
                'revoked' => \core_privacy\local\request\transform::yesno($cert->revoked),
            ];
        }
        writer::with_context(\context_system::instance())->export_data(
            [get_string('pluginname', 'local_competencycert')],
            (object)['certificates' => $out]
        );
    }

    /**
     * Delete the data of everybody.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_competencycert_cert');
        } else if ($context->contextlevel === CONTEXT_USER) {
            get_file_storage()->delete_area_files($context->id, 'local_competencycert', 'evidence');
        }
    }

    /**
     * Delete the certificates of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        if (in_array(SYSCONTEXTID, $contextlist->get_contextids(), false)) {
            $DB->delete_records('local_competencycert_cert', ['userid' => $contextlist->get_user()->id]);
        }
        $usercontext = \context_user::instance($contextlist->get_user()->id);
        if (in_array($usercontext->id, $contextlist->get_contextids(), false)) {
            get_file_storage()->delete_area_files($usercontext->id, 'local_competencycert', 'evidence');
        }
    }

    /**
     * Delete the certificates of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal($userlist->get_userids());
        $DB->delete_records_select('local_competencycert_cert', "userid $in", $params);
    }
}
