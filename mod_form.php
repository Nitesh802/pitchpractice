<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot.'/course/moodleform_mod.php');
class mod_pitchperfect_mod_form extends moodleform_mod {
    public function definition() {
        global $CFG, $COURSE, $DB;

        $mform = $this->_form;

        // Adding the "general" fieldset, where all the common settings are shown.
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Adding the standard "name" field.
        $mform->addElement('text', 'name', get_string('pitchperfectname', 'mod_pitchperfect'), array('size' => '64'));

        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }

        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        // $mform->addHelpButton('name', 'pitchperfectname', 'mod_pitchperfect');

        // Adding the standard "intro" and "introformat" fields.
        if ($CFG->branch >= 29) {
            $this->standard_intro_elements();
        } else {
            $this->add_intro_editor();
        }

        $radioarray = array();
        $radioarray[] = $mform->createElement('radio', 'scenariotype', '', get_string('choosetemplate','mod_pitchperfect'), 0);
        $radioarray[] = $mform->createElement('radio', 'scenariotype', '', get_string('createscenario','mod_pitchperfect'), 1);

        $mform->addGroup($radioarray, 'radiogroup', get_string('scenario','mod_pitchperfect'), array(' '), false);
		
		$soptions = array(
			'multiple' => false
		);
		$existingscenario = [];
		$scenarios = $DB->get_records_sql("SELECT * FROM {pitchperfect_scenario} WHERE 1=1");
		foreach($scenarios as $singles){
			$existingscenario[$singles->id] = $singles->name;
		}
		// $mform->addElement('select', 'scenario', get_string('selectscenario','mod_pitchperfect'), $existingscenario, $soptions);
		// $mform->hideIf('scenario', 'scenariotype', 'eq', '1');
		
