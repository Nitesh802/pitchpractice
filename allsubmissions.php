<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');
require_once("{$CFG->libdir}/completionlib.php");
// Course module id.
$id = optional_param('id', 0, PARAM_INT);
$uid = optional_param('userid', 0, PARAM_INT);
$edit = optional_param('edit', 0, PARAM_INT);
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
$modulecontext = context_module::instance($cm->id); // Correctly set context
require_login($course, false, $cm); // Authenticate user

$PAGE->set_url('/mod/pitchperfect/allsubmissions.php', array('id' => $cm->id));
$PAGE->set_title(format_string($moduleinstance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($modulecontext); // Set the context
$PAGE->requires->css('/mod/pitchperfect/style.css?ver=1.1');
$PAGE->requires->jquery();

echo $OUTPUT->header();
$currentuser = $DB->get_record_sql("SELECT * FROM {user} WHERE id=".$uid."");
$userimgpic = \theme_remui\utility::get_user_picture($currentuser, 50);
echo '<div class="topbannerbox allsubmissionsheader justify-content-between">
<div class="subheader">
<div class="assignmentinfo">
	<a href="/course/view.php?id='.$course->id.'">Course: '.$course->fullname.'</a>
	<div>
	<a href="/mod/pitchperfect/view.php?id='.$cm->id.'">Assignment: '.$cm->name.'</a>
	<a href="/course/modedit.php?update='.$cm->id.'&return=1"><i class="icon fa-light fa-gear " title="Edit settings" aria-label="Edit settings"></i></a>
	</div>
	<a href="/mod/pitchperfect/submissionlist.php?cm='.$cm->id.'">View all submissions</a>
</div>
<div class="userdetails align-items-center d-flex">
	<a href="/user/view.php?id='.$uid.'">
	<img src="'.$userimgpic.'" class="img-rounded" height="55" role="presentation"> 
	<div>
	<span class="userfullname">'.fullname($currentuser).'</span>
	<em class="nowrap emailid"><small> '.$currentuser->email.' </small></em>
	</div>
	</a>
</div>
<div class="userfilter" data-region="user-selector">';
echo '<a href="#previous" data-action="previous-user" aria-label="'.get_string('previoususer', 'mod_assign').'" title="'.get_string('previoususer', 'mod_assign').'"><i class="fa-light fa-caret-left text-white"></i></a>';
echo '<span data-region="input-field">
    <label for="change-user-select" class="sr-only">'.get_string('changeuser', 'mod_assign').'</label>
    <select id="change-user-select" data-action="change-user" data-currentuserid='.$USER->id.' data-cmid='.$cm->id.' data-assignmentid='.$cm->instance.' data-selected='.$uid.'></select>
</span>';
echo '<a href="#next" data-action="next-user" aria-label="'.get_string('nextuser', 'mod_assign').'" title="'.get_string('nextuser', 'mod_assign').'"><i class="fa-light fa-caret-right text-white"></i></a>
<br>';
echo '<a href="#" data-region="user-filters" id="toggle-filters" title="'.get_string('changefilters', 'mod_assign').'">
    <span class="accesshide">
		Submitted
    </span>
	<i class="fa-light fa-bars-filter pt-1"></i>
</a>';
$filters = ['0' => 'No Filter','submitted' => 'Submitted', 'notsubmitted' => 'Not Submitted'];
echo '<div data-region="configure-filters" id="filter-configuration" class="card card-large p-2">
    <form>
        <span class="row px-3 py-1">
            <label class="text-right w-25 p-2 m-0" for="filter-general" style="visibility:hidden;">
                '.get_string('filter', 'mod_assign').'
            </label>
            <select name="filter" class="custom-select w-50" id="filter-general">';
			// $currentstatus = get_user_preferences('pitchperfect_statusfilter', '');
			$currentstatus = '';
            foreach($filters as $key => $value){
				$selected = ($currentstatus == $key) ? 'selected="selected"' : '';
                echo '<option value='.$key.' '.$selected.'> '.$value.' </option>';
            }
echo '</select>
        </span>
    </form>
</div>';
echo '</div>
</div>
</div>';


$usersubmission = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=".$uid." AND courseid=".$cm->course." AND cmid=".$cm->id."");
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
/****************************Student after submission************************/
if(!empty($usersubmission)){
	$totalscore = $usersubmission->clarityandstructure + $usersubmission->customerrelevanceandinsight + $usersubmission->calladvancementandmomentum;
	$totalper = ($totalscore/30)*100;
	$csscore = ($usersubmission->clarityandstructure / 10) * 100;
	$ciscore = ($usersubmission->customerrelevanceandinsight / 10) * 100;
	$cmscore = ($usersubmission->calladvancementandmomentum / 10) * 100;

	// Categorize scores
	$tstext = categorizeTotalScore($totalper);
	$cstext = categorizeScore($csscore);
	$citext = categorizeScore($ciscore);
	$cmtext = categorizeScore($cmscore);
	echo '<div class="studentsubmissionafter mb-5">';
	echo '    <div class="container">
			<div class="email-section">
				<div class="email-section-header-after mb-3" data-target=".email-section-content-after">
					<i class="fa-solid fa-chevron-down toggle-icon"></i>
					<h3 class="mb-0">Scenario</h3>
				</div>     
				<div class="email-section-content-after px-0">
				<h5>Customer Profile And Role</h5>
				<p>'.$pr.'</p>
				<h5>Previous Communication</h5>
				<p>'.$pc.'</p>
				<h5>Marketing Lead Data</h5>
				<p>'.$ml.'</p>
				<h5>Current Situation And History</h5>
				<p>'.$cs.'</p>
				</div>			
				<div class="email-section-header mb-3" data-target=".email-section-content">
					<i class="fa-solid fa-chevron-down toggle-icon"></i>
					<h3 class="mb-0">Submission</h3>
				</div>
				<div class="email-section-content px-0">
					<div>
						<p class="mb-0">Subject:</p>
						<p class="my-0">'.$usersubmission->subject.'</p>
					</div>
					<div>
						<p class="my-0">Email:</p>
						<p class="mb-0" style="white-space:pre-line;">'.$usersubmission->message.'</p>
					</div>';
/* 	if($moduleinstance->revisesubmission){
		echo '<div>
		<a href="'.$CFG->wwwroot.'/mod/pitchperfect/submission.php?id='.$cm->id.'&edit=1" class="btn" id="id_cancel" style="padding:11px 16px;">Edit <i class="fa-light fa-pen pl-1"></i></a>
		</div>';
	} */
	echo '</div>
			</div>
			<div class="scenario-section">';
			// <span class="scoretype '.strtolower($cstext).'">'.$cstext.'</span>
	if($moduleinstance->gradetype == 1){
		echo '<div class="scoringcontainer">
			<div class="totalscorecontainer mb-5">
			<h3 class="my-0">'.get_string('overallassessment','mod_pitchperfect').'</h3>
			<span class="d-none totalscore '.strtolower($tstext).'">'.$totalper.'%</span>
			</div>
			<div class="indiscorecontainer">
				<div class="indiscore">
					<p class="title my-0">Clarity and Structure</p>
					'.$cstext.'
				</div>
				<div class="indiscore">
					<p class="title my-0">Customer Relevance and Insight</p>
					'.$citext.'
				</div>
				<div class="indiscore">
					<p class="title my-0">Call Advancement and Momentum</p>
					 '.$cmtext.'
				</div>
			</div>
		</div>';
	}				
	echo '<div class="feedbackcontainer">
					<h3>Feedback</h3>
					<p style="white-space:pre-line;">'.$usersubmission->feedback.'</p>
				</div>';
	if(check_reasoning_role()){
		echo '<span class="seereasoning">See Reasoning</span>
		<div class="reasoningcontainer" style="display:none;">
			<h3>Reasoning</h3>
            <div class="totalscorecontainer my-5">
                <h3 class="my-0">'.get_string('scoring','mod_pitchperfect').'</h3>
                <span class="totalscore ' . strtolower($tstext) . '">' . round($totalper) . '%</span>
            </div>
			<p style="white-space:pre-line;">'.$usersubmission->reasoning.'</p>
		</div>
		<span class="hidereasoning" style="display:none;">Hide Reasoning</span>';
	}
	echo '</div></div>';
	echo '</div>';
}else{
		echo '<div class="studentsubmissionafter mb-5">';
	echo '<div class="container">No attempt</div>';
	echo '</div>';
}
echo '<div class="" style="visibility:hidden;max-width: 1200px;margin: 0 auto;"><a class="btn btn-secondary contbtn backbtn" href="'.$CFG->wwwroot.'/mod/pitchperfect/submissionlist.php?cm='.$cm->id.'">Back</a></div>';
/****************************Student after submission************************/
echo '<div class="loader">
  <div class="loading">
  </div>
</div>';
echo '<script>
    function spinner() {
        document.getElementsByClassName("loader")[0].style.display = "block";
    }
</script>';
$arguments = array(
	'userid' => $USER->id
);
$PAGE->requires->js_call_amd('mod_pitchperfect/custom', 'init', $arguments);
echo $OUTPUT->footer();
