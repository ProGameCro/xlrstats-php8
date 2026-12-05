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

$mia = $this->requestAction('leagues/getmia/' . $leagueID . '/' . $random . '/' . $limit);
$mia = $mia['0'];
$nameTruncation = 30;
//pr($mia);

if (empty($mia)) {
	return null;
}

?>
<div class="side-card side-card-mia">
	<div class="side-card-head"><i class="icon-eye-close"></i> <?php echo __('M.I.A.'); ?></div>
	<ul class="side-list">
		<?php foreach ($mia as $v):
			$daysMissing = (int)floor((gmdate('U') - $v['Player']['time_edit']) / 86400);
			?>
		<li>
			<?php echo $this->XlrFunctions->playerLink($v['Player']['name'], array(
				'controller' => 'player_stats',
				'action' => 'view',
				'server' => Configure::read('server_id'),
				$v['League']['id']
			), 18); ?>
			<span class="side-meta side-meta-warn"><?php echo __('%d days', $daysMissing); ?></span>
		</li>
		<?php endforeach; ?>
	</ul>
	<div class="side-card-foot"><?php echo __('Missing for more than %s days.', (int)Configure::read('options.max_days')); ?></div>
</div>
