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

App::uses('UsersController', 'Users.Controller');
App::uses('AuthComponent', 'Controller/Component');

// make dashboard use debug so we have less problems with the cache after making changes

/**
 * Class AppUsersController
 */
class AppUsersController extends UsersController {

/**
 * Actions inherited from the Users plugin that XLRstats does not use (they have no views,
 * but would still load and expose user records) - see AppController::_denyInternalActions()
 *
 * @var array
 */
	protected $_internalActions = array('index', 'view', 'search', 'dashboard', 'admin_search', 'admin_view');

/**
 * Name
 *
 * @var string
 */
	public $name = 'AppUsers';

/**
 * Components
 *
 * @var array
 */
	public $components = array(
		'RequestHandler',
		'Session',
		'Cookie',
		'Paginator',
		'Security',
		'Search.Prg',
		'Users.RememberMe',
		'DataTable',
	);

	//-------------------------------------------------------------------

/**
 * Executes logic before action
 */
	public function beforeFilter() {
		// action added after the install: create its ACL node (inherits the AppUsers permissions)
		if (isset($this->request->params['action']) && $this->request->params['action'] === 'admin_moderate') {
			$this->_ensureAco('AppUsers', 'admin_moderate');
		}
		parent::beforeFilter();

		// Disable DebugKit for others than Super Admins
		if (AuthComponent::user('group_id') != '1') {
			$this->Components->unload('DebugKit.Toolbar');
		}

		// Change the layout for users plugin to default Dashboard layout

		if ($this->isAuthorized()) {
			$this->layout = 'Dashboard.dashboard';
		}

		// pages that need a logged in user (Auth->deny() would also make the ACL check them,
		// which regular users do not pass)
		if (in_array($this->request->params['action'], array('edit', 'change_password'), true) && !$this->Auth->user()) {
			$this->redirect(array('plugin' => 'dashboard', 'controller' => 'app_users', 'action' => 'login'));
		}

		$this->User = ClassRegistry::init('Dashboard.AppUser'); //Use extended model AppUser
		$this->set('model', 'AppUser');
	}

	//-------------------------------------------------------------------

/**
 * Override the _setupAuth() from the Users Plugin
 */
	protected function _setupAuth() {
		if (!is_null(Configure::read('Users.allowRegistration')) && !Configure::read('Users.allowRegistration')) {
			$this->Auth->deny('add');
		}
		if ($this->request->action == 'register') {
			$this->Components->disable('Auth');
		}

		$this->Auth->authenticate = array(
			'Form' => array(
				'fields' => array(
					'username' => 'email',
					'password' => 'password'),
				'userModel' => 'Dashboard.AppUser',
				'passwordHasher' => 'Xlr',
				'scope' => array(
					'AppUser.active' => 1,
					'AppUser.email_verified' => 1)));

		$this->Auth->loginRedirect = array('admin' => false, 'plugin' => null, 'controller' => 'pages', 'action' => 'display', 'server' => Configure::read('server_id'));
		$this->Auth->logoutRedirect = array('admin' => false, 'plugin' => null, 'controller' => 'pages', 'action' => 'display', 'server' => Configure::read('server_id'));
	}

	//-------------------------------------------------------------------

/**
 * User Profile action
 *
 * @return void
 */
	public function edit() {
		$this->layout = 'default';
		if (!$this->user) {
			$this->Session->setFlash(__d('users', 'Hey buddy, you need to login first!'));
			$this->redirect(array(
				'controller' => 'app_users',
				'action' => 'login'
			));
		}
		// profile picture: handled here, not stored as a profile field
		if (!empty($this->request->data['UserDetail'])) {
			App::uses('Avatar', 'Lib');
			$detail =& $this->request->data['UserDetail'];
			$upload = isset($detail['avatar_upload']) ? $detail['avatar_upload'] : null;
			$remove = !empty($detail['avatar_remove']);
			unset($detail['avatar_upload'], $detail['avatar_remove']);
			unset($detail);
			if ($remove) {
				Avatar::delete($this->Auth->user('id'));
			} elseif (is_array($upload) && isset($upload['error']) && (int)$upload['error'] !== UPLOAD_ERR_NO_FILE) {
				$result = Avatar::save($this->Auth->user('id'), $upload);
				if ($result !== true) {
					$this->Session->setFlash($result, 'default', array('class' => 'alert alert-error'));
					$this->redirect(array('action' => 'edit'));
				}
			}
		}
		parent::edit();
	}

