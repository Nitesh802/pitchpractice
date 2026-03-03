<?php
define('AJAX_SCRIPT', true);
require_once('../../config.php');
require_once($CFG->dirroot . '/mod/pitchperfect/lib.php');
require_sesskey();

$uid = required_param('userid', PARAM_INT);
$cmid = required_param('cmid', PARAM_INT);
global $DB;

$cm = get_coursemodule_from_id('pitchperfect', $cmid);
$moduleinstance = $DB->get_record('pitchperfect', array('id' => $cm->instance), '*', MUST_EXIST);
$usersubmission = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid = ? AND courseid = ? AND cmid = ?", [$uid, $cm->course, $cm->id]);

$scenario = get_pitchperfect_scenario($moduleinstance, $cm);

// Initialize variables
$pr = !empty($scenario) ? str_replace('"', '&quot;', strip_tags($scenario['profileandrole'])) : '';
$pc = !empty($scenario) ? str_replace('"', '&quot;', strip_tags($scenario['previouscommunication'])) : '';
$ml = !empty($scenario) ? str_replace('"', '&quot;', strip_tags($scenario['marketinglead'])) : '';
$cs = !empty($scenario) ? str_replace('"', '&quot;', strip_tags($scenario['currentsituation'])) : '';

// Start output buffering
ob_start();

/**************************** Student after submission ************************/
if (!empty($usersubmission)) {
    $totalscore = $usersubmission->clarityandstructure + $usersubmission->customerrelevanceandinsight + $usersubmission->calladvancementandmomentum;
    $totalper = ($totalscore / 30) * 100;
    $csscore = ($usersubmission->clarityandstructure / 10) * 100;
    $ciscore = ($usersubmission->customerrelevanceandinsight / 10) * 100;
    $cmscore = ($usersubmission->calladvancementandmomentum / 10) * 100;

    // Categorize scores
    $tstext = categorizeTotalScore($totalper);
    $cstext = categorizeScore($csscore);
    $citext = categorizeScore($ciscore);
    $cmtext = categorizeScore($cmscore);

    echo '<div class="container">
            <div class="email-section">
                <div class="email-section-header-after mb-3" data-target=".email-section-content-after">
                    <h3 class="mb-0">Scenario</h3>
                </div>     
                <div class="email-section-content-after px-0">
                    <h5>Customer Profile And Role</h5>
                    <p>' . $pr . '</p>
                    <h5>Previous Communication</h5>
                    <p>' . $pc . '</p>
                    <h5>Marketing Lead Data</h5>
                    <p>' . $ml . '</p>
                    <h5>Current Situation And History</h5>
                    <p>' . $cs . '</p>
                </div>            
                <div class="email-section-header mb-3" data-target=".email-section-content">
                    <h3 class="mb-0">Submission</h3>
                </div>
                <div class="email-section-content px-0">
                    <div>
                        <p class="mb-0">Subject:</p>
                        <p class="my-0">' . $usersubmission->subject . '</p>
                    </div>
                    <div>
                        <p class="my-0">Email:</p>
                        <p class="mb-0" style="white-space:pre-line;">' . $usersubmission->message . '</p>
                    </div>';
    echo '</div>
            </div>
            <div class="scenario-section">';

    if ($moduleinstance->gradetype == 1) {
        echo '<div class="scoringcontainer">
            <div class="totalscorecontainer mb-5">
                <h3 class="my-0">'.get_string('overallassessment','mod_pitchperfect').'</h3>
                <span class="d-none totalscore ' . strtolower($tstext) . '">' . $totalper . '%</span>
            </div>
            <div class="indiscorecontainer">
                <div class="indiscore">
                    <p class="title my-0">Clarity and Structure</p>
                    <span class="scoretype ' . strtolower($cstext) . '">' . $cstext . '</span>
                </div>
                <div class="indiscore">
                    <p class="title my-0">Customer Relevance and Insight</p>
                    <span class="scoretype ' . strtolower($citext) . '">' . $citext . '</span>
                </div>
                <div class="indiscore">
                    <p class="title my-0">Call Advancement and Momentum</p>
                    <span class="scoretype ' . strtolower($cmtext) . '">' . $cmtext . '</span>
                </div>
            </div>
        </div>';
    }               
    echo '<div class="feedbackcontainer">
                    <h3>Feedback</h3>
                    <p style="white-space:pre-line;">' . $usersubmission->feedback . '</p>
                </div>';

    if (check_reasoning_role()) {
        echo '<span class="seereasoning">See Reasoning</span>
        <div class="reasoningcontainer" style="display:none;">
            <h3>Reasoning</h3>
            <div class="totalscorecontainer my-5">
                <h3 class="my-0">'.get_string('scoring','mod_pitchperfect').'</h3>
                <span class="totalscore ' . strtolower($tstext) . '">' . round($totalper) . '%</span>
            </div>
            <p style="white-space:pre-line;">' . $usersubmission->reasoning . '</p>
        </div>
        <span class="hidereasoning" style="display:none;">Hide Reasoning</span>';
    }
    echo '</div></div>';
}else{
	 echo '<div class="container">
            <div class="email-section">';
	echo "No attempt";
	echo '</div></div>';
}
// Capture the output
$html = ob_get_clean();

// Send JSON response
$data = array("html" => $html);
echo json_encode($data);
die;
