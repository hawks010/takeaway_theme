<?php
defined('ABSPATH') || exit;

$brand = TTOS_Emails::brand();
?>
</td></tr>
<tr><td align="<?php echo esc_attr(is_rtl() ? 'right' : 'left'); ?>" style="padding:20px 24px 24px;border-top:1px solid #e9e4db;background:#faf8f4;color:#3d3933;font-size:14px;line-height:1.6">
    <p style="margin:0;color:#26221d"><strong><?php echo esc_html($brand['name']); ?></strong></p>
    <?php if ($brand['address'] !== '') : ?><p style="margin:2px 0"><?php echo esc_html($brand['address']); ?></p><?php endif; ?>
    <?php if ($brand['phone'] !== '') : ?>
        <p style="margin:2px 0"><a style="color:#28241e;text-decoration:underline" href="<?php echo esc_url('tel:' . preg_replace('/[^+0-9]/', '', $brand['phone'])); ?>"><?php echo esc_html($brand['phone']); ?></a></p>
    <?php endif; ?>
    <?php if ($brand['email'] !== '') : ?>
        <p style="margin:2px 0"><a style="color:#28241e;text-decoration:underline" href="<?php echo esc_url('mailto:' . $brand['email']); ?>"><?php echo esc_html($brand['email']); ?></a></p>
    <?php endif; ?>
</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr>
</table>
</body>
</html>
