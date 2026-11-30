<?php
/**
 * Account restrictions set by admins in Dashboard > Users > moderate:
 *   banned    - can never log in again
 *   locked    - can not log in until an admin unlocks the account
 *   suspended - can not log in until a date / time
 *
 * Stored as rows of the user_details table (fields Moderation.*), so no database change is needed.
 */
class UserModeration {

	const STATUS_BANNED = 'banned';
	const STATUS_LOCKED = 'locked';
	const STATUS_SUSPENDED = 'suspended';

/**
 * @var array labels for the Dashboard
 */
	public static $statuses = array(
		self::STATUS_SUSPENDED => 'Suspended',
		self::STATUS_LOCKED => 'Locked',
		self::STATUS_BANNED => 'Banned',
	);

/**
 * @return Model
 */
	protected static function _model() {
		$Model = ClassRegistry::init(array('class' => 'Model', 'alias' => 'ModerationDetail', 'table' => 'user_details', 'ds' => 'default'));
		$Model->recursive = -1;
		return $Model;
	}

/**
 * Current restriction of a user, or null (none, or a suspension that has ended).
 *
 * @param mixed $userId
 * @return array|null status, until (Y-m-d H:i:s or null), reason, by, at
 */
	public static function get($userId) {
		$all = static::forUsers(array($userId));
		return isset($all[(string)$userId]) ? $all[(string)$userId] : null;
	}

/**
 * Current restrictions of several users (for the users list).
 *
 * @param array $userIds
 * @return array user id => restriction
 */
	public static function forUsers($userIds) {
		$userIds = array_values(array_filter(array_map('strval', (array)$userIds), 'strlen'));
		if (!$userIds) {
			return array();
		}
		try {
			$rows = static::_model()->find('all', array(
				'conditions' => array('ModerationDetail.user_id' => $userIds, 'ModerationDetail.field LIKE' => 'Moderation.%'),
				'fields' => array('ModerationDetail.user_id', 'ModerationDetail.field', 'ModerationDetail.value'),
			));
		} catch (Exception $e) {
			CakeLog::write('error', 'UserModeration: ' . $e->getMessage());
			return array();
		}
		$data = array();
		foreach ($rows as $row) {
			$r = $row['ModerationDetail'];
			$data[(string)$r['user_id']][substr($r['field'], strlen('Moderation.'))] = $r['value'];
		}
		$result = array();
		foreach ($data as $id => $d) {
			if (empty($d['status']) || !isset(static::$statuses[$d['status']])) {
				continue;
			}
			$until = !empty($d['until']) ? $d['until'] : null;
			if ($d['status'] === static::STATUS_SUSPENDED && (!$until || strtotime($until) <= time())) {
				continue; // suspension is over
			}
			$result[$id] = array(
				'status' => $d['status'],
				'until' => $d['status'] === static::STATUS_SUSPENDED ? $until : null,
				'reason' => isset($d['reason']) ? (string)$d['reason'] : '',
				'by' => isset($d['by']) ? (string)$d['by'] : '',
				'at' => isset($d['at']) ? (string)$d['at'] : '',
			);
		}
		return $result;
	}

/**
 * Sets (or with $status null removes) the restriction of a user.
 *
 * @param mixed $userId
 * @param string|null $status
 * @param string|null $until for suspensions: Y-m-d H:i:s
 * @param string $reason shown to the user
 * @param string $by admin name
 * @return bool
 */
	public static function set($userId, $status, $until = null, $reason = '', $by = '') {
		$Model = static::_model();
		$userId = (string)$userId;
		if ($userId === '') {
			return false;
		}
		$Model->deleteAll(array('ModerationDetail.user_id' => $userId, 'ModerationDetail.field LIKE' => 'Moderation.%'), false);
		if ($status === null) {
			return true;
		}
		if (!isset(static::$statuses[$status])) {
			return false;
		}
		$values = array(
			'status' => $status,
			'until' => $status === static::STATUS_SUSPENDED ? (string)$until : '',
			'reason' => mb_substr(trim((string)$reason), 0, 500),
			'by' => mb_substr((string)$by, 0, 100),
			'at' => date('Y-m-d H:i:s'),
		);
		$rows = array();
		foreach ($values as $key => $value) {
			$rows[] = array('ModerationDetail' => array(
				'user_id' => $userId,
				'position' => 0,
				'field' => 'Moderation.' . $key,
				'value' => $value,
				'input' => 'text',
				'data_type' => 'string',
				'label' => 'Moderation ' . $key,
				'created' => date('Y-m-d H:i:s'),
			));
		}
		return (bool)$Model->saveMany($rows, array('validate' => false));
	}

/**
 * Text shown to a user who can not log in.
 *
 * @param array $m restriction
 * @return string
 */
	public static function message($m) {
		switch ($m['status']) {
			case static::STATUS_BANNED:
				$text = __('This account has been banned.');
				break;
			case static::STATUS_LOCKED:
				$text = __('This account is locked. Please contact an admin.');
				break;
			default:
				$text = __('This account is suspended until %s.', date('d.m.Y H:i', strtotime($m['until'])));
		}
		if ($m['reason'] !== '') {
			$text .= ' ' . __('Reason: %s', $m['reason']);
		}
		return $text;
	}
}
