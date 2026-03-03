<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/user/externallib.php');

class mod_pitchperfect_external extends external_api {

    // Define the parameters the API accepts
	public static function list_participants_parameters() {
		return new external_function_parameters(array(
			'pitchperfectid' => new external_value(PARAM_INT, 'The PitchPerfect activity ID'),
			'filter' => new external_value(PARAM_RAW, 'Search string to filter the results', VALUE_DEFAULT, ''), // Add VALUE_DEFAULT
			'skip' => new external_value(PARAM_INT, 'Number of records to skip', VALUE_DEFAULT, 0),
			'limit' => new external_value(PARAM_INT, 'Maximum number of records to return', VALUE_DEFAULT, 0),
			'onlyids' => new external_value(PARAM_BOOL, 'Do not return all user fields', VALUE_DEFAULT, false),
			'includeenrolments' => new external_value(PARAM_BOOL, 'Include enrolments in the response', VALUE_DEFAULT, true),
			'tablesort' => new external_value(PARAM_BOOL, 'Apply current user table sorting preferences.', VALUE_DEFAULT, false)
		));
	}

    // Define the API logic
    public static function list_participants($pitchperfectid, $filter, $skip, $limit, $onlyids, $includeenrolments, $tablesort) {
        global $DB, $USER,$PAGE;

        // Validate the parameters
        $params = self::validate_parameters(self::list_participants_parameters(), array(
            'pitchperfectid' => $pitchperfectid,
        ));

        // Validate context and permissions
        $cm = get_coursemodule_from_instance('pitchperfect', $params['pitchperfectid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);

        // Check if the user has the required capability
        require_capability('mod/pitchperfect:view', $context);

        // Format the result
        $result = array();
		$coursecontext = \context_course::instance($cm->course);
		$enrolled_users = get_enrolled_users($coursecontext);
		foreach($enrolled_users as $participant){
            // Preserve the fullname set by the assignment.
            $fullname = fullname($participant);
            $searchable = $fullname;
            $match = false;
            if (empty($filter)) {
                $match = true;
            } else {
                $filter = core_text::strtolower($filter);
                $value = core_text::strtolower($searchable);
                if (is_string($value) && (core_text::strpos($value, $filter) !== false)) {
                    $match = true;
                }
            }
			
			if ($match) {
                $index++;
                if ($index <= $params['skip']) {
                    continue;
                }
                if (($params['limit'] > 0) && (($index - $params['skip']) > $params['limit'])) {
                    break;
                }
				$user_picture = new \user_picture($participant);
				$user_picture->size = 100; // Set the size of the profile picture
				$profileimageurl = $user_picture->get_url($PAGE)->out();
				if($statussql = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=".$participant->id." AND courseid=".$cm->course." AND cmid=".$cm->id."")){
					$submitted = true;
					$submissionstatus = 'submitted';
				}else{
					$submitted = false;
					$submissionstatus = 'notsubmitted';
				}
				$result[] = array(
					'id' => $participant->id,
					'fullname' => $participant->firstname . ' ' . $participant->lastname,
					'email' => $participant->email,
					'submitted' => $submitted,
					'submissionstatus' => $submissionstatus,
					'requiregrading' => false,
					'profileimageurl' => $profileimageurl,				
					'profileimageurlsmall' => '',
					'recordid' => $statussql ? $statussql->id : 0
				);
			}
        }

        return $result;
    }

    // Define the return structure of the API
/*     public static function list_participants_returns() {
        return new external_multiple_structure(
            new external_single_structure(array(
                'id' => new external_value(PARAM_INT, 'User ID'),
                'fullname' => new external_value(PARAM_TEXT, 'Full name'),
                'email' => new external_value(PARAM_EMAIL, 'Email address'),
            ))
        );
    } */
	public static function list_participants_returns() {
        // Get user description.
        $userdesc = core_user_external::user_description();
        // List unneeded properties.
        $unneededproperties = [
            'auth', 'confirmed', 'lang', 'calendartype', 'theme', 'timezone', 'mailformat'
        ];
        // Remove unneeded properties for consistency with the previous version.
        foreach ($unneededproperties as $prop) {
            unset($userdesc->keys[$prop]);
        }

        // Override property attributes for consistency with the previous version.
        $userdesc->keys['fullname']->type = PARAM_NOTAGS;
        $userdesc->keys['profileimageurlsmall']->required = VALUE_OPTIONAL;
        $userdesc->keys['profileimageurl']->required = VALUE_OPTIONAL;
        $userdesc->keys['email']->desc = 'Email address';
        $userdesc->keys['idnumber']->desc = 'The idnumber of the user';
        $userdesc->keys['recordid'] = new external_value(PARAM_INT, 'record id');

        // Define other keys.
        $otherkeys = [
            'submitted' => new external_value(PARAM_BOOL, 'have they submitted their assignment'),
            'requiregrading' => new external_value(PARAM_BOOL, 'is their submission waiting for grading'),
            'submissionstatus' => new external_value(PARAM_ALPHA, 'The submission status (new, draft, reopened or submitted).
                Empty when not submitted.', VALUE_OPTIONAL),
        ];

        // Merge keys.
        $userdesc->keys = array_merge($userdesc->keys, $otherkeys);
        return new external_multiple_structure($userdesc);
    }
}
