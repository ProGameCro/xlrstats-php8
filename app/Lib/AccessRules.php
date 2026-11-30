<?php
/**
 * Registration / login rules from Dashboard > Anti-bot:
 *  - e-mail: block disposable addresses, optionally free webmail, own list of blocked domains
 *  - VPN / proxy detection of the visitor's IP with proxycheck.io (free: 100 checks a day,
 *    1000 with a free key), results cached for a day per IP
 *
 * Stored in app/Config/access_rules.php (the proxycheck key AES encrypted).
 */
App::uses('Security', 'Utility');
App::uses('Cache', 'Cache');

class AccessRules {

	const PROXYCHECK_URL = 'https://proxycheck.io/v2/';

/**
 * @var array|null
 */
	protected static $_settings = null;

/**
 * @return string
 */
	public static function file() {
		return APP . 'Config' . DS . 'access_rules.php';
	}

/**
 * @return array
 */
	public static function load() {
		if (static::$_settings === null) {
			$file = static::file();
			$s = is_file($file) ? include $file : array();
			static::$_settings = (is_array($s) ? $s : array()) + array(
				'email_block_disposable' => false,
				'email_block_free' => false,
				'email_blocked' => array(),
				'email_allowed' => array(),
				'vpn_enabled' => false,
				'vpn_key' => '',
				'vpn_register' => true,
				'vpn_login' => false,
			);
		}
		return static::$_settings;
	}

/**
 * Checks the e-mail address of a new account.
 *
 * @param string $email
 * @param string $reason message for the visitor
 * @return bool
 */
	public static function emailAllowed($email, &$reason = '') {
		$reason = '';
		$s = static::load();
		$at = strrpos((string)$email, '@');
		if ($at === false) {
			return true; // the normal validation reports invalid addresses
		}
		$domain = strtolower(trim(substr($email, $at + 1), " .\t\n\r"));
		$candidates = static::_domainAndParents($domain);
		if (array_intersect($candidates, (array)$s['email_allowed'])) {
			return true;
		}
		if (array_intersect($candidates, (array)$s['email_blocked'])) {
			$reason = __('E-mail addresses from %s can not be used here.', $domain);
			return false;
		}
		if ($s['email_block_disposable']) {
			$disposable = static::domainMap('disposable');
			$isDisposable = static::_inMap($candidates, $disposable);
			if (!$isDisposable) {
				// temporary mail services use new domains all the time, but receive their mail on the
				// same few mail servers: a domain whose mail server is a known service is disposable too
				$mx = static::mailHosts($domain);
				if ($mx === array()) {
					$reason = __('The domain %s can not receive e-mail. Please check the address.', $domain);
					return false;
				}
				foreach ((array)$mx as $host) {
					if (static::_inMap(static::_domainAndParents(strtolower(rtrim($host, '.'))), $disposable)) {
						$isDisposable = true;
						break;
					}
				}
			}
			if ($isDisposable) {
				$reason = __('Temporary / disposable e-mail addresses can not be used. Please use your real address.');
				return false;
			}
		}
		if ($s['email_block_free'] && static::_inMap($candidates, static::domainMap('free'))) {
			$reason = __('Free webmail addresses (%s) can not be used here.', $domain);
			return false;
		}
		return true;
	}

/**
 * Checks the visitor's IP for VPN / proxy use.
 *
 * @param string $ip
 * @param string $context register or login
 * @param string $reason message for the visitor
 * @return bool
 */
	public static function ipAllowed($ip, $context, &$reason = '') {
		$reason = '';
		$s = static::load();
		if (empty($s['vpn_enabled']) || empty($s['vpn_' . $context])) {
			return true;
		}
		$result = static::proxyCheck($ip);
		if ($result && $result['proxy']) {
			$reason = __('Registration and login through a VPN or proxy (%s) are not allowed. Please switch it off and try again.', $result['type'] !== '' ? $result['type'] : 'proxy');
			CakeLog::write('security', sprintf('VPN/proxy blocked on %s: %s (%s %s)', $context, $ip, $result['type'], $result['provider']));
			return false;
		}
		return true;
	}

/**
 * proxycheck.io lookup (cached a day). Null when the IP is private or the service is not
 * reachable: then the visitor is let through.
 *
 * @param string $ip
 * @return array|null proxy (bool), type, provider
 */
	public static function proxyCheck($ip) {
		$ip = (string)$ip;
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) && !Configure::read('AccessRules.proxycheckUrl')) {
			return null;
		}
		$cacheKey = 'proxycheck_' . md5($ip);
		$cached = Cache::read($cacheKey, 'access_rules');
		if (is_array($cached)) {
			return $cached;
		}
		$s = static::load();
		$base = Configure::read('AccessRules.proxycheckUrl') ? (string)Configure::read('AccessRules.proxycheckUrl') : self::PROXYCHECK_URL;
		$query = array('vpn' => 1, 'asn' => 1);
		$key = static::decrypt($s['vpn_key']);
		if ($key !== '') {
			$query['key'] = $key;
		}
		$body = static::_get($base . rawurlencode($ip) . '?' . http_build_query($query));
		$data = $body !== false ? json_decode($body, true) : null;
		if (!is_array($data) || !isset($data[$ip]) || (isset($data['status']) && $data['status'] === 'error')) {
			CakeLog::write('error', 'proxycheck.io: no answer for ' . $ip . (isset($data['message']) ? ' (' . $data['message'] . ')' : '') . ', visitor allowed');
			return null;
		}
		$result = array(
			'proxy' => isset($data[$ip]['proxy']) && $data[$ip]['proxy'] === 'yes',
			'type' => isset($data[$ip]['type']) ? (string)$data[$ip]['type'] : '',
			'provider' => isset($data[$ip]['provider']) ? (string)$data[$ip]['provider'] : '',
		);
		Cache::write($cacheKey, $result, 'access_rules');
		return $result;
	}

