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
 * @package       app.View.Elements
 * @since         XLRstats v3.0
 * @version       0.1
 */

$data = $this->requestAction('penalties/wallofshame/');
$nameTruncation = 30;

//pr($data);
//if (empty($data)) return null;
?>
<div class="award-grid">
<?php foreach ($data as $k => $v): $has = array_key_exists('Player', $v); ?>
	<div class="award-tile award-shame<?php echo $has ? '' : ' award-empty'; ?>">
		<div class="award-medal"><?php echo $this->Html->image('medals/silhouettes/xlr_shame_deaths.png', array('alt' => '')); ?></div>
		<div class="award-title"><?php echo h(__('Most %s', ucwords($k))); ?></div>
		<?php if ($has): ?>
			<div class="award-winner"><?php echo $this->XlrFunctions->playerLink($this->XlrFunctions->stripColors($v['Player']['name']), null, 0, array('client' => isset($v[0]['client_id']) ? $v[0]['client_id'] : '')); ?></div>
			<div class="award-value"><?php echo h($k) . ': ' . $this->Number->precision($v[0]['penalties'], 0); ?></div>
		<?php else: ?>
			<div class="award-winner"><?php echo __('Nobody yet'); ?></div>
			<div class="award-value"><?php echo __('clean server so far'); ?></div>
		<?php endif; ?>
	</div>
<?php endforeach; ?>
</div>
