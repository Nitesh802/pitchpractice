<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');
require_once("{$CFG->libdir}/completionlib.php");
// Course module id.
$id = optional_param('id', 0, PARAM_INT);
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

$PAGE->set_url('/mod/pitchperfect/submission.php', array('id' => $cm->id));
$PAGE->set_title(format_string($moduleinstance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($modulecontext); // Set the context
$PAGE->requires->css('/mod/pitchperfect/style.css?ver=1.0');
$PAGE->requires->jquery();

if (isset($_POST['submit'])) {
    $scenariotype = $_POST['ScenarioType'];
    $customerprofile = $_POST['CustomerProfileAndRole'];
    $previouscommunication = $_POST['PreviousCommunication'];
    $marketingleaddata = $_POST['MarketingLeadData'];
    $currentsituationandhistory = $_POST['CurrentSituationAndHistory'];
    $emailsubject = $_POST['subject'];
    $messagebody = $_POST['message'];
    $cid = $_POST['courseid'];
    $cmid = $_POST['cmid'];

	// After getting form data:
	// $detected_language = detect_language($messagebody . ' ' . $emailsubject);
	// $language_name = get_language_name($detected_language);
	
	// Replace the detection with:
	$user_lang = current_language(); // Gets user's Moodle language
	$lang_map = array(
		'de' => 'German',
		'en' => 'English', 
		'es' => 'Spanish',
		'fr' => 'French',
		'pt' => 'Portuguese',
		'ko' => 'Korean',
		'ja' => 'Japanese',
		'zh_cn' => 'Chinese'
	);
	$language_name = isset($lang_map[$user_lang]) ? $lang_map[$user_lang] : 'English';

	$post_data = "Scenario\nType: $scenariotype\n
	Customer Profile and Role\n$customerprofile\n
	Previous Communication\n$previouscommunication\n
	Marketing Lead Data\n$marketingleaddata\n
	Current Situation and History\n$currentsituationandhistory\n
	Content to evaluate\nSubject: $emailsubject\n$messagebody\n
	IMPORTANT: Provide ALL feedback, reasoning, and scoring explanations in $language_name language.\n";

	$formatted_json = json_encode([
		"input" => $post_data,
		"language" => $user_lang,
		"response_language" => $language_name
	], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $cc = curl_init();
    curl_setopt($cc, CURLOPT_URL, "https://pitch-perfect-api-production.up.railway.app/");
    curl_setopt($cc, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($cc, CURLOPT_CUSTOMREQUEST, 'POST');
	curl_setopt($cc, CURLOPT_HTTPHEADER, [
		'accept: application/json',
		'Content-Type: application/json; charset=utf-8',
		'Accept-Language: ' . $user_lang
	]);
    curl_setopt($cc, CURLOPT_POSTFIELDS, $formatted_json);

    $result = curl_exec($cc);
    if ($result === false) {
        echo 'cURL error: ' . curl_error($cc);
        curl_close($cc);
        return;
    }

    $error = curl_getinfo($cc, CURLINFO_HTTP_CODE);
    curl_close($cc);

    $decoded_result = json_decode($result, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('JSON decoding error: ' . json_last_error_msg());
        error_log('Response received: ' . $result);
        // echo 'error: ' . json_last_error_msg();
        // return;
		redirect(new \moodle_url('/mod/pitchperfect/submission.php?id='.$cmid), 'Please enter valid text.');
    }
	$DB->delete_records_select('pitchperfect_submissions', 'courseid = ? AND userid= ? AND cmid = ? ', array($cid, $USER->id, $cmid));
    $response = new stdClass();
    $response->userid = intval($USER->id);
    $response->courseid = intval($cid);
    $response->cmid = intval($cmid);
    $response->subject = $emailsubject;
    $response->message = $messagebody;
    $response->feedback = $decoded_result['feedback'] ?? null;
    $response->reasoning = $decoded_result['reasoning'] ?? null;
    $response->clarityandstructure = $decoded_result['scoring']['clarityAndStructureScore'] ?? 0;
    $response->customerrelevanceandinsight = $decoded_result['scoring']['customerRelevanceAndInsightScore'] ?? 0;
    $response->calladvancementandmomentum = $decoded_result['scoring']['callAdvancementAndMomentumScore'] ?? 0;
    $response->timemodified = time();

    $inid = $DB->insert_record('pitchperfect_submissions', $response);
	if($inid){
		// Update completion state
		$course = get_course($cid);
		$cm = get_coursemodule_from_id('pitchperfect', $cmid);
		$pp = $DB->get_record('pitchperfect', array('id'=> $cm->instance), '*', MUST_EXIST);
		$completion=new completion_info($course);
		if($completion->is_enabled($cm) && ($pp->completionsubmit || $pp->completiongrade || $pp->completionpassing)) {
			$completion->update_state($cm,COMPLETION_COMPLETE);
		}
	}
    redirect(new \moodle_url('/mod/pitchperfect/submission.php?id='.$cmid));
}

echo $OUTPUT->header();
echo '<div class="topbannerbox">
<div class="leftbox">
<p class="my-0">'.get_string('welcometo', 'mod_pitchperfect').'</p>
<h3>'.get_string('modulename', 'mod_pitchperfect').'</h3>
<span>'.get_string('feedbackgen', 'mod_pitchperfect').'</span>
</div>
<div class="rightbox">
<i class="fa-regular fa-stars" style="font-size: 70px; color: #fff"></i>
<!--img src="'.$CFG->wwwroot.'/mod/pitchperfect/pix/pitchperfect.svg"/-->
</div>
</div>';


$usersubmission = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=".$USER->id." AND courseid=".$cm->course." AND cmid=".$cm->id."");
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
if(!empty($usersubmission) && empty($edit)){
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
	echo '<div class="studentsubmissionafter">';
	echo '<div class="container">
			<div class="email-section">
				<div class="email-section-header-after mb-3" data-target=".email-section-content-after">
					<i class="fa-solid fa-chevron-right toggle-icon"></i>
					<h3 class="mb-0">'.get_string('scenario', 'mod_pitchperfect').'</h3>
				</div>     
				<div class="email-section-content-after" style="display:none;">
				<h5>'.get_string('profileandrole', 'mod_pitchperfect').'</h5>
				<p>'.$pr.'</p>
				<h5>'.get_string('prevcommunication', 'mod_pitchperfect').'</h5>
				<p>'.$pc.'</p>
				<h5>'.get_string('marketinglead', 'mod_pitchperfect').'</h5>
				<p>'.$ml.'</p>
				<h5>'.get_string('currsituation', 'mod_pitchperfect').'</h5>
				<p>'.$cs.'</p>
				</div>';
	if($OUTPUT->is_mobile()){
		echo '<div class="email-section-header mb-3" data-target=".email-section-content">
						<i class="fa-solid fa-chevron-right toggle-icon"></i>
						<h3 class="mb-0">'.get_string('youremail', 'mod_pitchperfect').'</h3>
					</div>
					<div class="email-section-content" style="display:none;">';
	}else{
		echo '<div class="email-section-header mb-3" data-target=".email-section-content">
				<i class="fa-solid fa-chevron-down toggle-icon"></i>
				<h3 class="mb-0">'.get_string('youremail', 'mod_pitchperfect').'</h3>
			</div>
			<div class="email-section-content">';
	}
	echo '<div>
			<p class="mb-0">'.get_string('subject', 'mod_pitchperfect').':</p>
			<p class="my-0">'.$usersubmission->subject.'</p>
		</div>
		<div>
			<p class="my-0">'.get_string('email', 'mod_pitchperfect').':</p>
			<p class="mb-0" style="white-space:pre-line;">'.$usersubmission->message.'</p>
		</div>';
	if($moduleinstance->revisesubmission){
		echo '<div>
		<a href="'.$CFG->wwwroot.'/mod/pitchperfect/submission.php?id='.$cm->id.'&edit=1" class="btn" id="id_cancel" style="padding:11px 16px;">'.get_string('edit', 'mod_pitchperfect').' <i class="fa-light fa-pen pl-1"></i></a>
		</div>';
	}
	echo '</div>
			</div>
			<div class="scenario-section">';
	if($moduleinstance->gradetype == 1){
		echo '<div class="scoringcontainer">
			<div class="totalscorecontainer mb-5">
			<h3 class="my-0">'.get_string('overallassessment','mod_pitchperfect').'</h3>
			<span class="d-none totalscore '.strtolower($tstext).'">'.$totalper.'%</span>
			</div>
			<div class="indiscorecontainer">
				<div class="indiscore">
					<p class="title my-0">'.get_string('clarity', 'mod_pitchperfect').'</p>
					'.$cstext.'
				</div>
				<div class="indiscore">
					<p class="title my-0">'.get_string('relevance', 'mod_pitchperfect').'</p>
				'.$citext.'
				</div>
				<div class="indiscore">
					<p class="title my-0">'.get_string('value', 'mod_pitchperfect').'</p>
				'.$cmtext.'
				</div>
			</div>
		</div>';
	}				
	echo '<div class="feedbackcontainer">
					<h3>'.get_string('feedback', 'mod_pitchperfect').'</h3>
					<p style="white-space:pre-line;">'.$usersubmission->feedback.'</p>
				</div>';
	if(check_reasoning_role()){
		echo '<span class="seereasoning">'.get_string('seereasoning', 'mod_pitchperfect').'</span>
		<div class="reasoningcontainer" style="display:none;">
			<h3>'.get_string('reasoning', 'mod_pitchperfect').'</h3>
            <div class="totalscorecontainer my-5">
                <h3 class="my-0">'.get_string('scoring','mod_pitchperfect').'</h3>
                <span class="totalscore ' . strtolower($tstext) . '">' . round($totalper) . '%</span>
            </div>
			<p style="white-space:pre-line;">'.$usersubmission->reasoning.'</p>
		</div>
		<span class="hidereasoning" style="display:none;">'.get_string('hidereasoning', 'mod_pitchperfect').'</span>';
	}
	echo '</div></div>';
	echo '</div>';
}else{
	$usersub = (!empty($usersubmission) && isset($usersubmission->subject)) ? $usersubmission->subject : '';
	$usermsg = (!empty($usersubmission) && isset($usersubmission->message)) ? $usersubmission->message : '';
	$langg_map = array(
			'de' => 'German',
			'en' => 'English', 
			'es' => 'Spanish',
			'fr' => 'French',
			'pt' => 'Portuguese',
			'ko' => 'Korean',
			'ja' => 'Japanese',
			'zh_cn' => 'Chinese'
		);
	$profileurl = $CFG->wwwroot . '/local/custompages/editprofile.php';
	$lnote = get_string('profile_language_note', 'mod_pitchperfect', [
		'language' => $langg_map[$USER->lang],
		'profileurl' => $profileurl
	]);
	/****************************Student before submission************************/
	echo '<div class="studentsubmissionbefore">';
	echo '    <div class="container">
			<div class="email-section">
				<p style="color: #3C3C3C;font-size: 15px;">'.get_string('submitmsginfo', 'mod_pitchperfect').'</p>
				<p style="color: #3C3C3C;font-size: 15px;">'.$lnote.'</p>
				<div class="email-section-header mb-3" data-target=".email-section-content">
					<i class="fa-solid fa-chevron-down toggle-icon"></i>
					<h3 class="mb-0">'.get_string('youremail','mod_pitchperfect').'</h3>
				</div>
				<div class="email-section-content">
				<form method="post" action="">
				<div class="subjectcontainer">
				<label for="subject">'.get_string('subject','mod_pitchperfect').'</label>
				<input type="text" id="subject" name="subject" value="'.$usersub.'">
				</div>
				<div class="msgcontainer">
				<label for="message">'.get_string('message','mod_pitchperfect').'</label>
				<textarea id="message" name="message">'.$usermsg.'</textarea>
				</div>
				<div class="text-right">
				<input type="hidden" name="courseid" value="'.$cm->course.'">
				<input type="hidden" name="cmid" value="'.$cm->id.'">
				<input type="hidden" name="ScenarioType" value="Email prospecting">
				<input type="hidden" name="CustomerProfileAndRole" value="'.$pr.'">
				<input type="hidden" name="PreviousCommunication" value="'.$pc.'">
				<input type="hidden" name="MarketingLeadData" value="'.$ml.'">
				<input type="hidden" name="CurrentSituationAndHistory" value="'.$cs.'">
				<button onclick="spinner()" type="submit" name="submit" class="btn btn-primary">'.get_string('submit').' <i class="fa-light fa-stars pl-1"></i></button>
				</div>
				</form>
			</div>
			</div>

			<div class="scenario-section">
				<h3>'.get_string('scenario','mod_pitchperfect').'</h3>
				<h5>'.get_string('profileandrole','mod_pitchperfect').'</h5>
				<p>'.$pr.'</p>
				<h5>'.get_string('prevcommunication','mod_pitchperfect').'</h5>
				<p>'.$pc.'</p>
				<h5>'.get_string('marketinglead','mod_pitchperfect').'</h5>
				<p>'.$ml.'</p>
				<h5>'.get_string('currsituation','mod_pitchperfect').'</h5>
				<p>'.$cs.'</p>';
				
			$fs = get_file_storage();
			$itemid = 0;
			$files = $fs->get_area_files(
				$modulecontext->id, 
				'mod_pitchperfect', 
				'content', 
				$itemid, 
				'sortorder, id',  // adjust sorting if you like
				false
			);
			if(!empty($files)){
				echo '<h5>Files</h5>';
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
			}
			echo '</div>';			
			echo '</div>';
			echo '</div>';
}
if($course->format !== 'singleactivity'){
	echo '<div class="my-5" style="max-width: 1200px;margin: 0 auto;"><a class="btn btn-secondary contbtn backbtn" href="'.$CFG->wwwroot.'/course/view.php?id='.$cm->course.'">'.get_string('back').'</a></div>';
}
/****************************Student after submission************************/
echo '<div class="loader">
<div class="loading">
 </div>
 <div id="analyzing"> '.get_string('analyzeemail','mod_pitchperfect').'
<br><br>
'.get_string('submitmsg','mod_pitchperfect').'
</div>';
/*
echo '<div class="loader">
<div class="loading">

</div>
<div id="analyzing"> Analyzing your email…
<br><br>
Your message is being evaluated across key sales techniques, engagement strategies, and best practices that drive real results. This only takes a moment—stand by for your personalized assessment and actionable insights!
</div></div>;'
*/
function detect_language($text) {
    $clean_text = strip_tags($text);
    $clean_text = preg_replace('/\s+/', ' ', trim($clean_text));
    
    // Korean (Hangul)
    if (preg_match('/[\x{AC00}-\x{D7AF}]/u', $clean_text)) {
        return 'ko';
    }
    // Japanese (Hiragana, Katakana, Kanji)
    if (preg_match('/[\x{3040}-\x{309F}\x{30A0}-\x{30FF}]/u', $clean_text)) {
        return 'ja';
    }
    // Chinese (Simplified/Traditional)
    if (preg_match('/[\x{4E00}-\x{9FFF}]/u', $clean_text)) {
        return 'zh-cn';
    }
    // German (check for specific characters)
    if (preg_match('/[äöüßÄÖÜ]/u', $clean_text)) {
        return 'de';
    }
    // French (check for specific characters)
    if (preg_match('/[àâäçèéêëîïôùûüÿœæÀÂÄÇÈÉÊËÎÏÔÙÛÜŸŒÆ]/u', $clean_text)) {
        return 'fr';
    }
    // Spanish (check for specific characters)
    if (preg_match('/[áéíóúñÁÉÍÓÚÑ¿¡]/u', $clean_text)) {
        return 'es';
    }
    // Portuguese (check for specific characters)
    if (preg_match('/[àáâãçéêíóôõúÀÁÂÃÇÉÊÍÓÔÕÚ]/u', $clean_text)) {
        return 'pt';
    }
    
    // Default to English
    return 'en';
}

function get_language_name($lang_code) {
    $languages = array(
        'de' => 'German',
        'en' => 'English',
        'es' => 'Spanish',
        'fr' => 'French',
        'pt' => 'Portuguese',
        'ko' => 'Korean',
        'ja' => 'Japanese',
        'zh-cn' => 'Chinese'
    );
    
    return isset($languages[$lang_code]) ? $languages[$lang_code] : 'English';
}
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
