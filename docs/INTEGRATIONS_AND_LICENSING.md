# Integrations, licensing & go-to-market

This document complements [`POS_ENHANCEMENTS_ROADMAP.md`](POS_ENHANCEMENTS_ROADMAP.md). It prioritizes **third-party integrations**, explains **tenant vs global API keys**, outlines **licensing** for selling the product, and captures a practical **marketing / sales** plan.

**Last updated:** 2026-05-13

---

## 1. Tenant vs global credentials (how the app works)

| Layer | Where stored | Who edits | Used for |
|-------|----------------|-----------|----------|
| **Tenant** | `tenant_settings` key `integrations` (JSON) | Any user with Settings access (current org) | Overrides for that organization only (e.g. their own Twilio sub-account, Stripe Connect keys). |
| **Platform (global)** | CodeIgniter Settings key `Integrations.platform` (JSON string) | **Superadmin** only (Settings → **Platform keys**) | Default when a tenant leaves a field blank; OEM / MSP installs one set of keys. |
| **Environment** | `.env` (e.g. `TWILIO_*`, `APP_LICENSE_KEY`) | DevOps | Production secrets, feature flags, install-wide license. |

**Resolution order (recommended for implementers):** tenant JSON → platform JSON → `.env`.

**Security roadmap:** today values are stored as plain JSON (acceptable for early internal pilots). Next steps: encrypt at rest (CI4 `Encryption` service), optional KMS/Vault, audit log on key change, never log secrets.

---

## 2. Prioritized integration backlog (build order)

Use this list to decide **what to ship first**. Tier 1 unlocks revenue and core UX; Tier 2 deepens retention; Tier 3 is enterprise / vertical expansion.

### Tier 1 — Revenue & must-have messaging

| Priority | Integration | Why first | Notes |
|:--------:|---------------|-----------|--------|
| 1 | **Stripe** (Checkout + Billing + Connect) | SaaS billing, per-tenant subscriptions, marketplace take rate | Tenant or platform keys; webhooks for `customer.subscription.updated`. |
| 2 | **Twilio SMS** (done at platform/env; **tenant override** next) | Already wired for notifications; tenant keys in UI are ready — wire `TwilioSmsClient` to read tenant → platform → env. | WhatsApp Business API can follow same stack. |
| 3 | **FCM (web push)** | Low-cost engagement; complements SMS | Server key in platform/tenant JSON; device token storage later. |

### Tier 2 — Operations & trust

| Priority | Integration | Why | Notes |
|:--------:|---------------|-----|--------|
| 4 | **WhatsApp Cloud API** | High open rates in many regions | Meta Business verification; template messages for transactional. |
| 5 | **Email (SendGrid / SES / Postmark)** | Receipts, digests, magic links | Transactional domain + SPF/DKIM. |
| 6 | **Google Maps / Places** | Delivery, geocoding, store locator on public shop | Billing per request; key in tenant/platform JSON. |
| 7 | **Sentry / Datadog** | Production reliability | Global DSN in `.env`. |

### Tier 3 — Accounting & ecosystem

| Priority | Integration | Why | Notes |
|:--------:|---------------|-----|--------|
| 8 | **QuickBooks / Xero** | SMB bookkeeping | OAuth per tenant; sync invoices/payments. |
| 9 | **Zapier / Make** | “Long tail” automation | Webhooks + REST; lower priority than native Stripe. |
| 10 | **Government / fiscal** (e-invoicing, ZATCA, etc.) | Market-specific | Only when entering a regulated geography. |

**Suggested first three engineering tickets after this doc:** (1) Wire `TwilioSmsClient` to tenant/platform JSON, (2) Stripe Checkout + webhook skeleton, (3) FCM server path for one notification type.

---

## 3. Licensing model (software you sell)

### 3.1 What is implemented now

- **Per-tenant** record in `tenant_settings` key `license`: `tier`, `seat_limit`, `expires_at`, `notes`.
- **Settings → License** tab: all users see status; **superadmin** can edit plan for the current organization.
- **Install-wide optional key:** `APP_LICENSE_KEY` in `.env` — `LicenseService::installKeyValid()` treats empty as “unrestricted”; if set, minimum length is enforced (adjust policy as you add real signing).

### 3.2 Where to take it next

| Mode | Description |
|------|-------------|
| **Self-hosted / OEM** | Customer gets install + `APP_LICENSE_KEY`; optional online activation server validates signature. |
| **SaaS multi-tenant** | Stripe subscription maps to `license` tier + `expires_at`; webhooks update tenant row. |
| **Hybrid** | OEM for enterprise; SaaS for SMB. |

**Feature gating (future):** call `LicenseService::tenantSummary($tenantId)` before premium routes (e.g. public shop, API exports); return 402 or upgrade prompt.

---

## 4. Go-to-market: who to sell, how to package, channels

### 4.1 Ideal customer profile (ICP)

1. **Primary:** Small multi-branch retailers / building-material yards / pharmacy chains (2–20 locations) already using spreadsheets or legacy POS.
2. **Secondary:** Franchisors who need **per-franchisee tenant** + central reporting (later).
3. **Early adopters:** Single-location shops in one geography for support load.

### 4.2 Packaging (example)

| Tier | Includes | Price anchor (you set) |
|------|-----------|-------------------------|
| **Trial** | 1 tenant, limited seats, 14–30 days | Free |
| **Standard** | Notifications + POS + basic storefront | Per-seat or flat per location |
| **Professional** | Integrations (Stripe, advanced reports), SLA | Higher ARPU |
| **Enterprise** | SSO, dedicated support, custom integrations | Quote-based |

Align UI **License** tiers (`trial`, `standard`, `professional`, `enterprise`) with whatever you sell.

### 4.3 Channels

1. **Direct:** Landing page, demo booking, outbound to construction suppliers / pharmacies in target city.
2. **Partners:** POS hardware resellers, accountants, IT MSPs (white-label platform keys + rev share).
3. **Marketplaces:** Envato / codecanyon-style one-time license (if PHP self-hosted SKU) — pair with clear update/support policy.
4. **Content:** Short videos (sale flow, low-stock SMS, public shop) — reduces support tickets.

### 4.4 Metrics to track

- Activation: first sale posted, first notification sent, storefront enabled.
- Retention: weekly active tenants, failed notification rate.
- Revenue: MRR (SaaS) or license renewals (self-hosted).

---

## 5. UI principles (fewer operations for end users)

- **Defaults first:** turn off advanced options until the user enables “Expert mode” (future).
- **One save per screen:** grouped fields (accordions) with a single primary button.
- **Progressive disclosure:** Platform keys only for superadmin; tenant sees only org keys.
- **POS:** prefer scan/search → pay; reduce modal steps on sale screen (roadmap Phase 6).

---

## 6. Related files in the repo

| File | Role |
|------|------|
| `app/Services/TenantSettingsService.php` | Defaults + masking helpers for integrations |
| `app/Controllers/TenantSettings.php` | GET/POST tenant notifications, storefront, integrations, license |
| `app/Controllers/Settings.php` | `getPlatformIntegrations` / `savePlatformIntegrations` |
| `app/Services/LicenseService.php` | Tenant license summary + install key check |
| `assets/App/js/settings_integrations.js` | Integrations + platform + license tab behavior |
| `assets/App/js/tenant_settings.js` | Notifications (accordion) + storefront |

---

*Update the Tier table as you ship integrations; keep GTM section aligned with real pricing and legal review.*
