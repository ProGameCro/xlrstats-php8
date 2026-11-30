<?php
/**
 * Plain text e-mail layout (shown by mail programs without HTML)
 */
App::uses('MailSettings', 'Lib');
?>
<?php echo $this->fetch('content'); ?>

--
<?php echo MailSettings::siteName(); ?> - <?php echo MailSettings::siteUrl(); ?>

<?php echo __('If you did not ask for this e-mail, you can ignore it: nothing will change.'); ?>
