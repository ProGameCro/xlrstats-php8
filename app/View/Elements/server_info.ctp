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

/**
 * Set default values for the variables '$serverNameBig' and 'serverStats' that
 * we can pass into this element when calling it.
 */

$elementVars = array (
	'serverNameBig' => true,
	'serverNameCompact' => false,
	'serverStats' => true,
);

foreach ($elementVars as $key => $value) {
	if (!isset($$key)) {
		$$key = $value;
	}
}

$serverID = Configure::read('server_id');
$gameName = Configure::read('servers.' . $serverID . '.gamename');

//Request server data only if we want to display server name with slogan and real time server statistics
if ($serverNameBig || $serverStats) {
	$serverInfo = $this->requestAction('server_info');
}

$gameServerName = $this->requestAction('app/getservername/' . $serverID);

//pr($serverInfo);


$playerNames = $this->requestAction('server_players');
?>

<!-- Server Info -->
<div class="row server-info">

	<?php if ($serverNameBig): ?>
	<!-- Server Name -->
	<div class="span12">
		<div class="stretch">

			<div class="server-name">

				<div class="span12">

					<div class="pull-left server-info-game-icon">
						<?php
						echo $this->Html->image('ico/icon_' . $gameName . '_64x64.png', array(
						'class' => 'game-icon img-polaroid',
						'rel' => 'tooltip',
						'data-original-title' => Configure::read('gameName') ? Configure::read('gameName') : $gameName,
					));?>
					</div>

					<?php if ($serverInfo['Ip'] != '0.0.0.0') { ?>
					<div class="pull-right server-info-buttons">
						<span class="btn-group">
							<?php
							$buttonContent = '<i class="icon-group"></i> <i class="icon-globe"></i> ';
							echo $this->Html->link($buttonContent, array(
									'plugin' => null,
									'controller' => 'server_players',
									'action' => 'index',
									'server' => Configure::read('server_id')
								), array(
									'rel' => 'tooltip',
									'data-original-title' => __('Online Players & World Map'),
									'escape' => false,
									'class' => 'btn'
								))
							?>
						</span>
						<?php
						$connectAddress = $serverInfo['Ip'] . ':' . $serverInfo['Port'];
						// Direct join link for the game (opens the game when a handler for the link is installed),
						// {address} = ip:port. Change it with Configure::write('App.connectUrl', '...') in security.php.
						$connectTemplates = array('cod4' => 'cod4://{address}');
						$connectTemplate = Configure::read('App.connectUrl') !== null
							? (string)Configure::read('App.connectUrl')
							: (isset($connectTemplates[$gameName]) ? $connectTemplates[$gameName] : '');
						// only host name / IP characters and the port (the address comes from the game server status)
						$linkAddress = preg_replace('/[^a-z0-9.\-:]/i', '', $connectAddress);
						$connectUrl = $connectTemplate !== '' ? str_replace('{address}', $linkAddress, $connectTemplate) : '#';
						$directJoin = $connectTemplate !== '' && preg_match('/^[a-z][a-z0-9+.\-]*:/i', $connectUrl) && !preg_match('/^(javascript|data|vbscript):/i', $connectUrl);
						if (!$directJoin) {
							$connectUrl = '#';
						}
						$connectTitle = $directJoin
							? __('Join %s. The /connect command is copied too: paste it in the console (~) if the game does not start.', $connectAddress)
							: __('Copy "/connect %s" and paste it in the game console', $connectAddress);
						?>
						<span class="btn-group">
							<a class="btn btn-warning server-connect" href="<?php echo h($connectUrl) ?>" data-direct="<?php echo $directJoin ? '1' : '0' ?>" data-connect="<?php echo h('/connect ' . $connectAddress) ?>"
							   rel="tooltip" data-original-title="<?php echo h($connectTitle) ?>">
								<?php echo $this->Html->image('ico/icon_' . $gameName . '_64x64.png', array('alt' => '', 'class' => 'server-connect-icon')) ?>
								<span class="server-connect-label"><?php echo __('Connect') ?></span>
							</a>
						</span>
						<?php echo $this->element('donate_button') ?>
					</div>
					<?php } ?>

					<h1><?php echo h($this->XlrFunctions->stripColors($gameServerName)); ?></h1>
					<div class="slogan">
						<?php echo h($this->Text->truncate($this->XlrFunctions->stripColors($serverInfo['serverDescription']),
							100,
							array(
								'ending' => '...',
								'exact'		=> true,
							)
						)); ?>
					</div>

				</div>

			</div>

		</div>
	</div>
	<!-- /Server Name Ends -->
	<?php endif; ?>

	<?php if ($serverNameCompact): ?>
	<!-- Server Name Compact -->
	<div class="span12">
		<div class="stretch">

			<div class="server-name-compact">
				<div class="span12">
					<h1>
						<span class="game-icon">
						<?php
						echo $this->Html->image('ico/icon_' . $gameName . '.gif', array(
							'class' => 'img-polaroid',
							'rel' => 'tooltip',
							'data-original-title' => Configure::read('gameName') ? Configure::read('gameName') : $gameName,
						));?>
						</span>
						<?php
						//Display league name in leagues pages before the server name
						$leagueName = null;
						$separator = null;
						if(isset($leagueValue[3])):
							$leagueName = $leagueValue[3] . '';
							$separator = ' • ';
						endif;
						echo h($leagueName) . $separator . h($this->XlrFunctions->stripColors($gameServerName));
						?>
						<span class="pull-right">
							<?php echo $this->element('donate_button') ?>
						</span>
					</h1>
				</div>
			</div>

		</div>
	</div>
	<!-- /Server Name Ends -->
	<?php endif; ?>

	<?php if ($serverStats): ?>
	<!-- Server Stats -->
	<div class="span3">
		<div class="server-info-box">
			<h5>SERVER IP</h5>
			<div class="server-info-value"><?php echo h($serverInfo['Ip']) ?>:<?php echo h($serverInfo['Port']) ?></div>
			<i class="icon-2x icon-globe"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>CURRENT MAP</h5>
			<div class="server-info-value"><?php if (!empty($serverInfo['current_map_id'])) {
					echo $this->Html->link($this->XlrFunctions->getMapName($serverInfo['Map']), array(
					'plugin' => null,
					'controller' => 'map_stats',
					'action' => 'view',
					'server' => Configure::read('server_id'),
					$serverInfo['current_map_id']
				));
				} else {
					echo h($this->XlrFunctions->getMapName($serverInfo['Map']));
				} ?></div>
			<i class="icon-2x icon-map-marker"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>PLAYERS</h5>
			<div class="server-info-value"><?php
				if ($serverInfo['OnlinePlayers'] > 0 ) {
					if ($serverInfo['OnlinePlayers'] >= $serverInfo['sv_maxclients']) {
						$badge = '<span class="live-count live-full"><b class="live-dot"></b>';
					} else {
						$badge = '<span class="live-count live-on"><b class="live-dot"></b>';
					}
					echo $this->Html->link($badge . h($serverInfo['OnlinePlayers']) . '</span>', array(
						'plugin' => null,
						'controller' => 'server_players',
						'action' => 'index',
						'server' => Configure::read('server_id'),
					), array(
						'rel' => 'popover',
						'data-original-title' => __('Online Players'),
						'data-content' => $this->XlrFunctions->listPlayers($playerNames),
						'data-html' => true,
						'data-placement' => 'left',
						'data-trigger' => 'hover',
						'escape' => false
					));
				} else {
					echo '<span class="live-count"><b class="live-dot"></b>' . h($serverInfo['OnlinePlayers']) . '</span>';
				}
			?> / <?php echo h($serverInfo['sv_maxclients']) ?></div>
			<i class="icon-2x icon-group"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>ROUND</h5>
			<div class="server-info-value"><?php echo h($serverInfo['Rounds']) ?></div>
			<i class="icon-2x icon-gamepad"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>TOTAL COMPETING PLAYERS</h5>
			<div class="server-info-value"><?php echo $this->Number->format($serverInfo['total_players'], array(
				'places' => 0,
				'before' => null,
				'thousands' => '.'
			)); ?></div>
			<i class="icon-2x icon-user"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>KILLED</h5>
			<div class="server-info-value"><?php echo $this->Number->format($serverInfo['total_kills'], array(
				'places' => 0,
				'before' => null,
				'thousands' => '.'
			)); ?></div>
			<i class="icon-2x icon-bullseye"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>FAVORITE WEAPON</h5>
			<div class="server-info-value"><?php if (!empty($serverInfo['favorite_weapon_id'])) {
					echo $this->Html->link($this->XlrFunctions->getWeaponName($serverInfo['favorite_weapon']), array(
					'plugin' => null,
					'controller' => 'weapon_stats',
					'action' => 'view',
					'server' => Configure::read('server_id'),
					$serverInfo['favorite_weapon_id']
				));
				} else {
					echo h($this->XlrFunctions->getWeaponName($serverInfo['favorite_weapon']));
				} ?></div>
			<i class="icon-2x icon-trophy"></i>
		</div>
	</div>
	<div class="span3">
		<div class="server-info-box">
			<h5>FAVORITE MAP</h5>
			<div class="server-info-value"><?php if (!empty($serverInfo['favorite_map_id'])) {
					echo $this->Html->link($this->XlrFunctions->getMapName($serverInfo['favorite_map']), array(
					'plugin' => null,
					'controller' => 'map_stats',
					'action' => 'view',
					'server' => Configure::read('server_id'),
					$serverInfo['favorite_map_id']
				));
				} else {
					echo h($this->XlrFunctions->getMapName($serverInfo['favorite_map']));
				} ?></div>
			<i class="icon-2x icon-trophy"></i>
		</div>
	</div>
	<!-- /Server Stats Ends -->
	<?php endif; ?>

</div>
<!-- /Server Info End-->
