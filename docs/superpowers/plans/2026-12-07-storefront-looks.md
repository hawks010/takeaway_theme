# Storefront Looks (Phase 2) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild the 17 storefront looks from the prototype (`~/AI/projects/takeaway-studio-ux`) inside Takeaway Theme on real WooCommerce data:
- Every word, image and colour is editable.
- Every element can be shown or hidden.
- Every paid Takeaway OS feature shows on the front end only when it is switched on, and is wired to its backend.
- Inkfire, with AI help, can set up a duplicated site from the command line and hand it to the owner.

**Architecture:**
- A new `inc/storefront/` module in Takeaway Theme renders server-side PHP ports of the prototype's `site.js` views, with the same markup and class names, so the prototype's `site.css` applies unchanged.
- One **content schema** lists every editable path (text, image, colour, list, toggle). The renderer may only output copy, images, colours and sections through that schema. That rule is what makes "everything editable" and "everything can be hidden" testable.
- Live data comes from three places:
  - WooCommerce: the menu.
  - `ttos_site_content` and `ttos_settings`: business details, hours, delivery, branding and modules.
  - A new `ttos_storefront` option: the active look, owner edits and the show/hide map.

**Tech Stack:** PHP 7.4+, WordPress 6.4+, WooCommerce Store API (`/wc/store/v1`), WP-CLI, vanilla JS, Node 20+ and Playwright (export and parity scripts only), WP Playground CLI (local test site).

**Spec:** No separate spec. This plan argues from Sonny's decisions (2026-12-07):
- "Inside theme". "Build the presets like for like". "Keep the functionality and reskin."
- "Make sure all media, written content and colours are editable. All elements to be hidden or shown."
- Setup: "duplicating takeaway.inkfire.dev to a new domain, connect AI, then feed it the brand, content and menu, then the owner will be given access."
- Features: owners turn features on and off and pay for what they use. "Ensure these features are built on the front and connected to the backend."
- "The customer will tell us what preset they like and we will skin it."

**What this settles:**
- The showroom `/demo/` pages stay as static prototype copies.
- takeaway.inkfire.dev is the master site that gets duplicated. The showroom keeps its home page there, and admins preview looks with `?tt_look={key}`.
- Only Inkfire picks the look, never the owner.
- Phase 3 (the inline editor) builds on the schema and `TT_Store::set()` from this plan. Until then, Inkfire edits through WP-CLI.

**Branch / worktree:** `feature/storefront-looks` at `~/AI/projects/takeaway-looks-wt`, based on `fecb3bd`. Do not touch the main checkout at `~/AI/projects/Takeaway theme`: it has uncommitted backend work.

## Global Constraints

- **Like for like:** at 1280×800 and 390×844, each look with its starter content matches the prototype within **0.5% of pixels** (diff threshold 30 summed RGB).
- **Editable:** every visible word comes from a schema path. This includes button and label microcopy, which lives under `ui.*`. Every image comes from a schema image path or a WooCommerce product image. Every colour comes from `brand.*` or a role override. No hard-coded customer-visible copy in views; the only exceptions are prices, dates and numbers derived from data.
- **Can be hidden:** every section, and every optional element inside a section (for example sticker, marquee, app buttons, partner logos, reviews, reels, story, history, FAQ, map, socials and hygiene badge), has a `show.*` key in the schema. Defaults come from the look.
- **Features:** a front-end block for a paid module renders only when `TTOS_Settings::module_enabled($slug)` is true **and** its `show.*` key is on. When a module is off, its block and its scripts are absent from the page, not just hidden with CSS.
- **Who can change what:**
  - Look switching and module toggles: `manage_options` (Inkfire). Module saves keep the existing `ttos_module_lock_hash` gate.
  - Content, colours, media and show/hide: `edit_theme_options` (owner role included).
