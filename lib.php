<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Library of interface functions and constants.
 *
 * @package     mod_pitchperfect
 * @copyright   2024 Nitesh kumar<nkumar@fus-ed.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Return if the plugin supports $feature.
 *
 * @param string $feature Constant representing the feature.
 * @return true | null True if the feature is supported, null otherwise.
 */
function pitchperfect_supports($feature) {
    switch ($feature) {
        case FEATURE_GROUPS:                  return true;
        case FEATURE_GROUPINGS:               return true;
        case FEATURE_MOD_INTRO:               return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS: return true;
        case FEATURE_COMPLETION_HAS_RULES:    return true;
        case FEATURE_GRADE_HAS_GRADE:         return false;
        case FEATURE_SHOW_DESCRIPTION:        return true;
		case FEATURE_BACKUP_MOODLE2:          return true;
        default:
            return null;
    }
}

function mod_pitchperfect_user_preferences() {
    $preferences = array();
    $preferences['pitchperfect_statusfilter'] = array(
        'type' => PARAM_ALPHA,
        'null' => NULL_NOT_ALLOWED,
        'default' => ''
    );

    return $preferences;
}

/**
 * Saves a new instance of the mod_pitchperfect into the database.
 *
 * Given an object containing all the necessary data, (defined by the form
 * in mod_form.php) this function will create a new instance and return the id
 * number of the instance.
 *
 * @param object $moduleinstance An object from the form.
 * @param mod_pitchperfect_mod_form $mform The form.
 * @return int The id of the newly inserted record.
 */
function pitchperfect_add_instance($moduleinstance, $mform = null) {
    global $DB;

    $moduleinstance->timecreated = time();
	if(!$moduleinstance->completiongrade){
		$moduleinstance->completionpassing = 0;
	}
    $moduleinstance->id = $DB->insert_record('pitchperfect', $moduleinstance);

	$cmid = $moduleinstance->coursemodule;
    $DB->set_field('course_modules', 'instance', $moduleinstance->id, array('id' => $cmid));
	$context = context_module::instance($cmid);
	
	// $editoroptions = array('subdirs' => false, 'maxbytes' => 0, 'maxfiles' => -1, 'changeformat' => 1, 'context' => $context, 'noclean' => 1, 'trusttext' => 0);
    // if ($draftitemid = $moduleinstance->newscenario_editor['itemid']) {
        // $moduleinstance->newscenario = file_save_draft_area_files($draftitemid, $context->id, 'mod_pitchperfect', 'newscenario', 0, $editoroptions, $moduleinstance->newscenario_editor['text']);
        // $moduleinstance->newscenarioformat = $moduleinstance->newscenario_editor['format'];
    // }
	
	$DB->update_record('pitchperfect', $moduleinstance);
	//Files
    $fs = get_file_storage();
    $fdraftitemid = $moduleinstance->files;
    if ($fdraftitemid) {
		$filemanager_options = array();
        $filemanager_options['accepted_types'] = '*';
        $filemanager_options['maxbytes'] = 0;
        $filemanager_options['maxfiles'] = -1;
        $filemanager_options['mainfile'] = true;
        $filemanager_options['subdirs'] = false;
        file_save_draft_area_files($fdraftitemid, $context->id, 'mod_pitchperfect', 'content', 0, $filemanager_options);
    }
    $files = $fs->get_area_files($context->id, 'mod_pitchperfect', 'content', 0, 'sortorder', false);
    if (count($files) == 1) {
        $file = reset($files);
        file_set_sortorder($context->id, 'mod_pitchperfect', 'content', 0, $file->get_filepath(), $file->get_filename(), 1);
    }
	$completiontimeexpected = !empty($moduleinstance->completionexpected) ? $moduleinstance->completionexpected : null;
    \core_completion\api::update_completion_date_event($cmid, 'pitchperfect', $moduleinstance->id, $completiontimeexpected);
    return $moduleinstance->id;
}

/**
 * Updates an instance of the mod_pitchperfect in the database.
 *
 * Given an object containing all the necessary data (defined in mod_form.php),
 * this function will update an existing instance with new data.
 *
 * @param object $moduleinstance An object from the form in mod_form.php.
 * @param mod_pitchperfect_mod_form $mform The form.
 * @return bool True if successful, false otherwise.
 */
