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
 * @package       app.View.PlayerHitZones
 * @since         XLRstats v3.0
 * @version       0.1
 */
//pr($hitZones);
?>
<script type='text/javascript'>
	$(document).ready(function() {
		$('[rel=popover]').popover({
			placement: 'left',
			trigger: 'hover'
		});
	});
</script>

<?php
$totalKills = 0;
foreach ($hitZones as $hitZone) {
	$totalKills += (int)$hitZone['PlayerHitZone']['kills'];
}
?>
<?php if (empty($hitZones)): ?>
	<div class="empty-state">
		<i class="icon-screenshot"></i>
		<strong><?php echo __('No hit zones yet'); ?></strong>
		<span><?php echo __('Where this player hits and gets hit shows up here after the first kills.'); ?></span>
	</div>
<?php else: ?>
<div class="hz-layout">
	<div class="hz-table">
		<table class="table table-hover">
			<thead>
				<tr>
					<th><?php echo __('Body Part'); ?></th>
					<th class="hz-num"><?php echo __('Kills'); ?></th>
					<th class="hz-num"><?php echo __('Deaths'); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($hitZones as $hitZone):
				$bodyPart = $this->XlrFunctions->getBodyPartname($hitZone['BodyPart']['name']);
				$kills = (int)$hitZone['PlayerHitZone']['kills'];
				$pct = $totalKills > 0 ? round($kills / $totalKills * 100) : 0;
			?>
				<tr>
					<td>
						<span class="hz-name"><?php echo h($bodyPart['body_part_name']); ?></span>
						<span class="hz-bar"><span style="width: <?php echo $pct; ?>%"></span></span>
					</td>
					<td class="hz-num"><strong><?php echo $kills; ?></strong> <small><?php echo $pct; ?>%</small></td>
					<td class="hz-num"><?php echo (int)$hitZone['PlayerHitZone']['deaths']; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="hz-model">
		<div class="hit-zones-bg">
			<?php
			foreach ($hitZones as $hitZone):
				$bodyPart = $this->XlrFunctions->getBodyPartname($hitZone['BodyPart']['name']);
				if ($bodyPart['fixed_name'] != '' && $bodyPart['fixed_name'] != 'none'):
				?>
					<div
						class="hit-zones <?php echo h($bodyPart['fixed_name']); ?>"
						style="opacity:<?php echo (float)$hitZone['PlayerHitZone']['percentage'] + 0.1; ?>;
								background:<?php echo $this->XlrFunctions->colorizeHitZone($hitZone['PlayerHitZone']['percentage'] + 0.1); ?>;"
						rel="popover"
						data-title="<?php echo h($bodyPart['body_part_name']); ?>"
						data-content="<?php echo h(__('Kills: %s', (int)$hitZone['PlayerHitZone']['kills']) . '<br />' .
										__('Deaths: %s', (int)$hitZone['PlayerHitZone']['deaths']) . '<br />' .
										__('Team Kills: %s', (int)$hitZone['PlayerHitZone']['teamkills']) . '<br />' .
										__('Team Deaths: %s', (int)$hitZone['PlayerHitZone']['teamdeaths']) . '<br />' .
										__('Suicides: %s', (int)$hitZone['PlayerHitZone']['suicides']));
									?>"
						data-html="true">
					</div>
				<?php
				endif;
			endforeach; ?>
		</div>
		<p class="hz-hint"><i class="icon-hand-up"></i> <?php echo __('Point at a dot for details'); ?></p>
	</div>
</div>
<?php endif; ?>
