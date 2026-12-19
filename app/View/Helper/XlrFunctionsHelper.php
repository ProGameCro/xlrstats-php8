<?php
/**
 * XLRstats : Real Time Player Stats (http://www.xlrstats.com)
 * (CC) BY-NC-SA 2005-2013, Mark Weirath, Özgür Uysal
 *
 * Licensed under the Creative Commons BY-NC-SA 3.0 License
 * Redistributions of files must retain the above copyright notice.
 *
 * @link          http://www.xlrstats.com
 * @license       Creative Commons BY-NC-SA 3.0 License (http://creativecommons.org/licenses/by-nc-sa/3.0/)
 * @package       app.View.Helper
 * @since         XLRstats v3.0
 * @version       0.1
 */

App::uses('Helper', 'View');
App::uses('Folder', 'Utility');
App::uses('File', 'Utility');

/**
 * Class XlrfunctionsHelper
 * A collection of helper functions to be used in Views
 */
class XlrfunctionsHelper extends Helper {

	public $helpers = array(
		'Html',
		'Number',
		'Gravatar.Gravatar'
	);

	//-------------------------------------------------------------------

/**
 * Rank as a modern badge: short rank code (SGT, CPT, GEN ...) in the color of its tier and
 * one or two stars for the sub levels (tooltip: full rank name)
 *
 * @param int $rank rank number (config rank.N)
 * @return string
 */
	public function rankChip($rank) {
		$full = (string)Configure::read('rank.' . (int)$rank . '.0');
		if ($full === '') {
			return '';
		}
		$file = (string)Configure::read('rank.' . (int)$rank . '.2');
		$stars = strpos($file, '2_stars/') === 0 ? 2 : (strpos($file, '1_star/') === 0 ? 1 : 0);
		$base = trim(preg_replace('/\s*\d+$/', '', $full));
		$codes = array(
			'Private' => array('PVT', 1), 'Private First Class' => array('PFC', 1),
			'Lance Corporal' => array('LCPL', 1), 'Corporal' => array('CPL', 2),
			'Sergeant' => array('SGT', 2), 'Staff Sergeant' => array('SSGT', 2),
			'Gunnery Sergeant' => array('GYSGT', 3), 'Master Sergeant' => array('MSGT', 3),
			'Master Gunnery Sgt' => array('MGYSGT', 3), '2nd Lieutenant' => array('2LT', 4),
			'1st Lieutenant' => array('1LT', 4), 'Captain' => array('CPT', 4),
			'Major' => array('MAJ', 5), 'Lieutenant Colonel' => array('LTCOL', 5),
			'Colonel' => array('COL', 5), 'Brigadier General' => array('BGEN', 6),
			'Major General' => array('MGEN', 6), 'Lieutenant General' => array('LTGEN', 6),
			'General' => array('GEN', 6), 'Commander' => array('CMDR', 7),
		);
		if (isset($codes[$base])) {
			list($code, $tier) = $codes[$base];
		} else {
			// own rank names: initials, tier from the position in the list
			$code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', implode('', array_map(function ($w) {
				return substr($w, 0, 1);
			}, preg_split('/\s+/', $base)))));
			$code = $code !== '' ? substr($code, 0, 5) : '?';
			$tier = min(7, 1 + (int)floor((int)$rank / 9));
		}
		return '<span class="rank-chip rank-tier-' . $tier . '" rel="tooltip" data-original-title="' . h(__($full)) . '">'
			. h($code) . ($stars ? '<i>' . str_repeat('&#9733;', $stars) . '</i>' : '') . '</span>';
	}

