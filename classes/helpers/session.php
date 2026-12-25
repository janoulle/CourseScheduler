<?php
define('SECRET','>hxJ%.v>`iVok[Hc72oV7@%z-CN(]RF^-E&jE,+L6vnB[@;j*.}{OA8/[pU]|n?&');
define('HASH',md5(dirname(__FILE__) . SECRET) );
define('KEY','cp_sess_' . HASH);

//http://www.cs.wcupa.edu/~rkline/php/sessions.html
class Session {
    private $session_name;

    function __construct(){
        if (session_status() === PHP_SESSION_ACTIVE) {
            $parameters = session_get_cookie_params();
            if (session_name() !== 'CoursePicker' ||
                ini_get('session.use_strict_mode') !== '1' ||
                ini_get('session.use_only_cookies') !== '1' ||
                ini_get('session.use_trans_sid') !== '0' ||
                !$parameters['secure'] || !$parameters['httponly'] ||
                $parameters['domain'] !== '' || $parameters['samesite'] !== 'Lax') {
                throw new RuntimeException('Session security settings are unavailable.');
            }
            $this->session_name = 'CoursePicker';
            return;
        }
        foreach ([
            'session.use_cookies' => '1',
            'session.use_only_cookies' => '1',
            'session.use_strict_mode' => '1',
            'session.use_trans_sid' => '0'
        ] as $setting => $value) {
            if (ini_set($setting, $value) === false) {
                throw new RuntimeException('Session security settings are unavailable.');
            }
        }
        if (session_save_path(dirname($_SERVER['DOCUMENT_ROOT']) . '/sessions/coursepicker') === false ||
            !session_set_cookie_params([
                'lifetime' => 86400, 'path' => '/', 'domain' => '',
                'secure' => true, 'httponly' => true, 'samesite' => 'Lax'
            ]) ||
            session_name('CoursePicker') === false || !session_start()) {
            throw new RuntimeException('Session storage is unavailable.');
        }
        $this->session_name = 'CoursePicker';
    }
    
    //__set: $_SESSION[KEY]['var'] = 17
    public function __set($name,$value) {
        $_SESSION[KEY][$name] = $value;
    }
    
    //__get: $value =& $_SESSION[KEY]['var'];
    public function & __get($name) {
        return $_SESSION[KEY][$name];
    }

    // __toString
    public function __toString() {
		return isset($_SESSION[KEY]) ? print_r($_SESSION[KEY],true) : "null";
        /*$sess = $_SESSION[KEY];
        foreach ($sess as $key => $value) {
            if (!isset($value)) unset($sess[$key]); 
        }
        print_r($sess,true);*/
    }
        
    //__isset: if (isset($_SESSION[KEY]['var'])) 
    public function __isset($name) {
        return isset($_SESSION[KEY][$name]);
    }
    
    // __unset: unset($_SESSION[KEY]['var']);
    public function __unset($name) {
        unset($_SESSION[KEY][$name]);
    }
    
    public function unsetAll() {
        unset($_SESSION[KEY]);
    }
    
    public function getSessionName(){
        return $this->session_name;
    }
}
