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
 * Prints an instance of mod_pitchperfect.
 *
 * @package     mod_pitchperfect
 * @copyright   2024 Nitesh kumar<nkumar@fus-ed.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');
require_once("{$CFG->libdir}/completionlib.php");
// Course module id.
$id = optional_param('id', 0, PARAM_INT);

// Activity instance id.
$p = optional_param('p', 0, PARAM_INT);

if ($id) {
    $cm = get_coursemodule_from_id('pitchperfect', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $moduleinstance = $DB->get_record('pitchperfect', array('id' => $cm->instance), '*', MUST_EXIST);
} else {
    $moduleinstance = $DB->get_record('pitchperfect', array('id' => $p), '*', MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $moduleinstance->course), '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('pitchperfect', $moduleinstance->id, $course->id, false, MUST_EXIST);
}

require_login($course, true, $cm);

$modulecontext = context_module::instance($cm->id);
// Completion.
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$event = \mod_pitchperfect\event\course_module_viewed::create(array(
    'objectid' => $moduleinstance->id,
    'context' => $modulecontext
));
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('pitchperfect', $moduleinstance);
$event->trigger();

$PAGE->set_url('/mod/pitchperfect/view.php', array('id' => $cm->id));
$PAGE->set_title(format_string($moduleinstance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($modulecontext);
$PAGE->requires->css('/mod/pitchperfect/style.css?ver=1.0');
echo $OUTPUT->header();
$ccontext = context_course::instance($course->id);
$enrolledusers = get_enrolled_users($ccontext);
$countusersubmission = $DB->count_records_sql("SELECT count(id) FROM {pitchperfect_submissions} WHERE courseid=".$cm->course." AND cmid=".$cm->id."");
if(check_reasoning_role()){
	echo '<div class="pitchsummarybox mb-3">
	<div class="pbox">
	<h3 class="my-0">'.count($enrolledusers).'</h3>
	<p class="my-0">Participants</p>
	</div>
	<div class="sbox">
	<h3 class="my-0">'.$countusersubmission.'</h3>
	<p class="my-0">Submitted</p>
	</div>
	</div>';
}
$usersubmission = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=".$USER->id." AND courseid=".$cm->course." AND cmid=".$cm->id."");
echo '<div class="w-100">';
if(check_reasoning_role() || user_has_roles_in_course($USER->id, $cm->course,['editingteacher', 'teacher', 'manager','coursecreator','waters_admin'])){
	echo '<a class="btn btn-primary" href="/mod/pitchperfect/submissionlist.php?cm='.$cm->id.'">View all submissions</a>';
}else{
	if(empty($usersubmission)){
		echo '<a class="btn btn-primary" href="/mod/pitchperfect/submission.php?id='.$cm->id.'">'.get_string('addsubmission','mod_pitchperfect').'</a>';
	}else{
		echo '<a class="btn btn-primary" href="/mod/pitchperfect/submission.php?id='.$cm->id.'">'.get_string('viewsubmission','mod_pitchperfect').'</a>';
	}
}
echo '</div>';
echo '<a class="btn btn-secondary contbtn backbtn mt-5" href="'.$CFG->wwwroot.'/course/view.php?id='.$course->id.'">Back</a>';
echo $OUTPUT->footer();