- **Master site guard:** setup actions (the "Set" wizard, `look apply` on a client, `menu import --replace-starter`, `handover`, and removing the showroom or other looks) refuse to run unless all of these hold:
  - the site's host is not the master host;
  - `home_url()` and `site_url()` hosts equal the host of the current request, so a copy that hasn't had its domain search-replaced yet is blocked;
  - the host is a new domain or subdomain.

  The master host comes from the constant `TT_MASTER_HOST` (default `takeaway.inkfire.dev`) and the option `tt_master_host`. Both are checked, so a copied database alone can't unlock the master. The refusal message names the reason. There is no override flag.
- Never crop food: cut-outs keep `object-fit: contain` or the prototype's exact framing.
- No wide or expanded display fonts beyond those the prototype already uses. All demo brands are fictional.
- Contrast is at least 4.5:1 for text roles, including after owner colour edits and role overrides (`readable()` / `onColor()` from `site.js:49-55`).
- UK English, plain words, no em dashes in UI copy.
- With no look set, the theme renders exactly as it does today.
- Escape all output. Every web save checks a capability and a nonce.
- Starter images ship in `assets/looks/img/`. Never hotlink.
- Versions: theme `0.4.0-rc.1`. Takeaway OS `1.3.13-rc.5` (Task 8 touches it).

## Review Focus

