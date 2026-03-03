<?php
require_once('../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/resources/lib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');

$id = required_param('id', PARAM_INT); // Course ID.
$delete = optional_param('delete', '', PARAM_ALPHANUM); // Confirmation hash.

$course = $DB->get_record('pitchperfect_scenario', array('id' => $id), '*', MUST_EXIST);
// $coursecontext = context_course::instance($course->id);
$systemcontext = context_system::instance();

require_login();
$is_contentadmin = is_user_role(CONTENT_ADMIN_SHORT, $USER->id);
$is_contentcreator= is_user_role(CONTENT_CREATOR_SHORT, $USER->id);
$is_contentsubmitter= is_user_role(CONTENT_SUBMITTER_SHORT, $USER->id);
$allowdelete = false;
if($is_contentadmin || is_siteadmin()){
	$allowdelete = true;
}
if(!$allowdelete){
	print_error('cannotdeletecourse');
}
$PAGE->set_url('/mod/pitchperfect/deletescenario.php', array('id' => $id));
$PAGE->set_context($systemcontext);
$PAGE->set_pagelayout('admin');
$categoryurl = new moodle_url('/mod/pitchperfect/scenariolist.php', array());

// Check if we've got confirmation.
if ($delete === md5($course->timemodified)) {
    // We do - time to delete the course.
    require_sesskey();
    $strdeletingcourse = get_string("deletingcourse", "", $course->name);
    $PAGE->navbar->add($strdeletingcourse);
    $PAGE->set_title("$SITE->shortname: $strdeletingcourse");
    $PAGE->set_heading($SITE->fullname);

    echo $OUTPUT->header();
    echo $OUTPUT->heading('Deleted '.$course->name.'');
	$DB->delete_records_select('pitchperfect_scenario', 'id = ?', array($course->id));
	$DB->delete_records_select(
		'files',
		'contextid = ? AND component = ? AND filearea = ? AND itemid = ?',
		array(1, 'mod_pitchperfect', 'scenario', $course->id)
	);
    echo $OUTPUT->continue_button($categoryurl);
    echo $OUTPUT->footer();
    exit; // We must exit here!!!
}

$strdeletecheck = get_string("deletecheck", "", $course->name);

$PAGE->navbar->add($strdeletecheck);
$PAGE->set_title("$SITE->shortname: $strdeletecheck");
$PAGE->set_heading($SITE->fullname);
echo $OUTPUT->header();
$strdeletecoursecheck = 'Are you absolutely sure you want to completely delete this scenario?';
$message = "{$strdeletecoursecheck}<br /><br />{$course->name}";
$continueurl = new moodle_url('/mod/pitchperfect/deletescenario.php', array('id' => $course->id, 'delete' => md5($course->timemodified)));
$continuebutton = new single_button($continueurl, get_string('delete'), 'post');
echo $OUTPUT->confirm($message, $continuebutton, $categoryurl);
echo $OUTPUT->footer();
exit;
