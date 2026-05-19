jQuery(document).ready(function ($) {

  $("#ironphantom_resume_open").on("click", function (e) {
    e.preventDefault();

    const ajaxUrl =
      (typeof ironphantomnonce !== "undefined" && ironphantomnonce.ajaxurl)
        ? ironphantomnonce.ajaxurl
        : (typeof ajaxurl !== "undefined" ? ajaxurl : null);

    if (
      !ajaxUrl ||
      typeof ironphantomnonce === "undefined" ||
      !ironphantomnonce.nonce
    ) {
      alert("Cannot resume installation (missing ajaxurl/nonce).");
      return;
    }

    const $btn = $(this);
    $btn.prop("disabled", true).text("Opening wizard...");

    $.post(ajaxUrl, {
      action: "ironphantom_resume_installation",
      nonce: ironphantomnonce.nonce,
    })
    .done(function () {
      // torna alla dashboard: il wizard si apre perché activation_modal = yes
      window.location.href = "index.php";
    })
    .fail(function (xhr) {
      console.error(
        "[IronPhantom] Resume installation failed:",
        xhr && xhr.responseText ? xhr.responseText : xhr
      );
      alert("Failed to resume installation.");
      $btn.prop("disabled", false).text("Continue Installation");
    });
  });

});