	//-------------------------------------------------------------------

/**
 * User register action
 *
 * @return void
 */
	public function add() {
		$this->layout = 'Dashboard.user';

		if ($this->Auth->user()) {
			$this->Session->setFlash(__d('users', 'You are already registered and logged in!'));
			$this->redirect('/');
		}

		if (!empty($this->request->data) && !$this->_turnstileOk('register')) {
			$this->Session->setFlash(__('Please complete the anti-bot check and try again.'), 'default', array('class' => 'message warning'));
			unset($this->request->data[$this->modelClass]['password'], $this->request->data[$this->modelClass]['temppassword']);
			return;
		}
		if (!empty($this->request->data)) {
			// e-mail and VPN / proxy rules (Dashboard > Anti-bot)
			App::uses('AccessRules', 'Lib');
			$reason = '';
			$email = isset($this->request->data[$this->modelClass]['email']) ? (string)$this->request->data[$this->modelClass]['email'] : '';
			if (!AccessRules::emailAllowed($email, $reason) || !AccessRules::ipAllowed($this->request->clientIp(), 'register', $reason)) {
				$this->Session->setFlash($reason, 'default', array('class' => 'message warning'));
				unset($this->request->data[$this->modelClass]['password'], $this->request->data[$this->modelClass]['temppassword']);
				return;
			}
		}
		if (!empty($this->request->data)) {
			$posted = isset($this->request->data[$this->modelClass]) ? (array)$this->request->data[$this->modelClass] : array();
			$this->request->data = array($this->modelClass => array_intersect_key($posted, array_flip(array('username', 'email', 'password', 'temppassword', 'tos'))));
			if (Configure::read('globals.advanced.subDomains')) {
				$this->request->data['ServerGroup']['ServerGroup'] = $this->Session->read('server_group_id');
			} else {
				$this->request->data['ServerGroup']['ServerGroup'] = 1;
			}

			$user = $this->User->register($this->request->data);
			if ($user !== false) {
				if ($this->_sendVerificationEmail($this->User->data)) {
					$this->Session->setFlash(__d('users', 'Your account has been created. You should receive an e-mail shortly to authenticate your account. Once validated you will be able to login.'));
				} else {
					$this->Session->setFlash(__d('users', 'Your account has been created, but the verification e-mail could not be sent. Please contact the site admin.'));
				}
				$this->redirect(array('action' => 'login'));
			} else {
				unset($this->request->data[$this->modelClass]['password']);
				unset($this->request->data[$this->modelClass]['temppassword']);
				$this->Session->setFlash(__d('users', 'Your account could not be created. Please, try again.'), 'default', array('class' => 'message warning'));
			}
		}
	}

	//-------------------------------------------------------------------

/**
 * Admin Index
 *
 * Lists users via dataTables handled admin_indexJson()
 */
	public function admin_index() {
	}