/**
 * Player name for tables: small round profile picture, then the name.
 * The name is escaped here.
 *
 * @param string $name full name
 * @param array|string|null $url null: no link
 * @param int $truncate 0: no truncation
 * @param array $options 'tooltip': extra tooltip text, 'client': b3 client id for the picture
 *   (when the url does not end with the player id)
 * @return string
 */
	public function playerLink($name, $url, $truncate = 0, $options = array()) {
		$options += array('tooltip' => null, 'client' => null);
		$name = (string)$name;
		$short = $truncate > 0 && (function_exists('mb_strlen') ? mb_strlen($name) : strlen($name)) > $truncate
			? (function_exists('mb_substr') ? mb_substr($name, 0, $truncate) : substr($name, 0, $truncate)) . '...'
			: $name;
		// escapeTitle: the inner html is built here, attributes (the full name in the tooltip,
		// set by the player in game) are still escaped
		$attributes = array('class' => 'player-link', 'escapeTitle' => false);
		$title = $short !== $name ? $name : '';
		if ($options['tooltip'] !== null && $options['tooltip'] !== '') {
			$title = ($title !== '' ? $title . ', ' : '') . $options['tooltip'];
		}
		if ($title !== '') {
			$attributes += array('rel' => 'tooltip', 'data-original-title' => $title);
		}
		$avatar = $options['client'] !== null
			? $this->playerAvatarByClient($options['client'])
			: $this->playerAvatar(is_array($url) ? $this->_playerIdFromUrl($url) : null);
		$html = $avatar . '<span class="player-name">' . h($short) . '</span>';
		if ($url === null) {
			// no stats page (not registered yet)
			return '<span class="player-link player-link-none"' . ($title !== '' ? ' rel="tooltip" data-original-title="' . h($title) . '"' : '') . '>' . $html . '</span>';
		}
		return $this->Html->link($html, $url, $attributes);
	}

/**
 * Position number for leaderboards: gold, silver and bronze tint for the top 3
 *
 * @param int $position
 * @return string
 */
	public function posChip($position) {
		$position = (int)$position;
		$class = $position >= 1 && $position <= 3 ? ' pos-' . $position : ' pos-chip-muted';
		return '<span class="pos-chip' . $class . '">' . $position . '</span>';
	}

/**
 * Small round profile picture of a player: the picture the linked user uploaded, otherwise their
 * Gravatar; players without a user account get a neutral silhouette.
 *
 * @param mixed $playerstatsId
 * @return string
 */
	public function playerAvatar($playerstatsId, $class = '') {
		$map = $this->_soldierUsers();
		$playerstatsId = (string)$playerstatsId;
		$class = $class !== '' ? ' ' . $class : '';
		if ($playerstatsId === '' || !isset($map['stats'][$playerstatsId])) {
			return '<span class="player-ava player-ava-none' . $class . '"><i class="icon-user"></i></span>';
		}
		App::uses('Avatar', 'Lib');
		list($userId, $email) = $map['stats'][$playerstatsId];
		$path = Avatar::path($userId);
		$src = $path
			? $this->Html->assetUrl($path, array('pathPrefix' => IMAGES_URL))
			: 'https://www.gravatar.com/avatar/' . md5(strtolower(trim((string)$email))) . '?s=64&r=g&d=mm';
		// the silhouette stays underneath when the picture cannot be loaded
		return '<span class="player-ava player-ava-none' . $class . '"><i class="icon-user"></i><img src="' . h($src) . '" alt="" loading="lazy" onerror="this.parentNode.removeChild(this)"></span>';
	}

/**
 * Same as playerAvatar(), for a b3 client id (penalties, wall of shame)
 *
 * @param mixed $clientId
 * @param string $class
 * @return string
 */
	public function playerAvatarByClient($clientId, $class = '') {
		$map = $this->_soldierUsers();
		$clientId = (string)$clientId;
		return $this->playerAvatar(isset($map['clients'][$clientId]) ? $map['clients'][$clientId] : null, $class);
	}

