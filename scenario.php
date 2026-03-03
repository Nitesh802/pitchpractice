<?php
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/formslib.php');

global $DB, $CFG, $USER, $PAGE;

$sid = optional_param('id', 0, PARAM_INT); // Scenario ID (0 if creating a new scenario)
$systemcontext = context_system::instance(); // System context for permissions
$PAGE->set_context($systemcontext);

if (empty($sid)) {
    $pagetitle = 'Create a Scenario';
    $PAGE->set_url($CFG->wwwroot . '/mod/pitchperfect/scenario.php', array());
} else {
    $pagetitle = 'Edit a Scenario';
    $PAGE->set_url($CFG->wwwroot . '/mod/pitchperfect/scenario.php', array('id' => $sid));
}

$PAGE->set_title($pagetitle);
$PAGE->set_heading($pagetitle);

class scenario_form extends moodleform {
    public function definition() {
        global $CFG, $DB;

        $mform =& $this->_form;
        $context = context_system::instance(); // Get the system context

        $id = $this->_customdata['id'];
        $editoroptions = $this->_customdata['editoroptions'];

        $mform->addElement('hidden', 'id', $id);
        $mform->setType('id', PARAM_INT);
        
        // Scenario name
        $mform->addElement('text', 'name', get_string('scenarioname', 'mod_pitchperfect'), array('size' => '64'));
        $mform->setType('name', PARAM_TEXT);
        
        // Scenario description (textarea)
        $mform->addElement('textarea', 'description', get_string('description'), 'wrap="virtual" rows="5" cols="65"');
        $mform->addRule('description', get_string('missingdescription'), 'required', null, 'client');
        
        // Scenario description (textarea)
        $mform->addElement('textarea', 'profileandrole', get_string('profileandrole', 'mod_pitchperfect'), 'wrap="" rows="10" cols="65"');
        $mform->addRule('profileandrole', get_string('missingprofileandrole', 'mod_pitchperfect'), 'required', null, 'client');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'previouscommunication', get_string('prevcommunication', 'mod_pitchperfect'), 'wrap="virtual" rows="10" cols="25"');
        $mform->addRule('previouscommunication', get_string('missingprevcommunication', 'mod_pitchperfect'), 'required', null, 'client');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'marketinglead', get_string('marketinglead', 'mod_pitchperfect'), 'wrap="virtual" rows="10" cols="25"');
        $mform->addRule('marketinglead', get_string('missingmarketinglead', 'mod_pitchperfect'), 'required', null, 'client');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'currentsituation', get_string('currsituation', 'mod_pitchperfect'), 'wrap="virtual" rows="10" cols="25"');
        $mform->addRule('currentsituation', get_string('missingcurrsituation', 'mod_pitchperfect'), 'required', null, 'client');
		
        // Scenario instructions editor
        // $mform->addElement('editor', 'scenario_editor', get_string('scenarioinstructions', 'mod_pitchperfect'), null, $editoroptions);
        // $mform->setType('scenario_editor', PARAM_RAW);
        
        // Buttons (Save and Back)
        $buttons = array();
        $buttons[] =& $mform->createElement('submit', 'save', get_string('save', 'local_custompages'));
        $buttons[] =& $mform->createElement('cancel');
        $mform->addGroup($buttons, 'buttons', '', array(' '), false);
    }

    function validation($data, $files) {
        $errors = parent::validation($data, $files);
        return $errors;
    }
}

$record = new stdClass();
if ($sid) {
    $record = $DB->get_record('pitchperfect_scenario', array('id' => $sid), '*', MUST_EXIST);
} else {
    $record->id = 0; // New scenario
}

$editoroptions = array(
    'maxfiles' => EDITOR_UNLIMITED_FILES,
    'maxbytes' => $CFG->maxbytes,
    'trusttext' => false,
    'noclean' => true,
    'context' => $systemcontext
);

$args = array(
    'id' => $sid,
    'editoroptions' => $editoroptions,
);

$mform = new scenario_form($CFG->wwwroot . '/mod/pitchperfect/scenario.php', $args, 'post', '', array('id' => 'scenarioform'));
/* if ($sid) {
	$record = file_prepare_standard_editor(
		$record,
		'scenario',  // Database field
		$editoroptions,
		$systemcontext,  // System context
		'mod_pitchperfect',  // Component
		'scenario',  // File area
		$sid  // Item ID (scenario ID)
	);
} */
$mform->set_data($record);

// Handle form submission
if ($mform->is_cancelled()) {
    redirect(new \moodle_url('/mod/pitchperfect/scenariolist.php')); // Redirect if form is cancelled
} else if ($data = $mform->get_data()) {
    // Set timestamps and user ID
    $data->timecreated = empty($sid) ? time() : $record->timecreated;
    $data->timemodified = time();
    $data->userid = $USER->id; // Record the user who created/edited the scenario
	
    if ($data->id) {
		$DB->update_record('pitchperfect_scenario', $data);
    } else {
        $data->id = $DB->insert_record('pitchperfect_scenario', $data);
    }
/* 	$data = file_postupdate_standard_editor(
		$data,
		'scenario',  // Database field
		$editoroptions,
		$systemcontext,
		'mod_pitchperfect',  // Component
		'scenario',  // File area
		$data->id  // Item ID (scenario ID)
	);
	$DB->set_field('pitchperfect_scenario', 'scenario', $data->scenario, array('id'=>$data->id));
	$DB->set_field('pitchperfect_scenario', 'scenarioformat', $data->scenarioformat, array('id'=>$data->id)); */
	redirect(new moodle_url('/mod/pitchperfect/scenariolist.php', array('id' => $data->id)), 'Scenario saved successfully', null, \core\output\notification::NOTIFY_SUCCESS);
} else {	
    echo $OUTPUT->header();
    $mform->display(); // Display the form
    echo $OUTPUT->footer();
}
