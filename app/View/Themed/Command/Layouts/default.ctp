<?php
/**
 * XLRstats : Real Time Player Stats (http://www.xlrstats.com)
 * (CC) BY-NC-SA 2005-2013, Mark Weirath, Özgür Uysal
 *
 * Licensed under the Creative Commons BY-NC-SA 3.0 License
 * Redistributions of files must retain the above copyright notice.
 *
 * "Command" theme layout: icon rail on the left (desktop), top bar with the server, search
 * and account, and a bottom tab bar on phones and tablets.
 *
 * @link          http://www.xlrstats.com
 * @license       Creative Commons BY-NC-SA 3.0 License (http://creativecommons.org/licenses/by-nc-sa/3.0/)
 * @package       app.View.Themed.Command.Layouts
 */

$serverId = Configure::read('server_id');
$gameName = Configure::read('servers.' . $serverId . '.gamename');

// live server status for the top bar (cached briefly: it is shown on every page)
$cmdServer = Cache::read('cmd_server_' . $serverId, '1min');
if (!is_array($cmdServer)) {
	$cmdServer = array();
	try {
		$cmdServer = (array)$this->requestAction('server_info');
	} catch (Exception $e) {
		$cmdServer = array();
	}
	Cache::write('cmd_server_' . $serverId, $cmdServer, '1min');
}
$cmdServerName = $this->XlrFunctions->stripColors($this->requestAction('app/getservername/' . $serverId));
$cmdOnline = isset($cmdServer['OnlinePlayers']) ? $cmdServer['OnlinePlayers'] : '-';
$cmdMax = isset($cmdServer['sv_maxclients']) ? $cmdServer['sv_maxclients'] : '-';
$cmdIp = isset($cmdServer['Ip']) ? $cmdServer['Ip'] : '0.0.0.0';
$cmdPort = isset($cmdServer['Port']) ? $cmdServer['Port'] : '';
$cmdMap = isset($cmdServer['Map']) ? $this->XlrFunctions->getMapName($cmdServer['Map']) : '';

// direct join link (same rules as the Connect button of the server_info element)
$connectAddress = $cmdIp . ':' . $cmdPort;
$connectTemplates = array('cod4' => 'cod4://{address}');
$connectTemplate = Configure::read('App.connectUrl') !== null
	? (string)Configure::read('App.connectUrl')
	: (isset($connectTemplates[$gameName]) ? $connectTemplates[$gameName] : '');
$linkAddress = preg_replace('/[^a-z0-9.\-:]/i', '', $connectAddress);
$connectUrl = $connectTemplate !== '' ? str_replace('{address}', $linkAddress, $connectTemplate) : '#';
$directJoin = $connectTemplate !== '' && preg_match('/^[a-z][a-z0-9+.\-]*:/i', $connectUrl) && !preg_match('/^(javascript|data|vbscript):/i', $connectUrl);
if (!$directJoin) {
	$connectUrl = '#';
}

$isDashboard = $this->request->plugin == 'dashboard';
$isDashboardUser = !empty($user) && ($user['Group']['name'] == 'Super Admin'
	|| (!empty($isAuthorized) && in_array($user['Group']['name'], (array)Configure::read('globals.advanced.serverGroupAdmins'), true)));

