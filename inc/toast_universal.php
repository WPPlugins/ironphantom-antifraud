<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ==========================================================
 * 🛡️ IRONPHANTOM TOAST (Production Mode)
 * ----------------------------------------------------------
 * Mostra un toast antifrode solo una volta dopo il login,
 * con barra di caricamento e dissolvenza automatica.
 * ==========================================================
 */

/**
 * Stampa HTML + CSS + JS del toast nel footer
 */
function ironphantom_render_login_toast() {
    ?>
    <style>
        /* ====== IRONPHANTOM LOGIN TOAST (style simile a .ip-admin-toast) ====== */
        #ironphantom-toast {
            display: none;
            opacity: 0;
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999999;

            /* Stile dark + glow come l'admin toast */
            min-width: 320px;
            max-width: 420px;
            background: radial-gradient(circle at top left, #1f2937 0, #020617 55%, #020617 100%);
            color: #e5e7eb;
            border-radius: 12px;
            border: 1px solid rgba(248, 113, 113, 0.55);
            border-left: 3px solid #f97316;
            box-shadow:
                0 18px 45px rgba(0, 0, 0, 0.85),
                0 0 0 1px rgba(15, 23, 42, 0.7);

            /* layout: icona a sinistra + testo */
            padding: 10px 14px 12px 50px;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            backdrop-filter: blur(10px);

            transform: translateY(12px) translateX(4px);
            transition:
                opacity 0.25s ease,
                transform 0.25s ease;
        }

        /* Icona tonda a sinistra (🛡️) in stile admin toast */
        #ironphantom-toast::before {
            content: "🛡️";
            position: absolute;
            left: 14px;
            top: 14px;
            width: 26px;
            height: 26px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            background: radial-gradient(circle at 30% 0, #f97316 0, #b91c1c 40%, #111827 100%);
            box-shadow:
                0 0 0 1px rgba(15, 23, 42, 0.9),
                0 0 16px rgba(248, 113, 113, 0.65);
        }

        /* Titolo (lasciamo la scritta che hai già) */
        #ironphantom-toast strong {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #f9fafb; /* inline style è ancora #ff6b6b, quindi visivamente resta rosso */
        }

        /* Messaggio principale (lasciamo il testo originale) */
        #ironphantom-toast #ironphantom-toast-msg {
            display: block;
            margin-top: 4px;
            font-size: 13px;
            line-height: 1.45;
            color: #e5e7eb;
        }

        /* Barra di avanzamento in stile IronPhantom */
        #ironphantom-progress {
            margin-top: 10px;
            height: 3px;
            width: 100%;
            background: rgba(31, 41, 55, 0.9);
            border-radius: 999px;
            overflow: hidden;
            box-shadow:
                0 -1px 0 rgba(15, 23, 42, 0.9),
                0 0 12px rgba(248, 250, 252, 0.18);
        }

        #ironphantom-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #22c55e, #eab308, #f97316, #ef4444);
            animation: ironphantomLoginProgress 6s linear forwards;
        }

        @keyframes ironphantomLoginProgress {
            from {
                width: 0%;
            }
            to {
                width: 100%;
            }
        }

        /* Stato visibile (usato dallo JS cambiando solo opacity) */
        #ironphantom-toast.iph-visible {
            opacity: 1;
            transform: translateY(0) translateX(0);
        }

        /* Mobile */
        @media (max-width: 782px) {
            #ironphantom-toast {
                left: 12px;
                right: 12px;
                bottom: 12px;
                min-width: auto;
                max-width: 100%;
                border-radius: 10px;
                transform: translateY(12px);
            }
            #ironphantom-toast.iph-visible {
                transform: translateY(0);
            }
        }

        @media (max-width: 480px) {
            #ironphantom-toast {
                left: 8px;
                right: 8px;
                bottom: 10px;
                border-radius: 8px;
                padding: 8px 10px 10px 44px;
            }
            #ironphantom-toast::before {
                left: 10px;
                top: 10px;
                width: 22px;
                height: 22px;
                font-size: 14px;
            }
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

            // aggiungo solo una classe per animazione, senza cambiare struttura o nomi
            setTimeout(function(){
                toast.classList.add("iph-visible");
            }, 150);

            // Auto-hide after 6.5s
            setTimeout(function(){
                toast.style.opacity = "0";
                setTimeout(function(){
                    toast.remove();
                }, 1000);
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
}

/**
 * Gestione logica "mostra una sola volta dopo login"
 */
function ironphantom_login_toast_controller() {
    if ( is_admin() || wp_doing_ajax() ) {
        return;
    }

    $user_id = get_current_user_id();
    if ( ! $user_id ) {
        return;
    }

    $just_logged_in = get_user_meta( $user_id, 'ironphantom_appena_loggato', true );

    if ( $just_logged_in ) {
        // Reset flag per evitare riapparizione al refresh
        update_user_meta( $user_id, 'ironphantom_appena_loggato', 0 );

        // Aggancio il renderer al footer
        add_action( 'wp_footer', 'ironphantom_render_login_toast', 100 );
    }
}
add_action( 'template_redirect', 'ironphantom_login_toast_controller' );