function pitchperfect_update_instance($moduleinstance, $mform = null) {
    global $DB;
	// print_object($moduleinstance);die;
    $moduleinstance->timemodified = time();
    $moduleinstance->id = $moduleinstance->instance;
	$cmid = $moduleinstance->coursemodule;
    $DB->set_field('course_modules', 'instance', $moduleinstance->id, array('id' => $cmid));
	$context = context_module::instance($cmid);
	
	// $editoroptions = array('subdirs' => false, 'maxbytes' => 0, 'maxfiles' => -1, 'changeformat' => 1, 'context' => $context, 'noclean' => 1, 'trusttext' => 0);
    // if ($draftitemid = $moduleinstance->newscenario_editor['itemid']) {
        // $moduleinstance->newscenario = file_save_draft_area_files($draftitemid, $context->id, 'mod_pitchperfect', 'newscenario', 0, $editoroptions, $moduleinstance->newscenario_editor['text']);
        // $moduleinstance->newscenarioformat = $moduleinstance->newscenario_editor['format'];
    // }
	
	//Files
    $fs = get_file_storage();
    $fdraftitemid = $moduleinstance->files;
    if ($fdraftitemid) {
		$filemanager_options = array();
        $filemanager_options['accepted_types'] = '*';
        $filemanager_options['maxbytes'] = 0;
        $filemanager_options['maxfiles'] = -1;
        $filemanager_options['mainfile'] = true;
        $filemanager_options['subdirs'] = false;
        file_save_draft_area_files($fdraftitemid, $context->id, 'mod_pitchperfect', 'content', 0, $filemanager_options);
    }
    $files = $fs->get_area_files($context->id, 'mod_pitchperfect', 'content', 0, 'sortorder', false);
    if (count($files) == 1) {
        $file = reset($files);
        file_set_sortorder($context->id, 'mod_pitchperfect', 'content', 0, $file->get_filepath(), $file->get_filename(), 1);
    }
	
	if(empty($moduleinstance->scenariotype)){
		// $moduleinstance->newscenario = '';
		// $moduleinstance->newscenarioformat = 1;
		$moduleinstance->profileandrole = '';
		$moduleinstance->previouscommunication = '';
		$moduleinstance->marketinglead = '';
		$moduleinstance->currentsituation = '';
	}else{
		$moduleinstance->scenario = null;
	}

	if($moduleinstance->gradetype > 1){
		$moduleinstance->passinggrade = 0;
		$moduleinstance->completiongrade = 0;
		$moduleinstance->completionpassing = 0;
	}
	if($moduleinstance->completion < 2){
		$moduleinstance->completiongrade = 0;
		$moduleinstance->completionpassing = 0;
		$moduleinstance->completionsubmit = 0;
	}else{
		if(!$moduleinstance->completiongrade){
			$moduleinstance->completionpassing = 0;
		}
	}
	
    $completiontimeexpected = !empty($moduleinstance->completionexpected) ? $moduleinstance->completionexpected : null;
	\core_completion\api::update_completion_date_event($cmid, 'pitchperfect', $moduleinstance->id, $completiontimeexpected);
	
    return $DB->update_record('pitchperfect', $moduleinstance);
}

/**
 * Removes an instance of the mod_pitchperfect from the database.
 *
 * @param int $id Id of the module instance.
 * @return bool True if successful, false on failure.
 */
function pitchperfect_delete_instance($id) {
    global $DB;

    $exists = $DB->get_record('pitchperfect', array('id' => $id));
    if (!$exists) {
        return false;
    }

    $DB->delete_records('pitchperfect', array('id' => $id));

    return true;
}

/**
 * Is a given scale used by the instance of mod_pitchperfect?
 *
 * This function returns if a scale is being used by one mod_pitchperfect
 * if it has support for grading and scales.
 *
 * @param int $moduleinstanceid ID of an instance of this module.
 * @param int $scaleid ID of the scale.
 * @return bool True if the scale is used by the given mod_pitchperfect instance.
 */
