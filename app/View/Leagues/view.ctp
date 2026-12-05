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
 * @package       app.View.Leagues
 * @since         XLRstats v3.0
 * @version       0.1
 */

$serverName = $this->requestAction('app/getServername');
$serverName = $this->XlrFunctions->stripColors($serverName);
$this->set('title_for_layout', __('%s • %s • XLRstats', $leagueValue[3], $serverName));

$this->Html->script('jquery.sparkline', array('inline' => false));

/**
 * Do we show the sidebar with MIA players?
 */
$maxDays = Configure::read('options.max_days');
$showMIA = false;
$showMia = Configure::read('options.showMIA');
if (isset($maxDays) && $maxDays > 0 && $showMia) {
	$showMIA = true;
}

$imgUrl = Router::fullBaseUrl() . $this->base . '/img/';
?>
<script type="text/javascript" charset="utf-8">
    /* Set the defaults for DataTables initialisation */
    $.extend( true, $.fn.dataTable.defaults, {
        "sDom": "<'dt-toolbar'<'dt-tools'fl><'dt-nav'ip>>rt",
        "sPaginationType": "bootstrap",
        "oLanguage": {
            "sLengthMenu": "_MENU_",
            "sSearch": "",
            "sInfo": "<?php echo h(__('_START_–_END_ of _TOTAL_')); ?>",
            "sInfoFiltered": "",
            "sInfoEmpty": "<?php echo h(__('No players')); ?>",
            "sProcessing": "",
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

	var sImageUrl = "<?php echo $imgUrl; ?>";

    $(document).ready(function() {
        var anOpen = [];
        oTable = $('#leaguestats').dataTable( {
            "fnDrawCallback": function() {
                $('[rel=tooltip]').tooltip();
                $('.levelsparkline').sparkline('html', { type:'pie', chartRangeMax:100, offset:-90, disableTooltips:true, sliceColors:['#f5a711', 'rgba(139,150,168,.3)']});
                $('.ratiosparkline').sparkline('html', { type:'bullet', disableTooltips:true, width:'100px', performanceColor:'#ddd', targetColor:'#3d4053', rangeColors:[]});
            },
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
                /* Name */ 		{ "mData" : 1, "iDataSort": 0 },
                /* Skill */ 	{ "sWidth" : "80px", "mData" : 2, "iDataSort": 1 },
                /* Ratio */ 	{ "sWidth" : "100px", "mData" : 3, "iDataSort": 2 },
                /* Kills */ 	{ "sWidth" : "80px", "mData" : 4, "iDataSort": 3 },
                /* Deaths */ 	{ "sWidth" : "80px", "mData" : 5, "iDataSort": 4 }
            ],
            "aaSorting": [[ 3, "desc" ]],
            //"bJQueryUI": true,
            "iDisplayLength": 15,
            "aLengthMenu": [[15, 25, 50, 100], [15, 25, 50, 100]],
            "bProcessing": true,
            "bServerSide": true,
            "sAjaxSource": "<?php echo $this->Html->Url(array(
					'controller' => 'leagues',
					'action' => 'leaguesJson/' . $leagueID,
				)
			); ?>"
        } );

        /* Formatting function for row details */
        function fnFormatDetails ( oTable, nTr )
        {
            var oData = oTable.fnGetData( nTr );
            var labels = <?php echo json_encode(array(__('Suicides'), __('Team Kills'), __('Team Deaths'), __('Win Streak'), __('Lose Streak'), __('Rounds'), __('Connections'))); ?>;
            var cols = [9, 6, 10, 7, 11, 8, 12];
            var sOut = '<div class="inner-details"><div class="detail-grid">';
            for (var k = 0; k < cols.length; k++) {
                sOut += '<div class="detail-tile"><span class="detail-label">' + $('<i>').text(labels[k]).html() + '</span><span class="detail-value">' + $('<i>').text(oData[cols[k]]).html() + '</span></div>';
            }
            sOut += '</div>';
            sOut += '</div>';

            return sOut;
        }

        /* Slide Up/Down Animation */
        $(document).on( 'click', "#leaguestats td.control", function () {
            var nTr = this.parentNode;
            var i = $.inArray( nTr, anOpen );

            if ( i === -1 ) {
                $('.row-toggle', this).addClass('open');
                $(nTr).addClass('row-open');
                var nDetailsRow = oTable.fnOpen( nTr, fnFormatDetails(oTable, nTr), 'details' );
                $('div.inner-details', nDetailsRow).slideDown();
                anOpen.push( nTr );
            }
            else {
                $('.row-toggle', this).removeClass('open');
                $(nTr).removeClass('row-open');
                $('div.inner-details', $(nTr).next()[0]).slideUp( function () {
                    oTable.fnClose( nTr );
                    anOpen.splice( i, 1 );
                } );
            }
        } );

    } );

    // search box: placeholder and icon; page size label
    $(document).ready(function () {
        var tries = 0;
        var tidy = function () {
            var f = $('#leaguestats_filter input');
            if (f.length && !f.attr('placeholder')) {
                f.attr('placeholder', <?php echo json_encode(__('Search player…')); ?>);
                $('#leaguestats_filter label').prepend('<i class="icon-search"></i>');
                $('#leaguestats_length label').append('<span><?php echo h(__('per page')); ?></span>');
                return;
            }
            if (++tries < 60) {
                setTimeout(tidy, 50);
            }
        };
        tidy();
    });

