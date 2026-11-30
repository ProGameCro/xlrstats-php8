<?php
/**
 * Cloudflare Turnstile (anti-bot check) for the register, login and password reset forms.
 *
 * Settings are edited in Dashboard > Anti-bot and stored in app/Config/antibot_settings.php
 * (the secret key AES encrypted). Keys: https://dash.cloudflare.com > Turnstile.
 */
App::uses('Security', 'Utility');

class Turnstile {

	const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

/**
 * Forms that can be protected
 *
 * @var array
 */
	public static $forms = array(
		'register' => 'Registration',
		'login' => 'Login',
		'reset' => 'Password reset request',
	);

/**
 * @var array|null
 */
	protected static $_settings = null;

/**
 * @return string
 */
	public static function file() {
		return APP . 'Config' . DS . 'antibot_settings.php';
	}

/**
 * @return array
 */
	public static function load() {
		if (static::$_settings === null) {
			$file = static::file();
			$settings = is_file($file) ? include $file : array();
			static::$_settings = is_array($settings) ? $settings : array();
		}
		return static::$_settings;
	}

/**
 * Is the check on for this form (and are the keys set)?
 *
 * @param string $form register, login or reset
 * @return bool
 */
	public static function enabled($form) {
		$s = static::load();
		return !empty($s['enabled']) && !empty($s['site_key']) && !empty($s['secret'])
			&& !empty($s['forms']) && in_array($form, (array)$s['forms'], true);
	}

/**
 * @return string
 */
	public static function siteKey() {
		$s = static::load();
		return isset($s['site_key']) ? (string)$s['site_key'] : '';
	}

/**
 * Checks the token the widget added to the form with Cloudflare.
 *
 * @param string $token value of the "cf-turnstile-response" field
 * @param string|null $ip visitor ip
 * @param array $errors Cloudflare error codes
 * @return bool
 */
	public static function verify($token, $ip = null, &$errors = array()) {
		$errors = array();
		$token = is_string($token) ? trim($token) : '';
		if ($token === '' || strlen($token) > 2048) {
			$errors[] = 'missing-input-response';
			return false;
		}
		$s = static::load();
		$secret = static::decrypt(isset($s['secret']) ? $s['secret'] : '');
		if ($secret === '') {
			$errors[] = 'missing-input-secret';
			return false;
		}
		$fields = array('secret' => $secret, 'response' => $token);
		if ($ip) {
			$fields['remoteip'] = (string)$ip;
		}
		$url = Configure::read('Turnstile.verifyUrl') ? (string)Configure::read('Turnstile.verifyUrl') : self::VERIFY_URL;
		$body = static::_post($url, http_build_query($fields));
		if ($body === false) {
			// Cloudflare not reachable: let the visitor through rather than locking everybody out
			CakeLog::write('error', 'Turnstile: verification request to Cloudflare failed, request allowed');
			return true;
		}
		$result = json_decode($body, true);
		if (!empty($result['success'])) {
			return true;
		}
		$errors = isset($result['error-codes']) ? (array)$result['error-codes'] : array('invalid-response');
		// a wrong secret key is a setup error, not a bot: do not lock everybody (and the admin) out
		if (array_intersect($errors, array('invalid-input-secret', 'missing-input-secret'))) {
			CakeLog::write('error', 'Turnstile: Cloudflare does not accept the secret key (Dashboard > Anti-bot), request allowed');
			return true;
		}
		return false;
	}

/**
 * Validates and stores the settings. An empty secret keeps the stored one.
 *
 * @param array $data
 * @param array $errors
 * @return array|false
 */
	public static function save($data, &$errors = array()) {
		$errors = array();
		$old = static::load();
		$data = (array)$data;
		$siteKey = isset($data['site_key']) && is_string($data['site_key']) ? trim($data['site_key']) : '';
		$secret = isset($data['secret']) && is_string($data['secret']) ? trim($data['secret']) : '';
		$s = array(
			'enabled' => !empty($data['enabled']),
			'site_key' => $siteKey,
			'secret' => $secret !== '' ? static::encrypt($secret) : (isset($old['secret']) ? $old['secret'] : ''),
			'forms' => array(),
		);
		foreach (array_keys(static::$forms) as $form) {
			if (!empty($data['form_' . $form])) {
				$s['forms'][] = $form;
			}
		}
		if ($siteKey !== '' && !preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $siteKey)) {
			$errors['site_key'] = 'This does not look like a Turnstile site key.';
		}
		if ($secret !== '' && !preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $secret)) {
			$errors['secret'] = 'This does not look like a Turnstile secret key.';
		}
		if ($s['enabled'] && ($siteKey === '' || $s['secret'] === '')) {
			$errors['enabled'] = 'Enter the site key and the secret key first.';
		}
		if ($errors) {
			return false;
		}
		$code = "<?php\n// Written by Dashboard > Anti-bot. Do not edit while the site is in use.\nreturn " . var_export($s, true) . ";\n";
		$file = static::file();
		$tmp = $file . '.' . getmypid() . '.tmp';
		if (@file_put_contents($tmp, $code, LOCK_EX) === false || !@rename($tmp, $file)) {
			@unlink($tmp);
			$errors['file'] = 'app/Config/antibot_settings.php could not be written: app/Config must be writable by the web server.';
			return false;
		}
		@chmod($file, 0640);
		if (function_exists('opcache_invalidate')) {
			@opcache_invalidate($file, true);
		}
		static::$_settings = $s;
		return $s;
	}

/**
 * @param string $plain
 * @return string
 */
	public static function encrypt($plain) {
		return 'aes:' . base64_encode(Security::encrypt($plain, static::_key()));
	}

/**
 * @param string $stored
 * @return string
 */
	public static function decrypt($stored) {
		if (!is_string($stored) || strpos($stored, 'aes:') !== 0) {
			return '';
		}
		$plain = Security::decrypt(base64_decode(substr($stored, 4)), static::_key());
		return $plain === false ? '' : $plain;
	}

/**
 * @return string
 */
	protected static function _key() {
		return hash('sha256', 'xlrstats-turnstile|' . Configure::read('Security.salt'));
	}

/**
 * @param string $url
 * @param string $body form encoded
 * @return string|false
 */
	protected static function _post($url, $body) {
		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt_array($ch, array(
				CURLOPT_POST => true,
				CURLOPT_POSTFIELDS => $body,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_CONNECTTIMEOUT => 8,
				CURLOPT_TIMEOUT => 10,
				CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
			));
			$result = curl_exec($ch);
			$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			return ($result === false || $status >= 500 || $status === 0) ? false : $result;
		}
		$context = stream_context_create(array('http' => array(
			'method' => 'POST',
			'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
			'content' => $body,
			'timeout' => 10,
			'ignore_errors' => true,
		)));
		return @file_get_contents($url, false, $context);
	}
}
