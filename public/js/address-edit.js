(function () {
  "use strict";

  var form = document.querySelector("[data-address-edit-form]");
  if (!form) {
    return;
  }

  var submit = form.querySelector("[data-address-edit-submit]");
  var submitLabel = form.querySelector("[data-address-edit-submit-label]");
  var defaultLabel = submitLabel ? submitLabel.textContent : "";
  var submitting = false;

  var invalid = form.querySelector('[aria-invalid="true"]');
  if (invalid) {
    invalid.focus();
  }

  form.addEventListener("submit", function (event) {
    if (submitting) {
      event.preventDefault();
      return;
    }

    submitting = true;
    form.classList.add("is-submitting");

    if (submit) {
      submit.setAttribute("aria-busy", "true");
    }

    if (submitLabel) {
      submitLabel.textContent = "Menyimpan...";
    }

    window.setTimeout(function () {
      if (submit) {
        submit.disabled = true;
      }
    }, 0);
  });

  window.addEventListener("pageshow", function (event) {
    if (!event.persisted) {
      return;
    }

    submitting = false;
    form.classList.remove("is-submitting");

    if (submit) {
      submit.disabled = false;
      submit.removeAttribute("aria-busy");
    }

    if (submitLabel) {
      submitLabel.textContent = defaultLabel;
    }
  });
})();
