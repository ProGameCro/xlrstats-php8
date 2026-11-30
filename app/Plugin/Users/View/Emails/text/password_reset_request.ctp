<?php
/**
 * Password reset e-mail (plain text part)
 */
echo __('Hi,') . "\n\n";
echo __('somebody (hopefully you) asked to reset the password of your account. Open this link to choose a new one:') . "\n\n";
echo Router::url(array('admin' => false, 'plugin' => 'users', 'controller' => 'users', 'action' => 'reset_password', $token), true) . "\n\n";
echo __('Did not ask for this? Then ignore this e-mail, your password stays the same.') . "\n";
