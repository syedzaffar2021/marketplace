# POS enhancements roadmap

**Purpose:** Single document for scope, implementation order, task tracking (done vs pending), and testing. Update checkboxes as work completes. Optional: add dates or PR links in the [Progress log](#progress-log) section.

**Audience:** Developers and AI assistants working in this repository—read this file before implementing related features.

**Last updated:** 2026-05-13 (implementation pass: tenant settings, notifications pipeline, public shop)

---

## 1. Goals (summary)

| Track | Goal |
|-------|------|
| **A. Generic POS** | Strengthen construction / store / pharmacy / restaurant fit without breaking existing tenants; prefer tenant-scoped behavior where verticals differ. |
| **B. Notifications** | SMS, WhatsApp, push (e.g. FCM); digests and reminders for top sales, top products, low stock, customer payment reminders, supplier late delivery, pre-booking lead time—all **configurable per current tenant**, UI as a **Settings tab**. |
| **C. Public storefront** | Optional tenant catalog: products and prices, search, category filter, top-selling and most-viewed filters, sort by name; enable/disable in **Settings** for the current tenant. |
| **E. Integrations & license** | Tenant + platform API key UI; commercial license fields; GTM doc. |

---

## 2. Current codebase facts (constraints)

- **Multi-tenancy:** `tenant_id` on core tables; `TenantAwareModel`, `TenantContext`, session `current_tenant_id`.
- **Global settings today:** `Site.posType` and other keys via CodeIgniter Settings (`app/Controllers/Settings.php`)—**not** per-tenant; new features should use **tenant-scoped** storage (new table(s) or Settings `context` if the package supports it reliably).
- **Existing signals:** `DashboardController::summary` computes low stock (threshold **hardcoded** as `stock <= 20`) and top sales from `pos_transactions` / `items` JSON; customers have `mobile`; companies (suppliers) have `contact`; pre-booking uses `pre_booking`, `delivery_date`, `delivery_status`.
- **Routes:** `pos` group and `api/pos` may lack session auth by design for dev—document and tighten for production as part of this work where APIs expose sensitive data.
- **Twilio stub:** `app/Commands/WeeklyWhatsappNotification.php` contains class `WeeklyNotification`—not tenant-aware; replace/extend with a proper notification pipeline.

---

## 3. Architecture decisions (record agreed approach here)

Update this table when choices are locked.

| Topic | Decision | Status |
|-------|----------|--------|
| Tenant settings storage | `tenant_settings` table (`setting_key` + JSON `setting_value` per `tenant_id`) | **Implemented** |
| Notification delivery | `notification_outbox` + `notifications:enqueue` + `notifications:dispatch` | **Implemented** (SMS) |
| Push technology | Web: FCM; document native apps as future | Pending (UI placeholders only) |
| Public shop URL | `/shop/{tenant_slug}` (+ `/product/{id}`, `/img/{file}`) | **Implemented** |
| Checkout scope | Phase 1: **catalog only** (no cart/checkout unless explicitly added later) | Agreed (phase 1) |

---

## 4. Implementation phases (recommended order)

### Phase 0 — Foundations (blocking)

1. Add **tenant-scoped settings** persistence and a small service (`TenantSettingsService` or equivalent) keyed by `tenantContext()->id()`.
2. Add **Settings UI** pattern: new tabs load/save only for current tenant (AJAX or form posts to new controller methods).
3. Decide migration strategy for **global `Site.posType`**: keep as default for new tenants vs migrate to per-tenant `pos_type` (document choice in §3).

### Phase 1 — Notifications (core)

1. Schema: `notification_preferences` (or JSON blob in `tenant_settings`), `notification_jobs` / `notification_outbox` (tenant_id, type, channel, payload, status, scheduled_at, error, dedupe_key).
2. **Settings tab:** toggles, schedules, thresholds (low stock, pre-booking days), recipient rules (roles / phone list), channel credentials (tenant vs env).
3. **Dispatcher CLI** + cron entry: pick due jobs, send, retry with backoff, mark sent/failed.
4. **Channel adapters:** start with one (e.g. Twilio WhatsApp or SMS), then add others.
5. **Event calculators** (reuse dashboard logic where possible): extract shared queries/services from `DashboardController` to avoid duplication.
6. Implement events incrementally: low stock → customer balance reminder → pre-booking → supplier late → digests (top sales / top products).

### Phase 2 — Public storefront

1. Tenant flags: `storefront_enabled`, validate `tenants.slug` uniqueness and format.
2. Product columns: `show_on_storefront`, `view_count` (and optional `reorder_level` if shared with notifications).
3. Public routes + controller: list/detail, filters (search, category, top selling, most viewed), sort by name.
4. Public-safe product image endpoint (tenant + visibility checks).
5. Rate limiting / caching headers for public pages.

### Phase 3 — Generic POS depth (parallel or after Phase 2)

Prioritize by business need; not all verticals need full parity in v1.

- **Store:** per-product reorder level, variants (later).
- **Pharmacy:** batch/expiry (later).
- **Restaurant:** tables/modifiers/KDS (later).
- **Construction:** optional job/site link on transactions (later).

### Phase 4 — Security & production hardening

1. Session/token auth on POS API routes in production; remove or gate `api/pos` seed routes.
2. Audit logging for notification sends and storefront admin changes.

---

## 5. Task checklist (living)

**Legend:** `[ ]` pending · `[x]` done · `[-]` cancelled (note reason in log)

### Phase 0 — Tenant settings foundation

- [x] Migration: tenant settings storage (table(s) + indexes on `tenant_id`)
- [x] `TenantSettingsService` (get/set/merge JSON, typed helpers)
- [x] Controller endpoints for tenant settings (permission: `settings.view` / `settings.edit` or new `tenant.settings.*`)
- [x] Settings view: new tab container wired to tenant endpoints (no change to global Site keys yet, unless migrating posType)

### Phase 1 — Notifications

- [x] Schema: `notification_outbox` (or equivalent) + indexes (`status`, `scheduled_at`, `tenant_id`)
- [x] Schema: notification preferences (normalized or JSON in tenant settings)
- [x] Settings UI tab: **Notifications** (channels, toggles, schedules, thresholds, test send button)
- [x] Extract **sales aggregation** / low-stock logic to shared service; remove magic `20` from dashboard in favor of tenant threshold
- [x] CLI: `notifications:dispatch` (or similar) + document cron
- [x] Adapter: SMS (Twilio or chosen provider)
- [ ] Adapter: WhatsApp (Twilio or Meta Cloud API)
- [ ] Adapter: Push (FCM) + server key / tenant config documentation
- [x] Event: low stock (dedupe per product per day)
- [x] Event: customer pending payment (use `customers.mobile`, balance rules)
- [x] Event: pre-booking reminder (`pre_booking`, `delivery_date`, lead days from settings)
- [x] Event: supplier late delivery (purchase rows + `delivery_date` / status rules; normalize phone from `contact` or add `phone` column)
- [x] Event/digest: top sales / top selling products (scheduled digest to staff numbers or role)
- [x] Deprecate or refactor `WeeklyNotification` into new pipeline
- [ ] Activity log and/or outbox UI for last N failures (optional)

### Phase 2 — Public storefront

- [x] Migration: `products.show_on_storefront`, `products.view_count` (default 0)
- [x] Tenant settings: `storefront_enabled`, branding text (optional)
- [x] Routes: public `shop/(:segment)` (or agreed path) + controller
- [x] Views: listing grid/list, product detail, filters, sort
- [x] API or server-rendered queries: search by name, filter category, filter top selling, filter most viewed, sort name asc/desc
- [x] Increment `view_count` on detail view (basic abuse limit: session/IP throttle)
- [x] Public image serving with tenant + `show_on_storefront` check
- [x] SEO basics: title per tenant, `noindex` toggle if desired

### Phase 3 — Vertical / generic POS (optional backlog)

- [ ] Per-product `reorder_level` + use in low-stock notifications
- [ ] Pharmacy: batch/expiry model (spec TBD)
- [ ] Restaurant: tables/modifiers (spec TBD)
- [ ] Construction: job/site entity linked to transactions (spec TBD)

### Phase 4 — Security & ops

- [x] Production config: auth on `pos/*` and `api/pos/*` (document dev vs prod) — opt-in via `POS_REQUIRE_AUTH=true` in `.env`
- [x] Remove or environment-gate `Pos\SeedController` routes — seed hidden in `production`; `api/pos` may use session when `POS_REQUIRE_AUTH` is set
- [x] Rate limits on public shop and notification test endpoint — basic session throttle on test send (45s); shop TBD

### Phase 5 — Integrations & commercial (in progress)

- [x] Tenant **Integrations** tab (masked secrets, preserve-on-blank save)
- [x] **Platform keys** tab (superadmin, global `Integrations.platform` JSON)
- [x] **License** tab (tier / seats / expiry per tenant; superadmin edit)
- [x] `LicenseService` stub + `APP_LICENSE_KEY` install check (optional OEM)
- [ ] Encrypt tenant + platform secrets at rest (CI Encryption + key rotation)
- [ ] Use tenant Twilio keys in `TwilioSmsClient` when present (fallback: env → platform JSON)
- [ ] Stripe Billing / webhooks for self-serve subscriptions

### Phase 6 — UX: fewer operations (ongoing)

- [x] Settings: horizontal tab scroll + org badge + lazy-loaded tabs copy
- [x] Notifications settings: accordion (grouped fields, single save)
- [x] Products list: inline “quick use” tip
- [x] Phase 1 UX: dashboard action cards, sale sticky pay bar + barcode on all POS types, `posToast` (no blocking alerts), integrations accordion, shop cart button contrast
- [ ] Saved views / presets for reports (future)

### Documentation & repo hygiene

- [x] Update root `README.md` with link to this doc + cron examples
- [x] `.env.example` entries for Twilio, FCM, feature flags — see `.env.production.example` (`POS_REQUIRE_AUTH`, Twilio)
- [x] `docs/INTEGRATIONS_AND_LICENSING.md` (GTM + integration priority)

---

## 6. Testing checklist (run before merge / release)

### Automated

- [x] Unit tests: `TenantSettingsService` (defaults shape)
- [ ] Unit tests: notification dedupe key generation
- [ ] Integration tests: dispatcher marks job sent/failed (mock HTTP to provider)
- [ ] Integration tests: public shop returns 404 for unknown slug; 404 for hidden product image
- [ ] Database migration tests (CI) apply cleanly on fresh DB

### Manual / QA

- [ ] Switch tenant A → B: settings and notifications are isolated
- [ ] Notifications: test send per channel from Settings
- [ ] Low stock: threshold 0 disables vs positive triggers correctly
- [ ] Customer reminder: only customers with `mobile` and `balance > 0` (or chosen rule)
- [ ] Pre-booking: reminder fires N days before `delivery_date`, no duplicate same day
- [ ] Storefront: disabled flag hides entire shop; enabled shows only `show_on_storefront` products
- [ ] Filters: top selling matches a known seeded dataset; sort by name works
- [ ] Load: public listing with many products remains acceptable (pagination)

---

## 7. Progress log (optional)

| Date | PR / commit | What changed |
|------|-------------|--------------|
| 2026-05-13 | — | Roadmap document created. |
| 2026-05-13 | — | Phase 0–2 core implementation: `tenant_settings`, `notification_outbox`, `PosMetricsService`, Settings tabs, `Shop` catalog, CLI `notifications:*`, optional `POS_REQUIRE_AUTH`, product `show_on_storefront` / `view_count`. |
| 2026-05-13 | — | Integrations + License settings (tenant/platform), `LicenseService`, UX accordion + products tip, `docs/INTEGRATIONS_AND_LICENSING.md`. |
| 2026-05-15 | — | Phase 1 UX: dashboard quick actions + counts, sale sticky Complete bar, toasts, integrations accordion, shop navbar. |

---

## 8. Open questions (resolve before/during implementation)

1. **Credentials:** Are Twilio/FCM keys **per tenant** (marketplace) or **platform** (env only) with tenant choosing sender/templates?
2. **Pharmacy / restaurant:** Any must-have for first release, or explicitly “future”?
3. **Checkout:** Confirm phase 1 is browse-only until payment/legal requirements are defined.

---

## 9. Commercialization, integrations & licensing (summary)

| Doc | Contents |
|-----|----------|
| **[INTEGRATIONS_AND_LICENSING.md](INTEGRATIONS_AND_LICENSING.md)** | Prioritized third-party list, tenant vs global API keys, encryption roadmap, licensing tiers, **go-to-market** (ICP, packaging, channels), partner strategy. |

**Shipped in app (this pass):** Settings tabs **Integrations** (tenant keys), **Platform keys** (superadmin, install-wide JSON `Integrations.platform`), **License** (per-tenant tier / seats / expiry; superadmin edits). Services: `LicenseService`, extended `TenantSettingsService` for integration + license defaults.

---

## 10. Quick reference — files likely to change

| Area | Likely touchpoints |
|------|-------------------|
| Routes | `app/Config/Routes.php` |
| Settings UI | `app/Views/pages/settings.php`, `app/Controllers/Settings.php` (or new `TenantSettings` controller) |
| Dashboard / aggregates | `app/Controllers/Pos/DashboardController.php` → extracted service |
| Products | `app/Models/ProductModel.php`, `app/Controllers/Pos/ProductsController.php`, migrations |
| Tenants | `app/Models/TenantModel.php`, slug validation |
| Cron | `app/Config/Cron.php` or server crontab doc |
| Legacy command | `app/Commands/WeeklyWhatsappNotification.php` |
| Integrations / license UI | `app/Views/pages/settings.php`, `assets/App/js/settings_integrations.js`, `app/Controllers/TenantSettings.php`, `app/Controllers/Settings.php` (platform keys) |
| License logic | `app/Services/LicenseService.php` |

---

*End of document. Keep §5 and §7 updated as the single source of truth for done vs pending work.*
