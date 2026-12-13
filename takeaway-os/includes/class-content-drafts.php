<?php
defined('ABSPATH') || exit;

/**
 * Website content in the Manager: save a draft, preview it, publish it,
 * and restore one of the last ten published versions.
 *
 * The live content stays in TTOS_Site_Content. Drafts and history live in their
 * own options, and every value is cleaned by TTOS_Site_Content::sanitize_section,
 * the same rules as the settings screen.
 *
 * Other code can add an external section through `ttos_content_external_sections`
 * (the theme adds `storefront`, the look edits). It brings its own read, write and
 * sanitise callbacks and shares this draft, publish and history engine, so the
 * Manager and the storefront editor never disagree. An external section can replace
 * form sections that its site no longer reads.
 */
final class TTOS_Content_Drafts {
    public const ROUTE = '/manager/content';
    private const DRAFTS = 'ttos_content_drafts';
    private const HISTORY = 'ttos_content_history';
    private const HISTORY_SIZE = 10;
    private static bool $previewing = false;

    public static function hooks(): void {
        add_action('template_redirect', array(__CLASS__, 'maybe_start_preview'), 0);
        add_action('wp_footer', array(__CLASS__, 'preview_badge'));
    }

    public static function schema(): array {
        $t = fn($key, $label, $type = 'text', $extra = array()) => array('key' => $key, 'label' => $label, 'type' => $type) + $extra;
        return array(
            'homepage' => array('label' => __('Homepage', 'takeaway-os'), 'fields' => array(
                $t('hero_eyebrow', __('Small line above the headline', 'takeaway-os')),
                $t('hero_title', __('Headline', 'takeaway-os')),
                $t('hero_subtitle', __('Text under the headline', 'takeaway-os'), 'textarea'),
                $t('hero_image_id', __('Hero photo', 'takeaway-os'), 'image'),
                $t('primary_cta_text', __('Main button text', 'takeaway-os')),
                $t('primary_cta_target', __('Main button link', 'takeaway-os'), 'link'),
                $t('secondary_cta_text', __('Second button text', 'takeaway-os')),
                $t('secondary_cta_target', __('Second button link', 'takeaway-os'), 'link'),
                $t('featured_title', __('Featured dishes heading', 'takeaway-os')),
                $t('featured_subtitle', __('Featured dishes text', 'takeaway-os')),
                $t('about_title', __('About heading', 'takeaway-os')),
                $t('about_text', __('About text', 'takeaway-os'), 'textarea'),
                $t('about_image_id', __('About photo', 'takeaway-os'), 'image'),
                $t('bottom_cta_title', __('Closing heading', 'takeaway-os')),
                $t('bottom_cta_text', __('Closing text', 'takeaway-os'), 'textarea'),
                $t('bottom_cta_button_text', __('Closing button text', 'takeaway-os')),
                $t('bottom_cta_url', __('Closing button link', 'takeaway-os'), 'link'),
                $t('show_open_status', __('Show open or closed status', 'takeaway-os'), 'toggle'),
                $t('show_postcode_checker', __('Show postcode checker', 'takeaway-os'), 'toggle'),
                $t('show_trust_strip', __('Show trust strip', 'takeaway-os'), 'toggle'),
                $t('show_reviews', __('Show reviews', 'takeaway-os'), 'toggle'),
            )),
            'banner' => array('label' => __('Announcement banner', 'takeaway-os'), 'fields' => array(
                $t('enabled', __('Show the banner', 'takeaway-os'), 'toggle'),
                $t('title', __('Title', 'takeaway-os')),
                $t('message', __('Message', 'takeaway-os'), 'textarea'),
                $t('cta_text', __('Button text', 'takeaway-os')),
                $t('cta_url', __('Button link', 'takeaway-os'), 'link'),
                $t('style', __('Style', 'takeaway-os'), 'choice', array('options' => array(
                    'info' => __('Information', 'takeaway-os'), 'offer' => __('Offer', 'takeaway-os'),
                    'warning' => __('Warning', 'takeaway-os'), 'closed' => __('Closed', 'takeaway-os'),
                ))),
                $t('start', __('Starts', 'takeaway-os'), 'datetime'),
                $t('end', __('Ends', 'takeaway-os'), 'datetime'),
                $t('dismissible', __('Visitors can close it', 'takeaway-os'), 'toggle'),
            )),
            'offers' => array('label' => __('Offers', 'takeaway-os'), 'fields' => array(
                $t('items', __('Offers', 'takeaway-os'), 'list', array('max' => 12, 'item' => array(
                    $t('title', __('Title', 'takeaway-os')),
                    $t('text', __('Details', 'takeaway-os'), 'textarea'),
                    $t('image_id', __('Photo', 'takeaway-os'), 'image'),
                    $t('cta_text', __('Button text', 'takeaway-os')),
                    $t('cta_url', __('Button link', 'takeaway-os'), 'link'),
                    $t('start', __('Starts', 'takeaway-os'), 'datetime'),
                    $t('end', __('Ends', 'takeaway-os'), 'datetime'),
                    $t('enabled', __('Live', 'takeaway-os'), 'toggle'),
                ))),
            )),
            'business_info' => array('label' => __('Business details', 'takeaway-os'), 'fields' => array(
                $t('business_name', __('Business name', 'takeaway-os')),
                $t('address_1', __('Address line 1', 'takeaway-os')),
                $t('address_2', __('Address line 2', 'takeaway-os')),
                $t('town', __('Town', 'takeaway-os')),
                $t('postcode', __('Postcode', 'takeaway-os')),
                $t('phone', __('Phone', 'takeaway-os')),
                $t('email', __('Email', 'takeaway-os')),
                $t('whatsapp', __('WhatsApp number', 'takeaway-os')),
                $t('hygiene_rating', __('Food hygiene rating', 'takeaway-os')),
            )),
            'social_links' => array('label' => __('Social links', 'takeaway-os'), 'fields' => array(
                $t('instagram', 'Instagram', 'url'), $t('facebook', 'Facebook', 'url'), $t('tiktok', 'TikTok', 'url'),
                $t('youtube', 'YouTube', 'url'), $t('google', __('Google reviews', 'takeaway-os'), 'url'),
                $t('tripadvisor', 'Tripadvisor', 'url'),
            )),
            'footer' => array('label' => __('Footer', 'takeaway-os'), 'fields' => array(
                $t('text', __('Footer text', 'takeaway-os'), 'textarea'),
                $t('show_contact', __('Show contact details', 'takeaway-os'), 'toggle'),
                $t('show_opening_times', __('Show opening times', 'takeaway-os'), 'toggle'),
                $t('show_social', __('Show social links', 'takeaway-os'), 'toggle'),
                $t('show_hygiene', __('Show hygiene rating', 'takeaway-os'), 'toggle'),
            )),
        );
    }

