# Takeaway OS: definition of ready, design spec

**Date:** 8 December 2026
**Owner:** Sonny (Inkfire)
**Status:** approved scope from conversation on 8 December 2026. Prices, contracts and the sales page are out of scope.
**Base:** theme `0.3.35-rc.3`, plugin `1.3.13-rc.4`. That is commit `fecb3bd` plus Codex's uncommitted working tree, snapshotted as `acd4810` on `feature/os-ready`.

## 1. What "ready" means

Takeaway OS is ready to sell when an independent UK takeaway can do all of the following on the shipped theme and plugin:
- be set up and rebranded quickly by Inkfire;
- run delivery and collection service from the back office;
- edit its own branding, images and text;
- switch paid features on and off;
- show customers a clean, fast storefront that always matches those switches.

It must do this on PHP 8.2+ and the current WordPress and WooCommerce. Each area below ends with a **Done means** list, and an area is only finished when every line is proven with evidence. Evidence means passing tests, or browser checks at 375/768/1440 px recorded against the exact version.

### Out of scope (decided)

- **Dine-in.** No table booking, QR table ordering, eat-in tickets or table management. `qr_ordering` has been removed from the registry, the add-on catalogue and the default settings (Sonny, 8 December 2026). Multi-location stays as a roadmap item.
- **A native mobile app** for customers or drivers.
- **Paid third-party APIs** for core features: Google Places, Google Distance Matrix, Meta Graph and paid SMS by default. Every core feature must run at zero ongoing cost.
- **Multi-location.** It stays a roadmap item, not ready.
- **Two-way till (POS) sync.** It stays a roadmap item, not ready.
- **Inkfire sales page and pricing.** Updated after this spec is met.

### Platform floor

| Item | Minimum |
|---|---|
| PHP | 8.2 |
| WordPress | 7.1 (7.1.5 is the current release on 9 Dec 2026; 7.2 is not out yet) |
| WooCommerce | 11.3 (current release on 8 Dec 2026), HPOS on |

Plugin and theme headers declare these minimums. The plugin refuses to boot with a clear admin notice below them, and the theme shows a matching notice. Code may use PHP 8.2 features. CI or the local runner checks syntax on 8.2 and on the latest PHP, with no deprecation notices from our own code.

## 2. The core rule: one feature registry

> If a feature is switched off in the back office, every trace of it disappears from the front end. If it is switched on, it appears everywhere it belongs.

Today the switches live in `ttos_settings.modules` and are checked ad hoc with `TTOS_Settings::module_enabled()`. That is 14 checks in 5 files, and none in the theme. As a result, the header nav always links to Meal Deals and Rewards, and the account page always shows a rewards panel, even with those modules off.

**Design:** `TTOS_Feature_Registry` is the single source of truth, read by the plugin, the theme, the Manager (React), the setup wizard and later the sales page.

Each feature declares:
- `key`
- `label`
- `group` (core, ordering, growth, operations, social, integration)
- `tier` (core / add-on)
- `status` (ready / roadmap)
- `requires` (other features or capabilities)
- `surfaces`: a list of public surface IDs it owns. Examples: `nav.meal_deals`, `account.rewards_panel`, `shortcode.takeaway_rewards`, `endpoint.takeaway-rewards`, `checkout.loyalty_redeem`, `home.reviews`, `page.meal-deals`.

API:
- `TTOS_Feature_Registry::enabled( $key ): bool` — the switch is on, the feature is not `roadmap`, and all `requires` are met.
- `TTOS_Feature_Registry::surface_visible( $surface_id ): bool` — true only when every feature owning that surface is enabled. The exception is shared rewards surfaces (`account.rewards`, `nav.rewards`, `page.rewards`, `shortcode.takeaway_rewards`), which show when **any** owner is on, so loyalty or stamp cards alone is enough. A surface no feature claims is always visible.
- There is no early-access state (decision, 8 Dec 2026). Every built feature is ready and follows its switch. Integrations (SMS, printer, enhanced KDS, EPOS) show "Setup required" until their provider details are filled in, but the switch itself is never blocked.
- `ttos_feature_enabled( $key )` and `ttos_surface_visible( $id )` are global helpers the theme calls, guarded with `function_exists` so the theme still works without the plugin.
- Filter `ttos_feature_enabled` for tests and one-off overrides.
- The REST endpoint `GET /ttos/v1/features` returns the public registry: keys, labels, status and enabled. Manager and the wizard read it.