	//-------------------------------------------------------------------

/**
 * Returns an array of users and pass data to plugin view file at
 * Users/json/admin_index_json.ctp to be processed by dataTables.
 *
 * If subDomain option is set to true in global config, subdomain admins can list only users
 * belong to the subdomain.
 *
 * Super Admins can list all users.
 *
 * Sample data returned:
 * Array
 * (
 *      [sEcho] => 1
 *      [iTotalRecords] => 38
 *      [iTotalDisplayRecords] => 38
 *      [aaData] => Array
 *          (
 *              [0] => Array
 *                  (
 *                      [0] => 1                        // User Id
 *                      [1] => superuser                // Name
 *                      [2] => Super Admin              // Group Name
 *                      [3] => superuser@example.com    // Email
 *                      [4] => 1                        // Email Verified
 *                      [5] => 1                        // Active
 *                      [6] => 2013-03-30 19:38:12      // Joined
 *                      [7] => 2013-10-27 14:41:24      // Last Login
 *                      [8] =>                          // Empty field for action buttons
 *                  )
 *          )
 * )
 *
 * @return mixed
 */
	public function admin_indexJson() {
		$options = array(
			'fields' => array(
				'AppUser.id',
				'AppUser.username',
				'Group.name',
				'AppUser.email',
				'AppUser.email_verified',
				'AppUser.active',
				'AppUser.created',
				'AppUser.last_login',
			)
		);

		if (Configure::read('globals.advanced.subDomains') && $this->user['Group']['level'] < 100) {
			$options['joins'] = array(
				array('table' => 'server_groups_users',
					'alias' => 'ServerGroupUsers',
					'type' => 'INNER',
					'conditions' => array(
						'ServerGroupUsers.server_group_id' => $this->Session->read('server_group_id'),
						'ServerGroupUsers.user_id = AppUser.id'
					)
				)
			);
			$options['group'] = array('group' => 'AppUser.id');
		}

		$this->paginate = $options;

		$this->DataTable->emptyElements = 1;
		$data = $this->DataTable->getResponse('AppUser');
		//pr($data);

		if ($this->request->is('requested')) {
			return $data;
		} else {
			$this->set('users', $data);
		}
		return null;
	}

	//-------------------------------------------------------------------

/**
 * Admin add
 *
 * If the user is an admin, new users are assigned a server group id automatically. When subDomain is set to true,
 * this is the current server group id. In a normal installation, this is the default server group id which is "1".
 *
 * Super Admins can choose the server group when adding new users.
 *
 * @return void
 */
	public function admin_add() {
		if (!empty($this->request->data)) {
			$this->request->data['AppUser']['tos'] = true;
			$this->request->data['AppUser']['email_verified'] = true;

			// an admin can not create accounts with a higher level than his own
			$myLevel = isset($this->user['Group']['level']) ? (int)$this->user['Group']['level'] : 0;
			$allowedGroups = $this->User->Group->find('list', array('conditions' => array('level <=' => $myLevel)));
			if (!isset($this->request->data['AppUser']['group_id']) || !array_key_exists($this->request->data['AppUser']['group_id'], $allowedGroups)) {
				$this->Session->setFlash(__('You are not authorised to assign this group', true));
				$this->redirect(array('action' => 'index'));
			}
			if ($myLevel < 100) {
				unset($this->request->data['ServerGroup']);
			}

			// automatic server group id assignment for lower level admins
			if ($this->user['Group']['level'] < 100) {
				if (Configure::read('globals.advanced.subDomains')) {
					$this->request->data['ServerGroup']['ServerGroup'] = $this->Session->read('server_group_id');
				} else {
					$this->request->data['ServerGroup']['ServerGroup'] = 1;
				}
			}

			if ($this->User->add($this->request->data)) {
				$this->Session->setFlash(__d('users', 'The User has been saved'));
				$this->redirect(array('action' => 'index'));
			} else {
				$this->Session->setFlash(__('The User could not be added. Please, try again.', true));
			}
		}

		/*
		 * Return a list of user groups with the same level or lower level than the admin so that an admin
		 * cannot add a higher level admin than himself
		 */
		$groups = $this->User->Group->find('list', array(
				'conditions' => array(
					'level <=' => $this->user['Group']['level']
				)
			)
		);
		$this->set('groups', $groups);

		//Set user groups only for super admins
		if ($this->user['Group']['level'] == 100) {
			$serverGroups = $this->User->ServerGroup->find('list');
			$this->set('serverGroups', $serverGroups);
		}
	}

