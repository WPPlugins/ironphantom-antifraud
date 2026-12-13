(function () {
    'use strict';

    if (
        typeof ip_checkout_attempt_params === 'undefined' ||
        !ip_checkout_attempt_params.ajax_url ||
        !ip_checkout_attempt_params.nonce
    ) {
        return;
    }

    let lastAttemptAt = 0;
    const DEDUP_MS = 800;

    function sendAttempt() {
        const now = Date.now();

        // Prevent click + submit from producing two records.
        if (now - lastAttemptAt < DEDUP_MS) {
            return;
        }

        lastAttemptAt = now;

        const body = new URLSearchParams();
        body.set('action', 'ironphantom_checkout_attempt');
        body.set('nonce', ip_checkout_attempt_params.nonce);

        if (
            ip_checkout_attempt_params.amount !== null &&
            ip_checkout_attempt_params.amount !== undefined &&
            ip_checkout_attempt_params.amount !== ''
        ) {
            body.set('amount', String(ip_checkout_attempt_params.amount));
        }

        fetch(ip_checkout_attempt_params.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: body.toString(),
            keepalive: true
        }).catch(function () {
            // Telemetry must never interfere with checkout.
        });
    }

    // Classic WooCommerce checkout.
    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (
            form &&
            form.matches &&
            form.matches('form.checkout')
        ) {
            sendAttempt();
        }
    }, true);

    // Classic + WooCommerce Blocks.
    document.addEventListener('click', function (event) {
        const target = event.target;

        if (!target || typeof target.closest !== 'function') {
            return;
        }

        const button = target.closest(
            '#place_order, .wc-block-components-checkout-place-order-button'
        );

        if (button) {
            sendAttempt();
        }
    }, true);
})();
