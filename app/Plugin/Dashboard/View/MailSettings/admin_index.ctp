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
 * @package       app.Plugin.Dashboard.View.MailSettings
 * @since         XLRstats v3.0
 */

$this->set('title_for_layout', __('Mail • XLRstats'));

$providerNames = array();
foreach ($providers as $key => $p) {
	$providerNames[$key] = $p['name'];
}
$fieldError = function ($field) use ($mailErrors) {
	return isset($mailErrors[$field]) ? '<span class="help-inline text-error">' . h($mailErrors[$field]) . '</span>' : '';
};
?>

<div class="page-header">
	<h1>Mail</h1>
</div>

<blockquote><?php
	echo __('How the site sends e-mail: account verification after registration and password reset.');
	?><br><small><?php
	echo __('Current sender: %s', h(is_array($currentSender) ? key($currentSender) : (string)$currentSender));
	if (!$configured) {
		echo ' &middot; ' . __('not configured yet, the server\'s PHP mail() is used');
	}
	?></small>
</blockquote>

<?php if (!empty($testResult)): ?>
	<div class="alert <?php echo $testResult['ok'] ? 'alert-success' : 'alert-error'; ?>">
		<strong><?php echo $testResult['ok'] ? __('Test mail sent.') : __('Test mail failed.'); ?></strong>
		<?php echo h($testResult['message']); ?>
	</div>
<?php endif; ?>

<?php if (!empty($mailErrors['file'])): ?>
	<div class="alert alert-error"><?php echo h($mailErrors['file']); ?></div>
<?php endif; ?>

<?php
echo $this->Form->create('MailSetting', array(
	'url' => array('plugin' => 'dashboard', 'admin' => true, 'controller' => 'mail_settings', 'action' => 'index'),
	'class' => 'form-horizontal mail-settings',
	'inputDefaults' => array('div' => 'control-group', 'label' => array('class' => 'control-label'), 'between' => '<div class="controls">', 'after' => '</div>'),
));
$this->Form->unlockField('MailSetting.do');
?>
<fieldset>
	<legend><?php echo __('Provider'); ?></legend>
	<?php
	echo $this->Form->input('provider', array('label' => array('class' => 'control-label', 'text' => __('Send with')), 'options' => $providerNames, 'id' => 'MailProvider'));
	?>
	<div class="control-group">
		<div class="controls"><p class="help-block" id="MailProviderHelp"></p></div>
	</div>
</fieldset>

<fieldset id="MailSmtpFields">
	<legend id="MailServerLegend"><?php echo __('SMTP server'); ?></legend>
	<div id="MailSmtpOnly">
	<?php
	echo $this->Form->input('host', array('label' => array('class' => 'control-label', 'text' => __('Host')), 'placeholder' => 'smtp.example.com', 'after' => $fieldError('host') . '</div>'));
	echo $this->Form->input('port', array('label' => array('class' => 'control-label', 'text' => __('Port')), 'type' => 'number', 'class' => 'input-small', 'after' => $fieldError('port') . '</div>'));
	echo $this->Form->input('encryption', array('label' => array('class' => 'control-label', 'text' => __('Encryption')), 'options' => array('tls' => 'STARTTLS (port 587)', 'ssl' => 'SSL/TLS (port 465)', 'none' => __('None')), 'class' => 'input-large'));
	echo $this->Form->input('username', array('label' => array('class' => 'control-label', 'text' => __('Username')), 'autocomplete' => 'off', 'after' => $fieldError('username') . '</div>'));
	?>
	</div>
	<?php
	echo $this->Form->input('password', array(
		'label' => array('class' => 'control-label', 'text' => __('Password'), 'id' => 'MailPasswordLabel'),
		'type' => 'password',
		'autocomplete' => 'new-password',
		'value' => '',
		'placeholder' => $hasPassword ? __('saved - leave empty to keep it') : '',
		'after' => $fieldError('password') . '<p class="help-block">' . __('Stored encrypted, never shown again.') . '</p></div>',
	));
	?>
</fieldset>

<fieldset>
	<legend><?php echo __('Sender'); ?></legend>
	<?php
	echo $this->Form->input('from_email', array('label' => array('class' => 'control-label', 'text' => __('From address')), 'type' => 'email', 'placeholder' => 'noreply@example.com', 'after' => $fieldError('from_email') . '<p class="help-block">' . __('Must be allowed by the provider (with Gmail: your Gmail address). Empty: noreply@ + your site.') . '</p></div>'));
	echo $this->Form->input('from_name', array('label' => array('class' => 'control-label', 'text' => __('From name')), 'placeholder' => 'XLRstats'));
	?>
</fieldset>

<fieldset>
	<legend><?php echo __('Save and test'); ?></legend>
	<?php
	echo $this->Form->input('test_to', array('label' => array('class' => 'control-label', 'text' => __('Send test mail to')), 'type' => 'email'));
	?>
	<div class="form-actions">
		<button type="submit" name="data[MailSetting][do]" value="save" class="btn btn-primary"><?php echo __('Save'); ?></button>
		<button type="submit" name="data[MailSetting][do]" value="test" class="btn"><?php echo __('Save and send test mail'); ?></button>
	</div>
</fieldset>
<?php echo $this->Form->end(); ?>

<script type="text/javascript">
	$(function () {
		var providers = <?php echo json_encode($providers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
		var $provider = $('#MailProvider');
		var update = function (fill) {
			var p = providers[$provider.val()] || {};
			$('#MailProviderHelp').text(p.help || '');
			$('#MailSmtpFields').toggle($provider.val() !== 'phpmail');
			$('#MailSmtpOnly').toggle(!p.api);
			$('#MailServerLegend').text(p.api ? 'API' : 'SMTP server');
			$('#MailPasswordLabel').text(p.api ? 'API key' : 'Password');
			if (fill) {
				if (p.host) { $('#MailSettingHost').val(p.host); }
				if (p.port) { $('#MailSettingPort').val(p.port); }
				if (p.encryption) { $('#MailSettingEncryption').val(p.encryption); }
				if (p.username !== undefined) { $('#MailSettingUsername').val(p.username); }
			}
		};
		$provider.on('change', function () { update(true); });
		$('#MailSettingEncryption').on('change', function () {
			var port = $('#MailSettingPort');
			if (this.value === 'ssl' && port.val() === '587') { port.val(465); }
			if (this.value === 'tls' && port.val() === '465') { port.val(587); }
		});
		update(false);
	});
</script>
