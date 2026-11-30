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

$this->set('title_for_layout', __('Request Password Change • XLRstats'));
?>

<div class="auth-card">
	<div class="auth-brand"><?php echo $this->element('Dashboard.brand', array('size' => 'large')); ?></div>
	<h1 class="auth-title"><?php echo __('Forgot your password?'); ?></h1>
	<p class="auth-subtitle"><?php echo __('Enter the e-mail address of your account and we send you a link to choose a new password.'); ?></p>
	<?php
	echo $this->Form->create($model, array(
		'url' => array('plugin' => 'dashboard', 'controller' => 'app_users', 'admin' => false, 'action' => 'reset_password'),
		'class' => 'auth-form',
	));
	echo $this->Form->input('email', array(
		'label' => __('E-mail'),
		'type' => 'email',
		'placeholder' => 'you@example.com',
		'autocomplete' => 'email',
		'autofocus' => true,
	));
	echo $this->element('Dashboard.turnstile', array('form' => 'reset'));
	echo $this->Form->submit(__('Send the link'), array('class' => 'btn auth-submit', 'div' => false));
	echo $this->Form->end();
	?>
	<div class="auth-switch"><?php echo __('Remembered it?'); ?> <?php echo $this->Html->link(__('Sign in'), '/login'); ?></div>
</div>
<div class="auth-back"><?php echo $this->Html->link('&larr; ' . __('Back to the stats'), '/', array('escape' => false)); ?></div>
