// assets/toast-admin-notification.js
(function ($) {
  'use strict';

  if (!window.ToastAdminNotificationConfig) return;

  const cfg = window.ToastAdminNotificationConfig;
  const interval = parseInt(cfg.intervalMs, 10) || 120000;
  const texts = cfg.texts || cfg.i18n || {};

  let pollingStarted = false;
  const initialDelay = 3000;

  // =========================================================
  // MEMORY - PREVENT REFRESH SPAM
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
      (
        path.endsWith('/wp-admin/edit.php') &&
        search.indexOf('post_type=shop_order') !== -1
      )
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

  function openIronPhantomDashboard() {
    if (cfg.dashboardUrl) {
      window.location.href = cfg.dashboardUrl;
      return;
    }

    const menuLink = document.querySelector(
      '#toplevel_page_ironphantom-dashboard > a'
    );

    if (menuLink) {
      menuLink.click();
    }
  }

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function getOrderLabel(tx) {
    if (tx.order_display) {
      return tx.order_display;
    }

    if (tx.order_id) {
      return `Order #${tx.order_id}`;
    }

    if (tx.id) {
      return `Transaction ${tx.id}`;
    }

    return 'High-risk transaction';
  }

  function buildFlags(tx) {
    const flags = [];

    if (tx.hibp_status === 'compromised') {
      flags.push(texts.flag_email || 'Email associated with known data breaches');
    }

    if (tx.password_compromessa) {
      flags.push(texts.flag_password || 'Password appears compromised');
    }

    if (
      tx.ip_status === 'vpn' ||
      tx.ip_status === 'proxy' ||
      tx.ip_status === 'tor' ||
      tx.ip_status === 'high' ||
      tx.ip_risk_level === 'high' ||
      (tx.reason && /ip|tor|vpn|proxy/i.test(tx.reason))
    ) {
      flags.push(texts.flag_ip || 'High-risk IP detected (VPN / Tor / Proxy)');
    }

    if (tx.card_blacklisted || tx.card_on_darkweb) {
      flags.push(texts.flag_card || 'Payment card risk signal detected');
    }

    return flags;
  }

  function buildViewOrderLink(tx) {
    if (!tx.order_url) return '';

    return `
      <a href="${escapeHtml(tx.order_url)}" class="ip-toast-link ip-toast-view-order">
        ${escapeHtml(texts.view_order || 'View order')}
      </a>
    `;
  }

  function buildDashboardLink() {
    return `
      <a href="#" class="ip-toast-link ip-toast-open-dashboard">
        ${escapeHtml(texts.go_dashboard || texts.open_dashboard || 'Go to Dashboard')}
      </a>
    `;
  }

  // =========================================================
  // TOAST CORE - SINGLE IRONPHANTOM ALERT
  // =========================================================
  function showToast(tx) {
    if (!tx || !tx.id) return;

    if (window.location.search.indexOf('page=ironphantom') !== -1) return;

    if (wasToastShown(tx.id)) return;

    const container = createToastContainer();

    if (container.querySelector('.ip-admin-toast')) return;

    const orderLabel = getOrderLabel(tx);
    const flags = buildFlags(tx);

    const flagsHtml = flags.length
      ? flags.map(flag => `• ${escapeHtml(flag)}`).join('<br>')
      : '• Suspicious transaction pattern detected';

    const bodyHtml = `
      <p class="ip-toast-title">
        ${escapeHtml(texts.title_detected || 'Suspicious activity detected')}
      </p>

      <p>
        <strong>${escapeHtml(orderLabel)}</strong>
        shows <strong>${flags.length || 1}</strong> risk indicator(s).
      </p>

      <div class="ip-toast-flags">
        ${flagsHtml}
      </div>

      <p class="ip-toast-hint">
        ℹ ${escapeHtml(texts.hint_verify || 'Manual verification of the customer is recommended')}
      </p>

      <div class="ip-toast-footer">
        ${buildViewOrderLink(tx)}
        ${buildDashboardLink()}
      </div>
    `;

    const toast = document.createElement('div');
    toast.className = 'ip-admin-toast';

    toast.innerHTML = `
      <div class="ip-admin-toast-header">
        <span class="ip-admin-toast-title">IronPhantom</span>
        <button type="button" class="ip-admin-toast-close" aria-label="Close notification">&times;</button>
      </div>
      <div class="ip-admin-toast-body">${bodyHtml}</div>
    `;

    const closeBtn = toast.querySelector('.ip-admin-toast-close');

    if (closeBtn) {
      closeBtn.onclick = () => toast.remove();
    }

    const dashboardLink = toast.querySelector('.ip-toast-open-dashboard');

    if (dashboardLink) {
      dashboardLink.onclick = e => {
        e.preventDefault();
        openIronPhantomDashboard();
      };
    }

    container.appendChild(toast);

    setTimeout(() => {
      toast.classList.add('ip-admin-toast-show');
    }, 10);

    markToastShown(tx.id);
  }

  // =========================================================
  // POLLING
  // =========================================================
  function checkHighRisk() {
    if (window.location.search.indexOf('page=ironphantom') !== -1) return;

    $.post(cfg.ajaxUrl, {
      action: 'ironphantom_check_high_risk',
      security: cfg.nonce
    })
      .done(res => {
        if (!res || !res.success || !res.data || !res.data.has_alert) {
          return;
        }

        const transactions = res.data.transactions || [];

        transactions.forEach(tx => {
          if (Number(tx.risk_score || 0) >= Number(cfg.riskThreshold || 60)) {
            showToast(tx);
          }
        });
      })
      .always(() => {
        setTimeout(checkHighRisk, interval);
      });
  }

  $(function () {
    if (!isAllowedPage() || pollingStarted) return;

    pollingStarted = true;

    setTimeout(checkHighRisk, initialDelay);
  });

})(jQuery);