    /** @return array<string, array{label:string,read:callable,write:callable,sanitize:callable,editor_url:string,replaces:array}> */
    public static function external(): array {
        $out = array();
        foreach ((array) apply_filters('ttos_content_external_sections', array()) as $key => $def) {
            if (!is_string($key) || !preg_match('/^[a-z_]+$/', $key) || isset(self::schema()[$key]) || !is_array($def)) continue;
            if (!is_callable($def['read'] ?? null) || !is_callable($def['write'] ?? null) || !is_callable($def['sanitize'] ?? null)) continue;
            $out[$key] = array(
                'label' => (string) ($def['label'] ?? $key),
                'read' => $def['read'], 'write' => $def['write'], 'sanitize' => $def['sanitize'],
                'can_manage' => $def['can_manage'] ?? null,
                'editor_url' => (string) ($def['editor_url'] ?? ''),
                'replaces' => array_values(array_filter((array) ($def['replaces'] ?? array()), 'is_string')),
            );
        }
        return $out;
    }

    /** Sections offered on this site: the external ones first (they replace the main page), then form sections not replaced. */
    public static function sections(): array {
        $external = self::external();
        $replaced = array();
        $out = array();
        foreach ($external as $key => $def) {
            $replaced = array_merge($replaced, $def['replaces']);
            $out[$key] = array('label' => $def['label'], 'external' => true);
        }
        foreach (self::schema() as $key => $def) {
            if ($key === 'offers' && !TTOS_Feature_Registry::enabled('promo_engine') && !current_user_can('ttos_modules')) continue;
            if (!in_array($key, $replaced, true)) $out[$key] = array('label' => $def['label'], 'external' => false);
        }
        return $out;
    }

