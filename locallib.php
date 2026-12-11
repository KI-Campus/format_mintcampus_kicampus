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
 * Template context for the progress bar, with the colours from the plugin settings.
 *
 * @param int|float $percentage Percentage to show.
 * @param string|null $activities Completed/total activities text, or null to hide it.
 * @return array
 * @package format_mintcampus
 */
function format_mintcampus_progressbar_context($percentage, $activities = null): array {
    $colour = get_config('format_mintcampus', 'progressbarcolour');
    $textcolour = get_config('format_mintcampus', 'progressbartextcolour');
    return ['progressbar' => [
        'percents' => $percentage,
        'activities' => $activities,
        'primarycolor' => $colour ?: '#8139a3',
        'fontcolor' => $textcolour ?: '#ffffff',
    ]];
}

/**
 * Calculate the section progress.
 *
 * Adapted from core section_activity_summary() method.
 *
 * @param stdClass $section The course_section entry from DB.
 * @param stdClass $course the course record from DB.
 * @return bool/int false if none or the actual progress.
 * @package format_mintcampus
 */
function format_mintcampus_section_activity_progress($section, $course) {
    $modinfo = get_fast_modinfo($course);
    if ($section && empty($modinfo->sections[$section->section])) {
        return false;
    }

    // Generate array with count of activities in this section:
    $sectionmods = [];
    $total = 0;
    $complete = 0;
    $cancomplete = isloggedin() && !isguestuser();
    $completioninfo = new \completion_info($course);

    if ($section) {
        foreach ($modinfo->sections[$section->section] as $cmid) {
            $thismod = $modinfo->cms[$cmid];

            // Labels counted for now, see: https://tracker.moodle.org/browse/MDL-65853.

            if ($thismod->uservisible) {
                if (isset($sectionmods[$thismod->modname])) {
                    $sectionmods[$thismod->modname]['name'] = $thismod->modplural;
                    $sectionmods[$thismod->modname]['count']++;
                } else {
                    $sectionmods[$thismod->modname]['name'] = $thismod->modfullname;
                    $sectionmods[$thismod->modname]['count'] = 1;
                }
                if ($cancomplete && $completioninfo->is_enabled($thismod) != COMPLETION_TRACKING_NONE) {
                    $total++;
                    $completiondata = $completioninfo->get_data($thismod, true);
                    if (
                        $completiondata->completionstate == COMPLETION_COMPLETE ||
                        $completiondata->completionstate == COMPLETION_COMPLETE_PASS
                    ) {
                        $complete++;
                    }
                }
            }
        }
    } else {
        foreach ($modinfo->sections as $ssection) {
            foreach ($ssection as $cmid) {
                $thismod = $modinfo->cms[$cmid];

                // Labels counted for now, see: https://tracker.moodle.org/browse/MDL-65853.

                if ($thismod->uservisible) {
                    if (isset($sectionmods[$thismod->modname])) {
                        $sectionmods[$thismod->modname]['name'] = $thismod->modplural;
                        $sectionmods[$thismod->modname]['count']++;
                    } else {
                        $sectionmods[$thismod->modname]['name'] = $thismod->modfullname;
                        $sectionmods[$thismod->modname]['count'] = 1;
                    }
                    if ($cancomplete && $completioninfo->is_enabled($thismod) != COMPLETION_TRACKING_NONE) {
                        $total++;
                        $completiondata = $completioninfo->get_data($thismod, true);
                        if (
                            $completiondata->completionstate == COMPLETION_COMPLETE ||
                            $completiondata->completionstate == COMPLETION_COMPLETE_PASS
                        ) {
                            $complete++;
                        }
                    }
                }
            }
        }
    }

    if (empty($sectionmods)) {
        // No sections
        return false;
    }

    if ($total == 0) {
        return false;
    }

    return [$complete, $total];
}

/**
 * Generate the section completion graphic if any.
 *
 * @param stdClass $section The course_section entry from DB.
 * @param stdClass $course the course record from DB.
 * @return string the markup or empty if nothing to show.
 * @package format_mintcampus
 */
function format_mintcampus_section_completion_graphic($section, $course, $activitiesstat = false) {
    global $OUTPUT;
    $markup = '';
    if (($course->enablecompletion)) {
        if ([$complete, $total] = format_mintcampus_section_activity_progress($section, $course)) {
            $percentage = round(($complete / $total) * 100);
            if ($activitiesstat) {
                $progressbar = format_mintcampus_progressbar_context($percentage, "{$complete}/{$total}");
                $markup = $OUTPUT->render_from_template('format_mintcampus/progressbar', $progressbar);
            } else {
                $progressbar = format_mintcampus_progressbar_context($percentage, null);
                $markup = $OUTPUT->render_from_template('format_mintcampus/progressbar', $progressbar);
            }
        }
    }
    return $markup;
}

/**
 * Check if the section completion percentage is greater than 50%.
 *
 * @param stdClass $section The course_section entry from DB.
 * @param stdClass $course the course record from DB.
 * @return bool true if completion percentage is greater than 50%, otherwise false.
 * @package format_mintcampus
 */
function format_mintcampus_section_completion_check_50($section, $course) {
    if ($course->enablecompletion) {
        if ([$complete, $total] = format_mintcampus_section_activity_progress($section, $course)) {
            $percentage = round(($complete / $total) * 100);
            return $percentage > 50;
        }
    }
    return false;
}
