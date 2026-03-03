<?php	
require_once('../../config.php');
global $USER,$CFG,$DB;
require_once("$CFG->libdir/excellib.class.php");
require_once($CFG->dirroot.'/local/resources/lib.php');
require_once($CFG->dirroot.'/mod/pitchperfect/lib.php');
$cmid = optional_param('cm', 0, PARAM_INT);
$title = 'submission_list';
$table = new html_table();
$table->head = array('Username','Status','Date', 'Scenario Introduction', 'Text Submission', 'Feedback','Score');
$row = array();
$cm = get_coursemodule_from_id('pitchperfect', $cmid, 0, false, MUST_EXIST);
$records = get_submission_data($cm, false, $sort, $dir, $limit);
foreach($records as $record){
		$user = core_user::get_user($record->id);
		$userimg = new user_picture($user);
		$userimg->size = 50;
		$userimgpic = $userimg->get_url($PAGE);
		$substatus = ($record->status == 'submitted') ? 'Submitted' : 'Not Submitted';
		$mixscenario = $record->pr.'</br>'.$record->pc.'</br>'.$record->ml.'</br>'.$record->cs;
		$scenar = strip_tags($mixscenario);
		$msg = strip_tags($record->message);
		$feed = strip_tags($record->feedback);
		if (\core_text::strlen($scenar) < 26) {
			$scenario = $scenar;
		}else{
			$scenario = \core_text::substr($scenar, 0, 26). '...';
		}			
		if (\core_text::strlen($msg) < 26) {
			$message = $msg;
		}else{
			$message = \core_text::substr($msg, 0, 26). '...';
		}		
		if (\core_text::strlen($feed) < 26) {
			$feedback = $feed;
		}else{
			$feedback = \core_text::substr($feed, 0, 26). '...';
		}		
		$score = ($record->score) ? ($record->score/30)*100 : (($record->status == 'submitted') ? '0' : '');
		$finalscore = ($record->status == 'notsubmitted') ? '' : round($score).'%';
		$scoretype = ($finalscore) ? categorizeScore($score) : '';
		$tstext = ($score != '') ? categorizeTotalScore($score) : '';
		$escapedscen = htmlspecialchars($mixscenario, ENT_QUOTES, 'UTF-8');
		$escapedmsg = htmlspecialchars($record->message, ENT_QUOTES, 'UTF-8');
		$escapedfeed = htmlspecialchars($record->feedback, ENT_QUOTES, 'UTF-8');
		$date = ($record->status == 'submitted') ? userdate($record->timemodified,'%m-%d-%y') : '';
		$table->data[] = [ucfirst(fullname($user)),$substatus, $date, strip_tags($mixscenario), strip_tags($record->message), $record->feedback, $finalscore];
}
$filename = $title."_report_".userdate(time(),'%m-%d-%y');
$workbook = new MoodleExcelWorkbook($filename);
$workbook->send($filename);
$worksheet = $workbook->add_worksheet($filename);
$boldformat = $workbook->add_format();
$boldformat->set_bold(true);
$row = $col = 0;
foreach ($table->head as $colname) {
$worksheet->write_string($row, $col++, $colname, $boldformat);
}
$row++; $col = 0;
foreach ($table->data as $entry) {
	foreach ($entry as $value) {
		$worksheet->write_string($row, $col++, $value);
	}
	$row++; $col = 0;
}
$workbook->close();

function get_submission_data($cm, $count, $sort, $dir, $limit,$page=0){
	global $CFG,$DB,$USER;
	$items = array();
	$moduleinstance = $DB->get_record('pitchperfect', array('id' => $cm->instance), '*');
	$coursecontext = \context_course::instance($cm->course);
	$enrolled_users = get_enrolled_users($coursecontext);
	foreach($enrolled_users as $singleuser){
		$scenario = get_pitchperfect_scenario($moduleinstance,$cm);
		if(!empty($scenario)){
			$pr = str_replace('"','&quot;',strip_tags($scenario['profileandrole']));
			$pc = str_replace('"','&quot;',strip_tags($scenario['previouscommunication']));
			$ml = str_replace('"','&quot;',strip_tags($scenario['marketinglead']));
			$cs = str_replace('"','&quot;',strip_tags($scenario['currentsituation']));
		}else{
			$pr = '';
			$pc = '';
			$ml = '';
			$cs = '';
		}
		$singleuser->pr = (!empty($pr)) ? '<h5>Customer Profile And Role</h5><p>'.$pr.'</p>' : '';
		$singleuser->pc = (!empty($pc)) ? '<h5>Previous Communication</h5><p>'.$pc.'</p>' : '';
		$singleuser->ml = (!empty($pc)) ? '<h5>Marketing Lead Data</h5><p>'.$ml.'</p>' : '';
		$singleuser->cs = (!empty($pc)) ? '<h5>Current Situation And History</h5><p>'.$cs.'</p>' : '';
		if($statussql = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=".$singleuser->id." AND courseid=".$cm->course." AND cmid=".$cm->id."")){
			$singleuser->status = 'submitted';
			$singleuser->message = $statussql->message;
			$singleuser->feedback = $statussql->feedback;
			$singleuser->score = $statussql->clarityandstructure + $statussql->customerrelevanceandinsight + $statussql->calladvancementandmomentum;
		}else{
			$singleuser->status = 'notsubmitted';
			$singleuser->message = '';
			$singleuser->feedback = '';
			$singleuser->score = '';
		}
		if($moduleinstance->gradetype == 1){
			$singleuser->hasscore = 1;
		}else{
			$singleuser->hascore = 0;
		}
		$singleuser->fullname = $singleuser->firstname.' '.$singleuser->lastname;
		$items[] = $singleuser;
	}
	return $items;

}
exit();