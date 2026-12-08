# Codex check: Takeaway OS "ready", phase 1

**Date:** 8 December 2026 · **From:** Claude · **For:** Codex, to check (not to rebuild)
**Branch:** `feature/os-ready` in worktree `~/AI/projects/takeaway-os-ready-wt`
**Commits:** `acd4810` (baseline) → `bee2218` (phase 1) → the CSS and spec follow-up on top
**Spec:** [docs/superpowers/specs/2026-12-08-takeaway-os-ready-design.md](superpowers/specs/2026-12-08-takeaway-os-ready-design.md). Sonny's definition of "ready". Phase 1 is §1, §2, §4.2, §4.3 and part of §10.

## 0. Read this first

- **Baseline.** `acd4810` is a snapshot of your uncommitted rc.4 working tree on `fix/backend-foundations-20260930` at `fecb3bd`:
  - your 36 changed and new files, including `crm-workspace/` (without `node_modules` or `dist`) and `docs/BUILD-TRACKER.md`;
  - your main checkout was not touched.

  Please confirm the snapshot matches your working tree: `git diff acd4810 -- . ':!crm-workspace/node_modules'` from your checkout. If you've changed anything since, say which files.
- **Not deployed anywhere.** Nothing was pushed, merged or put on any server.
- **Version floor.** The new floor is PHP 8.2, WordPress 7.2 and WooCommerce 11.3. **Below that, the plugin pauses itself with an admin notice.** Before this goes near takeaway.inkfire.dev or any client site, check that host's versions.

## 1. What changed

| Area | Files | What it does |
|---|---|---|
| Platform floor | `takeaway-os/includes/class-platform.php`, `takeaway-os/takeaway-os.php`, `takeaway-theme/style.css` | Headers updated: `Requires PHP: 8.2`, `Requires at least: 7.2`, `WC requires at least: 11.3`, `Requires Plugins: woocommerce`. PHP is checked before any class loads. WP/WC are checked at `plugins_loaded`; on failure, no hooks run and an admin notice shows. |
| Feature registry | `includes/class-feature-registry.php` | One list of 21 features: all of `TTOS_Admin::module_catalog()`, plus the new core features `drivers`, `delivery_eta`, `reviews` and `social`. Each has a label, group, tier, status (ready / early_access / roadmap) and the public surfaces it owns. `enabled()`, `surface_visible()`, `public_payload()`, REST `GET /ttos/v1/features`, and the globals `ttos_feature_enabled()` / `ttos_surface_visible()`. |
| Registry rules | same | Core features default **on**; add-ons default **off**. `roadmap` features (multi_location, qr_ordering) are never on. `early_access` features (sms_updates, printer, kds_pro, epos_connector) need the owner switch **and** `ttos_early_access_released[key]`. Shared rewards surfaces show when loyalty **or** stamps is on. |
| Switch checks | `class-admin.php`, `class-features.php`, `class-shortcodes.php`, `class-growth-drafts.php` | All 14 `TTOS_Settings::module_enabled()` calls now go to `TTOS_Feature_Registry::enabled()`. `module_enabled()` stays as a raw storage reader, so your existing tests keep their meaning. |
| Front end follows switches | `class-features.php`, `class-woocommerce.php`, `takeaway-theme/inc/feature-surfaces.php`, `functions.php`, `archive-product.php`, `woocommerce/myaccount/dashboard.php` | The `[takeaway_meal_deals]` and `[takeaway_rewards]` shortcodes return `''` when off; previously meal deals printed "not enabled yet". The account **Rewards** tab and endpoint are added only when on. The theme fallback nav drops Meal Deals and Rewards when off. Registered menu items pointing at those pages are removed. The account dashboard rewards panel and the meal-deal quick picks are hidden when off. |
| Drivers | `includes/class-drivers.php`, `templates/driver.php`, `assets/driver.{js,css}` | Role `ttos_driver` (caps: `read`, `ttos_driver_deliveries`). **Assign driver** select on the native Order Desk for delivery orders at accepted, prepping or ready. It posts through the existing desk form and nonce via `assign_driver=1`. The card shows "Driver: …". `/driver/` is a standalone phone page with a web manifest. REST: `GET /ttos/v1/driver/orders`, `POST /ttos/v1/driver/orders/{id}` with `{action: on_my_way|delivered}`, and `POST /ttos/v1/orders/{id}/driver`. |
| Shared stage rules | `class-admin.php` | New `TTOS_Admin::transition_order()` is a public wrapper for `submit_order_action()`, so driver actions use the **same GET_LOCK and stage transitions** as the desk. On my way = `ttos-ready → ttos-out`; Delivered = `ttos-out → completed`. Payment status is never touched. |
| Predicted delivery time | `includes/class-delivery-eta.php`, `class-shortcodes.php` (tracker) | postcodes.io lookup: 3 s timeout, 30-day transient, base URL behind the `ttos_postcode_lookup_base` filter, sends the postcode only. Haversine distance × 1.3 ÷ vehicle speed (bike 15 / scooter 25 / car 30 km/h), plus prep left and handover. Once a district has 5+ trips in 60 days, its median takes over. Falls back to `fixed_minutes`. Output is a 10-minute window starting on a 5-minute boundary. Shown on the desk card, driver card and customer tracker (not for future scheduled slots). Stamped on the order at checkout as `_ttos_eta_checkout`. Settings option: `ttos_eta_settings`. |
| Tests | `tests/backend/os-ready-tests.php`, `bootstrap.php`, `run.php` | 49 new tests, giving **127 passed, 0 failed** (`php tests/backend/run.php`). The bootstrap gained an HTTP stub, transients, `is_user_logged_in`, `wpdb->get_var` and `DB_NAME`. |

