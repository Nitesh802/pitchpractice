<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');
require_once("{$CFG->libdir}/completionlib.php");
// Course module id.
$id = optional_param('id', 0, PARAM_INT);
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
$PAGE->requires->css('/mod/pitchperfect/style.css?ver=1.5');

//redirect student and teacher and don't show view page
if(check_reasoning_role() || user_has_roles_in_course($USER->id, $cm->course,['editingteacher', 'teacher', 'manager','coursecreator','waters_admin'])){
/* 	if(user_has_roles_in_course($USER->id, $cm->course,['editingteacher', 'teacher'])){
		$suburl =  new moodle_url("/mod/pitchperfect/submissionlist.php", ['cm' => $cm->id]);
		redirect($suburl);
	} */
}else{
	// $suburl =  new moodle_url("/mod/pitchperfect/submission.php", ['id' => $cm->id]);
	// redirect($suburl);
}
echo $OUTPUT->header();

$cmcontext = context_module::instance($cm->id);

$fs = get_file_storage();
$itemid = 0;
$files = $fs->get_area_files(
    $cmcontext->id, 
    'mod_pitchperfect', 
    'content', 
    $itemid, 
    'sortorder, id',  // adjust sorting if you like
    false
);

echo html_writer::start_tag('ul', ['class' => 'attach-file-list mb-5']);
foreach ($files as $file) {
	// build the pluginfile URL
	$url = moodle_url::make_pluginfile_url(
		$file->get_contextid(),
		$file->get_component(),
		$file->get_filearea(),
		$file->get_itemid(),
		$file->get_filepath(),
		$file->get_filename()
	);
	// icon + link
	$icon = html_writer::tag('i', '', ['class' => 'fa-light fa-paperclip']);
	$link = html_writer::link($url, $file->get_filename(), ['target' => '_blank']);
	echo html_writer::tag('li', $icon . $link,['class' => 'pitchperfect-file']);
}
echo html_writer::end_tag('ul');


$ccontext = context_course::instance($course->id);
$enrolledusers = get_enrolled_users($ccontext);
// $countusersubmission = $DB->count_records_sql("SELECT count(id) FROM {pitchperfect_submissions} WHERE courseid=".$cm->course." AND cmid=".$cm->id."");
if(!empty($enrolledusers)){
	$userids = array_keys($enrolledusers);
	list($userlist, $params) = $DB->get_in_or_equal($userids);
	$sql = "SELECT count(id) FROM {pitchperfect_submissions} 
			WHERE courseid = ? AND cmid = ? AND userid $userlist";
	$params = array_merge([$cm->course, $cm->id], $params);
	$countusersubmission = $DB->count_records_sql($sql, $params);
}else{
	$countusersubmission = 0;
}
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
/* 	if(user_has_roles_in_course($USER->id, $cm->course,['editingteacher', 'teacher'])){
		// show nothing
	}else{
		echo '<a class="btn btn-primary" href="/mod/pitchperfect/submissionlist.php?cm='.$cm->id.'">View all submissions</a>';
	} */
if(empty($usersubmission)){
	echo '<a class="btn btn-primary" href="/mod/pitchperfect/submission.php?id='.$cm->id.'">'.get_string('addsubmission','mod_pitchperfect').'</a>';
}else{
	// if(check_reasoning_role() || user_has_roles_in_course($USER->id, $cm->course,['editingteacher', 'teacher', 'manager','coursecreator','waters_admin'])){
		echo '<a class="btn btn-primary" href="/mod/pitchperfect/submission.php?id='.$cm->id.'">View Submission</a>';
	// }
}
if(check_reasoning_role() || user_has_roles_in_course($USER->id, $cm->course,['editingteacher', 'teacher', 'manager','coursecreator','waters_admin','reportingmanager'])){
	echo '<a class="btn btn-primary mx-2" href="/mod/pitchperfect/submissionlist.php?cm='.$cm->id.'">View all submissions</a>';
}
echo '</div>';
if($course->format !== 'singleactivity'){
	echo '<a class="btn btn-secondary contbtn backbtn mt-5" href="'.$CFG->wwwroot.'/course/view.php?id='.$course->id.'">Back</a>';
}
echo $OUTPUT->footer();
