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
 * @package       app.Plugin.Dashboard.View.Users.json
 * @since         XLRstats v3.0
 * @version       0.1
 */

$dataLength = count($users['aaData']);
// banned / locked / suspended accounts on this page
App::uses('UserModeration', 'Lib');
$userIds = array();
for ($i = 0; $i < $dataLength; $i++) {
	$userIds[] = $users['aaData'][$i][0];
}
$restrictions = UserModeration::forUsers($userIds);
$statusLabels = array('banned' => 'label-important', 'locked' => 'label-warning', 'suspended' => 'label-info');
for ($i = 0; $i < $dataLength; $i++) {
	$restriction = isset($restrictions[(string)$users['aaData'][$i][0]]) ? $restrictions[(string)$users['aaData'][$i][0]] : null;
	$rawName = (string)$users['aaData'][$i][1];
	foreach ($users['aaData'][$i] as $k => &$v) {
		// Escape player/admin supplied text before it is sent to DataTables as HTML
		if (is_string($v)) {
			$v = h($v);
		}
		// Name + restriction badge
		if ($k == 1 && $restriction) {
			$title = UserModeration::$statuses[$restriction['status']]
				. ($restriction['until'] ? ' ' . __('until %s', date('d.m.Y H:i', strtotime($restriction['until']))) : '')
				. ($restriction['reason'] !== '' ? ': ' . $restriction['reason'] : '');
			$v .= ' <span class="label ' . $statusLabels[$restriction['status']] . '" title="' . h($title) . '">'
				. h(UserModeration::$statuses[$restriction['status']]) . '</span>';
		}
		//User Group
		if ($k == 2) {
			if ($v == 'Super Admin') {
				$v = '<span class="label label-important">Super Admin</span>';
			}
			if ($v == 'Admin') {
				$v = '<span class="label label-info">Admin</span>';
			}
			if ($v == 'User') {
				$v = '<span class="label">User</span>';
			}
		}
		//Email Verified
		if ($k == 4) {
			if ($v == 1) {
				$v = '<span style="height: 7px; position: relative; top: 3px; " class="label label-success">&nbsp;</span>';
			} else {
				$v = '<span style="height: 7px; position: relative; top: 3px; " class="label label-important">&nbsp;</span>';
			}
		}
		//Active
		if ($k == 5) {
			if ($v == 1) {
				$v = '<span style="height: 7px; position: relative; top: 3px; " class="label label-success">&nbsp;</span>';
			} else {
				$v = '<span style="height: 7px; position: relative; top: 3px; " class="label label-important">&nbsp;</span>';
			}
		}
		// Action Buttons
		if ($k == 8) {
			$v = $this->Html->link('<i class="icon-pencil"></i>',
				array(
					'action' => 'edit', $users['aaData'][$i][0]
				),
				array(
					'class' => 'btn btn-mini btn-primary',
					'style' => 'margin-right:2px;',
					'escape' => false,
					'rel' => 'tooltip',
					'data-original-title' => __('Edit'),
				)
			);
			$v .= $this->Html->link('<i class="icon-legal"></i>',
				array(
					'action' => 'moderate', $users['aaData'][$i][0]
				),
				array(
					'class' => 'btn btn-mini btn-warning',
					'style' => 'margin-right:2px;',
					'escape' => false,
					'rel' => 'tooltip',
					'data-original-title' => __('Ban / lock / suspend'),
				)
			);
			// delete with a form post (CSRF token), not with a plain link
			$v .= $this->Form->postLink('<i class="icon-trash"></i>',
				array(
					'action' => 'delete', $users['aaData'][$i][0]
				),
				array(
					'class' => 'btn btn-mini btn-danger',
					'style' => 'margin-right:2px;',
					'escape' => false,
					'rel' => 'tooltip',
					'data-original-title' => __('Delete'),
				),
				sprintf(__d('users', 'Are you sure you want to delete user %s?'), $rawName)
			);
		}

	}
}
echo json_encode($users);