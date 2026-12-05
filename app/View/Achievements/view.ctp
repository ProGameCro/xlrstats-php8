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
 * @package       app.View.Achievements
 * @since         XLRstats v3.0
 */

$sortedAchievements = array_filter((array)$achievements, 'is_numeric');
arsort($sortedAchievements);

/* Kills needed for a pin, a star and a trophy */
$pinValue = 25;
$starValue = 100;
$trophyValue = 500;
/* Weapons shown as cards; the rest is in a collapsible list */
$shownAchievements = 9;

$counts = function ($kills) use ($pinValue, $starValue, $trophyValue) {
	return array(
		'trophies' => (int)floor($kills / $trophyValue),
		'stars' => (int)floor($kills / $starValue),
		'pins' => (int)floor($kills / $pinValue),
		'progress' => (int)round(($kills % $trophyValue) / ($trophyValue / 100)),
	);
};
$chips = function ($c) {
	return '<span class="ach-chip ach-chip-trophy" title="' . __('Trophies') . '"><i class="icon-trophy"></i>' . $c['trophies'] . '</span>'
		. '<span class="ach-chip" title="' . __('Stars') . '"><i class="icon-star"></i>' . $c['stars'] . '</span>'
		. '<span class="ach-chip" title="' . __('Pins') . '"><i class="icon-pushpin"></i>' . $c['pins'] . '</span>';
};
?>

<?php if (empty($sortedAchievements) || reset($sortedAchievements) <= 0): ?>
	<div class="empty-state">
		<i class="icon-trophy"></i>
		<strong><?php echo __('No achievements yet'); ?></strong>
		<span><?php echo __('Kills with a weapon earn a pin every %s kills, a star every %s and a trophy every %s.', $pinValue, $starValue, $trophyValue); ?></span>
	</div>
<?php return; endif; ?>

<?php
$firstWeapon = key($sortedAchievements);
$firstValue = reset($sortedAchievements);
$first = $counts($firstValue);
?>
<div class="ach-hero">
	<div class="ach-hero-main">
		<span class="ach-label"><?php echo __('Your #1 specialism'); ?></span>
		<h3 class="ach-hero-title"><?php echo h($this->XlrFunctions->getWeaponName($firstWeapon)); ?> <small><?php echo __('Specialist'); ?></small></h3>
		<div class="ach-progress"><span style="width: <?php echo $first['progress']; ?>%"></span></div>
		<div class="ach-meta">
			<strong><?php echo $this->Number->precision($firstValue, 0); ?></strong> <?php echo __('kills'); ?>
			&middot; <strong><?php echo $first['progress']; ?>%</strong> <?php echo __('to the next trophy'); ?>
		</div>
	</div>
	<div class="ach-hero-chips"><?php echo $chips($first); ?></div>
</div>
<p class="ach-help"><i class="icon-info-sign"></i> <?php echo __('A pin for every %s kills, a star for every %s kills and a trophy per %s kills with a weapon.', $pinValue, $starValue, $trophyValue); ?></p>

<?php
$rest = array_slice($sortedAchievements, 1, null, true);
$cards = array_slice($rest, 0, $shownAchievements - 1, true);
$more = array_slice($rest, $shownAchievements - 1, null, true);
$place = 2;
?>
<?php if ($cards): ?>
<div class="ach-grid">
	<?php foreach ($cards as $weapon => $kills): $c = $counts($kills); ?>
	<div class="ach-card<?php echo $kills <= 0 ? ' ach-card-empty' : ''; ?>">
		<div class="ach-card-head">
			<span class="ach-place">#<?php echo $place++; ?></span>
			<span class="ach-card-title"><?php echo h($this->XlrFunctions->getWeaponName($weapon)); ?></span>
			<span class="ach-card-kills"><?php echo $this->Number->precision($kills, 0); ?> <small><?php echo __('kills'); ?></small></span>
		</div>
		<div class="ach-progress"><span style="width: <?php echo $c['progress']; ?>%"></span></div>
		<div class="ach-card-foot">
			<?php echo $chips($c); ?>
			<span class="ach-card-pct"><?php echo $c['progress']; ?>%</span>
		</div>
	</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($more): ?>
<button type="button" class="btn btn-small ach-more-btn" data-toggle="collapse" data-target="#more-achievements">
	<i class="icon-chevron-down"></i> <?php echo __('Show all %d weapons', count($more) + count($cards) + 1); ?>
</button>
<div id="more-achievements" class="collapse">
	<div class="ach-list">
		<?php foreach ($more as $weapon => $kills): $c = $counts($kills); ?>
		<div class="ach-row">
			<span class="ach-place">#<?php echo $place++; ?></span>
			<span class="ach-row-name"><?php echo h($this->XlrFunctions->getWeaponName($weapon)); ?></span>
			<span class="ach-row-chips"><?php echo $chips($c); ?></span>
			<span class="ach-row-kills"><?php echo $this->Number->precision($kills, 0); ?> <small><?php echo __('kills'); ?></small></span>
		</div>
		<?php endforeach; ?>
	</div>
</div>
<?php endif; ?>
