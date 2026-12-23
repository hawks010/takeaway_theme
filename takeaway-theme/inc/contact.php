<?php
/**
 * Header contact form — AJAX handler, form HTML, and nav filter.
 * Part of takeaway-theme; no direct access.
 */

defined('ABSPATH') || exit;

/* ── HTML builder ──────────────────────────────────────────── */

function tt_contact_form_html(): string {
    $nonce = wp_create_nonce('tt_contact_submit');
    $phone = tt_phone();
    $email = tt_email();

    ob_start();
    ?>
    <form class="tt-contact-form"
          id="tt-contact-form"
          novalidate
          data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
          data-nonce="<?php echo esc_attr($nonce); ?>">
        <?php /* Honeypot — hidden from real users, caught server-side */ ?>
        <div class="tt-cf-hp" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off" aria-label="Leave this empty">
        </div>

        <div class="tt-cf-fields">
            <div class="tt-cf-field">
                <label class="tt-cf-label" for="tt-cf-name">
                    <?php esc_html_e('Your name', 'takeaway-theme'); ?>
                    <span class="tt-cf-req" aria-hidden="true"> *</span>
                </label>
                <input class="tt-cf-input" type="text" id="tt-cf-name" name="name"
                       required autocomplete="name" aria-required="true"
                       placeholder="<?php esc_attr_e('e.g. Jane Smith', 'takeaway-theme'); ?>">
            </div>
            <div class="tt-cf-field">
                <label class="tt-cf-label" for="tt-cf-email">
                    <?php esc_html_e('Email address', 'takeaway-theme'); ?>
                    <span class="tt-cf-req" aria-hidden="true"> *</span>
                </label>
                <input class="tt-cf-input" type="email" id="tt-cf-email" name="email"
                       required autocomplete="email" aria-required="true"
                       placeholder="<?php esc_attr_e('you@example.com', 'takeaway-theme'); ?>">
            </div>
            <div class="tt-cf-field tt-cf-field--full">
                <label class="tt-cf-label" for="tt-cf-message">
                    <?php esc_html_e('Message', 'takeaway-theme'); ?>
                    <span class="tt-cf-req" aria-hidden="true"> *</span>
                </label>
                <textarea class="tt-cf-input tt-cf-textarea"
                          id="tt-cf-message" name="message"
                          required aria-required="true" rows="3"
                          placeholder="<?php esc_attr_e('How can we help?', 'takeaway-theme'); ?>"></textarea>
            </div>
        </div>

        <div class="tt-cf-footer">
            <button class="tt-btn tt-cf-submit" type="submit">
                <span class="tt-cf-submit-text"><?php esc_html_e('Send message', 'takeaway-theme'); ?></span>
                <svg class="tt-cf-spinner" width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"
                            stroke-dasharray="31.4" stroke-dashoffset="25" opacity=".3"/>
                    <path d="M12 2a10 10 0 0 1 10 10"/>
                </svg>
            </button>
            <p class="tt-cf-msg" id="tt-cf-msg" role="status" aria-live="polite" hidden></p>
        </div>
    </form>
    <?php
    return (string) ob_get_clean();
}

/* ── AJAX handler ──────────────────────────────────────────── */

function tt_contact_topics(): array {
    return array(
        'general'   => array('topicGeneral', __('General question', 'takeaway-theme')),
        'allergens' => array('topicAllergens', __('Allergens', 'takeaway-theme')),
        'catering'  => array('topicCatering', __('Catering', 'takeaway-theme')),
        'feedback'  => array('topicFeedback', __('Feedback', 'takeaway-theme')),
    );
}

/** Reserve a minute for this source before handing an enquiry to the mailer. */
function tt_contact_throttle(): bool {
    $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'unknown';
    $key = 'tt_contact_rl_' . hash_hmac('sha256', $ip, wp_salt('nonce'));
    $uses_lock = class_exists('TTOS_Lock');
    if ($uses_lock && !TTOS_Lock::acquire($key, 0)) {
        return false;
    }
    try {
        if (false !== get_transient($key)) {
            return false;
        }
        return set_transient($key, 1, MINUTE_IN_SECONDS);
    } finally {
        if ($uses_lock) {
            TTOS_Lock::release($key);
        }
    }
}