**Enforcement:**
- Shortcodes owned by a disabled feature render nothing.
- Account endpoints owned by a disabled feature are not registered, so their URLs go to the account dashboard.
- Pages created for a feature are not shown in the nav when it is off.
- Server-side actions (redeem points, apply a meal deal, send an SMS) refuse when the feature is off, even if the request is forged.
- **Switching a module off never deletes data.** Switching it back on restores the prior state.

**Test contract:** an automated test walks every registry feature × every surface it owns. With the feature off, the surface must be absent from the rendered output and server actions must refuse. With it on, the surface must render. Adding a feature without declaring its surfaces fails the test.

**Done means**
- [ ] Every module in `TTOS_Admin::module_catalog()` and every new feature in this spec is in the registry with its surfaces.
- [ ] No direct `module_enabled()` calls remain outside the registry.
- [ ] The theme nav, home sections, account dashboard, menu page, checkout and footer read surfaces from the registry.
- [ ] The registry surface test passes for every feature in both states.
- [ ] Turning a feature off, then on, loses no customer, order, points or settings data.

## 3. Back office (CRM)

The back office is everything the owner, manager and kitchen use. Native WordPress screens stay as fallbacks until the React Manager version of that screen is accepted (as in `BUILD-TRACKER.md`), but every Manager screen must end up **editable, not read-only**.

| Workspace | Done means |
|---|---|
| **Today** | Open, closed, pause and preorder controls work from Manager with a revision check. It shows live counts and takings from paid web orders, plus late-order and driver warnings. |
| **Order management** | Manager Order Desk performs all native actions: accept/reject, start prep, mark ready, assign driver, out for delivery, delivered/collected, resend, notes. It uses the shared per-ticket lock. Sound and acknowledgement alerts. It filters by service, status and slot, shows the predicted arrival per delivery, and recovers from offline. |
| **Kitchen** | Large-type tickets with modifiers, allergens and notes. Prep timers. Touch and keyboard. Same lock and stage rules as the Order Desk. |
| **Menu** | Manager edits categories and order, items, photos, prices, variations and modifier groups, allergens, sold out, stock counts and availability windows, with bulk tools. The native editor stays a fallback. |
| **Content (CMS)** | Manager edits every homepage section, page text, image, policy page, opening hours, SEO title/description and footer. Draft → preview → publish, with a revision history and restore. Covers the content used by every preset. |
| **Customers** | Directory, profile, history, paid spend after refunds, tags, notes, consent, export, erasure (as accepted now). CRM Pro segments and campaigns show only when CRM Pro is on. |
| **Reviews and social** | See §7. |
| **Analytics** | See §5. |
| **Add-ons** | One screen listing every registry feature with status (Included / Off / On / Setup required / Roadmap). Authorised owner or Inkfire switches. Shows exactly what turning it on adds to the site. |
| **Staff and roles** | Owner, manager, kitchen and **driver** roles, each limited to what it needs. Owners invite and remove staff. |
| **Settings and launch** | Business identity, services, delivery rules, payments status, email status and launch health. Inkfire-only items are hidden from owners. |

**Done means**
- [ ] Every row above works end to end in Manager on a disposable HPOS install, with role tests for owner, manager, kitchen, driver and anonymous.
- [ ] Every write uses a revision or lock check, so stale saves are refused.
- [ ] No Manager screen is read-only where its native equivalent can edit.

## 4. Ordering: delivery and collection

Builds on what has already passed local acceptance: menu, modifiers, allergens, basket, classic checkout, tracker, reorder, scheduling and pause.

### 4.1 Customer ordering, done means
- [ ] Menu with fast category navigation, search, photos, modifiers (required/optional/max), allergens per item and per separate extra, sold-out and availability windows.
- [ ] Delivery or collection, ASAP or scheduled slot, postcode check before checkout, minimum order, delivery fee and free-delivery threshold, preorder when closed.
- [ ] Guest and signed-in checkout through WooCommerce gateways. Server-side validation of choices, stock, slot, postcode and totals. Tested for expired slot, invalid postcode, declined/abandoned payment, double submit, duplicate gateway events and refund.
- [ ] Order tracker for signed-in and verified guest, showing kitchen milestones and the predicted arrival window (§4.3).
- [ ] Account: history, reorder at current prices, saved addresses, preferences, rewards (only when loyalty or stamps are on).

