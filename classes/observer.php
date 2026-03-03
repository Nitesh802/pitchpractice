<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Event observer for mod_pitchperfect.
 */
class mod_pitchperfect_observer {
	//add events here
	public static function remove_module(\core\event\base $event) {
        global $DB;

        $DB->delete_records('pitchperfect_submissions', array('cmid' => $event->objectid));
    }
}
