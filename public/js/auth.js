(function () {
  "use strict";

  var form = document.querySelector("[data-auth-form]");
  if (!form) {
    return;
  }

  form.classList.add("is-enhanced");

  var password = form.querySelector("#password");
  var toggle = form.querySelector("[data-password-toggle]");

  if (password && toggle) {
    toggle.addEventListener("click", function () {
      var isVisible = password.type === "text";

      password.type = isVisible ? "password" : "text";
      toggle.setAttribute("aria-pressed", isVisible ? "false" : "true");
      toggle.setAttribute("aria-label", isVisible ? "Tampilkan kata sandi" : "Sembunyikan kata sandi");
      toggle.textContent = isVisible ? "Lihat" : "Tutup";
    });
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
    submit.textContent = "Memeriksa...";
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
