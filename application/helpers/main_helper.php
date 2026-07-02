<?php
class Encryption {
    public static $skey = "SuPerEncKey2010"; // you can change it
    //$skey=$skey."\0";
    public static function init() {
        self::$skey = self::$skey."\0";
    }

    public  function safe_b64encode($string) {

        $data = base64_encode($string);
        $data = str_replace(array('+','/','='),array('-','_',''),$data);
        return $data;
    }

    public function safe_b64decode($string){
        $data = str_replace(array('-','_'),array('+','/'),$string);
        $mod4 = strlen($data) % 4;
        if ($mod4) {
            $data .= substr('====', $mod4);
        }
        return base64_decode($data);
    }

    public function encode($value){

        if(!$value){return false;}
        $text = $value;
        $iv_size = mcrypt_get_iv_size(MCRYPT_RIJNDAEL_256, MCRYPT_MODE_ECB);
        $iv = mcrypt_create_iv($iv_size, MCRYPT_RAND);
        $crypttext = mcrypt_encrypt(MCRYPT_RIJNDAEL_256, self::$skey, $text, MCRYPT_MODE_ECB, $iv);
        return trim($this->safe_b64encode($crypttext));
    }

    public function decode($value){

        if(!$value){return false;}
        $crypttext = $this->safe_b64decode($value);
        $iv_size = mcrypt_get_iv_size(MCRYPT_RIJNDAEL_256, MCRYPT_MODE_ECB);
        $iv = mcrypt_create_iv($iv_size, MCRYPT_RAND);
        $decrypttext = mcrypt_decrypt(MCRYPT_RIJNDAEL_256, self::$skey, $crypttext, MCRYPT_MODE_ECB, $iv);
        return trim($decrypttext);
    }
}