	//-------------------------------------------------------------------

/**
 * Edit user data.
 *
 * If subDomain option is set to true in global config, subdomain admins:
 * - cannot edit non subdomain users
 * - cannot change a user's server group.
 *
 * Admins:
 * - cannot set a user as Super Admin
 *
 * @param null $userId
 * @return void
 */
	public function admin_edit($userId = null) {
		if (!$userId && empty($this->data)) {
			$this->Session->setFlash(__('Invalid User', true));
			$this->redirect(array('action' => 'index'));
		}

		if (!empty($this->data)) {
			// The same checks as for displaying the form must also apply when saving it
			$targetId = !empty($userId) ? $userId : (isset($this->data['AppUser']['id']) ? $this->data['AppUser']['id'] : null);
			$target = $this->User->read(null, $targetId);
			$myLevel = isset($this->user['Group']['level']) ? (int)$this->user['Group']['level'] : 0;
			if (empty($target) || $myLevel < (int)$target['Group']['level']) {
				$this->Session->setFlash(__('You are not authorised to edit this user', true));
				$this->redirect(array('action' => 'index'));
			}
			$data = $this->request->data;
			$data['AppUser']['id'] = $target['AppUser']['id'];
			if (isset($data['AppUser']['group_id'])) {
				$allowedGroups = $this->User->Group->find('list', array('conditions' => array('level <=' => $myLevel)));
				if (!array_key_exists($data['AppUser']['group_id'], $allowedGroups)) {
					$this->Session->setFlash(__('You are not authorised to assign this group', true));
					$this->redirect(array('action' => 'index'));
				}
			}
			// only super admins may change server group membership
			if ($myLevel < 100) {
				unset($data['ServerGroup']);
			}
			// passwords are changed through the password reset / change password forms
			unset($data['AppUser']['password']);
			if ($this->User->saveAll($data)) {
				$this->Session->setFlash(__('The User has been saved', true));
				$this->redirect(array('action' => 'index'));
			} else {
				$this->Session->setFlash(__('The User could not be saved. Please, try again.', true));
			}
		}

		if (empty($this->data)) {
			$this->data = $this->User->read(null, $userId);

			//Make sure an admin cannot edit a higher level admin account
			if ($this->user['Group']['level'] < $this->data['Group']['level']) {
				$this->Session->setFlash(__('You are not authorised to edit this user', true));
				$this->redirect(array('action' => 'index'));
			}

			//prevent admins accessing non subdomain users in a subdomain installation
			if (Configure::read('globals.advanced.subDomains') && $this->user['Group']['level'] < 100) {
				$userServerGroups = array();

				if (isset($this->data['ServerGroup'])) {
					foreach ($this->data['ServerGroup'] as $n) {
						$userServerGroups[] = $n['id'];
					}
				}

				if (!in_array($this->Session->read('server_group_id'), $userServerGroups)) {
					$this->Session->setFlash(__('Invalid User', true));
					$this->redirect(array('action' => 'index'));
				}
			}
		}

		/*
		 * Return a list of user groups with the same level or lower level than the admin so that an admin
		 * cannot set a higher level admin than himself
		 */
		$groups = $this->User->Group->find('list', array(
				'conditions' => array(
					'level <=' => $this->user['Group']['level']
				)
			)
		);
		$this->set('groups', $groups);

		//Set user groups only for super admins
		if ($this->user['Group']['level'] == 100) {
			$serverGroups = $this->User->ServerGroup->find('list');
			$this->set('serverGroups', $serverGroups);
		}
	}

