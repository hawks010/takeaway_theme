<?php

defined('ABSPATH') || exit;

/**
 * Predicted delivery time at zero running cost.
 *
 * Postcodes are located with postcodes.io (free, no key, open ONS data). Only
 * the postcode is sent. Travel time is straight-line distance x road factor
 * / vehicle speed, replaced by the shop's own median trip time for a
 * postcode district once it has five or more trips in the last 60 days.
 * Any failure falls back to the shop's fixed delivery time. Estimates are
 * shown as a ten-minute window, never as a promise.
 */
final class TTOS_Delivery_ETA {
    public const ROAD_FACTOR = 1.3;
    public const SPEEDS = array('bike' => 15, 'scooter' => 25, 'car' => 30);
    public const LEARN_MIN_TRIPS = 5;
    public const LEARN_DAYS = 60;
    public const WINDOW_MINUTES = 10;
    private const MAX_TRIPS_PER_DISTRICT = 50;

    public static function hooks(): void {
        add_action('woocommerce_checkout_create_order', array(__CLASS__, 'stamp_order'), 30, 1);
        add_action('woocommerce_thankyou', array(__CLASS__, 'thankyou_line'), 5, 1);
    }

    /** Order received page: the window saved at checkout, so the customer sees what the desk sees. */
    public static function thankyou_line($order_id): void {
        if (!TTOS_Feature_Registry::surface_visible('checkout.eta')) return;
        $order = function_exists('wc_get_order') ? wc_get_order((int) $order_id) : null;
        if (!$order || TTOS_WooCommerce::order_fulfilment_method($order) !== 'delivery') return;
        $saved = $order->get_meta('_ttos_eta_checkout');
        if (!is_array($saved) || empty($saved['from']) || empty($saved['to'])) return;
        $label = self::label(array('from' => (int) $saved['from'], 'to' => (int) $saved['to']));
        echo '<p class="ttos-thankyou-eta"><strong>' . esc_html(sprintf(__('Predicted arrival %s', 'takeaway-os'), $label)) . '</strong>';
        if (($saved['source'] ?? '') === 'fixed') echo ' ' . esc_html__('(our usual delivery time)', 'takeaway-os');
        echo '</p>';
    }

    public static function settings(): array {
        $saved = (array) get_option('ttos_eta_settings', array());
        return array(
            'shop_postcode' => trim((string) ($saved['shop_postcode'] ?? '')) ?: trim((string) TTOS_Settings::get('business', 'postcode')),
            'vehicle' => isset(self::SPEEDS[$saved['vehicle'] ?? '']) ? $saved['vehicle'] : 'car',
            'handover_minutes' => max(0, (int) ($saved['handover_minutes'] ?? 3)),
            'fixed_minutes' => max(5, (int) ($saved['fixed_minutes'] ?? 45)),
        );
    }

    /* ---------- Maths ---------- */