</script>


<?php
// side lists (last seen / M.I.A.): when they are empty the table uses the full width
$sideHtml = $this->element('lastseen_shortlist', array('leagueID' => $leagueID, 'limit' => 5));
if ($showMIA) {
	$sideHtml .= $this->element('mia_shortlist', array('leagueID' => $leagueID, 'random' => true, 'limit' => 5));
}
$hasSide = trim(strip_tags($sideHtml, '<img>')) !== '';
?>
<?php
$leagueColor = isset($leagueValue[5]) && preg_match('/^#[0-9a-f]{3,8}$/i', (string)$leagueValue[5]) ? $leagueValue[5] : '';
$fieldName = explode('.', $leagueValue[0], 2);
$fieldName = ucwords(str_replace('_', ' ', isset($fieldName[1]) ? $fieldName[1] : $fieldName[0]));
$rangeMax = $leagueValue[2] > 99999 ? '&infin;' : $this->Number->format($leagueValue[2], array('places' => 0, 'before' => null, 'thousands' => '.'));
$rangeMin = $this->Number->format($leagueValue[1], array('places' => 0, 'before' => null, 'thousands' => '.'));
?>
<div class="league-hero"<?php echo $leagueColor !== '' ? ' style="--lg:' . h($leagueColor) . '"' : ''; ?>>
	<div class="lh-icon"><i class="icon-trophy"></i></div>
	<div class="lh-main">
		<h2 class="lh-title"><?php echo h($leagueValue[3]); ?></h2>
		<p class="lh-text"><?php echo $leagueValue[4]; ?></p>
		<div class="lh-chips">
			<span class="lh-chip"><i class="icon-signal"></i> <?php echo h(__($fieldName)); ?> <strong><?php echo $rangeMin; ?> &ndash; <?php echo $rangeMax; ?></strong></span>
			<?php if ($leagueValue[0] == 'League.skill'): ?>
				<span class="lh-chip"><i class="icon-signin"></i> <?php echo __('min.'); ?> <strong><?php echo (int)$minimumConnections; ?></strong> <?php echo __('connections'); ?></span>
				<span class="lh-chip"><i class="icon-screenshot"></i> <?php echo __('min.'); ?> <strong><?php echo (int)$minimumKills; ?></strong> <?php echo __('kills'); ?></span>
			<?php endif; ?>
		</div>
	</div>
</div>

<div class="row league-page">
    <div class="<?php echo $hasSide ? 'span9' : 'span12'; ?>">
        <table class="table table-bordered-v2" id="leaguestats">
            <thead>
			<?php
			echo $this->Html->tableHeaders(array(
					__(''),
					__('#'),
					__('Name'),
					__('Skill'),
					__('Ratio'),
					__('Kills'),
					__('Deaths'),
				)
			);
			?>
            </thead>
            <tbody>
            <tr>
                <td colspan="7" class="dataTables_empty">Loading data from server</td>
            </tr>
            </tbody>
            <tfoot>
            <tr>
                <th colspan="7">
                    <div class="league-foot">
                        <span><i class="icon-chevron-down"></i> <?php echo __('Arrow: more stats, name: player page'); ?></span>
                        <span><i class="icon-info-sign"></i>
						<?php
						if ($leagueValue[0] == 'League.skill') {
							echo __('For this League you need at least %s connections and %s kills to appear in this list', $minimumConnections, $minimumKills);
						} else {
							echo __('Showing players with ') . $rangeMin . __(' to ') . $rangeMax . ' ' . h($fieldName);
						}
						?>
                        </span>
                    </div>
                </th>
            </tr>
            </tfoot>
        </table>
    </div>
    <?php if ($hasSide): ?>
    <div class="span3 pull-right league-side">
		<?php echo $sideHtml; ?>
    </div>
    <?php endif; ?>
</div>
<div class="row">
    <div class="span12">
		<?php
		echo $this->element('league_awards', array(
				'leaguenr' => $leagueID)
		)
		?>
    </div>

</div>
