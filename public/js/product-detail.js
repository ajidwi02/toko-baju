(function () {
  "use strict";

  var sheet = document.querySelector("[data-product-sheet]");
  if (!sheet) {
    return;
  }

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Galeri: klik thumbnail mengganti foto utama tanpa memuat ulang halaman.
  var mainImage = sheet.querySelector("[data-gallery-main]");
  var thumbs = sheet.querySelector("[data-gallery-thumbs]");

  if (mainImage && thumbs) {
    var thumbButtons = thumbs.querySelectorAll("[data-gallery-thumb]");

    var activateThumb = function (button) {
      var src = button.getAttribute("data-gallery-src");
      if (!src) {
        return;
      }

      for (var i = 0; i < thumbButtons.length; i++) {
        var isActive = thumbButtons[i] === button;
        thumbButtons[i].classList.toggle("is-active", isActive);
        thumbButtons[i].setAttribute("aria-pressed", isActive ? "true" : "false");
      }

      mainImage.hidden = false;
      mainImage.src = src;
      mainImage.alt = button.getAttribute("data-gallery-alt") || mainImage.alt;

      if (!reduceMotion) {
        mainImage.classList.remove("is-printing");
        // Membaca offsetWidth memaksa browser memutar ulang animasi.
        void mainImage.offsetWidth;
        mainImage.classList.add("is-printing");
      }
    };

    for (var j = 0; j < thumbButtons.length; j++) {
      thumbButtons[j].addEventListener("click", function () {
        activateThumb(this);
      });
    }
  }

  // Stepper jumlah: tetap berfungsi tanpa JavaScript lewat input angka biasa.
  var qtyRoot = sheet.querySelector("[data-qty]");
  if (qtyRoot) {
    var input = qtyRoot.querySelector("[data-qty-input]");
    var steps = qtyRoot.querySelectorAll("[data-qty-step]");

    if (input && steps.length) {
      var getMin = function () {
        return parseInt(input.getAttribute("min"), 10) || 1;
      };

      var getMax = function () {
        var max = parseInt(input.getAttribute("max"), 10);
        return isNaN(max) ? getMin() : max;
      };

      var normalize = function (raw) {
        var value = parseInt(raw, 10);
        if (isNaN(value)) {
          value = getMin();
        }
        if (value < getMin()) {
          value = getMin();
        }
        if (value > getMax()) {
          value = getMax();
        }
        return value;
      };

      var syncSteps = function (raw) {
        var value = normalize(raw);

        for (var k = 0; k < steps.length; k++) {
          var delta = parseInt(steps[k].getAttribute("data-qty-step"), 10);
          steps[k].disabled =
            (delta < 0 && value <= getMin()) || (delta > 0 && value >= getMax());
        }
      };

      for (var s = 0; s < steps.length; s++) {
        steps[s].addEventListener("click", function () {
          var delta = parseInt(this.getAttribute("data-qty-step"), 10);
          var current = normalize(input.value);
          input.value = normalize(String(current + delta));
          syncSteps(input.value);

          if (!reduceMotion) {
            qtyRoot.classList.remove("is-bumped");
            void qtyRoot.offsetWidth;
            qtyRoot.classList.add("is-bumped");
          }
        });
      }

      input.addEventListener("input", function () {
        syncSteps(input.value);
      });

      input.addEventListener("change", function () {
        input.value = normalize(input.value);
        syncSteps(input.value);
      });

      syncSteps(input.value);
    }
  }
})();
