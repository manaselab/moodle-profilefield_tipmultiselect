<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Privacy provider for profilefield_tipmultiselect.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace profilefield_tipmultiselect\privacy;

use context;
use context_user;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: the field stores user selections in user_info_data.
 *
 * @package    profilefield_tipmultiselect
 * @copyright  2026 3iPunt (contacte@tresipunt.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Datatype of this profile field plugin. */
    private const DATATYPE = 'tipmultiselect';

    /**
     * Returns metadata about the data stored by this plugin.
     *
     * @param  collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this plugin.
     */
    public static function get_metadata(collection $collection): collection {
        return $collection->add_database_table('user_info_data', [
            'userid' => 'privacy:metadata:userid',
            'fieldid' => 'privacy:metadata:fieldid',
            'data' => 'privacy:metadata:data',
            'dataformat' => 'privacy:metadata:dataformat',
        ], 'privacy:metadata:tableexplanation');
    }

    /**
     * Gets the list of contexts that contain user information for the given user.
     *
     * @param  int $userid The user to search.
     * @return contextlist The contexts used by this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {user_info_data} uda
                  JOIN {user_info_field} uif ON uda.fieldid = uif.id
                  JOIN {context} ctx ON ctx.instanceid = uda.userid
                       AND ctx.contextlevel = :contextlevel
                 WHERE uda.userid = :userid
                       AND uif.datatype = :datatype";
        $params = [
            'userid' => $userid,
            'contextlevel' => CONTEXT_USER,
            'datatype' => self::DATATYPE,
        ];

        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, $params);
        return $contextlist;
    }

    /**
     * Gets the list of users who have data within a context.
     *
     * @param  userlist $userlist The userlist to add users to.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof context_user) {
            return;
        }

        $sql = "SELECT uda.userid
                  FROM {user_info_data} uda
                  JOIN {user_info_field} uif ON uda.fieldid = uif.id
                 WHERE uda.userid = :userid
                       AND uif.datatype = :datatype";
        $params = [
            'userid' => $context->instanceid,
            'datatype' => self::DATATYPE,
        ];

        $userlist->add_from_sql('userid', $sql, $params);
    }

    /**
     * Exports all user data for the given approved contexts.
     *
     * @param  approved_contextlist $contextlist The approved contexts to export for.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $user->id) {
                foreach (self::get_records($user->id) as $record) {
                    $data = (object) [
                        'name' => $record->name,
                        'description' => $record->description,
                        'data' => $record->data,
                    ];
                    writer::with_context($context)->export_data(
                        [get_string('pluginname', 'profilefield_tipmultiselect')],
                        $data
                    );
                }
            }
        }
    }

    /**
     * Deletes all user data in the given context.
     *
     * @param  context $context The context to delete for.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        if ($context->contextlevel == CONTEXT_USER) {
            self::delete_data($context->instanceid);
        }
    }

    /**
     * Deletes data for multiple users within a single context.
     *
     * @param  approved_userlist $userlist The approved users and context.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof context_user) {
            self::delete_data($context->instanceid);
        }
    }

    /**
     * Deletes all user data for the given approved contexts.
     *
     * @param  approved_contextlist $contextlist The approved contexts to delete for.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $user->id) {
                self::delete_data($context->instanceid);
            }
        }
    }

    /**
     * Deletes the stored data of a user for this field type.
     *
     * @param  int $userid The user id.
     * @return void
     */
    private static function delete_data(int $userid): void {
        global $DB;

        $DB->delete_records_select(
            'user_info_data',
            "fieldid IN (SELECT id FROM {user_info_field} WHERE datatype = :datatype) AND userid = :userid",
            ['userid' => $userid, 'datatype' => self::DATATYPE]
        );
    }

    /**
     * Gets the stored records of a user for this field type.
     *
     * @param  int $userid The user id.
     * @return array The records including field name and description.
     */
    private static function get_records(int $userid): array {
        global $DB;

        $sql = "SELECT uda.id, uda.data, uif.name, uif.description
                  FROM {user_info_data} uda
                  JOIN {user_info_field} uif ON uda.fieldid = uif.id
                 WHERE uda.userid = :userid
                       AND uif.datatype = :datatype";
        return $DB->get_records_sql($sql, ['userid' => $userid, 'datatype' => self::DATATYPE]);
    }
}
