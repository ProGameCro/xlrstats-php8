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
 * @package       app.Plugin.Dashboard.View.AppUsers
 * @since         XLRstats v3.0
 */

$this->set('title_for_layout', __('Change Your Password • XLRstats'));
?>

<div class="auth-card">
	<div class="auth-brand"><?php echo $this->element('Dashboard.brand', array('size' => 'large')); ?></div>
	<h1 class="auth-title"><?php echo __('Change your password'); ?></h1>
	<p class="auth-subtitle"><?php echo __('For your security, enter your current password first.'); ?></p>
	<?php
	echo $this->Form->create($model, array(
		'url' => array('plugin' => 'dashboard', 'controller' => 'app_users', 'action' => 'change_password'),
		'class' => 'auth-form',
	));
	echo $this->Form->input('old_password', array(
		'label' => __('Current password'),
		'type' => 'password',
		'autocomplete' => 'current-password',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->input('new_password', array(
		'label' => __('New password'),
		'type' => 'password',
		'autocomplete' => 'new-password',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->input('confirm_password', array(
		'label' => __('Confirm new password'),
		'type' => 'password',
		'autocomplete' => 'new-password',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->submit(__('Change password'), array('class' => 'btn auth-submit', 'div' => false));
	echo $this->Form->end();
	?>
	<div class="auth-switch"><?php echo $this->Html->link(__('Back to my profile'), array('action' => 'edit')); ?></div>
</div>
