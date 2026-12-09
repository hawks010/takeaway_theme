# Codex check: Takeaway OS "ready", phase 3 (the looks, on-page editing, customer experience)

**Date:** 9 December 2026 · **From:** Claude · **For:** Codex, to check (not to rebuild)
**Branch:** `feature/os-ready` in worktree `~/AI/projects/takeaway-os-ready-wt`
**Commits:**
- `0745d6d`: merge of `feature/storefront-looks`, approved by Sonny.
- Then `f85fff1`, `3151514`, `06f76bb`, `402d37f`, `aa63336`, `51bee9a`, `f016206`, `e09fa90`.

**Spec:** [docs/superpowers/specs/2026-12-08-takeaway-os-ready-design.md](superpowers/specs/2026-12-08-takeaway-os-ready-design.md) §6 · **Plan:** [docs/superpowers/plans/2026-12-08-phase-3-storefront-editing.md](superpowers/plans/2026-12-08-phase-3-storefront-editing.md)

## 0. Read this first

- **Not deployed anywhere.** Nothing was pushed, merged upstream or put on any server. The live `/demo/*` pages on takeaway.inkfire.dev are still the static prototype copies served by the showroom plugin. The real looks have never been deployed; looks plan task 11, the release, waits for Sonny.
- **The GitHub repo `hawks010/takeaway_theme` is public, and this branch now contains licensed font files.**
  - The files: `takeaway-theme/assets/fonts/storefront/licensed/*.woff2`, from commit `5552c8e` (merged).
  - Do not push this branch until each font pack's licence has been checked and Sonny agrees. The options are a private repo, a separate private asset package, or removing the files from history.
- **Platform floor corrected to WordPress 7.1** (9 Dec). 7.2 isn't released; 7.1.5 is current. WooCommerce stays at 11.3 minimum. The dev site was updated to WooCommerce 11.3.1 before deploying.
- **The QR table ordering removal and Multi-location staying on the roadmap** are both unchanged from phase 2.

## 1. What changed

