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
 * @package       app.Plugin.Dashboard.View.AppUsers
 * @since         XLRstats v3.0
 */

App::uses('UserModeration', 'Lib');
$name = $target['AppUser']['username'];
$this->set('title_for_layout', __('Moderate %s • XLRstats', $name));
$current = $restriction ? $restriction['status'] : 'none';
$labels = array('banned' => 'label-important', 'locked' => 'label-warning', 'suspended' => 'label-info');
?>

<div class="page-header">
	<h1><?php echo __('Moderate'); ?> <small><?php echo h($name); ?></small></h1>
</div>

<div class="well moderation-current">
	<?php echo $this->XlrFunctions->avatar($target['AppUser']['id'], $target['AppUser']['email'], 48, array('class' => 'img-polaroid pull-left', 'style' => 'margin-right:12px;')); ?>
	<strong><?php echo h($name); ?></strong> &middot; <?php echo h($target['AppUser']['email']); ?> &middot; <?php echo h($target['Group']['name']); ?><br>
	<?php if ($restriction): ?>
		<span class="label <?php echo $labels[$restriction['status']]; ?>"><?php echo h(UserModeration::$statuses[$restriction['status']]); ?></span>
		<?php if ($restriction['until']) echo h(__('until %s', date('d.m.Y H:i', strtotime($restriction['until'])))); ?>
		<?php if ($restriction['reason'] !== '') echo ' &middot; ' . h($restriction['reason']); ?>
		<small class="muted"><?php echo h(__('(by %s, %s)', $restriction['by'], $restriction['at'])); ?></small>
	<?php else: ?>
		<span class="label label-success"><?php echo __('Active, no restriction'); ?></span>
	<?php endif; ?>
	<div class="clearfix"></div>
</div>

<?php echo $this->Form->create('Moderation', array(
	'url' => array('plugin' => 'dashboard', 'admin' => true, 'controller' => 'app_users', 'action' => 'moderate', $target['AppUser']['id']),
)); ?>
<fieldset>
	<legend><?php echo __('Action'); ?></legend>
	<?php
	$options = array(
		'none' => __('No restriction (lift a ban / lock / suspension)'),
		UserModeration::STATUS_SUSPENDED => __('Suspend - no login for a while'),
		UserModeration::STATUS_LOCKED => __('Lock - no login until an admin unlocks the account'),
		UserModeration::STATUS_BANNED => __('Ban - permanent'),
	);
	foreach ($options as $value => $label) {
		echo '<label class="radio moderation-option"><input type="radio" name="data[Moderation][action]" value="' . h($value) . '"'
			. ($value === $current ? ' checked' : '') . '> ' . h($label) . '</label>';
	}
	$this->Form->unlockField('Moderation.action');
	?>

	<div id="ModerationSuspendFields" class="moderation-suspend">
		<?php
		echo $this->Form->input('duration', array(
			'label' => __('Suspend for'),
			'options' => array('1h' => __('1 hour'), '1d' => __('1 day'), '3d' => __('3 days'), '7d' => __('7 days'), '30d' => __('30 days'), 'custom' => __('until a date...')),
			'default' => '1d',
		));
		echo $this->Form->input('until', array(
			'label' => __('Until'),
			'type' => 'datetime-local',
			'div' => array('id' => 'ModerationUntilDiv'),
			'value' => $restriction && $restriction['until'] ? date('Y-m-d\TH:i', strtotime($restriction['until'])) : date('Y-m-d\TH:i', strtotime('+1 day')),
		));
		?>
	</div>

	<?php
	echo $this->Form->input('reason', array(
		'label' => __('Reason (shown to the user when the login is refused)'),
		'type' => 'textarea',
		'rows' => 2,
		'maxlength' => 500,
		'class' => 'input-xxlarge',
		'value' => $restriction ? $restriction['reason'] : '',
	));
	?>
	<p class="help-block"><?php echo __('A user who is logged in right now is logged out within a minute.'); ?></p>
</fieldset>
<div class="form-actions">
	<button type="submit" class="btn btn-primary"><?php echo __('Save'); ?></button>
	<?php echo $this->Html->link(__('Back to users'), array('action' => 'index'), array('class' => 'btn')); ?>
</div>
<?php echo $this->Form->end(); ?>

<script type="text/javascript">
	$(function () {
		var update = function () {
			var action = $('input[name="data[Moderation][action]"]:checked').val();
			$('#ModerationSuspendFields').toggle(action === 'suspended');
			$('#ModerationUntilDiv').toggle($('#ModerationDuration').val() === 'custom');
		};
		$('input[name="data[Moderation][action]"], #ModerationDuration').on('change', update);
		update();
	});
</script>
