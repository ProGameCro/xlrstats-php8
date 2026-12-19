<?php
/**
 * XLRstats : Real Time Player Stats (http://www.xlrstats.com)
 * (CC) BY-NC-SA 2005-2013, Mark Weirath, Özgür Uysal
 *
 * Licensed under the Creative Commons BY-NC-SA 3.0 License
 * Redistributions of files must retain the above copyright notice.
 *
 * "Command" theme home page: live server, totals, podium, leagues and side cards.
 *
 * @link          http://www.xlrstats.com
 * @license       Creative Commons BY-NC-SA 3.0 License (http://creativecommons.org/licenses/by-nc-sa/3.0/)
 * @package       app.View.Themed.Command.Pages
 */

$serverId = Configure::read('server_id');
$serverName = $this->XlrFunctions->stripColors($this->requestAction('app/getServername'));
$this->set('title_for_layout', __('XLRstats • %s', $serverName));

$fmt = array('places' => 0, 'before' => null, 'thousands' => '.');
$serverInfo = (array)$this->requestAction('server_info');
$online = (array)$this->requestAction('server_players/index/full');
$hasStatus = isset($serverInfo['Ip']) && $serverInfo['Ip'] != '0.0.0.0';

$gameTypes = array(
	'tdm' => __('Team Deathmatch'), 'dm' => __('Free for All'), 'sd' => __('Search & Destroy'),
	'sab' => __('Sabotage'), 'dom' => __('Domination'), 'koth' => __('Headquarters'),
	'ctf' => __('Capture the Flag'), 'war' => __('War'),
);
$gameType = isset($serverInfo['Type']) ? strtolower((string)$serverInfo['Type']) : '';
$gameTypeName = isset($gameTypes[$gameType]) ? $gameTypes[$gameType] : strtoupper($gameType);

// online players: one list, best score first, with team totals
$players = array();
$teamScores = array();
foreach ($online as $team => $list) {
	foreach ((array)$list as $row) {
		if (!isset($row['ServerPlayer'])) {
			continue;
		}
		$p = $row['ServerPlayer'];
		$p['team_key'] = strtolower((string)$team);
		$players[] = $p;
		if (!in_array($p['team_key'], array('spectator', 'spec', ''), true)) {
			$teamScores[$p['team_key']] = (isset($teamScores[$p['team_key']]) ? $teamScores[$p['team_key']] : 0) + (int)$p['Score'];
		}
	}
}
usort($players, function ($a, $b) {
	return (int)$b['Score'] - (int)$a['Score'];
});
arsort($teamScores);
$teamLabels = array('red' => __('Red'), 'blue' => __('Blue'), 'free' => __('Free for all'), 'axis' => 'Axis', 'allies' => 'Allies');

$onlineCount = isset($serverInfo['OnlinePlayers']) ? $serverInfo['OnlinePlayers'] : '-';
$maxClients = isset($serverInfo['sv_maxclients']) ? $serverInfo['sv_maxclients'] : '-';
$mapName = isset($serverInfo['Map']) ? $this->XlrFunctions->getMapName($serverInfo['Map']) : '';
$mapUrl = !empty($serverInfo['current_map_id'])
	? array('plugin' => null, 'controller' => 'map_stats', 'action' => 'view', 'server' => $serverId, $serverInfo['current_map_id'])
	: null;

// leagues
$leagueVars = $this->XlrFunctions->getPopulatedLeagueVars();
$leaguesConfig = Configure::read('league');
$podium = array();
if ($leagueVars) {
	$first = reset($leagueVars[0]);
	$podium = array_slice($first[0]['aaData'], 0, 3);
}

$topWeapons = (array)$this->requestAction('weapon_stats/getTopWeapons/kills/5');
unset($topWeapons['Other']);
$weaponTotal = isset($serverInfo['total_kills']) ? (int)$serverInfo['total_kills'] : 0;

$playerUrl = function ($id) use ($serverId) {
	return array('plugin' => null, 'controller' => 'player_stats', 'action' => 'view', 'server' => $serverId, $id);
};
?>

