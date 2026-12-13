<?php
defined('ABSPATH') || exit;

$labels = array(
    'customer' => __('Customer', 'takeaway-os'),
    'shop' => __('Shop', 'takeaway-os'),
    'marketing' => __('Marketing', 'takeaway-os'),
    'test' => __('Test', 'takeaway-os'),
    'accepted' => __('Accepted by mail transport', 'takeaway-os'),
    'failed' => __('Handoff failed', 'takeaway-os'),
    'waiting' => __('Awaiting mail handoff', 'takeaway-os'),
);
$smtp = TTOS_Plugin_Checker::status(TTOS_Plugin_Checker::plugins()['smtp2go']);
?>
<section class="ttos-card">
    <h2><?php esc_html_e('Delivery setup', 'takeaway-os'); ?></h2>
    <p><?php echo esc_html(sprintf(__('SMTP2GO plugin: %s. Verify the sending domain and use one active mail provider.', 'takeaway-os'), $smtp)); ?></p>
    <?php if (!TTOS_Setup_Health::mail_transport_ready()) : ?>
        <p><strong><?php esc_html_e('Mail needs a verified sender and an active connection before launch.', 'takeaway-os'); ?></strong></p>
    <?php endif; ?>
    <p><a href="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-setup-health')); ?>"><?php esc_html_e('Open Setup Health and the test email tool', 'takeaway-os'); ?></a></p>
    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <input type="hidden" name="action" value="ttos_email_settings">
        <?php wp_nonce_field('ttos_email_settings'); ?>
        <label><input type="checkbox" name="tracking_updates" value="yes" <?php checked(get_option(self::UPDATES), 'yes'); ?>>
            <?php esc_html_e('Email customers when a collection is ready or a delivery is on its way', 'takeaway-os'); ?>
        </label>
        <button type="submit" class="button button-primary"><?php esc_html_e('Save notifications', 'takeaway-os'); ?></button>
        <?php if (self::request('updated') === '1') : ?><p role="status"><?php esc_html_e('Notification settings saved.', 'takeaway-os'); ?></p><?php endif; ?>
    </form>
</section>

<section class="ttos-card">
    <h2><?php esc_html_e('Template preview', 'takeaway-os'); ?></h2>
    <p><?php esc_html_e('The preview uses saved storefront branding and sample details. Use WooCommerce Email settings for subjects, recipients and order email content.', 'takeaway-os'); ?></p>
    <form action="<?php echo esc_url(admin_url('admin.php')); ?>" method="get">
        <input type="hidden" name="page" value="<?php echo esc_attr(self::PAGE); ?>">
        <label for="ttos-mail-sample"><?php esc_html_e('Message', 'takeaway-os'); ?></label>
        <select id="ttos-mail-sample" name="sample">
            <?php foreach ($samples as $key => $title) : ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($sample, $key); ?>><?php echo esc_html($title); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="button"><?php esc_html_e('Show preview', 'takeaway-os'); ?></button>
    </form>
    <iframe title="<?php esc_attr_e('Branded email preview', 'takeaway-os'); ?>" src="<?php echo esc_url($preview); ?>" sandbox
        style="display:block;width:100%;height:570px;border:1px solid #c8c3ba;background:#f4f1ec;margin-top:16px"></iframe>
</section>

<section class="ttos-card" id="mail-log">
    <h2><?php esc_html_e('Email log', 'takeaway-os'); ?></h2>
    <?php if ($shop_issue) : ?>
        <p role="alert"><strong><?php esc_html_e('A new-order email failed or is overdue. Check the order board for any tickets the shop missed.', 'takeaway-os'); ?></strong>
            <a href="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-orders')); ?>"><?php esc_html_e('Open orders', 'takeaway-os'); ?></a></p>
    <?php endif; ?>
    <p><?php esc_html_e('Handoffs are kept for 30 days. Check provider activity for delivered, deferred or bounced messages.', 'takeaway-os'); ?></p>
    <form action="<?php echo esc_url(admin_url('admin.php') . '#mail-log'); ?>" method="get" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
        <input type="hidden" name="page" value="<?php echo esc_attr(self::PAGE); ?>">
        <label><?php esc_html_e('Audience', 'takeaway-os'); ?><br>
            <select name="audience"><option value=""><?php esc_html_e('All audiences', 'takeaway-os'); ?></option>
            <?php foreach (TTOS_Mail_Log::GROUPS as $key) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($audience, $key); ?>><?php echo esc_html($labels[$key]); ?></option><?php endforeach; ?>
            </select>
        </label>
        <label><?php esc_html_e('Handoff', 'takeaway-os'); ?><br>
            <select name="outcome"><option value=""><?php esc_html_e('All outcomes', 'takeaway-os'); ?></option>
            <?php foreach (TTOS_Mail_Log::OUTCOMES as $key) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($outcome, $key); ?>><?php echo esc_html($labels[$key]); ?></option><?php endforeach; ?>
            </select>
        </label>
        <label><?php esc_html_e('Order ID', 'takeaway-os'); ?><br><input name="order_id" type="number" min="1" inputmode="numeric" value="<?php echo $order_id ? esc_attr((string) $order_id) : ''; ?>"></label>
        <button type="submit" class="button"><?php esc_html_e('Filter log', 'takeaway-os'); ?></button>
    </form>
    <?php if (!TTOS_Mail_Log::ready()) : ?>
        <p role="alert"><?php esc_html_e('The email log is unavailable. Ask your site administrator to check the database setup.', 'takeaway-os'); ?></p>
    <?php elseif (!$logs) : ?>
        <p><?php esc_html_e('No handoffs match these filters.', 'takeaway-os'); ?></p>
    <?php else : ?>
        <div style="overflow-x:auto;margin-top:12px">
            <table class="widefat striped">
            <caption class="screen-reader-text"><?php esc_html_e('Recent email handoffs', 'takeaway-os'); ?></caption>
            <thead><tr>
                <th scope="col"><?php esc_html_e('Time (UTC)', 'takeaway-os'); ?></th>
                <th scope="col"><?php esc_html_e('Audience', 'takeaway-os'); ?></th>
                <th scope="col"><?php esc_html_e('Message', 'takeaway-os'); ?></th>
                <th scope="col"><?php esc_html_e('Order', 'takeaway-os'); ?></th>
                <th scope="col"><?php esc_html_e('Handoff', 'takeaway-os'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach (array_slice($logs, 0, 25) as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row['occurred_at']); ?></td>
                    <td><?php echo esc_html($labels[$row['audience']] ?? $row['audience']); ?></td>
                    <td><?php echo esc_html(ucfirst(str_replace(array('_', '-'), ' ', $row['event']))); ?></td>
                    <td><?php echo (int) $row['order_id'] ? esc_html('#' . $row['order_id']) : '—'; ?></td>
                    <td><?php echo esc_html($labels[$row['outcome']] ?? $row['outcome']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            </table>
        </div>
        <?php
        $filter = array_filter(array('audience' => $audience, 'outcome' => $outcome, 'order_id' => $order_id));
        if ($page > 1) : ?>
            <a class="button" href="<?php echo esc_url(add_query_arg($filter + array('mail_page' => $page - 1), $link) . '#mail-log'); ?>"><?php esc_html_e('Previous page', 'takeaway-os'); ?></a>
        <?php endif;
        if ($more) : ?>
            <a class="button" href="<?php echo esc_url(add_query_arg($filter + array('mail_page' => $page + 1), $link) . '#mail-log'); ?>"><?php esc_html_e('Next page', 'takeaway-os'); ?></a>
        <?php endif; ?>
    <?php endif; ?>
</section>
