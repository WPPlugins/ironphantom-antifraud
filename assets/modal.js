jQuery(document).ready(function ($) {
  console.log("🧠 IronPhantom modal.js loaded (minimal)");

  const $loader   = $("#ironphantom_loader_overlay");
  const $apiField = $("#ironphantom_on_activation_api_key_val");
  const $btnGen   = $("#ironphantom_auto_activate_btn");
  const $toggle   = $("#ironphantom_on_activation_auto_update");


  /* ================================
   * 🔥 SAFE / ARMED BADGE (UI ONLY)
   * ================================ */

  const $badge = $("#ip_status_badge");
  function updateArmedBadge() {
    if (!$badge.length || !$toggle.length) return;


    const on = $toggle.is(":checked");
    if (on) {
      $badge.text("ACTIVE").css({
        background: "rgba(0,255,0,.18)",
        border: "1px solid rgba(0,255,0,.35)"
      });
    } else {
      $badge.text("INACTIVE").css({
        background: "rgba(255,0,0,.18)",
        border: "1px solid rgba(255,0,0,.35)"
      });
    }
  }
  // init badge
  updateArmedBadge();
  $toggle.on("change", updateArmedBadge);
  /* ================================ */

  $loader.hide();

  // helper: evita doppio click / doppia richiesta
  function setBusy(isBusy) {
    $btnGen.data("busy", isBusy);
    $btnGen.prop("disabled", isBusy);
    if (isBusy) $btnGen.addClass("disabled");
    else $btnGen.removeClass("disabled");
  }

  // helper: safe parse json
  function tryParseJson(text) {
    try { return JSON.parse(text); } catch (_) { return null; }
  }

  // 1️⃣ CLICK — GENERA / RUOTA API KEY + ATTIVA
  $btnGen.on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    // Anti double-click
    if ($btnGen.data("busy")) {
      console.log("⏳ Busy: request already running, ignoring click.");
      return;
    }

    const allowData = $toggle.is(":checked"); // requisito per attivare
    if (!allowData) {
      alert("⚠️ Enable protection to activate IronPhantom.");
      return;
    }

    console.log("🚀 Generate & Activate clicked");

    $loader.show();
    setBusy(true);

    const domain = window.location.hostname.replace(/^www\./, "");
    console.log("🌐 Detected domain:", domain);

    // Payload minimal + compat 
    const payload = {
      domain: domain,
      allow_data: "yes",
      consent: "yes",          // compat 
      source: "wp-plugin",
      force_rotate: "1"        // IMPORTANTE: lato Flask  ruotare se domain exists
    };

    console.log("📡 Sending request to API...", payload);

    // ✅ FIX: uso WordPress AJAX proxy (request_api_key) invece della chiamata diretta all'API
    if (typeof ajaxurl === "undefined" || typeof ironphantomnonce === "undefined" || !ironphantomnonce.nonce) {
      $loader.hide();
      setBusy(false);
      alert("⚠️ WP ajaxurl/nonce not found. Cannot request API key.");
      console.error("Missing ajaxurl or ironphantomnonce");
      return;
    }

    $.post(
      ajaxurl,
      {
        action: "request_api_key",
        nonce: ironphantomnonce.nonce
        // dominio/consenso vengono gestiti server-side in modal-files.php
      },
      function (wpResp) {
        console.log("✅ WP proxy response (request_api_key):", wpResp);

        $loader.hide();
        setBusy(false);

        if (!wpResp || !wpResp.success) {
          const msg = (wpResp && wpResp.data && wpResp.data.message) ? wpResp.data.message : "Request API key failed.";
          alert("❌ " + msg);
          return;
        }

        // wp_send_json_success($decoded) => risposta API in wpResp.data
        const res = wpResp.data || {};

        // Risposta valida?
        // ✅ compat
        const apiKey = (res.api_key || "").trim();
        const isOk = (res.ok === true) || !!apiKey;

        if (!isOk) {
          if (res && (res.error || res.message)) alert("❌ API error: " + (res.error || res.message));
          else alert("❌ Error: could not activate IronPhantom.");
          return;
        }

        // ⚠️ Non salvare MAI una key vuota
        if (!apiKey) {
          alert("⚠️ Activation response did not include an API key. Nothing was changed.");
          console.warn("Missing api_key in response, refusing to save empty key.", res);
          return;
        }

        // Mostra la key
        $apiField.val(apiKey);

        // Messaggio coerente
        if (res.rotated) {
          alert("✅ New API key generated (previous key revoked).");
        } else if (res.existing) {
          alert("ℹ️ Domain already registered — issued a key.");
        } else {
          alert("✅ API key generated successfully!");
        }

        // 2️⃣ SALVATAGGIO AUTOMATICO IN WORDPRESS
        console.log("💾 Saving settings to WordPress...");

        $.post(
          ajaxurl,
          {
            action: "ironphantom_on_activation_save_settings",
            nonce: ironphantomnonce.nonce,
            api_key: apiKey,         // ✅ sempre piena
            domain: domain,
            allow_data: "yes"
          },
          function (response) {
            console.log("🔁 WP save response:", response);

            if (response && response.success) {
              alert("🎉 IronPhantom activated successfully!");
              $(".ironphantom_on_activation_modal_overlay").fadeOut();
            } else {
              alert("⚠️ Error saving API key in WordPress.");
            }
          }
        ).fail(function (xhr, status, error) {
          console.error("🚫 Failed to save data in WordPress:", status, error, xhr && xhr.responseText);
          alert("🚫 Failed to save data in WordPress.");
        });
      }
    ).fail(function (xhr, status, error) {
      $loader.hide();
      setBusy(false);

      const body = (xhr && xhr.responseText) ? xhr.responseText : "";
      console.error("🚫 WP proxy request failed:", status, error, body);

      const parsed = tryParseJson(body);
      if (parsed && parsed.error) {
        alert("❌ API error: " + parsed.error);
        return;
      }

      alert("🚫 Could not contact WordPress AJAX. Check console for details.");
    });
  });

  // 3️⃣ CLICK — SKIP SETUP (nessun effetto collaterale)
  $("#ironphantom_skip_btn").on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    console.log("⚙️ Skip setup clicked");

    if (confirm("Skip setup for now? You can activate later from Resume IronPhantom.")) {
      $(".ironphantom_on_activation_modal_overlay").fadeOut();

      // segna in WP che è stato saltato (non tocca api key)
      if (typeof ajaxurl !== "undefined" && typeof ironphantomnonce !== "undefined" && ironphantomnonce.nonce) {
        $.post(ajaxurl, {
          action: "ironphantom_on_activation_skip_setup",
          nonce: ironphantomnonce.nonce,
        });
      }
    }
  });
});