/**
 * @param string $name disposable or free
 * @return array
 */
	public static function domainList($name) {
		static $lists = array();
		if (!isset($lists[$name])) {
			$file = APP . 'Lib' . DS . 'data' . DS . ($name === 'free' ? 'free_email_domains.txt' : 'disposable_domains.txt');
			$lists[$name] = is_file($file) ? static::parseDomains(file_get_contents($file)) : array();
		}
		return $lists[$name];
	}

/**
 * Domain list as lookup map (domain => true)
 *
 * @param string $name disposable or free
 * @return array
 */
	public static function domainMap($name) {
		static $maps = array();
		if (!isset($maps[$name])) {
			$maps[$name] = array_fill_keys(static::domainList($name), true);
		}
		return $maps[$name];
	}

/**
 * Mail servers of a domain (MX, else the domain itself when it has an address), cached a day.
 * array() when the domain can not receive mail, null when DNS does not work on this server.
 *
 * @param string $domain
 * @return array|null
 */
	public static function mailHosts($domain) {
		$override = Configure::read('AccessRules.mxOverride');
		if (is_array($override) && array_key_exists($domain, $override)) {
			return $override[$domain];
		}
		$cacheKey = 'mx_' . md5($domain);
		$cached = Cache::read($cacheKey, 'access_rules');
		if (is_array($cached)) {
			return $cached['hosts'];
		}
		$hosts = array();
		if (function_exists('getmxrr') && @getmxrr($domain, $mx) && $mx) {
			$hosts = $mx;
		} elseif (@checkdnsrr($domain, 'A') || @checkdnsrr($domain, 'AAAA')) {
			$hosts = array($domain);
		} elseif (!function_exists('getmxrr') || !@getmxrr('gmail.com', $test)) {
			return null; // no working DNS here: do not judge
		}
		Cache::write($cacheKey, array('hosts' => $hosts), 'access_rules');
		return $hosts;
	}

/**
 * @param array $candidates
 * @param array $map
 * @return bool
 */
	protected static function _inMap($candidates, $map) {
		foreach ($candidates as $c) {
			if (isset($map[$c])) {
				return true;
			}
		}
		return false;
	}

/**
 * Domain list from text (one per line or separated by commas / spaces, # comments).
 *
 * @param string $text
 * @return array
 */
	public static function parseDomains($text) {
		$out = array();
		foreach (preg_split('/[\s,;]+/', preg_replace('/#[^\n]*/', '', (string)$text)) as $d) {
			$d = strtolower(trim($d, " .@\t"));
			if ($d !== '' && preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}$/', $d)) {
				$out[$d] = $d;
			}
		}
		return array_values($out);
	}

/**
 * Validates and stores the settings. An empty key keeps the stored one.
 *
 * @param array $data
 * @param array $errors
 * @return array|false
 */
	public static function save($data, &$errors = array()) {
		$errors = array();
		$old = static::load();
		$data = (array)$data;
		$key = isset($data['vpn_key']) && is_string($data['vpn_key']) ? trim($data['vpn_key']) : '';
		if ($key !== '' && !preg_match('/^[A-Za-z0-9\-]{6,64}$/', $key)) {
			$errors['vpn_key'] = 'This does not look like a proxycheck.io key.';
		}
		$s = array(
			'email_block_disposable' => !empty($data['email_block_disposable']),
			'email_block_free' => !empty($data['email_block_free']),
			'email_blocked' => static::parseDomains(isset($data['email_blocked']) ? $data['email_blocked'] : ''),
			'email_allowed' => static::parseDomains(isset($data['email_allowed']) ? $data['email_allowed'] : ''),
			'vpn_enabled' => !empty($data['vpn_enabled']),
			'vpn_key' => $key !== '' ? static::encrypt($key) : (!empty($data['vpn_key_remove']) ? '' : $old['vpn_key']),
			'vpn_register' => !empty($data['vpn_register']),
			'vpn_login' => !empty($data['vpn_login']),
		);
		if ($errors) {
			return false;
		}
		$code = "<?php\n// Written by Dashboard > Anti-bot. Do not edit while the site is in use.\nreturn " . var_export($s, true) . ";\n";
		$file = static::file();
		$tmp = $file . '.' . getmypid() . '.tmp';
		if (@file_put_contents($tmp, $code, LOCK_EX) === false || !@rename($tmp, $file)) {
			@unlink($tmp);
			$errors['file'] = 'app/Config/access_rules.php could not be written: app/Config must be writable by the web server.';
			return false;
		}
		@chmod($file, 0640);
		if (function_exists('opcache_invalidate')) {
			@opcache_invalidate($file, true);
		}
		static::$_settings = null;
		return static::load();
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
		return hash('sha256', 'xlrstats-access-rules|' . Configure::read('Security.salt'));
	}

/**
 * mail.example.com -> mail.example.com, example.com
 *
 * @param string $domain
 * @return array
 */
	protected static function _domainAndParents($domain) {
		$parts = explode('.', $domain);
		$out = array();
		while (count($parts) >= 2) {
			$out[] = implode('.', $parts);
			array_shift($parts);
		}
		return $out;
	}

/**
 * @param string $url
 * @return string|false
 */
	protected static function _get($url) {
		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 6));
			$body = curl_exec($ch);
			$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			return ($body === false || $status === 0 || $status >= 500) ? false : $body;
		}
		$context = stream_context_create(array('http' => array('timeout' => 6, 'ignore_errors' => true)));
		return @file_get_contents($url, false, $context);
	}
}
