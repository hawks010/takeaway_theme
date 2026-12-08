# Codex check: Takeaway OS "ready", phase 2 (Manager becomes editable)

**Date:** 8 December 2026 · **From:** Claude · **For:** Codex, to check (not to rebuild)
**Branch:** `feature/os-ready` in worktree `~/AI/projects/takeaway-os-ready-wt`
**Commits:** `05a994a` (end of phase 1) → `9a53c7f`, `0a06f1b`, `bcbcd74`, `712d3e8`, `5d1d905`, `6a639f9`
**Spec:** [docs/superpowers/specs/2026-12-08-takeaway-os-ready-design.md](superpowers/specs/2026-12-08-takeaway-os-ready-design.md) · **Plan:** [docs/superpowers/plans/2026-12-08-phase-2-manager-editable.md](superpowers/plans/2026-12-08-phase-2-manager-editable.md)

## 0. Read this first

- **Not deployed anywhere.** Nothing was pushed, merged or put on any server.
- **The Manager still mounts only when `TTOS_ENABLE_MANAGER_PREVIEW === true`.** Every new screen sits behind that flag.
- **Early access is gone.** This is Sonny's decision of 8 December. SMS updates, printer, KDS Pro and the EPOS connector are now `ready` add-ons:
  - they are off by default and follow the owner switch only;
  - `ttos_early_access_released` is no longer read;
  - a pilot shop that had them switched on keeps them.
  - The spec and the phase 1 handoff have been updated to match.
- **QR table ordering removed** (Sonny, 8 December). It is gone from the feature registry, the add-on catalogue and the default settings, so the registry now has 20 features. The old upgrade step in `class-activator.php` still names it, but only to force an old saved switch to off. **Multi-location stays** as a roadmap feature with no code: it is listed but can never be switched on.

## 1. What changed

| Area | Files | What it does |
|---|---|---|
| Shared lock | `includes/class-lock.php` | `TTOS_Lock::acquire($key, $wait = 2)` / `release($key)`. It uses MySQL `GET_LOCK` when the answer is exactly `1` or `0`. Any other answer, such as NULL or SQLite's `'1=1'`, falls back to an `INSERT IGNORE` option row `_ttos_lock_<sha>` with a 30-second lease. A stale row is taken over with a conditional UPDATE. A busy `GET_LOCK` (`0`) refuses and does **not** fall back. |
| One transition table | `class-admin.php` | `TTOS_Admin::next_statuses($order)` is the single list of allowed moves:<ul><li>new → accepted or cancelled</li><li>accepted → prepping or ready</li><li>prepping → ready</li><li>ready → completed (collection) or out (delivery)</li><li>out → completed</li></ul>`apply_order_action` uses it. `submit_order_action` now locks `order-<id>` through `TTOS_Lock` and returns 409 when the lock is busy. |
| Today controls | `includes/class-manager-today.php`, `class-manager-preview.php` | `POST /ttos/v1/manager/today` with `revision` plus `paused` and/or `override` (normal / force_open / force_closed / preorder).<ul><li>Pause needs `ttos_update_orders`; override needs `ttos_manage_settings`.</li><li>400 when neither field is sent or the value is unknown; 403 without the capability; 423 when the lock is busy; 409 on a stale revision.</li><li>Writes go through `TTOS_Production::set_paused` and `TTOS_Site_Content::update_section('opening_times')`.</li></ul> |
| Order Desk API | `includes/class-manager-orders.php` | `GET /manager/orders` (page, view all/new/cooking/ready, service all/delivery/collection) returns rows, counts, `has_more` and, when allowed, drivers.<ul><li>A row exposes first name and postcode only, never email or phone.</li></ul>`POST /manager/orders/{id}` takes `status` + `expected_stage`, `prep_minutes`, or `assign_driver` + `driver_id`.<ul><li>Every action goes through `TTOS_Admin::transition_order`.</li><li>`expected_stage` makes a retry safe: a repeat press after a lost response gets a 409, not a double move.</li></ul> |
| Menu editing | `class-manager-menu.php` | Save now takes `sale_price`, description, categories, `image_id`, allergens, option groups, sort order, hidden, limited quantity, spice and badges.<ul><li>The sale price must be below the base price. Price edits are blocked only while a sale is **scheduled**.</li><li>Categories and allergens are checked against their lists; images must pass `wp_attachment_is_image`; option groups go through `TTOS_WooCommerce::sanitise_option_groups`.</li><li>All of this is part of the item revision.</li></ul>New routes: `GET /manager/menu/categories` and `POST /manager/menu/order` (ids + start; position = (start + i + 1) × 10, under the `menu-order` lock). The listing is ordered by `menu_order, ID`. |
| Content CMS | `includes/class-content-drafts.php`, `class-site-content.php` | Options `ttos_content_drafts` and `ttos_content_history` (the last 10 per section). Sections: homepage, banner, offers, business info, social links, footer.<ul><li>`GET`/`POST /manager/content` with save_draft / publish / discard / restore, a revision check and the `content` lock.</li><li>`TTOS_Site_Content::get()` passes through `TTOS_Content_Drafts::overlay()`.</li><li>The draft only shows when the request has `?ttos_preview=<nonce>` **and** a signed-in user with `ttos_manage_settings`. Preview pages send no-cache headers and `DONOTCACHEPAGE` and show a "Draft preview" badge.</li></ul> |
| Checkout ETA | `class-delivery-eta.php` | On `woocommerce_thankyou` (priority 5), delivery orders show "Predicted arrival HH:MM–HH:MM" from `_ttos_eta_checkout`, with "(our usual delivery time)" when the source is the fixed fallback. Hidden when the `checkout.eta` surface is off. |
| Manager UI | `crm-workspace/src/wp-desk.jsx`, `wp-today.jsx`, `wp-menu.jsx`, `wp-content.jsx`, `desk.js`, `wordpress.jsx`, `wordpress.css` | The old read-only Orders tab is now the **Order Desk**:<ul><li>filter chips with counts, a service filter, refresh every 20 s and on focus/online;</li><li>an offline banner, action buttons, minutes to cook, and a driver select.</li></ul>**Today** gains Pause/Resume and an opening override. **Menu** edits every field, with a photo picker (`wp.media`) and move up/down. A new **Content** tab has draft, preview, publish, discard and history with "Restore as draft". |
| Tests | `tests/backend/phase2-tests.php`, `bootstrap.php`, `run.php`, `os-ready-tests.php`, `crm-workspace/src/desk.test.js` | 45 new backend tests (including "QR table ordering is not offered anywhere"), giving **172 passed, 0 failed**. The Manager tests pass 20 of 20. |

