<?php
require_once('../../config.php');
require_once($CFG->dirroot.'/local/resources/lib.php');
require_once($CFG->dirroot.'/mod/pitchperfect/lib.php');
global $USER, $CFG, $PAGE, $OUTPUT;
$cmid = optional_param('cm', 0, PARAM_INT);
$pageno = optional_param('page', 0, PARAM_INT);
$pageno = optional_param('p', $pageno, PARAM_INT);
$pagesize = optional_param('s', 0, PARAM_INT);
$sortorder = optional_param('o', null, PARAM_INT);
$page_custom       = optional_param('page', 0, PARAM_INT);//Added by Nitesh
$page = optional_param('page', 0, PARAM_INT);   // which page to show
$perpage = optional_param('perpage', 10, PARAM_INT);
$sort         = optional_param('sort', 'timemodified', PARAM_ALPHANUM); //Added by Nitesh
$dir          = optional_param('dir', '', PARAM_ALPHA); //Added by Nitesh
$url = new moodle_url('/mod/pitchperfect/submissionlist.php', ['cm' => $cmid]);
if (!empty($sort)) {
$url->param('sort', $sort);
}
if (!empty($dir)) {
$url->param('dir', $dir);
}
$PAGE->set_url($url);
$syscontext = context_system::instance();
$PAGE->set_context($syscontext);
$PAGE->set_pagelayout('taghub');
$PAGE->set_title('Submission List');
$PAGE->requires->css(new moodle_url($CFG->wwwroot . '/local/resources/style.css'), true);
$PAGE->requires->css(new moodle_url($CFG->wwwroot . '/mod/pitchperfect/style.css'), true);

require_login();
echo $OUTPUT->header();
echo $OUTPUT->heading('Submissions', 1, 'resourcelistheading');


$columndir_nottime = '';
$dir_icon = '';
$icon_fullname = '';
$icon_timecreated = '';
$icon_score = '';
$icon_status = '';
if($sort == 'timecreated' && !empty($dir)){
	$columndir = ($dir == "ASC") ? "DESC": "ASC";
	$columndir_nottime = $dir == "ASC" ? "DESC":"ASC";
	${"icon_" . $sort} = ($dir == "ASC") ? '<i class="icon fas fa-sort-asc fa-fw iconsort" title="Ascending"></i>' : '<i class="icon fas fa-sort-desc fa-fw iconsort" title="Descending"></i>';
}else{
	$columndir = "ASC";
	$columndir_nottime = "DESC";
	if(!empty($dir)){
		$columndir_nottime = $dir == "ASC" ? "DESC":"ASC";
		${"icon_" . $sort} = ($dir == "ASC") ? '<i class="icon fas fa-sort-asc fa-fw iconsort" title="Ascending"></i>' : '<i class="icon fas fa-sort-desc fa-fw iconsort" title="Descending"></i>';
	}
}

echo '<div id="topictable" class="pitchsubmissiontable">';
echo '<div class="topictable_head">
<div class="topictable_col1 my-auto"><a href="'.$CFG->wwwroot.'/mod/pitchperfect/submissionlist.php?cm='.$cmid.'&sort=fullname&dir='.$columndir_nottime.'">Username</a>'.$icon_fullname.'</div>
<div class="topictable_col2 my-auto"><a href="'.$CFG->wwwroot.'/mod/pitchperfect/submissionlist.php?cm='.$cmid.'&sort=status&dir='.$columndir_nottime.'">Status</a>'.$icon_status.'</div>
<div class="topictable_col3 my-auto">Scenario Instruction</div>
<div class="topictable_col4 my-auto">Text Submission</div>
<div class="topictable_col5 my-auto">Feedback</div>
<div class="topictable_col6 my-auto"><a href="'.$CFG->wwwroot.'/mod/pitchperfect/submissionlist.php?cm='.$cmid.'&sort=score&dir='.$columndir_nottime.'">Score</a>'.$icon_score.'</div>
<div class="topictable_col6 my-auto"></div>
</div>';

