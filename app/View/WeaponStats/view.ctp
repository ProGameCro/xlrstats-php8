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
 * @package       app.View.WeaponStats
 * @since         XLRstats v3.0
 */
$fmt = array('places' => 0, 'before' => null, 'thousands' => '.');
$stat = $weaponData['WeaponStat'];
$name = $this->XlrFunctions->getWeaponName($stat['name']);
$image = $this->XlrFunctions->getWeaponImage($stat['name'], array('class' => 'detail-image'));
$link = $this->XlrFunctions->getWeaponLink($stat['name']);
$this->set('title_for_layout', $name);
?>
<div class="detail-page">
	<div class="detail-hero">
		<?php if ($image): ?><div class="detail-media"><?php echo $image; ?></div><?php endif; ?>
		<div class="detail-head">
			<span class="detail-kind"><i class="icon-screenshot"></i> <?php echo __('Weapon'); ?></span>
			<h1 class="detail-title"><?php echo h($name); ?></h1>
			<div class="detail-stats">
				<div class="detail-stat"><strong><?php echo $this->Number->format($stat['kills'], $fmt); ?></strong><small><?php echo __('Kills'); ?></small></div>
				<div class="detail-stat"><strong><?php echo $this->Number->format($stat['teamkills'], $fmt); ?></strong><small><?php echo __('Team kills'); ?></small></div>
				<div class="detail-stat"><strong><?php echo $this->Number->format($stat['suicides'], $fmt); ?></strong><small><?php echo __('Suicides'); ?></small></div>
			</div>
			<?php if ($link != false): ?>
				<?php echo $this->Html->link('<i class="icon-external-link"></i> ' . __('More information'), $link, array('class' => 'btn btn-small', 'target' => '_blank', 'rel' => 'noopener', 'escape' => false)); ?>
			<?php endif; ?>
		</div>
	</div>

	<div class="detail-card">
		<div class="detail-card-title"><i class="icon-trophy"></i> <?php echo __('Top players with this weapon'); ?></div>
		<?php if (empty($playerData)): ?>
			<div class="empty-state"><i class="icon-user"></i><strong><?php echo __('No players yet'); ?></strong></div>
		<?php else: ?>
		<table class="table table-hover detail-table">
			<thead>
				<tr>
					<th class="detail-pos">#</th>
					<th><?php echo __('Player'); ?></th>
					<th class="hz-num"><?php echo __('Kills'); ?></th>
					<th class="hz-num"><?php echo __('Deaths'); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php $n = 1; foreach ($playerData as $v): ?>
				<tr>
					<td class="detail-pos"><span class="pos-chip<?php echo $n > 3 ? ' pos-chip-muted' : ''; ?>"><?php echo $n++; ?></span></td>
					<td><?php echo $this->Html->link($this->XlrFunctions->stripColors($v['PlayerStat']['Player']['name']), array(
						'plugin' => null,
						'controller' => 'player_stats',
						'action' => 'view',
						'server' => Configure::read('server_id'),
						$v['PlayerStat']['id']
					)); ?></td>
					<td class="hz-num"><strong><?php echo $this->Number->format($v['PlayerWeapon']['kills'], $fmt); ?></strong></td>
					<td class="hz-num"><?php echo $this->Number->format($v['PlayerWeapon']['deaths'], $fmt); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
</div>
