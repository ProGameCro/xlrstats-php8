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
 * @version       0.1
 */

App::uses('AppController', 'Controller');
App::uses('AuthComponent', 'Controller/Component');

// make dashboard use debug so we have less problems with the cache after making changes

/**
 * Class DashboardAppController
 */
class DashboardAppController extends AppController {

/**
 * Security component: CSRF protection and form tampering checks for all dashboard forms
 * (merged into the components of every dashboard controller).
 *
 * @var array
 */
	public $components = array(
		'Security' => array(
			'csrfUseOnce' => false,
			'csrfExpires' => '+2 hours',
		),
	);

/**
 * X-editable posts (no form token). These actions only save values for ajax requests,
 * which a cross site form can not send.
 *
 * @var array
 */
	protected $_xEditableControllers = array('Options', 'ServerOptions', 'ServerGroups');

/**
 * Executes logic before action
 */
	public function beforeFilter() {
		/*
		 * We do not use the default layout name 'default' for dashboard plugin so that we can use application's
		 * default layout when necessary.
		 */
		$this->layout = 'Dashboard.dashboard';

		if (isset($this->Security)) {
			$this->Security->blackHoleCallback = '_blackHole';
			if (in_array($this->name, $this->_xEditableControllers, true) && $this->request->params['action'] === 'admin_edit') {
				$this->Security->unlockedActions[] = 'admin_edit';
			}
		}

		parent::beforeFilter();

		// Disable DebugKit for others than Super Admins
		if (AuthComponent::user('group_id') != '1') {
			$this->Components->unload('DebugKit.Toolbar');
		}
	}

	//-------------------------------------------------------------------

/**
 * Called by the Security component for invalid (forged, expired or tampered) requests.
 *
 * @param string $type
 * @throws BadRequestException
 */
	public function _blackHole($type = null) {
		throw new BadRequestException(__('The request has been black-holed (%s). Please reload the page and try again.', h((string)$type)));
	}

	//-------------------------------------------------------------------

/**
 * Creates the ACL nodes controllers/Dashboard/<Controller>/admin_index when missing (pages added
 * after the install). Only the Super Admin group (full access to "controllers") can use them.
 *
 * @param string $controllerName
 * @return void
 */
	protected function _ensureAco($controllerName) {
		try {
			$Aco = ClassRegistry::init('Aco');
			if ($Aco->node('controllers/Dashboard/' . $controllerName . '/admin_index')) {
				return;
			}
			$plugin = $Aco->node('controllers/Dashboard');
			if (!$plugin) {
				return;
			}
			$controller = $Aco->node('controllers/Dashboard/' . $controllerName);
			if ($controller) {
				$controllerId = $controller[0]['Aco']['id'];
			} else {
				$Aco->create();
				$Aco->save(array('parent_id' => $plugin[0]['Aco']['id'], 'model' => '', 'alias' => $controllerName));
				$controllerId = $Aco->id;
			}
			$Aco->create();
			$Aco->save(array('parent_id' => $controllerId, 'model' => '', 'alias' => 'admin_index'));
		} catch (Exception $e) {
			CakeLog::write('error', 'Could not create the ACL node for Dashboard ' . $controllerName . ': ' . $e->getMessage());
		}
	}
}
