<?php
/**
 * Favicon: icons drawn from the text logo (App.logoText) when it is set, else the given icon.
 * $fallback: Html->meta() name of the default icon ('icon' or 'Dashboard.icon')
 */
App::uses('SiteIcon', 'Lib');
if (SiteIcon::available()) {
	$v = SiteIcon::version();
	$base = $this->request->base . '/site-icon/';
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . h($base . '32.png?v=' . $v) . '">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="192x192" href="' . h($base . '192.png?v=' . $v) . '">' . "\n";
	echo '<link rel="apple-touch-icon" sizes="180x180" href="' . h($base . '180.png?v=' . $v) . '">' . "\n";
	echo '<meta name="theme-color" content="#0e1116">' . "\n";
} else {
	echo $this->Html->meta(isset($fallback) ? $fallback : 'icon');
}
