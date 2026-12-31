(function () {
  "use strict";

  var page = document.querySelector("[data-cart-page]");
  if (!page) {
    return;
  }

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var forms = page.querySelectorAll("[data-cart-qty-form]");

  var initForm = function (form) {
    var qtyRoot = form.querySelector("[data-qty]");
    var input = form.querySelector("[data-qty-input]");
    var steps = form.querySelectorAll("[data-qty-step]");

    if (!qtyRoot || !input || !steps.length) {
      return;
    }

    qtyRoot.classList.add("is-enhanced");

    var timer = null;
    var submitting = false;

    var getMin = function () {
      return parseInt(input.getAttribute("min"), 10) || 1;
    };

    var getMax = function () {
      var min = getMin();
      var max = parseInt(input.getAttribute("max"), 10);
      if (isNaN(max) || max < min) {
        return min;
      }
      return max;
    };

    var normalize = function (raw) {
      var value = parseInt(raw, 10);
      var min = getMin();
      var max = getMax();

      if (isNaN(value)) {
        value = min;
      }
      if (value < min) {
        value = min;
      }
      if (value > max) {
        value = max;
      }
      return value;
    };

    var syncSteps = function (raw) {
      var value = normalize(raw);

      for (var i = 0; i < steps.length; i++) {
        var delta = parseInt(steps[i].getAttribute("data-qty-step"), 10);
        steps[i].disabled =
          (delta < 0 && value <= getMin()) || (delta > 0 && value >= getMax());
      }
    };

    var scheduleSubmit = function () {
      if (timer) {
        window.clearTimeout(timer);
      }

      timer = window.setTimeout(function () {
        if (submitting) {
          return;
        }
        submitting = true;
        form.submit();
      }, 300);
    };

    for (var s = 0; s < steps.length; s++) {
      steps[s].addEventListener("click", function () {
        var delta = parseInt(this.getAttribute("data-qty-step"), 10);
        if (isNaN(delta)) {
          return;
        }

        var current = normalize(input.value);
        var next = normalize(String(current + delta));

        input.value = next;
        syncSteps(next);

        if (!reduceMotion) {
          qtyRoot.classList.remove("is-bumped");
          // Membaca offsetWidth memaksa browser memutar ulang animasi.
          void qtyRoot.offsetWidth;
          qtyRoot.classList.add("is-bumped");
        }

        scheduleSubmit();
      });
    }

    input.addEventListener("input", function () {
      syncSteps(input.value);
    });

    input.addEventListener("change", function () {
      input.value = normalize(input.value);
      syncSteps(input.value);
    });

    form.addEventListener("submit", function (event) {
      if (timer) {
        window.clearTimeout(timer);
        timer = null;
      }

      if (submitting) {
        event.preventDefault();
        return;
      }

      submitting = true;
    });

    syncSteps(input.value);
  };

  for (var i = 0; i < forms.length; i++) {
    initForm(forms[i]);
  }
})();
