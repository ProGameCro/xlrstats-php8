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
 * @package       app.Plugin.Dashboard.View.PlayerSoldiers
 * @since         XLRstats v3.0
 * @version       0.1
 */
?>
<div class="page-header">
	<h1><?php echo __('Edit Player Soldier'); ?></h1>
</div>
<div class="playerSoldiers form">
<?php echo $this->Form->create('PlayerSoldier'); ?>
	<?php
		echo $this->Form->input('id');
		echo $this->Form->input('user_id', array('label' => __('User')));
		echo $this->Form->input('server_id', array('label' => __('Server')));
		echo $this->Form->input('playerstats_id', array('label' => __('Player stats id')));
	?>
<?php echo $this->Form->end(array('label' => __('Save'), 'class' => 'btn btn-primary')); ?>
</div>
<div class="form-links">
	<?php
	echo $this->Html->link('<i class="icon-arrow-left"></i> ' . __('List Player Soldiers'), array('action' => 'index'), array('class' => 'btn', 'escape' => false));
	echo $this->Form->postLink('<i class="icon-trash"></i> ' . __('Delete'), array('action' => 'delete', $this->Form->value('PlayerSoldier.id')), array('class' => 'btn btn-danger', 'escape' => false), __('Are you sure you want to delete # %s?', $this->Form->value('PlayerSoldier.id')));
	?>
</div>
