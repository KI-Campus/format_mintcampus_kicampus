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

        $headerdata = [
            'activitynavigation' => $activitynavigation,
            'coursecompletionstate' => $coursecompletion,
            'sectioncompletionstate' => $sectioncompletion,
            'sectionnum' => $sectionnum,
            'courseid' => $courseid,
        ];


        $activitydata = [
            'activityheader' => $OUTPUT->render_from_template('format_mintcampus/activityheader', $headerdata),
            'activityfooter' => $OUTPUT->render_from_template('format_mintcampus/activityfooter', ['activitynavigation' => $activitynavigation]),
        ];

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
                'activityfooter' => new external_value(PARAM_RAW, 'Activity footer', VALUE_REQUIRED)],
            'notification message'
        );
    }
}
