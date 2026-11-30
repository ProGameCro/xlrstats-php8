<?php
/**
 * Account verification e-mail (HTML part)
 */
$url = Router::url(array('admin' => false, 'plugin' => 'users', 'controller' => 'users', 'action' => 'verify', 'email', $user[$model]['email_token']), true);
$this->set('emailTitle', __('Confirm your account'));
$this->set('preheader', __('One click and your account is ready.'));
echo $this->element('email_button_content', array(
	'paragraphs' => array(
		__('Hi %s,', '<strong style="color:#e8edf3;">' . h($user[$model]['username']) . '</strong>'),
		__('thanks for registering! Confirm your e-mail address to activate your account. Then log in, claim your soldier and follow your stats, ranks and awards.'),
	),
	'button' => __('Confirm my account'),
	'url' => $url,
	'note' => __('The link is valid for 24 hours.'),
));