<div class="cmd-head">
	<div>
		<h1><?php echo h($serverName); ?></h1>
		<?php if (!empty($serverInfo['serverDescription'])): ?>
			<p><?php echo h($this->Text->truncate($this->XlrFunctions->stripColors($serverInfo['serverDescription']), 120)); ?></p>
		<?php endif; ?>
	</div>
	<div class="cmd-head-actions">
		<?php echo $this->Html->link('<i class="icon-trophy"></i> ' . __('All leagues'), array('plugin' => null, 'controller' => 'leagues', 'action' => 'view', 'server' => $serverId, 0), array('class' => 'cmd-btn', 'escape' => false)); ?>
		<?php echo $this->element('donate_button'); ?>
	</div>
</div>

<div class="cmd-grid">

	<!-- Live server -->
	<section class="cmd-card cmd-live-card">
		<div class="cmd-live-map">
			<svg class="cmd-topo" viewBox="0 0 600 320" preserveAspectRatio="none" aria-hidden="true">
				<path d="M-20 260C80 200 140 300 240 240S420 140 620 210"/><path d="M-20 230C90 170 150 270 250 210S430 110 620 180"/>
				<path d="M-20 200C100 140 160 240 260 180S440 80 620 150"/><path d="M-20 170C110 110 170 210 270 150S450 50 620 120"/>
				<path d="M-20 140C120 80 180 180 280 120S460 20 620 90"/><path d="M-20 110C130 50 190 150 290 90S470-10 620 60"/>
				<circle cx="440" cy="90" r="30"/><circle cx="440" cy="90" r="55"/><circle cx="440" cy="90" r="80"/>
			</svg>
			<div class="cmd-live-body">
				<?php if ($hasStatus): ?>
					<span class="cmd-badge<?php echo (is_numeric($onlineCount) && $onlineCount > 0) ? ' is-live' : ''; ?>"><i></i><?php echo is_numeric($onlineCount) && $onlineCount > 0 ? __('LIVE') : __('EMPTY'); ?> · <?php echo h($onlineCount . '/' . $maxClients); ?> <?php echo __('PLAYERS'); ?></span>
				<?php else: ?>
					<span class="cmd-badge"><i></i><?php echo __('STATUS NOT AVAILABLE'); ?></span>
				<?php endif; ?>
				<div class="cmd-mapname">
					<?php echo $mapUrl ? $this->Html->link(h($mapName), $mapUrl, array('escape' => false)) : h($mapName); ?>
				</div>
				<div class="cmd-mode">
					<?php
					$bits = array();
					if ($gameTypeName !== '') {
						$bits[] = h($gameTypeName);
					}
					if (isset($serverInfo['Rounds']) && $serverInfo['Rounds'] !== '-') {
						$bits[] = __('round %s', h($serverInfo['Rounds']));
					}
					if ($hasStatus) {
						$bits[] = h($serverInfo['Ip'] . ':' . $serverInfo['Port']);
					}
					echo implode(' · ', $bits);
					?>
				</div>
				<?php if (count($teamScores) >= 2): ?>
					<div class="cmd-score">
						<?php $t = 0; foreach (array_slice($teamScores, 0, 2, true) as $team => $score): ?>
							<div class="cmd-team cmd-team-<?php echo $t++ ? 'b' : 'a'; ?>">
								<small><?php echo h(isset($teamLabels[$team]) ? $teamLabels[$team] : ucfirst($team)); ?></small>
								<b><?php echo $this->Number->format($score, $fmt); ?></b>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ($hasStatus): ?>
					<div class="cmd-live-actions">
						<?php echo $this->Html->link('<i class="icon-group"></i> ' . __('Players & world map'), array('plugin' => null, 'controller' => 'server_players', 'action' => 'index', 'server' => $serverId), array('class' => 'cmd-btn cmd-btn-glass', 'escape' => false)); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="cmd-roster">
			<div class="cmd-ct"><i class="icon-group"></i> <?php echo __('On the server'); ?>
				<?php if (count($players) > 6): ?>
					<?php echo $this->Html->link(__('all %d', count($players)) . ' →', array('plugin' => null, 'controller' => 'server_players', 'action' => 'index', 'server' => $serverId), array('class' => 'cmd-more')); ?>
				<?php endif; ?>
			</div>
			<?php if (empty($players)): ?>
				<div class="cmd-empty"><i class="icon-moon"></i><span><?php echo __('Nobody is playing right now.'); ?></span></div>
			<?php else: ?>
				<ul class="cmd-roster-list">
					<?php
					$teamKeys = array_keys($teamScores);
					foreach (array_slice($players, 0, 6) as $p):
						$side = array_search($p['team_key'], $teamKeys, true);
						$sideClass = $side === 0 ? ' side-a' : ($side === 1 ? ' side-b' : '');
						// plain name: playerLink() escapes it
						$name = trim($this->XlrFunctions->stripColors((string)$p['Name']));
						if ($name === '') {
							$name = 'Unknown Soldier';
						}
						?>
						<li class="cmd-pl<?php echo $sideClass; ?>">
							<?php
							$url = !empty($p['playerstats_id']) ? $playerUrl($p['playerstats_id']) : null;
							echo $this->XlrFunctions->playerLink($name, $url, 18);
							?>
							<span class="cmd-pl-score"><?php echo (int)$p['Score']; ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</section>

	<!-- Totals -->
	<div class="cmd-kpis">
		<div class="cmd-card cmd-kpi">
			<span class="cmd-kpi-label"><?php echo __('Players'); ?></span>
			<b><?php echo $this->Number->format(isset($serverInfo['total_players']) ? $serverInfo['total_players'] : 0, $fmt); ?></b>
			<span class="cmd-kpi-note"><?php echo __('competing on this server'); ?></span>
			<i class="icon-user cmd-kpi-icon"></i>
		</div>
		<div class="cmd-card cmd-kpi">
			<span class="cmd-kpi-label"><?php echo __('Kills'); ?></span>
			<b><?php echo $this->Number->format($weaponTotal, $fmt); ?></b>
			<span class="cmd-kpi-note"><?php echo __('all time'); ?></span>
			<i class="icon-screenshot cmd-kpi-icon"></i>
		</div>
		<div class="cmd-card cmd-kpi">
			<span class="cmd-kpi-label"><?php echo __('Favourite weapon'); ?></span>
			<b class="cmd-kpi-text"><?php
				$fw = isset($serverInfo['favorite_weapon']) ? $this->XlrFunctions->getWeaponName($serverInfo['favorite_weapon']) : '-';
				echo !empty($serverInfo['favorite_weapon_id'])
					? $this->Html->link($fw, array('plugin' => null, 'controller' => 'weapon_stats', 'action' => 'view', 'server' => $serverId, $serverInfo['favorite_weapon_id']))
					: h($fw);
			?></b>
			<i class="icon-fire cmd-kpi-icon"></i>
		</div>
		<div class="cmd-card cmd-kpi cmd-kpi-accent">
			<span class="cmd-kpi-label"><?php echo __('Favourite map'); ?></span>
			<b class="cmd-kpi-text"><?php
				$fm = isset($serverInfo['favorite_map']) ? $this->XlrFunctions->getMapName($serverInfo['favorite_map']) : '-';
				echo !empty($serverInfo['favorite_map_id'])
					? $this->Html->link($fm, array('plugin' => null, 'controller' => 'map_stats', 'action' => 'view', 'server' => $serverId, $serverInfo['favorite_map_id']))
					: h($fm);
			?></b>
			<i class="icon-map-marker cmd-kpi-icon"></i>
		</div>
	</div>

	<!-- Podium -->
	<?php if (!empty($podium)): ?>
		<section class="cmd-podium">
			<?php foreach ($podium as $i => $p): ?>
				<?php echo $this->Html->link(
					'<span class="cmd-pod-ava">' . $this->XlrFunctions->playerAvatar($p[15], 'player-ava-xl') . '<em>' . ($i + 1) . '</em></span>'
					. '<span class="cmd-pod-main"><span class="cmd-pod-name">' . $this->XlrFunctions->fixName($p[1]) . ' ' . $this->XlrFunctions->flagChip($p[18]) . '</span>'
					. '<span class="cmd-pod-tags"><span class="cmd-tag">K/D <b>' . $this->Number->precision((float)$p[3], 2) . '</b></span>'
					. '<span class="cmd-tag">' . __('Kills') . ' <b>' . $this->Number->format($p[4], $fmt) . '</b></span>'
					. '<span class="cmd-tag">' . __('Streak') . ' <b>' . (int)$p[7] . '</b></span></span></span>'
					. '<span class="cmd-pod-skill"><b>' . $this->Number->format($p[2], $fmt) . '</b><small>' . __('SKILL') . '</small></span>',
					$playerUrl($p[15]),
					array('class' => 'cmd-card cmd-pod cmd-pod-' . ($i + 1), 'escape' => false)
				); ?>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<!-- Leagues -->
	<div class="cmd-leagues">
		<?php if (!$leagueVars): ?>
			<div class="cmd-card cmd-empty"><i class="icon-trophy"></i><span><?php echo __('No data to display!'); ?></span></div>
		<?php else:
			foreach ($leagueVars[0] as $nr => $league):
				$cfg = isset($leaguesConfig[$nr]) ? $leaguesConfig[$nr] : array('', '', '', '');
				$color = isset($cfg[5]) && preg_match('/^#[0-9a-f]{3,8}$/i', (string)$cfg[5]) ? $cfg[5] : '#8b95a7';
				$rows = $league[0]['aaData'];
				?>
				<section class="cmd-card cmd-league">
					<div class="cmd-ct">
						<i class="<?php echo $cfg[0] == 'League.skill' ? 'icon-star' : 'icon-calendar'; ?>" style="color: <?php echo h($color); ?>"></i>
						<?php echo h(__($cfg[3])); ?>
						<?php echo $this->Html->link(__('view') . ' →', array('plugin' => null, 'controller' => 'leagues', 'action' => 'view', 'server' => $serverId, $nr), array('class' => 'cmd-more')); ?>
					</div>
					<table class="cmd-table">
						<thead>
							<tr><th>#</th><th><?php echo __('Player'); ?></th><th class="cmd-hide-s"><?php echo __('K/D'); ?></th><th class="cmd-num"><?php echo __('Skill'); ?></th></tr>
						</thead>
						<tbody>
							<?php $n = 1; foreach ($rows as $p): ?>
								<tr>
									<td class="pos-cell"><?php echo $this->XlrFunctions->posChip($n++); ?></td>
									<td><?php echo $this->XlrFunctions->playerLink($p[1], $playerUrl($p[15]), 20); ?></td>
									<td class="cmd-hide-s cmd-muted"><?php echo $this->Number->precision((float)$p[3], 2); ?></td>
									<td class="cmd-num"><b><?php echo $this->Number->format($p[2], $fmt); ?></b></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</section>
			<?php endforeach;
		endif; ?>
	</div>

	<!-- Side -->
	<div class="cmd-side">
		<?php if (!empty($topWeapons) && $weaponTotal > 0):
			$max = max($topWeapons); ?>
			<section class="cmd-card">
				<div class="cmd-ct"><i class="icon-screenshot"></i> <?php echo __('Top weapons'); ?>
					<?php echo $this->Html->link(__('all') . ' →', array('plugin' => null, 'controller' => 'weapon_stats', 'action' => 'index', 'server' => $serverId), array('class' => 'cmd-more')); ?>
				</div>
				<?php foreach ($topWeapons as $name => $kills): ?>
					<div class="cmd-bar-row">
						<span class="cmd-bar-name"><?php echo h($this->XlrFunctions->getWeaponName($name)); ?><small><?php echo $this->Number->format($kills, $fmt); ?> <?php echo __('kills'); ?></small></span>
						<span class="cmd-bar"><i style="width: <?php echo $max > 0 ? round($kills / $max * 100, 1) : 0; ?>%"></i></span>
						<b><?php echo $this->Number->precision($kills / $weaponTotal * 100, 0); ?>%</b>
					</div>
				<?php endforeach; ?>
			</section>
		<?php endif; ?>
		<?php echo $this->element('lastseen_shortlist', array('leagueID' => 0, 'limit' => 5)); ?>
		<?php if (Configure::read('options.showMIA') && Configure::read('options.max_days') > 0) {
			echo $this->element('mia_shortlist', array('leagueID' => 0, 'random' => true, 'limit' => 5));
		} ?>
	</div>

	<!-- Awards -->
	<section class="cmd-card cmd-awards">
		<div class="cmd-ct"><i class="icon-trophy"></i> <?php echo __('Awards'); ?>
			<?php echo $this->Html->link(__('all awards') . ' →', array('plugin' => null, 'admin' => false, 'controller' => 'pages', 'action' => 'display', 'server' => $serverId, 'awards'), array('class' => 'cmd-more')); ?>
		</div>
		<?php echo $this->element('league_awards', array('leaguenr' => 0)); ?>
	</section>
</div>
