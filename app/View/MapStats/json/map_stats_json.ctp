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
 * @package       app.View.MapStats.json
 * @since         XLRstats v3.0
 * @version       0.1
 */

$count = count($mapStats['aaData']);
for ($i = 0; $i < $count; $i++) {
	foreach ($mapStats['aaData'][$i] as $k => &$v) {
		// Escape player/admin supplied text (columns 1 are escaped by the helpers below)
		if (is_string($v) && !in_array($k, array(1), true)) {
			$v = h($v);
		}
		if ($k == 0) {
			//Position numbers
			$v = $this->request->query['iDisplayStart']++;
			$v += 1;
		}
		if ($k == 1) {
			$mapImage = $this->XlrFunctions->getMapImage($v);
			$v = $this->Html->link(
				($mapImage ? '<span class="wp-img">' . $mapImage . '</span>' : '<span class="wp-ico"><i class="icon-map-marker"></i></span>')
					. '<span class="wp-name">' . h($this->XlrFunctions->getMapName($v)) . '</span>',
				array(
					'plugin' => null,
					'action' => 'view',
					'server' => Configure::read('server_id'),
					$mapStats['aaData'][$i][5],
				),
				array(
					'class' => 'wp-link',
					'escape' => false,
				)
			);
		}
		if ($k == 2) {
			$kills = (int)$v;
			$share = !empty($totalKills) ? $kills / $totalKills * 100 : 0;
			$v = '<span class="share-cell"><b>' . $this->Number->format($kills, array('places' => 0, 'before' => null, 'thousands' => '.')) . '</b>'
				. '<span class="share-bar" rel="tooltip" data-original-title="' . $this->Number->precision($share, 1) . '%"><i style="width:' . (!empty($maxKills) ? round($kills / $maxKills * 100, 1) : 0) . '%"></i></span></span>';
		}
		if ($k == 3 || $k == 4) {
			$v = '<span class="muted-num">' . (int)$v . '</span>';
		}
	}
	unset($v);
}

echo json_encode($mapStats);