function pitchperfect_scale_used($moduleinstanceid, $scaleid) {
    global $DB;

    if ($scaleid && $DB->record_exists('pitchperfect', array('id' => $moduleinstanceid, 'grade' => -$scaleid))) {
        return true;
    } else {
        return false;
    }
}

/**
 * Checks if scale is being used by any instance of mod_pitchperfect.
 *
 * This is used to find out if scale used anywhere.
 *
 * @param int $scaleid ID of the scale.
 * @return bool True if the scale is used by any mod_pitchperfect instance.
 */
function pitchperfect_scale_used_anywhere($scaleid) {
    global $DB;

    if ($scaleid && $DB->record_exists('pitchperfect', array('grade' => -$scaleid))) {
        return true;
    } else {
        return false;
    }
}

/**
 * Creates or updates grade item for the given mod_pitchperfect instance.
 *
 * Needed by {@see grade_update_mod_grades()}.
 *
 * @param stdClass $moduleinstance Instance object with extra cmidnumber and modname property.
 * @param bool $reset Reset grades in the gradebook.
 * @return void.
 */
function pitchperfect_grade_item_update($moduleinstance, $reset=false) {
    global $CFG;
    require_once($CFG->libdir.'/gradelib.php');

    $item = array();
    $item['itemname'] = clean_param($moduleinstance->name, PARAM_NOTAGS);
    $item['gradetype'] = GRADE_TYPE_VALUE;

    if ($moduleinstance->grade > 0) {
        $item['gradetype'] = GRADE_TYPE_VALUE;
        $item['grademax']  = $moduleinstance->grade;
        $item['grademin']  = 0;
    } else if ($moduleinstance->grade < 0) {
        $item['gradetype'] = GRADE_TYPE_SCALE;
        $item['scaleid']   = -$moduleinstance->grade;
    } else {
        $item['gradetype'] = GRADE_TYPE_NONE;
    }
    if ($reset) {
        $item['reset'] = true;
    }

    grade_update('/mod/pitchperfect', $moduleinstance->course, 'mod', 'mod_pitchperfect', $moduleinstance->id, 0, null, $item);
}

/**
 * Delete grade item for given mod_pitchperfect instance.
 *
 * @param stdClass $moduleinstance Instance object.
 * @return grade_item.
 */
function pitchperfect_grade_item_delete($moduleinstance) {
    global $CFG;
    require_once($CFG->libdir.'/gradelib.php');

    return grade_update('/mod/pitchperfect', $moduleinstance->course, 'mod', 'pitchperfect',
                        $moduleinstance->id, 0, null, array('deleted' => 1));
}

/**
 * Update mod_pitchperfect grades in the gradebook.
 *
 * Needed by {@see grade_update_mod_grades()}.
 *
 * @param stdClass $moduleinstance Instance object with extra cmidnumber and modname property.
 * @param int $userid Update grade of specific user only, 0 means all participants.
 */
function pitchperfect_update_grades($moduleinstance, $userid = 0) {
    global $CFG, $DB;
    require_once($CFG->libdir.'/gradelib.php');

    // Populate array of grade objects indexed by userid.
    $grades = array();
    grade_update('/mod/pitchperfect', $moduleinstance->course, 'mod', 'mod_pitchperfect', $moduleinstance->id, 0, $grades);
}

/**
 * Returns the lists of all browsable file areas within the given module context.
 *
 * The file area 'intro' for the activity introduction field is added automatically
 * by {@see file_browser::get_file_info_context_module()}.
 *
 * @package     mod_pitchperfect
 * @category    files
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param stdClass $context
 * @return string[].
 */
function pitchperfect_get_file_areas($course, $cm, $context) {
    return array();
}

/**
 * File browsing support for mod_pitchperfect file areas.
 *
 * @package     mod_pitchperfect
 * @category    files
 *
 * @param file_browser $browser
 * @param array $areas
 * @param stdClass $course
 * @param stdClass $cm
 * @param stdClass $context
 * @param string $filearea
 * @param int $itemid
 * @param string $filepath
 * @param string $filename
 * @return file_info Instance or null if not found.
 */
function pitchperfect_get_file_info($browser, $areas, $course, $cm, $context, $filearea, $itemid, $filepath, $filename) {
    return null;
}

