<?php
/** @var WC_Order $order */
defined('ABSPATH') || exit;
$title = sprintf(__('Receipt for order #%s', 'takeaway-theme'), $order->get_order_number());
$store_address = WC()->countries->get_formatted_address(array(
    'address_1' => WC()->countries->get_base_address(),
    'address_2' => WC()->countries->get_base_address_2(),
    'city' => WC()->countries->get_base_city(),
    'postcode' => WC()->countries->get_base_postcode(),
    'country' => WC()->countries->get_base_country(),
));
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo esc_html($title); ?></title>
    <style>
        body{font:1rem/1.55 system-ui,sans-serif;color:#181818;background:#f6f5f2;margin:0;padding:1rem}
        main{box-sizing:border-box;max-width:48rem;margin:1rem auto;padding:clamp(1rem,5vw,3rem);background:#fff;border:1px solid #ddd}
        header{border-bottom:1px solid #ddd;padding-bottom:1rem;margin-bottom:1.5rem}
        nav{display:flex;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem}
        a,button{color:#212121}button{font:inherit;padding:.6rem 1rem;cursor:pointer;background:#f6f5f2;border:1px solid #666;border-radius:.35rem}
        table{width:100%;border-collapse:collapse}td,th{text-align:start;padding:.55rem .4rem;border-bottom:1px solid #ddd}
        td:last-child,th:last-child{text-align:end}caption{text-align:start;font-weight:700;margin-bottom:.5rem}
        h1{line-height:1.1}dl{display:grid;grid-template-columns:max-content 1fr;gap:.3rem 1rem}dd{margin:0}
        @media print{body{padding:0;background:#fff}main{margin:0;max-width:none;border:0;padding:0}nav{display:none}}
    </style>
</head>
<body>
<main>
    <nav>
        <a href="<?php echo esc_url($order->get_view_order_url()); ?>"><?php esc_html_e('Back to order', 'takeaway-theme'); ?></a>
        <button type="button" id="print-receipt"><?php esc_html_e('Print or save as PDF', 'takeaway-theme'); ?></button>
    </nav>
    <header>
        <strong><?php echo esc_html(get_bloginfo('name')); ?></strong>
        <?php if ($store_address !== '') : ?><div><?php echo wp_kses_post($store_address); ?></div><?php endif; ?>
        <h1><?php echo esc_html($title); ?></h1>
        <dl>
            <dt><?php esc_html_e('Order placed', 'takeaway-theme'); ?></dt>
            <dd><?php echo esc_html($order->get_date_created() ? wc_format_datetime($order->get_date_created()) : ''); ?></dd>
            <?php if ($order->get_date_paid()) : ?>
                <dt><?php esc_html_e('Paid on', 'takeaway-theme'); ?></dt><dd><?php echo esc_html(wc_format_datetime($order->get_date_paid())); ?></dd>
            <?php endif; ?>
            <dt><?php esc_html_e('Customer', 'takeaway-theme'); ?></dt><dd><?php echo esc_html($order->get_formatted_billing_full_name()); ?></dd>
            <?php foreach (['branch'=>'Branch','table'=>'Table'] as $field=>$label) : if ($value=$order->get_meta('_ttos_'.$field)) : ?>
              <dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd>
            <?php endif; endforeach; ?>
        </dl>
    </header>
    <table>
        <caption><?php esc_html_e('Order items and totals', 'takeaway-theme'); ?></caption>
        <thead><tr><th scope="col"><?php esc_html_e('Item', 'takeaway-theme'); ?></th><th scope="col"><?php esc_html_e('Qty', 'takeaway-theme'); ?></th><th scope="col"><?php esc_html_e('Amount', 'takeaway-theme'); ?></th></tr></thead>
        <tbody>
            <?php foreach ($order->get_items() as $item) : ?>
                <tr><th scope="row"><?php echo esc_html($item->get_name()); ?></th><td><?php echo esc_html((string) $item->get_quantity()); ?></td><td><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></td></tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <?php foreach ($order->get_order_item_totals() as $row) : ?>
                <tr><th scope="row" colspan="2"><?php echo wp_kses_post($row['label']); ?></th><td><?php echo wp_kses_post($row['value']); ?></td></tr>
            <?php endforeach; ?>
        </tfoot>
    </table>
</main>
<script>document.getElementById('print-receipt').addEventListener('click', function () { window.print(); });</script>
</body>
</html>
