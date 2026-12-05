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
 * @package       app.View.Opponents
 * @since         XLRstats v3.0
 * @version       0.1
 */

if (empty($opponents[0])) {
	echo '<div class="empty-state"><i class="icon-bar-chart"></i><strong>' . __('No comparison available') . '</strong><span>'
		. __('These players have not met each other yet.') . '</span></div>';
	return;
}
$opponents = $opponents[0];
$serverId = Configure::read('server_id');
$k = $opponents['Killer'];
$t = $opponents['Target'];
$h2hKills = (int)$opponents['Opponent']['kills'];
$h2hRetals = (int)$opponents['Opponent']['retals'];
$confrontations = $h2hKills + $h2hRetals;

/* Player card ------------------------------------------------------------------------------------------*/
$card = function ($p, $side) use ($serverId) {
	if ($p['Player']['connections'] < Configure::read('options.min_connections') || $p['kills'] < Configure::read('options.min_kills')) {
		$league = '<span class="label">' . __('Not Qualified') . '</span>';
	} else {
		$league = $this->Html->link(
			'<span class="label league-label" style="background-color:' . h(Configure::read('league.' . $p['skilleague'] . '.5')) . '">'
				. h(__(Configure::read('league.' . $p['skilleague'] . '.3'))) . '</span>',
			array('controller' => 'leagues', 'action' => 'view', 'server' => $serverId, $p['skilleague']),
			array('escape' => false)
		);
	}
	return '<div class="vs-player vs-' . $side . '">'
		. '<div class="vs-chips">' . $this->XlrFunctions->rankChip($p['rank']) . $this->XlrFunctions->flagChip($p['flag']) . '</div>'
		. '<div class="vs-ava">' . $this->XlrFunctions->playerAvatar($p['id'], 'player-ava-xl') . '</div>'
		. '<div class="vs-name">' . $this->Html->link($p['Player']['name'], array('controller' => 'player_stats', 'action' => 'view', 'server' => $serverId, $p['id'])) . '</div>'
		. '<div class="vs-league">' . $league . '</div>'
		. '<div class="vs-skill"><strong>' . $this->Number->format($p['skill'], array('places' => 0, 'before' => null, 'thousands' => '.')) . '</strong> ' . __('skill') . '</div>'
		. '</div>';
};

/* One compared value: both numbers, a split bar, the better side highlighted ----------------------------*/
$row = function ($label, $a, $b, $higherIsBetter = true, $places = 0, $suffix = '') {
	$a = (float)$a;
	$b = (float)$b;
	$sum = abs($a) + abs($b);
	$pa = $sum > 0 ? round(abs($a) / $sum * 100) : 50;
	$win = $a == $b ? '' : ((($a > $b) === $higherIsBetter) ? 'a' : 'b');
	$fmt = function ($v) use ($places, $suffix) {
		return $this->Number->format($v, array('places' => $places, 'before' => null, 'thousands' => '.', 'decimals' => ',')) . $suffix;
	};
	return '<div class="vs-row">'
		. '<span class="vs-val vs-val-a' . ($win === 'a' ? ' vs-win' : '') . '">' . $fmt($a) . '</span>'
		. '<div class="vs-mid"><span class="vs-label">' . h($label) . '</span>'
		. '<div class="vs-bar"><span class="vs-bar-a" style="width:' . $pa . '%"></span><span class="vs-bar-b" style="width:' . (100 - $pa) . '%"></span></div></div>'
		. '<span class="vs-val vs-val-b' . ($win === 'b' ? ' vs-win' : '') . '">' . $fmt($b) . '</span>'
		. '</div>';
};

$sections = array(
	__('Your chances') => array(
		array(__('Probability to win the next confrontation'), $k['winprobability'] * 100, $t['winprobability'] * 100, true, 0, '%'),
		array(__('Skill gain when winning the next confrontation'), $k['skillgain'], $t['skillgain'], true, 2, ''),
	),
	__('Overall') => array(
		array(__('Skill'), $k['skill'], $t['skill'], true),
		array(__('Ratio'), $k['ratio'], $t['ratio'], true, 2),
		array(__('Kills'), $k['kills'], $t['kills'], true),
		array(__('Deaths'), $k['deaths'], $t['deaths'], false),
		array(__('Suicides'), $k['suicides'], $t['suicides'], false),
		array(__('Winstreak'), $k['winstreak'], $t['winstreak'], true),
		array(__('Losestreak'), $k['losestreak'], $t['losestreak'], false),
	),
	__('Teamplay') => array(
		array(__('Team kills'), $k['teamkills'], $t['teamkills'], false),
		array(__('Assists'), $k['assists'], $t['assists'], true),
		array(__('Assist skill'), $k['assistskill'], $t['assistskill'], true, 2),
	),
	__('Experience') => array(
		array(__('Connections'), $k['Player']['connections'], $t['Player']['connections'], true),
		array(__('Rounds'), $k['rounds'], $t['rounds'], true),
	),
);
$h2hShare = $confrontations > 0 ? round($h2hKills / $confrontations * 100) : 50;
?>
<script type='text/javascript'>
	$(document).ready(function() {
		$('[rel=tooltip]').tooltip();
	});
</script>

<div class="row">
	<div class="span9">
		<div class="vs-hero">
			<?php echo $card($k, 'a'); ?>
			<div class="vs-center">
				<span class="vs-badge">VS</span>
				<div class="vs-score"><strong class="vs-score-a"><?php echo $h2hKills; ?></strong><span>:</span><strong class="vs-score-b"><?php echo $h2hRetals; ?></strong></div>
				<small><?php echo __('%d confrontations', $confrontations); ?></small>
			</div>
			<?php echo $card($t, 'b'); ?>
		</div>
		<div class="vs-h2h">
			<div class="vs-bar vs-bar-lg"><span class="vs-bar-a" style="width:<?php echo $h2hShare; ?>%"></span><span class="vs-bar-b" style="width:<?php echo 100 - $h2hShare; ?>%"></span></div>
			<div class="vs-h2h-legend">
				<span><?php echo __('%s%% won', $h2hShare); ?></span>
				<span><?php echo __('Head to head'); ?></span>
				<span><?php echo __('%s%% won', 100 - $h2hShare); ?></span>
			</div>
		</div>

		<?php foreach ($sections as $title => $rows): ?>
		<div class="vs-card">
			<h4><?php echo h($title); ?></h4>
			<?php
			foreach ($rows as $r) {
				echo $row($r[0], $r[1], $r[2], isset($r[3]) ? $r[3] : true, isset($r[4]) ? $r[4] : 0, isset($r[5]) ? $r[5] : '');
			}
			?>
		</div>
		<?php endforeach; ?>
	</div>
	<div class="span3 pull-right">
		<?php
		echo $this->element('opponents_shortlist', array('playerID' => $k['id']));
		?>
	</div>
</div>
