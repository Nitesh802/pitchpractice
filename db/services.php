<?php
$functions = array(
    'mod_pitchperfect_list_participants' => array(
        'classname'     => 'mod_pitchperfect_external', // Class to handle the API logic
        'methodname'    => 'list_participants',        // Method to call in the class
        'classpath'     => 'mod/pitchperfect/externallib.php', // Path to the external lib
        'description'   => 'List the participants for a single PitchPerfect activity, with summary info.',
        'type'          => 'read',                    // Read-only access
        'ajax'          => true,                      // Enable AJAX calls
        'capabilities'  => 'mod/pitchperfect:view', // Required capabilities
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE) // Optional: Add to mobile service
    ),
);
