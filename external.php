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
 * Format MINT Campus External Class
 *
 * @package    format_mintcampus
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/calendar/lib.php');
require_once($CFG->dirroot . '/course/format/mintcampus/locallib.php');

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use format_mintcampus\output\courseformat\content as contentclass;

/**
 * Class external.
 *
 * The external API for the Format MINT Campus.
 *
 * @package    format_mintcampus
 * @copyright  2017 Jun Pataleta

 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_mintcampus_external extends external_api {
    /**
     * Parameter description for get_activity_navigation().
     *
     * @since Moodle 3.5
     * @return external_function_parameters
     */
    public static function get_activity_navigation_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The cmid of module view', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Get activity navigation in activity view, plus cmid of previous non-hidden activity
     *
     * @param $cmid
     * @return array|string[]
     * @throws coding_exception
     * @throws dml_exception
     * @throws invalid_parameter_exception
     * @throws moodle_exception
     * @throws restricted_context_exception
     */
    public static function get_activity_navigation($cmid) {
        global $PAGE, $OUTPUT, $DB;
        $params = external_api::validate_parameters(self::get_activity_navigation_parameters(), [
            'cmid' => $cmid,
        ]);
        $cmid = $params['cmid'];

        if ($cmid == 0) {
            return  [
                'activityheader' => '',
                'activityfooter' => '',
            ];
        }

        // The cm must exist, and the user must be allowed to access it (enrolment, visibility, availability).
        [$course, $coursemodule] = get_course_and_cm_from_cmid($cmid);
        $context = \context_module::instance($coursemodule->id);
        self::validate_context($context);

        $PAGE->set_context($context);

        $courseid = $course->id;
        $sectionnum = $DB->get_field('course_sections', 'section', ['id' => $coursemodule->section, 'course' => $courseid]);
        $activitynavigation = '';

        // Get a list of all the activities in the course.
        $modules = get_fast_modinfo($courseid)->get_cms();

        // Put the modules into an array in order by the position they are shown in the course.
        $mods = [];
        $activitylist = [];
        foreach ($modules as $module) {
            // Only add activities the user can access, aren't in stealth mode and have a url (eg. mod_label does not).
            if (!$module->uservisible || $module->is_stealth() || empty($module->url) || $module->get_section_info()->section == 0) {
                continue;
            }
            $mods[$module->id] = $module;

            // No need to add the current module to the list for the activity dropdown menu.
            if ($module->id == $cmid) {
                continue;
            }
            // Module name.
            $modname = $module->get_formatted_name();
            // Display the hidden text if necessary.
            if (!$module->visible) {
                $modname .= ' ' . get_string('hiddenwithbrackets');
            }
            // Module URL.
            $linkurl = new moodle_url($module->url, ['forceview' => 1]);
            // Add module URL (as key) and name (as value) to the activity list array.
            $activitylist[$linkurl->out(false)] = $modname;
        }


        $prevmod = null;
        $nextmod = null;
        $modids = [];
        $position = 0;
        $nummods = count($mods);


        // If there is only one mod then do nothing.
        if (!$nummods == 0) {
            // Get an array of just the course module ids used to get the cmid value based on their position in the course.
            $modids = array_keys($mods);

            // Get the position in the array of the course module we are viewing.
            $position = array_search($cmid, $modids);

            $prevmod = null;
            $nextmod = null;

            // Check if we have a previous mod to show.
            if ($position > 0) {
                $prevmod = $mods[$modids[$position - 1]];
            }

            // Check if we have a next mod to show.
            if ($position < ($nummods - 1)) {
                $nextmod = $mods[$modids[$position + 1]];
            }

            $activitynav = new \core_course\output\activity_navigation($prevmod, $nextmod, $activitylist);

            $renderer = $PAGE->get_renderer('core', 'course');
            $activitynavigation = $renderer->render($activitynav);
        }
        // completionstates

        $modinfo = get_fast_modinfo($course);
        $sections = $modinfo->get_section_info_all();

        $coursecompletion = format_mintcampus_section_completion_graphic(false, $course);
        $sectioncompletion = format_mintcampus_section_completion_graphic($sections[$sectionnum], $course);

        $courserating = \html_writer::tag('i', '', ['id' => 'mintcampusrating', 'class' => 'fa fa-star-half-o fa-3', 'aria-hidden' => 'true']);

        $headerdata = [
            'activitynavigation' => $activitynavigation,
            'coursecompletionstate' => $coursecompletion,
            'sectioncompletionstate' => $sectioncompletion,
            'sectionnum' => $sectionnum,
            'courserating' => $courserating,
            'courseid' => $courseid,
        ];


        $activitydata = [
            'activityheader' => $OUTPUT->render_from_template('format_mintcampus/activityheader', $headerdata),
            'activityfooter' => $OUTPUT->render_from_template('format_mintcampus/activityfooter', ['activitynavigation' => $activitynavigation]),
        ];

        if ($prevmod && $DB->record_exists('format_mintcampus_menuitem', ['courseid' => $courseid, 'cmid' => $cmid])) {
            // Skip back over activities that are hidden from the menu. Stops at the start of the list.
            $hidden = $DB->get_fieldset_select('format_mintcampus_menuitem', 'cmid', 'courseid = ?', [$courseid]);
            while ($prevmod !== null && in_array($prevmod->id, $hidden)) {
                $position--;
                $prevmod = $position > 0 ? $mods[$modids[$position - 1]] : null;
            }
            $activitydata['previouscm'] = $prevmod !== null ? $prevmod->id : 0;
        }

        return $activitydata;
    }

    /**
     *
     * @return external_single_structure
     */
    public static function get_activity_navigation_returns() {
        return new external_single_structure(
            [
                'activityheader' => new external_value(PARAM_RAW, 'Activity header', VALUE_REQUIRED),
                'activityfooter' => new external_value(PARAM_RAW, 'Activity footer', VALUE_REQUIRED),
                'previouscm' => new external_value(PARAM_INT, 'Previous ', VALUE_DEFAULT, 0)],
            'notification message'
        );
    }

    /**
     *
     * @return external_function_parameters
     */
    public static function add_rating_parameters() {
        return new external_function_parameters(
            [
                'courseid'        => new external_value(PARAM_INT, 'associated id'),
                'rating'        => new external_value(PARAM_INT, 'user rating (1-5)'),
            ]
        );
    }

    /**
     * @param $value
     * @param $itemid
     * @return array
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function add_rating($courseid, $rating) {
        global $DB, $USER, $CFG;

        $params = [
            'courseid' => $courseid,
            'rating' => $rating,
        ];

        // Validate and normalize parameters.
        $params = self::validate_parameters(self::add_rating_parameters(), $params);

        $courseid = $params['courseid'];
        $rating = $params['rating'];

        self::validate_context(\context_course::instance($courseid));
        if ($rating < 1 || $rating > 5) {
            throw new invalid_parameter_exception('Rating must be between 1 and 5');
        }

        if ($ratingprompts = $DB->get_record('format_mintcampus_ratings', ['courseid' => $courseid, 'userid' => $USER->id])) {
            $ratingprompts->rating = $rating;
            $ratingprompts->timemodified = time();
            $DB->update_record('format_mintcampus_ratings', $ratingprompts);
        } else {
            $DB->insert_record('format_mintcampus_ratings', [
                'courseid' => $courseid,
                'rating' => $rating,
                'userid' => $USER->id,
                'timemodified' => time(),
            ]);
        }

        $returndata = [
            'courseid' => $courseid,
            'rating' => $rating,
        ];

        return $returndata;
    }

    /**
     * Returns description of add_rating result values.
     *
     * @return external_single_structure
     * @since Moodle 3.2
     */
    public static function add_rating_returns() {
        return new external_single_structure(
            [
                'courseid' => new external_value(PARAM_RAW, 'Course rating body', VALUE_REQUIRED),
                'rating' => new external_value(PARAM_RAW, 'Course rating body', VALUE_REQUIRED)],
            'notification message'
        );
    }

    /**
     * Returns description of add_rating parameters.
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function add_comment_parameters() {
        return new external_function_parameters(
            [
                'courseid'        => new external_value(PARAM_INT, 'associated id'),
                'submission'        => new external_value(PARAM_TEXT, 'user comment'),
            ]
        );
    }

    /**
     * @param $comment
     * @param $promptitemid
     * @return array
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function add_comment($courseid, $submission) {
        global $USER, $DB;
        $params = [
            'courseid' => $courseid,
            'submission' => $submission,
        ];

        // Validate and normalize parameters.
        $params = self::validate_parameters(self::add_comment_parameters(), $params);

        $courseid = $params['courseid'];
        $submission = \core_text::substr($params['submission'], 0, 255); // Column is char(255).

        self::validate_context(\context_course::instance($courseid));

        if ($ratingprompts = $DB->get_record('format_mintcampus_comments', ['courseid' => $courseid, 'userid' => $USER->id])) {
            $ratingprompts->submission = $submission;
            $ratingprompts->timemodified = time();
            $DB->update_record('format_mintcampus_comments', $ratingprompts);
        } else {
            $DB->insert_record('format_mintcampus_comments', ['courseid' => $courseid,
                'submission' => $submission,
                'userid' => $USER->id, 'timemodified' => time()]);
        }

        $returndata = [
            'courseid' => $courseid,
            'submission' => $submission,
        ];

        return $returndata;
    }

    /**
     * Returns description of add_rating result values.
     *
     * @return external_single_structure
     * @since Moodle 3.2
     */
    public static function add_comment_returns() {
        return new external_single_structure(
            [
                'courseid' => new external_value(PARAM_RAW, 'Course rating body', VALUE_REQUIRED),
                'submission' => new external_value(PARAM_RAW, 'Course rating body', VALUE_REQUIRED)],
            'notification message'
        );
    }

    /**
     * Returns description of add_rating parameters.
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function get_rating_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'courseid', VALUE_REQUIRED),
        ]);
    }

    /**
     * @param $comment
     * @param $promptitemid
     * @return array
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function get_rating($courseid) {
        global $DB, $USER, $OUTPUT, $PAGE;
        $params = [
            'courseid' => $courseid,
        ];
        // Validate and normalize parameters.
        $params = self::validate_parameters(self::get_rating_parameters(), $params);
        $courseid = $params['courseid'];

        $context = \context_course::instance($courseid);
        self::validate_context($context);

        $PAGE->set_context($context);

        $data = [
            'header' => get_string('courserating', 'format_mintcampus'),
            'courseid' => $courseid,
            'question' => get_string('courseratingquestion', 'format_mintcampus'),
            'title' => '',
            'comment' => get_string('courseratingcomment', 'format_mintcampus'),
            'placeholder' => get_string('placeholder', 'format_mintcampus'),
        ];

        if ($rating = $DB->get_record('format_mintcampus_ratings', ['courseid' => $courseid, 'userid' => $USER->id])) {
            $data['selected' . $rating->rating] = true;
        }

        if ($comment = $DB->get_record('format_mintcampus_comments', ['courseid' => $courseid, 'userid' => $USER->id])) {
            $data['submission'] = $comment->submission;
        } else {
            $data['submission'] = '';
        }

        return ['ratingprompt' => $OUTPUT->render_from_template('format_mintcampus/rateprompt', $data)];
    }

    /**
     * Returns description of add_rating result values.
     *
     * @return external_single_structure
     * @since Moodle 3.2
     */
    public static function get_rating_returns() {
        return new external_single_structure(
            [
                'ratingprompt' => new external_value(PARAM_RAW, 'Course rating body', VALUE_REQUIRED)],
            'notification message'
        );
    }

    /**
     * Returns description of add_rating parameters.
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function get_activity_setting_parameters() {
        return new external_function_parameters(
            [
                'courseid' => new external_value(PARAM_INT, 'associated id'),
            ]
        );
    }

    /**
     * @param $value
     * @param $itemid
     * @return array
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function get_activity_setting($courseid) {
        global $DB;
        $params = [
            'courseid' => $courseid,
        ];

        // Validate and normalize parameters.
        $params = self::validate_parameters(self::get_activity_setting_parameters(), $params);

        $returndata = [];
        $courseid = $params['courseid'];

        self::validate_context(\context_course::instance($courseid));

        if ($togglesettings = $DB->get_records('format_mintcampus_menuitem', ['courseid' => $courseid])) {
            foreach ($togglesettings as $togglesetting) {
                $returndata[] = ['cmid' => $togglesetting->cmid];
            }
        } else {
            $returndata[] = ['cmid' => 0];
        }

        return $returndata;
    }

    /**
     * Returns description of add_rating result values.
     *
     * @return external_single_structure
     * @since Moodle 3.2
     */

    public static function get_activity_setting_returns() {
        return new external_multiple_structure(new external_single_structure([
        'cmid' => new external_value(PARAM_INT, 'The component for the icon.'),
        ]));
    }

    /**
     * Returns description of add_rating parameters.
     *
     * @return external_function_parameters
     * @since Moodle 3.2
     */
    public static function set_activity_setting_parameters() {
        return new external_function_parameters(
            [
                'courseid'        => new external_value(PARAM_INT, 'associated id'),
                'cmid'        => new external_value(PARAM_INT, 'associated id'),
                'state'        => new external_value(PARAM_BOOL, 'toggle state'),
            ]
        );
    }

    /**
     * @param $comment
     * @param $promptitemid
     * @return array
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function set_activity_setting($courseid, $cmid, $state) {
        global $USER, $DB;
        $params = [
            'courseid' => $courseid,
            'cmid' => $cmid,
            'state' => $state,
        ];

        // Validate and normalize parameters.
        $params = self::validate_parameters(self::set_activity_setting_parameters(), $params);

        $courseid = $params['courseid'];
        $cmid = $params['cmid'];
        $state = $params['state'];

        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        // The activity must belong to this course.
        if (!$DB->record_exists('course_modules', ['id' => $cmid, 'course' => $courseid])) {
            throw new invalid_parameter_exception('Activity does not belong to this course');
        }

        $id = 0;
        if ($state) {
            $existing = $DB->get_record('format_mintcampus_menuitem', ['courseid' => $courseid, 'cmid' => $cmid],
                'id', IGNORE_MULTIPLE);
            if ($existing) {
                $id = (int)$existing->id;
            } else {
                $id = $DB->insert_record('format_mintcampus_menuitem', ['courseid' => $courseid,
                    'cmid' => $cmid,
                    'userid' => $USER->id, 'timemodified' => time()]);
            }
        } else {
            $DB->delete_records('format_mintcampus_menuitem', ['courseid' => $courseid, 'cmid' => $cmid]);
        }

        $returndata = [
            'id' => $id,
            'state' => (bool)$state,
        ];

        return $returndata;
    }

    /**
     * Returns description of add_rating result values.
     *
     * @return external_single_structure
     * @since Moodle 3.2
     */
    public static function set_activity_setting_returns() {
        return new external_single_structure(
            [
                'id' => new external_value(PARAM_INT, 'toggle id', VALUE_REQUIRED),
                'state' => new external_value(PARAM_BOOL, 'State', VALUE_REQUIRED)],
            'notification message'
        );
    }
}
