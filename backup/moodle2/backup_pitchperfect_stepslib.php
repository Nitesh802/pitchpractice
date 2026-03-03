<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Backup steps for mod_test are defined here.
 *
 * @package     mod_test
 * @category    backup
 * @copyright   2020 Nitesh Kumar <kumarnitesh802@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// For more information about the backup and restore process, please visit:
// https://docs.moodle.org/dev/Backup_2.0_for_developers
// https://docs.moodle.org/dev/Restore_2.0_for_developers

/**
 * Define the complete structure for backup, with file and id annotations.
 */
class backup_pitchperfect_activity_structure_step extends backup_activity_structure_step {

    /**
     * Defines the structure of the resulting xml file.
     *
     * @return backup_nested_element The structure wrapped by the common 'activity' element.
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');
		$pitchperfect = new backup_nested_element('pitchperfect', array('id'), array('id','course','name','intro','introformat','scenariotype','scenario','profileandrole','previouscommunication','marketinglead','currentsituation','revisesubmission','gradetype','passinggrade','completionsubmit','completiongrade','completionpassing','timecreated','timemodified'));
		// Define sources
        $pitchperfect->set_source_table('pitchperfect', array('id' => backup::VAR_ACTIVITYID));
        $pitchperfect->annotate_files('mod_pitchperfect', 'intro', null); // This file area hasn't itemid
        $pitchperfect->annotate_files('mod_pitchperfect', 'content', null); // This file area hasn't itemid
		return $this->prepare_activity_structure($pitchperfect);
    }
}
