/**
 * IronPhantom – Cerebrus-X Admin Toast
 * Backend decides WHEN, frontend renders ONCE and updates
 */

(function () {
    'use strict';

    if (typeof ironphantom_ajax === 'undefined') {
        console.warn('[Cerebrus-X] ironphantom_ajax undefined');
        return;
    }

    const i18n = (typeof CerebrusXI18n !== 'undefined') ? CerebrusXI18n : {
        monitoring_alert: 'Automated Activity Detected',
        new_user: 'New user',
        orders: 'orders',
        no_behavior: 'Suspicious automated activity has been detected.',
        manual_verify: 'Manual verification recommended',
        upgrade_pro: 'Active mitigation capabilities are available with IronPhantom PRO.',

        flag_ip: 'High-risk IP',
        flag_email: 'Exposed email',
        flag_password: 'Compromised password',
        flag_card: 'Blacklisted card'
    };

    const patternMap = {
        ip_high: i18n.flag_ip,
        email_exposed: i18n.flag_email,
        password_compromised: i18n.flag_password,
        card_blacklisted: i18n.flag_card,
        IP_HIGH_RISK: i18n.flag_ip,
        CREDENTIALS_COMPROMISED: i18n.flag_password,
        CARD_BLACKLISTED: i18n.flag_card,
        EMAIL_EXPOSED: i18n.flag_email
    };

    let lastEventKey = sessionStorage.getItem('cx_last_event') || null;
    let hideTimer = null;
    let showTimer = null;

    function ensureContainer() {
        let c = document.getElementById('ironphantom-toast-container');
        if (!c) {
            c = document.createElement('div');
            c.id = 'ironphantom-toast-container';
            document.body.appendChild(c);
        }
        return c;
    }

    function removeToast(toast) {
        if (!toast) return;
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }

    function bindClose(toast) {
        const btn = toast.querySelector('.cx-close-btn');
        if (!btn) return;

        btn.addEventListener('click', () => {
            clearTimeout(hideTimer);
            clearTimeout(showTimer);
            removeToast(toast);
        });
    }
    function formatMitigationLabel(action) {
        if (!action) return 'None';
        return String(action)
            .replace(/_/g, ' ')
            .replace(/\b\w/g, c => c.toUpperCase());
    }

    function renderToast(d) {
        const container = ensureContainer();

        const eventKey = `${d.user_id || ''}|${d.timestamp}|${d.confidence || d.risk_score || ''}`;
        if (eventKey === lastEventKey) return;

        lastEventKey = eventKey;
        sessionStorage.setItem('cx_last_event', eventKey);

        const randomDelay = Math.floor(Math.random() * 2000) + 2000;

        showTimer = setTimeout(() => {

            let toast = container.querySelector('.ironphantom-cx-toast.cerebrus-monitoring');

            if (!toast) {
                toast = document.createElement('div');
                container.appendChild(toast);
                requestAnimationFrame(() => {
                    toast.classList.add('show');
                });
            }

            // Pro toast
            if (d.mode === 'pro' && d.confidence !== undefined) {

                let variantClass = 'pro';
                let attackTitle = 'Automation detected';
                let attackIcon = '🛡️';

                const action = d.mitigation?.action || 'none';
                const actionLabel = formatMitigationLabel(action);
                const botType = d.bot_type || 'Unknown';
                const confidence = Math.round((d.confidence || 0) * 100);

                if (action === 'heavy_delay') {
                    variantClass = 'pro variant-critical';
                    attackTitle = 'Aggressive Bot Attack';
                    attackIcon = '🔴';
                }
                else if (action === 'js_challenge') {
                    variantClass = 'pro variant-challenge';
                    attackTitle = 'Suspicious Automation';
                    attackIcon = '🟠';
                }
                else if (action === 'light_delay') {
                    variantClass = 'pro variant-mild';
                    attackTitle = 'Automated Behavior Detected';
                    attackIcon = '🟡';
                }

                toast.className = 'ironphantom-cx-toast ' + variantClass;

                toast.innerHTML = `
                    <div class="cx-header">
                        <div class="cx-header-text">
                            <div class="cx-title">CEREBRUS-X</div>
                            <div class="cx-subtitle">${attackTitle}</div>
                        </div>
                        <button class="cx-close-btn" aria-label="Close">×</button>
                    </div>

                    <div class="cx-body">
                        <div>${attackIcon} <b>${botType}</b> (${confidence}%)</div>
                        <div>⚙ Mitigation: ${actionLabel}</div>
                        ${d.mitigation?.delay_ms ? `<div>⏳ Delay applied: ${d.mitigation.delay_ms}ms</div>` : ''}
                        ${d.merchant_intelligence?.detection_reason ? `<div>🔍 ${d.merchant_intelligence.detection_reason}</div>` : ''}
                        ${d.merchant_intelligence?.business_impact ? `<div>💼 Impact: ${d.merchant_intelligence.business_impact}</div>` : ''}
                        <div>🧠 Active defense deployed</div>
                    </div>
                `;
            }

            // FREE Monitoring Alert — IronPhantom final design
            else {
                toast.className =
                    'ironphantom-cx-toast free cerebrus-monitoring cx-ip-final-design';

                // HTML statico. I dati dinamici usano textContent.
                toast.innerHTML = `
                    <div class="cx-header">
                        <div class="cx-monitoring-icon">
                            <svg viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                                <path d="M12 8v5"/>
                                <path d="M12 17h.01"/>
                            </svg>
                        </div>
                        <div class="cx-header-text">
                            <div class="cx-subtitle"></div>
                        </div>
                        <button class="cx-close-btn" type="button"
                                aria-label="Close notification">×</button>
                    </div>

                    <div class="cx-body">
                        <div class="cx-monitoring-message"></div>

                        <div class="cx-monitoring-patterns"></div>

                        <div class="cx-monitoring-pro">
                            <svg viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                            <span class="cx-pro-message"></span>
                        </div>
                    </div>
                `;

                toast.querySelector('.cx-subtitle').textContent =
                    i18n.monitoring_alert;

                toast.querySelector('.cx-monitoring-message').textContent =
                    i18n.no_behavior;

                toast.querySelector('.cx-pro-message').textContent =
                    i18n.upgrade_pro;

                const patterns = toast.querySelector('.cx-monitoring-patterns');

                const botType = String(d.bot_type || '').trim();

                let signals = [];

                if (botType && botType.toLowerCase() !== 'unknown') {
                    signals = [botType];
                } else if (Array.isArray(d.pattern_codes)) {
                    signals = d.pattern_codes;
                } else if (typeof d.pattern_codes === 'string') {
                    signals = d.pattern_codes.split(',');
                } else if (Array.isArray(d.pattern)) {
                    signals = d.pattern;
                } else if (typeof d.pattern === 'string') {
                    signals = d.pattern.split(',');
                }

                signals.slice(0, 3).forEach(raw => {
                    const key = String(raw || '').trim();
                    if (!key) return;

                    const item = document.createElement('div');
                    item.className = 'cx-monitoring-pattern';

                    const dot = document.createElement('span');
                    dot.className = 'cx-pattern-dot';
                    dot.setAttribute('aria-hidden', 'true');

                    const label = document.createElement('strong');
                    label.textContent = patternMap[key] || key;

                    item.append(dot, label);
                    patterns.appendChild(item);
                });
            }

            bindClose(toast);

            hideTimer = setTimeout(() => {
                removeToast(toast);
            }, 9000);

        }, randomDelay);
    }

    function pingBackend() {

        if (!window.location.search.includes('page=ironphantom-dashboard')) {
            return;
        }

        fetch(ironphantom_ajax.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'ironphantom_get_cerebrusx_status',
                nonce: ironphantom_ajax.nonce
            })
        })
        .then(r => r.json())
        .then(resp => {

            if (!resp || !resp.data) return;

            // Normalize the nested WordPress AJAX response.
            const payload = resp.data.data ? resp.data.data : resp.data;

            if (!payload.fire) return;

            // Monitoring Alert is reserved for FREE merchants.
            // PRO merchants use Bot Analysis and dashboard modals.
            // Keep the original toast rendering logic for future use.
            const backendMode = String(payload.mode || '').toLowerCase();
            const dashboardMode = String(
                window.IronPhantomDashboard?.mode || ''
            ).toLowerCase();

            if (backendMode === 'pro' || dashboardMode === 'pro') return;
            if (backendMode !== 'free' && dashboardMode !== 'free') return;

            renderToast(payload);
        })

        .catch(err => {
            console.warn('[Cerebrus-X] ping error', err);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(pingBackend, 3000);
            setInterval(pingBackend, 30000);
        });

    } else {
        setTimeout(pingBackend, 3000);
        setInterval(pingBackend, 30000);
    }

})();