/**
 * Players linked to a user on this server: 'stats' => playerstats id => array(user id, email),
 * 'clients' => b3 client id => playerstats id (two queries per request).
 *
 * @return array
 */
	protected function _soldierUsers() {
		static $cache = array();
		$serverId = (string)Configure::read('server_id');
		if (isset($cache[$serverId])) {
			return $cache[$serverId];
		}
		$map = array('stats' => array(), 'clients' => array());
		try {
			$model = ClassRegistry::init('UserSoldier');
			$model->unbindModel(array('belongsTo' => array('Server', 'PlayerStat')));
			$rows = $model->find('all', array(
				'conditions' => array('UserSoldier.server_id' => $serverId),
				'fields' => array('UserSoldier.playerstats_id', 'AppUser.id', 'AppUser.email'),
				'recursive' => 0,
			));
			foreach ($rows as $row) {
				if (!empty($row['AppUser']['id'])) {
					$map['stats'][(string)$row['UserSoldier']['playerstats_id']] = array($row['AppUser']['id'], $row['AppUser']['email']);
				}
			}
			if ($map['stats']) {
				$clients = ClassRegistry::init('PlayerStat')->find('list', array(
					'fields' => array('PlayerStat.id', 'PlayerStat.client_id'),
					'conditions' => array('PlayerStat.id' => array_keys($map['stats'])),
					'recursive' => -1,
				));
				foreach ($clients as $statsId => $clientId) {
					$map['clients'][(string)$clientId] = (string)$statsId;
				}
			}
		} catch (Exception $e) {
			$map = array('stats' => array(), 'clients' => array());
		}
		return $cache[$serverId] = $map;
	}

/**
 * The player id of a player_stats/view url array (its last numeric pass value)
 *
 * @param array $url
 * @return string|null
 */
	protected function _playerIdFromUrl($url) {
		$id = null;
		foreach ($url as $key => $value) {
			if (is_int($key) && is_scalar($value) && ctype_digit((string)$value)) {
				$id = (string)$value;
			}
		}
		return $id;
	}

/**
 * Country flag with rounded corners (tooltip: country name)
 *
 * @param array $flag array(code, name)
 * @return string
 */
	public function flagChip($flag) {
		$code = isset($flag[0]) && preg_match('/^[a-z0-9_\-]+$/i', (string)$flag[0]) ? strtolower($flag[0]) : 'unknown';
		$name = isset($flag[1]) ? (string)$flag[1] : '';
		return $this->Html->image('flags/' . $code . '.gif', array(
			'class' => 'flag-chip',
			'alt' => $name,
			'rel' => 'tooltip',
			'data-original-title' => $name,
		));
	}

	//-------------------------------------------------------------------

/**
 * Profile picture: the picture the user uploaded on the Profile page, otherwise Gravatar.
 *
 * @param mixed $userId
 * @param string $email (for Gravatar)
 * @param int $size pixels
 * @param array $attributes img attributes
 * @return string img tag
 */
	public function avatar($userId, $email, $size, $attributes = array()) {
		App::uses('Avatar', 'Lib');
		$path = $userId ? Avatar::path($userId) : null;
		if ($path) {
			return $this->Html->image($path, $attributes + array(
				'alt' => __('Profile picture'),
				'width' => (int)$size,
				'height' => (int)$size,
				'class' => 'avatar-img',
			));
		}
		return $this->Gravatar->image((string)$email, array('size' => (int)$size, 'rating' => 'g'), $attributes + array('alt' => 'Gravatar'));
	}

	//-------------------------------------------------------------------

/**
 * Draws a ratio bullet graph
 *
 * ### Options
 *
 * - 'scripts' (boolean) Weather or not the sparkline scripts will be echoed
 *
 * @param int $value The value to be passed into the chart data
 * @param array $options Available options
 * @return string
 */
	public function ratioSparklineBulletChart($value, $options = array()) {
		$options += array('scripts' => true);
		if ($options['scripts']) {
			echo $this->Html->script(array('jquery.sparkline', 'xlrstats.sparkline.player.ratio.bullet'));
		}
		unset($options['scripts']);

		//return "<span class='ratiosparkline'>$value,5,5,2,1</span>";
		return "<span class='ratiosparkline'>$value,5,5</span>";
	}

	//-------------------------------------------------------------------

/**
 * Draws a user level pie chart
 *
 * ### Options
 *
 * - 'scripts' (boolean) Weather or not the sparkline scripts will be echoed
 *
 * @param int $value The value to be passed into the chart data
 * @param array $options Available options
 * @return string
 */
	public function levelSparklinePieChart($value, $options = array()) {
		$options += array('scripts' => true);
		if ($options['scripts']) {
			echo $this->Html->script(array('jquery.sparkline', 'xlrstats.sparkline.player.level.pie'));
		}
		unset($options['scripts']);

		$diff = 100 - $value;
		return "<span class='levelsparkline'>$value,$diff</span>";
	}

	//-------------------------------------------------------------------

