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
<?php $this->set('title_for_layout', __('Player Soldiers • XLRstats')); ?>
<div class="page-header">
	<h1><?php echo __('Player Soldiers'); ?> <small><?php echo __('Website users linked to their player on a server'); ?></small></h1>
</div>
<blockquote><?php
	echo __('Link a website user to a player so the personal tab shows his own stats.');
	echo $this->Html->link('<i class="icon-plus"></i> ' . __('New Player Soldier'), array('action' => 'add'), array('class' => 'btn btn-success btn-small', 'escape' => false));
?></blockquote>

<?php if (empty($playerSoldiers)): ?>
	<div class="empty-state">
		<i class="icon-user"></i>
		<strong><?php echo __('No player soldiers yet'); ?></strong>
	</div>
<?php else: ?>
<table class="table table-hover">
	<thead>
		<tr>
			<th><?php echo $this->Paginator->sort('id', __('Id')); ?></th>
			<th><?php echo $this->Paginator->sort('user_id', __('User')); ?></th>
			<th><?php echo $this->Paginator->sort('server_id', __('Server')); ?></th>
			<th><?php echo $this->Paginator->sort('playerstats_id', __('Player')); ?></th>
			<th><?php echo __('Actions'); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ($playerSoldiers as $playerSoldier): $id = $playerSoldier['PlayerSoldier']['id']; ?>
		<tr>
			<td><?php echo h($id); ?></td>
			<td><?php echo h($playerSoldier['AppUser']['username']); ?></td>
			<td><?php echo h($this->XlrFunctions->stripColors((string)$playerSoldier['Server']['servername'])); ?></td>
			<td><?php echo h($playerSoldier['PlayerStat']['Player']['name']); ?></td>
			<td>
				<?php
				echo $this->Html->link('<i class="icon-eye-open"></i>', array('action' => 'view', $id), array('class' => 'btn btn-mini btn-success', 'escape' => false, 'rel' => 'tooltip', 'data-original-title' => __('View')));
				echo $this->Html->link('<i class="icon-pencil"></i>', array('action' => 'edit', $id), array('class' => 'btn btn-mini btn-primary', 'escape' => false, 'rel' => 'tooltip', 'data-original-title' => __('Edit')));
				echo $this->Form->postLink('<i class="icon-trash"></i>', array('action' => 'delete', $id), array('class' => 'btn btn-mini btn-danger', 'escape' => false, 'rel' => 'tooltip', 'data-original-title' => __('Delete')), __('Are you sure you want to delete # %s?', $id));
				?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<div class="paging-row">
	<span class="paging-info"><?php echo $this->Paginator->counter(array('format' => __('Showing {:start} to {:end} of {:count} entries'))); ?></span>
	<?php if ($this->Paginator->hasPage(2)): ?>
	<div class="pagination"><ul>
		<?php
		echo $this->Paginator->prev('&larr;', array('tag' => 'li', 'escape' => false), '<span>&larr;</span>', array('tag' => 'li', 'class' => 'disabled', 'escape' => false));
		echo $this->Paginator->numbers(array('tag' => 'li', 'separator' => '', 'currentTag' => 'span', 'currentClass' => 'active'));
		echo $this->Paginator->next('&rarr;', array('tag' => 'li', 'escape' => false), '<span>&rarr;</span>', array('tag' => 'li', 'class' => 'disabled', 'escape' => false));
		?>
	</ul></div>
	<?php endif; ?>
</div>
<?php endif; ?>
<script>$(function () { $('[rel=tooltip]').tooltip(); });</script>
