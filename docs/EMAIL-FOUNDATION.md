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

1. Clone the clean master in Hostinger and initialise the client on its new domain.
2. Save **Business details** and **Branding** in Launchpad. Enter the inbox that should receive new orders in **Shop email**. The shop name and branding flow through to the email templates.
3. In **Launchpad → Go live**, send one test to the shop inbox. Confirm it arrived before taking live orders.

### Inkfire master setup

Activate and connect SMTP2GO once on the master and configure a verified From address. Use the inherited sender on clones, with the shop name displayed and replies going to the shop inbox. Verify a client's own sending domain only if they want to send from it. Check the connection after cloning, since host-level secrets or settings dependent on WordPress salts can need reinjection. Never put credentials in a public export.

Inkfire owns provider quota and bounce alerts, and off-site storefront and email monitoring. Use the storefront URL and `/wp-json/ttos/v1/email-health` in the monitor. Confirm an alert reaches Inkfire and the shop through a channel independent of the site's mail connection. If an order email fails, use the order board to find the ticket and the email log and provider activity to decide whether to resend.

## What the log means

The filterable log keeps time, audience, event, order ID and handoff result for 30 days. Awaiting handoff means WooCommerce reached a new-order transition. Accepted means the configured mailer returned success. Delivered, deferred, rejected and bounced are provider-side outcomes. The application log excludes message bodies, addresses and order or reset tokens. Keep the master free of client orders and email history. A private Hostinger clone can inherit the enabled transport and sender.
