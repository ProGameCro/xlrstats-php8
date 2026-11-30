<?php
/**
 * Profile pictures uploaded by users (Profile page). Stored as app/webroot/img/avatars/<user id>.jpg.
 *
 * Uploads are checked (size, real image type, dimensions) and, when GD is available, re-encoded:
 * cropped to a square, resized to 256x256 and saved as a new JPEG. Nothing of the uploaded file
 * itself is kept, and the file name is never taken from the upload.
 */
class Avatar {

	const SIZE = 256;
	const MAX_BYTES = 3145728;   // 3 MB
	const MAX_PIXELS = 40000000; // 40 megapixels (memory)

/**
 * @return string
 */
	public static function dir() {
		return WWW_ROOT . 'img' . DS . 'avatars' . DS;
	}

/**
 * @param mixed $userId
 * @return string|null file name, or null for an invalid id
 */
	public static function fileName($userId) {
		$userId = (string)$userId;
		return preg_match('/^[A-Za-z0-9\-]{1,36}$/', $userId) ? $userId . '.jpg' : null;
	}

/**
 * Web path of the user's picture (with a version for the browser cache), or null when the user
 * has not uploaded one.
 *
 * @param mixed $userId
 * @return string|null
 */
	public static function path($userId) {
		$name = static::fileName($userId);
		if ($name === null || !is_file(static::dir() . $name)) {
			return null;
		}
		return 'avatars/' . $name . '?v=' . filemtime(static::dir() . $name);
	}

/**
 * Checks and stores an uploaded picture.
 *
 * @param mixed $userId
 * @param array $file entry of $_FILES / request data
 * @return true|string true, or an error message
 */
	public static function save($userId, $file) {
		$name = static::fileName($userId);
		if ($name === null) {
			return __('Invalid user.');
		}
		if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
			return __('No file was uploaded.');
		}
		if ((int)$file['error'] === UPLOAD_ERR_INI_SIZE || (int)$file['error'] === UPLOAD_ERR_FORM_SIZE || (int)$file['size'] > static::MAX_BYTES) {
			return __('The picture is too large (max. 3 MB).');
		}
		if ((int)$file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
			return __('The upload failed, please try again.');
		}
		$info = @getimagesize($file['tmp_name']);
		$types = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF);
		if (defined('IMAGETYPE_WEBP')) {
			$types[] = IMAGETYPE_WEBP;
		}
		if (!$info || !in_array($info[2], $types, true)) {
			return __('Please upload a JPG, PNG, GIF or WebP picture.');
		}
		list($width, $height) = $info;
		if ($width < 32 || $height < 32) {
			return __('The picture is too small (min. 32x32 pixels).');
		}
		if ($width * $height > static::MAX_PIXELS) {
			return __('The picture has too many pixels.');
		}

		$dir = static::dir();
		if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
			return __('The picture could not be saved (img/avatars is missing).');
		}
		$target = $dir . $name;
		$tmp = $target . '.' . getmypid() . '.tmp';

		if (function_exists('imagecreatetruecolor')) {
			$src = static::_open($file['tmp_name'], $info[2]);
			if (!$src) {
				return __('The picture could not be read.');
			}
			// centred square, resized
			$side = min($width, $height);
			$dst = imagecreatetruecolor(static::SIZE, static::SIZE);
			imagefill($dst, 0, 0, imagecolorallocate($dst, 42, 49, 61)); // background for transparent pictures
			imagecopyresampled($dst, $src, 0, 0, (int)(($width - $side) / 2), (int)(($height - $side) / 2), static::SIZE, static::SIZE, $side, $side);
			$ok = imagejpeg($dst, $tmp, 88);
			imagedestroy($src);
			imagedestroy($dst);
			if (!$ok) {
				@unlink($tmp);
				return __('The picture could not be saved.');
			}
		} elseif ($info[2] === IMAGETYPE_JPEG) {
			// no GD: keep the checked JPEG as it is
			if (!@copy($file['tmp_name'], $tmp)) {
				return __('The picture could not be saved.');
			}
		} else {
			return __('Only JPG pictures can be used on this server (the PHP GD extension is missing).');
		}

		if (!@rename($tmp, $target)) {
			@unlink($tmp);
			return __('The picture could not be saved (img/avatars must be writable).');
		}
		@chmod($target, 0644);
		return true;
	}

/**
 * @param mixed $userId
 * @return void
 */
	public static function delete($userId) {
		$name = static::fileName($userId);
		if ($name !== null && is_file(static::dir() . $name)) {
			@unlink(static::dir() . $name);
		}
	}

/**
 * @param string $file
 * @param int $type
 * @return resource|GdImage|false
 */
	protected static function _open($file, $type) {
		switch ($type) {
			case IMAGETYPE_JPEG:
				return @imagecreatefromjpeg($file);
			case IMAGETYPE_PNG:
				return @imagecreatefrompng($file);
			case IMAGETYPE_GIF:
				return @imagecreatefromgif($file);
			default:
				return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false;
		}
	}
}