	//-------------------------------------------------------------------

/**
 * Delete a user account
 *
 * Admins cannot delete a Super Admin account
 *
 * @param string $userId User ID
 * @return void
 */
	public function admin_delete($userId = null) {
		// only with a form post (CSRF token), not with a plain link
		$this->request->allowMethod('post', 'delete');
		//Make sure admins cannot delete higher level admins
		$targetUser = $this->User->read(null, $userId);
		if (empty($targetUser) || $this->user['Group']['level'] < $targetUser['Group']['level']) {
			$this->Session->setFlash(__('You are not authorised to delete this user', true));
			$this->redirect(array('action' => 'index'));
		}

		if ($this->User->delete($userId)) {
			$this->Session->setFlash(__('User "%s" is deleted successfully!', h($targetUser['AppUser']['username'])));
		} else {
			$this->Session->setFlash(__('Invalid User'));
		}

		$this->redirect(array('action' => 'index'));
	}

	//-------------------------------------------------------------------

/**
 * Ban, lock or suspend an account, or lift the restriction.
 *
 * Admins can not moderate themselves or accounts of a higher level.
 *
 * @param string $userId User ID
 * @return void
 */
	public function admin_moderate($userId = null) {
		App::uses('UserModeration', 'Lib');
		$target = $this->User->read(null, $userId);
		$myLevel = isset($this->user['Group']['level']) ? (int)$this->user['Group']['level'] : 0;
		if (empty($target)) {
			throw new NotFoundException(__('Invalid user'));
		}
		if ((string)$target['AppUser']['id'] === (string)$this->user['AppUser']['id'] || $myLevel < (int)$target['Group']['level']
			|| ($myLevel < 100 && (int)$target['Group']['level'] >= $myLevel)) {
			$this->Session->setFlash(__('You are not authorised to moderate this user'), 'default', array('class' => 'alert alert-error'));
			$this->redirect(array('action' => 'index'));
		}

		if ($this->request->is('post') || $this->request->is('put')) {
			$d = isset($this->request->data['Moderation']) ? (array)$this->request->data['Moderation'] : array();
			$action = isset($d['action']) ? (string)$d['action'] : '';
			$reason = isset($d['reason']) && is_string($d['reason']) ? $d['reason'] : '';
			$until = null;
			$durations = array('1h' => '+1 hour', '1d' => '+1 day', '3d' => '+3 days', '7d' => '+7 days', '30d' => '+30 days');
			if ($action === UserModeration::STATUS_SUSPENDED) {
				$duration = isset($d['duration']) ? (string)$d['duration'] : '';
				if ($duration === 'custom') {
					$time = isset($d['until']) ? strtotime((string)$d['until']) : false;
					$until = $time && $time > time() ? date('Y-m-d H:i:s', $time) : null;
				} elseif (isset($durations[$duration])) {
					$until = date('Y-m-d H:i:s', strtotime($durations[$duration]));
				}
				if (!$until) {
					$this->Session->setFlash(__('Choose how long the suspension lasts (a date in the future).'), 'default', array('class' => 'alert alert-error'));
					$this->redirect(array('action' => 'moderate', $userId));
				}
			}
			$status = isset(UserModeration::$statuses[$action]) ? $action : null;
			if ($action !== 'none' && $status === null) {
				throw new BadRequestException();
			}
			UserModeration::set($target['AppUser']['id'], $status, $until, $reason, $this->user['AppUser']['username']);
			CakeLog::write('security', sprintf('%s: %s %s%s', $this->user['AppUser']['username'],
				$status ? $status : 'restriction lifted for', $target['AppUser']['username'], $until ? ' until ' . $until : ''));
			$this->Session->setFlash($status
				? __('%s is now %s.', h($target['AppUser']['username']), strtolower(UserModeration::$statuses[$status]) . ($until ? ' ' . __('until %s', date('d.m.Y H:i', strtotime($until))) : ''))
				: __('The restriction of %s has been lifted.', h($target['AppUser']['username'])),
				'default', array('class' => 'alert alert-success'));
			$this->redirect(array('action' => 'index'));
		}

		$this->set('target', $target);
		$this->set('restriction', UserModeration::get($target['AppUser']['id']));
	}

