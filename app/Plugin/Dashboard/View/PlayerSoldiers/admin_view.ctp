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
<?php $id = $playerSoldier['PlayerSoldier']['id']; ?>
<div class="page-header">
	<h1><?php echo __('Player Soldier'); ?> <small>#<?php echo h($id); ?></small></h1>
</div>
<div class="dash-card">
	<dl class="dl-card">
		<dt><?php echo __('User'); ?></dt>
		<dd><?php echo h($playerSoldier['AppUser']['username']); ?></dd>
		<dt><?php echo __('Server'); ?></dt>
		<dd><?php echo h($this->XlrFunctions->stripColors((string)$playerSoldier['Server']['servername'])); ?></dd>
		<dt><?php echo __('Player'); ?></dt>
		<dd><?php echo h($playerSoldier['PlayerStat']['Player']['name']); ?></dd>
	</dl>
</div>
<div class="form-links">
	<?php
	echo $this->Html->link('<i class="icon-arrow-left"></i> ' . __('List Player Soldiers'), array('action' => 'index'), array('class' => 'btn', 'escape' => false));
	echo $this->Html->link('<i class="icon-pencil"></i> ' . __('Edit'), array('action' => 'edit', $id), array('class' => 'btn btn-primary', 'escape' => false));
	echo $this->Form->postLink('<i class="icon-trash"></i> ' . __('Delete'), array('action' => 'delete', $id), array('class' => 'btn btn-danger', 'escape' => false), __('Are you sure you want to delete # %s?', $id));
	?>
</div>
