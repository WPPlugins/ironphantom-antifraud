/**
 * =========================================================
 * IronPhantom Behavioral Sensor
 * =========================================================
 *
 * @version 1.1.0-beta
 * @status ALPHA / EVOLVING
 *
 * Overview:
 * This client-side module is responsible for collecting
 * lightweight behavioral and environmental telemetry from
 * storefront sessions and forwarding that telemetry to the
 * backend for server-side analysis.
 *
 * Architectural role:
 * - Collect non-authoritative interaction signals
 * - Capture contextual browser and device hints
 * - Forward telemetry to the backend in a consistent format
 * - Avoid client-side security decisions
 *
 * Important design note:
 * This module is intentionally limited in responsibility.
 * Detection, scoring, classification, and mitigation logic
 * must remain server-side and should never rely on client-side
 * trust assumptions.
 *
 * Evolution note:
 * This sensor is part of an evolving defensive architecture.
 * The current implementation focuses on baseline telemetry
 * acquisition, payload consistency, and maintainability,
 * while higher-confidence decisioning is delegated to the
 * backend analysis engines.
 *
 * Engineering goals:
 * - Lightweight execution on public pages
 * - Minimal global scope exposure
 * - Graceful duplicate-load protection
 * - Best-effort telemetry delivery
 * - Clear structure for iterative hardening
 *
 * =========================================================
 */

