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
App::uses('MailSettings', 'Lib');
App::uses('CakeEmail', 'Network/Email');

/**
 * Dashboard > Mail: choose how the site sends e-mail (account verification, password reset)
 * and send a test mail. Only for Super Admins (ACL: controllers/Dashboard/MailSettings).
 */
class MailSettingsController extends DashboardAppController {

/**
 * @var array
 */
	public $uses = array();

/**
 * Executes logic before action
 */
	public function beforeFilter() {
		// installs made before this page existed have no ACL node for it yet
		$this->_ensureAco();
		parent::beforeFilter();
	}

/**
 * Shows and saves the mail settings, optionally sends a test mail.
 *
 * @return void
 */
	public function admin_index() {
		$stored = MailSettings::load();
		$errors = array();
		$testResult = null;

		if ($this->request->is('post') || $this->request->is('put')) {
			$posted = isset($this->request->data['MailSetting']) ? (array)$this->request->data['MailSetting'] : array();
			$saved = MailSettings::save($posted, $errors);
			if ($saved !== false) {
				$stored = $saved;
				if (isset($posted['do']) && $posted['do'] === 'test') {
					$testResult = $this->_sendTest($saved, isset($posted['test_to']) ? (string)$posted['test_to'] : '');
				} else {
					$this->Session->setFlash(__('The mail settings have been saved.'), 'default', array('class' => 'alert alert-success'));
					$this->redirect(array('action' => 'index'));
				}
			} else {
				$this->Session->setFlash(__('The mail settings could not be saved. Please check the fields below.'), 'default', array('class' => 'alert alert-error'));
			}
			// show what was entered, never the password
			$stored = array_merge($stored, MailSettings::clean($posted, $stored, $dummy));
		}

		$form = $stored;
		$form['has_password'] = !empty($stored['password']);
		unset($form['password']);
		$form += array(
			'provider' => 'phpmail', 'host' => '', 'port' => '', 'encryption' => 'tls',
			'username' => '', 'from_email' => '', 'from_name' => '',
		);
		$this->request->data = array('MailSetting' => array_merge($form, array(
			'password' => '',
			'test_to' => isset($this->request->data['MailSetting']['test_to']) ? (string)$this->request->data['MailSetting']['test_to'] : (string)AuthComponent::user('email'),
		)));

		$this->set('providers', MailSettings::$providers);
		$this->set('hasPassword', $form['has_password']);
		$this->set('mailErrors', $errors);
		$this->set('testResult', $testResult);
		$this->set('configured', is_file(MailSettings::file()));
		$this->set('currentSender', Configure::read('App.defaultEmail'));
	}

/**
 * Sends a test mail with the given settings.
 *
 * @param array $settings
 * @param string $to
 * @return array ('ok' => bool, 'message' => string)
 */
	protected function _sendTest($settings, $to) {
		$to = trim($to);
		if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
			return array('ok' => false, 'message' => __('Enter a valid address to send the test mail to.'));
		}
		$sender = MailSettings::sender($settings);
		if (!$sender) {
			$sender = Configure::read('App.defaultEmail');
		}
		try {
			$Email = new CakeEmail(MailSettings::emailConfig($settings));
			$Email->from($sender)
				->to($to)
				->subject(__('XLRstats test mail'))
				->send(__("This is a test mail from your XLRstats site.\n\nIf you can read this, account verification and password reset e-mails work.\n\nProvider: %s", MailSettings::$providers[$settings['provider']]['name']));
		} catch (Exception $e) {
			CakeLog::write('error', 'Test mail to ' . $to . ' failed: ' . $e->getMessage());
			return array('ok' => false, 'message' => __('Sending failed: %s', $e->getMessage()));
		}
		if ($settings['provider'] === 'phpmail') {
			return array('ok' => true, 'message' => __('The mail was handed to the server\'s mail system. If it does not arrive (check the spam folder too), the server can not deliver mail: choose an SMTP provider.'));
		}
		if (!empty(MailSettings::$providers[$settings['provider']]['api'])) {
			return array('ok' => true, 'message' => __('%s accepted the test mail for %s. Check the inbox (and the spam folder).', MailSettings::$providers[$settings['provider']]['name'], $to));
		}
		return array('ok' => true, 'message' => __('The SMTP server accepted the test mail for %s. Check the inbox (and the spam folder).', $to));
	}

/**
 * Creates the ACL nodes controllers/Dashboard/MailSettings/admin_index when missing.
 * Only the Super Admin group (full access to "controllers") can use the page.
 *
 * @return void
 */
	protected function _ensureAco() {
		try {
			$Aco = ClassRegistry::init('Aco');
			if ($Aco->node('controllers/Dashboard/MailSettings/admin_index')) {
				return;
			}
			$plugin = $Aco->node('controllers/Dashboard');
			if (!$plugin) {
				return;
			}
			$controller = $Aco->node('controllers/Dashboard/MailSettings');
			if ($controller) {
				$controllerId = $controller[0]['Aco']['id'];
			} else {
				$Aco->create();
				$Aco->save(array('parent_id' => $plugin[0]['Aco']['id'], 'model' => '', 'alias' => 'MailSettings'));
				$controllerId = $Aco->id;
			}
			$Aco->create();
			$Aco->save(array('parent_id' => $controllerId, 'model' => '', 'alias' => 'admin_index'));
		} catch (Exception $e) {
			CakeLog::write('error', 'Could not create the ACL node for Dashboard > Mail: ' . $e->getMessage());
		}
	}
}
