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
		if ($this->request->is('post') || $this->request->is('put')) {
			$posted = isset($this->request->data['AntibotSetting']) ? (array)$this->request->data['AntibotSetting'] : array();
			if (Turnstile::save($posted, $errors) !== false) {
				$this->Session->setFlash(__('The anti-bot settings have been saved.'), 'default', array('class' => 'alert alert-success'));
				$this->redirect(array('action' => 'index'));
			}
			$this->Session->setFlash(__('The settings could not be saved. Please check the fields below.'), 'default', array('class' => 'alert alert-error'));
			$form = $posted;
		} else {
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
		$this->request->data = array('AntibotSetting' => $form);
		$this->set('hasSecret', !empty($stored['secret']));
		$this->set('antibotErrors', $errors);
		$this->set('forms', Turnstile::$forms);
		$this->set('active', !empty($stored['enabled']));
	}
}
