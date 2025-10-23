<?php 
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

$logo_url = IRON_PHN_PLUGIN_URL . "/assets/img/my_logo.png";
?>
 <div class="IRON_PHN_modal_overlay">
    <div class="IRON_PHN_modal" id="IRON_PHN_modal">

      <!-- View 1: Get Started -->
      <div class="IRON_PHN_modal_view IRON_PHN_modal_view_1 active" id="IRON_PHN_modal_view_1">
        <div class="IRON_PHN_view_icon">
          <img src="<?php echo $logo_url; ?>" alt="Logo" />
        </div>

        <div class="IRON_PHN_intro_text">
          <h1 class="IRON_PHN_modal_heading">Welcome to <span>ironPhantom Anti-Fraud</span></h1>
          <p class="IRON_PHN_modal_sub_heading">
            Secure your WooCommerce store with AI-powered fraud protection. This takes less than a minute.
          </p>
        </div>

        <div class="IRON_PHN_actions" style="justify-content:center;">
          <button class="IRON_PHN_button IRON_PHN_save_btn IRON_PHN_get_started_btn" id="IRON_PHN_get_started_btn">
            Start Setup
          </button>
        </div>
        <p class="IRON_PHN_modal_sub_heading">
          By continuing, you agree to the Privacy Policy
        </p>
      </div>

      <!-- View 2: Email and Domain -->
      <div class="IRON_PHN_modal_view IRON_PHN_modal_view_2" id="IRON_PHN_modal_view_2">
        <div class="IRON_PHN_view_icon IRON_PHN_email_domain_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.71 1.71"></path>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
          </svg>
        </div>

        <div class="IRON_PHN_modal_header">
          <h1 class="IRON_PHN_modal_heading">Enter Your Details</h1>
          <p class="IRON_PHN_modal_sub_heading">Provide your email and domain to get started with setup.</p>
        </div>

        <div class="IRON_PHN_field" id="IRON_PHN_email_address">
          <input type="email" id="IRON_PHN_get_email_val" autocomplete="off"/>
          <label for="IRON_PHN_email_address">Enter Email Address</label>
        </div>
        <span class="IRON_PHN_input_error IRON_PHN_email_error">Please enter a valid email address.</span>

        <div class="IRON_PHN_field" id="IRON_PHN_domain">
          <input type="text" id="IRON_PHN_domain_val" autocomplete="off"/>
          <label for="IRON_PHN_domain">Enter Domain (e.g., example.com)</label>
        </div>
        <span class="IRON_PHN_input_error IRON_PHN_domain_error">Please enter a valid domain.</span>

        <div class="IRON_PHN_actions">
          <button class="IRON_PHN_button IRON_PHN_close_btn" id="IRON_PHN_close_btn">Skip Setup</button>
          <button class="IRON_PHN_button IRON_PHN_save_btn" id="IRON_PHN_next_btn_2">Continue</button>
        </div>
      </div>

      <!-- View 3: Verify API -->
      <div class="IRON_PHN_modal_view IRON_PHN_modal_view_3" id="IRON_PHN_modal_view_3">
        <div class="IRON_PHN_view_icon IRON_PHN_verify_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
            <polyline points="22,6 12,13 2,6"></polyline>
          </svg>
        </div>

        <div class="IRON_PHN_modal_header">
          <h1 class="IRON_PHN_modal_heading">Verify API Key</h1>
          <p class="IRON_PHN_modal_sub_heading">Enter the API key sent to your email to verify and activate.</p>
        </div>

        <div class="IRON_PHN_field" id="IRON_PHN_api_key">
          <input type="text" id="IRON_PHN_api_key_val" placeholder="" autocomplete="off"/>
          <label for="IRON_PHN_api_key">Enter API Key</label>
        </div>
        <span class="IRON_PHN_input_error IRON_PHN_api_error">Please enter a valid API key.</span>
              <span class="IRON_PHN_input_error IRON_PHN_api_invalid">API Key Entered is Invalid</span>
        <p id="IRON_PHN_api_hint" style="color: #d1d5db; font-size: 14px; margin: 8px 0 0 0; opacity: 0.8;">Enter the API Key received through the email.</p>


        <div style="text-align: left; margin-top: 10px;">
          <span id="IRON_PHN_change_details">Re-enter Email and Domain</span>
        </div>

        <div class="IRON_PHN_actions">
          <button class="IRON_PHN_button IRON_PHN_close_btn" id="IRON_PHN_skip_btn_3">Skip</button>
          <button class="IRON_PHN_button IRON_PHN_save_btn" id="IRON_PHN_verify_btn">Verify & Continue</button>
        </div>
      </div>

      <!-- View 4: Checkboxes -->
      <div class="IRON_PHN_modal_view IRON_PHN_modal_view_4" id="IRON_PHN_modal_view_4">
        <div class="IRON_PHN_view_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.4 1.4 0 0 0 .16 1.78l.06.06a2 2 0 0 1 0 2.82 2 2 0 0 1-2.82 0l-.06-.06a1.4 1.4 0 0 0-1.78-.16 1.4 1.4 0 0 0-1 .58v1.3a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-1.3a1.4 1.4 0 0 0-1-.58 1.4 1.4 0 0 0-1.78.16l-.06.06a2 2 0 0 1-2.82 0 2 2 0 0 1 0-2.82l.06-.06a1.4 1.4 0 0 0 .16-1.78 1.4 1.4 0 0 0-.58-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09a1.4 1.4 0 0 0 .58-1 1.4 1.4 0 0 0-.16-1.78l-.06-.06a2 2 0 0 1 0-2.82 2 2 0 0 1 2.82 0l.06.06a1.4 1.4 0 0 0 1.78.16 1.4 1.4 0 0 0 1-.58V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v1.3a1.4 1.4 0 0 0 1 .58 1.4 1.4 0 0 0 1.78-.16l.06-.06a2 2 0 0 1 2.82 0 2 2 0 0 1 0 2.82l-.06.06a1.4 1.4 0 0 0-.58 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-1.09a1.4 1.4 0 0 0-1 .58z"></path>
          </svg>
        </div>

        <div class="IRON_PHN_modal_header">
          <h1 class="IRON_PHN_modal_heading">Plugin Settings</h1>
          <p class="IRON_PHN_modal_sub_heading">Configure your IronPhantom plugin preferences below.</p>
        </div>

        <div class="IRON_PHN_option_group">
          <label class="IRON_PHN_fancy_check">
            <input type="checkbox" id="IRON_PHN_auto_update" />
            <span class="IRON_PHN_box">
              <svg viewBox="0 0 24 24" fill="none">
                <path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
            <div class="IRON_PHN_check_text">
              <span class="IRON_PHN_check_title">Allow Data Submission</span>
              <span class="IRON_PHN_check_sub">Enable secure fraud analysis with anonymized transaction data.</span>
            </div>
          </label>

          <label class="IRON_PHN_fancy_check">
            <input type="checkbox" id="IRON_PHN_debug_log" />
            <span class="IRON_PHN_box">
              <svg viewBox="0 0 24 24" fill="none">
                <path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
            <div class="IRON_PHN_check_text">
              <span class="IRON_PHN_check_title">Enable Debug Logs ( Optional )</span>
              <span class="IRON_PHN_check_sub">Collect anonymized logs to help troubleshoot issues.<b>Not recommended in production</b></span>
            </div>
          </label>
        </div>

        <div class="IRON_PHN_actions">
          <button class="IRON_PHN_button IRON_PHN_close_btn" id="IRON_PHN_skip_btn_4">Skip</button>
          <button class="IRON_PHN_button IRON_PHN_save_btn" id="IRON_PHN_next_btn_4">Save & Continue</button>
        </div>
      </div>

      <!-- View 5: Thank You -->
      <div class="IRON_PHN_modal_view IRON_PHN_modal_view_5" id="IRON_PHN_modal_view_5">
        <div class="IRON_PHN_view_icon IRON_PHN_thank_icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
        </div>

        <div class="IRON_PHN_modal_header">
          <h1 class="IRON_PHN_modal_heading">Thank You!</h1>
          <p class="IRON_PHN_modal_sub_heading">Your IronPhantom Anti-Fraud plugin is now set up and ready to protect your store.</p>
        </div>

        <div class="IRON_PHN_tips">
          <ul>
            <li>You can change plugin settings anytime from <b>WooCommerce → IronPhantom Settings</b>.</li>
            <li>Keep your API key safe — it connects your store to real-time fraud protection.</li>
            <li>Check your dashboard to monitor fraud detection activity.</li>
          </ul>
        </div>

        <div class="IRON_PHN_actions" style="justify-content:center; margin-top:25px;">
          <button class="IRON_PHN_button IRON_PHN_save_btn" id="IRON_PHN_done_btn">Finish Setup</button>
        </div>
      </div>

      <!-- Close Confirmation Popup -->
      <div id="IRON_PHN_close_confirm_modal" class="IRON_PHN_close_popup">
        <div class="IRON_PHN_small_modal_content">
          <h1 class="IRON_PHN_modal_heading">Skip Setup?</h1>
          <p class="IRON_PHN_modal_sub_heading">Are you sure you want to skip this setup?</p>
          <p class="IRON_PHN_settings_text">You can find and change plugin settings anytime in the future under <b>WooCommerce → IronPhantom Settings</b>.</p>
          <div class="IRON_PHN_actions">
            <button class="IRON_PHN_button IRON_PHN_close_btn" id="close_confirm_cancel">Cancel</button>
            <button class="IRON_PHN_button IRON_PHN_save_btn" id="close_confirm">SKIP</button>
          </div>
        </div>
      </div>

    </div>
  </div>

</body>
</html>