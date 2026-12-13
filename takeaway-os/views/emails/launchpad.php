<?php
defined('ABSPATH') || exit;
?>
<section class="ttos-card">
    <h2><?php esc_html_e('Test the shop inbox', 'takeaway-os'); ?></h2>
    <?php if ($inbox !== '') : ?>
        <p><?php echo esc_html(sprintf(__('Shop email: %s', 'takeaway-os'), $inbox)); ?></p>
    <?php else : ?>
        <p><?php esc_html_e('Save the shop email in Business details first.', 'takeaway-os'); ?></p>
    <?php endif; ?>
    <?php if (!$ready) : ?>
        <p><?php esc_html_e('The mail connection needs attention from Inkfire before you can send a test.', 'takeaway-os'); ?></p>
    <?php endif; ?>
    <?php if (isset($messages[$result])) : ?>
        <p role="status"><?php echo esc_html($messages[$result]); ?></p>
    <?php endif; ?>
    <div class="ttos-installer-actions">
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="ttos_launchpad_email_test">
            <?php wp_nonce_field('ttos_launchpad_email_test'); ?>
            <button class="ttos-button" type="submit" <?php disabled(!$ready || $inbox === ''); ?>><?php esc_html_e('Send test email', 'takeaway-os'); ?></button>
        </form>
        <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE)); ?>"><?php esc_html_e('Preview templates and view the email log', 'takeaway-os'); ?></a>
    </div>
</section>
