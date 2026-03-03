<?php
defined('MOODLE_INTERNAL') || die();

$observers = array(
	array(
			'eventname'   => '\core\event\course_module_deleted',
			'callback'    => 'mod_pitchperfect_observer::remove_module'
	)
	// array(
        // 'eventname' => '\core\event\user_enrolment_created',
        // 'callback'    => 'mod_pitchperfect_observer::user_enrolment_created',
    // )
);
