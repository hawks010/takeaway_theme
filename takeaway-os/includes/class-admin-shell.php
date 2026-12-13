<?php

defined('ABSPATH') || exit;

final class TTOS_Admin_Shell {
    public static function primary_items(): array {
        return array(
            array('slug' => 'takeaway-os', 'label' => 'Dashboard', 'cap' => 'ttos_access'),
            array('slug' => 'takeaway-os-launchpad', 'label' => 'Shop setup', 'cap' => 'ttos_modules'),
            array('slug' => 'takeaway-os-client-intake', 'label' => 'Client intake', 'cap' => 'ttos_modules'),
            array('slug' => 'takeaway-os-setup-health', 'label' => 'Setup Health', 'cap' => 'ttos_modules'),
            array('slug' => 'takeaway-os-emails', 'label' => 'Emails', 'cap' => 'ttos_manage_settings'),
            array('slug' => 'takeaway-os-menu', 'label' => 'Menu', 'cap' => 'ttos_manage_menu'),
            array('slug' => 'takeaway-os-orders', 'label' => 'Orders', 'cap' => 'ttos_view_orders'),
            array('slug' => 'takeaway-os-kitchen', 'label' => 'Takeaway Tickets', 'cap' => 'ttos_view_orders'),
            array('slug' => 'takeaway-os-customers', 'label' => 'Customers / CRM', 'cap' => 'ttos_view_reports'),
            array('slug' => 'takeaway-os-reports', 'label' => 'Reports', 'cap' => 'ttos_view_reports'),
            array('slug' => 'takeaway-os-site-content', 'label' => 'Site Content', 'cap' => 'ttos_manage_settings'),
            array('slug' => 'takeaway-os-delivery', 'label' => 'Delivery', 'cap' => 'ttos_manage_settings'),
            array('slug' => 'takeaway-os-payments', 'label' => 'Payments', 'cap' => 'ttos_manage_settings'),
            array('slug' => 'takeaway-os-settings', 'label' => 'Settings / Branding', 'cap' => 'ttos_manage_settings'),
            array('slug' => 'takeaway-os-modules', 'label' => 'Add-ons', 'cap' => 'ttos_modules'),
            array('slug' => 'takeaway-os-features', 'label' => 'Feature Builder', 'cap' => 'ttos_modules'),
            array('slug' => 'takeaway-os-operations', 'label' => 'Operations', 'cap' => 'ttos_manage_settings'),
            array('slug' => 'takeaway-os-golive', 'label' => 'Go Live', 'cap' => 'ttos_modules'),
            array('slug' => 'takeaway-os-production', 'label' => 'Production Tools', 'cap' => 'ttos_modules'),
        );
    }

    public static function current_page(): string {
        return isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'takeaway-os';
    }

    private static $framed = false;

    /** Owner-facing CRM view each legacy screen belongs to (also the Back target). */
    public static function crm_view(string $page): string {
        $target = array('takeaway-os-features' => 'addons', 'takeaway-os-modules' => 'addons',
            'takeaway-os-customers' => !empty($_GET['campaigns']) ? 'marketing' : 'customers',
            'takeaway-os-reports' => 'overview', 'takeaway-os-menu' => 'menu',
            'takeaway-os-kitchen' => 'orders', 'takeaway-os-orders' => 'orders',
            'takeaway-os-site-content' => 'content');
        return $target[$page] ?? 'settings';
    }

    /** Legacy screens drawn inside the same frame as the CRM: sidebar, title, Back and a sticky Save bar. */
    public static function framed(): bool {
        // Off until the frame's own CSS and JS ship, so a partial deploy never changes these screens.
        return class_exists('TTOS_Manager_Preview') && TTOS_Manager_Preview::primary()
            && is_readable(TTOS_DIR . 'assets/admin-frame.css') && is_readable(TTOS_DIR . 'assets/admin-frame.js');
    }

