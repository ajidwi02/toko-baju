(function () {
  "use strict";

  document.documentElement.classList.add("reveal-ready");

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var items = document.querySelectorAll("[data-reveal]");

  function showAll() {
    for (var i = 0; i < items.length; i++) {
      items[i].classList.add("is-in");
    }
  }

  if (reduceMotion || !("IntersectionObserver" in window)) {
    showAll();
    return;
  }

  var observer = new IntersectionObserver(
    function (entries) {
      for (var i = 0; i < entries.length; i++) {
        if (entries[i].isIntersecting) {
          entries[i].target.classList.add("is-in");
          observer.unobserve(entries[i].target);
        }
      }
    },
    { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
  );

  for (var j = 0; j < items.length; j++) {
    observer.observe(items[j]);
  }

  // Jaring aman: jika observer tidak pernah terpicu, tampilkan semuanya.
  window.setTimeout(showAll, 2500);
})();
