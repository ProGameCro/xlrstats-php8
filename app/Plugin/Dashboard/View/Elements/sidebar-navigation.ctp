<?php
/**
 * XLRstats : Real Time Player Stats (http://www.xlrstats.com)
 * (CC) BY-NC-SA 2005-2013, Mark Weirath, Özgür Uysal
 *
 * Licensed under the Creative Commons BY-NC-SA 3.0 License
 * Redistributions of files must retain the above copyright notice.
 *
 * Dashboard side menu: all sections with icons, the current page highlighted.
 *
 * @link          http://www.xlrstats.com
 * @license       Creative Commons BY-NC-SA 3.0 License (http://creativecommons.org/licenses/by-nc-sa/3.0/)
 * @package       app.Plugin.Dashboard.View.Elements
 * @since         XLRstats v3.0
 */
$isSuperAdmin = isset($user['Group']['level']) && $user['Group']['level'] == 100;
$serverId = Configure::read('server_id');
$controller = $this->name;
$action = $this->request->params['action'];

$item = function ($label, $icon, $url, $active) {
	return '<li' . ($active ? ' class="active"' : '') . '>' . $this->Html->link(
		'<i class="' . $icon . '"></i><span>' . h($label) . '</span>',
		$url,
		array('escape' => false)
	) . '</li>';
};
$admin = function ($controllerName, $action = 'admin_index') {
	return array('plugin' => 'dashboard', 'admin' => true, 'controller' => $controllerName, 'action' => $action);
};
?>
<nav class="dash-nav">
	<div class="dash-nav-label"><?php echo __('Manage'); ?></div>
	<ul>
		<?php
		echo $item(__('Servers'), 'icon-hdd', $admin('servers'), $controller == 'Servers' && $action != 'admin_edit');
		echo $item(__('Users'), 'icon-group', $admin('users'), $controller == 'AppUsers');
		if ($isSuperAdmin) {
			echo $item(__('Server Groups'), 'icon-sitemap', $admin('server_groups'), $controller == 'ServerGroups');
		}
		?>
	</ul>

	<?php if ($isSuperAdmin): ?>
	<div class="dash-nav-label"><?php echo __('Settings'); ?></div>
	<ul>
		<?php
		echo $item(__('Options'), 'icon-cogs', $admin('options'), $controller == 'Options');
		echo $item(__('Mail'), 'icon-envelope', $admin('mail_settings'), $controller == 'MailSettings');
		echo $item(__('Anti-bot'), 'icon-shield', $admin('antibot_settings'), $controller == 'AntibotSettings');
		echo $item(__('Maintenance'), 'icon-wrench', $admin('maintenance'), $controller == 'Maintenance');
		?>
	</ul>
	<?php endif; ?>

	<?php if ($serverId): ?>
	<div class="dash-nav-label"><?php echo __('Current server'); ?></div>
	<ul>
		<?php
		echo $item(__('Server Home'), 'icon-dashboard', array('plugin' => 'dashboard', 'admin' => false, 'controller' => 'home', 'action' => 'index', 'server' => $serverId), $controller == 'Home');
		echo $item(__('Server Settings'), 'icon-tasks', array('plugin' => 'dashboard', 'admin' => false, 'controller' => 'servers', 'action' => 'edit', 'server' => $serverId, $serverId), $controller == 'Servers' && $action == 'admin_edit');
		echo $item(__('Server Options'), 'icon-list-alt', array('plugin' => 'dashboard', 'admin' => false, 'controller' => 'server_options', 'action' => 'index', 'server' => $serverId), $controller == 'ServerOptions');
		echo $item(__('Player Soldiers'), 'icon-user', array('plugin' => 'dashboard', 'admin' => false, 'controller' => 'player_soldiers', 'action' => 'index', 'server' => $serverId), $controller == 'PlayerSoldiers');
		?>
	</ul>
	<?php endif; ?>
</nav>

<div class="dash-nav-foot">
	<?php echo $this->Html->link('<i class="icon-external-link"></i><span>' . __('Visit site') . '</span>',
		array('plugin' => null, 'admin' => false, 'controller' => 'pages', 'action' => 'display', 'home'),
		array('escape' => false)); ?>
	<a href="<?php echo $this->request->base . '/logout'; ?>" class="dash-logout"><i class="icon-off"></i><span><?php echo __('Logout'); ?></span></a>
</div>
