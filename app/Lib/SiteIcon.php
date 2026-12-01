<?php
/**
 * Favicon / app icon made from the text logo (App.logoText in security.php): the first letter
 * in the logo font on a dark rounded square, with an accent bar like the "|" of the logo.
 * PNGs are drawn with GD and cached in app/tmp/cache/views.
 */
class SiteIcon {

	public static $sizes = array(32, 180, 192, 512);

/**
 * Is a text logo set and can the icon be drawn on this server?
 *
 * @return bool
 */
	public static function available() {
		return static::letter() !== '' && function_exists('imagettftext') && is_file(static::font());
	}

/**
 * First letter of the text logo
 *
 * @return string
 */
	public static function letter() {
		$text = trim((string)Configure::read('App.logoText'));
		if ($text === '') {
			return '';
		}
		return function_exists('mb_substr') ? mb_strtoupper(mb_substr($text, 0, 1)) : strtoupper(substr($text, 0, 1));
	}

/**
 * @return string
 */
	public static function font() {
		return APP . 'Lib' . DS . 'data' . DS . 'fonts' . DS . 'Rajdhani-Bold.ttf';
	}

/**
 * Version string for the urls (changes with the logo text)
 *
 * @return string
 */
	public static function version() {
		return substr(md5((string)Configure::read('App.logoText') . '|2'), 0, 8);
	}

/**
 * PNG data of the icon, or null
 *
 * @param int $size
 * @return string|null
 */
	public static function png($size) {
		$size = (int)$size;
		if (!in_array($size, static::$sizes, true) || !static::available()) {
			return null;
		}
		$file = CACHE . 'views' . DS . 'site_icon_' . $size . '_' . static::version() . '.png';
		if (is_file($file)) {
			return file_get_contents($file);
		}
		$png = static::_draw($size);
		if ($png !== null) {
			@file_put_contents($file, $png, LOCK_EX);
		}
		return $png;
	}

/**
 * @param int $size
 * @return string|null
 */
	protected static function _draw($size) {
		// draw at 4x and scale down: smooth edges
		$s = $size * 4;
		$img = imagecreatetruecolor($s, $s);
		imagealphablending($img, false);
		imagesavealpha($img, true);
		imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
		imagealphablending($img, true);

		$bg = imagecolorallocate($img, 22, 26, 33);       // #161a21
		$white = imagecolorallocate($img, 232, 237, 243); // #e8edf3
		$accent = imagecolorallocate($img, 245, 167, 17); // #f5a711

		// rounded square (corner radius 22 %)
		$r = (int)round($s * .22);
		imagefilledrectangle($img, $r, 0, $s - $r - 1, $s - 1, $bg);
		imagefilledrectangle($img, 0, $r, $s - 1, $s - $r - 1, $bg);
		foreach (array(array($r, $r), array($s - $r - 1, $r), array($r, $s - $r - 1), array($s - $r - 1, $s - $r - 1)) as $c) {
			imagefilledellipse($img, $c[0], $c[1], $r * 2, $r * 2, $bg);
		}

		// letter, centred a bit left; accent bar on the right like the "|" of the logo
		$letter = static::letter();
		$fontSize = $s * .52;
		$box = imagettfbbox($fontSize, 0, static::font(), $letter);
		$w = $box[2] - $box[0];
		$h = $box[1] - $box[7];
		$barW = (int)round($s * .085);
		$gap = (int)round($s * .06);
		$total = $w + $gap + $barW;
		$x = (int)round(($s - $total) / 2 - $box[0]);
		$y = (int)round(($s + $h) / 2 - $box[1]);
		imagettftext($img, $fontSize, 0, $x, $y, $white, static::font(), $letter);
		$barX = (int)round(($s - $total) / 2 + $w + $gap);
		imagefilledrectangle($img, $barX, (int)round(($s - $h) / 2), $barX + $barW, (int)round(($s + $h) / 2), $accent);

		$out = imagecreatetruecolor($size, $size);
		imagealphablending($out, false);
		imagesavealpha($out, true);
		imagecopyresampled($out, $img, 0, 0, 0, 0, $size, $size, $s, $s);
		ob_start();
		imagepng($out);
		$png = ob_get_clean();
		imagedestroy($img);
		imagedestroy($out);
		return $png !== '' ? $png : null;
	}
}