/**
 * Serves the files from the mod_pitchperfect file areas.
 *
 * @package     mod_pitchperfect
 * @category    files
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object.
 * @param stdClass $context The mod_pitchperfect's context.
 * @param string $filearea The name of the file area.
 * @param array $args Extra arguments (itemid, path).
 * @param bool $forcedownload Whether or not force download.
 * @param array $options Additional options affecting the file serving.
 */
/* function pitchperfect_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, $options = array()) {
    global $DB, $CFG;

	$fs = get_file_storage();
    if ($filearea == 'scenario' || $filearea == 'newscenario') {
		require_login($course, true, $cm);
		$itemid = array_shift($args);
		$filename = array_pop($args); // The last item in the $args array.
		if (!$args) {
			$filepath = '/'; // $args is empty => the path is '/'
		} else {
			$filepath = '/'.implode('/', $args).'/'; // $args contains elements of the filepath
		}
		// Retrieve the file from the Files API.
		$file = $fs->get_file($context->id, 'mod_pitchperfect', $filearea, $itemid, $filepath, $filename);
		if (!$file) {
			return false;
		}
	}
    if ($filearea === 'content') {
        $filepath = is_null($filepath) ? '/' : $filepath;
        $filename = is_null($filename) ? '.' : $filename;

        $urlbase = $CFG->wwwroot.'/pluginfile.php';
        if (!$storedfile = $fs->get_file($context->id, 'mod_pitchperfect', 'content', 0, $filepath, $filename)) {
            if ($filepath === '/' and $filename === '.') {
                $storedfile = new virtual_root_file($context->id, 'mod_pitchperfect', 'content', 0);
            } else {
                // not found
                return null;
            }
        }
        require_once("$CFG->dirroot/mod/resource/locallib.php");
        return new resource_content_file_info($browser, $context, $storedfile, $urlbase, $areas[$filearea], true, true, true, false);
    }
    send_stored_file($file, 86400, 0, $forcedownload, $options);
} */

/**
 * Serve files for mod_pitchperfect.
 *
 * @see pluginfile.php
 */
function mod_pitchperfect_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $CFG;

    // only module context allowed
    if ($context->contextlevel !== CONTEXT_MODULE) {
        return false;
    }
    require_login($course, true, $cm);

    $fs     = get_file_storage();
    $itemid = array_shift($args);
    $filename = array_pop($args);
    $filepath = empty($args) ? '/' : '/'.implode('/', $args).'/';

    // only serve these areas
    if (in_array($filearea, ['scenario','newscenario','content'], true)) {
        $file = $fs->get_file(
            $context->id,
            'mod_pitchperfect',
            $filearea,
            $itemid,
            $filepath,
            $filename
        );
        if (!$file) {
            return false;   // not found
        }
        // finally send it
        send_stored_file($file, 0, 0, $forcedownload, $options);
    } else {
        return false;
    }
}

/**
 * Extends the global navigation tree by adding mod_pitchperfect nodes if there is a relevant content.
 *
 * This can be called by an AJAX request so do not rely on $PAGE as it might not be set up properly.
 *
 * @param navigation_node $pitchperfectnode An object representing the navigation tree node.
 * @param stdClass $course
 * @param stdClass $module
 * @param cm_info $cm
 */
function pitchperfect_extend_navigation($pitchperfectnode, $course, $module, $cm) {
}

/**
 * Extends the settings navigation with the mod_pitchperfect settings.
 *
 * This function is called when the context for the page is a mod_pitchperfect module.
 * This is not called by AJAX so it is safe to rely on the $PAGE.
 *
 * @param settings_navigation $settingsnav {@see settings_navigation}
 * @param navigation_node $pitchperfectnode {@see navigation_node}
 */