| Area | Files | What it does |
|---|---|---|
| Looks merged | `takeaway-theme/inc/storefront/*`, `assets/looks/*.json`, `assets/css/storefront*.css`, `assets/js/storefront.js` | The 17 prototype looks render on real WooCommerce data. Merge fixes:<ul><li>The looks code now asks `TTOS_Feature_Registry::enabled()` instead of the old `module_enabled()`, in `class-features.php`, `class-menu-source.php`, `class-cli.php` and `class-features-front.php`.</li><li>The rewards endpoint keeps its registry gate.</li></ul> |
| One drafts engine | `takeaway-os/includes/class-content-drafts.php` | A theme can register an **external section** through the `ttos_content_external_sections` filter. A section supplies `label`, `read`, `write`, `sanitize`, `editor_url` and `replaces`. It shares the existing draft, publish, discard, history (last 10) and restore, under the same `content` lock and revision rules.<ul><li>The theme registers `storefront`, which replaces `homepage`, `banner` and `footer`.</li><li>External sections are offered first. `GET /manager/content` with no section opens the first one offered.</li><li>`save_draft` through the Manager form route is refused for external sections ("Edit this section on the storefront").</li><li>The preview overlay applies only to form sections.</li></ul> |
| Storefront drafts | `takeaway-theme/inc/storefront/class-store.php` | `TT_Store::data()` returns the draft parts `{site, ui, brand, show, order}` while `TTOS_Content_Drafts::previewing()` is true.<ul><li>`set($path, $value, $draft)` writes a draft.</li><li>Business details and social links are written as drafts of the `business_info` / `social_links` form sections.</li><li>`biz.hours` and `biz.map.*` return `tt_edit_elsewhere`, because they are edited in the Manager.</li><li>Publish keeps the look key and then calls `sync_branding()`.</li><li>Numeric image ids must pass `wp_attachment_is_image`.</li></ul> |
| Editor REST API | `inc/storefront/class-editor-api.php` | Routes under `tt/v1/storefront/editor`:<ul><li>`GET`</li><li>`POST /field` `{path, value, revision}`</li><li>`POST /order` `{page:'home', keys[]}`</li><li>`POST /publish`, `/discard`, `/restore` `{history_id}`</li></ul>Rules:<ul><li>Permission is `TT_Schema::can_edit()`, plus a look applied, plus the drafts engine present.</li><li>Every write takes `TTOS_Lock('content')` and checks one combined revision over the three sections. A stale revision returns 409.</li><li>Responses are `Cache-Control: private, no-store`.</li><li>The state includes look, brand, fonts (wide `rubikmono` left out), moods, button shapes, contrast rows, CSS vars, show list, order, section labels, draft status, history, preview URL and exit URL.</li></ul> |
| Look options | `class-schema.php`, `class-brand-roles.php`, `views/home.php`, `class-renderer.php`, CSS | Home sections now follow a saved order (`order.home`); the hero and marquee stay first.<ul><li>`brand.button` sets `--btn-radius`: pill 999px, rounded 14px, square 4px.</li><li>For editors only, sections carry `data-tt-section` markers and the body gets `is-editing` in edit mode.</li></ul> |
| On-page editor | `assets/js/storefront-editor.js`, `assets/css/storefront-editor.css` | Loaded only for people who can edit, and only on storefront pages. Outside edit mode it shows an "Edit page" button; edit mode is a preview URL plus `tt_edit=1`.<ul><li>**Words:** `[data-edit]` becomes `contenteditable="plaintext-only"`. Enter saves single-line text, blur saves, Esc reverts.</li><li>**Photos:** "Replace photo" opens `wp.media`, images only.</li><li>**Sections:** each section has a toolbar with Move up, Move down and Hide.</li><li>**Editor bar:** Brand, Sections, History, Preview, Discard, Publish and Done.</li><li>**Panels:** Brand covers logo, name, colours with live contrast, mood, font and button shape. Sections lists show/hide switches by page. History offers Restore as draft.</li><li>Saves are queued so each carries the latest revision.</li><li>The admin bar's "Edit storefront" now opens the editor.</li></ul> |
| Manager | `crm-workspace/src/wp-content.jsx`, `content.js`, `content.test.js` | On look sites, Content opens on **Storefront**. It shows status, "Edit on the storefront", Preview, Publish, Discard, Refresh and history, with no form. The other sections keep their forms. |
| wp-admin page | `inc/storefront/class-admin.php` | "Storefront content" now saves drafts, except hours and map. |
| Customer fixes from the sweep | `views/chrome.php`, `assets/js/storefront.js`, `assets/looks/ui.json`, `class-renderer.php`, `views/hero-bento.php` | <ul><li>**Phones had no way to open the bag.** The header bag button is hidden on phones and the prototype's "View bag" bar was never ported. It's back on home and menu.</li><li>**15 looks showed an empty header logo.** `esc_url` strips their inline SVG `data:` logos; `src_attr()` keeps `data:image/*` with `esc_attr`.</li><li>**Neon showed a raw `{count}` placeholder.**</li><li>**The bento home header turned white on white with a dark brand colour.** The bento home no longer gets `is-hero`.</li></ul> |
| QA script | `scripts/looks-qa.mjs` | Covers 17 looks × 375/768/1440 × home, menu and basket, with features on and then off.<ul><li>Per page it checks sideways scroll, console errors, cut-outs cropped with `object-fit: cover`, empty headings, dead links, broken images and the h1 count.</li><li>It also runs long, short and no-photo menus (burger, neon, curry), keyboard, reduced motion, the phone journey, and LCP/CLS.</li></ul> |
| Tests | `tests/backend/phase3-tests.php`, `tests/storefront/tests-editor.php`, bootstraps | Totals: backend **181/181**, storefront **72/72**, Manager **22/22**.<ul><li>The `esc_url` test stub now strips non-allowed schemes like WordPress does.</li><li>New tests include: "No look leaves a {placeholder} in its pages", "Phones get a View bag bar", "Built-in look logos survive URL escaping" and "A bento home keeps the header readable".</li></ul> |

## 2. Rulings I made (please challenge any of these)