$cm = get_coursemodule_from_id('pitchperfect', $cmid, 0, false, MUST_EXIST);
$results_per_page =20;
$limit = 0;
$countreq = get_submission_data($cm, true, $sort, $dir, $limit);
$records = get_submission_data($cm, false, $sort, $dir, $limit, $page_custom);
$rowfrom =  ($page_custom*$results_per_page);
$number_of_page = ceil ($countreq / $results_per_page);
// $records = array_slice($allreq, $rowfrom, $results_per_page);
if($records){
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
		$shortmsg = '';
		$shortfeed  = '';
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
		if (!empty($escapedscen)) {
			if (strlen($escapedscen) > 320) {
				$shortscen = substr($escapedscen, 0, 320) . '...';
			} else {
				$shortscen = $escapedscen;
			}
		}
		$escapedmsg = htmlspecialchars($record->message, ENT_QUOTES, 'UTF-8');
		if (!empty($escapedmsg)) {
			if (strlen($escapedmsg) > 320) {
				$shortmsg = substr($escapedmsg, 0, 320) . '...';
			} else {
				$shortmsg = $escapedmsg;
			}
		}
		$escapedfeed = htmlspecialchars($record->feedback, ENT_QUOTES, 'UTF-8');
		if (!empty($escapedfeed)) {
			if (strlen($escapedfeed) > 320) {
				$shortfeed = substr($escapedfeed, 0, 320) . '...';
			} else {
				$shortfeed = $escapedfeed;
			}
		}
		echo '<div class="topictable_row maindiss_row rowuser_'.$user->id.'">
		<div class="topictable_col1">
		<img src="'.$userimgpic.'" class="avatar busted ml-2" />
		<a href="/mod/pitchperfect/allsubmissions.php?id='.$cm->id.'&userid='.$user->id.'" class="mtv_user">'.ucfirst(fullname($user)).'</a>
		</div>
		<div class="topictable_col2 my-auto"><a href="/mod/pitchperfect/allsubmissions.php?id='.$cm->id.'&userid='.$user->id.'" class="'.$record->status.'">'.$substatus.'</a></div>
		<div class="topictable_col3 my-auto scenario"><span data-toggle="popover" data-title="" data-html=true data-content="'.$shortscen.'">'.$scenario.'</span></div>
		<div class="topictable_col4 my-auto textsubmission"><a href="/mod/pitchperfect/allsubmissions.php?id='.$cm->id.'&userid='.$user->id.'" data-toggle="popover" data-title="" data-html=true data-content="'.$shortmsg.'">'.$message.'</a></div>
		<div class="topictable_col5 my-auto feedback"><a href="/mod/pitchperfect/allsubmissions.php?id='.$cm->id.'&userid='.$user->id.'" data-toggle="popover" data-title="" data-html=true data-content="'.$shortfeed.'">'.$feedback.'</a></div>
		<div class="topictable_col6 my-auto"><span class="scoretype '.strtolower($tstext).'">'.$finalscore.'</span></div>';
		echo '<div class="topictable_col6 my-auto">';
		if ($record->status == 'submitted'){
			echo '<i title="Delete Submission" class="fa-light fa-trash mt-0 deletesub" data-user='.$user->id.' data-cm='.$cm->id.' data-course='.$cm->course.'></i>';
		}
		echo '</div>';
		echo '</div>';
	}
}else{
	echo '<div class="mx-auto mt-5 w-100 text-center">No scenario</div>';
	echo '<style>#page-local-resources-resourceslist  #topictable .topictable_head{display:none;}</style>';
}
echo '</div>';
echo '<div class="my-5" style="max-width: 1200px;margin: 0 auto;display: flex;justify-content: space-between;">
<a class="btn btn-secondary contbtn backbtn" href="'.$CFG->wwwroot.'/course/view.php?id='.$cm->course.'">'.get_string('back').'</a>
<a class="btn btn-secondary contbtn backbtn" href="'.$CFG->wwwroot.'/mod/pitchperfect/submissionexport.php?cm='.$cm->id.'">Export CSV</a>
</div>';
$paginationurl = $PAGE->url;
$paginationurl->remove_params('page');
echo $OUTPUT->paging_bar($countreq, $page, $results_per_page, $paginationurl); 

function get_submission_data($cm, $count, $sort, $dir, $limit,$page=0){
	global $CFG,$DB,$USER;
	$items = array();
	$order = 'ORDER BY ps.timemodified DESC';
	if($sort == 'name'){
		$order = 'ORDER BY ps.name '.$dir;
	}
	$results_per_page = 20;
	$rowfrom =  ($page*$results_per_page);
	$limitcon = ($count) ? "" : "LIMIT $rowfrom, $results_per_page";
	$moduleinstance = $DB->get_record('pitchperfect', array('id' => $cm->instance), '*');
	$coursecontext = \context_course::instance($cm->course);
	$enrolled_users = get_enrolled_users($coursecontext);
	// $records = $DB->get_records_sql("SELECT ps.*, u.id as uid, u.firstname as firstname, u.lastname as lastname FROM {pitchperfect_submissions} as ps INNER JOIN {user} as u ON ps.userid = u.id WHERE ps.cmid > 0 $order $limitcon");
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
	if($sort == 'fullname' && ($dir == 'DESC' || empty($dir))){
		uasort($items, function($firstItem, $secondItem) {
			$timeStamp1 = $firstItem->fullname;
			$timeStamp2 = $secondItem->fullname;
			return strcmp($timeStamp2, $timeStamp1);
		});
	}
	if($sort == 'fullname' && $dir == 'ASC'){
		uasort($items, function($firstItem, $secondItem) {
			$timeStamp1 = $firstItem->fullname;
			$timeStamp2 = $secondItem->fullname;
			return strcmp($timeStamp1, $timeStamp2);
		});
	}	
	if($sort == 'status' && ($dir == 'DESC' || empty($dir))){
		uasort($items, function($firstItem, $secondItem) {
			$timeStamp1 = $firstItem->status;
			$timeStamp2 = $secondItem->status;
			return strcmp($timeStamp2, $timeStamp1);
		});
	}
	if($sort == 'status' && $dir == 'ASC'){
		uasort($items, function($firstItem, $secondItem) {
			$timeStamp1 = $firstItem->status;
			$timeStamp2 = $secondItem->status;
			return strcmp($timeStamp1, $timeStamp2);
		});
	}
	if($sort == 'score' && ($dir == 'DESC' || empty($dir))){
		uasort($items, function($firstItem, $secondItem) {
			$timeStamp1 = $firstItem->score;
			$timeStamp2 = $secondItem->score;
			return strcmp($timeStamp2, $timeStamp1);
		});
	}
	if($sort == 'score' && $dir == 'ASC'){
		uasort($items, function($firstItem, $secondItem) {
			$timeStamp1 = $firstItem->score;
			$timeStamp2 = $secondItem->score;
			return strcmp($timeStamp1, $timeStamp2);
		});
	}
	if (!$limit) {
		$limit = count($items);
	}
	if($count){
		$items = count($items);
	} else{
		$items = array_slice($items, $rowfrom, $results_per_page);
	}
	return $items;

}
$arguments = array(
);
$PAGE->requires->js_call_amd('mod_pitchperfect/deletesubmission', 'init', $arguments);
echo $OUTPUT->footer();

?>
