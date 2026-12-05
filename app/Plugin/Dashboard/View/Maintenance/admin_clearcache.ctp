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
 * @package       app.Plugin.Dashboard.View.Maintenance
 * @since         XLRstats v3.0
 * @version       0.1
 */

App::uses('ClearCache', 'ClearCache.Lib');

Configure::write('Cache.disable', true);
$ClearCache = new ClearCache();

error_reporting(0);
$output = $ClearCache->run();

$this->set('title_for_layout', __('Maintenance • XLRstats'));
$deleted = (array)$output['files']['deleted'];
$errors = (array)$output['files']['error'];
?>
<div class="page-header">
	<h1><?php echo __('Cache cleared'); ?> <small><?php echo __('%d files deleted', count($deleted)); ?></small></h1>
</div>
<?php if ($errors): ?>
	<div class="alert alert-error"><?php echo __('%d files could not be deleted: app/tmp must be writable by the web server.', count($errors)); ?></div>
<?php else: ?>
	<div class="alert alert-success"><?php echo __('The cache is empty, XLRstats builds it again on the next page views.'); ?></div>
<?php endif; ?>
<div class="dash-grid">
	<div class="dash-card">
		<h3><?php echo __('Deleted cache files'); ?></h3>
		<?php if ($deleted): ?><pre class="file-list"><?php echo h(implode("\n", array_map('strval', $deleted))); ?></pre><?php else: ?><p><?php echo __('None'); ?></p><?php endif; ?>
	</div>
	<div class="dash-card">
		<h3><?php echo __('Could not delete'); ?></h3>
		<?php if ($errors): ?><pre class="file-list"><?php echo h(implode("\n", array_map('strval', $errors))); ?></pre><?php else: ?><p><?php echo __('None'); ?></p><?php endif; ?>
	</div>
	<div class="dash-card">
		<h3><?php echo __('Cleared cache engines'); ?></h3>
		<?php if ($output['engines']): ?><pre class="file-list"><?php echo h(print_r($output['engines'], true)); ?></pre><?php else: ?><p><?php echo __('None'); ?></p><?php endif; ?>
	</div>
</div>
<div class="form-links">
	<?php echo $this->Html->link('<i class="icon-arrow-left"></i> ' . __('Back to Maintenance'), array('action' => 'index'), array('class' => 'btn', 'escape' => false)); ?>
</div>
