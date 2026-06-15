jQuery(document).ready(function ($) {

  const $loader   = $("#ironphantom_loader_overlay");
  const $apiField = $("#ironphantom_on_activation_api_key_val");
  const $btnGen   = $("#ironphantom_auto_activate_btn");
  const $toggle   = $("#ironphantom_on_activation_auto_update");
  const $badge    = $("#ip_status_badge");

  const $msgBox   = $("#ironphantom_activation_message");
  const $msgTitle = $("#ironphantom_activation_message_title");
  const $msgBody  = $("#ironphantom_activation_message_body");

  const $manualKeyBtn     = $("#ironphantom_have_key_btn");
  const $manualKeySection = $("#ironphantom_manual_key_section");
  const $verifyManualBtn  = $("#ironphantom_verify_manual_key_btn");

  /*
   * Prefer the AJAX URL localized by WordPress.
   */
  const ipAjaxUrl =
    (typeof ironphantomnonce !== "undefined" && ironphantomnonce.ajaxurl)
      ? ironphantomnonce.ajaxurl
      : (typeof ajaxurl !== "undefined" ? ajaxurl : "");

  /* ================================
   * IRONPHANTOM MESSAGE UI
   * ================================ */

  function showIronPhantomMessage(type, title, body) {
    if (!$msgBox.length || !$msgTitle.length || !$msgBody.length) {
      return;
    }

    $msgBox
      .removeClass("is-success is-error is-warning is-info")
      .addClass("is-" + type)
      .stop(true, true)
      .fadeIn(160);

    $msgTitle.text(title);
    $msgBody.text(body);
  }

  function hideIronPhantomMessage() {
    if (!$msgBox.length) return;

    $msgBox
      .removeClass("is-success is-error is-warning is-info")
      .hide();

    $msgTitle.text("");
    $msgBody.text("");
  }

  /* ================================
   * SAFE / ARMED BADGE (UI ONLY)
   * ================================ */

  function updateArmedBadge() {
    if (!$badge.length || !$toggle.length) return;

    const on = $toggle.is(":checked");

    if (on) {
      $badge.text("ACTIVE").css({
        background: "rgba(76,169,121,.20)",
        border: "1px solid rgba(76,169,121,.45)",
        color: "#ffffff"
      });
    } else {
      $badge.text("INACTIVE").css({
        background: "rgba(180,47,67,.24)",
        border: "1px solid rgba(180,47,67,.55)",
        color: "#ffffff"
      });
    }
  }

  updateArmedBadge();

  $toggle.on("change", function () {
    updateArmedBadge();

    if ($toggle.is(":checked")) {
      showIronPhantomMessage(
        "info",
        "Protection Armed",
        "IronPhantom is ready to generate an API key for this domain."
      );
    } else {
      showIronPhantomMessage(
        "warning",
        "Protection Disabled",
        "Enable protection before generating your IronPhantom API key."
      );
    }
  });

  $loader.hide();

  function setBusy(isBusy) {
    $btnGen.data("busy", isBusy);
    $btnGen.prop("disabled", isBusy);

    if (isBusy) {
      $btnGen.addClass("disabled");
    } else {
      $btnGen.removeClass("disabled");
    }
  }

  function setManualBusy(isBusy) {
    $verifyManualBtn.data("busy", isBusy);
    $verifyManualBtn.prop("disabled", isBusy);

    if (isBusy) {
      $verifyManualBtn.addClass("disabled").text("Verifying...");
    } else {
      $verifyManualBtn.removeClass("disabled").text("Activate protection");
    }
  }

  function tryParseJson(text) {
    try {
      return JSON.parse(text);
    } catch (_) {
      return null;
    }
  }

  // CLICK — SHOW MANUAL API KEY FIELD
  $manualKeyBtn.on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    hideIronPhantomMessage();

    $manualKeySection.slideDown(180, function () {
      if ($apiField.length) {
        $apiField.trigger("focus");
      }
    });

    showIronPhantomMessage(
      "info",
      "Manual API Key",
      "Paste your existing IronPhantom API key and click Activate protection."
    );
  });

  // CLICK — VERIFY EXISTING MANUAL API KEY
  $verifyManualBtn.on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    hideIronPhantomMessage();

    if ($verifyManualBtn.data("busy")) {
      showIronPhantomMessage(
        "warning",
        "Verification Already Running",
        "IronPhantom is already verifying your API key."
      );
      return;
    }

    const apiKey = ($apiField.val() || "").trim();

    if (!apiKey) {
      showIronPhantomMessage(
        "warning",
        "API Key Required",
        "Please paste your existing IronPhantom API key before continuing."
      );
      return;
    }

    if (apiKey.length < 8) {
      showIronPhantomMessage(
        "warning",
        "Invalid API Key",
        "The API key format looks too short. Please check it and try again."
      );
      return;
    }

    if (
      !ipAjaxUrl ||
      typeof ironphantomnonce === "undefined" ||
      !ironphantomnonce.manual_api_key_nonce
    ) {
      showIronPhantomMessage(
        "error",
        "WordPress AJAX Not Available",
        "IronPhantom could not find the WordPress AJAX URL or manual API key nonce."
      );
      return;
    }

    $loader.css("display", "flex");
    setManualBusy(true);

    $.post(
      ipAjaxUrl,
      {
        action: "ironphantom_verify_manual_api_key",
        nonce: ironphantomnonce.manual_api_key_nonce,
        api_key: apiKey
      },
      function (response) {
        $loader.hide();
        setManualBusy(false);

        if (!response || !response.success) {
          const msg = (response && response.data && response.data.message)
            ? response.data.message
            : "The API key could not be verified.";

          showIronPhantomMessage(
            "error",
            "Activation Failed",
            msg
          );
          return;
        }

        const data = response.data || {};

        showIronPhantomMessage(
          "success",
          "IronPhantom Activated",
          data.message || "Your API key has been verified and protection is now active."
        );

        setTimeout(function () {
          if (data.redirect_url) {
            window.location.href = data.redirect_url;
            return;
          }

          if (window.location && window.location.reload) {
            window.location.reload();
          }
        }, 1200);
      }
    ).fail(function () {
      $loader.hide();
      setManualBusy(false);

      showIronPhantomMessage(
        "error",
        "Connection Failed",
        "Could not verify the API key through WordPress AJAX."
      );
    });
  });

  // 1️⃣ CLICK — GENERA / RUOTA API KEY + ATTIVA
  $btnGen.on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    hideIronPhantomMessage();

    if ($btnGen.data("busy")) {
      showIronPhantomMessage(
        "warning",
        "Request Already Running",
        "IronPhantom is already processing your activation request."
      );
      return;
    }

    const allowData = $toggle.is(":checked");

    if (!allowData) {
      showIronPhantomMessage(
        "warning",
        "Enable Protection First",
        "Please enable protection before activating IronPhantom."
      );
      return;
    }

    showIronPhantomMessage(
      "info",
      "Activation Started",
      "IronPhantom is generating your API key and preparing protection for this domain."
    );

    $loader.css("display", "flex");
    setBusy(true);

    const domain = window.location.hostname.replace(/^www\./, "");

    if (!ipAjaxUrl || typeof ironphantomnonce === "undefined" || !ironphantomnonce.nonce) {
      $loader.hide();
      setBusy(false);

      showIronPhantomMessage(
        "error",
        "WordPress AJAX Not Available",
        "IronPhantom could not find the WordPress AJAX URL or security nonce."
      );
      return;
    }

    $.post(
      ipAjaxUrl,
      {
        action: "request_api_key",
        nonce: ironphantomnonce.nonce,
        domain: domain,
        allow_data: "yes",
        consent: "yes",
        source: "wp-plugin",
        force_rotate: "1"
      },
      function (wpResp) {
        $loader.hide();
        setBusy(false);

        if (!wpResp || !wpResp.success) {
          const msg = (wpResp && wpResp.data && wpResp.data.message)
            ? wpResp.data.message
            : "Request API key failed.";

          showIronPhantomMessage("error", "API Key Request Failed", msg);
          return;
        }

        const res = wpResp.data || {};
        const apiKey = (res.api_key || "").trim();

        if (!apiKey) {
          showIronPhantomMessage("error", "Activation Failed", "Could not retrieve API key.");
          return;
        }

        // Mostra la key mascherata ricevuta dal server
        $apiField.val(apiKey);

        if (res.rotated) {
          showIronPhantomMessage("success", "New API Key Generated", "A new IronPhantom API key has been generated and secured.");
        } else {
          showIronPhantomMessage("success", "API Key Generated", "Your IronPhantom API key has been generated successfully.");
        }

        // 🔥 FIX: Se il server ha già salvato internamente la chiave reale, terminiamo qui
        if (res.already_saved) {
          showIronPhantomMessage(
            "success",
            "IronPhantom Activated",
            "Protection is now active. Your settings have been secured."
          );

          setTimeout(function () {
            if (res.redirect_url) {
              window.location.href = res.redirect_url;
              return;
            }

            window.location.reload();
          }, 1200);
          return;
        }

        // 2️⃣ SALVATAGGIO AUTOMATICO (Fallback se non salvato dal server)
        $.post(
          ipAjaxUrl,
          {
            action: "ironphantom_on_activation_save_settings",
            nonce: ironphantomnonce.nonce,
            api_key: apiKey,
            domain: domain,
            allow_data: "yes"
          },
          function (response) {
            if (response && response.success) {
              showIronPhantomMessage("success", "IronPhantom Activated", "Protection is now active.");
              setTimeout(function () {
                if (response.data && response.data.redirect_url) {
                  window.location.href = response.data.redirect_url;
                  return;
                }

                window.location.reload();
              }, 1200);
            }
          }
        );
      }
    ).fail(function (xhr, status, error) {
      $loader.hide();
      setBusy(false);
      showIronPhantomMessage("error", "Connection Failed", "Could not contact WordPress AJAX.");
    });
  });


  // 3️⃣ CLICK — SKIP SETUP
  $("#ironphantom_skip_btn").on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    showIronPhantomMessage(
      "warning",
      "Setup Skipped",
      "IronPhantom setup was skipped. You can activate protection later."
    );

    setTimeout(function () {
      $(".ironphantom_on_activation_modal_overlay").fadeOut();

      if (ipAjaxUrl && typeof ironphantomnonce !== "undefined" && ironphantomnonce.nonce) {
        $.post(ipAjaxUrl, {
          action: "ironphantom_on_activation_skip_setup",
          nonce: ironphantomnonce.nonce
        });
      }
    }, 900);
  });
});
