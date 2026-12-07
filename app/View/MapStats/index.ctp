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
 * @package       app.View.MapStats
 * @since         XLRstats v3.0
 * @version       0.1
 */

$serverName = $this->requestAction('app/getServername');
$serverName = $this->XlrFunctions->stripColors($serverName);
$this->set('title_for_layout', __('Maps • %s • XLRstats', $serverName));

if (empty($topKillMaps)) {
	echo '<div class="alert alert-info">' . __('No data to display!') . '</div>';
	return false;
}

$fmt = array('places' => 0, 'before' => null, 'thousands' => '.');
$lists = array(
	'kills' => array(__('Top kill maps'), 'icon-map-marker', $topKillMaps),
	'teamkills' => array(__('Top team kill maps'), 'icon-group', $topTeamKillMaps),
	'suicides' => array(__('Top suicide maps'), 'icon-warning-sign', $topSuicideMaps),
);
$totals = array();
foreach ($lists as $key => $list) {
	$totals[$key] = array_sum($list[2]);
}
reset($topKillMaps);
$favorite = key($topKillMaps);
?>
<script type="text/javascript" charset="utf-8">
	/* Set the defaults for DataTables initialisation */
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

	/* Default class modification */
	$.extend( $.fn.dataTableExt.oStdClasses, {
		"sWrapper": "dataTables_wrapper form-inline"
	} );

	/* API method to get paging information */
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
		$('#mapstats').dataTable( {
			"aoColumns": [
				/* # */ 		{"sWidth" : "40px", "bSortable": false, "sClass": "pos-cell"},
				/* Map */ 	{"bSortable": false, "iDataSort": 0},
				/* Kills */		{"sWidth" : "34%", "iDataSort": 1},
				/* TKs */		{"sWidth" : "70px", "iDataSort": 2},
				/* Suicides */	{"sWidth" : "80px", "iDataSort": 3}
			],
			"bFilter": false,
			"bInfo": false,
			"bLengthChange": false,
			"aaSorting": [[ 2, "desc" ]],
			//"bJQueryUI": true,
			"bProcessing": true,
			"bServerSide": true,
			"sAjaxSource": "<?php echo $this->Html->Url(array(
					'controller' => 'map_stats',
					'action' => 'mapStatsJson'
				)
			); ?>"
		} );
	} );

</script>

<div class="league-hero">
	<div class="lh-icon"><i class="icon-map-marker"></i></div>
	<div class="lh-main">
		<h2 class="lh-title"><?php echo __('Maps'); ?></h2>
		<p class="lh-text"><?php echo __('Every map played on this server. Click a map to see its top players.'); ?></p>
		<div class="lh-chips">
			<span class="lh-chip"><i class="icon-star"></i> <?php echo __('Favourite'); ?> <strong><?php echo h($this->XlrFunctions->getMapName($favorite)); ?></strong></span>
			<span class="lh-chip"><i class="icon-screenshot"></i> <strong><?php echo $this->Number->format($totals['kills'], $fmt); ?></strong> <?php echo __('kills'); ?></span>
			<span class="lh-chip"><i class="icon-group"></i> <strong><?php echo $this->Number->format($totals['teamkills'], $fmt); ?></strong> <?php echo __('team kills'); ?></span>
			<span class="lh-chip"><i class="icon-warning-sign"></i> <strong><?php echo $this->Number->format($totals['suicides'], $fmt); ?></strong> <?php echo __('suicides'); ?></span>
		</div>
	</div>
</div>

<div class="row">
	<div class="span8">
		<table class="table table-bordered-v2 table-hover" id="mapstats">
			<thead>
			<?php
			echo $this->Html->tableHeaders(array(
					__('#'),
					__('Map'),
					__('Kills'),
					__('TKs'),
					__('Suicides'),
				)
			);
			?>
			</thead>
			<tbody>
			<tr>
				<td colspan="5" class="dataTables_empty">Loading data from server</td>
			</tr>
			</tbody>
		</table>
	</div>

	<div class="span4">
	<?php foreach ($lists as $key => $list):
		if ($totals[$key] <= 0) {
			continue;
		}
		$max = max($list[2]);
		?>
		<div class="top-list">
			<div class="top-list-head"><i class="<?php echo $list[1]; ?>"></i> <?php echo h($list[0]); ?></div>
			<?php $n = 1; foreach ($list[2] as $name => $value):
				$isOther = $name === 'Other';
				$pct = $value / $totals[$key] * 100;
				?>
				<div class="top-row<?php echo $isOther ? ' top-row-other' : ''; ?>">
					<span class="top-pos"><?php echo $isOther ? '&middot;' : $n++; ?></span>
					<span class="top-main">
						<span class="top-name">
							<span><?php echo h($isOther ? __('Other') : $this->XlrFunctions->getMapName($name)); ?></span>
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
