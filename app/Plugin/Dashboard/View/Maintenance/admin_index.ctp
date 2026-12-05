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

$this->set('title_for_layout', __('Maintenance • XLRstats'));
?>

<div class="page-header">
	<h1><?php echo __('Maintenance'); ?> <small><?php echo __('Tasks that can resolve issues where XLRstats might behave strangely'); ?></small></h1>
</div>

<div class="dash-grid">
	<div class="dash-card">
		<span class="dash-card-icon"><i class="icon-refresh"></i></span>
		<h3><?php echo __('Clear cache'); ?></h3>
		<p><?php echo __('Clearing the cache may help to solve errors after changes or updates to the XLRstats installation.'); ?></p>
		<?php
		// POST (with the CSRF token of the Security component) instead of a plain link
		echo $this->Form->postLink(
			'<i class="icon-trash"></i> ' . __('Clear cache'),
			array(
				'controller' => 'maintenance',
				'action' => 'admin_clearcache'
			),
			array(
				'class' => 'btn btn-primary',
				'escape' => false
			)
		);
		?>
	</div>
</div>
