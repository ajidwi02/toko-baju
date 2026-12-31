(function () {
  "use strict";

  var form = document.querySelector("[data-register-form]");
  if (!form) {
    return;
  }

  form.classList.add("is-enhanced");

  var toggles = form.querySelectorAll("[data-password-toggle]");
  Array.prototype.forEach.call(toggles, function (toggle) {
    toggle.addEventListener("click", function () {
      var inputId = toggle.getAttribute("aria-controls");
      var input = inputId ? document.getElementById(inputId) : null;
      if (!input) {
        return;
      }

      var isVisible = input.type === "text";
      input.type = isVisible ? "password" : "text";
      toggle.setAttribute("aria-pressed", isVisible ? "false" : "true");
      toggle.setAttribute("aria-label", isVisible ? "Tampilkan kata sandi" : "Sembunyikan kata sandi");
      toggle.textContent = isVisible ? "Lihat" : "Tutup";
    });
  });

  var password = document.getElementById("password");
  var confirmation = document.getElementById("password_confirmation");
  var match = form.querySelector("[data-password-match]");

  function updateMatch() {
    if (!match || !password || !confirmation) {
      return;
    }

    if (confirmation.value === "") {
      match.hidden = true;
      match.textContent = "";
      match.removeAttribute("data-state");
      return;
    }

    var matches = password.value === confirmation.value;
    match.hidden = false;
    match.setAttribute("data-state", matches ? "match" : "mismatch");
    match.textContent = matches ? "Kata sandi cocok." : "Kata sandi belum cocok.";
  }

  if (password && confirmation && match) {
    password.addEventListener("input", updateMatch);
    confirmation.addEventListener("input", updateMatch);
  }

  var submit = form.querySelector("[data-submit]");
  var submitLabel = submit ? submit.textContent : "";

  form.addEventListener("submit", function (event) {
    if (!submit) {
      return;
    }

    if (form.classList.contains("is-submitting")) {
      event.preventDefault();
      return;
    }

    form.classList.add("is-submitting");
    form.setAttribute("aria-busy", "true");
    submit.disabled = true;
    submit.textContent = "Mendaftarkan...";
  });

  window.addEventListener("pageshow", function (event) {
    if (!event.persisted) {
      return;
    }

    form.classList.remove("is-submitting");
    form.removeAttribute("aria-busy");

    if (submit) {
      submit.disabled = false;
      submit.textContent = submitLabel;
    }
  });
})();