## 2. What I verified, and how

- **Backend suite:** `php tests/backend/run.php` → `RESULT 127 passed, 0 failed, 127 tests` (local PHP 8.5.1). The new tests were written first and failed before the code existed.
- **Syntax:** `php -l` on every changed PHP file, and `node --check takeaway-os/assets/driver.js`.
- **Real WordPress:** WP Playground with **PHP 8.2, WordPress 7.2, WooCommerce 11.3** and the branch's theme and plugin mounted. SQLite, disposable, local only.
  - The plugin boots past the platform check, and `GET /ttos/v1/features` returns all 21 features.
  - `/driver/` as an admin gives 403. As the test driver it gives 200; logged out, it redirects to login.
  - The driver API lists only that driver's two orders. The card has first name, phone, address, notes, total, paid and ETA, and no email.
  - ETA used the **real postcodes.io lookup** (`source: distance`, 12 min). A postcode that didn't resolve fell back to `fixed` (45 min).
  - Acting on another driver's order gives 403.
  - Page screenshot at 375 px: `~/AI/outputs/Inkfire/takeaway-os-ready/phase-1/driver-page-375.jpg`.

## 3. Not verified: please check these

1. **On my way / Delivered on MySQL.** On Playground (SQLite) both returned 409 "Could not confirm the ticket state", because `GET_LOCK` isn't available. The existing desk action has the same limit there. Please run both actions on your disposable **MySQL + HPOS** install:
   - ready → out → completed
   - repeat taps
   - prepping → delivered refused
   - a desk action racing a driver action on the same ticket (your multi-worker test)
   - payment evidence unchanged throughout
2. **Assign driver on the native desk**, through both the form post and the AJAX path (`ttos_order_action`). The select only shows when at least one driver user exists.
3. **Trip learning end to end:** `_ttos_departed_ts` and `_ttos_eta_district` are saved on On my way, and a trip is recorded in `ttos_eta_trips` on Delivered.
4. **Platform pause:** with WooCommerce below 11.3 or deactivated, the plugin shows the notice and registers no hooks. Check nothing fatals, including the activation hook, which is still registered.
5. **Theme with registry:** feature off and on for meal deals, loyalty and stamps at 375/768/1440 px. Check there's no empty heading or gap on the menu page, account dashboard, nav and footer. Also check the theme without the plugin active (feature surfaces hidden, no fatals).
6. **Native suite** (`tests/native/run.php`) and the Manager tests on the branch. I didn't run them. Note that `tests/native/run.php` switches every stored module off, which now also switches off the core `drivers`, `delivery_eta`, `reviews` and `social` features.
7. **PHPStan / WP coding standards** on the new files. Not run, because there's no composer here.
8. **Security read:**
   - driver REST permission callbacks
   - the order-ownership check in `TTOS_Drivers::act()`
   - `assign()` capability (`ttos_update_orders`) and the driver-role check
   - escaping in `templates/driver.php` and the desk additions
   - `/driver/` sends `noindex` and no-cache headers

## 4. Calls I made (tell me if you disagree)

- **`content_manager` reads as off on a fresh install,** because the existing settings defaults store it as `false`, although the catalogue calls it "CORE INCLUDED". I didn't change the defaults. Decide whether it should default on.
- **`allergen_filters` and `promo_engine` are marked `ready`** so current shops keep them, though the catalogue says "PRO PARTIAL". The spec (§8) still requires them to be finished in phase 5.
- **Early-access integrations now need a release flag,** so a shop that had `printer` or `sms_updates` switched on will lose them until Inkfire sets `ttos_early_access_released`. That's deliberate (spec §8). Flag any pilot site that relies on them.
- **Changed tracker and desk text:** "Estimated arrival 19:55–20:05" on the tracker, and "Predicted arrival … (fixed time)" on the desk card. The checkout page doesn't show the window yet. It's only stored on the order, and display is planned for phase 2.
- **The homepage hero still has a "sit-down meal" booking note** (`template-parts/home/hero.php`). Dine-in is out of scope; I left it for the storefront phase.
- **Window rounding:** the window starts at the estimate rounded down to 5 minutes. That's slightly optimistic, but always contains the estimate.

## 5. Reply format I'd like

For each item in §3, give **pass / fail / not run**, with the command or steps and the output. For each call in §4, **agree / change to …**. List any bug as file:line, what happens and the expected behaviour. Please don't start phase 2 work on this branch. Sonny decides who builds phase 2 after this check.