// navigation entries: label, icon, url, active
$nav = array(
	array(__('Overview'), 'icon-dashboard', array('plugin' => null, 'admin' => false, 'controller' => 'pages', 'action' => 'display', 'server' => $serverId, 'home'), $this->name == 'Pages'),
	array(__('Leagues'), 'icon-trophy', 'leagues', $this->name == 'Leagues'),
	array(__('Weapons'), 'icon-screenshot', array('plugin' => null, 'admin' => false, 'controller' => 'weapon_stats', 'action' => 'index', 'server' => $serverId), $this->name == 'WeaponStats'),
	array(__('Maps'), 'icon-map-marker', array('plugin' => null, 'admin' => false, 'controller' => 'map_stats', 'action' => 'index', 'server' => $serverId), $this->name == 'MapStats'),
	array(__('Online'), 'icon-group', array('plugin' => null, 'admin' => false, 'controller' => 'server_players', 'action' => 'index', 'server' => $serverId), $this->name == 'ServerPlayers'),
);
if (Configure::read('options.show_banlist')) {
	$nav[] = array(Configure::read('options.show_bans_only') ? __('Banlist') : __('Penalties'), 'icon-legal', array('plugin' => null, 'admin' => false, 'controller' => 'penalties', 'action' => 'index', 'server' => $serverId), $this->name == 'Penalties');
}
if (Configure::read('globals.feed')) {
	$nav[] = array(__('News'), 'icon-rss', array('plugin' => null, 'admin' => false, 'controller' => 'feeds', 'action' => 'index', 'server' => $serverId), $this->name == 'Feeds');
}
$leagueMenu = $this->element('menu_leagues');
$logoText = (string)Configure::read('App.logoText');
?>
<!DOCTYPE html>
<html class="no-js">
	<head>
		<?php echo $this->Html->charset(); ?>
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="theme-color" content="#07090d">
		<title><?php echo h($title_for_layout); ?></title>
		<?php
		echo $this->element('favicon', array('fallback' => 'icon'));
		echo $this->Html->css('xlrstats.generic');
		echo $this->Html->css('xlrstats.responsive');
		echo $this->fetch('meta');
		echo $this->fetch('css');

		echo $this->Html->script('jquery-3.7.1.min');
		echo $this->Html->script('jquery-migrate-3.4.1.min');
		echo $this->Html->script('jquery.dataTables.min');
		echo $this->Html->script('paging');
		echo $this->Html->script('bootstrap.min');
		echo $this->Html->script('touch-tooltips');
		if (Configure::read('options.must_accept_cookies')) {
			echo $this->Html->script('jquery.cookie.js');
			echo $this->Html->script('jquery.cookiecuttr.js');
		}
		echo $this->fetch('script');
		echo $this->Html->script('highcharts-theme');
		?>
		<script type='text/javascript'>
			$(document).ready(function() {
				// wide tables scroll inside their own box on small screens
				var wrapTables = function () {
					$('table.table').not('.table-responsive-wrap table.table, .dataTables_wrapper table.table, .cmd-noscroll table.table').wrap('<div class="table-responsive-wrap"></div>');
				};
				wrapTables();
				$(document).on('ajaxComplete', wrapTables);
				$('[rel=tooltip]').tooltip();
				$('[rel=popover]').popover();
				$('.cmd-rail [data-label]').tooltip({placement: 'right', container: 'body', title: function () { return $(this).attr('data-label'); }});

				// "Connect": the link joins the server (cod4://ip:port) and "/connect ip:port" is copied too
				$(document).on('click', '.server-connect', function (e) {
					var $btn = $(this), text = $btn.attr('data-connect'), direct = $btn.attr('data-direct') === '1';
					if (!direct) {
						e.preventDefault();
					}
					var done = function () {
						var label = $btn.find('.server-connect-label'), old = label.text();
						label.text(direct ? 'Joining...' : 'Copied!');
						setTimeout(function () { label.text(old); }, 3000);
					};
					if (navigator.clipboard && window.isSecureContext) {
						navigator.clipboard.writeText(text).then(done, function () { if (!direct) { window.prompt('Copy:', text); } });
					} else if (direct) {
						done();
					} else {
						window.prompt('Copy:', text);
					}
				});

				// Ctrl+K / "/" focuses the player search
				$(document).on('keydown', function (e) {
					var tag = (e.target.tagName || '').toLowerCase();
					if (((e.ctrlKey || e.metaKey) && e.key === 'k') || (e.key === '/' && tag !== 'input' && tag !== 'textarea')) {
						e.preventDefault();
						$('.cmd-search input').first().focus();
					}
				});
			});
		</script>
	</head>

	<body class="cmd<?php echo $this->XlrFunctions->isHome() ? ' cmd-home' : ''; ?>">
		<?php
		if (Configure::read('options.must_accept_cookies') == true) {
			$cookiePolicyLink = $this->Html->link('read our cookie policy here', array('plugin' => null, 'controller' => 'pages', 'action' => 'display', 'server' => $serverId, 'cookiepolicy'));
			echo $this->Html->scriptBlock("
				$(document).ready(function () {
					$.cookieCuttr({
						cookieAnalytics: false,
						cookieDeclineButton: true,
						cookieCutter: true,
						cookieDisable: '.uses-cookie',
						cookieMessage: 'We use cookies to make this website work and to track visits. You can {{cookiePolicyLink}}. ',
						cookiePolicyLink: '$cookiePolicyLink'
					});
				});
			");
		}
		echo $this->element('google-analytics');
		?>

		<!-- Rail (desktop) -->
		<aside class="cmd-rail">
			<?php
			echo $this->Html->link('<span>' . h($logoText !== '' ? mb_substr($logoText, 0, 1) : 'X') . '</span>', '/', array(
				'class' => 'cmd-logo', 'escape' => false, 'title' => $logoText !== '' ? $logoText : 'XLRstats',
			));
			?>
			<nav class="cmd-rail-nav">
				<?php foreach ($nav as $item):
					if ($item[2] === 'leagues'): ?>
						<div class="dropdown cmd-rail-drop">
							<a href="#" class="cmd-ri dropdown-toggle<?php echo $item[3] ? ' on' : ''; ?>" data-toggle="dropdown" data-label="<?php echo h($item[0]); ?>"><i class="<?php echo $item[1]; ?>"></i></a>
							<ul class="dropdown-menu"><?php echo $leagueMenu; ?></ul>
						</div>
					<?php else:
						echo $this->Html->link('<i class="' . $item[1] . '"></i>', $item[2], array(
							'class' => 'cmd-ri' . ($item[3] ? ' on' : ''), 'escape' => false, 'data-label' => $item[0], 'aria-label' => $item[0],
						));
					endif;
				endforeach; ?>
			</nav>
			<div class="cmd-rail-foot">
				<?php if (Configure::read('options.homelink')): ?>
					<a class="cmd-ri" href="<?php echo h(Configure::read('options.homelink')); ?>" data-label="<?php echo h(__('Home')); ?>" aria-label="<?php echo h(__('Home')); ?>"><i class="icon-home"></i></a>
				<?php endif; ?>
				<?php if ($isDashboardUser): ?>
					<a class="cmd-ri<?php echo $isDashboard ? ' on' : ''; ?>" href="<?php echo $this->request->base . '/dashboard'; ?>" data-label="Dashboard" aria-label="Dashboard"><i class="icon-cogs"></i></a>
				<?php endif; ?>
			</div>
		</aside>

		<div class="cmd-main">
			<!-- Top bar -->
			<header class="cmd-top">
				<?php echo $this->Html->link('<span class="cmd-logo cmd-logo-sm"><span>' . h($logoText !== '' ? mb_substr($logoText, 0, 1) : 'X') . '</span></span>', '/', array('class' => 'cmd-top-logo', 'escape' => false)); ?>
				<div class="cmd-server dropdown">
					<a href="#" class="cmd-server-chip<?php echo count((array)Configure::read('servers')) > 1 && !$isDashboard ? ' dropdown-toggle' : ''; ?>"<?php echo count((array)Configure::read('servers')) > 1 && !$isDashboard ? ' data-toggle="dropdown"' : ''; ?>>
						<span class="cmd-live<?php echo (is_numeric($cmdOnline) && $cmdOnline > 0) ? ' is-on' : ''; ?>"></span>
						<span class="cmd-server-text">
							<b><?php echo h($cmdServerName); ?></b>
							<small><?php echo h($cmdOnline . '/' . $cmdMax); ?> <?php echo __('online'); ?><?php echo $cmdMap !== '' && $cmdMap !== 'Not Available' ? ' · ' . h($cmdMap) : ''; ?></small>
						</span>
						<?php if (count((array)Configure::read('servers')) > 1 && !$isDashboard): ?><i class="icon-angle-down"></i><?php endif; ?>
					</a>
					<?php if (count((array)Configure::read('servers')) > 1 && !$isDashboard): ?>
						<ul class="dropdown-menu uses-cookie"><?php echo $this->element('menu_servers'); ?></ul>
					<?php endif; ?>
				</div>

				<?php
				echo $this->Form->create('PlayerStat', array('url' => '/' . $serverId . '/player_stats/search', 'class' => 'cmd-search'));
				echo '<i class="icon-search"></i>';
				echo $this->Form->input('q', array('label' => false, 'div' => false, 'placeholder' => __('Search player...'), 'autocomplete' => 'off', 'aria-label' => __('Search player')));
				echo '<span class="cmd-kbd">Ctrl K</span>';
				echo $this->Form->end();
				?>

				<?php if ($cmdIp != '0.0.0.0'): ?>
					<a class="cmd-btn cmd-btn-pri server-connect" href="<?php echo h($connectUrl); ?>" data-direct="<?php echo $directJoin ? '1' : '0'; ?>" data-connect="<?php echo h('/connect ' . $connectAddress); ?>" title="<?php echo h(__('Join %s', $connectAddress)); ?>">
						<i class="icon-play"></i> <span class="server-connect-label"><?php echo __('Connect'); ?></span>
					</a>
				<?php endif; ?>

				<div class="cmd-account"><?php echo $this->element('login'); ?></div>
			</header>

			<div class="container boxed cmd-page">
				<?php
				echo $this->TwitterBootstrap->flashes(array('closable' => true));
				echo $this->Session->flash('auth', array('params' => array('class' => 'alert alert-error')));
				echo $this->fetch('content');
				?>
			</div>

			<footer class="cmd-foot">
				&copy; 2005-<?php echo max(2027, (int)date('Y')); ?>
				<?php echo $this->Html->link('XLRstats', 'http://www.xlrstats.com', array('target' => '_blank', 'rel' => 'noopener')); ?>
				&middot; <a rel="license noopener" href="http://creativecommons.org/licenses/by-nc-sa/3.0/" target="_blank">CC BY-NC-SA 3.0</a>
				&middot; <?php echo $this->Html->link(__('Terms'), array('plugin' => null, 'admin' => false, 'controller' => 'pages', 'action' => 'display', 'server' => $serverId, 'tos')); ?>
			</footer>
		</div>

		<!-- Tab bar (phones / tablets) -->
		<nav class="cmd-tabbar">
			<?php
			$tabs = array($nav[0], $nav[1], $nav[2], $nav[3], $nav[4]);
			foreach ($tabs as $item):
				if ($item[2] === 'leagues'): ?>
					<div class="dropup cmd-tab-drop">
						<a href="#" class="dropdown-toggle<?php echo $item[3] ? ' on' : ''; ?>" data-toggle="dropdown"><i class="<?php echo $item[1]; ?>"></i><span><?php echo h($item[0]); ?></span></a>
						<ul class="dropdown-menu"><?php echo $leagueMenu; ?></ul>
					</div>
				<?php else:
					echo $this->Html->link('<i class="' . $item[1] . '"></i><span>' . h($item[0]) . '</span>', $item[2], array(
						'class' => $item[3] ? 'on' : '', 'escape' => false,
					));
				endif;
			endforeach; ?>
		</nav>

		<?php echo $this->Js->writeBuffer(); ?>
	</body>
</html>
