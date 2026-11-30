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
 * @package       app.Plugin.Dashboard.Controller
 * @since         XLRstats v3.0
 */

App::uses('DashboardAppController', 'Dashboard.Controller');
App::uses('Turnstile', 'Lib');
App::uses('AccessRules', 'Lib');

/**
 * Dashboard > Anti-bot: Cloudflare Turnstile keys and the forms it protects (Super Admins only).
 */
class AntibotSettingsController extends DashboardAppController {

/**
 * @var array
 */
	public $uses = array();

/**
 * Executes logic before action
 */
	public function beforeFilter() {
		$this->_ensureAco('AntibotSettings');
		parent::beforeFilter();
	}

/**
 * Shows and saves the settings
 *
 * @return void
 */
	public function admin_index() {
		$errors = array();
		$stored = Turnstile::load();
		$rules = AccessRules::load();
		if ($this->request->is('post') || $this->request->is('put')) {
			$posted = isset($this->request->data['AntibotSetting']) ? (array)$this->request->data['AntibotSetting'] : array();
			$postedRules = isset($this->request->data['AccessRule']) ? (array)$this->request->data['AccessRule'] : array();
			$ruleErrors = array();
			$turnstileSaved = Turnstile::save($posted, $errors) !== false;
			$rulesSaved = AccessRules::save($postedRules, $ruleErrors) !== false;
			$errors += $ruleErrors;
			if ($turnstileSaved && $rulesSaved) {
				$this->Session->setFlash(__('The anti-bot settings have been saved.'), 'default', array('class' => 'alert alert-success'));
				$this->redirect(array('action' => 'index'));
			}
			$this->Session->setFlash(__('The settings could not be saved. Please check the fields below.'), 'default', array('class' => 'alert alert-error'));
			$form = $posted;
			$ruleForm = $postedRules;
		} else {
			$ruleForm = array(
				'email_block_disposable' => $rules['email_block_disposable'],
				'email_block_free' => $rules['email_block_free'],
				'email_blocked' => implode("\n", $rules['email_blocked']),
				'email_allowed' => implode("\n", $rules['email_allowed']),
				'vpn_enabled' => $rules['vpn_enabled'],
				'vpn_register' => $rules['vpn_register'],
				'vpn_login' => $rules['vpn_login'],
			);
			$form = array(
				'enabled' => !empty($stored['enabled']),
				'site_key' => isset($stored['site_key']) ? $stored['site_key'] : '',
			);
			// login is off by default: a wrong site key would lock the admins out as well
			$forms = isset($stored['forms']) ? (array)$stored['forms'] : array('register', 'reset');
			foreach (array_keys(Turnstile::$forms) as $f) {
				$form['form_' . $f] = in_array($f, $forms, true);
			}
		}
		$form['secret'] = '';
		$ruleForm['vpn_key'] = '';
		$this->request->data = array('AntibotSetting' => $form, 'AccessRule' => $ruleForm);
		$this->set('hasVpnKey', !empty($rules['vpn_key']));
		$this->set('disposableCount', count(AccessRules::domainList('disposable')));
		$this->set('freeDomains', AccessRules::domainList('free'));
		$this->set('hasSecret', !empty($stored['secret']));
		$this->set('antibotErrors', $errors);
		$this->set('forms', Turnstile::$forms);
		$this->set('active', !empty($stored['enabled']));
	}
}