/**
 * Strips color codes from text.
 *
 * @param $text
 * @return string
 */
	public function stripColors($text) {
		$pattern = '/\^[0-9]/';
		$text = preg_replace($pattern, '', $text);
		return $text;
	}

	//-------------------------------------------------------------------

/**
 * Function to check if an url is our homepage.
 *
 * @return bool
 */
	public function isHome() {
		$here = convertSlash($this->request->here);
		$installDir = convertSlash($this->request->base);

		if ($here == Configure::read('server_id') || $here == $installDir || $here == $installDir . '_' . Configure::read('server_id') || preg_match('/pages_home/', $here)) {
			return true;
		} else {
			return false;
		}
	}

	//-------------------------------------------------------------------

/**
 * Returns an array of images for the selected game from
 * 'webroot/img/carousel' folder.
 *
 * If a folder does not exist with the selected game name, then it will
 * get the images from 'default' folder.
 *
 * @return array Returns an array of first image and remaining images
 */
	public function getCarouselImages() {
		$serverID = Configure::read('server_id');
		$gameName = Configure::read('servers.' . $serverID . '.gamename');

		$dir = new Folder(WWW_ROOT . 'img' . DS . 'carousel');
		$files = $dir->read(true);
		$folders = $files[0];

		if (in_array($gameName, $folders)) {
			$dir = new Folder(WWW_ROOT . 'img' . DS . 'carousel' . DS . $gameName);
		} else {
			$dir = new Folder(WWW_ROOT . 'img' . DS . 'carousel' . DS . 'default');
		}

		$files = $dir->read(true, false, true);
		$files = $files[1];

		foreach ($files as $file) {
			$n = explode('carousel' . DS, $file);
			$i = explode(DS, $n[1]);
			$x[] = $i[0] . '/' . $i[1];
		}

		$files = $x;

		$firstElement = $files[0];
		unset($files[0]);

		return array($firstElement, $files);
	}

	//-------------------------------------------------------------------

/**
 * Returns easy weapon name from the game config file.
 * If an easy name is not defined for the weapon, then it returns
 * the console name.
 *
 * @param $weapon console name of the weapon
 * @return string
 */
	public function getWeaponName($weapon = null) {
		$weapon = (string)$weapon; // a null key is deprecated in PHP 8.5
		$weaponList = Configure::read('weapons');

		if (!isset($weaponList[$weapon][0])) {
			$weaponName = $weapon;
		} else {
			$weaponName = $weaponList[$weapon][0];
		}

		if (empty($weaponName)) {
			$weaponName = $weapon;
		}

		return $weaponName;
	}

	//-------------------------------------------------------------------

/**
 * Returns weapon image based on data in game config file
 *
 * ### Options
 *
 * - 'style' CSS styles
 *
 * @param $weapon
 * @param array $options
 * @return bool | image link
 */
	public function getWeaponImage($weapon, $options = array()) {
		$weapon = (string)$weapon; // a null key is deprecated in PHP 8.5
		$weaponList = Configure::read('weapons');
		if (!isset($weaponList[$weapon][2])) {
			return false;
		}

		$weaponImage = $weaponList[$weapon][2];

		if ($weaponImage == 'image.png') {
			return false;
		}

		$imagePath = Configure::read('weapons.image_path');
		$weaponImage = $imagePath . $weaponImage;

		$imageLink = $this->Html->image($weaponImage, $options);

		return $imageLink;
	}

	//-------------------------------------------------------------------

/**
 * @param $weapon
 * @return bool
 */
	public function getWeaponLink($weapon) {
		$weapon = (string)$weapon; // a null key is deprecated in PHP 8.5
		$weaponList = Configure::read('weapons');

		if (!isset($weaponList[$weapon][3])) {
			$weaponLink = false;
		} else {
			$weaponLink = $weaponList[$weapon][3];
		}

		if (empty($weaponLink)) {
			$weaponLink = false;
		}

		return $weaponLink;
	}

	//-------------------------------------------------------------------