		$scheck = array();
		$scheck[] =& $mform->createElement('select', 'scenario', '', $existingscenario, $soptions);
		$scheck[] =& $mform->createElement('static', 'relativedatesmode_warning', '', '<a href="/mod/pitchperfect/scenariolist.php" target="_blank">'.get_string('createtemplate','mod_pitchperfect').'</a>');
		$mform->addGroup($scheck, 'scgroup', get_string('selectscenario', 'mod_pitchperfect'), ' ', false);
		$mform->hideIf('scgroup', 'scenariotype', 'eq', '1');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'profileandrole', get_string('profileandrole', 'mod_pitchperfect'), 'wrap="" rows="8" cols="65"');
        // $mform->addRule('profileandrole', get_string('missingprofileandrole', 'mod_pitchperfect'), 'required', null, 'client');
		$mform->hideIf('profileandrole', 'scenariotype', 'eq', '0');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'previouscommunication', get_string('prevcommunication', 'mod_pitchperfect'), 'wrap="virtual" rows="8" cols="25"');
        // $mform->addRule('previouscommunication', get_string('missingprevcommunication', 'mod_pitchperfect'), 'required', null, 'client');
		$mform->hideIf('previouscommunication', 'scenariotype', 'eq', '0');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'marketinglead', get_string('marketinglead', 'mod_pitchperfect'), 'wrap="virtual" rows="8" cols="25"');
        // $mform->addRule('marketinglead', get_string('missingmarketinglead', 'mod_pitchperfect'), 'required', null, 'client');
		$mform->hideIf('marketinglead', 'scenariotype', 'eq', '0');

        // Scenario description (textarea)
        $mform->addElement('textarea', 'currentsituation', get_string('currsituation', 'mod_pitchperfect'), 'wrap="virtual" rows="8" cols="25"');
        // $mform->addRule('currentsituation', get_string('missingcurrsituation', 'mod_pitchperfect'), 'required', null, 'client');
		$mform->hideIf('currentsituation', 'scenariotype', 'eq', '0');
		
		$filemanager_options = array();
        $filemanager_options['accepted_types'] = '*';
        $filemanager_options['maxbytes'] = 0;
        $filemanager_options['maxfiles'] = -1;
        $filemanager_options['mainfile'] = true;
        $filemanager_options['subdirs'] = false;

        $mform->addElement('filemanager', 'files', get_string('addfiles','mod_pitchperfect'), null, $filemanager_options);

        $checkarray = array();
        $checkarray[] = $mform->createElement('checkbox', 'subtype[1]', '', 'Text');
        // $checkarray[] = $mform->createElement('checkbox', 'subtype[2]', '', 'Audio');

        $mform->addGroup($checkarray, 'checkgroup', get_string('subtype','mod_pitchperfect'), array(' '), false);
		$mform->setDefault('subtype[1]', 1);
		
		$mform->addElement('header', 'submissionsettings', get_string('submissionsettings', 'assign'));
		$name = get_string('revisesubmission', 'mod_pitchperfect');
        $mform->addElement('selectyesno', 'revisesubmission', $name);		
		
		$mform->addElement('header', 'modstandardgrade', 'Grade');
		$mform->addElement('select', 'gradetype', 'Grade', [1 => 'Score and Feedback ', 2 => 'Feedback Only'], $soptions);
		$mform->addElement('float', 'passinggrade',get_string('gradetopass', 'mod_pitchperfect'), array('size'=>'24'));
		$mform->setType('passinggrade', PARAM_RAW);
		$mform->hideIf('passinggrade', 'gradetype', 'eq', '2');
		
        // Add standard grading elements.
        $this->standard_grading_coursemodule_elements();

        // Add standard elements.
        $this->standard_coursemodule_elements();

        // Add standard buttons.
        $this->add_action_buttons();
    }
	function data_preprocessing(&$default_values) {
		global $CFG;
        if ($this->current->instance) {
            $draftitemid = file_get_submitted_draft_itemid('files');
            file_prepare_draft_area($draftitemid, $this->context->id, 'mod_pitchperfect', 'content', 0, array('subdirs'=>false));
            $default_values['files'] = $draftitemid;
        }
        
/* 		$editoroptions = array('noclean' => true, 'maxfiles' => EDITOR_UNLIMITED_FILES, 'maxbytes' => $CFG->maxbytes);

        if ($this->current->instance) {
            $draftitemid = file_get_submitted_draft_itemid('newscenario');
            $default_values['newscenario_editor']['text'] =
                                    file_prepare_draft_area($draftitemid, $this->context->id,
                                    'mod_pitchperfect', 'newscenario', false,
                                    $editoroptions,
                                    $default_values['newscenario']);

            $default_values['newscenario_editor']['format'] = $default_values['newscenarioformat'];
            $default_values['newscenario_editor']['itemid'] = $draftitemid;
        } else {
            // adding a new feedback instance
            $draftitemid = file_get_submitted_draft_itemid('newscenario_editor');

            // no context yet, itemid not used
            file_prepare_draft_area($draftitemid, null, 'mod_pitchperfect', 'newscenario', false);
            $default_values['newscenario_editor']['text'] = '';
            $default_values['newscenario_editor']['format'] = editors_get_preferred_format();
            $default_values['newscenario_editor']['itemid'] = $draftitemid;
        } */
		
    }
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
    }
    function definition_after_data() {
        parent::definition_after_data();
    }

    function validation($data, $files) {
        global $USER;;
        $errors = parent::validation($data, $files);
		if(isset($data['gradetype']) && $data['gradetype'] == 1 && $data['completion'] > 1){
			if($data['completionpassing'] > 0 && $data['completiongrade'] > 0){
				if (unformat_float($data['passinggrade'], true) === false) {
					$errors['passinggrade'] = get_string('err_numeric', 'form');
				}
			}
			$gradepass = isset($data['passinggrade']) ? unformat_float($data['passinggrade']) : null;
			// Confirm gradepass is a valid non-empty (null or zero) value.
			if ((is_null($gradepass) || $gradepass == 0)) {
				if($data['completionpassing'] > 0 && $data['completiongrade'] > 0){
					$errors['completionpassing'] = get_string('activitygradetopassnotset','completion');
					$errors['passinggrade'] = get_string('choosegreaternumber','mod_pitchperfect');
				}
			}
		}
        return $errors;
    }
    public function add_completion_rules() {
        $mform =& $this->_form;

		$mform->addElement('advcheckbox', 'completiongrade', '', get_string('completionusegrade_desc', 'completion'));
		$mform->setType('completiongrade', PARAM_BOOL);
		$mform->setDefault('completiongrade', 0);
		$mform->disabledIf('completiongrade', 'gradetype', 'eq', '2');

		$mform->addElement('advcheckbox', 'completionpassing', '', get_string('completionpassgrade_desc', 'completion'));
		$mform->setType('completionpassing', PARAM_BOOL);
		$mform->setDefault('completionpassing', 0);
		$mform->disabledIf('completionpassing', 'gradetype', 'eq', '2');
		$mform->disabledIf('completionpassing', 'completiongrade', 'notchecked');

		// $group = array();
		// $group[] =& $mform->createElement('advcheckbox', 'completiongrade', '', get_string('completionusegrade_desc', 'completion'));
		// $group[] =& $mform->createElement('advcheckbox', 'completionpassing', '', get_string('completionpassgrade_desc', 'completion'));
		// $mform->addGroup($group, 'completiongradegroup', 'Require Grade', array(' '), false);

		
        $mform->addElement('advcheckbox', 'completionsubmit', '', get_string('completionsubmit', 'assign'));
        $mform->setDefault('completionsubmit', 1);

        return array('completionsubmit','completiongrade','completionpassing');
    }

    /**
     * Determines if completion is enabled for this module.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return (!empty($data['completionsubmit']) || !empty($data['completiongrade']) || !empty($data['completionpassing']));
    }
}
