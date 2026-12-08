# Phase 3: Storefront and Front-End Editing Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans. Steps use checkbox (`- [ ]`) syntax.

**Goal:** Owners edit words, photos, sections and branding from the storefront itself. Edits save as a draft, can be previewed, then published, with one history that the Manager shares. The 17 looks (merged from `feature/storefront-looks` in `0745d6d`) are checked against spec §6.1 and §6.3.

**Architecture:**
- `TTOS_Content_Drafts` (phase 2) becomes the one drafts engine. The theme registers an **external section** called `storefront` through the filter `ttos_content_external_sections`. Its values are the look edit parts `{site, ui, brand, show, order}`. The Manager and the inline editor read and write the same draft, history and publish.
- `TT_Store` reads the storefront draft while `TTOS_Content_Drafts::previewing()` is true. Edit mode is a preview URL plus the editor script.
- Inline edits of business details (`biz.*` overlay paths in `business_info` / `social_links`) go to *those* sections' drafts, so the Manager's Business details form shows the same draft. Hours and map stay in Today and Business details; inline they show a link instead.
- A new theme REST controller `TT_Editor_API` (`tt/v1/storefront/editor`) checks the capability, takes the REST cookie nonce, and sanitises through `TT_Store` rules. `storefront-editor.js` and `.css` load only for users who can edit.

**Tech Stack:** PHP 8.2, WordPress 7.2, WooCommerce 11.3, vanilla JS, `wp.media`, WP Playground for real-WordPress checks, Playwright (installed Chrome) for screenshots and sweeps.

**Spec:** [docs/superpowers/specs/2026-12-08-takeaway-os-ready-design.md](../specs/2026-12-08-takeaway-os-ready-design.md) §6.1, §6.2, §6.3. Looks plan: `docs/superpowers/plans/2026-12-07-storefront-looks.md` (tasks 1–9 done; task 10 QA is folded in here; task 11 release waits for Sonny).

## Global Constraints

- Only Inkfire switches looks (`apply_look` needs `manage_options`). Owners edit within a look.
- Editing UI and `data-edit` markup are never sent to customers or other roles. Every write needs a nonce, a capability check (`TT_Schema::can_edit()`) and sanitisation.
- Never crop food: cut-outs use `object-fit: contain`. No new letter-spacing. Owners may not pick wide display fonts (`rubikmono` is left off the owner font list). Images are rounded rectangles only.
- Hand-drawn icons stay as they are. Fictional brands only.
- Draft, preview, publish and history go through `TTOS_Content_Drafts` only. The editor never writes `ttos_storefront` directly.
- Checked at 375, 768 and 1440 px, and by keyboard.

## Review Focus

1. A customer, or a kitchen/driver role, loads a storefront page: no `data-edit`, no editor script, no draft content, even with `?ttos_preview` and a stolen nonce.
2. An inline edit, then a Manager Business details edit of the same field: both screens show one draft, and one Publish publishes both.
3. Publishing restores cleanly: history keeps the replaced storefront parts, and Restore brings them back as a draft without touching the look.
4. Hostile values (script in text, off-site image URL, bad hex, unknown path, a 61st list item) are refused with a message, and nothing is saved.
5. Hiding every section and then reordering leaves no gap, empty heading or sideways scroll at 375 px.

---

### Task 1: Shared drafts engine with external sections

**Files:** modify `takeaway-os/includes/class-content-drafts.php`; test in `tests/backend/phase3-tests.php` (required from `run.php`).

**Interfaces (produces):**
- Filter `ttos_content_external_sections`: `key => ['label' => string, 'read' => callable(): array, 'write' => callable(array): void, 'sanitize' => callable(array): array|WP_Error, 'editor_url' => string, 'replaces' => string[]]`.
- `TTOS_Content_Drafts::sections(): array` lists form sections minus those an external section replaces, plus the external sections.
- `draft_values(string $section): ?array`, `save_draft_values(string $section, array $values): true|WP_Error`, `publish(string $section): true|WP_Error`.
- `read`/`write` REST and `overlay()` work for external sections. Their response has `external: true`, `editor_url`, no fields, and the same `history`, `revision` and `draft_saved_at`.

- [ ] Tests:
  - "External sections share drafts, publish and history"
  - "A section replaced by an external one is not offered"
  - "External draft values are sanitised by their owner"
  - "Restore of an external section brings back a draft only"
- [ ] Implement by routing `published()`, `write_published()` and `sanitize()` through the registry; keep form sections unchanged.
- [ ] `php tests/backend/run.php`: all pass. Commit.

### Task 2: Storefront drafts in `TT_Store`

**Files:** modify `takeaway-theme/inc/storefront/class-store.php` and `bootstrap.php`; tests in `tests/storefront/tests-editor.php`.

