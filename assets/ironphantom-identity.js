// ===================================================
// IRONPHANTOM – Manual Identity Verification (Dashboard)
// ===================================================

class IronPhantomIdentityManager {
  constructor() {
    this.pollTimeoutMs = 600000;
    this.pollIntervalMs = 15000;
    this.boundClickHandler = this.handleClick.bind(this);
  }

  /**
   * Initialize global listeners.
   *
   * @returns {void}
   */
  init() {
    document.addEventListener("click", this.boundClickHandler);
  }

  /**
   * Show the Pro upgrade modal.
   *
   * @returns {void}
   */
  showProModal() {
    const modal = document.getElementById("ip-pro-modal");
    if (!modal) return;

    modal.style.display = "flex";

    const closeBtn = document.getElementById("ip-modal-close");

    if (closeBtn) {
      closeBtn.onclick = () => {
        modal.style.display = "none";
      };
    }

    modal.onclick = (e) => {
      if (e.target === modal) {
        modal.style.display = "none";
      }
    };
  }

  async checkEligibility(btn) {
    const orderId = btn.dataset.orderId;

    if (!orderId) {
      throw new Error("missing_order_id");
    }

    const formData = new URLSearchParams();
    formData.append("action", "ironphantom_identity_eligibility");
    formData.append("nonce", IronPhantomDashboard.nonce);
    formData.append("order_id", orderId);

    const res = await fetch(IronPhantomDashboard.ajaxurl, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded"
      },
      body: formData
    });

    const data = await res.json();
    const finalData = data.data || data;

    if (!res.ok) {
      throw new Error(finalData.reason || "eligibility_check_failed");
    }

    return finalData;
  }

  showPolicyBlockedModal(data) {
    const amount = Number(data.amount);
    const minAmount = Number(data.min_amount);
    const maxAmount = Number(data.max_amount);

    const amountText = Number.isFinite(amount)
      ? `€${amount.toFixed(2)}`
      : "—";

    const rangeText =
      Number.isFinite(minAmount) && Number.isFinite(maxAmount)
        ? `€${minAmount.toFixed(2)} – €${maxAmount.toFixed(2)}`
        : "—";

    const overlay = document.createElement("div");
    overlay.className = "ip-policy-blocked-overlay";

    overlay.innerHTML = `
      <div class="ip-policy-blocked-dialog"
           role="dialog"
           aria-modal="true"
           aria-labelledby="ip-policy-blocked-title">

        <button type="button"
                class="ip-policy-blocked-close"
                aria-label="Close">×</button>

        <div class="ip-policy-blocked-eyebrow">
          IDENTITY VERIFICATION POLICY
        </div>

        <h2 id="ip-policy-blocked-title">
          Verification unavailable for this transaction
        </h2>

        <p class="ip-policy-blocked-intro">
          Verify User cannot be initiated because the Identity Verification Policy
          is currently enabled and this transaction falls outside the configured
          amount range.
        </p>

        <div class="ip-policy-blocked-details">
          <div>
            <span>Transaction amount</span>
            <strong>${amountText}</strong>
          </div>

          <div>
            <span>Configured range</span>
            <strong>${rangeText}</strong>
          </div>
        </div>

        <p class="ip-policy-blocked-note">
          While this policy is enabled, identity verification can only be initiated
          for transactions within the configured range.
        </p>

        <div class="ip-policy-blocked-actions">
          <button type="button"
                  class="ip-policy-blocked-cancel">
            Close
          </button>

          <button type="button"
                  class="ip-policy-blocked-settings">
            Policy Settings
          </button>
        </div>
      </div>
    `;

    const close = () => overlay.remove();

    overlay.querySelector(".ip-policy-blocked-close").onclick = close;
    overlay.querySelector(".ip-policy-blocked-cancel").onclick = close;

    overlay.querySelector(".ip-policy-blocked-settings").onclick = () => {
      if (
        window.IronPhantomIdentityPolicy &&
        typeof window.IronPhantomIdentityPolicy.open === "function"
      ) {
        window.IronPhantomIdentityPolicy.open();

        setTimeout(() => {
          close();
        }, 120);

        return;
      }

      close();
    };

    overlay.addEventListener("click", (e) => {
      if (e.target === overlay) {
        close();
      }
    });

    document.body.appendChild(overlay);
  }


  /**
   * Show information modal before starting identity verification.
   * PRO mode only.
   *
   * @param {HTMLElement} btn
   * @returns {void}
   */
  showVerifyInfoModal(btn) {
    const modal = document.getElementById("ip-verify-user-info-modal");

    // Safety fallback: if modal HTML is missing,
    // preserve the existing PRO verification flow.
    if (!modal) {
      this.requestIdentity(btn);
      return;
    }

    const exitBtn = modal.querySelector(".ip-verify-modal-exit");
    const closeBtn = modal.querySelector(".ip-verify-modal-close");
    const continueBtn = modal.querySelector(".ip-verify-modal-continue");
    const backdrop = modal.querySelector(".ip-verify-modal-backdrop");

    const closeModal = () => {
      modal.classList.remove("is-open");
      modal.setAttribute("aria-hidden", "true");
    };

    modal.classList.add("is-open");
    modal.setAttribute("aria-hidden", "false");

    if (exitBtn) {
      exitBtn.onclick = closeModal;
    }

    if (closeBtn) {
      closeBtn.onclick = closeModal;
    }

    if (backdrop) {
      backdrop.onclick = closeModal;
    }

    if (continueBtn) {
      continueBtn.onclick = async () => {
        closeModal();
        await this.requestIdentity(btn);
      };
    }
  }

  /**
   * Apply the identity verification status to the button UI.
   *
   * Returns:
   * - "final"   => polling can stop
   * - "pending" => polling should continue
   *
   * @param {HTMLElement} button
   * @param {string} status
   * @param {string|null} orderId
   * @returns {string}
   */
  applyIdentityStatus(button, status, orderId = null) {
    const normalizedStatus = String(status || "").toUpperCase();

    switch (normalizedStatus) {
      case "VERIFIED":
        button.innerText = "User Verified";
        button.className = "ip-verify-btn ip-verified-user";
        button.disabled = true;
        return "final";

      case "FAILED":
        button.innerText = "Verification Failed";
        button.className = "ip-verify-btn ip-verified-failed";
        button.disabled = true;
        return "final";

      case "DECLINED":
      case "REJECTED":
        button.innerText = "Verification Declined";
        button.className = "ip-verify-btn ip-verified-failed";
        button.disabled = true;
        return "final";

      case "REQUESTED":
      case "PENDING":
      case "IN_REVIEW":
        button.innerText = "Pending...";
        button.className = "ip-verify-btn ip-is-pending";
        button.disabled = true;
        return "pending";

      default:
        console.warn("[IronPhantom] Unknown identity status:", normalizedStatus, "for order:", orderId);
        button.innerText = "Pending...";
        button.className = "ip-verify-btn ip-is-pending";
        button.disabled = true;
        return "pending";
    }
  }

  /**
   * Poll identity status until a final result is received
   * or until the timeout window expires.
   *
   * @param {string} id
   * @param {HTMLElement} button
   * @returns {number}
   */
  startPolling(id, button) {

    const interval = setInterval(async () => {
      try {
        const formData = new URLSearchParams();
        formData.append("action", "ironphantom_identity_status");
        formData.append("nonce", IronPhantomDashboard.nonce);
        formData.append("order_id", id);

        const res = await fetch(IronPhantomDashboard.ajaxurl, {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: formData
        });

        const data = await res.json();
        const finalData = data.data || data;
        const status = finalData.identity_status;

        if (status) {

          const result = this.applyIdentityStatus(button, status, id);

          if (result === "final") {
            clearInterval(interval);
          }
        }
      } catch (err) {
        console.error("[IronPhantom] Polling error:", err);
      }
    }, this.pollIntervalMs);

    setTimeout(() => clearInterval(interval), this.pollTimeoutMs);

    return interval;
  }

  /**
   * Handle identity verification request for a button.
   *
   * @param {HTMLElement} btn
   * @returns {Promise<void>}
   */
  async requestIdentity(btn) {
    const orderId = btn.dataset.orderId;
    if (!orderId) {
      return;
    }

    btn.disabled = true;
    const originalText = btn.innerText;
    btn.innerText = "Sending verification...";

    try {
      const formData = new URLSearchParams();
      formData.append("action", "ironphantom_identity_request");
      formData.append("nonce", IronPhantomDashboard.nonce);
      formData.append("order_id", orderId);

      const res = await fetch(IronPhantomDashboard.ajaxurl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: formData
      });

      const data = await res.json();
      const finalData = data.data || data;

      // SUCCESS / CONFLICT
      if (res.ok || res.status === 409 || finalData.status === "ok") {
        const currentStatus = finalData.identity_status || "REQUESTED";

        const result = this.applyIdentityStatus(btn, currentStatus, orderId);

        if (result === "pending") {
          this.startPolling(orderId, btn);
        }

        return;
      }

      // LOGICAL ERROR
      if (finalData.reason === "order_not_found") {
        this.showProModal();
        btn.innerText = originalText;
        btn.disabled = false;
        return;
      }

      throw new Error(finalData.reason || "unknown_error");

    } catch (err) {
      console.error("[IronPhantom] Error:", err.message);
      btn.innerText = "Error";
      btn.disabled = false;
      setTimeout(() => {
        btn.innerText = originalText;
      }, 4000);
    }
  }

  /**
   * Global click delegation for identity buttons.
   *
   * @param {MouseEvent} e
   * @returns {Promise<void>}
   */
  async handleClick(e) {
    const splitToggle = e.target.closest(".ip-verify-split-toggle");

    if (splitToggle) {
      e.preventDefault();
      e.stopPropagation();

      const wrapper = splitToggle.closest(".ip-verify-split");
      const menu = wrapper?.querySelector(".ip-verify-dropdown-menu");
      if (!menu) return;

      const wasOpen = Boolean(wrapper._ipFloatingMenu?.isConnected);

      document.querySelectorAll(".ip-verify-floating-menu").forEach(item => {
        item._ipClose?.();
      });
      document.querySelectorAll(".ip-verify-dropdown-menu").forEach(item => {
        item.hidden = true;
      });
      document.querySelectorAll(".ip-verify-split-toggle").forEach(toggle => {
        toggle.setAttribute("aria-expanded", "false");
      });

      if (wasOpen) return;

      const rect = splitToggle.getBoundingClientRect();
      const gap = 7;
      const available = Math.max(0, rect.top - gap - 8);
      const width = Math.min(268, window.innerWidth - 16);
      const left = Math.max(8, Math.min(
        rect.right - width, window.innerWidth - width - 8
      ));

      const floating = menu.cloneNode(true);
      floating.removeAttribute("id");
      floating.className = "ip-verify-floating-menu";
      floating.hidden = false;
      floating.style.cssText = `
        position:fixed !important;
        top:auto !important;
        bottom:${window.innerHeight - rect.top + gap}px !important;
        left:${left}px !important;
        right:auto !important;
        width:${width}px !important;
        min-width:0 !important;
        max-height:${available}px !important;
        overflow-y:auto !important;
        box-sizing:border-box !important;
        display:block !important;
        padding:6px;
        background:#181317;
        border:1px solid #75404d;
        border-radius:10px;
        box-shadow:0 12px 32px rgba(0,0,0,.45);
        z-index:2147483647 !important;
      `;

      const sourceButtons = menu.querySelectorAll("button");
      floating.querySelectorAll("button").forEach((button, index) => {
        const choices = [
          ["◈", "Verify this user", "Send a verification request for this order"],
          ["⚙", "Verification policy", "Set automatic verification thresholds"]
        ];
        const [icon, title, description] = choices[index];

        button.textContent = "";
        const iconEl = document.createElement("span");
        iconEl.textContent = icon;
        iconEl.style.cssText = "font-size:17px;color:#77c9ff;line-height:1;";

        const copy = document.createElement("span");
        const heading = document.createElement("span");
        heading.textContent = title;
        heading.style.cssText = "display:block;font-weight:650;color:#fff;";

        const detail = document.createElement("span");
        detail.textContent = description;
        detail.style.cssText =
          "display:block;margin-top:3px;font-size:11px;line-height:1.35;color:#b9aeb6;";

        copy.append(heading, detail);
        button.append(iconEl, copy);
        button.style.cssText = `
          display:grid !important;
          grid-template-columns:20px minmax(0,1fr) !important;
          gap:11px !important;
          align-items:start !important;
          width:100% !important;
          min-width:0 !important;
          height:auto !important;
          margin:0 !important;
          padding:11px 12px !important;
          box-sizing:border-box !important;
          background:transparent;
          color:#fff !important;
          border:0 !important;
          border-radius:7px !important;
          text-align:left !important;
          white-space:normal !important;
          font:500 13px/1.35 system-ui,sans-serif !important;
          cursor:pointer;
        `;
        button.addEventListener("mouseenter", () => {
          button.style.background = "rgba(96, 153, 222, .15)";
        });
        button.addEventListener("mouseleave", () => {
          button.style.background = "transparent";
        });
        button.addEventListener("click", event => {
          event.preventDefault();
          event.stopImmediatePropagation();
          close();
          sourceButtons[index]?.click();
        });
      });

      let closed = false;
      const close = () => {
        if (closed) return;
        closed = true;
        floating.remove();
        wrapper._ipFloatingMenu = null;
        splitToggle.setAttribute("aria-expanded", "false");
        document.removeEventListener("click", outside, true);
        document.removeEventListener("keydown", escape);
        window.removeEventListener("scroll", scroll, true);
        window.removeEventListener("resize", close);
        observer.disconnect();
      };
      const outside = event => {
        if (!floating.contains(event.target) &&
            !wrapper.contains(event.target)) close();
      };
      const escape = event => {
        if (event.key === "Escape") {
          close();
          splitToggle.focus();
        }
      };
      const scroll = event => {
        if (!(event.target instanceof Node) ||
            !floating.contains(event.target)) close();
      };
      const observer = new MutationObserver(() => {
        if (!splitToggle.isConnected) close();
      });

      floating._ipClose = close;
      wrapper._ipFloatingMenu = floating;
      document.body.appendChild(floating);
      splitToggle.setAttribute("aria-expanded", "true");

      document.addEventListener("click", outside, true);
      document.addEventListener("keydown", escape);
      window.addEventListener("scroll", scroll, true);
      window.addEventListener("resize", close);
      observer.observe(document.body, {childList:true, subtree:true});
      return;
    }

    const verifyNow = e.target.closest(".ip-verify-now");

    if (verifyNow) {
      e.preventDefault();
      e.stopPropagation();

      const wrapper = verifyNow.closest(".ip-verify-split");
      const menu = verifyNow.closest(".ip-verify-dropdown-menu");
      const toggle = wrapper
        ? wrapper.querySelector(".ip-verify-split-toggle")
        : null;
      const verifyBtn = wrapper
        ? wrapper.querySelector(".ip-verify-btn")
        : null;

      if (menu) {
        menu.hidden = true;
      }

      if (toggle) {
        toggle.setAttribute("aria-expanded", "false");
      }

      if (verifyBtn) {
        verifyBtn.click();
      }

      return;
    }

    const policyConfig = e.target.closest(".ip-policy-menu-config");

    if (policyConfig) {
      e.preventDefault();
      e.stopPropagation();

      const menu = policyConfig.closest(".ip-verify-dropdown-menu");

      if (menu) {
        menu.hidden = true;
      }

      if (
        window.IronPhantomIdentityPolicy &&
        typeof window.IronPhantomIdentityPolicy.open === "function"
      ) {
        window.IronPhantomIdentityPolicy.open();
      }

      return;
    }

    const policyGear = e.target.closest(".ip-identity-policy-gear");

    if (policyGear) {
      e.preventDefault();
      e.stopPropagation();

      if (
        window.IronPhantomIdentityPolicy &&
        typeof window.IronPhantomIdentityPolicy.open === "function"
      ) {
        window.IronPhantomIdentityPolicy.open();
      }

      return;
    }

    const btn = e.target.closest(".ip-verify-btn");
    if (!btn || btn.disabled) return;

    const mode = String(
      (window.IronPhantomDashboard && IronPhantomDashboard.mode) || "free"
    ).toLowerCase();

    // FREE -> solo modal / landing, nessuna richiesta identity
    if (mode !== "pro") {
      this.showProModal();
      return;
    }
    // PRO -> check server-side Identity Verification Policy first
    try {
      const eligibility = await this.checkEligibility(btn);

      if (
        eligibility.policy_enabled === true &&
        eligibility.eligible === false
      ) {
        this.showPolicyBlockedModal(eligibility);
        return;
      }

      this.showVerifyInfoModal(btn);

    } catch (err) {
      console.error("IronPhantom identity eligibility error:", err);
      alert("Unable to verify the Identity Verification Policy. Please try again.");
    }
  }
}

