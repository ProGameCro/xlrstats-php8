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
 * @package       app.Plugin.Dashboard.View.Home
 * @since         XLRstats v3.0
 * @version       0.1
 */

$serverInfo = $this->requestAction('server_info');
$serverName = $this->XlrFunctions->stripColors($serverInfo['sv_hostname']);
$this->set('title_for_layout', __('%s • XLRstats', $serverName));
?>

<div class="page-header">
	<h1><?php echo h($serverName); ?> <small><?php echo __('Live server status'); ?></small></h1>
</div>
<blockquote><?php echo __('This information is retrieved from the status of the server. Use the menu on the left to modify the server connection settings and XLRstats options.'); ?></blockquote>

<?php ksort($serverInfo); ?>
<?php if (empty($serverInfo)): ?>
	<div class="empty-state">
		<i class="icon-signal"></i>
		<strong><?php echo __('No status available'); ?></strong>
		<span><?php echo __('The server did not answer. Check the status url in the server settings.'); ?></span>
	</div>
<?php else: ?>
<div class="dash-card">
	<dl class="dl-card">
		<?php foreach ($serverInfo as $k => $v): ?>
		<dt><?php echo h($k); ?></dt>
		<dd><?php echo is_scalar($v) ? h($this->XlrFunctions->stripColors((string)$v)) : h(json_encode($v)); ?></dd>
		<?php endforeach; ?>
	</dl>
</div>
<?php endif; ?>