function pitchperfect_extend_settings_navigation($settingsnav, $pitchperfectnode = null) {
}
function pitchperfect_get_coursemodule_info($coursemodule) {
    global $DB;

    $dbparams = ['id' => $coursemodule->instance];
    $fields ='id,course,name,intro,introformat,scenariotype,scenario,profileandrole,previouscommunication,marketinglead,currentsituation,revisesubmission,gradetype,passinggrade,completionsubmit,completiongrade,completionpassing,timecreated,timemodified';
    if (!$rubi = $DB->get_record('pitchperfect', $dbparams, $fields)) {
        return false;
    }

    $result = new cached_cm_info();
    $result->name = $rubi->name;

    if ($coursemodule->showdescription) {
        // Convert intro to html. Do not filter cached version, filters run at display time.
        $result->content = format_module_intro('pitchperfect', $rubi, $coursemodule->id, false);
    }

    // Populate the custom completion rules as key => value pairs, but only if the completion mode is 'automatic'.
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completionsubmit'] = $rubi->completionsubmit;
        $result->customdata['customcompletionrules']['completiongrade'] = $rubi->completiongrade;
        $result->customdata['customcompletionrules']['completionpassing'] = $rubi->completionpassing;
    }

    // Populate some other values that can be used in calendar or on dashboard.
/*     if ($forum->duedate) {
        $result->customdata['duedate'] = $forum->duedate;
    }*/
