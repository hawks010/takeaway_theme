<?php

defined('ABSPATH') || exit;

/** Privacy requests for the legacy CRM records that have an explicit customer identifier. */
final class TTOS_Legacy_Customer_Privacy {
    private static function records(string $option): array {
        $records = get_option($option, array());
        return is_array($records) ? $records : array();
    }

    private static function matches($value, string $email): bool {
        return is_string($value) && strtolower(trim($value)) === $email;
    }

    private static function item(string $group, string $label, string $id, array $fields): array {
        $data = array();
        foreach ($fields as $name => $value) {
            $data[] = array('name' => $name, 'value' => esc_html((string) $value));
        }
        return array('group_id' => $group, 'group_label' => $label, 'item_id' => $id, 'data' => $data);
    }

    private static function ledger(string $email): array {
        return array_filter(self::records('ttos_loyalty_ledger'), static function ($row) use ($email) {
            return self::matches($row['email'] ?? null, $email);
        });
    }

    private static function stamp_cards(string $email): array {
        return array_filter(self::records('ttos_stamp_cards'), static function ($row, $key) use ($email) {
            return is_array($row) && self::matches($key, $email);
        }, ARRAY_FILTER_USE_BOTH);
    }

    private static function coupons(string $email): array {
        $user = get_user_by('email', $email);
        $identity = array('relation' => 'OR', array(
            'relation' => 'AND',
            array('key' => '_ttos_generated_coupon', 'value' => '1'),
            array('key' => 'customer_email', 'value' => $email, 'compare' => 'LIKE'),
        ));
        if ($user) {
            $identity[] = array('key' => '_ttos_winback_customer', 'value' => (int) $user->ID, 'type' => 'UNSIGNED');
        }
        $ids = get_posts(array(
            'post_type' => 'shop_coupon',
            'post_status' => array_values(get_post_stati()),
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => $identity,
        ));
        return array_filter($ids, static function ($id) use ($email, $user) {
            if ($user && (int) get_post_meta($id, '_ttos_winback_customer', true) === (int) $user->ID) return true;
            foreach ((array) get_post_meta($id, 'customer_email', true) as $recipient) {
                if (self::matches($recipient, $email)) return true;
            }
            return false;
        });
    }

    public static function export(string $email, int $page = 1): array {
        $data = array();
        if ($page !== 1 || !is_email($email)) return array('data' => $data, 'done' => true);
        $email = strtolower($email);
        $loyalty = __('Takeaway loyalty', 'takeaway-os');
        foreach (self::records('ttos_customer_campaigns') as $key => $campaign) {
            foreach ((array) ($campaign['emails'] ?? array()) as $recipient) {
                if (!self::matches($recipient, $email)) continue;
                $data[] = self::item('ttos-legacy-campaigns', __('Takeaway campaign memberships', 'takeaway-os'), 'ttos-campaign-' . $key, array(
                    __('Campaign reference', 'takeaway-os') => sanitize_key((string) ($campaign['id'] ?? '')),
                    __('Membership', 'takeaway-os') => __('Included in the saved recipient list', 'takeaway-os'),
                    __('Campaign created', 'takeaway-os') => empty($campaign['created']) ? '' : gmdate('c', (int) $campaign['created']),
                ));
                break;
            }
        }
        foreach (self::ledger($email) as $key => $row) {
            $data[] = self::item('ttos-legacy-loyalty', $loyalty, 'ttos-loyalty-entry-' . $key, array(
                __('Points change', 'takeaway-os') => (int) ($row['points'] ?? 0),
                __('Recorded', 'takeaway-os') => empty($row['time']) ? '' : gmdate('c', (int) $row['time']),
            ));
        }
        foreach (array_values(self::stamp_cards($email)) as $key => $card) {
            $data[] = self::item('ttos-legacy-loyalty', $loyalty, 'ttos-stamp-card-' . $key, array(
                __('Stamp count', 'takeaway-os') => (int) ($card['count'] ?? 0),
            ));
        }
        foreach (self::coupons($email) as $id) {
            $data[] = self::item('ttos-legacy-coupons', __('Takeaway coupon assignments', 'takeaway-os'), 'ttos-coupon-' . $id, array(
                __('Coupon record', 'takeaway-os') => (int) $id,
                __('Assigned to this customer', 'takeaway-os') => __('Yes', 'takeaway-os'),
            ));
        }
        foreach (self::records('ttos_production_log') as $key => $event) {
            if (!self::matches($event['context']['email'] ?? null, $email)) continue;
            $type = $event['type'] ?? '';
            $data[] = self::item('ttos-legacy-diagnostics', __('Takeaway marketing diagnostics', 'takeaway-os'), 'ttos-diagnostic-' . $key, array(
                __('Event type', 'takeaway-os') => in_array($type, array('retention', 'campaign'), true) ? $type : __('Diagnostic event', 'takeaway-os'),
                __('Recorded', 'takeaway-os') => empty($event['time']) ? '' : gmdate('c', (int) $event['time']),
            ));
        }
        return array('data' => $data, 'done' => true);
    }

    public static function erase(string $email, int $page = 1): array {
        $response = array('items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true);
        if ($page !== 1 || !is_email($email)) return $response;
        $email = strtolower($email);

        $edits = array(
            'ttos_customer_campaigns' => static function (array $row) use ($email) {
                $recipients = (array) ($row['emails'] ?? array());
                $remaining = array_filter($recipients, static function ($value) use ($email) {
                    return !self::matches($value, $email);
                });
                if ($recipients !== $remaining) {
                    $row['emails'] = array_values($remaining);
                    $row['email_count'] = count($remaining);
                }
                return $row;
            },
            'ttos_production_log' => static function (array $row) use ($email) {
                if (self::matches($row['context']['email'] ?? null, $email)) unset($row['context']['email']);
                return $row;
            },
        );
        foreach ($edits as $option => $edit) {
            $removed = false;
            $saved = TTOS_Atomic_Option::update($option, static function (array $rows) use ($edit, &$removed) {
                $removed = false;
                foreach ($rows as $key => $row) {
                    if (!is_array($row)) continue;
                    $next = $edit($row);
                    $removed = $removed || $next !== $row;
                    $rows[$key] = $next;
                }
                return $rows;
            });
            if (is_wp_error($saved)) {
                $response['items_retained'] = true;
                $response['messages'][] = $option === 'ttos_customer_campaigns'
                    ? __('Campaign recipients could not be updated. Run the request again.', 'takeaway-os')
                    : __('Marketing diagnostics could not be updated. Run the request again.', 'takeaway-os');
            } else {
                $response['items_removed'] = $response['items_removed'] || $removed;
            }
        }

        if (self::ledger($email) || self::stamp_cards($email) || self::coupons($email)) {
            $response['items_retained'] = true;
            $response['messages'][] = __('Takeaway rewards and coupon assignments were retained for review with the shop. They can represent earned or used benefits.', 'takeaway-os');
        }
        return $response;
    }
}
