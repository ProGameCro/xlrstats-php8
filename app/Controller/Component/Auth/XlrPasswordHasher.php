<?php
/**
 * XLRstats : Real Time Player Stats (http://www.xlrstats.com)
 *
 * Licensed under the Creative Commons BY-NC-SA 3.0 License
 * Redistributions of files must retain the above copyright notice.
 *
 * @link          http://www.xlrstats.com
 * @license       Creative Commons BY-NC-SA 3.0 License (http://creativecommons.org/licenses/by-nc-sa/3.0/)
 * @package       app.Controller.Component.Auth
 */

App::uses('AbstractPasswordHasher', 'Controller/Component/Auth');
App::uses('Security', 'Utility');

/**
 * Password hasher using password_hash() (bcrypt / PHP default algorithm).
 *
 * Older XLRstats installs stored salted SHA1 hashes (Security::hash($password, 'sha1', true)).
 * Those are still accepted by check(); needsRehash() tells the caller to replace them with a
 * modern hash after a successful login.
 */
class XlrPasswordHasher extends AbstractPasswordHasher {

/**
 * Generates a password hash
 *
 * @param string $password Plain text password
 * @return string
 */
	public function hash($password) {
		return password_hash((string)$password, PASSWORD_DEFAULT);
	}

/**
 * Checks a plain text password against a stored hash (modern or legacy)
 *
 * @param string $password Plain text password
 * @param string $hashedPassword Stored hash
 * @return bool
 */
	public function check($password, $hashedPassword) {
		$password = (string)$password;
		$hashedPassword = (string)$hashedPassword;
		if ($hashedPassword === '' || $password === '') {
			return false;
		}
		if (static::isLegacyHash($hashedPassword)) {
			return hash_equals($hashedPassword, Security::hash($password, 'sha1', true));
		}
		return password_verify($password, $hashedPassword);
	}

/**
 * True when the stored hash should be replaced by a new one
 *
 * @param string $hashedPassword Stored hash
 * @return bool
 */
	public function needsRehash($hashedPassword) {
		$hashedPassword = (string)$hashedPassword;
		return static::isLegacyHash($hashedPassword) || password_needs_rehash($hashedPassword, PASSWORD_DEFAULT);
	}

/**
 * Legacy hashes are 40 character hex strings (salted SHA1)
 *
 * @param string $hashedPassword Stored hash
 * @return bool
 */
	public static function isLegacyHash($hashedPassword) {
		return (bool)preg_match('/^[0-9a-f]{40}$/i', (string)$hashedPassword);
	}

}
