# Takeaway email foundation

## Template ownership

| Message | Trigger and routing | Foundation |
| --- | --- | --- |
| New order and shop exceptions | WooCommerce status transitions and saved WooCommerce email recipients | Branded shell, existing item, payment and fulfilment details, and an order-board link on new orders |
| Order confirmation, on-hold, completed, refund, invoice/payment link | WooCommerce and the order's billing contact | Branded shell around the original WooCommerce order, tax, totals and gateway details. Track links on active orders. WooCommerce plain-text and multipart options remain available |
| Customer account, password reset and order notes | WooCommerce account and order events | Branded HTML shell. Existing link, identity and recovery rules apply |
| Ready for collection and out for delivery | Kitchen stage change after an owner enables the option in Takeaway OS → Emails | Queued once per eligible stage, using WooCommerce billing email and the existing protected tracker |
| Contact enquiry | The existing contact form and saved business mailbox, with the existing admin fallback | Branded shop email with the visitor's address in Reply-To |
| Offers and retention | Existing campaign and retention actions, with existing opt-in checks and unsubscribe | Branded offer with code, menu link and optional hero image. Bulk campaigns can continue to use the site's chosen marketing provider |

Use a shared layout and a read-only preview for each message family. WooCommerce handles subjects, extra copy, recipients and enablement. Keeping the transaction content under WooCommerce preserves order details and extension hooks. A second drag-and-drop builder is unnecessary for the foundation. The wrapper targets standard WooCommerce HTML/multipart templates. Sites using WooCommerce's separate block email editor need a block-template acceptance pass before changing that setting.

Launchpad branding supplies the approved logo, accent and optional offers image. Published storefront logo and colour overrides take priority. The business name, address and reply contact come from saved shop details. From-address verification stays with the mail provider. Email white and warm neutral surfaces, dark text and underlined actions keep operational messages legible with remote images disabled. Raster photos are optional and the text carries the message. Test reflow, images off, contrast and actual rendering in client inboxes before handover.

## Set up a client

1. Enter the real shop details in Launchpad and preview Emails. Store transactional and marketing settings independently.
2. Install the official SMTP2GO plugin. Verify the client's sending domain in SMTP2GO using the DNS records it gives you. Use a per-client sending key and one active WordPress mail transport. For a live cutover, validate the sender before switching off the prior transport. Keep API keys out of starter exports.
3. Under WooCommerce → Settings → Emails, set the verified From address and a monitored new-order recipient. Send the existing Setup Health test to an approved mailbox. Check SMTP2GO Activity and confirm it reached the inbox. Monitor the provider quota and set low-credit and bounce alerts independently of WordPress.
4. Run a paid and collection test order using approved test mode and recipients. Verify the shop email, customer receipt, invoice or payment link, refund and account recovery. Enable kitchen progress notifications if the shop wants the extra messages. Test the full journey from a real phone and in Outlook and Gmail.
5. Add the storefront URL and `/wp-json/ttos/v1/email-health` to an independent HTTPS monitor. Route alerts to Inkfire and a monitored shop contact outside the site's mail stack. Confirm the service alerts on both an unreachable site and a 503 response. The endpoint reports WooCommerce new-order readiness and unresolved or overdue new-order handoffs from the past day. It does not send email, check provider inbox delivery, or require a shop login.
6. If a shop email fails, use the WooCommerce/Takeaway order board as the order source. Check the email log and provider Activity before resending from the order. Only resend once the previous delivery can be reconciled.

## What the log means

The filterable log keeps time, audience, event, order ID and handoff result for 30 days. Awaiting handoff means WooCommerce reached a new-order transition. Accepted means the configured mailer returned success. Delivered, deferred, rejected and bounced are provider-side outcomes. The application log excludes message bodies, addresses and order or reset tokens. Exclude the mail log and SMTP2GO settings from client starter copies. Off-site monitoring and provider alerts require a destination and must be configured per shop.