    public static function distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
        $r = 6371.0;
        $dlat = deg2rad($lat2 - $lat1);
        $dlng = deg2rad($lng2 - $lng1);
        $a = sin($dlat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dlng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function travel_minutes(float $km, string $vehicle = 'car'): int {
        $speed = self::SPEEDS[$vehicle] ?? self::SPEEDS['car'];
        return max(1, (int) round($km * self::ROAD_FACTOR / $speed * 60));
    }

    /** Ten-minute window starting at the estimate rounded down to five minutes. */
    public static function window(int $from_ts, int $minutes): array {
        $arrive = $from_ts + $minutes * MINUTE_IN_SECONDS;
        $step = 5 * MINUTE_IN_SECONDS;
        $start = (int) (floor($arrive / $step) * $step);
        return array('from' => $start, 'to' => $start + self::WINDOW_MINUTES * MINUTE_IN_SECONDS);
    }

    public static function normalise_postcode(string $postcode): string {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $postcode));
    }

    /** Outward code (e.g. BH10) of a full UK postcode, or '' if it is not one. */
    public static function district(string $postcode): string {
        $pc = self::normalise_postcode($postcode);
        if (!preg_match('/^([A-Z]{1,2}[0-9][A-Z0-9]?)([0-9][A-Z]{2})$/', $pc, $m)) return '';
        return $m[1];
    }

    /* ---------- Learning ---------- */

    public static function record_trip(string $district, int $minutes): void {
        if ($district === '' || $minutes < 1 || $minutes > 180) return;
        $trips = (array) get_option('ttos_eta_trips', array());
        $list = (array) ($trips[$district] ?? array());
        $list[] = array('minutes' => $minutes, 'ts' => time());
        $trips[$district] = array_slice($list, -self::MAX_TRIPS_PER_DISTRICT);
        update_option('ttos_eta_trips', $trips, false);
    }

    public static function learned_minutes(string $district): ?int {
        $trips = (array) (get_option('ttos_eta_trips', array())[$district] ?? array());
        $cutoff = time() - self::LEARN_DAYS * DAY_IN_SECONDS;
        $recent = array();
        foreach ($trips as $trip) {
            if ((int) ($trip['ts'] ?? 0) >= $cutoff) $recent[] = (int) $trip['minutes'];
        }
        if (count($recent) < self::LEARN_MIN_TRIPS) return null;
        sort($recent);
        $n = count($recent);
        $mid = intdiv($n, 2);
        return $n % 2 ? $recent[$mid] : (int) round(($recent[$mid - 1] + $recent[$mid]) / 2);
    }

    /* ---------- Postcode lookup ---------- */

    /** @return array{lat:float,lng:float}|null */
    public static function geocode(string $postcode): ?array {
        $pc = self::normalise_postcode($postcode);
        if (self::district($pc) === '') return null;
        $key = 'ttos_geo_' . $pc;
        $cached = get_transient($key);
        if (is_array($cached)) return $cached;
        $base = (string) apply_filters('ttos_postcode_lookup_base', 'https://api.postcodes.io/postcodes/');
        $response = wp_remote_get($base . rawurlencode($pc), array('timeout' => 3, 'redirection' => 1));
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) return null;
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        $lat = $body['result']['latitude'] ?? null;
        $lng = $body['result']['longitude'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lng)) return null;
        $point = array('lat' => (float) $lat, 'lng' => (float) $lng);
        set_transient($key, $point, 30 * DAY_IN_SECONDS);
        return $point;
    }

    /* ---------- Estimates ---------- */

    /**
     * @param int $prep_left Minutes of kitchen prep still to go.
     * @param int $departed_ts When the driver left (0 if not yet).
     * @return array{minutes:int,window:array,source:string}
     */
    public static function estimate(string $postcode, int $prep_left, int $now, int $departed_ts = 0): array {
        $s = self::settings();
        $fixed = array('minutes' => $s['fixed_minutes'], 'window' => self::window($departed_ts ?: $now, $s['fixed_minutes']), 'source' => 'fixed');
        if (!TTOS_Feature_Registry::enabled('delivery_eta')) return $fixed;
        $travel = self::learned_minutes(self::district($postcode));
        $source = 'learned';
        if ($travel === null) {
            $shop = self::geocode($s['shop_postcode']);
            $dest = $shop ? self::geocode($postcode) : null;
            if (!$shop || !$dest) return $fixed;
            $travel = self::travel_minutes(self::distance_km($shop['lat'], $shop['lng'], $dest['lat'], $dest['lng']), $s['vehicle']);
            $source = 'distance';
        }
        if ($departed_ts > 0) {
            return array('minutes' => $travel, 'window' => self::window($departed_ts, $travel), 'source' => $source);
        }
        $minutes = max(0, $prep_left) + $s['handover_minutes'] + $travel;
        return array('minutes' => $minutes, 'window' => self::window($now, $minutes), 'source' => $source);
    }

    /** Estimate for a live order, or null for collection orders. */
    public static function for_order($order): ?array {
        if (TTOS_WooCommerce::order_fulfilment_method($order) !== 'delivery') return null;
        $postcode = (string) ($order->get_shipping_postcode() ?: $order->get_billing_postcode());
        $now = time();
        $due = (int) $order->get_meta('_ttos_due_ts');
        $prep_left = $due > $now ? (int) ceil(($due - $now) / MINUTE_IN_SECONDS) : 0;
        $e = self::estimate($postcode, $prep_left, $now, (int) $order->get_meta('_ttos_departed_ts'));
        return $e + array('label' => self::label($e['window']));
    }

    public static function label(array $window): string {
        $tz = function_exists('wp_timezone') ? wp_timezone() : null;
        return wp_date('H:i', $window['from'], $tz) . '–' . wp_date('H:i', $window['to'], $tz);
    }

    /** Customer tracker line, or '' when no live estimate applies. */
    public static function tracker_line($order): string {
        if (!TTOS_Feature_Registry::surface_visible('tracker.eta')) return '';
        if (!in_array(TTOS_WooCommerce::kitchen_status($order), array('ttos-accepted', 'ttos-prepping', 'ttos-ready', 'ttos-out'), true)) return '';
        $requested = str_replace(' ', 'T', (string) $order->get_meta('_ttos_requested_time'));
        $slot = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $requested, wp_timezone());
        if ($slot && $slot->getTimestamp() > time() + 15 * MINUTE_IN_SECONDS) return '';
        $eta = self::for_order($order);
        return $eta ? sprintf(__('Estimated arrival %s', 'takeaway-os'), $eta['label']) : '';
    }

    /** Save the checkout estimate on the order so the desk can see late risk. */
    public static function stamp_order($order): void {
        if (!TTOS_Feature_Registry::surface_visible('checkout.eta')) return;
        if (TTOS_WooCommerce::order_fulfilment_method($order) !== 'delivery') return;
        $requested = (string) $order->get_meta('_ttos_requested_time');
        $delay = (!$requested || $requested === 'asap') ? TTOS_Manager_Today::busy_minutes() : 0;
        $e = self::estimate((string) ($order->get_shipping_postcode() ?: $order->get_billing_postcode()), $delay, time());
        if ($delay && $e['source'] === 'fixed') $e['window'] = self::window(time(), $e['minutes'] + $delay);
        $order->update_meta_data('_ttos_eta_checkout', array('from' => $e['window']['from'], 'to' => $e['window']['to'], 'source' => $e['source']));
    }
}
