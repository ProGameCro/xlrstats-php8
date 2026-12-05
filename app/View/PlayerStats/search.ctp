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
 * @package       app.View.PlayerStats
 * @since         XLRstats v3.0
 */
$this->set('title_for_layout', __('Player search'));
$count = count($result);
?>
<div class="search-page">
	<div class="search-hero">
		<h1 class="search-title"><?php echo __('Find a player'); ?></h1>
		<?php
		echo $this->Form->create('PlayerStat', array('url' => '/' . Configure::read('server_id') . '/player_stats/search', 'class' => 'search-big'));
		echo '<i class="icon-search"></i>';
		echo $this->Form->input('q', array(
			'label' => false,
			'div' => false,
			'value' => $searchData,
			'placeholder' => __('Player name...'),
			'autocomplete' => 'off',
			'autofocus' => true,
		));
		echo $this->Form->button(__('Search'), array('type' => 'submit', 'class' => 'btn search-big-btn'));
		echo $this->Form->end();
		?>
		<?php if ($searchData !== ''): ?>
			<p class="search-summary">
				<?php echo $count
					? __n('%d player found for "%s"', '%d players found for "%s"', $count, $count, h($searchData))
					: __('No players found for "%s"', h($searchData)); ?>
				<?php if ($count >= 60) echo ' &middot; ' . __('showing the best 60, type more of the name'); ?>
			</p>
		<?php endif; ?>
	</div>

	<?php if ($searchData === ''): ?>
		<div class="search-empty"><i class="icon-search"></i><?php echo __('Type (a part of) a player name and press Search.'); ?></div>
	<?php elseif (!$count): ?>
		<div class="search-empty"><i class="icon-frown"></i><?php echo __('Check the spelling, or search for a shorter part of the name.'); ?></div>
	<?php else: ?>
		<div class="search-results">
			<?php foreach ($result as $i => $row):
				$stat = $row['PlayerStat'];
				$kills = (int)$stat['kills'];
				$deaths = (int)$stat['deaths'];
				$ratio = $deaths > 0 ? $kills / $deaths : $kills;
				$url = array('controller' => 'player_stats', 'action' => 'view', 'server' => Configure::read('server_id'), $stat['id']);
				$lastSeen = !empty($row['Player']['time_edit']) ? date('d.m.Y', (int)$row['Player']['time_edit']) : '';
				?>
				<a class="search-card" href="<?php echo $this->Html->url($url); ?>">
					<span class="search-card-rank">#<?php echo $i + 1; ?></span>
					<span class="search-card-name"><?php echo $this->XlrFunctions->playerAvatar($stat['id']); ?><span><?php echo h($this->XlrFunctions->stripColors($row['Player']['name'])); ?></span></span>
					<?php if ($lastSeen !== ''): ?>
						<span class="search-card-seen"><i class="icon-time"></i> <?php echo h($lastSeen); ?></span>
					<?php endif; ?>
					<span class="search-card-stats">
						<span><strong><?php echo $this->Number->format($stat['skill'], array('places' => 0, 'before' => null, 'thousands' => '.')); ?></strong><small><?php echo __('Skill'); ?></small></span>
						<span><strong><?php echo $kills; ?></strong><small><?php echo __('Kills'); ?></small></span>
						<span><strong><?php echo $deaths; ?></strong><small><?php echo __('Deaths'); ?></small></span>
						<span><strong><?php echo number_format($ratio, 2); ?></strong><small>K/D</small></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