/**
 * @param $weapon
 * @return bool
 */
	public function getWeaponDescription($weapon) {
		$weapon = (string)$weapon; // a null key is deprecated in PHP 8.5
		$weaponList = Configure::read('weapons');

		if (!isset($weaponList[$weapon][1])) {
			$weaponDescription = false;
		} else {
			$weaponDescription = $weaponList[$weapon][1];
		}

		if (empty($weaponDescription)) {
			$weaponDescription = false;
		}

		return $weaponDescription;
	}

	//-------------------------------------------------------------------

/**
 * Returns easy map name from the game config file.
 * If an easy name is not defined for the map, then it returns
 * the console name.
 *
 * @param $map console name of the map
 * @return string
 */
	public function getMapName($map) {
		$map = (string)$map; // a null key is deprecated in PHP 8.5
		$mapName = Configure::read('maps.' . $map . '.0');

		if (!$mapName) {
			$mapName = $map;
		}
		return $mapName;
	}

	//-------------------------------------------------------------------

/**
 * Returns map image based on data in game config file
 *
 * ### Options
 *
 * - 'style' CSS styles
 *
 * @param $map
 * @param array $options
 * @return bool | image link
 */
	public function getMapImage($map, $options = array()) {
		$map = (string)$map; // a null key is deprecated in PHP 8.5
		$mapList = Configure::read('maps');
		if (!isset($mapList[$map][2])) {
			return false;
		}

		$mapImage = $mapList[$map][2];

		if ($mapImage == 'image.png') {
			return false;
		}

		$imagePath = Configure::read('maps.image_path');
		$mapImage = $imagePath . $mapImage;

		$imageOptions = array();

		if (isset($options['style'])) {
			$imageOptions['style'] = $options['style'];
		}

		$imageLink = $this->Html->image($mapImage, $imageOptions);

		return $imageLink;
	}

	//-------------------------------------------------------------------

/**
 * @param $map
 * @return bool
 */
	public function getMapLink($map) {
		$map = (string)$map; // a null key is deprecated in PHP 8.5
		$mapList = Configure::read('maps');

		if (!isset($mapList[$map][3])) {
			$mapLink = false;
		} else {
			$mapLink = $mapList[$map][3];
		}

		if (empty($mapLink)) {
			$mapLink = false;
		}

		return $mapLink;
	}

	//-------------------------------------------------------------------

/**
 * @param $map
 * @return bool
 */
	public function getMapDescription($map) {
		$map = (string)$map; // a null key is deprecated in PHP 8.5
		$mapList = Configure::read('maps');

		if (!isset($mapList[$map][1])) {
			$mapDescription = false;
		} else {
			$mapDescription = $mapList[$map][1];
		}

		if (empty($mapDescription)) {
			$mapDescription = false;
		}

		return $mapDescription;
	}

	//-------------------------------------------------------------------

/**
 * Returns easy team name from the game config file.
 * If an easy name is not defined for the map, then it returns
 * the console name.
 *
 * @param $team
 * @internal param \console $team name of the map
 * @return string
 */
	public function getTeamName($team) {
		$team = (string)$team; // a null key is deprecated in PHP 8.5
		$teamName = Configure::read('teams.' . $team);

		if (!$teamName) {
			$teamName = $team;
		}
		return $teamName;
	}

	//-------------------------------------------------------------------

