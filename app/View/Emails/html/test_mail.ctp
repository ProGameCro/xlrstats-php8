<?php
/**
 * Test mail from Dashboard > Mail (HTML part)
 */
$this->set('emailTitle', __('It works!'));
$this->set('preheader', __('Test mail from your XLRstats site.'));
?>
<p style="margin:0 0 14px;"><?php echo __('This is a test mail from your XLRstats site.'); ?></p>
<p style="margin:0 0 14px;"><?php echo __('If you can read this, account verification and password reset e-mails arrive as well.'); ?></p>
<p style="margin:0; padding-top:16px; border-top:1px solid #2e3542; font-size:13px; color:#8b96a8;"><?php echo __('Sent with: %s', h($provider)); ?></p>
