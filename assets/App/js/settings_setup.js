/**
 * General tab setup checklist (tenant notifications, storefront, integrations).
 */
document.addEventListener('DOMContentLoaded', () => {
  const mount = document.getElementById('settingsSetupMount');
  if (!mount) return;

  const B = (window.site?.base_url || '/').replace(/\/?$/, '/');

  async function fetchData(path) {
    try {
      const res = await fetch(B + path.replace(/^\//, ''));
      const json = await res.json().catch(() => ({}));
      return json.success ? json : null;
    } catch (e) {
      return null;
    }
  }

  function itemRow(ok, label, hint, tabTarget) {
    const icon = ok ? 'fa-circle-check text-success' : 'fa-circle text-muted';
    const link = tabTarget
      ? ` <a href="#" class="small setup-checklist-tab" data-bs-target="${tabTarget}">Open</a>`
      : '';
    return `<li class="d-flex align-items-start gap-2 mb-2">
      <i class="fa ${icon} mt-1"></i>
      <div><span class="${ok ? '' : 'text-muted'}">${label}</span>${hint ? `<span class="small text-muted d-block">${hint}${link}</span>` : ''}</div>
    </li>`;
  }

  async function render() {
    mount.innerHTML = '<div class="card border-0 shadow-sm"><div class="card-body py-3"><p class="text-muted small mb-0">Loading setup checklist…</p></div></div>';

    const siteName = document.querySelector('#formGeneral [name="siteName"]')?.value?.trim() || '';
    const [notifRes, storeRes, intRes] = await Promise.all([
      fetchData('settings/tenant/notifications'),
      fetchData('settings/tenant/storefront'),
      fetchData('settings/tenant/integrations'),
    ]);

    const notif = notifRes?.data || {};
    const store = storeRes?.data || {};
    const slug = storeRes?.tenant?.slug || '';
    const integrations = intRes?.data || {};

    const smsReady = !!(integrations.twilio_account_sid || integrations.twilio_sms_from);
    const notifConfigured = !!notif.master_enabled && (notif.channel_sms || notif.channel_whatsapp);
    const storefrontLive = !!store.enabled && !!slug;

    const items = [
      { ok: !!siteName, label: 'Site name set', hint: siteName || 'Fill in Site Name below' },
      { ok: notifConfigured, label: 'Notification alerts configured', hint: 'Enable master switch and a channel', tab: '#pane-notifications' },
      { ok: smsReady, label: 'SMS integration credentials', hint: 'Twilio SID and from number', tab: '#pane-integrations' },
      { ok: storefrontLive, label: 'Public storefront published', hint: storefrontLive ? `/shop/${slug}` : 'Optional — enable on Storefront tab', tab: '#pane-storefront' },
    ];

    const done = items.filter((i) => i.ok).length;
    const pct = Math.round((done / items.length) * 100);

    mount.innerHTML = `
      <div class="card border-0 shadow-sm">
        <div class="card-body py-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0"><i class="fa fa-list-check me-1 text-primary"></i> Setup checklist</h6>
            <span class="badge bg-primary">${done}/${items.length}</span>
          </div>
          <div class="progress mb-3" style="height:6px">
            <div class="progress-bar" role="progressbar" style="width:${pct}%"></div>
          </div>
          <ul class="list-unstyled mb-0 small">
            ${items.map((i) => itemRow(i.ok, i.label, i.hint, i.tab)).join('')}
          </ul>
        </div>
      </div>`;

    mount.querySelectorAll('.setup-checklist-tab').forEach((el) => {
      el.addEventListener('click', (e) => {
        e.preventDefault();
        const target = el.getAttribute('data-bs-target');
        document.querySelector(`[data-bs-target="${target}"]`)?.click();
      });
    });
  }

  render().catch(() => {
    mount.innerHTML = '';
  });
});