    private static function published(string $section): array {
        $external = self::external()[$section] ?? null;
        return $external ? (array) call_user_func($external['read']) : (array) TTOS_Site_Content::get($section);
    }

    public static function routes(): void {
        $permission = array('TTOS_Manager_Preview', 'website_permission');
        $section = array('type' => 'string', 'pattern' => '^[a-z_]+$', 'required' => true);
        register_rest_route('ttos/v1', self::ROUTE, array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'permission_callback' => $permission,
                'callback' => array(__CLASS__, 'read'),
                'args' => array('section' => array('type' => 'string', 'pattern' => '^[a-z_]*$', 'default' => '')),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => $permission,
                'callback' => array(__CLASS__, 'write'),
                'args' => array(
                    'section' => $section,
                    'action' => array('type' => 'string', 'enum' => array('save_draft', 'publish', 'discard', 'restore'), 'required' => true),
                    'revision' => array('type' => 'string', 'pattern' => '^[0-9a-f]{64}$', 'required' => true),
                    'values' => array('type' => 'object'),
                    'history_id' => array('type' => 'string', 'maxLength' => 64),
                ),
            ),
        ));
    }

    private static function drafts(): array {
        $value = get_option(self::DRAFTS, array());
        return is_array($value) ? $value : array();
    }

    private static function history(): array {
        $value = get_option(self::HISTORY, array());
        return is_array($value) ? $value : array();
    }

    private static function draft(string $section): ?array {
        $draft = self::drafts()[$section] ?? null;
        return is_array($draft) && is_array($draft['values'] ?? null) ? $draft : null;
    }

    private static function revision(string $section): string {
        return hash('sha256', wp_json_encode(array(self::published($section), self::draft($section)['values'] ?? null)));
    }

    private static function invalid(string $message, int $status = 400): WP_Error {
        return new WP_Error('ttos_content_invalid', $message, array('status' => $status));
    }

    /** With no section named, the first one offered: Homepage on form sites, Storefront on look sites. */
    public static function read(WP_REST_Request $request) {
        $section = (string) $request->get_param('section');
        if ($section === '') $section = (string) array_key_first(self::sections());
        return self::section_response($section);
    }

    private static function section_response(string $section) {
        $state = self::state($section);
        return is_wp_error($state) ? $state : self::response($state);
    }

    private static function can_manage(string $section): bool {
        $permission = self::external()[$section]['can_manage'] ?? null;
        return $permission === null || (is_callable($permission) && call_user_func($permission));
    }

    /** A section's published values, draft, revision and history, as the Manager sees them. */
    public static function state(string $section) {
        $offered = self::sections();
        if (!isset($offered[$section])) return self::invalid(__('Choose a content section.', 'takeaway-os'));
        $external = self::external()[$section] ?? null;
        $schema = $external ? array('label' => $external['label'], 'fields' => array()) : self::schema()[$section];
        $can_manage = self::can_manage($section);
        $published = $can_manage ? self::published($section) : array();
        $draft = $can_manage ? self::draft($section) : null;
        $history = array();
        foreach (($can_manage ? self::history()[$section] ?? array() : array()) as $entry) {
            $user = get_userdata((int) ($entry['author'] ?? 0));
            $history[] = array(
                'id' => (string) $entry['id'],
                'published_at' => wp_date('j M Y, H:i', (int) $entry['published_at']),
                'author' => $user ? (string) ($user->display_name ?? '') : '',
            );
        }
        $images = array();
        foreach ($external ? array() : array($draft['values'] ?? array(), $published) as $values) {
            array_walk_recursive($values, function ($value, $key) use (&$images) {
                if (is_string($key) && str_ends_with($key, 'image_id') && (int) $value > 0 && function_exists('wp_get_attachment_image_url')) {
                    $images[(int) $value] = (string) wp_get_attachment_image_url((int) $value, 'medium');
                }
            });
        }
        return array(
            'section' => $section,
            'label' => $schema['label'],
            'fields' => $schema['fields'],
            'sections' => array_map(fn($s) => $s['label'], $offered),
            'external' => (bool) $external,
            'editor_only' => $external && !$can_manage,
            'has_draft' => self::draft($section) !== null,
            'editor_url' => $external ? $external['editor_url'] : '',
            'published' => $published,
            'draft' => $draft['values'] ?? null,
            'draft_saved_at' => $draft ? wp_date('j M, H:i', (int) $draft['saved_at']) : '',
            'revision' => self::revision($section),
            'history' => $history,
            'images' => (object) $images,
            'preview_url' => add_query_arg(array('ttos_preview' => wp_create_nonce('ttos_preview')), home_url('/')),
        );
    }

    /** The revision a writer must send back; exposed for the storefront editor. */
    public static function current_revision(string $section): string {
        return self::revision($section);
    }

    public static function write(WP_REST_Request $request) {
        $section = (string) $request->get_param('section');
        if (!isset(self::sections()[$section])) return self::invalid(__('Choose a content section.', 'takeaway-os'));
        if (!self::can_manage($section)) {
            return self::invalid(__('Edit this section on the storefront.', 'takeaway-os'), 403);
        }
        if (!TTOS_Lock::acquire('content')) return self::invalid(__('Someone else is saving content. Try again in a moment.', 'takeaway-os'), 423);
        try {
            if (!hash_equals(self::revision($section), (string) $request->get_param('revision'))) {
                return self::invalid(__('This content changed on another screen. Reload it before saving.', 'takeaway-os'), 409);
            }
            $result = self::apply($section, (string) $request->get_param('action'), $request);
            if (is_wp_error($result)) return $result;
        } finally {
            TTOS_Lock::release('content');
        }
        return self::section_response($section);
    }

    private static function apply(string $section, string $action, WP_REST_Request $request) {
        $drafts = self::drafts();
        switch ($action) {
            case 'save_draft':
                if (isset(self::external()[$section])) return self::invalid(__('Edit this section on the storefront.', 'takeaway-os'));
                $values = $request->get_param('values');
                if (!is_array($values)) return self::invalid(__('Nothing to save.', 'takeaway-os'));
                return self::save_draft_values($section, $values);
            case 'publish':
                return self::publish($section);
            case 'discard':
                return self::discard($section);
            case 'restore':
                return self::restore($section, (string) $request->get_param('history_id'));
        }
        return self::invalid(__('Choose save, publish, discard or restore.', 'takeaway-os'));
    }

    /** Current draft values of a section, or null when it has no draft. */
    public static function draft_values(string $section): ?array {
        return self::draft($section)['values'] ?? null;
    }

    /**
     * Save a draft. Form sections merge the given keys over the current draft and are cleaned
     * by TTOS_Site_Content; external sections replace the whole draft, cleaned by their owner.
     * Callers check permission and hold the `content` lock.
     *
     * @return true|WP_Error
     */
    public static function save_draft_values(string $section, array $values) {
        $external = self::external()[$section] ?? null;
        if ($external) {
            $clean = call_user_func($external['sanitize'], $values);
            if (is_wp_error($clean)) return $clean;
            if (!is_array($clean)) return self::invalid(__('That content is not valid.', 'takeaway-os'));
        } elseif (isset(self::sections()[$section])) {
            $allowed = array_column(self::schema()[$section]['fields'], 'key');
            $base = self::draft($section)['values'] ?? TTOS_Site_Content::get($section);
            $clean = TTOS_Site_Content::sanitize_section($section, array_merge($base, array_intersect_key($values, array_flip($allowed))));
        } else {
            return self::invalid(__('Choose a content section.', 'takeaway-os'));
        }
        $drafts = self::drafts();
        $drafts[$section] = array('values' => $clean, 'saved_at' => time(), 'author' => get_current_user_id());
        update_option(self::DRAFTS, $drafts, false);
        return true;
    }

    /** Throw away a section's draft. Callers check permission and lock. */
    public static function discard(string $section): bool {
        $drafts = self::drafts();
        unset($drafts[$section]);
        update_option(self::DRAFTS, $drafts, false);
        return true;
    }

    /** Make a published version from the history the draft again. Callers check permission and lock. */
    public static function restore(string $section, string $id) {
        foreach (self::history()[$section] ?? array() as $entry) {
            if (hash_equals((string) $entry['id'], $id)) {
                $drafts = self::drafts();
                $drafts[$section] = array('values' => $entry['values'], 'saved_at' => time(), 'author' => get_current_user_id());
                update_option(self::DRAFTS, $drafts, false);
                return true;
            }
        }
        return self::invalid(__('That version is no longer in the history.', 'takeaway-os'), 404);
    }

    /** Publish a section's draft and keep the version it replaces. Callers check permission and lock. */
    public static function publish(string $section) {
        $draft = self::draft($section);
        if (!$draft || !isset(self::sections()[$section])) return self::invalid(__('There is no draft to publish.', 'takeaway-os'));
        $current = self::published($section);
        $history = self::history();
        $entries = $history[$section] ?? array();
        array_unshift($entries, array(
            'id' => substr(hash('sha256', wp_json_encode($current) . '|' . microtime(true) . '|' . count($entries)), 0, 32),
            'values' => $current,
            'published_at' => time(),
            'author' => get_current_user_id(),
        ));
        $history[$section] = array_slice($entries, 0, self::HISTORY_SIZE);
        update_option(self::HISTORY, $history, false);
        $external = self::external()[$section] ?? null;
        if ($external) {
            call_user_func($external['write'], $draft['values']);
        } else {
            TTOS_Site_Content::update_section($section, $draft['values']);
        }
        $drafts = self::drafts();
        unset($drafts[$section]);
        update_option(self::DRAFTS, $drafts, false);
        return true;
    }

    /* ---------- Preview ---------- */

    public static function maybe_start_preview(): void {
        self::$previewing = false;
        $token = isset($_GET['ttos_preview']) ? sanitize_text_field(wp_unslash((string) $_GET['ttos_preview'])) : '';
        if ($token === '' || !is_user_logged_in() || !current_user_can('ttos_manage_settings')) return;
        if (!wp_verify_nonce($token, 'ttos_preview')) return;
        self::$previewing = true;
        nocache_headers();
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    }

    public static function stop_preview(): void {
        self::$previewing = false;
    }

    public static function previewing(): bool {
        return self::$previewing;
    }

    /** Called by TTOS_Site_Content::get: swap in drafts while a manager previews. */
    public static function overlay(array $content): array {
        if (!self::$previewing) return $content;
        foreach (self::drafts() as $section => $draft) {
            if (isset($content[$section]) && is_array($draft['values'] ?? null)) {
                $content[$section] = array_merge($content[$section], $draft['values']);
            }
        }
        return $content;
    }

    public static function preview_badge(): void {
        if (!self::$previewing) return;
        echo '<div class="ttos-preview-badge" role="status" style="position:fixed;inset:auto 16px 16px auto;z-index:99999;padding:10px 14px;border-radius:8px;background:#111;color:#fff;font:600 14px/1.3 system-ui,sans-serif">'
            . esc_html__('Draft preview. Visitors still see the published site.', 'takeaway-os') . '</div>';
    }

    private static function response(array $data): WP_REST_Response {
        $response = new WP_REST_Response($data);
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }
}
