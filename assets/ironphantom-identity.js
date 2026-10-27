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
    // PRO -> popup informativo prima della richiesta reale
    this.showVerifyInfoModal(btn);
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