function tt_handle_contact(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_send_json_error(['message' => __('Send the message from the contact form.', 'takeaway-theme')], 405);
    }

    $nonce = $_POST['nonce'] ?? null;
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'tt_contact_submit')) {
        wp_send_json_error(['message' => __('Security check failed. Please refresh the page and try again.', 'takeaway-theme')], 403);
    }

    $success = ['message' => __("Thanks! We'll be in touch soon.", 'takeaway-theme')];
    if (($_POST['website'] ?? '') !== '') {
        wp_send_json_success($success);
    }

    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $message = $_POST['message'] ?? '';
    $topic = $_POST['topic'] ?? '';
    if (!is_string($name) || !is_string($email) || !is_string($message) || !is_string($topic)) {
        wp_send_json_error(['message' => __('Please check the form fields.', 'takeaway-theme')], 400);
    }
    $name = wp_unslash($name);
    $email = trim(wp_unslash($email));
    $message = wp_unslash($message);
    if (strlen($name) > 480 || strlen($email) > 254 || strlen($message) > 16000
        || mb_strlen($name) > 120 || mb_strlen($message) > 4000) {
        wp_send_json_error(['message' => __('Please shorten your message or name and try again.', 'takeaway-theme')], 400);
    }
    $name = sanitize_text_field($name);
    $message = sanitize_textarea_field($message);
    if ('' === $name || '' === $message) {
        wp_send_json_error(['message' => __('Please fill in all required fields.', 'takeaway-theme')], 400);
    }
    if (!is_email($email)) {
        wp_send_json_error(['message' => __('Please enter a valid email address.', 'takeaway-theme')], 400);
    }
    $topics = tt_contact_topics();
    $topic = wp_unslash($topic);
    if ($topic !== '' && !isset($topics[$topic])) {
        wp_send_json_error(['message' => __('Please choose a topic from the list.', 'takeaway-theme')], 400);
    }
    if (!tt_contact_throttle()) {
        wp_send_json_error(['message' => __('Please wait a minute before sending another message.', 'takeaway-theme')], 429);
    }

    $ticket=class_exists('TTOS_Support_Inbox') ? TTOS_Support_Inbox::create($name,$email,$topic!==''?$topics[$topic][1]:'General enquiry',$message) : 0;
    if ($ticket) $success['message']=sprintf(__('Your request #%d has been received.', 'takeaway-theme'),$ticket);
    $to = is_email(tt_email()) ?: (string) get_option('admin_email');
    $subject = sprintf('[%s] Contact message', sanitize_text_field(get_bloginfo('name')));
    $topic_line = $topic !== '' ? sprintf("Topic: %s\n", $topics[$topic][1]) : '';
    $body = sprintf("Name: %s\nEmail: %s\n%s\nMessage:\n%s", $name, $email, $topic_line, $message);
    $headers = array('Reply-To: ' . $email);
    if (class_exists('TTOS_Emails')) {
        $heading = __('New contact message', 'takeaway-theme');
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $message_html = TTOS_Emails::render($heading, '<p>' . nl2br(esc_html($body)) . '</p>');
        $accepted = TTOS_Emails::send('shop', 'contact', $to, $subject, $message_html, $headers);
    } else {
        $accepted = wp_mail($to, $subject, $body, $headers);
    }
    if ($accepted || $ticket) {
        wp_send_json_success($success);
    }
    wp_send_json_error(['message' => __('We couldn’t send your message. Please try again in a minute or call the shop.', 'takeaway-theme')], 503);
}
add_action('wp_ajax_tt_contact',        'tt_handle_contact');
add_action('wp_ajax_nopriv_tt_contact', 'tt_handle_contact');

/* ── Nav filter — tag the "Contact" item so JS can target it ── */

add_filter('nav_menu_css_class', function (array $classes, WP_Post $item, stdClass $args): array {
    if (
        isset($args->theme_location) &&
        'primary' === $args->theme_location &&
        'contact' === mb_strtolower(trim($item->title), 'UTF-8')
    ) {
        $classes[] = 'tt-contact-trigger';
    }
    return $classes;
}, 10, 3);
