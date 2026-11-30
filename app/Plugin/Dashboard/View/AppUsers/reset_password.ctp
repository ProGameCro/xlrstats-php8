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

$this->set('title_for_layout', __('Reset Your Password • XLRstats'));
?>

<div class="auth-card">
	<div class="auth-brand"><?php echo $this->element('Dashboard.brand', array('size' => 'large')); ?></div>
	<h1 class="auth-title"><?php echo __('Choose a new password'); ?></h1>
	<p class="auth-subtitle"><?php echo __('Almost done: enter your new password twice.'); ?></p>
	<?php
	echo $this->Form->create($model, array(
		'url' => array('plugin' => 'dashboard', 'controller' => 'app_users', 'action' => 'reset_password', $token),
		'class' => 'auth-form',
	));
	echo $this->Form->input('new_password', array(
		'label' => __('New password'),
		'type' => 'password',
		'autocomplete' => 'new-password',
		'autofocus' => true,
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->input('confirm_password', array(
		'label' => __('Confirm password'),
		'type' => 'password',
		'autocomplete' => 'new-password',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->submit(__('Save new password'), array('class' => 'btn auth-submit', 'div' => false));
	echo $this->Form->end();
	?>
</div>
<div class="auth-back"><?php echo $this->Html->link('&larr; ' . __('Back to the stats'), '/', array('escape' => false)); ?></div>
