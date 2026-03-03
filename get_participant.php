<?php
// define('AJAX_SCRIPT', true);
require_once('../../config.php');
require_sesskey();
require_login();
$id = required_param('id', PARAM_INT);
global $DB,$PAGE;
$context = context_system::instance(); // Or set a more specific context if needed
$PAGE->set_context($context);
$user = $DB->get_record_sql("SELECT * FROM {user} WHERE id=".$id."");
if($user){
$userimgpic = \theme_remui\utility::get_user_picture($user, 50);
	$html = '<a href="/user/view.php?id='.$user->id.'"><img src="'.$userimgpic.'" class="img-rounded" height="55" role="presentation"><div><span class="userfullname">'.fullname($user).'</span><em class="nowrap emailid"><small>'.$user->email.'</small></em></div></a>';
}else{
	$html = '';
}
$data = array("html" => $html);
echo json_encode($data);
die;
