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

$this->set('title_for_layout', __('Login • XLRstats'));
?>

<div class="auth-card">
	<div class="auth-brand"><?php echo $this->element('Dashboard.brand', array('size' => 'large')); ?></div>
	<h1 class="auth-title"><?php echo __('Welcome back'); ?></h1>
	<p class="auth-subtitle"><?php echo __('Sign in to follow your stats, ranks and awards.'); ?></p>
	<?php
	echo $this->Form->create($model, array(
		'url' => array('plugin' => 'dashboard', 'controller' => 'app_users', 'action' => 'login'),
		'id' => 'login-form',
		'class' => 'auth-form',
	));
	echo $this->Form->input('email', array(
		'label' => __('E-mail'),
		'type' => 'email',
		'placeholder' => 'you@example.com',
		'autocomplete' => 'email',
		'autofocus' => true,
	));
	echo $this->Form->input('password', array(
		'label' => __('Password'),
		'placeholder' => '••••••••',
		'autocomplete' => 'current-password',
		'after' => '<div class="auth-forgot">' . $this->Html->link(__('Forgot password?'), array('action' => 'reset_password')) . '</div>',
	));
	echo $this->Form->hidden('AppUser.return_to', array('value' => $return_to));
	echo $this->element('Dashboard.turnstile', array('form' => 'login'));
	echo $this->Form->submit(__('Sign in'), array('class' => 'btn auth-submit', 'div' => false));
	echo $this->Form->end();
	?>
	<?php if (!isset($allowRegistration) || $allowRegistration): ?>
	<div class="auth-switch"><?php echo __('No account yet?'); ?> <?php echo $this->Html->link(__('Create one'), '/register'); ?></div>
	<?php endif; ?>
</div>
<div class="auth-back"><?php echo $this->Html->link('&larr; ' . __('Back to the stats'), '/', array('escape' => false)); ?></div>
