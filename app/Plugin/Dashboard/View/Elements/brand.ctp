<?php
/**
 * Site logo for the login / register pages and the Dashboard: the text logo (App.logoText in
 * security.php, the part from the first "|" in the accent color) or the XLRstats logo image.
 *
 * $size: 'large' (login box) or 'small' (Dashboard navigation bar)
 */
$size = isset($size) ? $size : 'large';
$logoText = (string)Configure::read('App.logoText');
if ($logoText !== '') {
	$cut = strpos($logoText, '|');
	$html = '<span class="brand-text brand-' . $size . '">' . h($cut === false ? $logoText : substr($logoText, 0, $cut))
		. ($cut === false ? '' : '<span class="brand-accent">' . h(substr($logoText, $cut)) . '</span>') . '</span>';
	if ($size === 'large') {
		$html .= '<span class="brand-sub">Real Time Game Stats</span>';
	}
} else {
	$html = $size === 'large'
		? $this->Html->image('logo.png', array('alt' => 'XLRstats'))
		: $this->Html->image('Dashboard.admin-logo.png', array('alt' => 'XLRstats'));
}
echo $this->Html->link($html, $size === 'large' ? '/' : '/dashboard', array(
	'escapeTitle' => false,
	'class' => 'brand-link brand-link-' . $size . ($size === 'small' ? ' logo pull-left' : ''),
	'title' => $logoText !== '' ? $logoText : 'XLRstats',
));