### 4.2 Drivers (no app)

- **Role:** `ttos_driver`. It can read only the deliveries assigned to it, and only the fields needed: order number, customer first name, phone, delivery address, delivery notes, items count, total, and payment state (paid / cash to collect). It cannot see menus, settings, other drivers' orders, or customer history.
- **Assigning:** on the Order Desk and kitchen board, a ready (or preparing) delivery order gets an "Assign driver" select. Assignment is stored on the order (`_ttos_driver_id`, `_ttos_driver_assigned_at`) and audited.
- **Driver page:** `/driver/` is a mobile-first page served by the plugin, outside the theme. It is installable to the home screen with a web manifest, and needs no app store. It lists "My deliveries" in due order. Each card has **Navigate** (opens `geo:`/Apple/Google Maps with the address), **Call**, then **On my way** → **Delivered**. Large tap targets. It refreshes every 30 s and recovers when offline.
- **States:** "On my way" sets the existing delivery stage *Out for delivery*. "Delivered" sets *Delivered* (order complete). Both use the shared per-ticket lock and stage rules, so the Order Desk, kitchen, tracker and driver always agree. Payment status is never changed by a driver action.
- **Without drivers:** if no driver users exist, or the feature is off, the owner marks Out for delivery and Delivered on the Order Desk, as today.
- **Feature:** `drivers` (core, ready). Surfaces: `desk.assign_driver`, `page.driver`, `tracker.driver_stage`.

**Done means**
- [ ] A driver sees only their own assigned deliveries. A forged request for another order returns 403. Kitchen, manager and anonymous users cannot use the driver endpoints.
- [ ] On my way / Delivered move the order through the same stages as the Order Desk. They are idempotent, refuse when stale, and never touch the WooCommerce payment status.
- [ ] The driver page works by touch and keyboard at 375 px, can be added to the home screen, and recovers from a lost connection.

### 4.3 Predicted delivery time (zero cost)

1. **Geocode** the shop postcode once (on settings save) and each delivery postcode at checkout, using postcodes.io. It is free, needs no key and runs on open ONS data. Only the postcode is sent. Results are cached in a transient/option for 30 days. The base URL is filterable, so Inkfire can self-host postcodes.io later.
2. **Travel minutes** = haversine distance (km) × road factor (default 1.3) ÷ average speed (km/h; owner setting per vehicle: bike 15, scooter 25, car 30) × 60.
3. **Arrival window:**
   - *Before ready:* now + remaining prep + handover buffer (default 3 min) + travel.
   - *After "On my way":* departure time + travel.
   - Shown as a 10-minute window, rounded to 5 minutes, e.g. "19:35–19:45".
4. **Learning:** every completed On my way → Delivered records the actual minutes against the postcode district (e.g. `BH10`). Once a district has 5 or more trips in the last 60 days, its median replaces the formula's travel time, so the estimate improves over time.
5. **Fallbacks:**
   - postcode lookup fails or times out after 3 s: use the shop's fixed delivery time setting
   - feature off: use the fixed delivery time
   - the window is never presented as a guarantee
6. **Where it shows:** checkout (estimated window), tracker, Order Desk (late warning when the predicted arrival passes the promised slot), driver card, and analytics (average delivery time by district).
7. **Feature:** `delivery_eta` (core, ready). Surfaces: `checkout.eta`, `tracker.eta`, `desk.eta`, `driver.eta`.

**Done means**
- [ ] Unit tests for haversine, the window maths, rounding, the district median taking over at 5 or more trips, and fallback on lookup failure or timeout.
- [ ] No personal data other than the postcode leaves the site.
- [ ] With the feature off, all four surfaces show the fixed delivery time instead.

## 5. Analytics that make sense

Builds on the accepted native Sales screen and CSVs, which reconcile to paid WooCommerce orders and apply refunds to the original day.

