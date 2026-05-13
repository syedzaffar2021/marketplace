/**
 * Tenant integrations, platform (superadmin) keys, and license tab.
 */
document.addEventListener('DOMContentLoaded', () => {
  const Swal = window.Swal;
  const B = (window.site?.base_url || '/').replace(/\/?$/, '/');

  function toast(msg, type = 'success') {
    Swal.fire({ icon: type, title: msg, confirmButtonText: 'OK' });
  }

  function csrfBody(extra = {}) {
    const o = { ...extra };
    if (window.siteData?.csrfName && window.siteData?.csrfHash) {
      o[siteData.csrfName] = siteData.csrfHash;
    }
    return o;
  }

  async function postJson(path, data) {
    const res = await fetch(B + path.replace(/^\//, ''), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(csrfBody(data)),
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Request failed');
    }
    return json;
  }

  function field(id, label, ph, val) {
    return `<div class="col-md-6"><label class="form-label small">${label}</label><input type="text" class="form-control form-control-sm" id="${id}" placeholder="${ph}" autocomplete="off" value="${String(val || '').replace(/"/g, '&quot;')}"></div>`;
  }

  function renderIntegrationForm(d, btnId, btnLabel) {
    return `<div class="row g-2">
      ${field('intTwilioSid', 'Twilio Account SID', 'AC…', d.twilio_account_sid)}
      ${field('intTwilioToken', 'Twilio Auth Token', 'leave blank to keep', d.twilio_auth_token)}
      ${field('intTwilioFrom', 'Twilio SMS From (optional)', '+1…', d.twilio_sms_from)}
      ${field('intStripePub', 'Stripe Publishable key', 'pk_…', d.stripe_publishable_key)}
      ${field('intStripeSec', 'Stripe Secret key', 'leave blank to keep', d.stripe_secret_key)}
      ${field('intStripeWh', 'Stripe Webhook secret', 'leave blank to keep', d.stripe_webhook_secret)}
      ${field('intMaps', 'Google Maps API key', 'leave blank to keep', d.google_maps_api_key)}
      ${field('intWaTok', 'WhatsApp Business token (planned)', '', d.whatsapp_business_token)}
      ${field('intFcm', 'FCM server key (planned)', 'leave blank to keep', d.fcm_server_key)}
      <div class="col-12 text-end mt-2"><button type="button" class="btn btn-sm btn-primary" id="${btnId}"><i class="fa fa-save"></i> ${btnLabel}</button></div>
    </div>`;
  }

  function readIntegrationForm() {
    const v = (id) => document.getElementById(id)?.value ?? '';
    return {
      twilio_account_sid: v('intTwilioSid'),
      twilio_auth_token: v('intTwilioToken'),
      twilio_sms_from: v('intTwilioFrom'),
      stripe_publishable_key: v('intStripePub'),
      stripe_secret_key: v('intStripeSec'),
      stripe_webhook_secret: v('intStripeWh'),
      google_maps_api_key: v('intMaps'),
      whatsapp_business_token: v('intWaTok'),
      fcm_server_key: v('intFcm'),
    };
  }

  const intTab = document.getElementById('tab-integrations');
  const platTab = document.getElementById('tab-platform');
  const licTab = document.getElementById('tab-license');
  const intMount = document.getElementById('tenantIntegrationsMount');
  const platMount = document.getElementById('platformIntegrationsMount');
  const licMount = document.getElementById('tenantLicenseMount');
  let intLoaded = false;
  let platLoaded = false;
  let licLoaded = false;

  async function loadTenantIntegrations() {
    if (!intMount) return;
    intMount.innerHTML = '<p class="text-muted mb-0">Loading…</p>';
    const res = await fetch(B + 'settings/tenant/integrations');
    const json = await res.json();
    if (!json.success) {
      intMount.innerHTML = `<p class="text-danger">${json.message || 'Error'}</p>`;
      return;
    }
    intMount.innerHTML = renderIntegrationForm(json.data || {}, 'btnSaveTenantInt', 'Save organization keys');
    document.getElementById('btnSaveTenantInt')?.addEventListener('click', async function onSaveTenantInt() {
      try {
        const out = await postJson('settings/tenant/integrations', readIntegrationForm());
        toast(out.message || 'Saved.');
        intMount.innerHTML = renderIntegrationForm(out.data || {}, 'btnSaveTenantInt', 'Save organization keys');
        document.getElementById('btnSaveTenantInt')?.addEventListener('click', onSaveTenantInt);
      } catch (e) {
        toast(e.message, 'error');
      }
    });
  }

  async function loadPlatformIntegrations() {
    if (!platMount) return;
    platMount.innerHTML = '<p class="text-muted mb-0">Loading…</p>';
    const res = await fetch(B + 'settings/platform/integrations');
    const json = await res.json();
    if (!json.success) {
      platMount.innerHTML = `<p class="text-danger">${json.message || 'Error'}</p>`;
      return;
    }
    platMount.innerHTML = '<p class="small text-muted mb-2">Defaults when tenants leave fields empty.</p>' +
      renderIntegrationForm(json.data || {}, 'btnSavePlatformInt', 'Save platform keys');
    document.getElementById('btnSavePlatformInt')?.addEventListener('click', async () => {
      try {
        const out = await postJson('settings/platform/integrations', readIntegrationForm());
        toast(out.message || 'Saved.');
        await loadPlatformIntegrations();
      } catch (e) {
        toast(e.message, 'error');
      }
    });
  }

  function renderLicense(d, canEdit) {
    const tiers = ['trial', 'standard', 'professional', 'enterprise'];
    const opts = tiers.map(t => `<option value="${t}" ${d.tier === t ? 'selected' : ''}>${t}</option>`).join('');
    const exp = d.expires_at ? String(d.expires_at).slice(0, 10) : '';
    const read = `
      <dl class="row small mb-0">
        <dt class="col-sm-4">Plan</dt><dd class="col-sm-8 text-capitalize">${d.tier}</dd>
        <dt class="col-sm-4">Seat limit</dt><dd class="col-sm-8">${d.seat_limit}</dd>
        <dt class="col-sm-4">Expires</dt><dd class="col-sm-8">${d.expires_at || '—'}</dd>
        <dt class="col-sm-4">Status</dt><dd class="col-sm-8">${d.active ? '<span class="text-success">Active</span>' : '<span class="text-danger">Expired</span>'}</dd>
      </dl>`;
    if (!canEdit) {
      return read + '<p class="text-muted small mt-2 mb-0">Only a super administrator can change the plan for this organization.</p>';
    }
    return read + `
      <hr>
      <div class="row g-2">
        <div class="col-md-4"><label class="form-label small">Plan</label><select class="form-select form-select-sm" id="licTier">${opts}</select></div>
        <div class="col-md-4"><label class="form-label small">Seat limit</label><input type="number" min="1" class="form-control form-control-sm" id="licSeats" value="${d.seat_limit}"></div>
        <div class="col-md-4"><label class="form-label small">Expires (empty = none)</label><input type="date" class="form-control form-control-sm" id="licExp" value="${exp}"></div>
        <div class="col-12"><label class="form-label small">Notes (internal)</label><input type="text" class="form-control form-control-sm" id="licNotes" value="${String(d.notes || '').replace(/"/g, '&quot;')}"></div>
        <div class="col-12 text-end"><button type="button" class="btn btn-sm btn-primary" id="btnSaveLic">Save license</button></div>
      </div>`;
  }

  async function loadLicense() {
    if (!licMount) return;
    licMount.innerHTML = '<p class="text-muted mb-0">Loading…</p>';
    const res = await fetch(B + 'settings/tenant/license');
    const json = await res.json();
    if (!json.success) {
      licMount.innerHTML = `<p class="text-danger">${json.message || 'Error'}</p>`;
      return;
    }
    const installNote = json.install_valid
      ? '<span class="text-success">Install license key OK (or not required).</span>'
      : 'Set a valid <code>APP_LICENSE_KEY</code> in <code>.env</code> for OEM-style installs.';
    licMount.innerHTML = `<p class="small mb-2">${installNote}</p>` + renderLicense(json.data || {}, !!json.can_edit);
    document.getElementById('btnSaveLic')?.addEventListener('click', async () => {
      try {
        const expVal = document.getElementById('licExp')?.value || '';
        await postJson('settings/tenant/license', {
          tier: document.getElementById('licTier')?.value || 'standard',
          seat_limit: parseInt(document.getElementById('licSeats')?.value || '5', 10),
          expires_at: expVal === '' ? null : expVal,
          notes: document.getElementById('licNotes')?.value || '',
        });
        toast('License saved.');
        await loadLicense();
      } catch (e) {
        toast(e.message, 'error');
      }
    });
  }

  intTab?.addEventListener('shown.bs.tab', () => {
    if (!intLoaded) {
      intLoaded = true;
      loadTenantIntegrations().catch((e) => { if (intMount) intMount.innerHTML = `<p class="text-danger">${e.message}</p>`; });
    }
  });
  platTab?.addEventListener('shown.bs.tab', () => {
    if (!platLoaded) {
      platLoaded = true;
      loadPlatformIntegrations().catch((e) => { if (platMount) platMount.innerHTML = `<p class="text-danger">${e.message}</p>`; });
    }
  });
  licTab?.addEventListener('shown.bs.tab', () => {
    if (!licLoaded) {
      licLoaded = true;
      loadLicense().catch((e) => { if (licMount) licMount.innerHTML = `<p class="text-danger">${e.message}</p>`; });
    }
  });
});