**Interfaces:**
- `TT_Store::draft_parts(): array` holds the edit parts the editor works on (draft, else published).
- `TT_Store::set(string $path, $value, bool $draft = false)`. With `$draft`, overlay paths in `business_info`/`social_links` go to that section's draft; `biz.hours` and `biz.map.*` return `WP_Error('tt_edit_elsewhere')`. Everything else updates the storefront draft.
- `TT_Store::data()` uses the draft parts while previewing. `TT_Store::order(string $page, array $default): array`.
- The theme registers `storefront` as an external section; `replaces` is `homepage`, `banner` and `footer` (look sites don't read them). Publishing writes the parts, keeps `look`, then syncs branding.

- [ ] Tests:
  - "Draft edits don't change the live storefront until published"
  - "Preview shows the storefront draft"
  - "Inline business edits land in the Business details draft"
  - "Hours and map are edited elsewhere"
  - "Publish keeps the look and syncs branding"
  - "Section order follows the saved order and ignores unknown keys"
- [ ] Implement, run both suites, commit.

### Task 3: Editor REST API

**Files:** create `takeaway-theme/inc/storefront/class-editor-api.php`; tests in `tests/storefront/tests-editor.php`.

**Routes** under `tt/v1/storefront/editor`, all with permission `TT_Schema::can_edit()` and a look applied:
- `GET` returns state: schema fields with labels and types, current values (draft view), show map, home order, brand, the owner font list, contrast report, `revision`, `draft_saved_at` and `history`.
- `POST /field` takes `{path, value, revision}`.
- `POST /order` takes `{page: 'home', keys[]}`.
- `POST /publish`, `POST /discard`, `POST /restore {history_id}`.

Each `POST` locks `content`, checks the revision (409 if stale) and returns the fresh state. Contrast report: `[role, fg, bg, ratio, ok]` for the main pairs from `TT_Brand_Roles`.

- [ ] Tests:
  - "Editor API refuses people who cannot edit"
  - "Editor API saves to the draft and reports the new revision"
  - "Stale revision is refused"
  - "Hostile values are refused and nothing is saved"
  - "Owner font list leaves out wide fonts"
  - "Publish, discard and restore go through the shared engine"
- [ ] Implement, run, commit.

### Task 4: Section order and button style in the renderer

**Files:** `class-schema.php` (`brand.button` choice: pill / rounded / square, default pill), `class-brand-roles.php` (`--btn-radius`), `assets/css/storefront.css` (`.sbtn` uses `var(--btn-radius, 999px)`), `views/home.php` (ordered sections), `class-renderer.php` (`section()` adds `data-tt-section="{key}"` to the first tag for editors only).

- [ ] Tests:
  - "Home renders sections in the saved order"
  - "Button style sets the radius variable"
  - "Section markers are only for editors"
- [ ] Implement, run, commit.

### Task 5: The inline editor

**Files:** create `takeaway-theme/assets/js/storefront-editor.js` and `assets/css/storefront-editor.css`; `class-routes.php` enqueues them, plus `wp_enqueue_media()` and the REST nonce, for editors only; `class-renderer.php` hides `.ph__swap` unless `body.tt-editing`.

**Behaviour:**
- An **Edit page** button (fixed, bottom left; also in the admin bar) opens edit mode: the same page with `ttos_preview` + `tt_edit=1`.
- `[data-edit]` becomes `contenteditable="plaintext-only"`. Enter saves single-line fields; blur saves; Esc reverts.
- `[data-edit-img]` gets a **Replace photo** button that opens `wp.media` (images only).
- Each `[data-tt-section]` gets a toolbar: Hide, Move up, Move down. These reload the page.
- A **Sections** panel lists every `show.*` key in its group, so hidden sections can come back.
- A **Brand** panel covers logo, brand colour, second colour, background mood, headline font and button style, with live contrast ratios. A ratio under 4.5:1 shows the auto-corrected colour.
- The draft bar shows: status (saved 20:14 / no changes), Preview as a customer, Publish, Discard, History (restore as draft) and Exit.
- Every control can be reached by keyboard. Status messages use `role="status"`. Respects reduced motion.

- [ ] Browser checks on Playground: edit text, replace photo, hide/move a section, change colour and font, publish, restore. Log out and confirm no editor or draft.
- [ ] Commit.

### Task 6: Manager Content on look sites

**Files:** `crm-workspace/src/wp-content.jsx` and `wordpress.css`.

- [ ] An external section shows its status, history (Restore as draft), Publish, Discard and an **Edit on the storefront** button. There is no form.
- [ ] A test in `desk.test.js` (or a new `content.test.js`) covers the section-list helper. `npm test` and `npm run build:wordpress`. Commit.

### Task 7: Looks QA (§6.1, §6.3)

**Files:** create `scripts/looks-qa.mjs`. Output goes to `~/AI/outputs/Inkfire/takeaway-os-ready/phase-3/`.

- [ ] For each of the 17 looks at 375, 768 and 1440, on home, menu and basket:
  - no sideways scroll and no console errors;
  - no cut-out with `object-fit: cover`;
  - no empty headings.
- [ ] Repeat with all optional features on and then all off. A switched-off feature leaves no heading or dead link (registry surfaces).
- [ ] For burger, neon and curry: long menu (40 dishes), short menu (2 dishes), and no photos.
- [ ] Keyboard: Tab through the header, menu, add to basket and checkout link; the focus outline is visible.
- [ ] Reduced motion: no animation runs.
- [ ] Phone journey: menu → basket → checkout in at most 3 steps.
- [ ] Measure LCP and CLS on the default look with Chrome mobile emulation and 4× CPU throttling. Record the numbers; real-device Core Web Vitals and a full WCAG audit stay on the Codex list.
- [ ] Fix what the sweep finds (TDD where the fix is in PHP). Commit.

### Task 8: Codex check handoff

- [ ] Write `docs/CODEX-CHECK-PHASE-3.md`: what changed, rulings, verification, and what is not verified. Copy it to outputs. Commit.
