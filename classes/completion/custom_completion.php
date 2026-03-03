<?php
declare(strict_types=1);

namespace mod_pitchperfect\completion;

use core_completion\activity_custom_completion;

class custom_completion extends activity_custom_completion {

    /**
     * Fetches the completion state for a given completion rule.
     *
     * @param string $rule The completion rule.
     * @return int The completion state.
     */
    public function get_state(string $rule): int {
        global $DB;

        $this->validate_rule($rule);

        $userid = $this->userid;
        $rubiid = $this->cm->instance;

		// Get rubiboard details
		if (!($rubi=$DB->get_record('pitchperfect',array('id'=>$rubiid)))) {
			throw new \moodle_exception("Can't find pitchperfect {$cm->instance}");
		}
		// echo "SELECT COUNT(*) FROM {pitchperfect_submissions} WHERE userid=".$userid." AND cmid=".$this->cm->id."";
		if ($rule == 'completionsubmit') {
			$status = $DB->get_field_sql("SELECT COUNT(*) FROM {pitchperfect_submissions} WHERE userid=:userid AND cmid=:cmid",array('userid'=>$userid,'cmid'=>$this->cm->id)) >= 1;
			//check rubiboard or assign
		}else if ($rule == 'completiongrade') {
			$status = $DB->get_field_sql("SELECT COUNT(*) FROM {pitchperfect_submissions} WHERE userid=:userid AND cmid=:cmid AND clarityandstructure >=1",array('userid'=>$userid,'cmid'=>$this->cm->id)) >= 1;
		}else if ($rule == 'completionpassing') {
			$status = false;
			if($usersubmission = $DB->get_record_sql("SELECT * FROM {pitchperfect_submissions} WHERE userid=:userid AND cmid=:cmid",array('userid'=>$userid,'cmid'=>$this->cm->id))){
				$totalscore = $usersubmission->clarityandstructure + $usersubmission->customerrelevanceandinsight + $usersubmission->calladvancementandmomentum;
				$status = $totalscore >= $rubi->passinggrade;
			}
		}
		return $status ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Fetch the list of custom completion rules that this module defines.
     *
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return [
            'completionsubmit',
            'completiongrade',
            'completionpassing',
        ];
    }

    /**
     * Returns an associative array of the descriptions of custom completion rules.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        return [
            'completionsubmit' => get_string('completiondetail:submit', 'assign'),
            'completiongrade' => 'Receive a grade',
            'completionpassing' => 'Receive a passing grade',
        ];
    }

    /**
     * Returns an array of all completion rules, in the order they should be displayed to users.
     *
     * @return array
     */
    public function get_sort_order(): array {
        return [
            'completionview',
            'completionsubmit',
            'completiongrade',
            'completionpassing',
            'completionusegrade',
            'completionpassgrade',
        ];
    }
}
