<?php
/**
 * Account verification e-mail (plain text part)
 */
echo __('Hi %s,', $user[$model]['username']) . "\n\n";
echo __('thanks for registering! Confirm your e-mail address to activate your account:') . "\n\n";
echo Router::url(array('admin' => false, 'plugin' => 'users', 'controller' => 'users', 'action' => 'verify', 'email', $user[$model]['email_token']), true) . "\n\n";
echo __('The link is valid for 24 hours.') . "\n";
