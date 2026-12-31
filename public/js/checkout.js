(function () {
  "use strict";

  var page = document.querySelector("[data-checkout-page]");
  if (!page) {
    return;
  }

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var recipientEl = page.querySelector("[data-checkout-recipient]");
  var cityEl = page.querySelector("[data-checkout-city]");
  var shipTo = page.querySelector("[data-checkout-ship-to]");
  var radios = page.querySelectorAll("[data-checkout-address-input]");

  var applyAddress = function (input) {
    if (recipientEl) {
      recipientEl.textContent = input.getAttribute("data-recipient") || "";
    }
    if (cityEl) {
      cityEl.textContent = input.getAttribute("data-city") || "";
    }
    if (shipTo && !reduceMotion) {
      shipTo.classList.remove("is-updated");
      void shipTo.offsetWidth;
      shipTo.classList.add("is-updated");
    }
  };

  for (var i = 0; i < radios.length; i++) {
    radios[i].addEventListener("change", function () {
      if (this.checked) {
        applyAddress(this);
      }
    });
  }

  var form = page.querySelector("[data-checkout-form]");
  if (!form) {
    return;
  }

  var submit = form.querySelector("[data-checkout-submit]");
  var submitLabel = form.querySelector("[data-checkout-submit-label]");
  var defaultLabel = submitLabel ? submitLabel.textContent : "";
  var submitting = false;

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
      submitLabel.textContent = "Memproses pesanan...";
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
