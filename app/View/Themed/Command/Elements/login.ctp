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

?>
<!-- Login Box -->

<div class="login-block pull-right">
	<?php if (!empty($user)): ?>
	<div class="btn-group login-block pull-right">
		<button class="btn btn-link dropdown-toggle" data-toggle="dropdown">
			<?php
			// profile picture (uploaded or Gravatar)
			echo $this->XlrFunctions->avatar($user['AppUser']['id'], $user['AppUser']['email'], 20, array('class' => 'menu-avatar'));
			?>
			<span class="cmd-who"><b><?php echo h($user['AppUser']['username']); ?></b><small><?php echo h($user['Group']['name']); ?></small></span>
			<span class="caret"></span>
		</button>

		<ul class="dropdown-menu">
			<li>
				<?php
				// only admins: regular users are members of a server group too, but have no dashboard access
				$isDashboardUser = $user['Group']['name'] == 'Super Admin'
					|| ($isAuthorized && in_array($user['Group']['name'], (array)Configure::read('globals.advanced.serverGroupAdmins'), true));
				if ($isDashboardUser): ?>
					<a href="<?php echo $this->request->base . '/dashboard' ?>">Dashboard</a>
				<?php endif; ?>
				<a href="<?php echo $this->request->base . '/users/edit' ?>">Profile</a>
				<a href="<?php echo $this->request->base . '/logout' ?>">Logout</a>

			</li>
			<li class="divider"></li>
			<li class="dropdown-submenu pull-left">
				<a href="#">My Soldiers</a>
				<ul class="dropdown-menu">
				<?php
					$mySoldiers = $this->requestAction('user_soldiers/listing/' . $user['AppUser']['id']);
					if (empty($mySoldiers)) {
						echo '<li class="nav-header">' . __('You have no Identified Soldiers') . '</li>';
					} else {
						echo '<li class="nav-header">' . __('Identified Soldiers') . '</li>';
						foreach ($mySoldiers as $soldier) {
							$gameIcon = $this->Html->image('ico/icon_' . $soldier['Server']['gamename'] . '.gif');
							echo '<li>';
							echo $this->Html->link($gameIcon . ' ' . h($soldier['Server']['servername']), array(
								'plugin' => null,
								'controller' => 'player_stats',
								'action' => 'view',
								$soldier['UserSoldier']['playerstats_id'],
								'server' => $soldier['UserSoldier']['server_id']), array(
									'escape' => false
								)
							);
							echo '</li>';
						}
					}
				?>
				</ul>
			</li>
		</ul>

	</div>
	<?php else: ?>
	<div class="auth-buttons">
		<a class="btn-auth btn-auth-ghost" href="<?php echo $this->request->base . '/login'; ?>"><i class="icon-signin"></i> <?php echo __('Login'); ?></a>
		<a class="btn-auth btn-auth-primary" href="<?php echo $this->request->base . '/register'; ?>"><i class="icon-user"></i> <?php echo __('Register'); ?></a>
	</div>
	<?php endif; ?>
</div>

<!-- /Login Box Ends -->