	//-------------------------------------------------------------------

/**
 * Common login action
 *
 * @return void
 */
	public function login() {
		$this->layout = 'Dashboard.user';

		if ($this->Auth->user()) {
			$this->Session->setFlash(__('You are already logged in!'));
			$this->redirect('/');
		}

		if ($this->request->is('post')) {
			$email = isset($this->request->data[$this->modelClass]['email']) ? (string)$this->request->data[$this->modelClass]['email'] : '';
			if ($this->_loginBlocked($email)) {
				$this->Session->setFlash(__d('users', 'Too many failed login attempts. Please wait 15 minutes and try again.'));
				$this->set('return_to', false);
				$this->set('allowRegistration', Configure::read('Users.allowRegistration') !== false);
				return;
			}
			if (!$this->_turnstileOk('login')) {
				$this->Session->setFlash(__('Please complete the anti-bot check and try again.'));
				$this->set('return_to', false);
				$this->set('allowRegistration', Configure::read('Users.allowRegistration') !== false);
				unset($this->request->data[$this->modelClass]['password']);
				return;
			}
			if ($this->Auth->login()) {
				// banned / locked / suspended accounts, VPN / proxy rule (not for admins)
				App::uses('UserModeration', 'Lib');
				App::uses('AccessRules', 'Lib');
				$restriction = UserModeration::get($this->Auth->user('id'));
				$reason = '';
				$isAdmin = in_array((int)$this->Auth->user('group_id'), array(1, 2), true);
				if ($restriction || (!$isAdmin && !AccessRules::ipAllowed($this->request->clientIp(), 'login', $reason))) {
					$this->Auth->logout();
					$this->Session->setFlash($restriction ? UserModeration::message($restriction) : $reason);
					$this->set('return_to', false);
					$this->set('allowRegistration', Configure::read('Users.allowRegistration') !== false);
					unset($this->request->data[$this->modelClass]['password']);
					return;
				}
				$this->_loginAttempts($email, true);
				$this->getEventManager()->dispatch(new CakeEvent('Users.afterLogin', $this, array(
					'isFirstLogin' => !$this->Auth->user('last_login')
				)));

				$this->User->id = $this->Auth->user('id');
				$this->User->saveField('last_login', date('Y-m-d H:i:s'));
				$this->_upgradePasswordHash();
				// new session id after login (session fixation)
				$this->Session->renew();

				if ($this->here == $this->Auth->loginRedirect) {
					$this->Auth->loginRedirect = '/';
				}
				$this->Session->setFlash(sprintf(__d('users', '%s you have successfully logged in'), h($this->Auth->user('username'))));
				if (!empty($this->request->data)) {
					$data = $this->request->data[$this->modelClass];
					if (empty($this->request->data[$this->modelClass]['remember_me'])) {
						$this->RememberMe->destroyCookie();
					} else {
						$this->_setCookie();
					}
				}

				$data['return_to'] = empty($data['return_to']) ? null : $this->_localUrl($data['return_to']);

				$this->redirect($this->Auth->redirect($data['return_to']));
			} else {
				$this->_loginAttempts($email, false);
				$this->Session->setFlash(__d('users', 'Invalid e-mail / password combination.  Please try again'));
			}
		}
		if (isset($this->request->params['named']['return_to'])) {
			$this->set('return_to', $this->_localUrl(urldecode((string)$this->request->params['named']['return_to'])));
		} else {
			$this->set('return_to', false);
		}
		$allowRegistration = Configure::read('Users.allowRegistration');
		$this->set('allowRegistration', (is_null($allowRegistration) ? true : $allowRegistration));
	}