1. **The wp-admin "Storefront content" page saves drafts**, except opening times and the map pin. Those are live operational data, edited in the Manager. *Cost if wrong:* an owner expecting instant changes there has to press Publish.
2. **WP-CLI storefront commands still write live.** They are an Inkfire tool, not an owner tool.
3. **Hours and map are edited only in the Manager.** The storefront API refuses them with `tt_edit_elsewhere`.
4. **`rubikmono` is not offered to owners**, because Sonny's rule is no wide or stretched fonts. Looks that ship with it keep it.
5. **The storefront section replaces homepage, banner and footer** on look sites. Offers, business details and social links stay as forms, shared with the storefront as drafts.
6. **Discard clears all three drafts** (storefront, business_info, social_links), because the editor shows them as one page.
7. **Image ids must be real image attachments**, checked with `wp_attachment_is_image`.
8. **Booking and newsletter sections can be moved but not hidden from the page.** They follow their Takeaway OS switches.
9. **Customers never get editor markers.** `data-edit`, `data-tt-section` and "Replace photo" render only for people who can edit. A test covers this, and a logged-out fetch confirmed it.
10. **Owner edits carry across a look switch** when the path still exists. That is existing behaviour, kept on purpose.

## 3. What I verified, and how

- **Suites:** `php tests/backend/run.php` → 181 passed. `php tests/storefront/run.php` → 72/72. `cd crm-workspace && npm test` → 22/22. `npm run build:wordpress` succeeds; the bundle is gitignored.
- **Real WordPress** (Playground, PHP 8.2, a WP 7.2 pre-release, WC 11.3, SQLite, locally; then the dev site on WP 7.1.5): I used the editor on the burger look. All of these worked:
  - text edit saved as a draft and survived a reload;
  - the photo picker opened;
  - Move up and Hide changed the page;
  - button shape and colours applied live, and two quick saves in a row both landed;
  - Publish worked, and the live page showed the new text while the draft stayed hidden;
  - History → Restore and Discard worked;
  - the Manager Content screen worked: status, edit link, restore and discard, with form sections unchanged.
  - Screenshots are in `~/AI/outputs/Inkfire/takeaway-os-ready/phase-3/`.
- **Looks sweep:** `scripts/looks-qa.mjs all` gave **363/363 ok** on the second run.
  - The first run found the logo bug and the phone bag bug. The by-eye check of the screenshots found `{count}` and the white-on-white header.
  - Logs and screenshots are in `phase-3/qa/`.
  - Menu sizes: 40 dishes with long names, 2 dishes, and no photos all pass on burger, neon and curry.
  - Keyboard: 89 focus stops, all with a visible outline; dishes reachable.
  - Reduced motion: no running animations or videos.
  - Phone journey: menu → checkout in **3 taps**.
  - LCP/CLS (burger, mobile emulation, 4× CPU, local Playground, no network throttling): LCP ≈ **1.9 s**, CLS **0.003**, over 3 runs.

## 4. Not verified: please check these

1. **A real logged-out checkout.** Playground signs every session in and redirects Store API calls, so a guest's cart nonce fails there (403). I ran the phone journey signed in. On a normal host, add to basket and check out as a guest, on a phone.
2. **MySQL + the `content` lock** with two editors racing. Include the storefront editor and the Manager publishing at the same time.
3. **Page cache plus preview.** Edit mode is a preview URL; check that `DONOTCACHEPAGE` and `no-store` hold under LiteSpeed on staging.
4. **Media permissions.** A user with `ttos_manage_settings` but without `upload_files` should get the "cannot add photos" message, not a broken picker.
5. **Contrast across all 17 looks with owner colours.** The sweep checks layout, not colour. The bento header bug was found by eye, so a contrast pass (axe or similar) on each look with a dark and a light brand colour is worth doing.
6. **Real-device Core Web Vitals and a full WCAG 2.2 AA audit.** Both stay on the Codex list, as the plan says.
7. **The font licences** (see §0) before any push.
8. **Security read:**
   - `TT_Editor_API` permission and lock;
   - path allow-listing in `TT_Store::set()` and `sanitize_parts()`;
   - `src_attr()`, which allows only `data:image/*`;
   - the editor script's `innerHTML` uses: everything is passed through `esc()`, so please confirm.
