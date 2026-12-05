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
 * @package       app.View.Penalties
 * @since         XLRstats v3.0
 * @version       0.1
 */

$serverName = $this->requestAction('app/getServername');
$serverName = $this->XlrFunctions->stripColors($serverName);
$this->set('title_for_layout', __('Penalties • %s • XLRstats', $serverName));

$imgUrl = Router::fullBaseUrl() . $this->base . '/img/';
?>
<script type="text/javascript" charset="utf-8">
	/* Set the defaults for DataTables initialisation */
	$.extend( true, $.fn.dataTable.defaults, {
		"sPaginationType": "bootstrap",
		"oLanguage": {
			"sLengthMenu": "_MENU_ penalties per page",
			"oPaginate": {
				"sPrevious": "Prev"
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

	var sImageUrl = "<?php echo $imgUrl; ?>";

	$(document).ready(function() {
		var anOpen = [];
		oTable = $('#penalties').dataTable( {
			"aoColumns": [
				/* Button */
				{
					"sWidth" : "20px",
					"mData": null,
					"sClass": "control center",
					"bSortable": false,
					"sDefaultContent": '<button type="button" class="row-toggle" aria-label="<?php echo h(__('Show details')); ?>"><i class="icon-chevron-down"></i></button>'
				},
				/* # */ 		{ "sWidth" : "20px", "bSortable" : false, "mData" : 0 },
				/* Type */ 		{ "bSortable" : true, "mData" : 1, "iDataSort": 0 },
				/* Name */		{ "bSortable" : true, "mData" : 2, "iDataSort": 1 },
				/* Added */ 	{ "bSortable" : true, "mData" : 3, "iDataSort": 2 },
				/* Expires */ 	{ "bSortable" : true, "mData" : 4, "iDataSort": 3 }
			],
			//"bFilter": false,
			//"bInfo": false,
			//"bLengthChange": false,
			"aaSorting": [[ 4, "desc" ]],
			"iDisplayLength": 15,
			"aLengthMenu": [[15, 25, 50, 100], [15, 25, 50, 100]],
			"bProcessing": true,
			"bServerSide": true,
			"sAjaxSource": "<?php echo $this->Html->Url(array(
					'controller' => 'penalties',
					'action' => 'penaltiesIndexJson/'
				)
			); ?>"
		} );
		/* Formatting function for row details */
		function fnFormatDetails ( oTable, nTr )
		{
			var oData = oTable.fnGetData( nTr );
			// values are escaped on the server (penalties_index_json.ctp)
			var labels = <?php echo json_encode(array(__('Reason'), __('Duration'), __('Keyword'), __('Admin'), __('Data'))); ?>;
			var cols = [5, 6, 7, 8, 9];
			var sOut = '<div class="inner-details"><div class="detail-grid">';
			for (var k = 0; k < cols.length; k++) {
				sOut += '<div class="detail-tile' + (cols[k] === 5 || cols[k] === 9 ? ' detail-tile-wide' : '') + '"><span class="detail-label">' + $('<i>').text(labels[k]).html() + '</span><span class="detail-value detail-value-text">' + (oData[cols[k]] === null || oData[cols[k]] === '' ? '&ndash;' : oData[cols[k]]) + '</span></div>';
			}
			sOut += '</div>';
			sOut += '</div>';

			return sOut;
		}

		/* Slide Up/Down Animation */
		$(document).on( 'click', "#penalties td.control", function () {
			var nTr = this.parentNode;
			var i = $.inArray( nTr, anOpen );

			if ( i === -1 ) {
				$('.row-toggle', this).addClass('open');
				var nDetailsRow = oTable.fnOpen( nTr, fnFormatDetails(oTable, nTr), 'details' );
				$('div.inner-details', nDetailsRow).slideDown();
				anOpen.push( nTr );
			}
			else {
				$('.row-toggle', this).removeClass('open');
				$('div.inner-details', $(nTr).next()[0]).slideUp( function () {
					oTable.fnClose( nTr );
					anOpen.splice( i, 1 );
				} );
			}
		} );

	} );
</script>

<div class="row">
	<div class="span12">
		<table class="table table-bordered-v2" id="penalties">
			<thead>
			<?php
			echo $this->Html->tableHeaders(array(
					__(''),
					__('#'),
					__('Type'),
					__('Name'),
					__('Added'),
					__('Expires'),
				)
			);
			?>
			</thead>
			<tbody>
			<tr>
				<td colspan="6" class="dataTables_empty">Loading data from server</td>
			</tr>
			</tbody>
			<tfoot>
			<tr>
				<th colspan="6">
					<i class="icon-info-sign" style="margin-right: 5px;"></i>
					<small>Active penalties on this server. (Time on server: <?php echo $this->Time->format('M jS, Y h:i A', gmdate('U'), null) ?>)</small>
				</th>
			</tr>
			</tfoot>
		</table>
	</div>
	<!--
	<div class="span3 pull-right">
		Admins and dispute link?
	</div>
	-->
</div>
<hr>
<div class="row">
	<div class="span12">
		<?php
		echo $this->element('wall_of_shame');
		?>
	</div>

</div>