// ===================================================
// BOOTSTRAP
// ===================================================

const IronPhantomIdentity = new IronPhantomIdentityManager();
IronPhantomIdentity.init();

// ===================================================
// BACKWARD COMPATIBILITY FOR DASHBOARD RENDERER
// ===================================================

function startPolling(id, button) {
  return IronPhantomIdentity.startPolling(id, button);
}


// ===================================================
// IRONPHANTOM – Identity Verification Policy UI
// Temporary UI preview controller
// ===================================================

window.IronPhantomIdentityPolicy = {

  open() {
    const modal = document.getElementById("ip-identity-policy-modal");
    if (!modal) {
      console.warn("IronPhantom: Identity Policy modal not found.");
      return;
    }

    modal.classList.add("is-open");
    modal.setAttribute("aria-hidden", "false");
  },

  close() {
    const modal = document.getElementById("ip-identity-policy-modal");
    if (!modal) return;

    modal.classList.remove("is-open");
    modal.setAttribute("aria-hidden", "true");
  }

};


document.addEventListener("DOMContentLoaded", () => {

  const modal = document.getElementById("ip-identity-policy-modal");
  if (!modal) return;

  const policyBtn = document.getElementById("ip-identity-policy-btn");

  if (policyBtn) {
    policyBtn.addEventListener("click", () => {
      window.IronPhantomIdentityPolicy.open();
    });
  }


  const closeBtn = modal.querySelector(".ip-policy-close");
  const cancelBtn = modal.querySelector(".ip-policy-cancel");
  const backdrop = modal.querySelector(".ip-policy-backdrop");

  if (closeBtn) {
    closeBtn.addEventListener("click", () => {
      window.IronPhantomIdentityPolicy.close();
    });
  }

  if (cancelBtn) {
    cancelBtn.addEventListener("click", () => {
      window.IronPhantomIdentityPolicy.close();
    });
  }

  if (backdrop) {
    backdrop.addEventListener("click", () => {
      window.IronPhantomIdentityPolicy.close();
    });
  }

});