/**
 * Returns fixed name and easy name for body part from game config file.
 *
 * @param $bodyPart
 * @return array
 */
	public function getBodyPartName($bodyPart) {
		$bodyPart = (string)$bodyPart; // a null key is deprecated in PHP 8.5
		$bodyPartsArray = Configure::read('body_parts');

		if (!$bodyPartsArray) {
			// games without a body part list in their config (e.g. CoD4): B3 stores these names
			$known = array(
				'helmet' => __('Helmet'), 'head' => __('Head'), 'neck' => __('Neck'),
				'torso_upper' => __('Upper torso'), 'torso_lower' => __('Lower torso'),
				'left_arm_upper' => __('Left upper arm'), 'left_arm_lower' => __('Left forearm'), 'left_hand' => __('Left hand'),
				'right_arm_upper' => __('Right upper arm'), 'right_arm_lower' => __('Right forearm'), 'right_hand' => __('Right hand'),
				'left_leg_upper' => __('Left thigh'), 'left_leg_lower' => __('Left shin'), 'left_foot' => __('Left foot'),
				'right_leg_upper' => __('Right thigh'), 'right_leg_lower' => __('Right shin'), 'right_foot' => __('Right foot'),
				'groin' => __('Groin'), 'butt' => __('Butt'), 'none' => __('Other'),
			);
			if (isset($known[$bodyPart])) {
				return array('fixed_name' => $bodyPart, 'body_part_name' => $known[$bodyPart]);
			}
			return array('fixed_name' => null, 'body_part_name' => ucfirst(str_replace('_', ' ', $bodyPart)));
		}

		$fixedName = null;
		$bodyPartName = $bodyPart;

		foreach ($bodyPartsArray as $key => $value) {
			if (array_key_exists($bodyPart, $value)) {
				$fixedName = $key;
				$bodyPartName = $value[$bodyPart];
			}
		}
		return array('fixed_name' => $fixedName, 'body_part_name' => $bodyPartName);
	}

	//-------------------------------------------------------------------

/**
 * Returns a color to be displayed on hit zone markers based
 * on the percentage value
 *
 * @param $percentage
 * @return string
 */
	public function colorizeHitZone($percentage) {
		$color = 'yellow';
		if ($percentage > 0.2 && $percentage <= 0.35) {
			$color = 'orange';
		} elseif ($percentage > 0.35) {
			$color = '#FF0000';
		}
		return $color;
	}

	//-------------------------------------------------------------------

/**
 * This function returns useful data to display the league boxes for only
 * populated leagues on homepage
 *
 * @return array|bool
 */
	public function getPopulatedLeagueVars() {
		// five league queries (each with counts over the whole table) for the home page: kept for 5 minutes
		$key = 'home_leagues_' . preg_replace('/[^a-z0-9_]/i', '_', (string)Configure::read('server_id'));
		$cached = Cache::read($key, '5min');
		if ($cached !== false) {
			return $cached;
		}
		$result = $this->_buildPopulatedLeagueVars();
		Cache::write($key, $result, '5min');
		return $result;
	}

/**
 * See getPopulatedLeagueVars()
 *
 * @return array|bool
 */
	protected function _buildPopulatedLeagueVars() {
		$leagues = array();
		$leagueNumber = array();
		for ($i = 1; $i <= 5; $i++) {
			$leagues[$i] = $this->requestAction('leagues/leaguesJson/' . $i);

			//Remove empty league from the array
			if ($leagues[$i][1] == 0) {
				unset($leagues[$i]);
			} else {
				$leagueNumber[] = $i;
			}
		}

		$leagueCount = count($leagues);

		switch($leagueCount) {
			case 0:
				return false;
				break;
			case 1:
				$span = array('span12');
				$detailedStats = array(true);
				break;
			case 2:
				$span = array('span6', 'span6');
				$detailedStats = array(false, false);
				break;
			case 3:
				$span = array('span12', 'span6', 'span6');
				$detailedStats = array(true, false, false);
				break;
			case 4:
				$span = array('span12', 'span4', 'span4', 'span4');
				$detailedStats = array(true, false, false, false);
				break;
			case 5:
				unset($leagues[5]);
				$span = array('span12', 'span4', 'span4', 'span4');
				$detailedStats = array(true, false, false, false);
				break;
		}

		return array($leagues, $leagueNumber, $span, $detailedStats);
	}

	//-------------------------------------------------------------------

