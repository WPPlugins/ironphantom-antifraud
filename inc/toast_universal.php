<?php
if (!defined('ABSPATH')) exit;

/**
 * ==========================================================
 * 🛡️ IRONPHANTOM TOAST (Production Mode)
 * ----------------------------------------------------------
 * Mostra un toast antifrode solo una volta dopo il login,
 * con barra di caricamento e dissolvenza automatica.
 * ==========================================================
 */

add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax()) return;

    $user_id = get_current_user_id();
    if (!$user_id) return;

    $just_logged_in = get_user_meta($user_id, 'ironphantom_appena_loggato', true);

    if ($just_logged_in) {
        // Reset flag per evitare riapparizione al refresh
        update_user_meta($user_id, 'ironphantom_appena_loggato', 0);

        add_action('wp_footer', function () {
            ?>
            <style>
                #ironphantom-toast {
                    display:none; opacity:0; position:fixed; bottom:30px; right:30px;
                    background:#121212; color:#fff; padding:16px 20px; border-radius:12px;
                    box-shadow:0 0 15px rgba(0,0,0,0.5); z-index:9999999;
                    max-width:360px; font-family:sans-serif;
                    border:1px solid #2c2c2c; transition:opacity .6s ease;
                }
                #ironphantom-progress {
                    margin-top:10px; height:4px; width:100%; background:#333;
                    border-radius:4px; overflow:hidden;
                }
                #ironphantom-progress-bar {
                    height:100%; width:0%; background:#ff6b6b;
                    animation:progressBarAnim 6s linear forwards;
                }
                @keyframes progressBarAnim {
                    from { width: 0%; }
                    to { width: 100%; }
                }
            </style>

            <div id="ironphantom-toast">
                <strong style="color:#ff6b6b;">🛡️ IRONPHANTOM</strong><br>
                <span id="ironphantom-toast-msg">Security check completed — protected.</span>
                <div id="ironphantom-progress"><div id="ironphantom-progress-bar"></div></div>
            </div>

            <script>
            (function(){
                function showToast(){
                    const toast = document.getElementById("ironphantom-toast");
                    if(!toast) return;
                    toast.style.display = "block";
                    setTimeout(()=>toast.style.opacity = "1", 150);

                    // Auto-hide after 6.5s
                    setTimeout(()=>{
                        toast.style.opacity = "0";
                        setTimeout(()=>{ toast.remove(); }, 1000);
                    }, 6500);
                }
                if(document.readyState === "complete" || document.readyState === "interactive"){
                    showToast();
                } else {
                    document.addEventListener("DOMContentLoaded", showToast);
                }
            })();
            </script>
            <?php
        }, 100);
    }
});
