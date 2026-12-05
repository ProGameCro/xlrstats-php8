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
 * @package       app.View.Elements
 * @since         XLRstats v3.0
 * @version       0.1
 */

$lastSeen = $this->requestAction('leagues/getLastSeen/' . $leagueID . '/' . $limit);
$nrRows = $lastSeen['1'];
$lastSeen = $lastSeen['0'];
$nameTruncation = 30;
//pr($lastSeen);

if (empty($lastSeen)) {
	return null;
}

$ago = function ($ts) {
	$d = max(0, time() - (int)$ts);
	if ($d < 3600) {
		return __('%d min ago', max(1, floor($d / 60)));
	}
	if ($d < 86400) {
		return __('%d h ago', floor($d / 3600));
	}
	return __('%d d ago', floor($d / 86400));
};
?>
<div class="side-card">
	<div class="side-card-head"><i class="icon-time"></i> <?php echo __('Last Seen'); ?><span class="side-card-count"><?php echo (int)$nrRows; ?></span></div>
	<ul class="side-list">
		<?php foreach ($lastSeen as $v): ?>
		<li>
			<?php echo $this->XlrFunctions->playerLink($v['Player']['name'], array(
				'controller' => 'player_stats',
				'action' => 'view',
				'server' => Configure::read('server_id'),
				$v['League']['id']
			), 18, array('tooltip' => $this->Time->format('F jS Y, H:i', $v['Player']['time_edit']))); ?>
			<span class="side-meta"><?php echo h($ago($v['Player']['time_edit'])); ?></span>
		</li>
		<?php endforeach; ?>
	</ul>
</div>