    private static function render_frame_start(string $title, string $subtitle, string $active): void {
        self::$framed = true;
        $business = TTOS_Settings::business_profile();
        $branding = TTOS_Settings::get('branding');
        $logo_id = (int) ($branding['logo_id'] ?? 0);
        $logo = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium') : '';
        $shop = (string) ($business['restaurant_name'] ?? '') ?: get_bloginfo('name');
        $town = (string) ($business['town'] ?? '');
        $brand = sanitize_hex_color($branding['primary'] ?? '') ?: '#253f33';
        $view = self::crm_view($active);
        $crm = admin_url('admin.php?page=takeaway-os');
        $groups = array(
            'Service' => array(
                array('orders', 'Orders', TTOS_Manager_Preview::permission()),
                array('menu', 'Menu', class_exists('TTOS_Manager_Menu') && TTOS_Manager_Menu::permission()),
            ),
            'Business' => array(
                array('customers', 'Customers', TTOS_Manager_Preview::customer_permission()),
                array('marketing', 'Marketing', TTOS_Manager_Preview::customer_permission()),
                array('overview', 'Reports', TTOS_Manager_Preview::customer_permission()),
                array('content', 'Content', TTOS_Manager_Preview::website_permission()),
            ),
            'Shop' => array(
                array('addons', 'Add-ons', class_exists('TTOS_Feature_Registry') && TTOS_Feature_Registry::can_view_addons()),
                array('settings', 'Settings', true),
            ),
        );
        $labels = array('orders' => 'Orders', 'menu' => 'Menu', 'customers' => 'Customers', 'marketing' => 'Marketing',
            'overview' => 'Reports', 'content' => 'Content', 'addons' => 'Add-ons', 'settings' => 'Settings');

        echo '<div class="ttos-frame" style="--shop:' . esc_attr($brand) . '">';
        echo '<aside class="ttos-frame-side" id="ttos-frame-side"><div class="ttos-frame-brand">';
        echo $logo ? '<img src="' . esc_url($logo) . '" alt="">' : '<span aria-hidden="true"></span>';
        echo '<b>' . esc_html($shop) . '</b><small>Takeaway OS</small></div><nav aria-label="Takeaway OS">';
        foreach ($groups as $group => $items) {
            $items = array_filter($items, static function ($item) { return $item[2]; });
            if (!$items) continue;
            echo '<p>' . esc_html($group) . '</p>';
            foreach ($items as $item) {
                $current = $item[0] === $view;
                echo '<a href="' . esc_url($crm . '#' . $item[0]) . '"' . ($current ? ' aria-current="true"' : '') . '>' . esc_html($item[1]) . '</a>';
            }
        }
        if (current_user_can('ttos_modules')) {
            echo '<details class="ttos-frame-staff"><summary>Inkfire setup</summary>';
            foreach (self::primary_items() as $item) {
                if (!empty($item['cap']) && !current_user_can($item['cap'])) continue;
                $slug = sanitize_key((string) $item['slug']);
                echo '<a href="' . esc_url(admin_url('admin.php?page=' . $slug)) . '"' . ($slug === $active ? ' aria-current="page"' : '') . '>' . esc_html((string) $item['label']) . '</a>';
            }
            echo '</details>';
        }
        echo '</nav></aside>';
        echo '<div class="ttos-frame-work"><header class="ttos-frame-top">';
        echo '<button type="button" class="ttos-frame-menu" aria-controls="ttos-frame-side" aria-expanded="false" aria-label="Open navigation"><span aria-hidden="true"></span></button>';
        echo '<a class="ttos-frame-back" href="' . esc_url($crm . '#' . $view) . '"><span aria-hidden="true">←</span> ' . esc_html($labels[$view] ?? 'Settings') . '</a>';
        echo '<div class="ttos-frame-title"><h1>' . esc_html($title) . '</h1><span>' . esc_html(implode(' · ', array_filter(array($shop, $town)))) . '</span></div>';
        echo '<a class="ttos-frame-site" href="' . esc_url(home_url('/')) . '">Back to website</a>';
        echo '</header><main class="ttos-frame-main" id="ttos-frame-main" tabindex="-1">';
        if ($subtitle !== '') echo '<p class="ttos-frame-intro">' . esc_html($subtitle) . '</p>';
        echo '<div class="ttos-frame-alerts" role="alert" aria-live="assertive"></div>';
    }

