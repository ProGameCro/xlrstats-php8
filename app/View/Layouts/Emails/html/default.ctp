<?php
/**
 * HTML e-mail layout (account verification, password reset, test mail).
 *
 * Tables and inline styles only: that is what e-mail programs (Gmail, Outlook, phones) support.
 * Variables from the templates: $emailTitle (heading), $preheader (preview text in the inbox).
 */
App::uses('MailSettings', 'Lib');
$siteName = MailSettings::siteName();
$siteUrl = MailSettings::siteUrl();
$cut = strpos($siteName, '|');
$nameMain = $cut === false ? $siteName : substr($siteName, 0, $cut);
$nameAccent = $cut === false ? '' : substr($siteName, $cut);
$emailTitle = isset($emailTitle) ? $emailTitle : $siteName;
$preheader = isset($preheader) ? $preheader : '';
$font = "'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="dark">
	<meta name="supported-color-schemes" content="dark">
	<title><?php echo h($emailTitle); ?></title>
</head>
<body style="margin:0; padding:0; background-color:#0e1116; -webkit-text-size-adjust:100%;">
	<!-- inbox preview text -->
	<div style="display:none; max-height:0; overflow:hidden; opacity:0; color:#0e1116;"><?php echo h($preheader); ?>&#8199;&#65279;&#847;&#8199;&#65279;&#847;&#8199;&#65279;&#847;</div>

	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#0e1116" style="background-color:#0e1116;">
		<tr>
			<td align="center" style="padding:32px 16px;">
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">

					<!-- site name -->
					<tr>
						<td align="center" style="padding:0 0 24px; font-family:<?php echo $font; ?>;">
							<a href="<?php echo h($siteUrl); ?>" style="text-decoration:none; font-size:30px; line-height:34px; font-weight:800; letter-spacing:0.5px; color:#e8edf3;"><?php echo h($nameMain); ?><span style="color:#f5a711;"><?php echo h($nameAccent); ?></span></a>
							<div style="padding-top:6px; font-size:11px; letter-spacing:3px; text-transform:uppercase; color:#8b96a8;">Real Time Game Stats</div>
						</td>
					</tr>

					<!-- card -->
					<tr>
						<td bgcolor="#161a21" style="background-color:#161a21; border:1px solid #2e3542; border-radius:12px; overflow:hidden;">
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td height="4" bgcolor="#f5a711" style="height:4px; line-height:4px; font-size:0; background-color:#f5a711; border-radius:12px 12px 0 0;">&nbsp;</td>
								</tr>
								<tr>
									<td style="padding:32px 32px 28px; font-family:<?php echo $font; ?>; font-size:15px; line-height:24px; color:#c9d1dc;">
										<h1 style="margin:0 0 16px; font-size:22px; line-height:30px; font-weight:700; color:#e8edf3;"><?php echo h($emailTitle); ?></h1>
										<?php echo $this->fetch('content'); ?>
									</td>
								</tr>
							</table>
						</td>
					</tr>

					<!-- footer -->
					<tr>
						<td align="center" style="padding:24px 16px 0; font-family:<?php echo $font; ?>; font-size:12px; line-height:18px; color:#6c7686;">
							<?php echo __('This e-mail was sent by %s.', '<a href="' . h($siteUrl) . '" style="color:#8b96a8; text-decoration:underline;">' . h($siteName) . '</a>'); ?><br>
							<?php echo __('If you did not ask for it, you can ignore it: nothing will change.'); ?>
						</td>
					</tr>

				</table>
			</td>
		</tr>
	</table>
</body>
</html>