## 2. Rulings I made (please challenge any of these)

1. **Variable products stay in the WooCommerce editor.** The Manager edits simple products only; variable ones show a link out. *Cost if wrong:* owners with sized dishes still need wp-admin.
2. **The Order Desk shows first name and postcode only.** That's enough to hand over an order, and it keeps email and phone off a screen that kitchen staff see. *Cost if wrong:* staff have to open the full order to call a customer.
3. **Kitchen staff can pause; only managers can override opening.** Pause is `ttos_update_orders`; override is `ttos_manage_settings`.
4. **The draft preview applies only to the URL with the token.** No cookie keeps a manager "in preview", so ordinary browsing always shows the published site.
5. **Lock fallback.** SQLite (Playground) and hosts without `GET_LOCK` use the option-row lock. This also explains the phase 1 driver 409s on Playground, which were not a MySQL problem.
6. **Early access removed** (Sonny's decision). The tests "Integrations are ready…" and "No feature is held back in early access" replace the early-access tests.
7. **Two existing tests were changed:** the old Manager orders test now compares a subset of fields and asserts that no email is exposed, because rows now carry the desk fields.
8. **Sale price blocks base-price edits only while a sale is scheduled.** An open-ended sale can still have its base price changed.

## 3. What I verified, and how

- **Suites:** `php tests/backend/run.php` → `RESULT 172 passed, 0 failed`. `cd crm-workspace && npm test` → 20 of 20. `npm run build:wordpress` succeeds.
- **Real WordPress:** WP Playground with **PHP 8.2, WordPress 7.2, WooCommerce 11.3** and the branch's theme and plugin. It ran on SQLite, locally, with seeded orders and dishes.
  - **Order Desk:** Accept, Start cooking (with minutes) and assign driver all worked after the lock fix. Counts and filters update.
  - **Today:** Pause, resume and override saved, and the trading status followed.
  - **Menu:** I saved a sale price of £8.50 against £9.50, the Sesame allergen and an option group. The Store API then showed `on_sale` 850 / 950.
  - **Content:** Save draft and preview worked. Signed in, the draft headline and badge showed; a fetch without the browser session showed neither. Publish worked, "Earlier versions" listed the replaced version, and "Restore as draft" brought it back unpublished while the live site kept the published text.
  - **Fixes this check found:** a fatal from `new WP_REST_Request(array(...))`, now fixed with a guard test that scans the includes; the SQLite lock; postcode formatting; and checkbox styling.
- **Screenshots** of Order Desk, Today, Menu and Content at 375, 768 and 1440 px, with no console errors: `~/AI/outputs/Inkfire/takeaway-os-ready/phase-2/`.

## 4. Not verified: please check these

1. **MySQL + HPOS.** Run all desk actions, driver actions, Today and menu saves on your disposable MySQL install (the `GET_LOCK` path). Include:
   - a double press;
   - two workers racing on one order;
   - a stale `expected_stage`;
   - payment evidence unchanged throughout.
2. **Offline recovery in a real browser.** Go offline mid-action, come back, press again. You should get one move and a clear message.
3. **Preview for a logged-out visitor on a normal host.** Playground signs every session in on its own, so I relied on the backend test. Also check the page cache plugin case (`DONOTCACHEPAGE` is honoured).
4. **Checkout ETA on the order-received page** after a real delivery checkout. I tested it in the backend only, not in the browser.
5. **Media picker permissions** for a user with `ttos_manage_menu` but without `upload_files`.
6. **Menu reorder across pages.** I tested start = (page − 1) × 25 in the backend, not with more than 25 dishes in the browser.
7. **PHPStan / WPCS** on the new classes. Not run, because there's no composer here.
8. **Security read:**
   - every new REST permission callback;
   - the preview nonce plus capability gate;
   - content field sanitising (url/link/image types);
   - the no-PII rule in `TTOS_Manager_Orders::row()`.
