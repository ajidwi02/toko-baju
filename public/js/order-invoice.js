(function () {
  "use strict";

  var page = document.querySelector("[data-invoice-page]");
  if (!page) {
    return;
  }

  var printButton = page.querySelector("[data-invoice-print]");
  if (!printButton) {
    return;
  }

  printButton.hidden = false;
  printButton.addEventListener("click", function () {
    window.print();
  });
})();