**Done means**
- [ ] One analytics screen in Manager, in plain English, answering the owner's questions: how much did I take today, this week and this month; how many orders; average order; delivery vs collection; card vs cash; best sellers; quiet and busy hours; repeat vs new customers; average delivery time by area; marketplace fees avoided (an estimate, labelled with its assumption).
- [ ] Every figure reconciles to WooCommerce paid orders in the shop currency, with refunds applied, and has a one-line "how this is worked out" note.
- [ ] Date ranges (today, 7 days, 30 days, custom) and a comparison with the previous period.
- [ ] Analytics Pro extras (margin hints, product trends, owner email report) appear only when Analytics Pro is on.
- [ ] CSV and daily close export unchanged, with the same reconciliation tests.
- [ ] Empty states for a new shop with no orders.

## 6. Storefront, presets and front-end editing

### 6.1 Presets (the 17 looks)

The 17 storefront looks from the showroom are rebuilt inside the theme on real WooCommerce data, per `takeaway-looks-wt/docs/superpowers/plans/2026-12-07-storefront-looks.md`.

**Done means**
- [ ] All 17 looks render the real menu, basket, checkout, account and tracker.
- [ ] Each look reads the same brand tokens: palette, typography, radius, buttons, imagery, and every editable content field.
- [ ] Every look respects every registry surface: a feature that's off leaves no gap, empty heading or dead link.
- [ ] Each look is checked at 375/768/1440 px with a long menu, a short menu, no photos, and all optional features on and all off. Keyboard, focus, contrast and reduced motion are checked too.
- [ ] Only Inkfire switches looks. Owners edit content within a look.

### 6.2 Front-end editing

Owners customise branding, images and text from the storefront itself, as designed in the prototype.

**Done means**
- [ ] A signed-in owner sees an **Edit page** toggle on the storefront. Editable text becomes inline-editable. Images get a **Replace** control that uses the media library with owner-safe permissions. Sections get show/hide and reorder controls.
- [ ] A brand panel edits logo, colours (with contrast checks), fonts from the approved list, and button style.
- [ ] Changes save as a **draft**, can be previewed, then **published**. There is a revision history with restore, shared with the back-office CMS (§3), so the two never disagree.
- [ ] Every text, image and colour in every preset is editable. Every section can be hidden.
- [ ] Editing UI is never shown to customers or other roles. All writes need a nonce, a capability check and sanitisation.
- [ ] Checked at 375/768/1440 px and by keyboard.

### 6.3 Customer experience

**Done means**
- [ ] Menu to paid order in no more than 3 steps on a phone, with no dead ends. Errors explain what to do next. Loading, empty and failure states are designed for the menu, basket, checkout and tracker.
- [ ] Core Web Vitals on a mid-range phone profile: LCP < 2.5 s, CLS < 0.1, INP < 200 ms, on the default look with real photos.
- [ ] WCAG 2.2 AA practices are applied and audited on the full order journey (no conformance claim until audited).

## 7. Social proof (zero cost)

Feature `reviews` (core, ready) and feature `social` (core, ready). No paid APIs, and no scraping of sites whose terms forbid it.

**Reviews, done means**
- [ ] **The site's own reviews:** after a completed order, an optional "How was your food?" email with a 1–5 rating and comment, using WooCommerce product/store reviews. Owner approval comes before anything is shown. Unsubscribe is respected.
- [ ] **Owner-entered reviews:** the owner pastes a review from Google, Just Eat, Deliveroo, TripAdvisor or Facebook with the source, reviewer first name, date, star rating and a link to the original. They are shown with a "Read more on {source}" link.
- [ ] **Review buttons:** "Review us on Google" (from the owner's Place ID or review link) and "Review us on TripAdvisor" (from the owner's listing URL), shown after an order and in the footer.
- [ ] **Free plugin slot:** if a supported free review plugin (for example Trustindex "Widgets for Google Reviews" free tier) is active, the reviews section can render its shortcode instead. The owner chooses which source shows.
- [ ] No Review schema for reviews we don't host. AggregateRating only from the site's own approved reviews.
- [ ] Rating summary and review carousel surfaces follow the registry.

**Social, done means**
- [ ] Profile links for Instagram, Facebook, TikTok, X and YouTube in the header and footer, each shown only when filled in.
- [ ] YouTube video embeds in a homepage section, using privacy-enhanced `youtube-nocookie.com`, click-to-load.
- [ ] Instagram and Facebook feed slots render a supported free feed plugin's shortcode when one is active. Otherwise they show profile buttons only. We build no Meta API integration.

## 8. Modular add-ons

