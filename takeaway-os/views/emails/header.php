<?php
/** @var string $email_heading */
defined('ABSPATH') || exit;

$brand = TTOS_Emails::brand();
?>
<!doctype html>
<html dir="<?php echo esc_attr(is_rtl() ? 'rtl' : 'ltr'); ?>" lang="<?php echo esc_attr(get_bloginfo('language')); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($email_heading); ?></title>
</head>
<body style="margin:0;padding:0;background:#f4f1ec;color:#201d19;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f4f1ec">
<tr><td align="center" style="padding:24px 12px">
<!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background:#fff;color:#201d19">
<tr><td style="height:6px;background:<?php echo esc_attr($brand['primary']); ?>;font-size:0;line-height:0" aria-hidden="true">&nbsp;</td></tr>
<tr><td align="<?php echo esc_attr(is_rtl() ? 'right' : 'left'); ?>" style="padding:24px 24px 14px;border-bottom:1px solid #e9e4db">
    <p style="margin:0;font-size:17px;line-height:1.4;font-weight:bold;color:#201d19"><?php echo esc_html($brand['name']); ?></p>
    <?php if ($brand['logo'] !== '') : ?>
        <img src="<?php echo esc_url($brand['logo']); ?>" alt="" width="112" style="display:block;width:112px;max-width:100%;height:auto;margin-top:10px;border:0">
    <?php endif; ?>
</td></tr>
<tr><td align="<?php echo esc_attr(is_rtl() ? 'right' : 'left'); ?>" class="ttos-mail-content" style="padding:24px;color:#201d19;font-size:16px;line-height:1.6;overflow-wrap:anywhere">
    <h1 class="ttos-mail-heading" style="margin:0 0 18px;color:#201d19;font-family:Arial,Helvetica,sans-serif;font-weight:700;text-shadow:none;font-size:30px;line-height:1.18;letter-spacing:-0.5px"><?php echo esc_html($email_heading); ?></h1>
