// assets/admin_toast_ping.js
(function ($) {
  'use strict';

  if (!window.IronPhantomAdminPing) return;

  const cfg = window.IronPhantomAdminPing;

  const ttl = parseInt(cfg.ttl_ms, 10) || 7800;
  const minDelay = parseInt(cfg.min_delay_ms, 10) || 2000;
  const maxDelay = parseInt(cfg.max_delay_ms, 10) || 9000;

  function randDelay(min, max) {
    const a = Math.max(0, min);
    const b = Math.max(a, max);
    return Math.floor(a + Math.random() * (b - a + 1));
  }

  function createToastContainer() {
    let container = document.querySelector('.ip-admin-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'ip-admin-toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  function showLiveToast(data) {
    const container = createToastContainer();

    // 1 toast per volta
    const existing = container.querySelector('.ip-admin-toast');
    if (existing) return;

    const toast = document.createElement('div');
    toast.className = 'ip-admin-toast ip-admin-toast-live';
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');

    toast.innerHTML = `
      <div class="ip-admin-toast-header">
        <span class="ip-admin-toast-title">IronPhantom Status</span>
        <button class="ip-admin-toast-close" type="button" aria-label="Close">&times;</button>
      </div>
      <div class="ip-admin-toast-body">
        <p><strong>Protection is LIVE</strong></p>
        <p>Secure channel verified with MGFirewallAI.</p>
      </div>
    `;

    let closed = false;
    let autoTimer = null;

    function closeToast() {
      if (closed) return;
      closed = true;

      toast.classList.remove('ip-admin-toast-show');
      if (autoTimer) clearTimeout(autoTimer);

      setTimeout(() => {
        try { toast.remove(); } catch (e) {}
      }, 300);
    }

    const closeBtn = toast.querySelector('.ip-admin-toast-close');
    if (closeBtn) closeBtn.addEventListener('click', closeToast);

    container.appendChild(toast);

    // animazione di comparsa
    setTimeout(() => toast.classList.add('ip-admin-toast-show'), 10);

    // chiusura automatica
    autoTimer = setTimeout(closeToast, ttl);
  }

  function runPing() {
    $.ajax({
      url: cfg.ajaxurl,
      method: 'POST',
      dataType: 'json',
      data: {
        action: 'ironphantom_admin_toast_ping',
        nonce: cfg.nonce,
        event: 'admin_login_toast'
      }
    })
      .done(function (resp) {
        if (!resp || !resp.success || !resp.data || !resp.data.ok) return;
        showLiveToast(resp.data);
      })
      .fail(function () {
        // silenzioso, nessun errore visivo
      });
  }

  $(function () {
    const delay = randDelay(minDelay, maxDelay);
    setTimeout(runPing, delay);
  });

})(jQuery);
