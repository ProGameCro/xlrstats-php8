<?php
/**
 * Mail settings that are edited in the Dashboard (Dashboard > Mail) and stored in
 * app/Config/mail_settings.php. When that file does not exist, the 'default' config of
 * app/Config/email.php is used (PHP mail()).
 *
 * The SMTP password is stored encrypted (AES, key derived from Security.salt) and is
 * never sent back to the browser.
 */
App::uses('Security', 'Utility');

class MailSettings {

/**
 * Ready made settings for common providers: host, port, encryption, a username hint
 * and a help text shown in the Dashboard.
 *
 * @var array
 */
	public static $providers = array(
		'phpmail' => array(
			'name' => 'Server (PHP mail)',
			'help' => 'Sends through the mail server on this machine. Many VPS / cloud providers block outgoing port 25, then the mail never arrives: use one of the SMTP providers.',
		),
		'brevo_api' => array(
			'name' => 'Brevo API (recommended)',
			'api' => true,
			'help' => 'Sends over HTTPS (port 443), so it also works when the server blocks the SMTP ports. Free up to 300 mails per day. Create a free account on brevo.com, add and verify your sender address or domain (Senders, Domains & Dedicated IPs), then create an API key (SMTP & API > API keys) and paste it below. The From address must be a verified sender.',
		),
		'gmail' => array(
			'name' => 'Gmail',
			'host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls',
			'help' => 'Username: your full Gmail address. Password: an App password (Google account > Security > 2-Step Verification > App passwords), not your normal password. The sender must be the same Gmail address.',
		),
		'brevo' => array(
			'name' => 'Brevo SMTP',
			'host' => 'smtp-relay.brevo.com', 'port' => 587, 'encryption' => 'tls',
			'help' => 'Username and password: Brevo > SMTP & API > SMTP. Add and verify your domain or sender address in Brevo first.',
		),
		'mailgun' => array(
			'name' => 'Mailgun',
			'host' => 'smtp.mailgun.org', 'port' => 587, 'encryption' => 'tls',
			'help' => 'SMTP credentials of your Mailgun domain. For the EU region use the host smtp.eu.mailgun.org.',
		),
		'sendgrid' => array(
			'name' => 'SendGrid',
			'host' => 'smtp.sendgrid.net', 'port' => 587, 'encryption' => 'tls',
			'username' => 'apikey',
			'help' => 'Username: apikey (literally). Password: your SendGrid API key. The sender must be verified in SendGrid.',
		),
		'zoho' => array(
			'name' => 'Zoho Mail',
			'host' => 'smtp.zoho.eu', 'port' => 465, 'encryption' => 'ssl',
			'help' => 'Username: your Zoho address. Use smtp.zoho.com outside the EU. The sender must be your Zoho address.',
		),
		'cpanel' => array(
			'name' => 'cPanel mailbox (SMTP)',
			'host' => 'localhost', 'port' => 587, 'encryption' => 'none',
			'help' => 'Logs in to a mailbox created in cPanel. This only helps when the server itself can deliver mail (outgoing port 25 open).',
		),
		'custom' => array(
			'name' => 'Other SMTP server',
			'help' => 'Enter the SMTP details of your mail provider.',
		),
	);

/**
 * Name of the site for e-mails: the text logo (App.logoText), else the host of the site address.
 *
 * @return string
 */
	public static function siteName() {
		$name = trim((string)Configure::read('App.logoText'));
		if ($name !== '') {
			return $name;
		}
		$host = parse_url(static::siteUrl(), PHP_URL_HOST);
		return $host ? preg_replace('/^www\./i', '', $host) : 'XLRstats';
	}

/**
 * Address of the site for links in e-mails.
 *
 * @return string
 */
	public static function siteUrl() {
		$url = (string)Configure::read('App.mailBaseUrl');
		if ($url === '') {
			$url = Router::fullBaseUrl();
		}
		return rtrim($url, '/');
	}

/**
 * @return string
 */
	public static function file() {
		return APP . 'Config' . DS . 'mail_settings.php';
	}

/**
 * Stored settings (password still encrypted), or an empty array.
 *
 * @return array
 */
	public static function load() {
		$file = static::file();
		if (!is_file($file)) {
			return array();
		}
		$settings = include $file;
		return is_array($settings) ? $settings : array();
	}

/**
 * Validates and stores the settings. An empty password keeps the stored one.
 *
 * @param array $data posted values
 * @param array $errors validation errors (field => message)
 * @return array|false the stored settings
 */
	public static function save($data, &$errors = array()) {
		$errors = array();
		$old = static::load();
		$s = static::clean($data, $old, $errors);
		if ($errors) {
			return false;
		}
		$code = "<?php\n// Written by Dashboard > Mail. Do not edit while the site is in use.\nreturn " . var_export($s, true) . ";\n";
		$file = static::file();
		$tmp = $file . '.' . getmypid() . '.tmp';
		if (@file_put_contents($tmp, $code, LOCK_EX) === false || !@rename($tmp, $file)) {
			@unlink($tmp);
			$errors['file'] = 'app/Config/mail_settings.php could not be written: app/Config must be writable by the web server.';
			return false;
		}
		@chmod($file, 0640);
		if (function_exists('opcache_invalidate')) {
			@opcache_invalidate($file, true);
		}
		return $s;
	}

/**
 * Checks posted values and returns the settings to store / use.
 *
 * @param array $data
 * @param array $old stored settings (for the password)
 * @param array $errors
 * @return array
 */
	public static function clean($data, $old, &$errors) {
		$data = (array)$data;
		$get = function ($key) use ($data) {
			return isset($data[$key]) && is_scalar($data[$key]) ? trim((string)$data[$key]) : '';
		};
		$provider = $get('provider');
		if (!isset(static::$providers[$provider])) {
			$provider = 'phpmail';
		}
		$s = array(
			'provider' => $provider,
			'from_email' => $get('from_email'),
			'from_name' => preg_replace('/[\r\n<>"]+/', '', $get('from_name')),
		);
		if ($s['from_email'] !== '' && !filter_var($s['from_email'], FILTER_VALIDATE_EMAIL)) {
			$errors['from_email'] = 'Not a valid e-mail address.';
		}
		if (!empty(static::$providers[$provider]['api'])) {
			$password = isset($data['password']) && is_string($data['password']) ? trim($data['password']) : '';
			if ($password !== '') {
				$s['password'] = static::encrypt($password);
			} elseif (!empty($old['password']) && isset($old['provider']) && $old['provider'] === $provider) {
				$s['password'] = $old['password'];
			} else {
				$s['password'] = '';
				$errors['password'] = 'Enter the API key.';
			}
			if ($s['from_email'] === '') {
				$errors['from_email'] = 'Enter the sender address (verified in Brevo).';
			}
		} elseif ($provider !== 'phpmail') {
			$s['host'] = $get('host');
			$s['port'] = (int)$get('port');
			$s['encryption'] = in_array($get('encryption'), array('none', 'tls', 'ssl'), true) ? $get('encryption') : 'tls';
			$s['username'] = $get('username');
			if (!preg_match('/^[a-z0-9.\-]+$/i', $s['host'])) {
				$errors['host'] = 'Enter a host name like smtp.example.com.';
			}
			if ($s['port'] < 1 || $s['port'] > 65535) {
				$errors['port'] = 'Enter a port between 1 and 65535.';
			}
			if (preg_match('/[\r\n]/', $s['username'])) {
				$errors['username'] = 'Invalid username.';
			}
			$password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';
			if ($password !== '') {
				$s['password'] = static::encrypt($password);
			} elseif (!empty($old['password']) && isset($old['provider']) && $old['provider'] !== 'phpmail' && empty(static::$providers[$old['provider']]['api'])) {
				$s['password'] = $old['password'];
			} else {
				$s['password'] = '';
			}
		}
		return $s;
	}

/**
 * CakeEmail configuration for the stored settings, or null when none are stored.
 *
 * @param array|null $s settings (defaults to the stored ones)
 * @return array|null
 */
	public static function emailConfig($s = null) {
		if ($s === null) {
			$s = static::load();
		}
		if (empty($s['provider'])) {
			return null;
		}
		if ($s['provider'] === 'phpmail') {
			$config = array('transport' => 'Mail');
		} elseif ($s['provider'] === 'brevo_api') {
			$config = array(
				'transport' => 'Brevo',
				'apiKey' => static::decrypt(isset($s['password']) ? $s['password'] : ''),
				'timeout' => 20,
			);
			if (Configure::read('Brevo.apiUrl')) {
				$config['apiUrl'] = Configure::read('Brevo.apiUrl');
			}
		} else {
			$host = (string)$s['host'];
			$config = array(
				'transport' => 'Smtp',
				'host' => ($s['encryption'] === 'ssl' ? 'ssl://' : '') . $host,
				'port' => (int)$s['port'],
				'timeout' => 20,
				'tls' => $s['encryption'] === 'tls',
				'client' => parse_url((string)Configure::read('App.mailBaseUrl'), PHP_URL_HOST) ?: null,
			);
			if ((string)$s['username'] !== '') {
				$config['username'] = (string)$s['username'];
				$config['password'] = static::decrypt(isset($s['password']) ? $s['password'] : '');
			}
		}
		if (!empty($s['from_email'])) {
			$config['from'] = static::sender($s);
		}
		$config['charset'] = 'utf-8';
		$config['headerCharset'] = 'utf-8';
		return $config;
	}

/**
 * Sender as used by CakeEmail::from(): 'email' or array('email' => 'name').
 *
 * @param array|null $s
 * @return string|array|null
 */
	public static function sender($s = null) {
		if ($s === null) {
			$s = static::load();
		}
		if (empty($s['from_email'])) {
			return null;
		}
		return !empty($s['from_name']) ? array($s['from_email'] => $s['from_name']) : $s['from_email'];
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
		return hash('sha256', 'xlrstats-mail|' . Configure::read('Security.salt'));
	}
}
