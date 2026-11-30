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

$this->set('title_for_layout', __('Register • XLRstats'));
?>

<div class="auth-card">
	<div class="auth-brand"><?php echo $this->element('Dashboard.brand', array('size' => 'large')); ?></div>
	<h1 class="auth-title"><?php echo __('Create your account'); ?></h1>
	<p class="auth-subtitle"><?php echo __('Claim your soldier, get a profile and see where you rank.'); ?></p>
	<?php
	echo $this->Form->create($model, array(
		'url' => array('plugin' => 'dashboard', 'controller' => 'app_users', 'action' => 'add'),
		'class' => 'auth-form',
	));
	echo $this->Form->input('username', array(
		'label' => __('Username'),
		'placeholder' => __('Your name on the site'),
		'autocomplete' => 'username',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->input('email', array(
		'label' => __('E-mail'),
		'type' => 'email',
		'placeholder' => 'you@example.com',
		'autocomplete' => 'email',
		'after' => '<div class="auth-hint">' . __('You log in with it; we send a confirmation link.') . '</div>',
		'error' => array(
			'isValid' => __('Must be a valid email address'),
			'isUnique' => __('An account with that email already exists'),
			'attributes' => array('class' => 'auth-error'),
		),
	));
	echo $this->Form->input('password', array(
		'label' => __('Password'),
		'type' => 'password',
		'placeholder' => __('At least 6 characters'),
		'autocomplete' => 'new-password',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->Form->input('temppassword', array(
		'label' => __('Confirm password'),
		'type' => 'password',
		'placeholder' => __('Type it again'),
		'autocomplete' => 'new-password',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	$tosLink = $this->Html->link(__('Terms of Service'), array(
		'plugin' => null,
		'controller' => 'pages',
		'action' => 'tos',
		'server' => Configure::read('server_id'),
	), array('target' => '_blank'));
	echo $this->Form->input('tos', array(
		'label' => __('I have read and agree to the %s', $tosLink),
		'div' => 'input checkbox auth-check',
		'error' => array('attributes' => array('class' => 'auth-error')),
	));
	echo $this->element('Dashboard.turnstile', array('form' => 'register'));
	echo $this->Form->submit(__('Create account'), array('class' => 'btn auth-submit', 'div' => false));
	echo $this->Form->end();
	?>
	<div class="auth-switch"><?php echo __('Already registered?'); ?> <?php echo $this->Html->link(__('Sign in'), '/login'); ?></div>
</div>
<div class="auth-back"><?php echo $this->Html->link('&larr; ' . __('Back to the stats'), '/', array('escape' => false)); ?></div>
