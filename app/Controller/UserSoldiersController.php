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
 * @package       app.Controller
 * @since         XLRstats v3.0
 * @version       0.1
 */

/**
 * Class UserSoldiersController
 */
class UserSoldiersController extends AppController {

/**
 * Helper methods that may only be called internally / through requestAction()
 *
 * @var array
 */
	protected $_internalActions = array('listing');

/**
 * Components
 *
 * @var array
 */
	public $components = array(
		'RequestHandler',
		'Security' => array('csrfUseOnce' => false, 'csrfExpires' => '+2 hours'),
	);

	//-------------------------------------------------------------------

/**
 * index method
 *
 * @return void
 */
	public function index() {
		$this->redirect(array('plugin' => null, 'admin' => false, 'controller' => 'pages', 'action' => 'display', 'server' => Configure::read('server_id'), 'home'));
	}

	//-------------------------------------------------------------------

/**
 * view method
 *
 * @throws NotFoundException
 * @param string $id
 * @return void
 */
	public function view($id = null) {
		$this->_findOwnSoldier($id);
		$this->set('userSoldier', $this->UserSoldier->read(null, $id));
	}

	//-------------------------------------------------------------------

/**
 * Returns the soldier with the given id when it belongs to the logged in user.
 *
 * @param int $id
 * @return array
 * @throws NotFoundException
 */
	protected function _findOwnSoldier($id) {
		$userId = isset($this->user['AppUser']['id']) ? $this->user['AppUser']['id'] : null;
		if (empty($userId)) {
			throw new ForbiddenException(__('Please log in first'));
		}
		$soldier = $this->UserSoldier->find('first', array(
			'conditions' => array('UserSoldier.id' => (int)$id, 'UserSoldier.user_id' => $userId),
			'recursive' => -1,
		));
		if (empty($soldier)) {
			throw new NotFoundException(__('Invalid user soldier'));
		}
		$this->UserSoldier->id = $soldier['UserSoldier']['id'];
		return $soldier;
	}

	//-------------------------------------------------------------------

/**
 * listing method
 *
 * @param null $id
 * @return array
 * @throws NotFoundException
 */
	public function listing($id = null) {
		$data = $this->UserSoldier->listUserSoldiers($id);

		if ($this->request->is('requested')) {
			return $data;
		} else {
			$this->set('userSoldiers', $data);
		}
		return null;
	}

	//-------------------------------------------------------------------

/**
 * add method
 *
 * @return void
 */
	public function add() {
		if ($this->request->is('post')) {
			$userId = isset($this->user['AppUser']['id']) ? $this->user['AppUser']['id'] : null;
			$data = isset($this->request->data['UserSoldier']) ? (array)$this->request->data['UserSoldier'] : array();
			$playerStatsId = isset($data['playerstats_id']) ? (int)$data['playerstats_id'] : 0;
			$serverId = isset($data['server_id']) ? (string)$data['server_id'] : '';

			// The player can only be claimed when the 'id_token' set in game matches the user's token
			$isOwnPlayer = false;
			if (!empty($userId) && isset($data['user_id']) && (string)$data['user_id'] === (string)$userId &&
				$serverId === (string)Configure::read('server_id') && $playerStatsId > 0
			) {
				$this->loadModel('PlayerStat');
				$player = $this->PlayerStat->find('first', array(
					'conditions' => array('PlayerStat.id' => $playerStatsId),
					'fields' => array('PlayerStat.id', 'PlayerStat.id_token'),
					'recursive' => -1,
				));
				$token = substr(md5((string)AuthComponent::user('email')), 0, 8);
				$isOwnPlayer = !empty($player['PlayerStat']['id_token']) && $player['PlayerStat']['id_token'] === $token;
			}

			if ($isOwnPlayer) {
				$this->UserSoldier->create();
				$saveData = array('UserSoldier' => array(
					'user_id' => $userId,
					'server_id' => $serverId,
					'playerstats_id' => $playerStatsId,
				));
				if ($this->UserSoldier->save($saveData, true, array('user_id', 'server_id', 'playerstats_id'))) {
					$this->Session->setFlash(__('"My Soldier" has been saved'));
					$this->redirect(array(
						'plugin' => null,
						'controller' => 'player_stats',
						'action' => 'view',
						'server' => Configure::read('server_id'),
						$playerStatsId
					));
				} else {
					$this->Session->setFlash(__('"My Soldier" could not be saved. Please, try again.'));
				}
			} else {
				$this->Session->setFlash(__('User Id Invalid!'));
			}
		} else {
			$this->Session->setFlash(__('Request not valid!'));
		}
	}

	//-------------------------------------------------------------------

/**
 * edit method
 *
 * @throws NotFoundException
 * @param string $id
 * @return void
 */
	public function edit($id = null) {
		// Editing a claimed soldier would allow re-pointing it to another player/server without
		// the id_token check of add(). Remove the soldier and claim the player again instead.
		throw new NotFoundException();
	}

	//-------------------------------------------------------------------

/**
 * delete method
 *
 * @throws MethodNotAllowedException
 * @throws NotFoundException
 * @param string $id
 * @return void
 */
	public function delete($id = null) {
		if (!$this->request->is('post')) {
			throw new MethodNotAllowedException();
		}
		$this->_findOwnSoldier($id);

		if ($this->UserSoldier->delete()) {
			$this->Session->setFlash(__('Soldier deleted'));
			$this->redirect(array(
				'plugin' => 'users',
				'controller' => 'users',
				'action' => 'edit'));
		}

		$this->Session->setFlash(__('Soldier was not deleted'));
		$this->redirect(array(
			'plugin' => 'users',
			'controller' => 'users',
			'action' => 'edit'));
	}

}
