<?php 
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

    global $current_user;
    $site_url = get_site_url();
    $domain   = parse_url($site_url, PHP_URL_HOST);
    $domain   = preg_replace('/^www\./', '', $domain);
    $logo_url = IRONPHANTOM_PLUGIN_URL . "/assets/img/my_logo.png";

?>
<Style></Style>
<div class="ironphantom_on_activation_modal_overlay">
  <div class="ironphantom_on_activation_modal" id="ironphantom_on_activation_modal">

    <div class="ironphantom_on_activation_modal_view ironphantom_on_activation_modal_view_1 active" id="ironphantom_on_activation_modal_view_1">
      
      <div class="ironphantom_on_activation_view_icon">
        <img src="<?php echo wp_kses_post($logo_url); ?>" alt="Logo" />
      </div>

      <div class="ironphantom_on_activation_intro_text">
        <h1 class="ironphantom_on_activation_modal_heading">
          Welcome to <span>ironPhantom Anti-Fraud</span>
        </h1>

        <p class="ironphantom_on_activation_modal_sub_heading">
          🛡️ Protect your WooCommerce store with real-time AI fraud detection.
        </p>

        <p class="ironphantom_on_activation_modal_sub_heading">
          ⭐ <strong>Activation is free</strong> – requesting your key has no cost.
        </p>

        <p class="ironphantom_on_activation_modal_sub_heading">
          📧 <strong>No registration required</strong> – just your email and domain.
        </p>

        <p class="ironphantom_on_activation_modal_sub_heading">
          ✉️ <strong>No spam guarantee</strong> – your email will only be used for activation.
        </p>

        <p class="ironphantom_on_activation_modal_sub_heading">
          🕒 Activation takes <strong>less than 1 minute</strong>.
        </p>

        <p class="ironphantom_on_activation_modal_sub_heading">
          🔐 <strong>Your data is private</strong> – we don't share anything with anyone.
        </p>
      </div>

      <div class="ironphantom_on_activation_actions">
        <button class="ironphantom_on_activation_button ironphantom_on_activation_save_btn ironphantom_on_activation_get_started_btn" id="ironphantom_on_activation_get_started_btn">
          🚀 Start Setup – It’s Free
        </button>
      </div>

      <p class="ironphantom_on_activation_modal_sub_heading privacy-note">
         By continuing, you confirm you agree to our <a href="https://redflagai.tech/privacy-policy" target="_blank">Privacy Policy</a>.
      </p>
    </div>



      <!-- View 2: Email and Domain -->
      <div class="ironphantom_on_activation_modal_view ironphantom_on_activation_modal_view_2" id="ironphantom_on_activation_modal_view_2">
        <div class="ironphantom_on_activation_view_icon ironphantom_on_activation_email_domain_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.71 1.71"></path>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
          </svg>
        </div>

        <div class="ironphantom_on_activation_modal_header">
          <h1 class="ironphantom_on_activation_modal_heading">Enter Your Details</h1>
          <p class="ironphantom_on_activation_modal_sub_heading">Provide your email and domain to get started with setup.</p>
        </div>

        <div class="ironphantom_on_activation_field" id="ironphantom_on_activation_email_address">
          <input type="email" id="ironphantom_on_activation_get_email_val" autocomplete="off" value="<?php echo wp_kses_post($current_user->user_email); ?>"/>
          <label for="ironphantom_on_activation_email_address">Enter Email Address</label>
        </div>
        <span class="ironphantom_on_activation_input_error ironphantom_on_activation_email_error">Please enter a valid email address.</span>

        <div class="ironphantom_on_activation_field" id="ironphantom_on_activation_domain">
          <input type="text" id="ironphantom_on_activation_domain_val" autocomplete="off" value="<?php echo wp_kses_post($domain); ?>"/>
          <label for="ironphantom_on_activation_domain">Enter Domain (e.g., example.com)</label>
        </div>
        <span class="ironphantom_on_activation_input_error ironphantom_on_activation_domain_error">Please enter a valid domain.</span>

        <div class="ironphantom_on_activation_actions">
          <button class="ironphantom_on_activation_button ironphantom_on_activation_close_btn" id="ironphantom_on_activation_close_btn">Skip Setup</button>
          <button class="ironphantom_on_activation_button ironphantom_on_activation_save_btn" id="ironphantom_on_activation_next_btn_2">Continue</button>
        </div>


      </div>

      <!-- View 3: Verify API -->
      <div class="ironphantom_on_activation_modal_view ironphantom_on_activation_modal_view_3" id="ironphantom_on_activation_modal_view_3">
        <div class="ironphantom_on_activation_view_icon ironphantom_on_activation_verify_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
            <polyline points="22,6 12,13 2,6"></polyline>
          </svg>
        </div>

        <div class="ironphantom_on_activation_modal_header">
          <h1 class="ironphantom_on_activation_modal_heading">Verify API Key</h1>
          <p class="ironphantom_on_activation_modal_sub_heading">Enter the API key sent to your email to verify and activate.</p>
        </div>

        <div class="ironphantom_on_activation_field" id="ironphantom_on_activation_api_key">
          <input type="text" id="ironphantom_on_activation_api_key_val" placeholder="" autocomplete="off"/>
          <label for="ironphantom_on_activation_api_key">Enter API Key</label>
        </div>
        <span class="ironphantom_on_activation_input_error ironphantom_on_activation_api_error">Please enter a valid API key.</span>
              <span class="ironphantom_on_activation_input_error ironphantom_on_activation_api_invalid">API Key Entered is Invalid</span>
        <p id="ironphantom_on_activation_api_hint" style="color: #d1d5db; font-size: 14px; margin: 8px 0 0 0; opacity: 0.8;">Enter the API Key received through the email.</p>


        <div style="text-align: left; margin-top: 10px;">
          <span id="ironphantom_on_activation_change_details">Re-enter Email and Domain</span>
        </div>

        <div class="ironphantom_on_activation_actions">
          <button class="ironphantom_on_activation_button ironphantom_on_activation_close_btn" id="ironphantom_on_activation_skip_btn_3">Skip</button>
          <button class="ironphantom_on_activation_button ironphantom_on_activation_save_btn" id="ironphantom_on_activation_verify_btn">Verify & Continue</button>
        </div>
      </div>

      <!-- View 4: Checkboxes -->
      <div class="ironphantom_on_activation_modal_view ironphantom_on_activation_modal_view_4" id="ironphantom_on_activation_modal_view_4">
        <div class="ironphantom_on_activation_view_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.4 1.4 0 0 0 .16 1.78l.06.06a2 2 0 0 1 0 2.82 2 2 0 0 1-2.82 0l-.06-.06a1.4 1.4 0 0 0-1.78-.16 1.4 1.4 0 0 0-1 .58v1.3a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-1.3a1.4 1.4 0 0 0-1-.58 1.4 1.4 0 0 0-1.78.16l-.06.06a2 2 0 0 1-2.82 0 2 2 0 0 1 0-2.82l.06-.06a1.4 1.4 0 0 0 .16-1.78 1.4 1.4 0 0 0-.58-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09a1.4 1.4 0 0 0 .58-1 1.4 1.4 0 0 0-.16-1.78l-.06-.06a2 2 0 0 1 0-2.82 2 2 0 0 1 2.82 0l.06.06a1.4 1.4 0 0 0 1.78.16 1.4 1.4 0 0 0 1-.58V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v1.3a1.4 1.4 0 0 0 1 .58 1.4 1.4 0 0 0 1.78-.16l.06-.06a2 2 0 0 1 2.82 0 2 2 0 0 1 0 2.82l-.06.06a1.4 1.4 0 0 0-.58 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-1.09a1.4 1.4 0 0 0-1 .58z"></path>
          </svg>
        </div>

        <div class="ironphantom_on_activation_modal_header">
          <h1 class="ironphantom_on_activation_modal_heading">Plugin Settings</h1>
          <p class="ironphantom_on_activation_modal_sub_heading">Configure your IronPhantom plugin preferences below.</p>
        </div>

        <div class="ironphantom_on_activation_option_group">
          <label class="ironphantom_on_activation_fancy_check">
            <input type="checkbox" id="ironphantom_on_activation_auto_update" />
            <span class="ironphantom_on_activation_box">
              <svg viewBox="0 0 24 24" fill="none">
                <path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
            <div class="ironphantom_on_activation_check_text">
              <span class="ironphantom_on_activation_check_title">Allow Data Submission</span>
              <span class="ironphantom_on_activation_check_sub">Enable secure fraud analysis with anonymized transaction data.</span>
            </div>
          </label>

          <label class="ironphantom_on_activation_fancy_check">
            <input type="checkbox" id="ironphantom_on_activation_debug_log" />
            <span class="ironphantom_on_activation_box">
              <svg viewBox="0 0 24 24" fill="none">
                <path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
            <div class="ironphantom_on_activation_check_text">
              <span class="ironphantom_on_activation_check_title">Enable Debug Logs ( Optional )</span>
              <span class="ironphantom_on_activation_check_sub">Collect anonymized logs to help troubleshoot issues.<b>Not recommended in production</b></span>
            </div>
          </label>
        </div>

        <div class="ironphantom_on_activation_actions">
          <button class="ironphantom_on_activation_button ironphantom_on_activation_close_btn" id="ironphantom_on_activation_skip_btn_4">Skip</button>
          <button class="ironphantom_on_activation_button ironphantom_on_activation_save_btn" id="ironphantom_on_activation_next_btn_4">Save & Continue</button>
        </div>
      </div>

      <!-- View 5: Thank You -->
      <div class="ironphantom_on_activation_modal_view ironphantom_on_activation_modal_view_5" id="ironphantom_on_activation_modal_view_5">
        <div class="ironphantom_on_activation_view_icon ironphantom_on_activation_thank_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
        </div>

        <div class="ironphantom_on_activation_modal_header">
          <h1 class="ironphantom_on_activation_modal_heading">Thank You!</h1>
          <p class="ironphantom_on_activation_modal_sub_heading">Your IronPhantom Anti-Fraud plugin is now set up and ready to protect your store.</p>
        </div>

        <div class="ironphantom_on_activation_tips">
          <ul>
            <li>You can change plugin settings anytime from <b>WooCommerce → IronPhantom Settings</b>.</li>
            <li>Keep your API key safe — it connects your store to real-time fraud protection.</li>
            <li>Check your dashboard to monitor fraud detection activity.</li>
          </ul>
        </div>

        <div class="ironphantom_on_activation_actions" style="justify-content:center; margin-top:25px;">
          <button class="ironphantom_on_activation_button ironphantom_on_activation_save_btn" id="ironphantom_on_activation_done_btn">Finish Setup</button>
        </div>
      </div>

      <!-- Close Confirmation Popup -->
      <div id="ironphantom_on_activation_close_confirm_modal" class="ironphantom_on_activation_close_popup">
        <div class="ironphantom_on_activation_small_modal_content">
          <h1 class="ironphantom_on_activation_modal_heading">Skip Setup?</h1>
          <p class="ironphantom_on_activation_modal_sub_heading">Are you sure you want to skip this setup?</p>
          <p class="ironphantom_on_activation_settings_text">You can find and change plugin settings anytime in the future under <b>WooCommerce → IronPhantom Settings</b>.</p>
          <div class="ironphantom_on_activation_actions">
            <button class="ironphantom_on_activation_button ironphantom_on_activation_close_btn" id="close_confirm_cancel">Cancel</button>
            <button class="ironphantom_on_activation_button ironphantom_on_activation_save_btn" id="close_confirm">SKIP</button>
          </div>
        </div>
      </div>


<div class="ironphantom_on_activation_loader_overlay">
  <div class="ironphantom_on_activation_spinner"></div>
  <p>Loading...</p>
</div>


    </div>
  </div>