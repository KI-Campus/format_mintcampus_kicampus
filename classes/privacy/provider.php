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
 * mintcampus Format.
 *
 * @package    format_mintcampus
 * @category   privacy
 * @version    See the value of '$plugin->version' in version.php.

 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_mintcampus\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\core_userlist_provider;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for the mintcampus format.
 *
 * User data: course ratings, rating comments and the "hide from menu" settings (which record the editing user).
 */
class provider implements
    \core_privacy\local\metadata\provider,
    core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describe the stored user data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('format_mintcampus_ratings', [
            'courseid' => 'privacy:metadata:ratings:courseid',
            'userid' => 'privacy:metadata:ratings:userid',
            'rating' => 'privacy:metadata:ratings:rating',
            'timemodified' => 'privacy:metadata:ratings:timemodified',
        ], 'privacy:metadata:ratings');
        $collection->add_database_table('format_mintcampus_comments', [
            'courseid' => 'privacy:metadata:comments:courseid',
            'userid' => 'privacy:metadata:comments:userid',
            'submission' => 'privacy:metadata:comments:submission',
            'timemodified' => 'privacy:metadata:comments:timemodified',
        ], 'privacy:metadata:comments');
        $collection->add_database_table('format_mintcampus_menuitem', [
            'courseid' => 'privacy:metadata:menuitem:courseid',
            'userid' => 'privacy:metadata:menuitem:userid',
            'cmid' => 'privacy:metadata:menuitem:cmid',
            'timemodified' => 'privacy:metadata:menuitem:timemodified',
        ], 'privacy:metadata:menuitem');
        return $collection;
    }

    /**
     * Course contexts in which the user has data.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :level
                   AND ctx.instanceid IN (
                        SELECT courseid FROM {format_mintcampus_ratings} WHERE userid = :u1
                        UNION
                        SELECT courseid FROM {format_mintcampus_comments} WHERE userid = :u2
                        UNION
                        SELECT courseid FROM {format_mintcampus_menuitem} WHERE userid = :u3
                   )";
        $contextlist->add_from_sql($sql, ['level' => CONTEXT_COURSE, 'u1' => $userid, 'u2' => $userid, 'u3' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in the given context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $params = ['courseid' => $context->instanceid];
        foreach (['ratings', 'comments', 'menuitem'] as $table) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {format_mintcampus_{$table}} WHERE courseid = :courseid",
                $params);
        }
    }

    /**
     * Export the user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        $subcontext = [get_string('pluginname', 'format_mintcampus')];

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }
            $params = ['courseid' => $context->instanceid, 'userid' => $userid];
            $data = [];

            if ($rating = $DB->get_record('format_mintcampus_ratings', $params)) {
                $data['rating'] = $rating->rating;
                $data['ratingtimemodified'] = transform::datetime($rating->timemodified);
            }
            if ($comment = $DB->get_record('format_mintcampus_comments', $params)) {
                $data['comment'] = $comment->submission;
                $data['commenttimemodified'] = transform::datetime($comment->timemodified);
            }
            if ($items = $DB->get_records('format_mintcampus_menuitem', $params)) {
                $data['hiddenfrommenu'] = array_values(array_map(function ($item) {
                    return ['cmid' => $item->cmid, 'timemodified' => transform::datetime($item->timemodified)];
                }, $items));
            }
            if ($data) {
                writer::with_context($context)->export_data($subcontext, (object)$data);
            }
        }
    }

    /**
     * Delete all user data in a context.
     *
     * Menu settings are course configuration, not personal data, so they are kept.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $DB->delete_records('format_mintcampus_ratings', ['courseid' => $context->instanceid]);
        $DB->delete_records('format_mintcampus_comments', ['courseid' => $context->instanceid]);
    }

    /**
     * Delete one user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }
            $params = ['courseid' => $context->instanceid, 'userid' => $userid];
            $DB->delete_records('format_mintcampus_ratings', $params);
            $DB->delete_records('format_mintcampus_comments', $params);
            // Keep the course setting, drop the link to the user.
            $DB->set_field('format_mintcampus_menuitem', 'userid', 0, $params);
        }
    }

    /**
     * Delete the data of several users in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params = ['courseid' => $context->instanceid] + $inparams;
        $DB->delete_records_select('format_mintcampus_ratings', "courseid = :courseid AND userid $insql", $params);
        $DB->delete_records_select('format_mintcampus_comments', "courseid = :courseid AND userid $insql", $params);
        $DB->set_field_select('format_mintcampus_menuitem', 'userid', 0, "courseid = :courseid AND userid $insql", $params);
    }
}
