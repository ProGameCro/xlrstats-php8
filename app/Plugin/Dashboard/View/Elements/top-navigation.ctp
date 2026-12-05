<?php
/**
 * XLRstats : Real Time Player Stats (http://www.xlrstats.com)
 * (CC) BY-NC-SA 2005-2013, Mark Weirath, Özgür Uysal
 *
 * Licensed under the Creative Commons BY-NC-SA 3.0 License
 * Redistributions of files must retain the above copyright notice.
 *
 * Dashboard top bar: menu button (phones), logo, page title, visit site, user menu.
 *
 * @link          http://www.xlrstats.com
 * @license       Creative Commons BY-NC-SA 3.0 License (http://creativecommons.org/licenses/by-nc-sa/3.0/)
 * @package       app.Plugin.Dashboard.View.Elements
 * @since         XLRstats v3.0
 */
$pageTitle = trim((string)current(explode('•', (string)$title_for_layout)));
?>
<header class="dash-topbar">
	<button type="button" class="dash-menu-btn" data-toggle="collapse" data-target="#dash-sidebar" aria-label="<?php echo __('Menu'); ?>">
		<span></span><span></span><span></span>
	</button>

	<div class="dash-brand">
		<?php echo $this->element('Dashboard.brand', array('size' => 'small')); ?>
	</div>

	<div class="dash-crumbs">
		<span class="dash-crumb-root"><?php echo __('Dashboard'); ?></span>
		<?php if ($pageTitle !== '' && $pageTitle !== 'XLRstats'): ?>
			<i class="icon-angle-right"></i>
			<span class="dash-crumb-page"><?php echo h($pageTitle); ?></span>
		<?php endif; ?>
	</div>

	<div class="dash-top-actions">
		<?php echo $this->Html->link('<i class="icon-external-link"></i><span>' . __('Visit site') . '</span>',
			array('plugin' => null, 'admin' => false, 'controller' => 'pages', 'action' => 'display', 'home'),
			array('class' => 'dash-top-link', 'escape' => false)); ?>

		<div class="dropdown dash-user">
			<a href="#" class="dropdown-toggle dash-user-btn" data-toggle="dropdown">
				<?php echo $this->XlrFunctions->avatar($user['AppUser']['id'], $user['AppUser']['email'], 64, array('class' => 'dash-user-ava')); ?>
				<span class="dash-user-text">
					<strong><?php echo h($user['AppUser']['username']); ?></strong>
					<small><?php echo h($user['Group']['name']); ?></small>
				</span>
				<i class="icon-angle-down"></i>
			</a>
			<ul class="dropdown-menu pull-right">
				<li><?php echo $this->Html->link('<i class="icon-user"></i> ' . __('My profile'), array('plugin' => 'dashboard', 'admin' => false, 'controller' => 'app_users', 'action' => 'edit'), array('escape' => false)); ?></li>
				<li><?php echo $this->Html->link('<i class="icon-key"></i> ' . __('Change password'), array('plugin' => 'dashboard', 'admin' => false, 'controller' => 'app_users', 'action' => 'change_password'), array('escape' => false)); ?></li>
				<li class="divider"></li>
				<li><a href="<?php echo $this->request->base . '/logout'; ?>"><i class="icon-off"></i> <?php echo __('Logout'); ?></a></li>
			</ul>
		</div>
	</div>
</header>
