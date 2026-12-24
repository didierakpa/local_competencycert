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
use local_competencycert\local\certificate;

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
            'revokedreason' => 'privacy:metadata:cert:revokedreason',
            'timerevoked' => 'privacy:metadata:cert:timerevoked',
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
        $context = $userlist->get_context();
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_competencycert_cert}', []);
            $userlist->add_from_sql('issuedby', 'SELECT issuedby FROM {local_competencycert_cert} WHERE issuedby > 0', []);
        } else if (
            $context->contextlevel === CONTEXT_USER
            && !get_file_storage()->is_area_empty($context->id, 'local_competencycert', 'evidence')
        ) {
            $userlist->add_user($context->instanceid);
        }
    }

    /**
     * Export the certificates and the evidence files of a user, and the numbers of the certificates this user issued.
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
        if (!in_array(SYSCONTEXTID, $contextlist->get_contextids(), false)) {
            return;
        }
        $certs = $DB->get_records('local_competencycert_cert', ['userid' => $userid], 'timeissued');
        $issued = $DB->get_fieldset_select('local_competencycert_cert', 'number', 'issuedby = ?', [$userid]);
        if (!$certs && !$issued) {
            return;
        }
        $out = [];
        foreach ($certs as $cert) {
            $data = certificate::snapshot($cert);
            $out[] = [
                'number' => $cert->number,
                'code' => $cert->code,
                'pathway' => $data['pathway'] ?? '',
                'items' => $data['items'],
                'issued' => \core_privacy\local\request\transform::datetime($cert->timeissued),
                'expires' => $cert->timeexpires ? \core_privacy\local\request\transform::datetime($cert->timeexpires) : '',
                'revoked' => \core_privacy\local\request\transform::yesno($cert->revoked),
                'revokedon' => $cert->revoked ? \core_privacy\local\request\transform::datetime($cert->timerevoked) : '',
                'revokedreason' => (string)$cert->revokedreason,
            ];
        }
        writer::with_context(\context_system::instance())->export_data(
            [get_string('pluginname', 'local_competencycert')],
            (object)['certificates' => $out, 'issued' => $issued]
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
     * Delete the certificates and the evidence files of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        if (in_array(SYSCONTEXTID, $contextlist->get_contextids(), false)) {
            self::delete_certificates([$contextlist->get_user()->id]);
        }
        $usercontext = \context_user::instance($contextlist->get_user()->id);
        if (in_array($usercontext->id, $contextlist->get_contextids(), false)) {
            get_file_storage()->delete_area_files($usercontext->id, 'local_competencycert', 'evidence');
        }
    }

    /**
     * Delete the certificates and the evidence files of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            self::delete_certificates($userlist->get_userids());
        } else if ($context->contextlevel === CONTEXT_USER && in_array($context->instanceid, $userlist->get_userids(), false)) {
            get_file_storage()->delete_area_files($context->id, 'local_competencycert', 'evidence');
        }
    }

    /**
     * Delete the certificates of users. Those they issued belong to their holders: only the name of the issuer is removed.
     *
     * @param int[] $userids
     */
    private static function delete_certificates(array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal($userids);
        $DB->delete_records_select('local_competencycert_cert', "userid $in", $params);
        $DB->set_field_select('local_competencycert_cert', 'issuedby', 0, "issuedby $in", $params);
    }
}
