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
 * @package       app.Plugin.Dashboard.View.AntibotSettings
 * @since         XLRstats v3.0
 */

$this->set('title_for_layout', __('Anti-bot • XLRstats'));
$fieldError = function ($field) use ($antibotErrors) {
	return isset($antibotErrors[$field]) ? '<span class="help-inline text-error">' . h($antibotErrors[$field]) . '</span>' : '';
};
?>

<div class="page-header">
	<h1>Anti-bot <small>Cloudflare Turnstile</small></h1>
</div>

<blockquote>
	<?php echo __('Stops bots on the registration, login and password reset forms. Turnstile is free and most visitors only see a small box that checks itself, without puzzles. Below: rules for e-mail addresses and VPN / proxy users.'); ?>
	<br><small><?php echo $active ? __('Status: on') : __('Status: off'); ?></small>
</blockquote>

<?php if (!empty($antibotErrors['file'])): ?>
	<div class="alert alert-error"><?php echo h($antibotErrors['file']); ?></div>
<?php endif; ?>

<div class="well">
	<strong><?php echo __('Getting the keys'); ?></strong>
	<ol>
		<li><?php echo __('Log in on %s (a free account is enough).', '<a href="https://dash.cloudflare.com" target="_blank" rel="noopener">dash.cloudflare.com</a>'); ?></li>
		<li><?php echo __('Open %s and click %s.', '<strong>Turnstile</strong>', '<strong>Add widget</strong>'); ?></li>
		<li><?php echo __('Name: anything, Hostname: %s, Widget mode: %s.', '<code>' . h(preg_replace('/:\\d+$/', '', (string)$this->request->host())) . '</code>', '<strong>Managed</strong>'); ?></li>
		<li><?php echo __('Copy the %s and the %s into the fields below.', '<strong>Site Key</strong>', '<strong>Secret Key</strong>'); ?></li>
	</ol>
	<small><?php echo __('Your domain does not have to use Cloudflare DNS for this.'); ?></small>
</div>

<?php
echo $this->Form->create('AntibotSetting', array(
	'url' => array('plugin' => 'dashboard', 'admin' => true, 'controller' => 'antibot_settings', 'action' => 'index'),
	'class' => 'form-horizontal',
	'inputDefaults' => array('div' => 'control-group', 'label' => array('class' => 'control-label'), 'between' => '<div class="controls">', 'after' => '</div>'),
));
?>
<fieldset>
	<legend><?php echo __('Keys'); ?></legend>
	<?php
	echo $this->Form->input('site_key', array('label' => array('class' => 'control-label', 'text' => __('Site key')), 'class' => 'input-xlarge', 'autocomplete' => 'off', 'placeholder' => '0x4AAAAAAA...', 'after' => $fieldError('site_key') . '</div>'));
	echo $this->Form->input('secret', array(
		'label' => array('class' => 'control-label', 'text' => __('Secret key')),
		'type' => 'password',
		'class' => 'input-xlarge',
		'autocomplete' => 'new-password',
		'value' => '',
		'placeholder' => $hasSecret ? __('saved - leave empty to keep it') : '0x4AAAAAAA...',
		'after' => $fieldError('secret') . '<p class="help-block">' . __('Stored encrypted, never shown again.') . '</p></div>',
	));
	?>
</fieldset>

<fieldset>
	<legend><?php echo __('Protect'); ?></legend>
	<?php
	foreach ($forms as $key => $name) {
		echo '<div class="control-group"><div class="controls"><label class="checkbox">'
			. $this->Form->checkbox('form_' . $key) . ' ' . h(__($name)) . '</label></div></div>';
	}
	echo '<div class="control-group"><div class="controls"><label class="checkbox"><strong>'
		. $this->Form->checkbox('enabled') . ' ' . __('Anti-bot check on') . '</strong></label>' . $fieldError('enabled') . '</div></div>';
	?>
	<p class="help-block controls"><?php echo __('Test it in a private browser window after saving: if the check does not appear or fails, switch it off here, then check the keys and the hostname in Cloudflare.'); ?>
		<br><?php echo __('Protect the login only after registration works. Locked out? Delete %s on the server.', '<code>app/Config/antibot_settings.php</code>'); ?></p>
</fieldset>

<fieldset>
	<legend><?php echo __('E-mail addresses (registration)'); ?></legend>
	<?php
	$check = function ($field, $label, $help = '') use ($fieldError) {
		return '<div class="control-group"><div class="controls"><label class="checkbox">'
			. $this->Form->checkbox('AccessRule.' . $field) . ' ' . $label . '</label>'
			. ($help !== '' ? '<p class="help-block">' . $help . '</p>' : '') . $fieldError($field) . '</div></div>';
	};
	echo $check('email_block_disposable', __('Block temporary / disposable e-mail addresses'), __('%d known services like mailinator.com, 10minutemail.com, yopmail.com, temp-mail.org. New domains of these services are found by their mail server (MX); domains that can not receive e-mail are refused too.', $disposableCount));
	echo $check('email_block_free', __('Block free webmail providers'), __('Gmail, Outlook / Hotmail, Yahoo, iCloud, GMX, Proton ... (%d domains). Most players use these: only switch this on if you really want company / own domain addresses only.', count($freeDomains)));
	echo $this->Form->input('AccessRule.email_blocked', array('type' => 'textarea', 'rows' => 3, 'class' => 'input-xlarge', 'label' => array('class' => 'control-label', 'text' => __('Also block')), 'placeholder' => "spam-domain.com\nother.net", 'after' => '<p class="help-block">' . __('Domains, one per line (subdomains are blocked too).') . '</p></div>'));
	echo $this->Form->input('AccessRule.email_allowed', array('type' => 'textarea', 'rows' => 2, 'class' => 'input-xlarge', 'label' => array('class' => 'control-label', 'text' => __('Always allow')), 'placeholder' => 'fragline.org', 'after' => '<p class="help-block">' . __('Exceptions: these domains are never blocked.') . '</p></div>'));
	?>
</fieldset>

<fieldset>
	<legend><?php echo __('VPN / proxy detection'); ?></legend>
	<p class="controls help-block"><?php echo __('Checks the visitor\'s IP with %s. Without a key: 100 checks a day; with a free key (sign up there): 1000 a day. Each IP is checked once a day. When the service can not be reached, visitors are let through.', '<a href="https://proxycheck.io" target="_blank" rel="noopener">proxycheck.io</a>'); ?></p>
	<?php
	echo $check('vpn_enabled', '<strong>' . __('VPN / proxy check on') . '</strong>');
	echo $check('vpn_register', __('Block registration through a VPN / proxy'));
	echo $check('vpn_login', __('Block login through a VPN / proxy'), __('Admins are never blocked.'));
	echo $this->Form->input('AccessRule.vpn_key', array(
		'label' => array('class' => 'control-label', 'text' => __('proxycheck.io key')),
		'type' => 'password',
		'class' => 'input-xlarge',
		'autocomplete' => 'new-password',
		'value' => '',
		'placeholder' => $hasVpnKey ? __('saved - leave empty to keep it') : __('optional'),
		'after' => $fieldError('vpn_key') . '</div>',
	));
	if ($hasVpnKey) {
		echo $check('vpn_key_remove', __('Remove the saved key'));
	}
	?>
</fieldset>

<div class="form-actions">
	<button type="submit" class="btn btn-primary"><?php echo __('Save'); ?></button>
</div>
<?php echo $this->Form->end(); ?>
