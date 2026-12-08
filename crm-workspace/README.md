# Takeaway Manager

A React workspace for the Takeaway OS owner CRM. The standalone Vite app uses fictional records and never writes to WordPress. Campaign drafts and internal notes reset on reload. Menu, website and launch drafts stay in the current browser tab.

```sh
npm ci
npm run dev
npm test
npm run build
```

## Connected WordPress preview

On an isolated install, run `npm run build:wordpress` from this directory and include the generated `takeaway-os/assets/manager-preview/` directory in the test plugin copy. Define `TTOS_ENABLE_MANAGER_PREVIEW` as the boolean `true` in that install's `wp-config.php`. Open **Takeaway OS > Manager Preview** using a user with both `ttos_access` and `ttos_view_orders`.

This entry reads active orders directly from WooCommerce and links to the native Order Desk and Kitchen tickets for order actions. The Customers tab also requires reporting access. It searches and pages the native customer list, shows paid history and spend after refunds, and writes internal notes back to the same CRM profile. Note history shows who changed the note, when and from where. Revision checks protect against stale edits. Native Customers / CRM remains available for tags, consent and other profile changes.

Use WordPress’s native personal data request tools for CRM profiles, notes and scheduled follow-ups. Erasure also removes the address from saved campaign lists, clears that address on explicitly linked marketing diagnostics and revokes the customer's legacy unsubscribe token. An existing account opt-out or minimal marketing suppression record prevents accidental re-enrolment. WooCommerce still applies its own order privacy settings.

The legacy exporter includes campaign memberships, points changes, stamps, coupon assignments and dated marketing events. Rewards and coupon assignments are retained pending the merchant’s policy on earned and used benefits. Free-text adjustments, provider diagnostics and records without a reliable subject identifier require case-by-case review.

Growth requires shop-settings access, an active CRM Pro module and a server entitlement. The `ttos_growth_drafts_entitled` filter defaults to false and needs an approved entitlement adapter before merchant use. The tab counts current marketing opt-ins and saves private drafts with the count at the time of saving. Saved drafts contain no recipient list. Saving only writes a planning record.

Removing the opt-in flag disables the screen and its endpoints. Preview assets are intentionally not committed or published in the existing release archives.

See [the build tracker](../docs/BUILD-TRACKER.md) for CRM parity, storefront work and release gates.

## Workflow

- **Today:** service queue and a quick view of customer activity. This first slice is read-only for orders.
- **Customers:** search, filter and sort; open a customer to see order context, marketing consent and an internal note. Guest/registered customer reconciliation remains server-owned.
- **Growth:** preview a consent-filtered audience, set an offer and expiry, and save an in-session campaign draft. There is intentionally no send action.
- **Website:** Menu Builder owns dishes, groups, options, prices and menu order; Website Content owns storefront copy, business details, hours, images, navigation and notices. No editing of checkout behaviour from content forms.
- **Launch Setup:** a distinct, resumable checklist for business details, ordering choices and readiness. Reads the website and menu drafts instead of duplicating them. Does not run provisioning, change gateways or publish.

## Product split

| Offer | Included | Acceptance before sale |
| --- | --- | --- |
| Ordering | Clear owner workflow, order and kitchen access, menu changes, basic customer history, order notes and basic takings | Authorized role-specific workflows, store troubleshooting, handling refunds and closing reports correctly |
| Growth, first upsell | Returning/lapsed segmentation, opt-in audiences, win-back coupons, campaign review and redemption reporting | Canonical customer matching, consent at preview and send, opt-outs, capped test sends, native coupon eligibility and recorded redemptions |
| Growth, later | Stamps and rewards, birthday offers, scheduled campaigns, repeat-order reporting | Refund/cancellation adjustments, idempotent earn/redeem, concurrent use, reporting reconciliation, retention controls |
| Operations add-ons | Printer/EPOS, SMS, accounting exports or integrations, additional locations | Test each named provider/device in its actual environment; additional locations need data isolation, permissions and onboarding |

Do not sell basic order handling, allergen information or privacy controls as a paywall. No automated marketing or loyalty promise until the underlying lifecycle passes acceptance. Define prices after merchant pilot feedback and support costs are known.

## Screen states

| Screen | Main | Empty and filtered | Writes | Live-only gaps |
| --- | --- | --- | --- | --- |
| Today | Fictional queue, service state and counts | Empty queue copy | None | Initial loading, stale/offline data, role-specific detail |
| Customers | Directory, filters, spend and history | No customers / no results, clear filters; no recorded history | In-session note with confirmation | Loading, pagination, permission/error states, concurrency, durable audit |
| Growth | Audience estimate and draft editor | Zero eligible blocks save; no drafts state | Validate and save a temporary draft with confirmation | Server entitlements, stale audience, offline/error, persisted drafts, delivery |
| Menu Builder | Category and dish lists with mouse, touch, keyboard and button reordering | No categories, empty category, unavailable dish | Add/edit, change category, reorder, remove with undo, validate prices and option limits | Woo product IDs, native taxonomy/order mapping, permissions, durable save and concurrent edits |
| Website Content | Structured sections and shared business details | Empty optional fields and starter draft | Save section to this tab, keep unsaved input on section switch | Capability and revision checks, WordPress media picker, public preview/publishing, all backend field parity |
| Launch Setup | Three steps, checks derived from the same drafts | Missing business, menu or service mode | Save local setup and review result | Provisioning, permission/approval, real gateway and fulfilment readiness and live publish |

## WordPress integration sequence

1. Mount a separate opt-in screen in Takeaway OS using a scoped, versioned bundle, as Motorhome Manager does. Keep the legacy screens available while the React workflow is proven. No second login, CRM store or payment ledger.
2. Define narrow REST contracts for trading status, recent orders, paginated customer search and an authorized customer record, using existing WooCommerce and Takeaway OS services. Enforce capabilities server-side for each route; do not reuse a broad admin settings read for kitchen staff. Use normal WP session and REST nonce when mounted. Test anonymous, wrong-role and staff access and ensure private responses are not shared-cacheable.
3. Wire note writes only after role and audit checks. Keep order, payment and kitchen state distinct. Prefer server-side filters and bounded aggregates over a full CRM snapshot in the browser.
4. Wire Growth as draft-only first. Re-evaluate eligibility and opt-outs server-side; use WooCommerce for coupon eligibility and redemption, and an approved provider for delivery. Turn sending on only after sandbox acceptance. Do not assume current module toggles implement billing or provider delivery.
5. Test loading, retry, stale data and permission states on isolated Takeaway hosting before rollout. The React review is not a live CRM release or a change to the existing release candidate.
