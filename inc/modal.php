<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ironphantom_on_activation_modal_overlay">

    <div class="ironphantom_wp_wizard active"
         id="ironphantom_on_activation_modal">

        <!-- HEADER -->
        <div class="ironphantom_wp_wizard_header">

            <div class="ironphantom_wp_brand">
                <span class="ironphantom_wp_logo" aria-hidden="true">IP</span>
                <strong>IRONPHANTOM</strong>
            </div>

            <span class="ironphantom_wp_plan_badge">
                FREE MONITORING PLAN
            </span>

        </div>

        <!-- BODY -->
        <div class="ironphantom_wp_wizard_body">

            <h1 class="ironphantom_wp_title">
                Activate your store protection
            </h1>

            <p class="ironphantom_wp_intro">
                IronPhantom uses anonymized technical signals to help detect suspicious activity,
                fraud attempts and automated threats on your WooCommerce store.
            </p>

            <!-- Hidden checkbox kept for backward compatibility with modal.js -->
            <input
                type="checkbox"
                id="ironphantom_on_activation_auto_update"
                checked
                style="display:none;" />

            <!-- CHOICE CARDS -->
            <div class="ironphantom_wp_choice_wrapper">

                <h2 class="ironphantom_wp_subtitle">
                    Choose how you want to continue
                </h2>

                <div class="ironphantom_wp_choices">

                    <button
                        type="button"
                        class="ironphantom_wp_choice_card"
                        id="ironphantom_have_key_btn">

                        <div class="ironphantom_wp_choice_left">
                            <span class="ironphantom_wp_choice_icon" aria-hidden="true">🔑</span>

                            <div class="ironphantom_wp_choice_text">
                                <strong>I already have an API key</strong>
                                <small>Connect an existing IronPhantom account</small>
                            </div>
                        </div>

                        <span class="ironphantom_wp_choice_arrow" aria-hidden="true">›</span>

                    </button>

                    <button
                        type="button"
                        class="ironphantom_wp_choice_card"
                        id="ironphantom_auto_activate_btn">

                        <div class="ironphantom_wp_choice_left">
                            <span class="ironphantom_wp_choice_icon" aria-hidden="true">✨</span>

                            <div class="ironphantom_wp_choice_text">
                                <strong>I need a free API key</strong>
                                <small>Generate and activate protection automatically</small>
                            </div>
                        </div>

                        <span class="ironphantom_wp_choice_arrow" aria-hidden="true">›</span>

                    </button>

                </div>

            </div>

            <!-- MANUAL API KEY SECTION -->
            <div class="ironphantom_wp_api_section"
                 id="ironphantom_manual_key_section"
                 style="display:none;">

                <label for="ironphantom_on_activation_api_key_val">
                    API Key
                </label>

                <input
                    type="text"
                    id="ironphantom_on_activation_api_key_val"
                    placeholder="Paste your API key here"
                    autocomplete="off"
                />

                <button
                    type="button"
                    class="ironphantom_wp_primary_btn"
                    id="ironphantom_verify_manual_key_btn">
                    Activate protection
                </button>

            </div>

            <!-- INFO BOX -->
            <div class="ironphantom_wp_notice">

                <div class="ironphantom_wp_notice_icon" aria-hidden="true">
                    IP
                </div>

                <div class="ironphantom_wp_notice_content">
                    <strong>
                        Protection remains inactive until setup is completed.
                    </strong>

                    <p>
                        You can finish the configuration at any time.
                    </p>
                </div>

            </div>

            <!-- PRIVACY -->
            <div class="ironphantom_wp_privacy">
                By activating IronPhantom you agree to our

                <a href="https://redflagai.tech/privacy-policy"
                   target="_blank"
                   rel="noopener noreferrer">
                    Privacy Policy
                </a>.
            </div>

            <!-- FOOTER ACTION -->
            <div class="ironphantom_wp_footer_actions">

                <button
                    type="button"
                    class="ironphantom_wp_skip_btn ironphantom_on_activation_close_btn"
                    id="ironphantom_skip_btn">
                    Resume installation later
                </button>

                <form
                    method="get"
                    action="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"
                    style="margin:0;">

                    <input
                        type="hidden"
                        name="ironphantom_exit_wizard"
                        value="1">
                      <?php wp_nonce_field( 'ironphantom_exit_wizard', 'ironphantom_exit_nonce' ); ?>

                    <button
                        type="submit"
                        class="ironphantom_wp_exit_btn"
                        id="ironphantom_exit_plugins_submit_btn">
                        Exit
                    </button>
                </form>

            </div>

            <!-- STATUS MESSAGE -->
            <div id="ironphantom_activation_message"
                 class="ironphantom_activation_message"
                 style="display:none;">

                <div class="ironphantom_activation_message_icon" aria-hidden="true">
                    🔐
                </div>

                <div class="ironphantom_activation_message_text">
                    <strong id="ironphantom_activation_message_title">
                        IronPhantom Notice
                    </strong>

                    <span id="ironphantom_activation_message_body">
                        Status message will appear here.
                    </span>
                </div>

            </div>

            <!-- LOADER -->
            <div class="ironphantom_on_activation_loader_overlay"
                 id="ironphantom_loader_overlay">

                <div class="ironphantom_on_activation_spinner"></div>

                <p>Processing...</p>

            </div>

        </div>

    </div>

</div>