function GetEncryption($txt) {
    $encrypt = new Encryption();
    return $encrypt->encode($txt);
}
function GetDecryption($txt) {
    $encrypt = new Encryption();
    return $encrypt->decode($txt);
}
function SetLoginSession($login){
    $CI =& get_instance();
    $CI->load->library('session');
    $CI->session->set_userdata('logged_in', $login);
}
function UnsetLoginSession(){
    $CI =& get_instance();
    $CI->load->library('session');
    $CI->session->unset_userdata('logged_in');
}
function IsLogin(){
    $CI =& get_instance();
    $CI->load->library('session');
    if($CI->session->userdata('logged_in')){
        return true;
    }else{
        return false;
    }
}
function GetLoggedUser() {
    $CI =& get_instance();
    $CI->load->library('session');
    return $CI->session->userdata('logged_in');
}
function ShowJsonError($error){
    echo json_encode(array('error'=>$error));
}
function ShowJsonSuccess($success, $arr=null){
  $resp = array('error'=>0,'success'=>$success);
  if(!empty($arr) && is_array($arr)) {
    $resp = array_merge($resp, $arr);
  }

  echo json_encode($resp);
}
function GetCombobox($query,$primary,$view,$selected=null,$addempty=false,$retval=false,$emptytext=''){
    $CI =& get_instance();
    $q = $CI->db->query($query)->result_array();
    $opt = '';
    if($addempty) {
        $opt .= '<option value="">'.$emptytext.'</option>';
    }
    foreach($q as $r){
        if(is_array($view)){
            if(is_array($view[0])) {
                $arrView = [];
                foreach($view[0] as $v) {
                    $arrView[] = $r[$v];
                }
                $views = join($view[1], $arrView);
            } else {
                $views = $r[$view[0]]." (".$r[$view[1]].")";
            }


        }else{
            $views = $r[$view];
        }
        if(!empty($selected)) {
            if(is_array($selected)) {
                if(in_array($r[$primary], $selected)) {
                    $opt .= '<option selected="selected" value="'.$r[$primary].'">'.$views.'</option>';
                }
                else {
                    $opt .= '<option value="'.$r[$primary].'">'.$views.'</option>';
                }
            }
            else {
                if($r[$primary] == $selected){
                    $opt .= '<option selected="selected" value="'.$r[$primary].'">'.$views.'</option>';
                }else{
                    $opt .= '<option value="'.$r[$primary].'">'.$views.'</option>';
                }
            }
        }
        else {
            $opt .= '<option value="'.$r[$primary].'">'.$views.'</option>';
        }
    }
    if($retval) return $opt;
    else echo $opt;
}
function GetLastID($tbl, $col) {
    $CI =& get_instance();
    $last = $CI->db->select($col)->order_by($col, 'desc')->get($tbl)->row_array();
    return $last ? $last[$col] : 0;
}
function GetSetting($settingname) {
    $CI =& get_instance();
    if(!isset($GLOBALS['_app_settings_cache']) || !is_array($GLOBALS['_app_settings_cache'])) {
        $GLOBALS['_app_settings_cache'] = array();
        $settings = $CI->db->get(TBL__SETTINGS)->result_array();
        foreach($settings as $setting) {
            $GLOBALS['_app_settings_cache'][$setting[COL_SETTINGNAME]] = $setting[COL_SETTINGVALUE];
        }
    }

    if(array_key_exists($settingname, $GLOBALS['_app_settings_cache'])) {
        return $GLOBALS['_app_settings_cache'][$settingname];
    }
    else return "";
}
function SetSetting($settingname, $settingvalue) {
    $CI =& get_instance();
    $CI->db->where(COL_SETTINGNAME, $settingname);
    $CI->db->update(TBL__SETTINGS, array(COL_SETTINGVALUE=>$settingvalue));
    if(isset($GLOBALS['_app_settings_cache']) && is_array($GLOBALS['_app_settings_cache'])) {
        $GLOBALS['_app_settings_cache'][$settingname] = $settingvalue;
    }

}
function GetVisitorStats() {
    if(isset($GLOBALS['_app_visitor_stats_cache']) && is_array($GLOBALS['_app_visitor_stats_cache'])) {
        return $GLOBALS['_app_visitor_stats_cache'];
    }

    $CI =& get_instance();
    $todayStart = date('Y-m-d 00:00:00');
    $tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
    $monthStart = date('Y-m-01 00:00:00');
    $nextMonthStart = date('Y-m-01 00:00:00', strtotime('first day of next month'));

    $stats = array(
        'today' => (int)$CI->db
            ->where(COL_TIMESTAMP.' >=', $todayStart)
            ->where(COL_TIMESTAMP.' <', $tomorrowStart)
            ->count_all_results(TBL__LOGS),
        'monthly' => (int)$CI->db
            ->where(COL_TIMESTAMP.' >=', $monthStart)
            ->where(COL_TIMESTAMP.' <', $nextMonthStart)
            ->count_all_results(TBL__LOGS),
        'total' => (int)$CI->db->count_all_results(TBL__LOGS)
    );

    $GLOBALS['_app_visitor_stats_cache'] = $stats;
    return $stats;
}
function IsNotificationActive($id){
    $CI =& get_instance();
    $CI->load->database();
    $row = $CI->db->where(COL_NOTIFICATIONID,$id)->get(TBL_NOTIFICATIONS)->row();
    if(empty($row)){
        return FALSE;
    }else{
        if($row->IsActive){
            return TRUE;
        }else{
            return FALSE;
        }
    }
}
function GetNotification($id){
    $CI =& get_instance();
    $CI->load->database();
    $row = $CI->db->where(COL_NOTIFICATIONID,$id)->get(TBL_NOTIFICATIONS)->row_array();
    if(empty($row)){
        return FALSE;
    }else{
        return $row;
    }
}
function SetNotification($id, $value) {
    $CI =& get_instance();
    $CI->db->where(COL_NOTIFICATIONID, $id);
    $CI->db->update(TBL_NOTIFICATIONS, $value);

}
function GetEmailConfig(){
    $local = array(
        'protocol' => 'smtp',
        'smtp_host' => GetSetting(SETTING_SMTPHOST),
        'smtp_port' => GetSetting(SETTING_SMTPPORT),
        'mailtype' => 'html',
        'smtp_user' => GetSetting(SETTING_SMTPEMAIL),
        'smtp_pass' => GetSetting(SETTING_SMTPPASSWORD)
    );
    $hosted = array(
        'mailtype' => 'html'
    );
    if(GetSetting(SETTING_EMAILPROTOCOL) == "smtp"){
        return $local;
    }else{
        return $hosted;
    }
}
function slugify($text) {
    // replace non letter or digits by -
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);

    // transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);

    // remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);

    // trim
    $text = trim($text, '-');

    // remove duplicate -
    $text = preg_replace('~-+~', '-', $text);

    // lowercase
    $text = strtolower($text);

    if (empty($text)) {
        return 'n-a';
    }

    return $text;
}
function random_color_part() {
    return str_pad( dechex( mt_rand( 0, 255 ) ), 2, '0', STR_PAD_LEFT);
}
function random_color() {
    return random_color_part() . random_color_part() . random_color_part();
}
function desimal($number,$digit=0){
    return number_format($number,$digit,'.',',');
}
function rupiah($number,$digit=0){
    return "Rp <span>".number_format($number,$digit,'.',',')."</span>";
}
function toNum($t){
    $cariini = array(',');
    $a = str_replace($cariini,"",$t);
    return $a;
}
function GenerateNo($no, $length=5, $pad="0") {
    return str_pad($no, $length, $pad, STR_PAD_LEFT);
}
function in_assoc($needle,$array)
{
    $key = array_keys($array);
    $value = array_values($array);
    if (in_array($needle,$key)){return true;}
    elseif (in_array($needle,$value)){return true;}
    else {return false;}
}
function in_assoc_val($needle,$array)
{
    //$key = array_keys($array);
    $value = array_values($array);
    if (in_array($needle,$value)){return true;}
    else {return false;}
}
function human_filesize($bytes, $dec = 2)
{
    $size   = array('B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
    $factor = floor((strlen($bytes) - 1) / 3);

    return sprintf("%.{$dec}f", $bytes / pow(1024, $factor)) . @$size[$factor];
}
