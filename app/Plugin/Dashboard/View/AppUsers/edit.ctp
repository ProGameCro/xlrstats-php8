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
 * @package       app.Plugin.Dashboard.View.Users
 * @since         XLRstats v3.0
 * @version       0.1
 */

// Calculate a unique player token for identification purposes.
$token = substr(md5((string)AuthComponent::user('email')), 0, 8);

// Check if we have a saved playertoken
$profile = false;
if (isset($this->request->data['UserDetail']['playertoken'])) {
	$profile = true;
}

echo $this->TwitterBootstrap->page_header('Player Profile Page');
?>

<div class="row">
    <div class="span6">
        <blockquote>
            <h3>Player Identification</h3>
			Your 'Player Identifier Token' is:&nbsp;
			<?php echo $this->Html->link('<span class="label label-important">' . $token . '</span>', '#tokenHelp', array(
			'data-toggle' => 'modal',
			'rel' => 'tooltip',
			'data-original-title' => __('Click for help on how to use your Token'),
			'escape' => false
		)) ?>
        </blockquote>
    </div>
	<div class="span5 pull-right">

			<?php //Todo: Need to add playername to my soldiers list in profile page
			$mySoldiers = $this->requestAction('user_soldiers/listing/' . $user['AppUser']['id']);
			if (empty($mySoldiers)) {
				echo '<h3>' . __('You have no Identified Soldiers (yet)') . '</h3>';
				echo '<p>';
				echo __('Want to know how to get identified? Click the red \'Player Identifier Token\' on the left.');
				echo '</p>';
			} else {
				echo '<h3>' . __('Identified Soldiers') . '</h3>';
				echo '<ul>';
				foreach ($mySoldiers as $soldier) {
					//pr($soldier);
					$gameIcon = $this->Html->image('ico/icon_' . $soldier['Server']['gamename'] . '.gif');
					echo '<li>';
					echo $this->Html->link($gameIcon . ' ' . h($soldier['Server']['servername']), array(
							'plugin' => null,
							'controller' => 'player_stats',
							'action' => 'view',
							$soldier['UserSoldier']['playerstats_id'],
							'server' => $soldier['UserSoldier']['server_id']), array(
							'escape' => false
						)
					);
					echo ' - ';
					echo $this->Form->postLink(' <i class="icon-trash"></i> ', array(
						'plugin' => null,
						'controller' => 'user_soldiers',
						'action' => 'delete',
						$soldier['UserSoldier']['id']
					), array(
						'escape' => false,
						'rel' => 'tooltip',
						'data-original-title' => __('Delete')
						), __('Are you sure you want to delete your soldier at %s?', $soldier['Server']['servername']));
					echo '</li>';
				}
				echo '</ul>';
			}
			?>
	</div>
</div>


<!-- Modal -->
<div id="tokenHelp" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="tokenHelpLabel" aria-hidden="true">
	<div class="modal-header">
		<button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
		<h3 id="tokenHelpLabel">Player Identification Help</h3>
	</div>
	<div class="modal-body">
		<p><strong>You can use this token in a B3 enable server to connect your player account to this website profile.</strong></p>
		<ul>
			<li>Connect to the gameserver and type in chat: <code>!xlrid <?php echo $token ?></code><br/>
				- You will now have access to the extra (private) Tabs on your personal playerstats page.<br/><br/>
			</li>
			<li>Once identified you can bookmark your playerpage(s) and add the account to your "My Soldiers" list.
				Click the <span class="label label-success">Finish Identification</span> button on your playerstats page.
				<small>(Only available after registration and identification</small>
				)
			</li>
		</ul>
		<p><strong>This 'Player Identification Token' is valid (and the same) for all servers in this community!</strong></p>

	</div>
</div>
<!-- /Modal -->