/**
 * Returns a JSON formatted list of best weapons or maps to be used in
 * pie charts in player's weapon and map tabs.
 *
 * @param array $topActions an array of best weapons or maps
 * @param $bestAction favorite weapon or map
 * @param string $option can be weapon or map
 * @return string
 */
	public function getTopActionData($topActions = array(), $bestAction = '', $option = 'weapon') {
		$topActionData = '';

		foreach ($topActions as $action => $score) {
			if ($option == 'weapon') {
				$actionName = $this->getWeaponName($action);
			} elseif ($option == 'map') {
				$actionName = $this->getMapName($action);
			}
			//display the top action sliced and selected in pie chart
			if ($action == $bestAction) {
				$topActionData .= '{
					name: ' . $this->_jsString($actionName) . ',
					y: ' . (float)$score . ',
					sliced: true,
					selected: true
				}, ';
			} else {
				$topActionData .= '[' . $this->_jsString($actionName) . ', ' . (float)$score . '], ';
			}
		}
		return $topActionData;
	}

/**
 * @return mixed
 */
	public function showLicenseIcon() {
		// check if the cache is disabled
		if (Configure::read('Cache.disable')) {
			return '<a href="#" title="page not cached"><i class="icon-unlock-alt text-error"></i></a>&nbsp;';
		} else {
			// check the cache
			$json = Cache::read('licenseKeyInfo', '1week');
			if (!$json) {
				$json = Cache::read('licenseKeyInfo', '5min');
			}

			if (!$json) {
				$icon = '<i class="icon-question-sign text-error"></i>';
				$message = __('Unable to retrieve license information');
			} elseif (!$json['result']['valid']) {
				$message = $json['error']['message'];
				$icon = '<i class="icon-warning-sign text-error"></i>';
			} else {
				if ($json['result']['type'] == 'F') {
					$message = __('Free -NON-Commercial- XLRstats License');
				} else {
					$message = __('Commercial XLRstats License');
				}
				$icon = '<i class="icon-check text-success"></i>';
			}
			return $this->Html->link($icon,
				'http://www.xlrstats.com/pages/xlrstats.com/licensing', array(
					'target' => '_blank',
					'escape' => false,
					'title' => $message
				));
		}
	}

/**
 * @param $data
 * @return string
 */
	public function listPlayers($data) {
		$result = '<ul>';
		foreach ($data as $name) {
			$result .= '<li>' . $this->fixName($name) . '</li>';
		}
		$result .= '</ul>';
		$result .= '<small>';
		$result .= __('...more info on the Online Players and Worldmap page');
		$result .= '</small>';
		return $result;
	}

/**
 * Function that replaces names with a fixed name or the empty name default and sanitizes it
 * NOTE: There is a similar function in app/Controller/Component/XlrFunctionsComponent => improve that one as well!
 *
 * @param $playerName
 * @param string $fixedName
 * @param string $defaultName
 * @return string
 */
	public function fixName($playerName, $fixedName = '', $defaultName = 'Unknown Soldier') {
		if ($fixedName != '') {
			$playerName = $fixedName;
		}
		if ($playerName == '') {
			$playerName = $defaultName;
		}

		$displayName = $this->sanitizeMe($playerName);
		return $displayName;
	}

/**
 * Sanitation function for displaying database content in html
 * http://www.php.net/manual/en/function.htmlentities.php
 * NOTE: There is a similar function in app/Controller/Component/XlrFunctionsComponent => improve that one as well!
 *
 * @param $str
 * @return string
 */
	public function sanitizeMe($str) {
		return htmlentities((string)$str, ENT_QUOTES, 'UTF-8');
	}

/**
 * Returns the url when it is an absolute http(s) url, '#' otherwise.
 * Used for links that come from external sources (RSS feeds), to block javascript: and data: urls.
 *
 * @param string $url
 * @return string
 */
	public function safeUrl($url) {
		$url = trim((string)$url);
		if (preg_match('#^https?://#i', $url)) {
			return $url;
		}
		return '#';
	}

/**
 * Strips all markup from external text and escapes it for html output.
 *
 * @param string $text
 * @return string
 */
	public function plainText($text) {
		return h(html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8'));
	}

/**
 * Returns a JavaScript string literal that is safe to embed in a <script> block
 * (and whose content is HTML escaped, as Highcharts renders basic HTML in labels).
 *
 * @param string $str
 * @return string
 */
	protected function _jsString($str) {
		return json_encode(h((string)$str), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
	}
}