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
 * @package       app.View.PlayerWeapons
 * @since         XLRstats v3.0
 * @version       0.1
 */

$fmt = array('places' => 0, 'before' => null, 'thousands' => '.');
$lists = array(
	'kills' => array(__('Weapons you kill with'), 'icon-screenshot', $topKillWeapons),
	'deaths' => array(__('Weapons that kill you'), 'icon-remove-sign', $topDeathWeapons),
	'teamkills' => array(__('Team kill weapons'), 'icon-group', $topTeamKillWeapons),
	'teamdeaths' => array(__('Team killed with'), 'icon-user', $topTeamDeathWeapons),
	'suicides' => array(__('Suicide weapons'), 'icon-warning-sign', $topSuicideWeapons),
);
?>
<script type="text/javascript" charset="utf-8">
	$.extend( true, $.fn.dataTable.defaults, {
		"sPaginationType": "bootstrap",
		"oLanguage": {
			"sLengthMenu": "_MENU_ records per page",
			"oPaginate": {
				"sFirst": "<?php echo h(__('First')); ?>",
				"sPrevious": "<?php echo h(__('Previous')); ?>",
				"sNext": "<?php echo h(__('Next')); ?>",
				"sLast": "<?php echo h(__('Last')); ?>"
			}
		}
	} );

	$.extend( $.fn.dataTableExt.oStdClasses, {
		"sWrapper": "dataTables_wrapper form-inline"
	} );

	$.fn.dataTableExt.oApi.fnPagingInfo = function ( oSettings )
	{
		return {
			"iStart":         oSettings._iDisplayStart,
			"iEnd":           oSettings.fnDisplayEnd(),
			"iLength":        oSettings._iDisplayLength,
			"iTotal":         oSettings.fnRecordsTotal(),
			"iFilteredTotal": oSettings.fnRecordsDisplay(),
			"iPage":          Math.ceil( oSettings._iDisplayStart / oSettings._iDisplayLength ),
			"iTotalPages":    Math.ceil( oSettings.fnRecordsDisplay() / oSettings._iDisplayLength )
		};
	};

	$(document).ready(function() {
		$('#player-weapons').dataTable( {
			"aoColumns": [
				/* # */ 		{"sWidth" : "36px", "bSortable": false, "sClass": "pos-cell"},
				/* Weapon */ 	{"bSortable": false, "iDataSort": 0},
				/* Kills */		{"sWidth" : "26%", "iDataSort": 1},
				/* Deaths */	{"sWidth" : "76px", "iDataSort": 2},
				/* TKs */		{"sWidth" : "44px", "iDataSort": 3},
				/* TDs */		{"sWidth" : "44px", "iDataSort": 4},
				/* Suicides */	{"sWidth" : "44px", "iDataSort": 5}
			],
			"bAutoWidth": false,
			"bFilter": false,
			"bInfo": false,
			"bLengthChange": false,
			"aaSorting": [[ 2, "desc" ]],
			"bProcessing": true,
			"bServerSide": true,
			"sAjaxSource": "<?php echo $this->Html->Url(array(
					'controller' => 'player_weapons',
					'action' => 'playerWeaponsJson/' . $playerID
				)
			); ?>"
		} );
	} );
</script>

<div class="row-fluid">
	<div class="span8 playerstats">
		<table class="table table-hover" id="player-weapons">
			<thead>
			<?php
			echo $this->Html->tableHeaders(array(
					__('#'),
					__('Weapon'),
					__('Kills'),
					__('Deaths'),
					__('TKs'),
					__('TDs'),
					__('Sui'),
				)
			);
			?>
			</thead>
			<tbody>
			<tr>
				<td colspan="7" class="dataTables_empty"><?php echo __('Loading...'); ?></td>
			</tr>
			</tbody>
		</table>
		<p class="tab-hint"><i class="icon-hand-up"></i> <?php echo __('Click a weapon to see its top players.'); ?></p>
	</div>

	<div class="span4">
	<?php foreach ($lists as $key => $list):
		$total = array_sum($list[2]);
		$named = array_filter($list[2], function ($value, $name) {
			return $name !== 'Other' && $value > 0;
		}, ARRAY_FILTER_USE_BOTH);
		if ($total <= 0 || empty($named)) {
			continue;
		}
		$max = max($list[2]);
		?>
		<div class="top-list">
			<div class="top-list-head"><i class="<?php echo $list[1]; ?>"></i> <?php echo h($list[0]); ?></div>
			<?php $n = 1; foreach ($list[2] as $name => $value):
				if ($value <= 0) {
					continue;
				}
				$isOther = $name === 'Other';
				$pct = $value / $total * 100;
				?>
				<div class="top-row<?php echo $isOther ? ' top-row-other' : ''; ?>">
					<span class="top-pos"><?php echo $isOther ? '&middot;' : $n++; ?></span>
					<span class="top-main">
						<span class="top-name">
							<span><?php echo h($isOther ? __('Other') : $this->XlrFunctions->getWeaponName($name)); ?></span>
							<span class="top-val"><?php echo $this->Number->format($value, $fmt); ?> <small><?php echo $this->Number->precision($pct, 1); ?>%</small></span>
						</span>
						<span class="top-bar"><i style="width: <?php echo round($value / $max * 100, 1); ?>%"></i></span>
					</span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>
	</div>
</div>