<div class="users form">
	<?php echo $this->Form->create($model, array(
			'url' => array('plugin' => 'dashboard', 'controller' => 'app_users', 'action' => 'edit'),
			'type' => 'file',
		)
	); ?>
	<fieldset>
		<legend><?php echo __d('users', 'Edit Public Profile'); ?></legend>
		<blockquote class="text-warning">These profile settings are public and make it easy for others to find or
			contact you.
		</blockquote>
		<?php
		echo '<p>' . __('Profile picture') . '</p>';
		$gravatarLink = $this->Html->link('Gravatar', 'https://gravatar.com', array('target' => '_blank', 'rel' => 'noopener'));
		App::uses('Avatar', 'Lib');
		$hasOwnPicture = (bool)Avatar::path($user['AppUser']['id']);
		echo '<div class="profile-picture">';
		echo $this->XlrFunctions->avatar($user['AppUser']['id'], $user['AppUser']['email'], 120, array('class' => 'img-polaroid'));
		echo '<div class="profile-picture-actions">';
		echo $this->Form->input('UserDetail.avatar_upload', array(
			'type' => 'file',
			'label' => __('Upload your own picture'),
			'accept' => 'image/jpeg,image/png,image/gif,image/webp',
			'required' => false,
			'after' => '<span class="help-block">' . __('JPG, PNG, GIF or WebP. It is cut to a square (photos are made smaller automatically).') . '</span>',
		));
		if ($hasOwnPicture) {
			echo $this->Form->input('UserDetail.avatar_remove', array(
				'type' => 'checkbox',
				'label' => __('Remove my picture (use Gravatar again)'),
			));
		}
		echo '</div></div>';
		echo '<small>' . __('Without an own picture your %s is shown.', $gravatarLink) . '</small><hr>';

		echo $this->Form->input('UserDetail.clan_tag', array(
			'class' => 'input-mini',
			'placeholder' => 'ClanTag',
			'between' => '<div class="input-prepend input-append"><span class="add-on">[</span>',
			'after' => '<span class="add-on">]</span></div>'
		));
		echo $this->Form->input('UserDetail.public_email', array(
			'type' => 'email'
		));
		echo '<small>This email address can be different from your registration email</small><hr>';
		echo $this->Form->input('UserDetail.origin_account');
		echo $this->Form->input('UserDetail.steam_account');
		echo $this->Form->input('UserDetail.facebook');
		echo $this->Form->input('UserDetail.discord', array(
			'label' => 'Discord',
			'placeholder' => __('username or user ID'),
		));
		echo $this->Form->input('UserDetail.twitter');

		echo $this->Form->hidden('UserDetail.playertoken', array(
			'default' => $token,
			'label' => 'Player Identifier Token'
		));
		?>
		<p>
			<?php echo $this->Html->link(__d('users', 'Change your password'), array('action' => 'change_password')); ?>
		</p>
	</fieldset>
	<?php echo $this->Form->end(array('label' => __d('users', 'Save'), 'class' => 'btn btn-primary')); ?>
</div>

<script type="text/javascript">
	// Profile picture: shrink the chosen photo in the browser (square, 512px JPEG) before it is
	// uploaded. Phone photos are often larger than the upload limit of the server.
	$(function () {
		var input = document.getElementById('UserDetailAvatarUpload');
		if (!input || !window.FileReader || !window.DataTransfer || !document.createElement('canvas').toBlob) {
			return;
		}
		var preview = $('.profile-picture img').get(0);
		$(input).on('change', function () {
			var file = input.files && input.files[0];
			if (!file || !/^image\//.test(file.type) || /gif$/i.test(file.type)) {
				return; // GIF: keep as it is (animation), the server checks it
			}
			var url = URL.createObjectURL(file), img = new Image();
			img.onload = function () {
				var side = Math.min(img.naturalWidth, img.naturalHeight), size = Math.min(512, side);
				var canvas = document.createElement('canvas');
				canvas.width = canvas.height = size;
				var ctx = canvas.getContext('2d');
				ctx.fillStyle = '#2a313d';
				ctx.fillRect(0, 0, size, size);
				ctx.drawImage(img, (img.naturalWidth - side) / 2, (img.naturalHeight - side) / 2, side, side, 0, 0, size, size);
				URL.revokeObjectURL(url);
				canvas.toBlob(function (blob) {
					if (!blob) {
						return;
					}
					try {
						var dt = new DataTransfer();
						dt.items.add(new File([blob], 'avatar.jpg', {type: 'image/jpeg'}));
						input.files = dt.files;
					} catch (e) {
						return; // old browser: the original file is uploaded
					}
					if (preview) {
						preview.src = canvas.toDataURL('image/jpeg', 0.85);
					}
				}, 'image/jpeg', 0.9);
			};
			img.onerror = function () { URL.revokeObjectURL(url); };
			img.src = url;
		});
	});
</script>