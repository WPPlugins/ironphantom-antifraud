  jQuery(document).ready(function($) {

  const $view1 = $("#ironphantom_on_activation_modal_view_1");
  const $view2 = $("#ironphantom_on_activation_modal_view_2");
  const $view3 = $("#ironphantom_on_activation_modal_view_3");
  const $view4 = $("#ironphantom_on_activation_modal_view_4");
  const $view5 = $("#ironphantom_on_activation_modal_view_5");
  const $api_error = $(".ironphantom_on_activation_api_error");
  const $close_confirm_modal = $("#ironphantom_on_activation_close_confirm_modal");
  const $change_details = $("#ironphantom_on_activation_change_details");
  const $email_error = $(".ironphantom_on_activation_email_error");
  const $domain_error = $(".ironphantom_on_activation_domain_error");
  const $api_hint = $("#ironphantom_on_activation_api_hint");
  const $api_invalid = $(".ironphantom_on_activation_api_invalid");

  const $loader = $(".ironphantom_on_activation_loader_overlay");

  $api_error.hide();
  $email_error.hide();
  $domain_error.hide();
  $api_hint.hide();
  $loader.hide();

  // View 2: Request API Key
  $("#ironphantom_on_activation_next_btn_2").on("click", function() {
    var email = $("#ironphantom_on_activation_get_email_val").val().trim();
    var domain = $("#ironphantom_on_activation_domain_val").val().trim();
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var domainPattern = /^[a-zA-Z0-9][a-zA-Z0-9-]{1,61}[a-zA-Z0-9]\.[a-zA-Z]{2,}$/;

    var valid = true;
    if (!emailPattern.test(email)) {
      $email_error.show();
      valid = false;
    } else {
      $email_error.hide();
    }
    if (!domainPattern.test(domain)) {
      $domain_error.show();
      valid = false;
    } else {
      $domain_error.hide();
    }

    if (valid) {
      // Show loader while requesting
      $loader.show();

      $.post(ajaxurl, {
        action: 'request_api_key',
        nonce: ironphantomnonce.nonce,
        email: email,
        domain: domain
      }, function(response) {
        $loader.hide();

        if (response.success) {
          $('#ironphantom_on_activation_get_email_val').prop('readonly', true);
          $('#ironphantom_on_activation_domain_val').prop('readonly', true);
          $view2.addClass("ironphantom_on_activation_fadeOut");
          setTimeout(function() {
            $view2.removeClass("active ironphantom_on_activation_fadeOut");
            $view3.addClass("active");
            $api_hint.show();
          }, 400);
        } else {
          // alert(response.data ? response.data.message : 'Error requesting API key.');
        }
      }).fail(function() {
        $loader.hide();
        // alert('Network error. Please try again.');
      });
    }
  });

  // Change details (back to View 2)
  $change_details.on("click", function() {
    $view3.removeClass("active");
    $view2.addClass("active");
    $('#ironphantom_on_activation_get_email_val').prop('readonly', false);
    $('#ironphantom_on_activation_domain_val').prop('readonly', false);
    $('#ironphantom_on_activation_api_key_val').val('');
    $api_hint.hide();
    $api_error.hide();
  });

  // View 3: Verify API Key
  $("#ironphantom_on_activation_verify_btn").on("click", function() {
    var apiKey = $("#ironphantom_on_activation_api_key_val").val().trim();
    var email = $("#ironphantom_on_activation_get_email_val").val().trim();
    var domain = $("#ironphantom_on_activation_domain_val").val().trim();

    if (apiKey.length === 0) {
      $api_error.show();
      return;
    }
    $api_error.hide();

    // Show loader while verifying
    $loader.show();

    $.post(ajaxurl, {
      action: 'verify_api_key',
      nonce: ironphantomnonce.nonce,
      api_key: apiKey,
      email: email,
      domain: domain
    }, function(response) {
      $loader.hide();

      var valuess=1;
      if (response.success && response.data && response.data.response === "valid") {
        $view3.addClass("ironphantom_on_activation_fadeOut");
        setTimeout(function() {
          $view3.removeClass("active ironphantom_on_activation_fadeOut");
          $view4.addClass("active");
        }, 400);
      } else {
        $api_invalid.show().text("Invalid API Key. Please try again.");
      }
    }).fail(function() {
      $loader.hide();
      // alert('Network error. Please try again.');
    });
  });

  // View 4: Save Settings
  $("#ironphantom_on_activation_next_btn_4").on("click", function() {
    var autoUpdate = $('#ironphantom_on_activation_auto_update').is(':checked') ? 'yes' : 'no';
    var debugLog = $('#ironphantom_on_activation_debug_log').is(':checked') ? 'yes' : 'no';

    $.post(ajaxurl, {
      action: 'ironphantom_on_activation_save_settings',
      nonce: ironphantomnonce.nonce,
      auto_update: autoUpdate,
      debug_log: debugLog
    }, function(response) {
      if (!response.success) {
        // alert('Error saving settings: ' + (response.data.message || 'Unknown error'));
      }
    });

    $view4.addClass("ironphantom_on_activation_fadeOut");
    setTimeout(function() {
      $view4.removeClass("active ironphantom_on_activation_fadeOut");
      $view5.addClass("active");
    }, 400);
  });

  // Skip buttons
  $("#ironphantom_on_activation_skip_btn_3, #ironphantom_on_activation_skip_btn_4, #ironphantom_on_activation_close_btn").on("click", function() {
    $close_confirm_modal.show();
  });

  // View 1: Get Started
  $("#ironphantom_on_activation_get_started_btn").on("click", function() {
    $view1.addClass("ironphantom_on_activation_fadeOut");
    setTimeout(function() {
      $view1.removeClass("active ironphantom_on_activation_fadeOut");
      $view2.addClass("active");
    }, 400);
  });

  // Close Confirmation Modal
  $("#close_confirm").on("click", function() {
    $close_confirm_modal.hide();
    $(".ironphantom_on_activation_modal_overlay").hide();
  });

  $("#close_confirm_cancel").on("click", function() {
    $close_confirm_modal.hide();
  });

  // Done Button
  $("#ironphantom_on_activation_done_btn").on("click", function() {
    $(".ironphantom_on_activation_modal_overlay").hide();
  });

});
