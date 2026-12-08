# Phase 2: the Manager becomes editable

**Spec:** `docs/superpowers/specs/2026-12-08-takeaway-os-ready-design.md` §3 (back office), §4 (order desk, drivers, ETA).
**Branch:** `feature/os-ready`. PHP tests: `php tests/backend/run.php`. Manager tests: `cd crm-workspace && npm test`.

## Global constraints
- PHP 8.2, WordPress 7.2, WooCommerce 11.3. No new dependencies.
- Every write route: capability check, revision or expected-state check, `Cache-Control: private, no-store`.
- Order stage changes only go through `TTOS_Admin::transition_order` (one lock, one transition table).
- A feature switched off hides its Manager surface too (`desk.assign_driver`, `desk.eta`, `checkout.eta`).

## Tasks
1. **Shared lock** `TTOS_Lock::acquire(string $key, int $wait = 2): bool` / `release()`.
   MySQL `GET_LOCK`; when the database does not support it (`NULL` result, e.g. SQLite) fall back to an
   `INSERT IGNORE` option row that expires after 30 s. Used by orders, menu and Today.
   Tests: GET_LOCK path; fallback path; held lock refuses; stale fallback lock is taken over.
2. **Today write** `POST /ttos/v1/manager/today` `{revision, paused?, override?}`.
   Pause needs `ttos_update_orders`; override (normal, force_open, force_closed, preorder) needs `ttos_manage_settings`.
   Read gains `revision`, `override`, `can_pause`, `can_override`. Stale revision → 409.
3. **Order Desk** `GET /manager/orders?view=all|new|cooking|ready&service=all|delivery|collection` gains customer first name,
   postcode, driver, ETA label, `actions` (next stages from the shared transition table), top-level `drivers`.
   `POST /manager/orders/{id}` `{status|assign_driver, expected_stage, prep_minutes, driver_id}` → `transition_order`;
   returns the fresh order row. `TTOS_Admin::next_statuses($order)` is extracted from `apply_order_action`.
   Manager UI: action buttons, prep-minutes prompt, driver select, auto refresh 20 s, offline banner, retry that is safe
   because `expected_stage` makes a repeat a no-op.
4. **Menu** single-item read returns full details (description, category, image, allergens, option groups, sort order,
   hidden, sale price, stock limit, badges, spice). Save accepts them and delegates to
   `TTOS_WooCommerce::create_or_update_product` inside the lock and revision check.
   `GET /manager/menu/categories`, `POST /manager/menu/order {ids[]}`.
   Ruling: variable products keep variations in the WooCommerce editor; option groups cover sizes and extras.
5. **Content** `TTOS_Content_Drafts`: sections homepage, banner, offers, business_info, social_links, footer.
   `GET /manager/content?section=` → published, draft, field schema, history (10). `POST /manager/content` actions
   `save_draft | publish | discard | restore` with revision check through `TTOS_Atomic_Option`.
   Restore loads an old version into the draft; publishing is a separate step. Preview: signed `?ttos_preview=` link
   for `ttos_manage_settings` users renders the draft and sends no-cache headers.
6. **Checkout ETA**: thank-you page shows the stamped predicted arrival when `checkout.eta` is visible.
7. Build, run on Playground (PHP 8.2, WP 7.2, WC 11.3), screenshots at 375/768/1440, Codex handoff.

## Review focus
- Two staff pressing the same order action at once: the second gets "already at that stage", not a double transition.
- A browser that went offline mid-action retries safely.
- Draft preview link must not leak drafts to logged-out visitors or cached pages.
- Menu save of a product whose sale price was set elsewhere must not wipe the sale price.
- Pause by kitchen staff without settings access still works; override does not.