    public static function render_start(array $args): void {
        $title = isset($args['title']) ? (string) $args['title'] : '';
        $subtitle = isset($args['subtitle']) ? (string) $args['subtitle'] : '';
        $eyebrow = isset($args['eyebrow']) ? (string) $args['eyebrow'] : 'Takeaway OS';
        $active = isset($args['active']) ? sanitize_key((string) $args['active']) : self::current_page();
        $view_url = array_key_exists('view_url', $args) ? (string) $args['view_url'] : home_url('/');
        $view_label = isset($args['view_label']) ? (string) $args['view_label'] : 'View site ↗';
        $view_target = isset($args['view_target']) ? (string) $args['view_target'] : '_blank';
        $view_rel = isset($args['view_rel']) ? (string) $args['view_rel'] : 'noreferrer noopener';

        if (self::framed()) {
            self::render_frame_start($title, $subtitle, $active);
            echo '<div class="ttos-wrap"><div class="ttos-shell ttos-admin-shell">';
            if (!empty($args['secondary_nav']) && is_array($args['secondary_nav'])) {
                self::render_secondary_nav($args['secondary_nav'], array(
                    'label' => isset($args['secondary_nav_label']) ? (string) $args['secondary_nav_label'] : 'Sections',
                    'aria_label' => isset($args['secondary_nav_aria_label']) ? (string) $args['secondary_nav_aria_label'] : 'Sections',
                ));
            }
            return;
        }
        echo '<div class="ttos-wrap"><div class="ttos-shell ttos-admin-shell">';
        echo '<div class="ttos-top ttos-admin-header"><div><p class="ttos-eyebrow">' . esc_html($eyebrow) . '</p><h1>' . esc_html($title) . '</h1>';
        if ($subtitle !== '') {
            echo '<p>' . esc_html($subtitle) . '</p>';
        }
        echo '</div>';
        if ($view_url !== '') {
            echo '<a class="ttos-pill" href="' . esc_url($view_url) . '"';
            if ($view_target !== '') {
                echo ' target="' . esc_attr($view_target) . '"';
            }
            if ($view_rel !== '') {
                echo ' rel="' . esc_attr($view_rel) . '"';
            }
            echo '>' . esc_html($view_label) . '</a>';
        }
        echo '</div>';

        self::render_primary_nav($active);

        if (!empty($args['secondary_nav']) && is_array($args['secondary_nav'])) {
            self::render_secondary_nav(
                $args['secondary_nav'],
                array(
                    'label' => isset($args['secondary_nav_label']) ? (string) $args['secondary_nav_label'] : 'Sections',
                    'aria_label' => isset($args['secondary_nav_aria_label']) ? (string) $args['secondary_nav_aria_label'] : 'Sections',
                )
            );
        }
    }

    public static function render_end(): void {
        echo '</div></div>';
        if (!self::$framed) return;
        self::$framed = false;
        echo '</main><div class="ttos-savebar" hidden role="region" aria-label="Unsaved changes"><p><b>Unsaved changes</b> <span></span></p>'
            . '<button type="button" class="ttos-savebar-discard">Discard</button><button type="button" class="ttos-savebar-save">Save</button></div>';
        echo '</div></div>';
    }

    public static function render_primary_nav(string $active = ''): void {
        $active = $active ? sanitize_key($active) : self::current_page();
        if (TTOS_Manager_Preview::primary()) {
            $target = array('takeaway-os-features' => 'addons', 'takeaway-os-modules' => 'addons',
                'takeaway-os-customers' => !empty($_GET['campaigns']) ? 'marketing' : 'customers',
                'takeaway-os-reports' => 'overview', 'takeaway-os-menu' => 'menu',
                'takeaway-os-kitchen' => 'orders', 'takeaway-os-orders' => 'orders',
                'takeaway-os-site-content' => 'content');
            echo '<div class="ttos-compact-nav"><a href="' . esc_url(admin_url('admin.php?page=takeaway-os#' . ($target[$active] ?? 'settings'))) . '">← Back to CRM</a>';
            if (!current_user_can('ttos_modules')) { echo '</div>'; return; }
            echo '<details><summary>Admin tools</summary>';
        }
        echo '<nav class="ttos-nav ttos-primary-nav" aria-label="Takeaway OS sections">';
        foreach (self::primary_items() as $item) {
            if (!empty($item['cap']) && !current_user_can($item['cap'])) {
                continue;
            }
            $slug = sanitize_key((string) $item['slug']);
            $is_active = $active === $slug;
            echo '<a class="' . esc_attr($is_active ? 'active' : '') . '"';
            if ($is_active) {
                echo ' aria-current="page"';
            }
            echo ' href="' . esc_url(admin_url('admin.php?page=' . $slug)) . '">' . esc_html((string) $item['label']) . '</a>';
        }
        echo '</nav>';
        if (TTOS_Manager_Preview::primary()) echo '</details></div>';
    }

    public static function render_secondary_nav(array $items, array $args = array()): void {
        $label = isset($args['label']) ? (string) $args['label'] : 'Sections';
        $aria_label = isset($args['aria_label']) ? (string) $args['aria_label'] : $label;

        echo '<div class="ttos-secondary-nav">';
        echo '<span class="ttos-secondary-nav-label">' . esc_html($label) . '</span>';
        echo '<nav class="ttos-secondary-nav-list" aria-label="' . esc_attr($aria_label) . '">';
        foreach ($items as $item) {
            if (empty($item['label']) || empty($item['url'])) {
                continue;
            }
            $is_active = !empty($item['active']);
            echo '<a class="ttos-secondary-nav-item' . ($is_active ? ' active' : '') . '"';
            if ($is_active) {
                echo ' aria-current="page"';
            }
            echo ' href="' . esc_url((string) $item['url']) . '">' . esc_html((string) $item['label']) . '</a>';
        }
        echo '</nav></div>';
    }
}