	//-------------------------------------------------------------------

/**
 * Allows the user to enter a new password, it needs to be confirmed by entering the old password
 *
 * @return void
 */
/**
 * Cache keys for the failed login counters (per client ip and per e-mail address)
 *
 * @param string $email
 * @return array
 */
	protected function _loginAttemptKeys($email) {
		return array(
			'login_fail_ip_' . md5((string)$this->request->clientIp()),
			'login_fail_user_' . md5(strtolower(trim($email))),
		);
	}

/**
 * True when there were too many failed logins for this ip or e-mail address
 *
 * @param string $email
 * @return bool
 */
	protected function _loginBlocked($email) {
		foreach ($this->_loginAttemptKeys($email) as $key) {
			$attempts = Cache::read($key, 'login_throttle');
			if (is_array($attempts) && count(array_filter($attempts, function ($t) { return $t > time() - 900; })) >= 5) {
				return true;
			}
		}
		return false;
	}

/**
 * Records a failed login, or clears the counters after a successful one
 *
 * @param string $email
 * @param bool $success
 * @return void
 */
	protected function _loginAttempts($email, $success) {
		foreach ($this->_loginAttemptKeys($email) as $key) {
			if ($success) {
				Cache::delete($key, 'login_throttle');
				continue;
			}
			$attempts = Cache::read($key, 'login_throttle');
			$attempts = is_array($attempts) ? array_filter($attempts, function ($t) { return $t > time() - 900; }) : array();
			$attempts[] = time();
			Cache::write($key, array_values($attempts), 'login_throttle');
		}
	}

	//-------------------------------------------------------------------

/**
 * Replaces a legacy (salted SHA1) password hash after a successful login
 *
 * @return void
 */
	protected function _upgradePasswordHash() {
		App::uses('XlrPasswordHasher', 'Controller/Component/Auth');
		$hasher = new XlrPasswordHasher();
		$plain = isset($this->request->data[$this->modelClass]['password']) ? $this->request->data[$this->modelClass]['password'] : null;
		$stored = $this->User->field('password', array($this->User->alias . '.id' => $this->Auth->user('id')));
		if ($plain !== null && $stored && $hasher->needsRehash($stored) && $hasher->check($plain, $stored)) {
			$this->User->saveField('password', $hasher->hash($plain), array('validate' => false, 'callbacks' => false));
		}
	}

	//-------------------------------------------------------------------

/**
 * Change password
 *
 * @return void
 */
	public function change_password() {
		$this->layout = 'Dashboard.user';
		parent::change_password();
	}

	//-------------------------------------------------------------------

/**
 * Reset Password Action
 *
 * Handles the trigger of the reset, also takes the token, validates it and let the user enter
 * a new password.
 *
 * @param string $token Token
 * @param string $user User Data
 * @return void
 */
	public function reset_password($token = null, $user = null) {
		$this->layout = 'Dashboard.user';
		// the request form (no token yet) sends an e-mail: anti-bot check
		if (empty($token) && !empty($this->request->data) && !$this->_turnstileOk('reset')) {
			$this->Session->setFlash(__('Please complete the anti-bot check and try again.'));
			$this->request->data = array();
			$this->render('request_password_change');
			return;
		}
		parent::reset_password($token, $user);
	}

	//-------------------------------------------------------------------

/**
 * Cloudflare Turnstile check for a form (Dashboard > Anti-bot); true when it is not switched on.
 * The widget's field is removed from the request data.
 *
 * @param string $form register, login or reset
 * @return bool
 */
	protected function _turnstileOk($form) {
		App::uses('Turnstile', 'Lib');
		$token = isset($this->request->data['cf-turnstile-response']) ? $this->request->data['cf-turnstile-response'] : null;
		unset($this->request->data['cf-turnstile-response']);
		if (!Turnstile::enabled($form)) {
			return true;
		}
		$errors = array();
		if (Turnstile::verify($token, $this->request->clientIp(), $errors)) {
			return true;
		}
		CakeLog::write('security', sprintf('Turnstile check failed on %s from %s: %s', $form, $this->request->clientIp(), implode(', ', $errors)));
		return false;
	}

}