<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/*
tolte per test
servivano al vecchio modal per inserire email e dominio
$site_url = get_site_url();
$domain   = wp_parse_url( $site_url, PHP_URL_HOST );
$domain   = preg_replace( '/^www\./', '', (string) $domain );
*/
?>


<div class="ironphantom_on_activation_modal_overlay">
  <div class="ironphantom_on_activation_modal active" id="ironphantom_on_activation_modal">
    <div class="ironphantom_on_activation_modal_view active" id="ironphantom_on_activation_modal_view_1">

      <!-- ✅ OPZIONE MINIMA -->
      <div class="ironphantom_on_activation_option_group" style="margin-top:10px;">
        <label class="ironphantom_on_activation_fancy_check">
          <input type="checkbox" id="ironphantom_on_activation_auto_update" />
          <span class="ironphantom_on_activation_box"></span>

          <div class="ironphantom_on_activation_check_text">
            <span style="
                display:inline-block;
                margin-bottom:6px;
                padding:3px 10px;
                border-radius:999px;
                font-size:11px;
                font-weight:700;
                letter-spacing:.5px;
                background:rgba(0,255,140,.15);
                border:1px solid rgba(0,255,140,.35);
                color:#00ff9c;
                text-transform:uppercase;
              ">
                Free Monitoring Plan
            </span>

            <span class="ironphantom_on_activation_check_title">
              Activate Protection
            </span>

            <span class="ironphantom_on_activation_check_sub">
              Enable fraud protection using anonymized technical data.
            </span>
          </div>
        </label>
      </div>

      <!-- ✅ API KEY -->
      <div class="ironphantom_on_activation_field" id="ironphantom_on_activation_api_key" style="margin-top:18px;">
        <input
          type="text"
          id="ironphantom_on_activation_api_key_val"
          readonly
          placeholder="Your API key will appear here after activation"
          autocomplete="off"
        />
        <label for="ironphantom_on_activation_api_key_val">
          API Key
        </label>
      </div>

      <!-- ✅ PRIVACY (INFORMATIVA, NON BLOCCANTE) -->
      <div class="ironphantom_on_activation_conditions"
           style="margin-top:12px; text-align:center; font-size:13px; color:#ffffff; opacity:0.85;">
        By activating, you agree to our
        <a href="https://redflagai.tech/privacy-policy"
           target="_blank"
           rel="noopener noreferrer"
           style="color:#ffffff; text-decoration:underline;">
          Privacy Policy
        </a>.
      </div>

      <!-- ✅ AZIONI -->
      <div class="ironphantom_on_activation_actions" style="text-align:center; margin-top:18px;">
        <button
          class="ironphantom_on_activation_button ironphantom_on_activation_close_btn"
          id="ironphantom_skip_btn"
          type="button">
          🕒 Finish setup later
        </button>

        <button
          class="ironphantom_on_activation_button ironphantom_on_activation_save_btn"
          id="ironphantom_auto_activate_btn"
          type="button">
          🛡️ Activate Protection
        </button>

        <small class="ironphantom_hint" style="
          display:block;
          margin-top:8px;
          font-size:12px;
          font-weight:500;
          color:#ffffff;
          opacity:0.9;
        ">
          🔑 An API key will be generated automatically for this domain
        </small>

        <span id="ip_status_badge"
              style="
                display:inline-block;
                margin-top:8px;
                padding:4px 14px;
                border-radius:999px;
                font-size:12px;
                font-weight:900;
                letter-spacing:.6px;
                color:#ffffff;
                background:rgba(255,0,0,.22);
                border:1px solid rgba(255,0,0,.45);
                text-transform:uppercase;
             ">
          INACTIVE
        </span>
      </div>

      <!-- ✅ IRONPHANTOM STATUS MESSAGE -->
      <div id="ironphantom_activation_message" class="ironphantom_activation_message" style="display:none;">
        <div class="ironphantom_activation_message_icon">🔐</div>

        <div class="ironphantom_activation_message_text">
          <strong id="ironphantom_activation_message_title">
            IronPhantom Notice
          </strong>

          <span id="ironphantom_activation_message_body">
            Status message will appear here.
          </span>
        </div>
      </div>

      <!-- ✅ LOADER -->
      <div class="ironphantom_on_activation_loader_overlay" id="ironphantom_loader_overlay">
        <div class="ironphantom_on_activation_spinner"></div>
        <p>Processing...</p>
      </div>

    </div>
  </div>
</div>