1. **A real product has no cut-out image.** The stage and bento heroes fall back to the photo hero. Test in Task 4.
2. **An owner sets a low-contrast colour or role override.** Text roles still pass 4.5:1. Test in Task 2.
3. **A module is switched off after customers have used it** (for example stamps exist, but `stamp_cards` is off). No stamp UI, no stamp script, and nothing errors. Test in Task 8.
4. **A duplicated site still carries master leftovers** (showroom plugin, demo orders, leads, starter products, the master's SMTP and Stripe keys). `wp takeaway setup check` reports each one. Test in Task 9.
5. **The shop is closed or paused, or every section is hidden.** CTAs show the closed or pre-order state. A page with everything hidden still renders the header, footer and legal links. Test in Tasks 5 and 7.

---

## File Structure

```
takeaway-theme/
  inc/storefront/
    bootstrap.php              loads the module; no-op without a look (except ?tt_look preview for admins)
    class-looks.php            registry of the 17 looks (assets/looks/*.json)
    class-brand-roles.php      colour maths and CSS variables, role overrides
    class-schema.php           every editable path: type, label, group, default, cap
    class-store.php            ttos_storefront record: look + edits + show map, merged with Takeaway OS data
    class-menu-source.php      WooCommerce to prototype item shape
    class-features-front.php   module gates and front-end feature blocks
    class-renderer.php         T/PH/ui/section helpers and view dispatch
    class-routes.php           front page, /menu, /about, /contact, /journal
    class-cart.php             Store API config, ordering state in the UI
    class-cli.php              wp takeaway look|content|media|menu|features|setup|handover
    views/*.php                chrome, footer, home, hero-stage, hero-photo, hero-bento, sections, menu, about, contact, journal, features/*
  assets/looks/                17 × {key}.json, roles-fixtures.json, img/
  assets/css/storefront.css    prototype site.css verbatim, plus a Woo reskin block
  assets/js/storefront.js      rotator, marquee, word-fit, fulfilment toggle, basket drawer
  woocommerce/cart/cart.php, checkout/form-checkout.php, myaccount/ (rewards endpoint)
takeaway-os/includes/class-features.php   loyalty points redemption at checkout (Task 8)
scripts/export-looks.mjs, scripts/looks-parity.mjs
tests/storefront/bootstrap.php, run.php
docs/00-LATEST/08-NEW-CLIENT-SETUP.md      the duplicate, AI setup, handover runbook
```

---

### Task 1: Export the looks from the prototype

**Files:** create `scripts/export-looks.mjs`. It generates `takeaway-theme/assets/looks/{key}.json` × 17, `roles-fixtures.json` and `img/` (201 files including `motifs/`). Test in `tests/storefront/run.php`.

**Interfaces:**
- Produces: `{key}.json` = `{key, label, skin, brand:{name,brand,pop,mood,font}, heroStyle, glyphs, strip, fonts:{css,cw,lh,upper,track,weight}, site:<TS_CONTENT[key] minus brand>, ui:{...}, menu:{cats:[[id,name,lede]], items:[{id,name,cat,price,img,desc,badge,allergens,word}]}}`. Prices are integer pence.
- `ui` holds every literal customer-visible string found in `site.js` view functions (for example "Order now", "Add", "Basket", "Delivery", "Collection", "Opening times", "All posts"). Collect them by scanning the string literals inside the view functions. Keys are camelCase from the English text. Each look gets the same `ui` defaults.
- Produces: `roles-fixtures.json` = `{case: {"--var": "value"}}` for the 17 looks plus 6 edge cases: `#ffe14d`/cream, `#111111`/dark, `#ffffff`/pop, pop `#fff3a0` on `#fff8e1`, `#00ff00`/pop, `#7b1e2b`/dark.

- [ ] **Step 1:** Write the script. It loads the prototype `content.js`, `presets.js`, `app.js` and `site.js` into `node:vm` with `window`/`document`/`localStorage` stubs. The only prototype change allowed is `if (window.TS_EXPORT) window.TS_DEBUG = { roles, applyBrand };` inside `site.js`.
- [ ] **Step 2:** Run `node scripts/export-looks.mjs ~/AI/projects/takeaway-studio-ux`. Expected: 17 looks, 23 fixtures, 201 images.
- [ ] **Step 3:** Write the test `test('All 17 looks load with menus, fonts and ui strings', ...)`. Each look has non-empty `menu.items`, a hex `brand.brand`, `fonts.css`, `heroStyle ∈ {stage,photo,bento}`, and `count(ui) >= 30`.
- [ ] **Step 4:** Run `php tests/storefront/run.php`. Expected: PASS.
- [ ] **Step 5:** Commit `feat(looks): export the 17 prototype looks`.

### Task 2: Brand roles and colour overrides

**Files:** create `inc/storefront/class-brand-roles.php`. Test in `tests/storefront/run.php`.

**Interfaces:**
- Produces: `TT_Brand_Roles::vars(array $brand, string $font_key, array $overrides = []): array<string,string>`. With no overrides it equals the fixtures. `$overrides` maps a role variable to a hex value (allowed: the role variables that `roles()` emits). Every overridden text role is passed through `readable()` against its background.
- Produces: `TT_Brand_Roles::contrast(string $a, string $b): float` and `TT_Brand_Roles::style_attr(array $vars): string`.

- [ ] **Step 1:** Write the tests:
  - `test('PHP roles match the prototype for every fixture', ...)`.
  - `test('Text roles pass 4.5:1 on their backgrounds', ...)`, covering the 6 edge cases.
  - `test('A low-contrast ink override is corrected', ...)`: override the ink to `#fff3a0` on a cream background, then contrast is ≥ 4.5.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Port `hex`, `toHex`, `lum`, `ratio`, `mix`, `onColor`, `readable` and `roles` from `site.js:49-104`, keeping the `t += 0.04` loop identical.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat(looks): brand roles and safe colour overrides`.

### Task 3: Content schema and storefront record

**Files:**
- Create `inc/storefront/class-looks.php`, `class-schema.php`, `class-store.php` and `bootstrap.php`.
- Modify `takeaway-theme/functions.php` (add one `require_once` after line 19).
- Test in `tests/storefront/run.php`.

**Interfaces:**
- `TT_Looks::all(): array`, `TT_Looks::get(string $key): ?array`.
- `TT_Schema::fields(string $look): array<string, array{type:string,label:string,group:string,default:mixed,cap:string}>`:
  - It is built by walking the look's `site` and `ui`. A string becomes `text`, or `textarea` if longer than 80 characters. A string ending in an image extension, or a known image key (`img`, `hero`, `heroBg`, `aboutImg*`, `logo`), becomes `image`. An array of objects becomes `list`, with item fields walked the same way.
  - It adds `brand.brand`, `brand.pop` and `brand.mood` (`colour`/`choice`), `brand.font` (`choice` from the prototype FONTS keys), and `brand.overrides.*` (`colour`).
  - It adds `show.*` (`toggle`) for each section and optional element in the constant `TT_Schema::SECTIONS`. List it in the order the home, menu, about and contact views render. Its keys are dot paths such as `show.home.marquee` and `show.home.reels`.
  - Every field has `cap = 'edit_theme_options'`.
- `TT_Store::OPTION = 'ttos_storefront'`, with shape `{look:'', site:{}, ui:{}, brand:{}, show:{}}`, where each part holds only changed values.
- `TT_Store::look(): ?array`. It honours `?tt_look={key}` for `manage_options` users (preview only, never saved).
- `TT_Store::site(): array`, `TT_Store::ui(string $key): string`, `TT_Store::brand(): array`, `TT_Store::shown(string $key): bool`.
- Merge order: look defaults → saved edits → Takeaway OS overlay. The overlay supplies:
  - `brand.name` from `ttos_settings.business`;
  - `biz.street`/`town`/`postcode`/`phone`/`email` from `business_info`;
  - `biz.hours` from `opening_times.days`;
  - social links, Google and Tripadvisor ratings and the hygiene rating from their sections.

  A non-empty Takeaway OS value always wins. Saved edits to those paths write through to Takeaway OS, so there is one source.
- `TT_Store::set(string $path, $value): true|WP_Error`. It rejects paths that are not in `TT_Schema::fields()` and values of the wrong type, and checks the field's `cap`. Colours go through `sanitize_hex_color`. Images accept an attachment ID or a URL on this site.
- `TT_Store::apply_look(string $key): bool` requires `manage_options`. It sets `look`, keeps edits whose paths still exist, and writes `branding.primary`/`accent`/`font_heading` to Takeaway OS.

- [ ] **Step 1:** Write the tests:
  - `test('No look means the module is off', ...)`.
  - `test('Admin preview shows a look without saving it', ...)`.
  - `test('Schema covers every string and image in every look', ...)`: for each look, every leaf of `site` and `ui` has a schema field.
  - `test('Every section has a show toggle', ...)`.
  - `test('Takeaway OS business details win, and edits write through', ...)`.
  - `test('Owner edits survive switching look and back', ...)`.
  - `test('Unknown paths, wrong types and missing caps are rejected', ...)`.
  - `test('Only admins can apply a look', ...)`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run this suite and `php tests/backend/run.php`. Expected: both PASS.
- [ ] **Step 5:** Commit `feat(looks): content schema and storefront record`.

### Task 4: Menu from WooCommerce

**Files:** create `inc/storefront/class-menu-source.php`. Add the WooCommerce doubles to `tests/storefront/bootstrap.php`.

**Interfaces:**
- `TT_Menu_Source::cats(): array`: `[[slug, name, description]]`, empty categories left out.
- `TT_Menu_Source::items(): array`: `{id: slug, pid, name, cat, price: pence, img: url|'', cut: url|'', desc, badge: first of _ttos_badges, allergens: _ttos_allergens labels, word: _tt_hero_word|name, sold: !is_in_stock() || Inventory Lite daily limit reached}`.
- `TT_Menu_Source::item(string $id): ?array`, `TT_Menu_Source::hero_ready(array $rotator): bool`.

- [ ] **Step 1:** Write the tests:
  - `test('Products map to the prototype item shape', ...)`: `9.95` maps to `995`.
  - `test('No image gives an empty img', ...)`.
  - `test('Stage hero falls back when a dish has no cut-out', ...)`.
  - `test('Sold-out and over-limit products are flagged', ...)`.
  - `test('Empty categories are hidden', ...)`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement, with a per-request static cache. Read the Inventory Lite limits from the same meta `class-features.php` uses (the section at line 360).
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat(looks): menu from WooCommerce`.

### Task 5: Renderer, chrome and home page

**Files:** create `inc/storefront/class-renderer.php`, `views/chrome.php`, `views/footer.php`, `views/home.php`, `views/hero-stage.php`, `views/hero-photo.php`, `views/hero-bento.php` and `views/sections.php`. Copy the prototype `site.css` to `assets/css/storefront.css`.

**Interfaces:**
- `TT_Renderer::page(string $view, array $args = []): string`.
- Helpers, the only way views may output content:
  - `T($path, $tag, $cls)`: text with `data-edit`.
  - `U($key)`: `ui.*` microcopy with `data-edit="ui.{key}"`.
  - `PH($path, $cls, $eager, $alt)`: an image with `data-edit-img`.
  - `section($show_key, callable $render)`: returns `''` when `TT_Store::shown($show_key)` is false.
  - `icon($name)`, `img_url($name)`.
- The "Replace photo" button and `data-edit` attributes are output only for `edit_theme_options` users. Phase 3 uses them.

| View | Prototype source |
|---|---|
| chrome, promo bar | `site.js` `chrome()` 137, `paintPromo()` 151 |
| footer, hygiene, company | `footer()` 194, `hygieneBadge()` 163, `company()` 170 |
| heroes | the stage branch of `home()` 284, `heroPhoto()` 242, `heroBento()` 251 |
| home sections | the rest of `home()`, `storyBlock()` 323, `history()` 332, `locDetails()` 339, `blogTeaser()` 347 |

- [ ] **Step 1:** Write the tests:
  - `test('Home renders skin class and brand variables', ...)`.
  - `test('Every show toggle removes its markup', ...)`: for each `show.home.*` key, render with it on and off and assert the section's root class is present or absent.
  - `test('No hard-coded copy', ...)`: set every `site` and `ui` string leaf to `"Ʃ"`, render home, strip tags, and remove `Ʃ`, digits, `£`, `.`, `:`, `–`, `,` and whitespace. The result must be empty.
  - `test('Everything hidden still leaves header, footer and legal links', ...)`.
  - `test('All copy is escaped', ...)`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement in table order. Drop prototype-only controls (the `.demo` toolbar and edit toggles).
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat(looks): home page and chrome, fully editable and toggleable`.

### Task 6: Menu, about, contact, journal; routing

**Files:** create `views/menu.php`, `views/about.php`, `views/contact.php`, `views/journal.php` and `class-routes.php`. Modify `front-page.php` to call `TT_Routes::maybe_render('home')` first.

**Interfaces:**
- `TT_Routes::maybe_render(string $view): bool`.
- Pages with slugs `menu`, `about` and `contact` and the posts page map to their views. Hash links become `home_url('/menu/')` and so on.

- [ ] **Step 1:** Write the tests:
  - `test('Menu groups items by category in order', ...)`.
  - `test('No href="#/" anywhere', ...)`.
  - `test('No hard-coded copy on menu, about, contact', ...)`: the same `Ʃ` check as Task 5.
  - `test('Show toggles work on every page', ...)`.
  - `test('Routes do nothing without a look', ...)`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement, porting `pgHead()` 359 and the page renderers after it.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat(looks): menu, about, contact and journal pages`.

### Task 7: Basket and ordering through WooCommerce

**Files:** create `assets/js/storefront.js`, `inc/storefront/class-cart.php`, `woocommerce/cart/cart.php` and `woocommerce/checkout/form-checkout.php`. These wrap the WooCommerce defaults in storefront chrome and keep every hook. Append the Woo reskin block to `storefront.css`.

**Interfaces:**
- Consumes `TTOS_Operations::ordering_state(string $mode): array{open:bool, preorder_required:bool}` and `TTOS_Operations::can_accept_menu_orders(): bool`.
- Produces `window.TT_STORE = {api, nonce: wp_create_nonce('wc_store_api'), cartUrl, checkoutUrl, state:{open, preorder}}`.
- Add to basket is `POST cart/add-item {id: pid, quantity}`. The drawer redraws from the response. The rotator respects `prefers-reduced-motion`.

- [ ] **Step 1:** Write the tests:
  - `test('Closed shop shows the closed CTA and no add buttons', ...)`.
  - `test('Pre-order shop labels the CTA as pre-order', ...)`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. The server-side guard already exists (`TTOS_Production::block_add_to_cart_if_paused`), so only reflect it in the UI.
- [ ] **Step 4:** Run both suites. Expected: PASS.
- [ ] **Step 5:** Commit `feat(looks): basket and checkout through WooCommerce`.

### Task 8: Paid features on the front end, wired to the backend

**Files:**
- Create `inc/storefront/class-features-front.php` and `views/features/*.php`.
- Create `woocommerce/myaccount/takeaway-rewards.php`.
- Modify `takeaway-os/includes/class-features.php` (loyalty redemption).
- Modify `takeaway-os/takeaway-os.php` (version `1.3.13-rc.5`).
- Test in `tests/storefront/run.php` and `tests/backend/run.php`.

Audit of `takeaway-os` at `fecb3bd`, and what this task builds:

| Module (`ttos_settings.modules`) | Backend today | Front end this task builds |
|---|---|---|
| `loyalty` | Earns points on completed orders (`award_rewards`, class-features.php:735). The reward coupon is issued automatically. The `redeem_rate_pence` setting exists but **nothing redeems it**. | A basket line ("You'll earn N points"), a rewards panel in My account, and a **new** "Use my points" control at checkout that applies a fee-line discount at `redeem_rate_pence` per point, capped at the order subtotal. |
| `stamp_cards` | Counts stamps per email and issues a coupon at the target (class-features.php:761). | The prototype's stamp card block (home section and My account) showing the count and target. |
| `meal_deals` | Shortcode, cart validation and order meta (class-features.php:23-30). | A meal deal card on the menu page, in the look's style, posting to the same validation hooks. |
| `allergen_filters` | Allergen data on products. Public filters exist only in the old `[takeaway_menu]` (class-shortcodes.php:45, "PRO PARTIAL"). | Allergen filter chips and per-dish allergen badges on the menu page. Filtering runs client-side on `data-allergens`. |
| `inventory_lite` | Sold-out toggles and daily limits. | Sold-out and "Only N left today" states on dish cards (from Task 4). |
| `advanced_zones` | Fees and minimums by postcode at checkout (class-features.php:718-726). | The hero postcode checker shows the zone fee and minimum before ordering. |
| `promo_engine` | Manual campaigns ("PRO PARTIAL"), plus `ttos_site_content.offers`. | An offer cards section and the promo bar code chip. Offers come from `offers.items`. |
| `sms_updates` | Sends order SMS when configured ("PRO PARTIAL"). | No storefront UI. |
| `crm_pro`, `analytics_pro`, `accounting`, `kds_pro`, `printer`, `epos_connector` | Back office only. | No storefront UI. |
| `multi_location`, `qr_ordering` | Roadmap, not toggleable. | Nothing. Listed so no one builds UI for them. |

Free content features that are already in `ttos_site_content` render through the same `section()` gate: banner, popup, reviews, booking, newsletter, delivery checker, order tracker and customer portal link.

**Interfaces:**
- `TT_Features_Front::on(string $module, string $show_key): bool`, which is `module_enabled($module) && TT_Store::shown($show_key)`.
- `TT_Features_Front::assets(): array` lists only the scripts for modules that are on.
- `TTOS_Features::redeem_points(WC_Cart $cart): void`, hooked to `woocommerce_cart_calculate_fees`, with the session flag `ttos_use_points`.
- `TTOS_Features::loyalty_balance(string $email): int` already exists. Reuse it.

- [ ] **Step 1:** Write the tests:
  - `test('Each customer-facing module renders only when enabled', ...)`: loop over the 7 modules in the table that have front-end UI, render home and menu with the module on and off, and assert the block's root class is present or absent.
  - `test('A switched-off module loads no scripts', ...)`.
  - `test('Stamp data with stamp_cards off renders nothing and does not error', ...)`.
  - `test('Points redemption is capped at the subtotal and needs the module', ...)`. This goes in the backend suite: balance 5000, rate 1p, subtotal £12.00, discount `-12.00`; with the module off, there is no fee.
  - `test('Owners cannot switch modules', ...)`: a user without `manage_options` and with the lock set cannot save modules.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement the blocks by porting the prototype markup where it has one: the loyalty card from `presets.js` (VOLT Club stamps) and the offer cards from `paintPromo()`. Give the others new markup in the look's classes.
- [ ] **Step 4:** Run both suites. Expected: PASS.
- [ ] **Step 5:** Commit `feat(features): paid features on the storefront, wired to Takeaway OS`.

### Task 9: AI setup and owner handover from the command line

**Files:** create `inc/storefront/class-cli.php` and `docs/00-LATEST/08-NEW-CLIENT-SETUP.md`.

**Interfaces** (WP-CLI, run by Inkfire or AI through the site connector shell). Every command prints JSON with `--format=json`.
- `wp takeaway look list` | `apply <key>`.
- `wp takeaway content schema`: every field from `TT_Schema::fields()` with type, label and current value, so the AI knows what to fill.
- `wp takeaway content get <path>` | `set <path> <value>` | `import <file.json>`. The import is a flat `{path: value}` map, validated through `TT_Store::set()`. It is all or nothing: if one path fails, nothing is saved and every error is listed.
- `wp takeaway media import <file|url> --to=<path> [--alt=]`: sideloads to the Media Library and sets the path. For a product, use `--to=product:<slug>[:cut]`.
- `wp takeaway menu import <file.json|csv> [--replace-starter]`: wraps `TTOS_Import::import_menu()` and maps badges, allergens and hero words. `--replace-starter` removes only products with `_tt_starter`.
- `wp takeaway menu starter <key> [--yes]`: loads the look's demo menu (meta `_tt_starter`). It refuses if real products exist unless `--yes` is given.
- `wp takeaway features list` | `set <slug> on|off`: wraps `TTOS_Settings::update_section('modules')`. It refuses non-toggleable modules.
- `wp takeaway setup check`: reports each item as `ok` / `fix` with a message. Items:
  - showroom plugin active;
  - demo orders;
  - `tsr_lead` posts;
  - `_tt_starter` products left;
  - `siteurl` still `takeaway.inkfire.dev`;
  - FluentSMTP connection;
  - Stripe live/test keys;
  - legal pages present;
  - business name, phone and address set;
  - search engines discouraged.
- `TT_Site_Guard::check(): true|WP_Error` and `TT_Site_Guard::is_master(): bool`, in `inc/storefront/class-site-guard.php`. Every setup command above that changes the site calls `check()` first. The future "Set" wizard calls it too, and never opens by itself when `is_master()` is true.
- `wp takeaway handover --owner-email=<email> [--name=]`: creates or updates the owner user with the existing Takeaway OS owner role, sets `ttos_module_lock_hash` if it is empty (it prints the key once), and prints the password-reset link. It never prints or sets a password.

- [ ] **Step 1:** Write the tests:
  - `test('content import is all or nothing', ...)`.
  - `test('setup check flags master leftovers', ...)`: give the fixtures an active showroom plugin and one lead, then the result has 2 `fix` items.
  - `test('features set refuses roadmap modules', ...)`.
  - `test('Setup refuses on the master host', ...)`: with the request host and `home_url` host both `takeaway.inkfire.dev`, `TT_Site_Guard::check()` is a `WP_Error` and `look apply` changes nothing.
  - `test('Setup refuses on a copy whose domain was not replaced', ...)`: request host `client.example`, `home_url` still `takeaway.inkfire.dev`, gives a `WP_Error`.
  - `test('Setup runs on a new domain or subdomain', ...)`: `client.inkfire.dev` and `pizza-place.co.uk` with matching `home_url` give `true`.
  - `test('Clearing the option does not unlock the master', ...)`: delete `tt_master_host`, and the constant still blocks.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Write the runbook with the order: duplicate the site → search-replace the domain → `setup check` → look apply → content/media/menu import → features → `setup check` again → handover.
- [ ] **Step 4:** Run the tests, then run the runbook start to finish in Playground with a fictional brand. Expected: `setup check` shows all `ok` except the SMTP and Stripe items, which need real accounts.
- [ ] **Step 5:** Commit `feat(setup): WP-CLI setup, AI content import and owner handover`.

### Task 10: Parity, editability and responsive QA

**Files:** create `scripts/looks-parity.mjs`. Output goes to `~/AI/outputs/Inkfire/takeaway-looks/qa/`.

- [ ] **Step 1:** Parity. For each look × (1280×800, 390×844): load the prototype (`localStorage tsu-preset={key}`, `tsu-still=1`) and the theme with `wp takeaway menu starter {key} --yes`. Wait for `document.fonts.ready` plus 1.5 s, disable animations, and hide `.demo`. Compare in-page with OffscreenCanvas. Expected: every look ≤ 0.5%, on both home and menu.
- [ ] **Step 2:** Editability sweep in the browser. For burger, curry, van and cafe, set every schema text path to a marker through `wp takeaway content import` and reload. Expected: no visible text outside the markers, prices and dates (the same rule as the Task 5 test, now on the real page with WooCommerce).
- [ ] **Step 3:** Toggle sweep. Turn every `show.*` off and then on. Expected: every section disappears and comes back, and the page still has no sideways scrolling.
- [ ] **Step 4:** Responsive. At 375, 430, 768, 1024, 1280 and 1440, check home, menu, cart, checkout and My account. Expected: `scrollWidth === innerWidth`, no console errors, and no cut-out with `object-fit: cover`.
- [ ] **Step 5:** Flows. Add 2 items, go to checkout and check the totals are right. Use points (loyalty on): the discount appears. Pause ordering: the add buttons change. Turn each customer-facing module off: its block disappears.
- [ ] **Step 6:** Commit `test(looks): parity, editability and responsive QA`.

### Task 11: Release to takeaway.inkfire.dev (the master site)

- [ ] **Step 1:** Bump the versions (theme `0.4.0-rc.1`, Takeaway OS `1.3.13-rc.5`), build the zips and run `php -l` on every file.
- [ ] **Step 2:** Back up the database with `mysqldump` to `wp-content/inkfire-backups-7f3k9q/`, and back up both current folders.
- [ ] **Step 3:** Upload in parts under 10 MB through the Media Library, unzip with the connector shell, and delete the attachments.
- [ ] **Step 4:** Run `wp takeaway look apply burger` with the existing Blueprint Kitchen products. The showroom keeps `/`. Verify with `/?tt_look=burger`, `/menu/`, the basket and the checkout page.
- [ ] **Step 5:** Run `wp takeaway setup check` on the master and record the expected `fix` items (it is the master, so the showroom stays).
- [ ] **Step 6:** Rollback: run `wp option update ttos_storefront '{"look":""}' --format=json`, or restore the backed-up folders.
- [ ] **Step 7:** Commit `chore(release): theme 0.4.0-rc.1, Takeaway OS 1.3.13-rc.5`.