/*     if ($rubi->completionexpected) {
        $result->customdata['completionexpected'] = $rubi->completionexpected;
    } */
    return $result;
}
function mod_pitchperfect_get_completion_active_rule_descriptions($cm) {
    // Values will be present in cm_info, and we assume these are up to date.
    if (empty($cm->customdata['customcompletionrules'])
        || $cm->completion != COMPLETION_TRACKING_AUTOMATIC) {
        return [];
    }

    $descriptions = [];
    foreach ($cm->customdata['customcompletionrules'] as $key => $val) {
        switch ($key) {
            case 'completionsubmit':
                if (!empty($val)) {
                    $descriptions[] = get_string('completionsubmit', 'assign');
                }
                break;
            case 'completiongrade':
                if (!empty($val)) {
                    $descriptions[] = get_string('completionusegrade_desc', 'completion');
                }
                break;
            case 'completionpassing':
                if (!empty($val)) {
                    $descriptions[] = get_string('completionpassgrade_desc', 'completion');
                }
                break;
            default:
                break;
        }
    }
    return $descriptions;
}
function pitchperfect_get_completion_state($course,$cm,$userid,$type) {
    global $CFG,$DB;
    // Get pitchperfect details
   if (!($rubi=$DB->get_record('pitchperfect',array('id'=>$cm->instance)))) {
        throw new Exception("Can't find pitchperfect {$cm->instance}");
    }
    $result = $type; // Default return value

    if ($rubi->completionsubmit) {
		$value = $DB->get_field_sql("SELECT COUNT(*) FROM {pitchperfect_submissions} WHERE userid=:userid AND cmid=:cmid",array('userid'=>$userid,'cmid'=>$cm->id)) >= 1;
        if ($type == COMPLETION_AND) {
            $result = $result && $value;
        } else {
            $result = $result || $value;
        }
    }
	if ($rubi->completiongrade) {
		$value = $DB->get_field_sql("SELECT COUNT(*) FROM {pitchperfect_submissions} WHERE userid=:userid AND cmid=:cmid AND clarityandstructure >=1",array('userid'=>$userid,'cmid'=>$cm->id)) >= 1;
        if ($type == COMPLETION_AND) {
            $result = $result && $value;
        } else {
            $result = $result || $value;
        }
    }	
	if ($rubi->completionpassing) {
		$usersubmission = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=:userid AND cmid=:cmid",array('userid'=>$userid,'cmid'=>$cm->id));
		$totalscore = $usersubmission->clarityandstructure + $usersubmission->customerrelevanceandinsight + $usersubmission->calladvancementandmomentum;
		$value = $totalscore >= $rubi->passinggrade;
        if ($type == COMPLETION_AND) {
            $result = $result && $value;
        } else {
            $result = $result || $value;
        }
    }
    return $result;
}
function get_pitchperfect_scenario($moduleinstance, $cm){
	global $DB, $PAGE;
	$renderedcontent = [];
	$component = 'mod_pitchperfect';
	if(!empty($moduleinstance->scenariotype)){
		$renderedcontent = ['profileandrole' => format_string($moduleinstance->profileandrole),'previouscommunication' => format_string($moduleinstance->previouscommunication),'marketinglead' => format_string($moduleinstance->marketinglead),'currentsituation' => format_string($moduleinstance->currentsituation)];
	}else{
		if($sc = $DB->get_record_sql("SELECT * FROM {pitchperfect_scenario} WHERE id=".$moduleinstance->scenario."")){
			$renderedcontent = ['profileandrole' => format_string($sc->profileandrole),'previouscommunication' => format_string($sc->previouscommunication),'marketinglead' => format_string($sc->marketinglead),'currentsituation' => format_string($sc->currentsituation)];
		}
	}
	return $renderedcontent;
}
function check_reasoning_role(){
	global $USER;
	$allow = false;
	if(is_user_role('manager', $USER->id) || is_user_role('coursecreator', $USER->id) || is_user_role('editingteacher', $USER->id) || is_user_role('teacher', $USER->id) || is_user_role('waters_admin', $USER->id) || is_siteadmin()){
		$allow = true;
	}
	return $allow;
}
function user_has_roles_in_course($userid, $courseid, $role_shortnames = []) {
    global $DB;

    $context = context_course::instance($courseid);
    $user_roles = get_user_roles($context, $userid);

    // If no roles specified, return true if the user has any role
    if (empty($role_shortnames)) {
        return !empty($user_roles);
    }

    // Convert to an array if a single role is passed as a string
    if (!is_array($role_shortnames)) {
        $role_shortnames = [$role_shortnames];
    }

    foreach ($user_roles as $role) {
        if (in_array($role->shortname, $role_shortnames)) {
            return true; // User has at least one of the specified roles
        }
    }

    return false; // User does not have any of the specified roles
}
/*
function categorizeScore($score) {

    if ($score >= 80 && $score <= 100) {
        return "Great";
    } elseif ($score >= 60 && $score < 80) {
        return "Good";
    } else {
        return "Poor";
    }
}

*/
function categorizeScore($score) {

$greybar = '<div style="background: rgba(234, 233, 233, 1); height: 4px; width: 20px; display: inline-block; margin-right: 3px;"></div>';
$redbar = '<div style="background: rgba(232, 90, 65, 1); height: 4px; width: 20px; display: inline-block; margin-right: 3px;"></div>';
$yellowbar = '<div style="background: rgba(250, 202, 77, 1); height: 4px; width: 20px; display: inline-block; margin-right: 3px;"></div>';
$greenbar = '<div style="background: rgba(51, 231, 171, 1); height: 4px; width: 20px; display: inline-block; margin-right: 3px;"></div>';


    if ($score >= 80 && $score <= 100) {
        return  '<div style="display: block; width: 100%; clear: both;">'.str_repeat($greenbar, 5) .' '.get_string('excellent', 'mod_pitchperfect').'!</div>';
    } elseif ($score >= 60 && $score < 80) {
        return '<div style="display: block; width: 100%; clear: both">'.str_repeat($greenbar, 4) .''. str_repeat($greybar, 1)  .' '.get_string('verygood', 'mod_pitchperfect').'</div>';
    } elseif ($score >= 40 && $score < 60) {
        return '<div style="display: block; width: 100%; clear: both">'.str_repeat($yellowbar, 3) .''. str_repeat($greybar, 2) .' '.get_string('good', 'mod_pitchperfect').'</div>';
    } elseif ($score >= 40 && $score < 20) {
        return '<div style="display: block; width: 100%; clear: both">'.str_repeat($redbar, 2) .''. str_repeat($greybar, 3) .' '.get_string('needimprove', 'mod_pitchperfect').'</div>';          
    } else {
        return '<div style="display: block; width: 100%; clear: both">'.$redbar .''. str_repeat($greybar, 4) .' '.get_string('poor', 'mod_pitchperfect').'</div>';
    }


}

function categorizeTotalScore($score) {
    if ($score >= 80 && $score <= 100) {
        return get_string('great', 'mod_pitchperfect');
    } elseif ($score >= 60 && $score < 80) {
        return get_string('good', 'mod_pitchperfect');
    } else {
        return get_string('poor', 'mod_pitchperfect');
    }
}