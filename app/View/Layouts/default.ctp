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
 * @package       app.Layouts
 * @since         XLRstats v3.0
 * @version       0.1
 */
?>
<!DOCTYPE html>
<!--[if lt IE 7]>      <html class="no-js lt-ie9 lt-ie8 lt-ie7"> <![endif]-->
<!--[if IE 7]>         <html class="no-js lt-ie9 lt-ie8"> <![endif]-->
<!--[if IE 8]>         <html class="no-js lt-ie9"> <![endif]-->
<!--[if gt IE 8]><!--> <html class="no-js"> <!--<![endif]-->
	<head>
		<?php echo $this->Html->charset();?>
		<!--[if IE]>
		<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
		<![endif]-->
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?php echo h($title_for_layout); ?></title>
		<?php
		echo $this->element('favicon', array('fallback' => 'icon')); // favicon from the text logo

		echo $this->Html->css('xlrstats.generic');
		echo $this->Html->css('xlrstats.responsive'); // tablet / phone layout (shared by all themes)

		echo $this->fetch('meta');
		echo $this->fetch('css');

		echo $this->Html->script('jquery-3.7.1.min');
		echo $this->Html->script('jquery-migrate-3.4.1.min'); //jQuery library
		echo $this->Html->script('jquery.dataTables.min'); //dataTables jQuery plugin
		echo $this->Html->script('paging'); // bootstrap pagination plugin for dataTables
		echo $this->Html->script('bootstrap.min'); //twitter bootstrap scripts
		echo $this->Html->script('touch-tooltips'); // no sticky tooltips on touch screens
		/* If we use cookies we must ask user permission by European law */
		if (Configure::read('options.must_accept_cookies')) {
			echo $this->Html->script('jquery.cookie.js');
			echo $this->Html->script('jquery.cookiecuttr.js');
		};

		//To work with less files, uncomment two lines below and comment out the xlrstats.generic.css line above (echo $this->Html->css('xlrstats.generic');)
		//echo $this->Html->css('less/xlrstats.generic.less?', 'stylesheet/less');
		//echo $this->Html->script('less.min'); //Just for development

		echo $this->fetch('script');
		echo $this->Html->script('highcharts-theme'); // chart colors of the active theme (no-op by default)

		?>
		<script type='text/javascript'>
			$(document).ready(function() {
				// wide tables scroll inside their own box on small screens (see xlrstats.responsive.css)
				$('table.table').not('.table-responsive-wrap table.table, .dataTables_wrapper table.table').wrap('<div class="table-responsive-wrap"></div>');
				$(document).on('ajaxComplete', function () {
					$('table.table').not('.table-responsive-wrap table.table, .dataTables_wrapper table.table').wrap('<div class="table-responsive-wrap"></div>');
				});
				// menu button shows an X while the collapsed menu is open
				$('.nav-collapse').on('show.bs.collapse hide.bs.collapse', function (e) {
					if (e.target === this) {
						$('.btn-navbar').toggleClass('is-open', e.type === 'show');
					}
				});
				$('[rel=tooltip]').tooltip();
				$('[rel=popover]').popover();

				// "Connect" button: the link itself joins the server (e.g. cod4://ip:port) when the game
				// handles such links; "/connect ip:port" is copied as well, for the game console
				$(document).on('click', '.server-connect', function (e) {
					var $btn = $(this), text = $btn.attr('data-connect'), steam = $btn.attr('data-direct') === '1';
					if (!steam) {
						e.preventDefault();
					}
					var done = function () {
						var label = $btn.find('.server-connect-label'), old = label.text();
						label.text(steam ? 'Joining...' : 'Copied!');
						setTimeout(function () { label.text(old); }, 3000);
					};
					if (steam) {
						// no prompt window on top of the game
						if (navigator.clipboard && window.isSecureContext) {
							navigator.clipboard.writeText(text).then(done, done);
						} else {
							done();
						}
						return;
					}
					if (navigator.clipboard && window.isSecureContext) {
						navigator.clipboard.writeText(text).then(done, function () { window.prompt('Copy:', text); });
					} else {
						var t = $('<textarea>').val(text).css({position: 'fixed', top: 0, opacity: 0}).appendTo('body');
						t[0].select();
						try { document.execCommand('copy') ? done() : window.prompt('Copy:', text); } catch (err) { window.prompt('Copy:', text); }
						t.remove();
					}
				});
			});
		</script>
	</head>

	<body>
		<?php
		if (Configure::read('options.must_accept_cookies') == true) {
		$cookiePolicyLink = $this->Html->link('read our cookie policy here', array('plugin' => null, 'controller' => 'pages', 'action' => 'display', 'server' => Configure::read('server_id'), 'cookiepolicy'));
		echo $this->Html->scriptBlock("
			$(document).ready(function () {
				$.cookieCuttr({
					cookieAnalytics: false,
					cookieDeclineButton: true,
					cookieCutter: true,
					cookieDisable: '.uses-cookie',
					cookieMessage: 'We use cookies to make this website work and to track visits. You can {{cookiePolicyLink}}. ',
					cookiePolicyLink: '$cookiePolicyLink'
					});
				});
		");
		} ?>

		<?php echo $this->element('google-analytics'); ?>

		<!--[if lt IE 7]>
		<p class="chromeframe">You are using an outdated browser. <a href="http://browsehappy.com/">Upgrade your browser today</a> or <a href="http://www.google.com/chromeframe/?redirect=true">install Google Chrome Frame</a> to better experience this site.</p>
		<![endif]-->

		<!-- Main Container -->
		<div class="container boxed">

			<div class="row">
				<div class="span4">
					<span class="logo">
						<?php
						// App.logoText (security.php) replaces the logo image with text,
						// the part from the first "|" on is shown in the accent color
						$logoText = (string)Configure::read('App.logoText');
						if ($logoText !== '') {
							$cut = strpos($logoText, '|');
							$logoHtml = '<span class="logo-text">' . h($cut === false ? $logoText : substr($logoText, 0, $cut))
								. ($cut === false ? '' : '<span class="logo-text-accent">' . h(substr($logoText, $cut)) . '</span>')
								. '</span><span class="logo-sub">Real Time Game Stats</span>';
							echo $this->Html->link($logoHtml, '/', array('escape' => false, 'class' => 'logo-link', 'title' => $logoText));
						} else {
							echo $this->Html->link($this->Html->image('logo.png', array(
								'alt' => 'XLRstats', )),
								'/', array(
									'escape' => false
							));
						}
						?>
					</span>
				</div>
				<div class="span8"><?php echo $this->element('login'); ?></div>
			</div>

			<!-- Navigation -->
			<?php echo $this->element('menu'); ?>
			<!-- /Navigation End -->

			<!-- Carousel -->
			<?php
			/**
			 * Display carousel if current page is home page
			 */
			if ($this->XlrFunctions->isHome()) {
				echo $this->element('carousel');
			}
			?>
			<!-- /Carousel End -->

			<!-- ServerInfoBlock -->
			<?php
			/**
			 * Display compact server name if current page is not home page
			 */
			if (!$this->XlrFunctions->isHome()) {
				echo $this->element('server_info', array(
					'serverNameBig' => false,
					'serverNameCompact' => true,
					'serverStats' => false,
				));
			}
			?>
			<!-- /ServerInfoBlock End -->

			<?php
			/**
			 * Show all available flash messages
			 */
			echo $this->TwitterBootstrap->flashes(array('closable' => true));
			/**
			 * Auth messages
			 */
			echo $this->Session->flash('auth', array('params' => array('class' => 'alert alert-error')));
			?>

			<?php echo $this->fetch('content'); ?>

			<!-- Footer -->
			<footer class="footer footer-slim stretch">
				<div class="container">
					<p class="text-center">
						<small>&copy; 2005-<?php echo max(2027, (int)date('Y')) ?>
							<?php echo $this->Html->link('XLRstats', 'http://www.xlrstats.com', array('target' => '_blank', 'rel' => 'noopener')); ?>
							&middot; <a rel="license noopener" href="http://creativecommons.org/licenses/by-nc-sa/3.0/" target="_blank">CC BY-NC-SA 3.0</a></small>
					</p>
				</div>
			</footer>
			<!-- /Footer End -->

		<?php
		//echo $this->element('sql_dump');
		echo $this->Js->writeBuffer(); // Write cached scripts
		?>

		</div>
		<!-- /Main Container End -->
	</body>
</html>
