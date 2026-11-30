<?php
/**
 * Password reset e-mail (HTML part)
 */
$url = Router::url(array('admin' => false, 'plugin' => 'users', 'controller' => 'users', 'action' => 'reset_password', $token), true);
$name = isset($user[$model]['username']) ? $user[$model]['username'] : '';
$this->set('emailTitle', __('Reset your password'));
$this->set('preheader', __('Choose a new password for your account.'));
echo $this->element('email_button_content', array(
	'paragraphs' => array(
		$name !== '' ? __('Hi %s,', '<strong style="color:#e8edf3;">' . h($name) . '</strong>') : __('Hi,'),
		__('somebody (hopefully you) asked to reset the password of your account. Click the button to choose a new one.'),
	),
	'button' => __('Choose a new password'),
	'url' => $url,
	'note' => __('Did not ask for this? Then ignore this e-mail, your password stays the same.'),
));