document.addEventListener("DOMContentLoaded", () => {
  const footerClose = document.getElementById("ip-modal-close-footer");
  const proModal = document.getElementById("ip-pro-modal");

  if (footerClose && proModal) {
    footerClose.addEventListener("click", () => {
      proModal.style.display = "none";
      proModal.classList.remove("is-active");
      proModal.setAttribute("aria-hidden", "true");
    });
  }
});


/* =========================================================
   IDENTITY POLICY — PERSISTENCE
   ========================================================= */

document.addEventListener("DOMContentLoaded", () => {
  const modal = document.getElementById("ip-identity-policy-modal");

  if (!modal) return;

  const enabledInput = document.getElementById("ip-policy-enabled");
  const minInput = document.getElementById("ip-policy-min-amount");
  const maxInput = document.getElementById("ip-policy-max-amount");
  const saveBtn = modal.querySelector(".ip-policy-save");
  const summary = document.getElementById("ip-policy-summary-text");

  const ajaxUrl =
    (window.IronPhantomDashboard && IronPhantomDashboard.ajaxUrl) ||
    window.ajaxurl;

  const nonce =
    (window.IronPhantomDashboard && IronPhantomDashboard.nonce) || "";

  function updateSummary() {
    if (!summary || !minInput || !maxInput || !enabledInput) return;

    const min = Number(minInput.value || 0);
    const max = Number(maxInput.value || 0);

    if (!enabledInput.checked) {
      summary.innerHTML =
        "Identity Verification Policy is currently <strong>disabled</strong>.";
      return;
    }

    summary.innerHTML =
      `Verify User is available for transactions between ` +
      `<strong>€${min.toLocaleString()}</strong> and ` +
      `<strong>€${max.toLocaleString()}</strong>.`;
  }

  async function loadPolicy() {
    if (!ajaxUrl || !nonce) {
      console.warn("[IronPhantom] Identity policy AJAX configuration missing.");
      return;
    }

    const formData = new FormData();
    formData.append("action", "ironphantom_identity_policy_get");
    formData.append("nonce", nonce);

    try {
      const response = await fetch(ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        body: formData
      });

      const result = await response.json();

      if (!result.success || !result.data) {
        console.warn("[IronPhantom] Unable to load identity policy.", result);
        return;
      }

      enabledInput.checked = Boolean(result.data.enabled);
      minInput.value = result.data.min_amount;
      maxInput.value = result.data.max_amount;

      updateSummary();

    } catch (error) {
      console.error("[IronPhantom] Identity policy load failed:", error);
    }
  }

  async function savePolicy() {
    if (!ajaxUrl || !nonce) {
      console.warn("[IronPhantom] Identity policy AJAX configuration missing.");
      return;
    }

    const min = Number(minInput.value);
    const max = Number(maxInput.value);

    if (!Number.isFinite(min) || !Number.isFinite(max)) {
      alert("Please enter valid transaction amounts.");
      return;
    }

    if (min < 0 || max <= min) {
      alert("Maximum Amount must be greater than Minimum Amount.");
      return;
    }

    const originalText = saveBtn.textContent;

    saveBtn.disabled = true;
    saveBtn.textContent = "Saving...";

    const formData = new FormData();

    formData.append("action", "ironphantom_identity_policy_save");
    formData.append("nonce", nonce);
    formData.append("enabled", enabledInput.checked ? "1" : "0");
    formData.append("min_amount", String(min));
    formData.append("max_amount", String(max));

    try {
      const response = await fetch(ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        body: formData
      });

      const result = await response.json();

      if (!result.success) {
        throw new Error(
          result?.data?.reason || "Unable to save identity policy."
        );
      }

      updateSummary();

      saveBtn.textContent = "Saved";

      setTimeout(() => {
        saveBtn.textContent = originalText;
        saveBtn.disabled = false;

        if (
          window.IronPhantomIdentityPolicy &&
          typeof window.IronPhantomIdentityPolicy.close === "function"
        ) {
          window.IronPhantomIdentityPolicy.close();
        }
      }, 700);

    } catch (error) {
      console.error("[IronPhantom] Identity policy save failed:", error);

      alert("Unable to save Identity Verification Policy.");

      saveBtn.textContent = originalText;
      saveBtn.disabled = false;
    }
  }

  enabledInput.addEventListener("change", updateSummary);
  minInput.addEventListener("input", updateSummary);
  maxInput.addEventListener("input", updateSummary);

  if (saveBtn) {
    saveBtn.addEventListener("click", savePolicy);
  }

  const originalOpen = window.IronPhantomIdentityPolicy.open;

  window.IronPhantomIdentityPolicy.open = async function () {
    originalOpen.call(window.IronPhantomIdentityPolicy);
    await loadPolicy();
  };
});

