<?php

defined('ABSPATH') || exit;

final class TTOS_Shortcodes {
    public static function hooks(): void {
        add_shortcode('takeaway_menu', array(__CLASS__, 'menu'));
        add_shortcode('takeaway_customer_portal', array(__CLASS__, 'customer_portal'));
        add_shortcode('takeaway_order_tracker', array(__CLASS__, 'order_tracker'));
        add_shortcode('takeaway_delivery_checker', array(__CLASS__, 'delivery_checker'));
        add_shortcode('takeaway_allergens', array(__CLASS__, 'allergens'));
        add_shortcode('takeaway_contact', array(__CLASS__, 'contact'));
        add_shortcode('takeaway_policy', array(__CLASS__, 'policy'));
        add_shortcode('takeaway_policies', array(__CLASS__, 'policies'));
        add_shortcode('takeaway_kitchen_screen', array(__CLASS__, 'kitchen_screen'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('template_redirect', array(__CLASS__, 'tracker_response_headers'));
    }

    public static function assets(): void {
        // frontend.js and frontend.css must load on every public page because
        // the banner and popup are injected via wp_body_open / wp_footer hooks
        // (TTOS_Public_UI), which fire regardless of page content or shortcodes.
        // Making this conditional on shortcode presence would break banner/popup
        // on pages that contain neither shortcode.
        wp_enqueue_style('ttos-frontend', TTOS_URL . 'assets/frontend.css', array(), TTOS_VERSION . '-allergens-1');
        wp_enqueue_script('ttos-frontend', TTOS_URL . 'assets/frontend.js', array(), TTOS_VERSION . '-allergens-1', true);
    }

    /** Site Content reader with plugin-internal safety. */
    private static function sc(string $section, string $key, $fallback = '') {
        if (!class_exists('TTOS_Site_Content')) return $fallback;
        $value = TTOS_Site_Content::get($section, $key, $fallback);
        return ($value === '' || $value === null || $value === array()) ? $fallback : $value;
    }

    /* ------------------------------------------------------------------ *
     * Menu / ordering experience
     * ------------------------------------------------------------------ */

    public static function menu(): string {
        if (!TTOS_WooCommerce::active()) {
            return '<div class="ttos-front-card">WooCommerce is required before the menu can be displayed.</div>';
        }
        $show_search    = self::sc('menu_page', 'show_search', '1') === '1';
        $show_dietary   = self::sc('menu_page', 'show_dietary_filters', '1') === '1';
        $show_allergens = self::sc('menu_page', 'show_allergen_filters', '1') === '1' && taxonomy_exists('ttos_allergen') && TTOS_Feature_Registry::enabled('allergen_filters');
        $show_sticky    = self::sc('menu_page', 'show_sticky_basket', '1') === '1';
        $empty_mode     = (string) self::sc('menu_page', 'empty_categories', 'hide');
        $is_manager     = current_user_can('ttos_manage_menu');

        // Categories, excluding "Uncategorized" from public output, with the
        // product query prepared up-front so empty ones can be hidden.
        $cats = array();
        foreach (TTOS_WooCommerce::get_product_categories() as $cat) {
            if ($cat->slug === 'uncategorized') continue;
            $query = new WP_Query(array(
                'post_type' => 'product', 'posts_per_page' => -1, 'post_status' => 'publish',
                'orderby' => 'menu_order title', 'order' => 'ASC',
                'tax_query' => array(array('taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cat->term_id)),
            ));
            $has = $query->have_posts();
            if (!$has && !($empty_mode === 'admin_helper' && $is_manager)) {
                continue;
            }
            $cats[] = array('term' => $cat, 'query' => $query, 'empty' => !$has);
        }

        $ordering_state = class_exists('TTOS_Operations') ? TTOS_Operations::ordering_state() : array();

        ob_start();
        echo '<div class="ttos-menu-wrap" id="ttos-menu-start">';

        echo '<section class="ttos-menu-ad-strip" aria-label="' . esc_attr__('Menu offers', 'takeaway-os') . '">';
        $offers = array(
            array(__('Tonight\'s favourites', 'takeaway-os'), __('Quick picks from the kitchen', 'takeaway-os'), __('Order now', 'takeaway-os')),
            array(__('Complete the meal', 'takeaway-os'), __('Add sides and drinks in seconds', 'takeaway-os'), __('View add-ons', 'takeaway-os')),
            array(__('Direct-only deals', 'takeaway-os'), __('Rewards and offers land here', 'takeaway-os'), __('See deals', 'takeaway-os')),
        );
        foreach ($offers as $offer) {
            echo '<a class="ttos-menu-ad" href="' . esc_url(home_url('/meal-deals/')) . '"><span aria-hidden="true"></span><strong>' . esc_html($offer[0]) . '</strong><small>' . esc_html($offer[1]) . '</small><b>' . esc_html($offer[2]) . '</b></a>';
        }
        echo '</section>';

        self::menu_ordering_notice($ordering_state);

        // Tools: search + filters.
        if ($show_search || $show_dietary || $show_allergens) {
            echo '<div class="ttos-menu-toolbar">';
            if ($show_search) {
                echo '<label class="ttos-filter-search-wrap"><span class="screen-reader-text">' . esc_html__('Search menu', 'takeaway-os') . '</span>';
                echo '<input type="search" class="ttos-filter-search" placeholder="' . esc_attr__('Search the menu…', 'takeaway-os') . '"></label>';
            }
            if ($show_dietary && taxonomy_exists('ttos_dietary')) {
                $diet_terms = get_terms(array('taxonomy' => 'ttos_dietary', 'hide_empty' => true));
                if (!is_wp_error($diet_terms) && $diet_terms) {
                    echo '<div class="ttos-filter-diets" role="group" aria-label="' . esc_attr__('Dietary filters', 'takeaway-os') . '">';
                    foreach ($diet_terms as $term) {
                        echo '<button type="button" class="ttos-filter-diet" data-diet="' . esc_attr($term->slug) . '" aria-pressed="false">' . esc_html($term->name) . '</button>';
                    }
                    echo '</div>';
                }
            }
            if ($show_allergens) {
                echo '<details class="ttos-filter-allergens"><summary aria-describedby="ttos-allergen-filter-help">' . esc_html__('Hide items by allergen tag', 'takeaway-os') . '</summary><div class="ttos-filter-allergens-list" role="group" aria-label="' . esc_attr__('Recorded allergen tags to hide', 'takeaway-os') . '">';
                foreach (TTOS_WooCommerce::allergen_labels() as $slug => $label) {
                    echo '<label><input type="checkbox" class="ttos-filter-allergen" value="' . esc_attr($slug) . '"> ' . esc_html($label) . '</label>';
                }
                echo '</div></details>';
            }
            echo '</div>';
            if ($show_allergens) {
                echo '<p id="ttos-allergen-filter-help" class="ttos-allergen-filter-help">' . esc_html__('This filter only checks recorded tags. Results may still contain the selected allergens. Check allergen notes and ask the shop about options and extras.', 'takeaway-os') . ' ' . wp_kses_post(TTOS_WooCommerce::allergen_contact_link()) . '</p>';
            }
        }

        if (count($cats) > 1) {
            echo '<button type="button" class="ttos-menu-filter-toggle" aria-expanded="true" aria-controls="ttos-menu-sidebar">' . esc_html__('Hide menu filter', 'takeaway-os') . '</button>';
            echo '<div class="ttos-menu-layout is-filter-open" data-menu-layout>';
            echo '<aside class="ttos-menu-sidebar" id="ttos-menu-sidebar" aria-label="' . esc_attr__('Menu section filter', 'takeaway-os') . '"><div class="ttos-menu-sidebar-inner"><p>' . esc_html__('Browse menu', 'takeaway-os') . '</p><nav class="ttos-menu-side-nav" aria-label="' . esc_attr__('Menu sections', 'takeaway-os') . '">';
            foreach ($cats as $entry) {
                echo '<a href="#ttos-cat-' . esc_attr($entry['term']->term_id) . '">' . esc_html($entry['term']->name) . '</a>';
            }
            echo '</nav></div></aside><div class="ttos-menu-main">';
        }

        // Sticky category navigation.
        if (count($cats) > 1) {
            echo '<nav class="ttos-cat-nav" aria-label="' . esc_attr__('Menu categories', 'takeaway-os') . '"><div class="ttos-cat-nav-row">';
            foreach ($cats as $entry) {
                echo '<a href="#ttos-cat-' . esc_attr($entry['term']->term_id) . '">' . esc_html($entry['term']->name) . '</a>';
            }
            echo '</div></nav>';
        }

        if (!$cats) {
            // No public categories with products: keep the page honest but never leak admin copy.
            if ($is_manager) {
                echo '<div class="ttos-admin-note">' . esc_html__('No menu items are live yet. Add products in Takeaway OS → Menu Builder or create the starter menu in Launchpad. Customers see a friendly message instead of this note.', 'takeaway-os') . '</div>';
            } else {
                echo '<div class="ttos-front-card">' . esc_html__('Our online menu is being updated. Please call us to order.', 'takeaway-os') . '</div>';
            }
        }

        foreach ($cats as $entry) {
            self::category_section($entry['term'], $entry['query'], $entry['empty'], $is_manager);
        }

        if ($show_sticky) self::sticky_cart_bar();
        if (count($cats) > 1) {
            echo '</div></div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    private static function category_section($cat, WP_Query $query, bool $is_empty, bool $is_manager): void {
        echo '<section id="ttos-cat-' . esc_attr($cat->term_id) . '" class="ttos-menu-section">';
        echo '<h2 class="ttos-menu-section-title">' . esc_html($cat->name) . '</h2>';
        if ($cat->description) {
            echo '<p class="ttos-menu-section-desc">' . esc_html($cat->description) . '</p>';
        }
        if ($is_empty) {
            if ($is_manager) {
                echo '<div class="ttos-admin-note">' . esc_html__('Empty category — hidden from customers. Add products or remove the category. (Only staff can see this note.)', 'takeaway-os') . '</div>';
            }
            echo '</section>';
            return;
        }
        echo '<div class="ttos-product-grid">';
        while ($query->have_posts()) {
            $query->the_post();
            self::product_card(get_the_ID());
        }
        wp_reset_postdata();
        echo '</div></section>';
    }

    private static function product_card(int $id): void {
        $price = get_post_meta($id, '_price', true);
        $stock = get_post_meta($id, '_stock_status', true);
        $show_popular = self::sc('menu_page', 'show_popular_badges', '1') === '1';

        $allergens = TTOS_WooCommerce::product_allergen_details($id);
        $groups = TTOS_WooCommerce::get_option_groups($id);
        $diet_slugs = array();
        $diet_names = array();
        if (taxonomy_exists('ttos_dietary')) {
            $slugs = wp_get_object_terms($id, 'ttos_dietary', array('fields' => 'slugs'));
            $names = wp_get_object_terms($id, 'ttos_dietary', array('fields' => 'names'));
            if (!is_wp_error($slugs) && $slugs) $diet_slugs = $slugs;
            if (!is_wp_error($names) && $names) $diet_names = $names;
        }
        $badges_meta = (string) get_post_meta($id, '_ttos_badges', true);

        echo '<article class="ttos-product' . ($stock === 'outofstock' ? ' is-sold' : '') . '" data-title="' . esc_attr(strtolower(get_the_title() . ' ' . wp_strip_all_tags(get_the_excerpt() ?: get_the_content()))) . '" data-allergens="' . esc_attr(implode(',', $allergens['slugs'])) . '" data-diets="' . esc_attr(implode(',', $diet_slugs)) . '">';

        $thumb = get_the_post_thumbnail($id, 'medium_large', array('class' => 'ttos-product-img', 'loading' => 'lazy', 'alt' => get_the_title()));
        if ($thumb) {
            echo '<div class="ttos-product-media">' . $thumb . '</div>';
        } else {
            $legacy = (string) get_post_meta($id, '_ttos_image_url', true);
            if ($legacy !== '') {
                echo '<div class="ttos-product-media"><img class="ttos-product-img" loading="lazy" src="' . esc_url($legacy) . '" alt="' . esc_attr(get_the_title()) . '"></div>';
            } else {
                echo '<div class="ttos-product-media ttos-product-media-empty" aria-hidden="true"><span></span></div>';
            }
        }

        echo '<div class="ttos-product-body">';
        echo '<div class="ttos-product-title"><h3>' . esc_html(get_the_title()) . '</h3><strong class="ttos-product-price">' . (function_exists('wc_price') ? wp_kses_post(wc_price((float) $price)) : '£' . esc_html($price)) . '</strong></div>';

        $chips = array();
        foreach ($diet_names as $i => $name) {
            $slug = $diet_slugs[$i] ?? sanitize_title($name);
            if ($slug === 'popular' && !$show_popular) continue;
            $chips[] = '<span class="ttos-chip ttos-chip-' . esc_attr($slug) . '">' . esc_html($name) . '</span>';
        }
        if ($badges_meta !== '') $chips[] = '<span class="ttos-chip">' . esc_html($badges_meta) . '</span>';
        if ($chips) echo '<p class="ttos-product-chips">' . implode('', $chips) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.

        $excerpt = wp_trim_words(get_the_excerpt() ?: get_the_content(), 18);
        if ($excerpt) echo '<p class="ttos-product-desc">' . esc_html($excerpt) . '</p>';
        echo TTOS_WooCommerce::product_allergen_markup($allergens, (bool) $groups); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in product_allergen_markup.

        if ($stock === 'outofstock') {
            echo '<button class="ttos-order-btn is-disabled" disabled>' . esc_html__('Sold out today', 'takeaway-os') . '</button>';
        } else {
            self::add_to_basket_form($id, $groups, $allergens);
        }
        echo '</div></article>';
    }

    private static function sticky_cart_bar(): void {
        if (!function_exists('WC') || !WC()->cart) return;
        $count = WC()->cart->get_cart_contents_count();
        $subtotal = wp_strip_all_tags(wc_price((float) WC()->cart->get_subtotal()));
        echo '<aside class="ttos-sticky-cart" data-count="' . esc_attr((string) $count) . '"><div class="ttos-sticky-cart-info"><strong>' . esc_html__('Your basket', 'takeaway-os') . '</strong><span>' . esc_html(sprintf(_n('%d item', '%d items', $count, 'takeaway-os'), $count)) . ' · ' . esc_html($subtotal) . '</span></div><a class="ttos-order-btn" href="' . esc_url(wc_get_cart_url()) . '">' . esc_html__('View basket', 'takeaway-os') . '</a></aside>';
    }

    private static function add_to_basket_form(int $product_id, array $groups, array $allergens): void {
        if (class_exists('TTOS_Operations') && !TTOS_Operations::can_accept_menu_orders()) {
            echo '<button type="button" class="ttos-order-btn is-disabled" disabled>' . esc_html__('We’re currently closed', 'takeaway-os') . '</button>';
            return;
        }
        $modal_id = 'ttos-config-modal-' . $product_id . '-' . wp_rand(100, 999);

        if ($groups) {
            $title_id = esc_attr($modal_id) . '-title';
            $allergen_id = $modal_id . '-allergens';
            echo '<button type="button" class="ttos-order-btn ttos-open-config" data-modal="#' . esc_attr($modal_id) . '">' . esc_html__('Customise meal', 'takeaway-os') . '</button>';
            echo '<div class="ttos-modal" id="' . esc_attr($modal_id) . '" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr($title_id) . '" aria-describedby="' . esc_attr($allergen_id) . '" aria-hidden="true"><div class="ttos-modal-backdrop" data-close-modal></div><div class="ttos-modal-panel"><button type="button" class="ttos-modal-close" data-close-modal aria-label="' . esc_attr__('Close meal options', 'takeaway-os') . '">×</button>';
            echo '<p class="ttos-modal-kicker">' . esc_html__('Make it yours', 'takeaway-os') . '</p><h3 id="' . esc_attr($title_id) . '">' . esc_html(get_the_title($product_id)) . '</h3><p class="ttos-muted">Choose how you want it, add a kitchen note, then add it to your basket.</p>';
            echo TTOS_WooCommerce::product_allergen_markup($allergens, true, $allergen_id); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in product_allergen_markup.
        }

        $base_price = (float) get_post_meta($product_id, '_price', true);
        echo '<form class="ttos-config-form" method="post" data-base-price="' . esc_attr((string) $base_price) . '">';
        echo '<input type="hidden" name="add-to-cart" value="' . esc_attr((string) $product_id) . '">';
        echo '<input type="hidden" name="ttos_configured_add" value="1">';
        wp_nonce_field('ttos_configure_product_' . $product_id, 'ttos_config_nonce');
        echo '<div class="ttos-config-main">';
        if ($groups) {
            echo '<div class="ttos-config-fields">';
            TTOS_WooCommerce::render_option_groups($groups);
            echo '</div>';
        }
        echo '<div class="ttos-config-side">';
        echo '<label class="ttos-qty">Qty <input type="number" name="quantity" value="1" min="1" max="20"></label>';
        echo '<label class="ttos-item-note">' . esc_html__('Kitchen note', 'takeaway-os') . ' <textarea name="ttos_item_note" rows="2" placeholder="' . esc_attr__('No onion, sauce separate...', 'takeaway-os') . '"></textarea></label>';
        echo '<div class="ttos-config-total"><span>' . esc_html__('Item total', 'takeaway-os') . '</span><strong></strong></div><button class="ttos-order-btn" type="submit">' . esc_html__('Add to basket', 'takeaway-os') . '</button>';
        echo '</div>';
        echo '</div>';
        if ($groups && class_exists('TTOS_WooCommerce')) {
            TTOS_WooCommerce::render_modal_recommendations($product_id);
        }
        echo '</form>';

        if ($groups) {
            echo '</div></div>';
        }
    }

    private static function menu_ordering_notice(array $state): void {
        if (empty($state) || !empty($state['open'])) {
            return;
        }

        $next = !empty($state['next_open_ts'])
            ? sprintf(__('Next opening time: %s', 'takeaway-os'), wp_date('D j M, H:i', (int) $state['next_open_ts'], wp_timezone()))
            : '';
        $button_label = !empty($state['preorder_enabled']) ? __('Start preorder', 'takeaway-os') : __('View menu', 'takeaway-os');
        $body = !empty($state['preorder_enabled'])
            ? __('You can still plan ahead. Choose a preorder time and we’ll get everything ready when we reopen.', 'takeaway-os')
            : __('We are not taking immediate orders right now. You can still browse the menu while we are closed.', 'takeaway-os');

        echo '<section class="ttos-order-lock" aria-labelledby="ttos-order-lock-title">';
        echo '<p class="ttos-panel-kicker">' . esc_html__('Ordering update', 'takeaway-os') . '</p><h2 id="ttos-order-lock-title">' . esc_html__('We’re currently closed', 'takeaway-os') . '</h2>';
        echo '<p>' . esc_html($body) . '</p>';
        if ($next !== '') {
            echo '<p class="ttos-order-lock-next">' . esc_html($next) . '</p>';
        }
        echo '<a class="ttos-order-btn" href="#ttos-menu-start">' . esc_html($button_label) . '</a>';
        echo '</section>';
    }

    /* ------------------------------------------------------------------ *
     * Delivery checker — honest server-side prefix check, no fake JS.
     * ------------------------------------------------------------------ */

    public static function delivery_checker(): string {
        $trading = TTOS_Settings::get('trading');
        $zone_summary = (string) self::sc('delivery_collection', 'zone_summary', '');
        $min_text = (string) self::sc('delivery_collection', 'min_order_text', '');
        if ($min_text === '' && !empty($trading['min_order'])) {
            $min_text = sprintf(__('Minimum delivery order £%s', 'takeaway-os'), $trading['min_order']);
        }
        $estimate = (string) self::sc('delivery_collection', 'delivery_estimate_text', '');
        if ($estimate === '' && !empty($trading['delivery_time'])) {
            $estimate = sprintf(__('Delivery in around %s minutes', 'takeaway-os'), $trading['delivery_time']);
        }

        $prefixes = class_exists('TTOS_Operations') ? TTOS_Operations::postcode_prefixes() : array();
        $postcode_raw = isset($_GET['postcode']) ? sanitize_text_field(wp_unslash($_GET['postcode'])) : '';
        $postcode = strtoupper(preg_replace('/\s+/', '', $postcode_raw));

        $result_html = '';
        if ($postcode !== '') {
            if (!preg_match('/^[A-Z]{1,2}[0-9][A-Z0-9]?[0-9][A-Z]{2}$/', $postcode) && !preg_match('/^[A-Z]{1,2}[0-9][A-Z0-9]?$/', $postcode)) {
                $result_html = '<div class="ttos-check-result is-unknown" role="status">' . esc_html__('That does not look like a UK postcode — please check and try again.', 'takeaway-os') . '</div>';
            } elseif (!$prefixes) {
                $result_html = '<div class="ttos-check-result is-unknown" role="status">' . esc_html__('We could not check that automatically. Delivery availability is confirmed at checkout, or call us to ask.', 'takeaway-os') . '</div>';
            } else {
                $match = false;
                foreach ($prefixes as $prefix) {
                    if ($prefix !== '' && strpos($postcode, $prefix) === 0) { $match = true; break; }
                }
                if ($match) {
                    $result_html = '<div class="ttos-check-result is-yes" role="status"><strong>' . esc_html(sprintf(__('Good news — we deliver to %s.', 'takeaway-os'), $postcode_raw)) . '</strong>'
                        . ($min_text !== '' ? ' ' . esc_html($min_text) . '.' : '')
                        . ($estimate !== '' ? ' ' . esc_html($estimate) . '.' : '')
                        . ' <a href="' . esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/menu/')) . '">' . esc_html__('Start your order', 'takeaway-os') . '</a></div>';
                } else {
                    $result_html = '<div class="ttos-check-result is-no" role="status"><strong>' . esc_html(sprintf(__('Sorry, %s looks outside our delivery area.', 'takeaway-os'), $postcode_raw)) . '</strong> ' . esc_html__('Collection is always available.', 'takeaway-os') . '</div>';
                }
            }
        }

        ob_start();
        echo '<div class="ttos-delivery-checker">';
        echo '<form class="ttos-delivery-check" method="get" action="">';
        echo '<label for="ttos-check-postcode">' . esc_html__('Enter your postcode', 'takeaway-os') . '</label>';
        echo '<div class="ttos-delivery-check-row"><input type="text" id="ttos-check-postcode" name="postcode" maxlength="9" autocomplete="postal-code" value="' . esc_attr($postcode_raw) . '" placeholder="' . esc_attr__('e.g. MK18 1AA', 'takeaway-os') . '"><button type="submit" class="ttos-order-btn">' . esc_html__('Check', 'takeaway-os') . '</button></div>';
        echo '</form>';
        echo $result_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
        if ($zone_summary !== '') echo '<p class="ttos-check-zone">' . esc_html($zone_summary) . '</p>';
        $bits = array_filter(array($min_text, $estimate, (string) self::sc('delivery_collection', 'free_delivery_text', '')));
        if ($bits) echo '<p class="ttos-check-meta">' . esc_html(implode(' · ', $bits)) . '</p>';
        echo '</div>';
        return ob_get_clean();
    }

    /* ------------------------------------------------------------------ *
     * Utility pages
     * ------------------------------------------------------------------ */

    public static function tracker_response_headers(): void {
        if (!isset($_GET['ttos_order_id']) && !isset($_GET['ttos_key'])) return;
        do_action('litespeed_control_set_nocache', 'Private order tracking');
        nocache_headers();
        header('Referrer-Policy: no-referrer');
    }

    public static function order_tracker(): string {
        $lookup = $_GET['ttos_order_id'] ?? null;
        $key = $_GET['ttos_key'] ?? null;
        $message = '';
        if (isset($lookup) || isset($key)) {
            $message = '<div class="ttos-front-card ttos-tracker-result is-error">' . esc_html__('Tracking is unavailable for this link or order number. Check your order confirmation, sign in to view your orders, or contact the shop.', 'takeaway-os') . '</div>';
            $order_id = is_string($lookup) && ctype_digit($lookup) ? (int) $lookup : 0;
            $order = $order_id && TTOS_WooCommerce::active() ? wc_get_order($order_id) : false;
            if ($order instanceof WC_Order) {
                $guest_key = !$order->get_customer_id() && is_string($key) && $key !== ''
                    && hash_equals($order->get_order_key(), wp_unslash($key));
                if (TTOS_WooCommerce::customer_owns_order($order) || $guest_key) {
                    $message = self::tracker_result($order);
                }
            }
        }
        $help = get_current_user_id()
            ? __('Enter the order number from your account or order confirmation.', 'takeaway-os')
            : __('Use the tracking link on your order confirmation if you checked out as a guest.', 'takeaway-os');
        $intro = '<p>' . esc_html($help) . '</p>';
        if (!get_current_user_id() && TTOS_WooCommerce::active()) {
            $intro .= '<p><a href="' . esc_url(wc_get_page_permalink('myaccount')) . '">' . esc_html__('Sign in to track by order number', 'takeaway-os') . '</a></p>';
        }
        return '<div class="ttos-front-card ttos-tracker"><h2>' . esc_html__('Track your order', 'takeaway-os') . '</h2>' . $intro
            . '<form method="get" class="ttos-tracker-form"><label for="ttos-track-id">' . esc_html__('Order number', 'takeaway-os')
            . '</label><div class="ttos-tracker-row"><input type="text" inputmode="numeric" pattern="[0-9]+" required id="ttos-track-id" name="ttos_order_id"><button type="submit" class="ttos-order-btn">'
            . esc_html__('Track', 'takeaway-os') . '</button></div></form></div>' . $message;
    }

    private static function tracker_result($order): string {
        $collection = TTOS_WooCommerce::order_fulfilment_method($order) === 'collection';
        $steps = array(
            'received'      => __('Order received', 'takeaway-os'),
            'ttos-accepted' => __('Accepted', 'takeaway-os'),
            'ttos-prepping' => __('Preparing', 'takeaway-os'),
            'ttos-ready'    => $collection ? __('Ready for collection', 'takeaway-os') : __('Ready for dispatch', 'takeaway-os'),
        );
        if (!$collection) $steps['ttos-out'] = __('Out for delivery', 'takeaway-os');
        $steps['completed'] = __('Order complete', 'takeaway-os');
        $closed = array(
            'cancelled' => __('Order cancelled', 'takeaway-os'),
            'failed'    => __('Order could not be completed', 'takeaway-os'),
            'refunded'  => __('Order refunded', 'takeaway-os'),
        );
        $stage = TTOS_WooCommerce::kitchen_status($order);
        if (in_array($stage, array('pending', 'processing', 'on-hold'), true)) $stage = 'received';
        $status = $steps[$stage] ?? $closed[$stage] ?? __('Order status unavailable', 'takeaway-os');

        $local_time = str_replace(' ', 'T', (string) $order->get_meta('_ttos_requested_time'));
        $slot = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $local_time, wp_timezone());
        $requested = '';
        if ($slot && $slot->format('Y-m-d\TH:i') === $local_time) {
            $requested = sprintf(
                $collection ? __('Requested collection time %s', 'takeaway-os') : __('Requested delivery time %s', 'takeaway-os'),
                wp_date('D j M, H:i', $slot->getTimestamp(), wp_timezone())
            );
            if ($slot->getTimestamp() > time() && in_array($stage, array('received', 'ttos-accepted'), true)) {
                $status = __('Scheduled', 'takeaway-os');
            }
        }

        $timeline = '';
        if (isset($steps[$stage])) {
            $current = array_search($stage, array_keys($steps), true);
            foreach ($steps as $slug => $label) {
                $state = '';
                if ($slug === $stage) $state = ' class="is-active" aria-current="step"';
                elseif (array_search($slug, array_keys($steps), true) < $current) $state = ' class="is-done"';
                $timeline .= '<li' . $state . '>' . esc_html($label) . '</li>';
            }
            $timeline = '<ol class="ttos-tracker-timeline" aria-label="' . esc_attr__('Order progress', 'takeaway-os') . '">' . $timeline . '</ol>';
        }
        $eta_line = class_exists('TTOS_Delivery_ETA') ? TTOS_Delivery_ETA::tracker_line($order) : '';
        $payment = '';
        if (isset($steps[$stage]) && !TTOS_WooCommerce::has_recorded_payment($order)) {
            $payment = '<p class="ttos-tracker-detail">' . esc_html__('Payment awaiting confirmation.', 'takeaway-os') . '</p>';
        }
        return '<section class="ttos-front-card ttos-tracker-result ttos-tracker-result--found" aria-labelledby="ttos-tracker-order"><h3 id="ttos-tracker-order">'
            . esc_html(sprintf(__('Order #%d', 'takeaway-os'), $order->get_id())) . '</h3><p class="ttos-tracker-status">' . esc_html($status) . '</p>'
            . ($requested !== '' ? '<p class="ttos-tracker-detail">' . esc_html($requested) . '</p>' : '')
            . ($eta_line !== '' ? '<p class="ttos-tracker-detail ttos-tracker-eta">' . esc_html($eta_line) . '</p>' : '') . $payment . $timeline
            . '<a class="ttos-order-btn ttos-tracker-refresh" href="' . esc_url(TTOS_WooCommerce::order_tracking_url($order)) . '">'
            . esc_html__('Refresh status', 'takeaway-os') . '</a>'
            . TTOS_Order_Experience::feedback($order) . '</section>';
    }

    public static function allergens(): string {
        $content = '';
        if (class_exists('TTOS_Site_Content')) {
            $policy = TTOS_Site_Content::get('policies', 'allergens', array());
            if (is_array($policy) && trim((string) ($policy['content'] ?? '')) !== '') {
                $content = self::policy(array('key' => 'allergens'));
            }
        }
        if ($content === '') {
            $content = '<p>' . esc_html__('Please check each menu item for allergen details and contact the restaurant before ordering if you have a serious allergy.', 'takeaway-os') . '</p>';
        }
        $phone = (string) self::sc('business_info', 'phone', TTOS_Settings::get('business', 'phone'));
        $links = '';
        $section = 0;
        $content = preg_replace_callback('/<h2>(.*?)<\/h2>/s', static function ($match) use (&$links, &$section) {
            $id = 'allergen-section-' . ++$section;
            $links .= '<li><a href="#' . esc_attr($id) . '">' . esc_html(wp_strip_all_tags($match[1])) . '</a></li>';
            return '<h2 id="' . esc_attr($id) . '" tabindex="-1">' . $match[1] . '</h2>';
        }, $content);
        $nav = $links !== '' ? '<nav class="ttos-policies__nav" aria-label="' . esc_attr__('Allergen information sections', 'takeaway-os') . '"><ul>' . $links . '</ul></nav>' : '';
        $out = '<div class="ttos-policies ttos-allergens-page">' . $nav . '<div class="ttos-policies__content">' . $content;
        if ($phone !== '') {
            $out .= '<p class="ttos-allergens-call"><a class="ttos-order-btn" href="tel:' . esc_attr(preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html(sprintf(__('Allergy question? Call %s', 'takeaway-os'), $phone)) . '</a></p>';
        }
        return $out . '</div></div>';
    }

    public static function contact(): string {
        $intro = (string) self::sc('contact_map', 'intro', '');
        $business = class_exists('TTOS_Site_Content') ? TTOS_Site_Content::get('business_info') : array();
        $address = array();
        foreach (array('address_1', 'address_2', 'town', 'county', 'postcode') as $key) {
            if (!empty($business[$key])) $address[] = $business[$key];
        }
        $phone = (string) ($business['phone'] ?? '');
        $email = (string) ($business['email'] ?? '');
        $whatsapp = (string) ($business['whatsapp'] ?? '');
        $parking = (string) self::sc('contact_map', 'parking_note', '');
        $access = (string) self::sc('contact_map', 'accessibility_note', '');

        $provider = (string) self::sc('contact_map', 'map_provider', 'osm');
        $lat = (string) self::sc('contact_map', 'lat', '');
        $lng = (string) self::sc('contact_map', 'lng', '');
        $gmaps = (string) self::sc('contact_map', 'google_maps_url', '');

        ob_start();
        echo '<div class="ttos-contact-page">';
        if ($intro !== '') echo '<div class="ttos-contact-intro">' . wp_kses_post(wpautop($intro)) . '</div>';
        echo '<div class="ttos-contact-cols">';
        echo '<div class="ttos-front-card">';
        if ($address) echo '<address class="ttos-contact-address">' . esc_html(implode("\n", $address)) . '</address>';
        echo '<ul class="ttos-contact-links">';
        if ($phone !== '') echo '<li><a href="tel:' . esc_attr(preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html($phone) . '</a></li>';
        if ($whatsapp !== '') echo '<li><a href="' . esc_url('https://wa.me/' . preg_replace('/[^0-9]/', '', $whatsapp)) . '" rel="noopener noreferrer" target="_blank">' . esc_html__('WhatsApp us', 'takeaway-os') . '</a></li>';
        if ($email !== '') echo '<li><a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a></li>';
        echo '</ul>';
        if ($parking !== '') echo '<p class="ttos-contact-note"><strong>' . esc_html__('Parking:', 'takeaway-os') . '</strong> ' . esc_html($parking) . '</p>';
        if ($access !== '') echo '<p class="ttos-contact-note"><strong>' . esc_html__('Accessibility:', 'takeaway-os') . '</strong> ' . esc_html($access) . '</p>';

        // Opening hours summary.
        if (class_exists('TTOS_Site_Content')) {
            $days = TTOS_Site_Content::get('opening_times', 'days', array());
            $rows = array();
            foreach (array('monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed', 'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun') as $key => $label) {
                $day = $days[$key] ?? array();
                if (($day['closed'] ?? '0') === '1') $rows[$label] = __('Closed', 'takeaway-os');
                elseif (!empty($day['open']) && !empty($day['close'])) $rows[$label] = $day['open'] . ' – ' . $day['close'];
            }
            if ($rows) {
                echo '<h3 class="ttos-contact-hours-title">' . esc_html__('Opening times', 'takeaway-os') . '</h3><ul class="ttos-contact-hours">';
                foreach ($rows as $label => $value) echo '<li><span>' . esc_html($label) . '</span><strong>' . esc_html($value) . '</strong></li>';
                echo '</ul>';
            }
        }
        echo '</div>';

        if ($provider === 'osm' && $lat !== '' && $lng !== '') {
            $lat_f = (float) $lat; $lng_f = (float) $lng;
            $bbox = sprintf('%F,%F,%F,%F', $lng_f - 0.004, $lat_f - 0.002, $lng_f + 0.004, $lat_f + 0.002);
            $src = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox) . '&layer=mapnik&marker=' . rawurlencode($lat_f . ',' . $lng_f);
            echo '<div class="ttos-contact-map"><iframe title="' . esc_attr__('Map', 'takeaway-os') . '" src="' . esc_url($src) . '" loading="lazy"></iframe></div>';
        } elseif ($gmaps !== '') {
            echo '<div class="ttos-contact-map ttos-contact-map-link"><a class="ttos-order-btn" href="' . esc_url($gmaps) . '" rel="noopener noreferrer" target="_blank">' . esc_html__('Open map & directions', 'takeaway-os') . '</a></div>';
        }
        echo '</div></div>';
        return ob_get_clean();
    }

    public static function policies(): string {
        $labels = array(
            'privacy' => __('Privacy', 'takeaway-os'), 'cookies' => __('Cookies', 'takeaway-os'),
            'terms' => __('Terms and conditions', 'takeaway-os'), 'delivery' => __('Delivery', 'takeaway-os'),
            'refunds' => __('Refunds and cancellations', 'takeaway-os'), 'accessibility' => __('Accessibility', 'takeaway-os'),
        );
        $nav = '';
        $sections = '';
        foreach ($labels as $id => $label) {
            $nav .= '<li><a href="#' . esc_attr($id) . '">' . esc_html($label) . '</a></li>';
            $sections .= '<section id="' . esc_attr($id) . '" tabindex="-1"><h2>' . esc_html($label) . '</h2>'
                . self::policy(array('key' => $id)) . '</section>';
        }
        return '<div class="ttos-policies"><nav class="ttos-policies__nav" aria-label="' . esc_attr__('Policy sections', 'takeaway-os')
            . '"><ul>' . $nav . '</ul></nav><div class="ttos-policies__content">' . $sections . '</div></div>';
    }

    /**
     * Policy page body from Site Content. Customers see the policy text;
     * editors also see a review reminder. Never overwrites page content —
     * pages only hold this shortcode.
     */
    public static function policy($atts): string {
        $atts = shortcode_atts(array('key' => ''), $atts, 'takeaway_policy');
        $key = sanitize_key($atts['key']);
        $valid = array('privacy', 'cookies', 'terms', 'refunds', 'delivery', 'allergens', 'accessibility', 'hygiene', 'contact_details');
        if (!in_array($key, $valid, true) || !class_exists('TTOS_Site_Content')) return '';
        $policy = TTOS_Site_Content::get('policies', $key, array());
        if (!is_array($policy)) return '';
        $content = trim((string) ($policy['content'] ?? ''));

        // Substitute CRM tokens with live business data so policy pages update
        // automatically when business details are filled in via Site Content.
        if (class_exists('TTOS_Site_Content')) {
            $business = TTOS_Site_Content::get('business_info');
            $biz_address = implode(', ', array_filter(array(
                (string) ($business['address_1'] ?? ''),
                (string) ($business['address_2'] ?? ''),
                (string) ($business['town'] ?? ''),
                (string) ($business['county'] ?? ''),
                (string) ($business['postcode'] ?? ''),
            )));
            $tokens = array(
                '{business_name}' => (string) ($business['business_name'] ?? get_bloginfo('name')),
                '{phone}'         => (string) ($business['phone'] ?? ''),
                '{email}'         => (string) ($business['email'] ?? ''),
                '{address}'       => $biz_address ?: get_bloginfo('name'),
                '{website}'       => esc_url(home_url('/')),
            );
            $content = str_replace(array_keys($tokens), array_values($tokens), $content);
        }

        // Convert lightweight markdown — escape captures before inserting into tags (XSS prevention).
        $heading = $key === 'allergens' ? 'h2' : 'h3';
        $subheading = $key === 'allergens' ? 'h3' : 'h4';
        $content = preg_replace_callback('/^## (.+)$/m', static function ($m) use ($heading) { return '<' . $heading . '>' . esc_html($m[1]) . '</' . $heading . '>'; }, $content);
        $content = preg_replace_callback('/^### (.+)$/m', static function ($m) use ($subheading) { return '<' . $subheading . '>' . esc_html($m[1]) . '</' . $subheading . '>'; }, $content);
        if ($key === 'allergens') {
            $content = preg_replace_callback('/^1\. [^\r\n]+(?:\R[0-9]+\. [^\r\n]+)+/m', static function ($m) {
                $items = preg_split('/\R[0-9]+\. /', substr($m[0], 3));
                return '<ol><li>' . implode('</li><li>', array_map('esc_html', $items)) . '</li></ol>';
            }, $content);
        }
        $content = preg_replace_callback('/\*\*(.+?)\*\*/', function ($m) { return '<strong>' . esc_html($m[1]) . '</strong>'; }, $content);

        $out = '<div class="ttos-policy">';
        if (current_user_can('ttos_manage_settings')) {
            $out .= '<div class="ttos-admin-note">' . esc_html__('Starter content only. Review before production. Edit in Takeaway OS → Site Content → Policies. (Only staff see this note.)', 'takeaway-os') . '</div>';
        }
        $out .= $content !== '' ? wp_kses_post(wpautop($content)) : '<p>' . esc_html__('This policy is being prepared. Please contact us with any questions.', 'takeaway-os') . '</p>';

        // Business details block where it belongs.
        if ($key === 'contact_details' || $key === 'hygiene') {
            $business = TTOS_Site_Content::get('business_info');
            $rows = array(
                __('Business name', 'takeaway-os') => (string) ($business['business_name'] ?? ''),
                __('Trading name', 'takeaway-os') => (string) ($business['trading_name'] ?? ''),
                __('Address', 'takeaway-os') => implode(', ', array_filter(array($business['address_1'] ?? '', $business['address_2'] ?? '', $business['town'] ?? '', $business['county'] ?? '', $business['postcode'] ?? ''))),
                __('Phone', 'takeaway-os') => (string) ($business['phone'] ?? ''),
                __('Email', 'takeaway-os') => (string) ($business['email'] ?? ''),
                __('Company number', 'takeaway-os') => (string) ($business['company_number'] ?? ''),
                __('VAT number', 'takeaway-os') => (string) ($business['vat_number'] ?? ''),
                __('Food hygiene rating', 'takeaway-os') => (string) ($business['hygiene_rating'] ?? ''),
            );
            $rows = array_filter($rows);
            if ($rows) {
                $out .= '<h3>' . esc_html__('Business details', 'takeaway-os') . '</h3><ul class="ttos-policy-details">';
                foreach ($rows as $label => $value) {
                    $out .= '<li><span>' . esc_html($label) . '</span><strong>' . esc_html($value) . '</strong></li>';
                }
                $out .= '</ul>';
            }
        }
        return $out . '</div>';
    }

    /* ------------------------------------------------------------------ *
     * Existing account/kitchen shortcodes
     * ------------------------------------------------------------------ */

    public static function customer_portal(): string {
        if (!is_user_logged_in()) {
            $business = class_exists('TTOS_Site_Content') ? TTOS_Site_Content::get('business_info') : array();
            $socials  = class_exists('TTOS_Site_Content') ? TTOS_Site_Content::get('social_links') : array();
            $name     = (string) ($business['business_name'] ?? get_bloginfo('name'));
            $phone    = (string) ($business['phone'] ?? '');
            $email    = (string) ($business['email'] ?? '');
            $address  = implode(', ', array_filter(array(
                $business['address_1'] ?? '',
                $business['address_2'] ?? '',
                $business['town'] ?? '',
                $business['county'] ?? '',
                $business['postcode'] ?? '',
            )));
            $login = wp_login_form(array(
                'echo'           => false,
                'form_id'        => 'ttos-account-loginform',
                'label_username' => __('Email or username', 'takeaway-os'),
                'label_password' => __('Password', 'takeaway-os'),
                'label_remember' => __('Keep me signed in', 'takeaway-os'),
                'label_log_in'   => __('Log in', 'takeaway-os'),
                'redirect'       => get_permalink(),
            ));

            ob_start();
            echo '<section class="ttos-account-auth" aria-label="' . esc_attr__('Customer account access', 'takeaway-os') . '">';
            echo '<aside class="ttos-account-auth-brand"><p class="ttos-panel-kicker">' . esc_html__('Order direct', 'takeaway-os') . '</p><h2>' . esc_html__('Your takeaway account', 'takeaway-os') . '</h2><p>' . esc_html__('Save details, check recent orders and get back to the food faster next time.', 'takeaway-os') . '</p>';
            echo '<div class="ttos-account-auth-contact">';
            if ($phone !== '') {
                echo '<a href="tel:' . esc_attr(preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html($phone) . '</a>';
            }
            if ($email !== '') {
                echo '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>';
            }
            if ($address !== '') {
                echo '<span>' . esc_html($address) . '</span>';
            }
            echo '</div>';
            if (is_array($socials) && $socials) {
                echo '<div class="ttos-account-auth-socials" aria-label="' . esc_attr__('Social links', 'takeaway-os') . '">';
                foreach ($socials as $label => $url) {
                    if (!$url) continue;
                    echo '<a href="' . esc_url((string) $url) . '" target="_blank" rel="noopener noreferrer">' . esc_html(ucfirst(str_replace(array('_', '-'), ' ', (string) $label))) . '</a>';
                }
                echo '</div>';
            }
            echo '<strong>' . esc_html($name) . '</strong></aside>';

            echo '<div class="ttos-account-auth-forms">';
            echo '<div class="ttos-account-auth-card"><p class="ttos-panel-kicker">' . esc_html__('Welcome back', 'takeaway-os') . '</p><h3>' . esc_html__('Log in', 'takeaway-os') . '</h3>' . $login . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_login_form returns core-generated form markup.
            echo '<div class="ttos-account-auth-card"><p class="ttos-panel-kicker">' . esc_html__('New here?', 'takeaway-os') . '</p><h3>' . esc_html__('Create an account', 'takeaway-os') . '</h3>';
            if (get_option('users_can_register')) {
                echo '<form class="ttos-account-register" method="post" action="' . esc_url(site_url('wp-login.php?action=register', 'login_post')) . '">';
                echo '<label>' . esc_html__('Username', 'takeaway-os') . '<input type="text" name="user_login" autocomplete="username" required></label>';
                echo '<label>' . esc_html__('Email address', 'takeaway-os') . '<input type="email" name="user_email" autocomplete="email" required></label>';
                echo '<input type="hidden" name="redirect_to" value="' . esc_url(get_permalink()) . '">';
                echo '<button type="submit" class="ttos-order-btn">' . esc_html__('Create account', 'takeaway-os') . '</button>';
                echo '<p>' . esc_html__('We will email your password setup link after registration.', 'takeaway-os') . '</p></form>';
            } else {
                echo '<p>' . esc_html__('Online registration is currently switched off. Call or email us and we can help with your account.', 'takeaway-os') . '</p>';
                echo '<div class="ttos-account-auth-contact">';
                if ($phone !== '') {
                    echo '<a href="tel:' . esc_attr(preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html__('Call the restaurant', 'takeaway-os') . '</a>';
                }
                if ($email !== '') {
                    echo '<a href="mailto:' . esc_attr($email) . '">' . esc_html__('Email us', 'takeaway-os') . '</a>';
                }
                echo '</div>';
            }
            echo '</div></div></section>';
            return ob_get_clean();
        }
        ob_start();
        echo '<div class="ttos-portal"><h2>My orders</h2>';
        if (TTOS_WooCommerce::active()) {
            $orders = wc_get_orders(array('type' => 'shop_order', 'customer_id' => get_current_user_id(), 'limit' => 10));
            if ($orders) {
                echo '<div class="ttos-order-list">';
                foreach ($orders as $order) {
                    echo '<div class="ttos-front-card"><strong>#' . esc_html($order->get_id()) . '</strong><span>' . esc_html(wc_get_order_status_name(TTOS_WooCommerce::kitchen_status($order))) . '</span><b>' . wp_kses_post($order->get_formatted_order_total()) . '</b></div>';
                }
                echo '</div>';
            } else echo '<p>No orders yet.</p>';
        }
        if (TTOS_Feature_Registry::enabled('loyalty') && class_exists('TTOS_Features')) echo do_shortcode('[takeaway_rewards]');
        self::sticky_cart_bar();
        echo '</div>';
        return ob_get_clean();
    }

    public static function kitchen_screen(): string {
        if (!current_user_can('ttos_view_orders') || !TTOS_WooCommerce::active()) return '';
        $orders = wc_get_orders(array('type' => 'shop_order', 'limit' => 15, 'status' => array('processing','ttos-accepted','ttos-prepping','ttos-ready')));
        ob_start();
        echo '<div class="ttos-kitchen-screen"><h2>Takeaway Tickets</h2>';
        foreach ($orders as $order) {
            echo '<div class="ttos-kitchen-ticket"><h3>#' . esc_html($order->get_id()) . ' · ' . esc_html(wc_get_order_status_name(TTOS_WooCommerce::kitchen_status($order))) . '</h3><ul>';
            foreach ($order->get_items() as $item) echo '<li>' . esc_html($item->get_quantity()) . ' × ' . esc_html($item->get_name()) . '</li>';
            echo '</ul></div>';
        }
        self::sticky_cart_bar();
        echo '</div>';
        return ob_get_clean();
    }
}
