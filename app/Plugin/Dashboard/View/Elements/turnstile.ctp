<?php
/**
 * Cloudflare Turnstile widget (Dashboard > Anti-bot). Use inside a form:
 *   echo $this->element('Dashboard.turnstile', array('form' => 'login'));
 */
App::uses('Turnstile', 'Lib');
// the widget adds the field "cf-turnstile-response", which is not part of the Security component
// token (unlocked always: a page opened before the check was switched off still sends it)
$this->Form->unlockField('cf-turnstile-response');
if (empty($form) || !Turnstile::enabled($form)) {
	return;
}
$theme = strcasecmp((string)Configure::read('options.theme'), 'Dark') === 0 ? 'dark' : 'light';
?>
<div class="turnstile-box">
	<div class="cf-turnstile" data-sitekey="<?php echo h(Turnstile::siteKey()) ?>" data-theme="<?php echo $theme ?>" data-size="flexible"></div>
</div>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
