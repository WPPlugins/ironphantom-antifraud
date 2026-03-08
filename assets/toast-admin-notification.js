// assets/toast-admin-notification.js
(function ($) {
  'use strict';

  if (!window.ToastAdminNotificationConfig) return;

  const cfg = window.ToastAdminNotificationConfig;
  const interval = parseInt(cfg.intervalMs, 10) || 120000;

  let pollingStarted = false;
  const initialDelay = 3000;

  // =========================================================
  // 🧠 MEMORY (NO REFRESH SPAM)
  // =========================================================
  const STORAGE_KEY = 'ironphantom_last_toast_tx';

  function wasToastShown(txId) {
    try {
      return sessionStorage.getItem(STORAGE_KEY) === txId;
    } catch (e) {
      return false;
    }
  }

  function markToastShown(txId) {
    try {
      sessionStorage.setItem(STORAGE_KEY, txId);
    } catch (e) {}
  }

  function isAllowedPage() {
    const path = window.location.pathname || '';
    const search = window.location.search || '';
    return (
      path.endsWith('/wp-admin/') ||
      path.endsWith('/wp-admin/index.php') ||
      (path.endsWith('/wp-admin/edit.php') &&
        search.indexOf('post_type=shop_order') !== -1)
    );
  }

  function createToastContainer() {
    let c = document.querySelector('.ip-admin-toast-container');
    if (!c) {
      c = document.createElement('div');
      c.className = 'ip-admin-toast-container';
      document.body.appendChild(c);
    }
    return c;
  }

  function openIronPhantomViaMenu() {
    const menuLink = document.querySelector(
      '#toplevel_page_ironphantom-dashboard > a'
    );
    if (menuLink) menuLink.click();
  }

  // =========================================================
  // 🔔 TOAST CORE (FREE / PRO)
  // =========================================================
  function showToast(tx) {
    if (!tx || !tx.id) return;

    if (window.location.search.indexOf('page=ironphantom') !== -1) return;

    if (wasToastShown(tx.id)) return;

    const container = createToastContainer();
    if (container.querySelector('.ip-admin-toast')) return;

    const plan = tx.plan || 'free';
    const orderId = tx.order_id || '-';
    const time = tx.created_at
      ? new Date(tx.created_at).toLocaleTimeString([], {
          hour: '2-digit',
          minute: '2-digit'
        })
      : '';

    let bodyHtml = '';

    // =========================
    // 🔹 FREE TOAST (NOTIFICA)
    // =========================
    if (plan === 'free') {
      const flags = [];

      if (tx.hibp_status === 'compromised') {
        flags.push(`• ${cfg.i18n.flag_email}`);
      }

      if (tx.password_compromessa) {
        flags.push(`• ${cfg.i18n.flag_password}`);
      }

      if (
        tx.ip_status === 'vpn' ||
        tx.ip_status === 'proxy' ||
        tx.ip_status === 'high' ||
        (tx.motivi && /ip|tor|vpn|proxy/i.test(tx.motivi))
      ) {
        flags.push(`• ${cfg.i18n.flag_ip}`);
      }

      bodyHtml = `
        <p class="ip-toast-title">${cfg.i18n.title_detected}</p>
        <p>
          <strong>
            ${cfg.i18n.order_risk
              .replace('%s', orderId)
              .replace('%d', flags.length)}
          </strong>
        </p>
        <div class="ip-toast-flags">${flags.join('<br>')}</div>
        <p class="ip-toast-hint">ℹ ${cfg.i18n.hint_verify}</p>
        <div class="ip-toast-footer">
          ⏰ ${time}
          <a href="#" class="ip-toast-link">${cfg.i18n.view_order}</a>
        </div>
      `;
    }

    // =========================
    // 🔹 PRO TOAST (NOTIFICA AVANZATA)
    // =========================
    else {
      bodyHtml = `
        <p class="ip-toast-title pro">${cfg.i18n.title_detected}</p>
        <p>
          <strong>Order #${orderId}</strong>
          – <strong>${Math.round(tx.risk_score)}/100</strong>
        </p>
        <div class="ip-toast-flags">
          • ${tx.motivi || ''}
        </div>
        <p class="ip-toast-action">
          ℹ ${cfg.i18n.hint_verify}
        </p>
        <div class="ip-toast-footer pro">
          <a href="#" class="ip-toast-link">${cfg.i18n.view_order}</a>
          <a href="#" class="ip-toast-link">${cfg.i18n.open_dashboard}</a>
        </div>
      `;
    }

    const toast = document.createElement('div');
    toast.className = `ip-admin-toast ${plan}`;

    toast.innerHTML = `
      <div class="ip-admin-toast-header">
        <span class="ip-admin-toast-title">IronPhantom</span>
        <button type="button" class="ip-admin-toast-close">&times;</button>
      </div>
      <div class="ip-admin-toast-body">${bodyHtml}</div>
    `;

    toast.querySelector('.ip-admin-toast-close').onclick = () => toast.remove();

    toast.querySelectorAll('.ip-toast-link').forEach(a => {
      a.onclick = e => {
        e.preventDefault();
        openIronPhantomViaMenu();
      };
    });

    container.appendChild(toast);
    setTimeout(() => toast.classList.add('ip-admin-toast-show'), 10);

    markToastShown(tx.id);
  }

  // =========================================================
  // 🔄 POLLING
  // =========================================================
  function checkHighRisk() {
    if (window.location.search.indexOf('page=ironphantom') !== -1) return;

    $.post(cfg.ajaxUrl, {
      action: 'ironphantom_check_high_risk',
      security: cfg.nonce
    })
      .done(res => {
        if (!res || !res.success || !res.data?.has_alert) return;
        (res.data.transactions || []).forEach(tx => {
          if (tx.risk_score >= cfg.riskThreshold) {
            showToast(tx);
          }
        });
      })
      .always(() => setTimeout(checkHighRisk, interval));
  }

  $(function () {
    if (!isAllowedPage() || pollingStarted) return;
    pollingStarted = true;
    setTimeout(checkHighRisk, initialDelay);
  });

})(jQuery);