(function () {
    "use strict";

    /**
     * Prevent duplicate initialization in case the script is
     * enqueued more than once by the host application or theme.
     */
    if (window.IronPhantomActive) {
        return;
    }

    window.IronPhantomActive = true;

    class IronPhantomBehavioralSensor {
        constructor() {
            /**
             * Runtime configuration for local buffering, throttling,
             * cleanup cadence, and outbound request control.
             *
             * Note:
             * These values tune client-side collection behavior only.
             * They are not authoritative anti-fraud thresholds.
             */
            this.CONFIG = {
                MAX_MOUSE_POINTS: 200,
                THROTTLE_MS: 50,
                CLEANUP_INTERVAL: 60000,
                MOVEMENT_TTL: 30000,
                INITIAL_TIMER_DELAY_MS: 3000,
                REQUEST_TIMEOUT_MS: 15000
            };

            /**
             * Localized parameters injected by the host platform.
             * A defensive fallback is maintained for environments
             * where localization may be missing or delayed.
             */
            this.params = (
                typeof window.ip_sensor_params === "object" &&
                window.ip_sensor_params !== null
            ) ? window.ip_sensor_params : {};

            /**
             * Endpoint and transport configuration.
             */
            this.apiEndpoint = this.params.ajax_url || this.params.api_endpoint || "/wp-admin/admin-ajax.php";
            this.debug = this.params.debug === "true" || this.params.debug === true;
            this.ajaxAction = this.params.ajax_action || "ironphantom_behavioral_signal";
            this.nonce = this.params.nonce || "";

            /**
             * Session-local telemetry buffers.
             */
            this.mouseData = [];
            this.startTime = Date.now();
            this.scrollEvents = 0;
            this.lastClickTime = 0;
            this.clickIntervals = [];
            this.sentEvents = {};

            /**
             * Internal timers used for throttling and housekeeping.
             */
            this.throttleTimer = null;
            this.cleanupTimer = null;
            this.initialTimerCheck = null;

            this.bindEvents();
            this.startCleanupTask();
            this.startInitialTimerCheck();
            this.startHeadlessCheck();
            this.bindPageLoadReport();
        }

        /**
         * Conditional debug logger.
         *
         * Debug output is intentionally gated to avoid noisy console
         * traces in production unless explicitly enabled.
         *
         * @param {string} message
         * @param {*} [data]
         * @returns {void}
         */
        _logDebug(message, data) {
            if (!this.debug || typeof console === "undefined") return;
            if (data !== undefined) {
                console.debug(`[IronPhantom] ${message}`, data);
            } else {
                console.debug(`[IronPhantom] ${message}`);
            }
        }

        /**
         * Marks an event as already emitted in the current session
         * flow to avoid unnecessary duplicate transmissions.
         *
         * @param {string} eventType
         * @returns {void}
         */
        markEventSent(eventType) {
            this.sentEvents[eventType] = true;
        }

        /**
         * Clears the sent marker for an event when a request fails,
         * allowing best-effort retry behavior on future triggers.
         *
         * @param {string} eventType
         * @returns {void}
         */
        unmarkEventSent(eventType) {
            delete this.sentEvents[eventType];
        }

        /**
         * Checks whether a given event has already been emitted.
         *
         * @param {string} eventType
         * @returns {boolean}
         */
        hasEventBeenSent(eventType) {
            return this.sentEvents[eventType] === true;
        }

        /**
         * Sends a one-time page load telemetry event once the DOM
         * is considered ready enough for initial reporting.
         *
         * @returns {void}
         */
        bindPageLoadReport() {
            const sendPageLoad = () => {
                try {
                    this.reportToKraken("page_load");
                } catch (e) {
                    this._logDebug("page_load report failed", e);
                }
            };

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", sendPageLoad, { once: true });
            } else {
                sendPageLoad();
            }
        }

        /**
         * Binds passive listeners for interaction telemetry.
         *
         * Collected signals are intentionally lightweight and are
         * treated as untrusted hints. Interpretation is delegated
         * to the backend.
         *
         * @returns {void}
         */
        bindEvents() {
            window.addEventListener("scroll", () => {
                this.scrollEvents++;
            }, { passive: true });

            document.addEventListener("mousemove", (e) => {
                if (this.throttleTimer) return;

                const x = e.clientX;
                const y = e.clientY;

                this.throttleTimer = setTimeout(() => {
                    if (this.mouseData.length >= this.CONFIG.MAX_MOUSE_POINTS) {
                        this.mouseData = this.mouseData.slice(-(this.CONFIG.MAX_MOUSE_POINTS - 1));
                    }

                    this.mouseData.push({
                        x: x,
                        y: y,
                        t: Date.now() - this.startTime
                    });

                    this.throttleTimer = null;
                }, this.CONFIG.THROTTLE_MS);
            }, { passive: true });

            const recordClick = () => {
                const now = Date.now();

                /**
                 * Preserve only reasonably recent click intervals to
                 * avoid unbounded growth and to keep payload size stable.
                 */
                if (this.lastClickTime > 0) {
                    const interval = (now - this.lastClickTime) / 1000;
                    if (interval < 10) {
                        this.clickIntervals.push(interval);
                        if (this.clickIntervals.length > 20) {
                            this.clickIntervals = this.clickIntervals.slice(-20);
                        }
                    }
                }

                this.lastClickTime = now;
                this.reportToKraken("interaction");
            };

            document.addEventListener("click", recordClick, { passive: true });
            document.addEventListener("touchstart", recordClick, { passive: true });

            /**
             * Best-effort final telemetry flush on page exit.
             * sendBeacon is preferred here because it is more suitable
             * for unload-time delivery than a regular fetch.
             */
            window.addEventListener("beforeunload", () => {
                if (this.hasEventBeenSent("exit_check")) return;

                try {
                    const payload = this.buildPayload("exit_check");
                    const body = this.buildBeaconBody(payload);

                    navigator.sendBeacon(this.apiEndpoint, body);
                    this.markEventSent("exit_check");
                } catch (e) {
                    this._logDebug("beforeunload beacon failed", e);
                }
            });
        }

        /**
         * Periodically removes stale movement points to keep the
         * local movement buffer bounded over longer sessions.
         *
         * @returns {void}
         */
        startCleanupTask() {
            this.cleanupTimer = setInterval(() => {
                const cutoff = Date.now() - this.CONFIG.MOVEMENT_TTL;
                this.mouseData = this.mouseData.filter((d) => {
                    return (this.startTime + d.t) > cutoff;
                });
            }, this.CONFIG.CLEANUP_INTERVAL);
        }

        /**
         * Emits a delayed timing snapshot shortly after page start.
         *
         * This is useful for server-side correlation and early session
         * baselining without introducing client-side decision logic.
         *
         * @returns {void}
         */
        startInitialTimerCheck() {
            this.initialTimerCheck = setTimeout(() => {
                try {
                    this.reportToKraken("timer_check");
                } catch (e) {
                    this._logDebug("timer_check report failed", e);
                }
            }, this.CONFIG.INITIAL_TIMER_DELAY_MS);
        }

        /**
         * Legacy method name intentionally preserved for compatibility.
         *
         * The client no longer performs headless classification or
         * triggers dedicated headless events. Environment hints are
         * collected and delegated to backend analysis instead.
         *
         * @returns {void}
         */
        startHeadlessCheck() {
            this._logDebug("headless check delegated to backend", {
                webdriver: navigator.webdriver || false,
                plugins: (navigator.plugins && typeof navigator.plugins.length === "number")
                    ? navigator.plugins.length
                    : 0,
                platform: navigator.platform || "unknown",
                maxTouchPoints: navigator.maxTouchPoints || 0
            });
        }

        /**
         * Builds a lightweight browser fingerprint used for backend
         * correlation. This value is not treated as authoritative
         * identity and should only be used as a supporting signal.
         *
         * @returns {string}
         */
        buildFingerprint() {
            try {
                const canvas = document.createElement("canvas");
                const gl = canvas.getContext("webgl") || canvas.getContext("experimental-webgl");
                let renderer = "unknown";

                if (gl) {
                    const debugInfo = gl.getExtension("WEBGL_debug_renderer_info");
                    renderer = debugInfo
                        ? gl.getParameter(debugInfo.UNMASKED_RENDERER_WEBGL)
                        : gl.getParameter(gl.RENDERER);
                }

                const raw = [
                    navigator.userAgent,
                    navigator.language,
                    screen.colorDepth,
                    renderer,
                    new Date().getTimezoneOffset(),
                    `${screen.width}x${screen.height}`,
                    navigator.hardwareConcurrency || "unknown",
                    navigator.deviceMemory || "unknown",
                    navigator.maxTouchPoints || 0,
                    navigator.platform || "unknown"
                ].join("|");

                return this.toBase64(raw);
            } catch (e) {
                this._logDebug("fingerprint generation fallback used", e);
                return "fallback_fingerprint";
            }
        }

        /**
         * Encodes a string to Base64 with UTF-8 safety handling.
         *
         * @param {string} str
         * @returns {string}
         */
        toBase64(str) {
            try {
                return btoa(
                    encodeURIComponent(str).replace(/%([0-9A-F]{2})/g, (match, p1) => {
                        return String.fromCharCode(parseInt(p1, 16));
                    })
                );
            } catch (e) {
                this._logDebug("base64 encoding fallback used", e);
                return btoa(unescape(encodeURIComponent(str)));
            }
        }

        /**
         * Constructs the outbound telemetry payload.
         *
         * The payload intentionally contains raw or near-raw hints.
         * Server-side engines remain responsible for normalization,
         * interpretation, scoring, and mitigation decisions.
         *
         * @param {string} eventType
         * @returns {Object}
         */
        buildPayload(eventType) {
            const elapsed = Date.now() - this.startTime;

            const pluginCount = (
                navigator.plugins &&
                typeof navigator.plugins.length === "number"
            ) ? navigator.plugins.length : 0;

            const languageCount = (
                navigator.languages &&
                typeof navigator.languages.length === "number"
            ) ? navigator.languages.length : 0;

            const connectionType = (
                navigator.connection &&
                navigator.connection.effectiveType
            ) ? navigator.connection.effectiveType : "unknown";

            return {
                event: eventType,
                fingerprint: this.buildFingerprint(),
                raw_data: {
                    mouse_points: this.mouseData.slice(-50),
                    scroll_count: this.scrollEvents,
                    click_intervals: this.clickIntervals.slice(-20),
                    time_on_page: elapsed
                },
                bot_hints: {
                    webdriver: navigator.webdriver || false,
                    plugins: pluginCount,
                    hardware: navigator.hardwareConcurrency || "unknown",
                    languages: languageCount,
                    connection_type: connectionType,
                    user_agent: navigator.userAgent || "",
                    platform: navigator.platform || "unknown",
                    max_touch_points: navigator.maxTouchPoints || 0,
                    device_memory: navigator.deviceMemory || "unknown"
                },
                metrics: {
                    time_on_page: elapsed,
                    url: window.location.href,
                    viewport: `${window.innerWidth}x${window.innerHeight}`
                }
            };
        }

        /**
         * Converts a payload into FormData for standard AJAX delivery.
         *
         * @param {Object} payload
         * @returns {FormData}
         */
        buildAjaxFormData(payload) {
            const formData = new FormData();
            formData.append("action", this.ajaxAction);
            formData.append("nonce", this.nonce);
            formData.append("event", payload.event || "unknown");
            formData.append("fingerprint", payload.fingerprint || "");
            formData.append("raw_data", JSON.stringify(payload.raw_data || {}));
            formData.append("bot_hints", JSON.stringify(payload.bot_hints || {}));
            formData.append("metrics", JSON.stringify(payload.metrics || {}));
            return formData;
        }

        /**
         * Converts a payload into URLSearchParams for beacon-based
         * delivery during unload scenarios.
         *
         * @param {Object} payload
         * @returns {URLSearchParams}
         */
        buildBeaconBody(payload) {
            const params = new URLSearchParams();
            params.append("action", this.ajaxAction);
            params.append("nonce", this.nonce);
            params.append("event", payload.event || "unknown");
            params.append("fingerprint", payload.fingerprint || "");
            params.append("raw_data", JSON.stringify(payload.raw_data || {}));
            params.append("bot_hints", JSON.stringify(payload.bot_hints || {}));
            params.append("metrics", JSON.stringify(payload.metrics || {}));
            return params;
        }

        /**
         * Sends a telemetry event to the backend using fetch.
         *
         * Duplicate event emission is avoided within the current
         * session flow unless a prior attempt failed, in which case
         * the event may be retried later.
         *
         * @param {string} eventType
         * @returns {Promise<Object|null>}
         */
        async reportToKraken(eventType) {
            if (this.hasEventBeenSent(eventType)) {
                return;
            }

            this.markEventSent(eventType);

            const payload = this.buildPayload(eventType);
            this._logDebug("reporting event", { eventType, payload });

            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => {
                    controller.abort();
                }, this.CONFIG.REQUEST_TIMEOUT_MS);

                const formData = this.buildAjaxFormData(payload);

                const response = await fetch(this.apiEndpoint, {
                    method: "POST",
                    body: formData,
                    signal: controller.signal,
                    credentials: "same-origin"
                });

                clearTimeout(timeoutId);

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const result = await response.json();

                this._logDebug("report success", {
                    eventType,
                    risk_score: result.risk_score,
                    is_bot: result.is_bot,
                    action: result.action
                });

                return result;

            } catch (err) {
                this._logDebug("report failed", {
                    eventType,
                    error: err.message
                });

                this.unmarkEventSent(eventType);
                return null;
            }
        }

        /**
         * Backward-compatible wrapper maintained for existing callers.
         *
         * @param {string} eventType
         * @returns {Promise<Object|null>}
         */
        async sendToKraken(eventType) {
            return this.reportToKraken(eventType);
        }

        /**
         * Clears active timers and releases runtime resources.
         *
         * @returns {void}
         */
        destroy() {
            this._logDebug("destroying sensor instance");

            if (this.throttleTimer) clearTimeout(this.throttleTimer);
            if (this.cleanupTimer) clearInterval(this.cleanupTimer);
            if (this.initialTimerCheck) clearTimeout(this.initialTimerCheck);
        }
    }

    new IronPhantomBehavioralSensor();
})();
