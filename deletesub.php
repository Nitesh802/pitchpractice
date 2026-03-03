<?php
define('AJAX_SCRIPT', true);
require('../../config.php');
require_once("{$CFG->libdir}/completionlib.php");
require_sesskey();
$uid = required_param('uid', PARAM_INT);
$cmid = required_param('cmid', PARAM_INT);
$cid = required_param('cid', PARAM_INT);

$module = $DB->get_record('course_modules', array('id'=> $cmid), '*', MUST_EXIST);
$pp = $DB->get_record('pitchperfect', array('id'=> $module->instance), '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('pitchperfect', $module->instance, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id'=> $cid), '*', MUST_EXIST);

$DB->delete_records('pitchperfect_submissions', ['userid' => $uid, 'courseid' => $cid, 'cmid' => $cmid]);

// Update completion state
$completion=new completion_info($course);
if($completion->is_enabled($cm) && ($pp->completionsubmit || $pp->completiongrade || $pp->completionpassing)) {
	$completion->update_state($cm, COMPLETION_INCOMPLETE, $uid);
}

echo $uid;
die;
?>