**Done means**
- [ ] Every add-on in the registry has a written contract: what it adds (surfaces, settings, screens, jobs), which data it owns, what happens when it is switched off (hidden, data kept), and its tests.
- [ ] Turning each add-on on and off works from the Add-ons screen. The front end changes immediately, with caches purged.
- [ ] **Ready add-ons** (must be fully working): loyalty points (including redemption at checkout — `redeem_rate_pence` is currently unused), stamp cards, meal deal builder, CRM Pro, advanced delivery zones, Inventory Lite, Analytics Pro, accounting CSV, allergen filters, promo engine.
- [ ] **Integration add-ons** (SMS, printer, enhanced KDS, EPOS): ready and switchable (no early access). Phase 5 proves deduplication, retries and failure visibility with a provider sandbox and shows "Setup required" until provider details exist.
- [ ] Entitlement (who has paid) is separate from the switch, and not enforced by a hidden button. That is out of scope here beyond "only Inkfire or an authorised owner can switch".

## 9. Setup and rebrand wizard ("Set")

An Inkfire-only checklist on a freshly copied site, driven by Claude or Codex through an MCP connector. It runs at zero cost to the client, because the AI comes from Inkfire's own subscription.

**Flow:**
1. Inkfire copies the master site to the client's new domain. The wizard **refuses to run on the master** (takeaway.inkfire.dev), or wherever `home_url` doesn't match the request host. There is no override.
2. Inkfire opens **Takeaway OS → Set** and enters the business name, takeaway type, chosen look and features to switch on. Those features are written to the registry.
3. Inkfire supplies the brand: logo, colours and fonts from the approved list, plus the menu (PDF, photo, CSV or text). The intake magic link from the July spec is an optional extra source.
4. The AI works through a **checklist** exposed as WordPress Abilities / MCP tools:
   - set identity
   - apply the look
   - set the brand tokens
   - upload logo and photos
   - create menu categories, items, modifiers and allergens from the supplied menu
   - opening hours
   - delivery zones
   - fill homepage content
   - draft policy pages (never published automatically)
   - switch features
   - remove the showroom and unused looks
   - run Setup Health
5. Each item shows live status (to do / in progress / done / needs a human) with what was changed. Items can be reset or skipped. Everything the AI writes goes through the same capability-checked services as the UI, never raw SQL.
6. It finishes with Setup Health and the existing Go Live checklist. Inkfire reviews the drafts and publishes.

**Done means**
- [ ] The checklist and its abilities exist, are capability-gated to Inkfire administrators, and refuse on the master site.
- [ ] A dry run from a fresh copy to a branded, menu-filled, Setup-Health-green site works with Claude via MCP, starting from a supplied logo, colours and a sample menu.
- [ ] Rebrand: re-running brand and look on a live site changes only branding and look, never orders, customers or menu prices.
- [ ] Every ability is idempotent (re-running gives the same result) and records what it changed.

## 10. Code quality and release

**Done means**
- [ ] The platform floor (§1) is in the headers and enforced at runtime.
- [ ] Backend and Manager tests pass. New features have tests written first. The registry surface test (§2) runs in the suite.
- [ ] PHP syntax lint on 8.2 and the latest PHP, with no deprecations from our code. PHPStan level 6 on new and changed files.
- [ ] Security: nonces and capability checks on every write, sanitise input, escape output, prepared queries, and no secrets in front-end code. A WordPress security review is done before release.
- [ ] Release packages for the theme and plugin, with a change log, operator runbook, training cards and a rollback procedure, all checked on a disposable install.
- [ ] Provider sandbox payments (pay, decline, refund) and live mail delivery are verified before any merchant pilot.

## 11. Delivery phases

1. **Phase 1 (this branch):**
   - platform floor
   - feature registry, with the theme and plugin wired to it and the surface test
   - drivers
   - predicted delivery time
2. **Phase 2:** Manager becomes editable: Today, Order Desk with driver assignment, Menu, Content with draft/publish/revisions.
3. **Phase 3:** storefront: the 17 looks on real data, plus front-end editing.
4. **Phase 4:** reviews and social; analytics.
5. **Phase 5:** add-on completion (loyalty redemption and the rest) and the Add-ons screen.
6. **Phase 6:** Set wizard with MCP abilities.
7. **Phase 7:** release hardening, packages, provider sandbox, pilot.

Each phase ends with a Codex check against this spec before the next starts.
