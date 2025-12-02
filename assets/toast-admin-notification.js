// assets/toast-admin-notification.js
(function ($) {
  'use strict';

  // ==============================================
  //  STEP 1: Controllo configurazione globale
  // ==============================================
  if (!window.ToastAdminNotificationConfig) {
    // Configurazione mancante: in produzione usciamo in silenzio
    return;
  }

  const cfg = window.ToastAdminNotificationConfig;
  const interval = parseInt(cfg.intervalMs, 10) || 120000;
  const debug = cfg.debug === true;
  const log = (...args) => debug && console.log('[IronPhantom]', ...args);

  let pollingStarted = false;
  let pollCount = 0;
  let errorCount = 0;

  // ⏱️ Delay iniziale prima del primo controllo (ms)
  const initialDelay = 3000; // 3 secondi 

  log('✅ Configurazione trovata:', cfg);

  // ==============================================
  // 📍 STEP 1bis: Limita il toast a certe pagine admin
  //  - Dashboard principale
  //  - WooCommerce → Ordini
  //  - Pagine IronPhantom (page=ironphantom…)
  // ==============================================
  function isAllowedPage() {
    const path = window.location.pathname || '';
    const search = window.location.search || '';

    // Normalizza path, es: /wp-admin/ o /wp-admin/index.php
    const isDashboard =
      path.endsWith('/wp-admin/') ||
      path.endsWith('/wp-admin/index.php');

    // WooCommerce → Ordini
    const isWooOrders =
      path.endsWith('/wp-admin/edit.php') &&
      search.indexOf('post_type=shop_order') !== -1;

    // Pagine IronPhantom (qualsiasi slug che inizia con page=ironphantom)
    const isIronPhantomPage =
      search.indexOf('page=ironphantom') !== -1;

    const allowed = isDashboard || isWooOrders || isIronPhantomPage;

    log('📍 isAllowedPage →', {
      path,
      search,
      isDashboard,
      isWooOrders,
      isIronPhantomPage,
      allowed
    });

    return allowed;
  }

  // ==============================================
  // STEP 2: Creazione container toast
  // ==============================================
  function createToastContainer() {
    let container = document.querySelector('.ip-admin-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'ip-admin-toast-container';
      document.body.appendChild(container);
      log(' Creato contenitore toast');
    }
    return container;
  }

  // ==============================================
  // 🔔 STEP 3: Mostra il toast in admin
  //  - niente storage
  //  - niente auto-hide
  //  - niente pulsante "Disattiva notifiche"
  //  - massimo 1 toast per volta
  // ==============================================
  function showToast(transaction) {
    const container = createToastContainer();

    // Evita la "pila": se c'è già un toast, non ne crea un altro
    const existing = container.querySelector('.ip-admin-toast');
    if (existing) {
      log('ℹ️ Toast già presente, skip nuovo toast');
      return;
    }

    const toast = document.createElement('div');
    toast.className = 'ip-admin-toast';

    toast.innerHTML = `
      <div class="ip-admin-toast-header">
        <span class="ip-admin-toast-title">IronPhantom Alert</span>
        <button class="ip-admin-toast-close" type="button" aria-label="Close">&times;</button>
      </div>
      <div class="ip-admin-toast-body">
        <p><strong>High-risk detected</strong></p>
        <p>Your store has reported an anomaly that may indicate fraudulent behaviour.</p>

        <div class="ip-admin-toast-actions">
          <a href="${cfg.dashboardUrl}" class="ip-admin-toast-btn" target="_blank" rel="noopener">
            Go to Dashboard
          </a>
        </div>
      </div>
    `;

    // Chiudi il toast solo quando il merchant clicca la X
    const closeBtn = toast.querySelector('.ip-admin-toast-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        toast.classList.remove('ip-admin-toast-show');
        setTimeout(() => toast.remove(), 300);
        log(' Toast chiuso manualmente dal merchant');
      });
    }

    container.appendChild(toast);

    // effetto fade-in (eventuale slide-up via CSS)
    setTimeout(() => toast.classList.add('ip-admin-toast-show'), 10);

    const id =
      transaction &&
      (transaction.id ||
        transaction.tx_id ||
        transaction.order_id ||
        transaction.txId ||
        'unknown');

    log(`🔔 Toast mostrato per transazione ${id} (risk ${transaction.risk_score}%)`);
  }

  // ==============================================
  //  STEP 4: Chiamata AJAX verso WP
  // ==============================================
  function checkHighRisk() {
    pollCount++;
    log(`⏱️ Polling #${pollCount} → chiamata AJAX verso ${cfg.ajaxUrl}`);

    $.ajax({
      url: cfg.ajaxUrl,
      method: 'POST',
      dataType: 'json',
      data: {
        action: 'ironphantom_check_high_risk',
        security: cfg.nonce
      }
    })
      .done(function (response) {
        log('📨 Risposta AJAX ricevuta:', response);

        if (!response || !response.success) {
          log('❌ Risposta non valida o success=false');
          return;
        }

        const data = response.data || {};
        if (!data.has_alert) {
          log('🟢 Nessun alert rilevato in questo ciclo');
          return;
        }

        const txs = data.transactions || [];
        log(`🚨 Trovate ${txs.length} transazioni potenzialmente critiche`);

        txs.forEach(function (tx) {
          const risk = typeof tx.risk_score === 'number' ? tx.risk_score : null;

          if (risk === null) {
            log('ℹ️ Transazione senza risk_score numerico — ignorata');
            return;
          }

          if (risk < cfg.riskThreshold) {
            log(`ℹ️ Transazione ignorata: rischio ${risk} < soglia ${cfg.riskThreshold}`);
            return;
          }

          // Nessun salvataggio, nessun mute:
          // ogni polling con risk >= soglia prova a mostrare un toast,
          // ma showToast garantisce che ce ne sia solo uno alla volta.
          showToast(tx);
        });
      })
      .fail(function (xhr, status, error) {
        errorCount++;
        log(`❌ Errore AJAX (${status}):`, error);

        if (errorCount > 3 && debug) {
          console.warn(
            '[IronPhantom] ⚠️ Troppi errori consecutivi nelle chiamate AJAX, polling continua ma controlla il server.'
          );
        }
      })
      .always(function () {
        log('✅ Polling completato — prossimo ciclo tra', interval / 1000, 's');
        setTimeout(checkHighRisk, interval);
      });
  }

  // ==============================================
  // STEP 5: Avvio Polling continuo (solo pagine consentite, con delay iniziale)
  // ==============================================
  $(function () {
    // se non siamo in una pagina "giusta", non facciamo partire niente
    if (!isAllowedPage()) {
      log('⏹️ Pagina non inclusa per il toast — polling non avviato');
      return;
    }

    if (pollingStarted) {
      log('⏸️ Polling già avviato — skip init.');
      return;
    }

    pollingStarted = true;
    log(
      `🚀 Avvio polling IronPhantom (ogni ${interval / 1000}s) — primo controllo tra ${
        initialDelay / 1000
      }s`
    );

    //  Delay prima del primo check
    setTimeout(checkHighRisk, initialDelay);
  });
})(jQuery);
