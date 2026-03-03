<?php
require_once('../../config.php');
require_once($CFG->dirroot.'/local/resources/lib.php');
global $USER, $CFG, $PAGE, $OUTPUT;
$pageno = optional_param('page', 0, PARAM_INT);
$pageno = optional_param('p', $pageno, PARAM_INT);
$pagesize = optional_param('s', 0, PARAM_INT);
$sortorder = optional_param('o', null, PARAM_INT);
$page_custom       = optional_param('page', 0, PARAM_INT);//Added by Nitesh
$page = optional_param('page', 0, PARAM_INT);   // which page to show
$perpage = optional_param('perpage', 10, PARAM_INT);
$sort         = optional_param('sort', 'timemodified', PARAM_ALPHANUM); //Added by Nitesh
$dir          = optional_param('dir', '', PARAM_ALPHA); //Added by Nitesh
$url = new moodle_url('/mod/pitchperfect/scenariolist.php', []);
if (!empty($sort)) {
$url->param('sort', $sort);
}
if (!empty($dir)) {
$url->param('dir', $dir);
}
$PAGE->set_url($url);
$syscontext = context_system::instance();
$PAGE->set_context($syscontext);
$PAGE->set_pagelayout('taghub');
$PAGE->set_title('Resources List');
$PAGE->requires->css(new moodle_url($CFG->wwwroot . '/local/resources/style.css'), true);
$PAGE->requires->css(new moodle_url($CFG->wwwroot . '/mod/pitchperfect/style.css'), true);

require_login();
echo $OUTPUT->header();
echo $OUTPUT->heading('Scenarios', 1, 'resourcelistheading');
echo '<a href="'.$CFG->wwwroot.'/mod/pitchperfect/scenario.php" class="addnewbtn text-decoration-none mx-2 px-2">
<span class="text m-l-0">Add New</span><i class="icon fa-light fa-plus-circle mx-0" style="padding-left:10px;"></i></a>';

echo '<div id="topictable" class="scenariotable">';
echo '<div class="topictable_head">
<div class="topictable_col1"><a href="'.$CFG->wwwroot.'/mod/pitchperfect/scenariolist.php?sort=name">'.get_string('title','theme_remui').'</a></div>
<div class="topictable_col2">'.get_string('description','theme_remui').'</div>
<div class="topictable_col3">'.get_string('profileandrole', 'mod_pitchperfect').'</div>
<div class="topictable_col4">'.get_string('prevcommunication', 'mod_pitchperfect').'</div>
<div class="topictable_col5">'.get_string('marketinglead', 'mod_pitchperfect').'</div>
<div class="topictable_col6">'.get_string('currsituation', 'mod_pitchperfect').'</div>
<div class="topictable_col7"><a style="text-decoration:none !important;cursor:default;" href="javascript:void(0);">'.get_string('actions').'</a></div>
</div>';

$results_per_page =20;
$limit = 0;
$countreq = get_scenario_data(true, $sort, $dir, $limit);
$records = get_scenario_data(false, $sort, $dir, $limit, $page_custom);
$rowfrom =  ($page_custom*$results_per_page);
$number_of_page = ceil ($countreq / $results_per_page);
// $records = array_slice($allreq, $rowfrom, $results_per_page);

if($records){
	foreach($records as $record){
		$desc = strip_tags($record->description);
		$fullscenario = strip_tags($record->scenario);
		$profileandrole = strip_tags($record->profileandrole);
		$previouscommunication	 = strip_tags($record->previouscommunication);
		$marketinglead	 = strip_tags($record->marketinglead);
		$currentsituation	 = strip_tags($record->currentsituation);
		if (\core_text::strlen($desc) < 25) {
			$finaldesc = $desc;
		}else{
			$finaldesc = \core_text::substr($desc, 0, 25). '...';
		}				
		if (\core_text::strlen($profileandrole) < 25) {
			$finalpr = $profileandrole;
		}else{
			$finalpr = \core_text::substr($profileandrole, 0, 25). '...';
		}			
		if (\core_text::strlen($previouscommunication) < 25) {
			$finalpc = $previouscommunication;
		}else{
			$finalpc = \core_text::substr($previouscommunication, 0,25). '...';
		}			
		if (\core_text::strlen($marketinglead) < 25) {
			$finalml = $marketinglead;
		}else{
			$finalml = \core_text::substr($marketinglead, 0,25). '...';
		}		
		if (\core_text::strlen($currentsituation) < 25) {
			$finalcs = $currentsituation;
		}else{
			$finalcs = \core_text::substr($currentsituation, 0,25). '...';
		}		
/* 		if (\core_text::strlen($fullscenario) < 25) {
			$scen = $fullscenario;
		}else{
			$scen = \core_text::substr($fullscenario, 0, 25). '...';
		} */
		echo '<div class="topictable_row maindiss_row">
		<div class="topictable_col1">'.$record->name.'</div>
		<div class="topictable_col2 my-auto" data-toggle="popover" data-title="" data-html=true data-content="'.$desc.'">'.$finaldesc.'</div>
		<div class="topictable_col3 my-auto" data-toggle="popover" data-title="" data-html=true data-content="'.$profileandrole.'">'.$finalpr.'</div>
		<div class="topictable_col4 my-auto" data-toggle="popover" data-title="" data-html=true data-content="'.$previouscommunication.'">'.$finalpc.'</div>
		<div class="topictable_col5 my-auto" data-toggle="popover" data-title="" data-html=true data-content="'.$marketinglead.'">'.$finalml.'</div>
		<div class="topictable_col6 my-auto" data-toggle="popover" data-title="" data-html=true data-content="'.$currentsituation.'">'.$finalcs.'</div>';
		echo '<div class="topictable_col7 my-auto text-right">';
		if(is_user_role(CONTENT_ADMIN_SHORT, $USER->id) || is_user_role(CONTENT_CREATOR_SHORT, $USER->id) || is_siteadmin()){
			echo '<a href="'.$CFG->wwwroot.'/mod/pitchperfect/scenario.php?id='.$record->id.'" class="actionicon"><i class="fa-light fa-edit"></i></a><a href="'.$CFG->wwwroot.'/mod/pitchperfect/deletescenario.php?id='.$record->id.'" class="actionicon"><i class="fa-light fa-trash-can"></i></a>';
		}else{
			echo '';
		}
		echo '</div></div>';
	}
}else{
	echo '<div class="mx-auto mt-5 w-100 text-center">No scenario</div>';
	echo '<style>#page-local-resources-resourceslist  #topictable .topictable_head{display:none;}</style>';
}
echo '</div>';

$paginationurl = $PAGE->url;
$paginationurl->remove_params('page');
echo $OUTPUT->paging_bar($countreq, $page, $results_per_page, $paginationurl); 

function get_scenario_data($count, $sort, $dir, $limit,$page=0){
	global $CFG,$DB,$USER;
	$items = array();
	$order = 'ORDER BY ps.timemodified DESC';
	if($sort == 'name'){
		$order = 'ORDER BY ps.name '.$dir;
	}
	$results_per_page = 20;
	$rowfrom =  ($page*$results_per_page);
	$limitcon = ($count) ? "" : "LIMIT $rowfrom, $results_per_page";
	$records = $DB->get_records_sql("SELECT ps.* FROM {pitchperfect_scenario} as ps WHERE id > 0 $order $limitcon");
	foreach($records as $record){
		$items[] = $record;
	}
	if (!$limit) {
		$limit = count($items);
	}
	if($count){
		$items = count($items);
	}/* else{
		$items = array_slice($items, 0, $limit);
	} */
	return $items;
}
echo $OUTPUT->footer();

?>
