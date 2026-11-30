<?php
/**
 * Body of an e-mail with a call to action button (see Layouts/Emails/html/default.ctp).
 * $paragraphs (html, already escaped), $button, $url, $note
 */
$font = "'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
foreach ($paragraphs as $p) {
	echo '<p style="margin:0 0 14px;">' . $p . '</p>';
}
?>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0 22px;">
	<tr>
		<td align="center" bgcolor="#f5a711" style="border-radius:8px; background-color:#f5a711;">
			<a href="<?php echo h($url); ?>" target="_blank" style="display:inline-block; padding:14px 30px; font-family:<?php echo $font; ?>; font-size:16px; font-weight:700; color:#111111; text-decoration:none; border-radius:8px;"><?php echo h($button); ?></a>
		</td>
	</tr>
</table>
<?php if (!empty($note)): ?>
<p style="margin:0 0 18px; font-size:13px; line-height:20px; color:#8b96a8;"><?php echo h($note); ?></p>
<?php endif; ?>
<p style="margin:0; padding-top:16px; border-top:1px solid #2e3542; font-size:12px; line-height:18px; color:#6c7686;">
	<?php echo __('Button not working? Copy this link into your browser:'); ?><br>
	<a href="<?php echo h($url); ?>" style="color:#4fb3ff; word-break:break-all;"><?php echo h($url); ?></a>
</p>
