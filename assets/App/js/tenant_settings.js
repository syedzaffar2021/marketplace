/**
 * Tenant-scoped Settings: Notifications + Storefront (current tenant from session).
 */
document.addEventListener('DOMContentLoaded', () => {
  const Swal = window.Swal;
  const B = (window.site?.base_url || '/').replace(/\/?$/, '/');

  function toast(msg, type = 'success') {
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: type === 'error' ? 'error' : 'success',
      title: msg,
      showConfirmButton: false,
      timer: type === 'error' ? 4500 : 2800,
      timerProgressBar: true,
    });
  }

  function csrfBody(extra = {}) {
    const o = { ...extra };
    if (window.siteData?.csrfName && window.siteData?.csrfHash) {
      o[siteData.csrfName] = siteData.csrfHash;
    }
    return o;
  }

  async function postJson(url, data) {
    const res = await fetch(url.startsWith('http') ? url : B + url.replace(/^\//, ''), {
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

  const notifTab = document.getElementById('tab-notifications');
  const storeTab = document.getElementById('tab-storefront');
  const notifMount = document.getElementById('tenantNotificationsMount');
  const storeMount = document.getElementById('tenantStorefrontMount');
  const urlPreview = document.getElementById('storefrontPublicUrlPreview');

  let notifLoaded = false;
  let storeLoaded = false;

  function renderNotificationsForm(d) {
    const chk = (k) => (d[k] ? 'checked' : '');
    return `
      <div class="accordion mb-3" id="notifAccordion">
        <div class="accordion-item">
          <h2 class="accordion-header">
            <button class="accordion-button py-2" type="button" data-bs-toggle="collapse" data-bs-target="#notifA1" aria-expanded="true">Alerts & thresholds</button>
          </h2>
          <div id="notifA1" class="accordion-collapse collapse show" data-bs-parent="#notifAccordion">
            <div class="accordion-body">
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="tnMaster" ${chk('master_enabled')}>
                <label class="form-check-label" for="tnMaster">Enable automated notifications</label>
              </div>
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label small">Low stock threshold</label>
                  <input type="number" min="0" class="form-control form-control-sm" id="tnLowThresh" value="${d.low_stock_threshold ?? 20}">
                  <div class="form-text">0 = hide low-stock alerts.</div>
                </div>
                <div class="col-md-4">
                  <label class="form-label small">Pre-booking reminder (days before)</label>
                  <input type="number" min="0" max="30" class="form-control form-control-sm" id="tnPreDays" value="${d.pre_booking_days_before ?? 2}">
                </div>
                <div class="col-md-4">
                  <label class="form-label small">Staff SMS numbers</label>
                  <input type="text" class="form-control form-control-sm" id="tnStaffNums" value="${String(d.staff_notify_numbers || '').replace(/"/g, '&quot;')}" placeholder="+92…, comma-separated">
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="accordion-item">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#notifA2">Channels & events</button>
          </h2>
          <div id="notifA2" class="accordion-collapse collapse" data-bs-parent="#notifAccordion">
            <div class="accordion-body">
              <p class="small text-muted mb-2">Turn on only what you need — fewer messages, less noise.</p>
              <div class="row g-2 mb-2">
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnChSms" ${chk('channel_sms')}><label class="form-check-label" for="tnChSms">SMS (Twilio)</label></div></div>
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnChWa" ${chk('channel_whatsapp')}><label class="form-check-label" for="tnChWa">WhatsApp (planned)</label></div></div>
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnChPush" ${chk('channel_push')}><label class="form-check-label" for="tnChPush">Push / FCM (planned)</label></div></div>
              </div>
              <div class="row g-2">
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnEvLow" ${chk('event_low_stock')}><label class="form-check-label" for="tnEvLow">Low stock digest</label></div></div>
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnEvCust" ${chk('event_customer_balance')}><label class="form-check-label" for="tnEvCust">Customer balance SMS</label></div></div>
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnEvPre" ${chk('event_pre_booking')}><label class="form-check-label" for="tnEvPre">Pre-booking reminders</label></div></div>
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnEvSup" ${chk('event_supplier_late')}><label class="form-check-label" for="tnEvSup">Supplier late delivery</label></div></div>
                <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="tnEvDig" ${chk('event_digest_top_sales')}><label class="form-check-label" for="tnEvDig">Top sellers digest</label></div></div>
              </div>
              <hr class="my-3">
              <h6 class="small text-muted">Test SMS</h6>
              <div class="row g-2 align-items-end">
                <div class="col-md-4"><input type="text" class="form-control form-control-sm" id="tnTestTo" placeholder="+923001234567"></div>
                <div class="col-md-6"><input type="text" class="form-control form-control-sm" id="tnTestBody" placeholder="Optional message"></div>
                <div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-secondary w-100" id="btnTenantNotifTest">Queue</button></div>
              </div>
            </div>
          </div>
        </div>
        <div class="accordion-item">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#notifA3">Recent outbox</button>
          </h2>
          <div id="notifA3" class="accordion-collapse collapse" data-bs-parent="#notifAccordion">
            <div id="tenantOutboxMount" class="accordion-body p-0">
              <p class="text-muted small p-3 mb-0">Expand to load recent queued messages.</p>
            </div>
          </div>
        </div>
      </div>
      <div class="text-end">
        <button type="button" class="btn btn-sm btn-primary" id="btnSaveTenantNotif"><i class="fa fa-save"></i> Save notifications</button>
      </div>`;
  }


  async function loadOutbox() {
    const mount = document.getElementById('tenantOutboxMount');
    if (!mount) return;
    mount.innerHTML = '<p class="text-muted small p-3 mb-0">Loading…</p>';
    try {
      const res = await fetch(B + 'settings/tenant/notifications/outbox');
      const json = await res.json();
      if (!json.success) {
        mount.innerHTML = `<p class="text-danger small p-3 mb-0">${json.message || 'Could not load'}</p>`;
        return;
      }
      const rows = json.data || [];
      if (!rows.length) {
        mount.innerHTML = '<p class="text-muted small p-3 mb-0">No messages yet. Queue a test SMS or run <code>php spark notifications:dispatch</code>.</p>';
        return;
      }
      const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;');
      mount.innerHTML = `<div class="table-responsive"><table class="table table-sm table-striped mb-0">
        <thead><tr><th>ID</th><th>Channel</th><th>Status</th><th>Type</th><th>To</th><th>Preview</th></tr></thead>
        <tbody>${rows.map((r) => {
          const badge = r.status === 'sent' ? 'bg-success' : r.status === 'failed' ? 'bg-danger' : 'bg-secondary';
          return `<tr><td>${r.id}</td><td>${esc(r.channel)}</td><td><span class="badge ${badge}">${esc(r.status)}</span></td><td class="small">${esc(r.event_type)}</td><td class="small">${esc(r.recipient)}</td><td class="small text-muted">${esc(r.preview)}${r.last_error ? `<br><span class="text-danger">${esc(r.last_error)}</span>` : ''}</td></tr>`;
        }).join('')}</tbody></table></div>`;
    } catch (e) {
      mount.innerHTML = `<p class="text-danger small p-3 mb-0">${e.message}</p>`;
    }
  }

  function readNotificationsForm() {
    const b = (id) => !!document.getElementById(id)?.checked;
    return {
      master_enabled: b('tnMaster'),
      low_stock_threshold: parseInt(document.getElementById('tnLowThresh')?.value || '20', 10),
      pre_booking_days_before: parseInt(document.getElementById('tnPreDays')?.value || '2', 10),
      staff_notify_numbers: document.getElementById('tnStaffNums')?.value || '',
      channel_sms: b('tnChSms'),
      channel_whatsapp: b('tnChWa'),
      channel_push: b('tnChPush'),
      event_low_stock: b('tnEvLow'),
      event_customer_balance: b('tnEvCust'),
      event_pre_booking: b('tnEvPre'),
      event_supplier_late: b('tnEvSup'),
      event_digest_top_sales: b('tnEvDig'),
    };
  }

  async function loadNotifications() {
    if (!notifMount) return;
    notifMount.innerHTML = '<p class="text-muted mb-0">Loading…</p>';
    const res = await fetch(B + 'settings/tenant/notifications');
    const json = await res.json();
    if (!json.success) {
      notifMount.innerHTML = `<p class="text-danger">${json.message || 'Could not load'}</p>`;
      return;
    }
    notifMount.innerHTML = renderNotificationsForm(json.data || {});
    function wireNotifUi() {
      document.getElementById('btnSaveTenantNotif')?.addEventListener('click', async () => {
        try {
          const out = await postJson('settings/tenant/notifications', readNotificationsForm());
          toast('Notification settings saved.');
          notifMount.innerHTML = renderNotificationsForm(out.data || {});
          wireNotifUi();
        } catch (e) {
          toast(e.message, 'error');
        }
      });
      document.getElementById('btnTenantNotifTest')?.addEventListener('click', async () => {
        try {
          const fd = new FormData();
          if (window.siteData?.csrfName) fd.set(siteData.csrfName, siteData.csrfHash);
          fd.set('to', document.getElementById('tnTestTo')?.value || '');
          fd.set('body', document.getElementById('tnTestBody')?.value || '');
          const r = await fetch(B + 'settings/tenant/notifications/test', { method: 'POST', body: fd });
          const j = await r.json();
          if (!r.ok || !j.success) throw new Error(j.message || 'Failed');
          toast(j.message || 'Queued.');
          const ob = document.getElementById('tenantOutboxMount');
          if (ob?.dataset.loaded) loadOutbox();
        } catch (e) {
          toast(e.message, 'error');
        }
      });
      document.getElementById('notifA3')?.addEventListener('shown.bs.collapse', () => {
        const ob = document.getElementById('tenantOutboxMount');
        if (!ob || ob.dataset.loaded) return;
        ob.dataset.loaded = '1';
        loadOutbox();
      });
    }
    wireNotifUi();
  }

  function renderStorefrontForm(d, tenant) {
    const slug = tenant?.slug || '';
    const base = (window.site?.base_url || '/').replace(/\/?$/, '/');
    if (urlPreview) urlPreview.textContent = base + 'shop/' + (slug || 'your-slug');
    const chk = (k) => (d[k] ? 'checked' : '');
    return `
      <div class="row g-3">
        <div class="col-12">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="tsEnabled" ${chk('enabled')}>
            <label class="form-check-label" for="tsEnabled">Enable public storefront</label>
          </div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Public URL slug</label>
          <input type="text" class="form-control form-control-sm" id="tsSlug" value="${String(slug || '').replace(/"/g, '&quot;')}" pattern="[a-zA-Z0-9\\-]+" placeholder="my-store">
          <div class="form-text">Used in <code>/shop/<em>slug</em></code>. Must be unique.</div>
        </div>
        <div class="col-md-6">
          <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" id="tsNoindex" ${chk('noindex')}>
            <label class="form-check-label" for="tsNoindex">Ask search engines not to index (<code>noindex</code>)</label>
          </div>
        </div>
        <div class="col-12">
          <label class="form-label">Welcome text (optional)</label>
          <textarea class="form-control form-control-sm" id="tsWelcome" rows="2"></textarea>
        </div>
        <div class="col-12 text-end">
          <button type="button" class="btn btn-sm btn-primary" id="btnSaveTenantStore"><i class="fa fa-save"></i> Save storefront</button>
        </div>
      </div>`;
  }

  async function loadStorefront() {
    if (!storeMount) return;
    storeMount.innerHTML = '<p class="text-muted mb-0">Loading…</p>';
    const res = await fetch(B + 'settings/tenant/storefront');
    const json = await res.json();
    if (!json.success) {
      storeMount.innerHTML = `<p class="text-danger">${json.message || 'Could not load'}</p>`;
      return;
    }
    storeMount.innerHTML = renderStorefrontForm(json.data || {}, json.tenant || {});
    const ta = document.getElementById('tsWelcome');
    if (ta) ta.value = json.data?.welcome_text || '';
    document.getElementById('btnSaveTenantStore')?.addEventListener('click', async () => {
      try {
        const payload = {
          enabled: !!document.getElementById('tsEnabled')?.checked,
          noindex: !!document.getElementById('tsNoindex')?.checked,
          welcome_text: document.getElementById('tsWelcome')?.value || '',
          tenant_slug: document.getElementById('tsSlug')?.value || '',
        };
        const out = await postJson('settings/tenant/storefront', payload);
        toast(out.message || 'Saved.');
        if (out.tenant?.slug && urlPreview) {
          const base = (window.site?.base_url || '/').replace(/\/?$/, '/');
          urlPreview.textContent = base + 'shop/' + out.tenant.slug;
        }
      } catch (e) {
        toast(e.message, 'error');
      }
    });
  }

  notifTab?.addEventListener('shown.bs.tab', () => {
    if (!notifLoaded) {
      notifLoaded = true;
      loadNotifications().catch((e) => {
        if (notifMount) notifMount.innerHTML = `<p class="text-danger">${e.message}</p>`;
      });
    }
  });

  storeTab?.addEventListener('shown.bs.tab', () => {
    if (!storeLoaded) {
      storeLoaded = true;
      loadStorefront().catch((e) => {
        if (storeMount) storeMount.innerHTML = `<p class="text-danger">${e.message}</p>`;
      });
    }
  });
});
