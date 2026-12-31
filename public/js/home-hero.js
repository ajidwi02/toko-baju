(function () {
  "use strict";

  var SLIDER_SELECTOR = "[data-hero-slider]";
  var SWAP_MS = 320;

  function initSlider(root) {
    var slides = Array.prototype.slice.call(root.querySelectorAll("[data-hero-slide]"));
    if (slides.length < 2) {
      return;
    }

    var stage = root.querySelector("[data-hero-stage]");
    var controls = root.querySelector("[data-hero-controls]");
    var segments = Array.prototype.slice.call(root.querySelectorAll("[data-hero-goto]"));
    var prevButton = root.querySelector("[data-hero-prev]");
    var nextButton = root.querySelector("[data-hero-next]");
    var toggleButton = root.querySelector("[data-hero-toggle]");
    var toggleLabel = root.querySelector("[data-hero-toggle-label]");
    var interval = parseInt(root.getAttribute("data-hero-interval"), 10);
    if (!interval || interval < 1000) {
      interval = 6000;
    }

    var reducedQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
    var hoverQuery = window.matchMedia("(hover: hover)");

    var activeIndex = 0;
    for (var i = 0; i < slides.length; i++) {
      if (slides[i].classList.contains("is-active")) {
        activeIndex = i;
      }
    }
    var currentSlide = slides[activeIndex];

    var userPaused = false;
    var hovered = false;
    var focused = false;
    var inView = true;
    var pageVisible = !document.hidden;
    var timer = null;
    var swapTimer = null;
    var suppressClick = false;
    var pointer = null;

    function isReduced() {
      return reducedQuery.matches;
    }

    function canAutoplay() {
      return !isReduced() && !userPaused && !hovered && !focused && inView && pageVisible;
    }

    function stopTimer() {
      if (timer !== null) {
        window.clearTimeout(timer);
        timer = null;
      }
    }

    function syncAutoplay() {
      stopTimer();
      if (!canAutoplay()) {
        return;
      }
      timer = window.setTimeout(function () {
        timer = null;
        goTo((activeIndex + 1) % slides.length, "next");
      }, interval);
    }

    function updateToggle() {
      if (!toggleButton) {
        return;
      }
      toggleButton.hidden = isReduced();
      if (toggleLabel) {
        toggleLabel.textContent = userPaused ? "Putar" : "Jeda";
      }
      toggleButton.setAttribute(
        "aria-label",
        userPaused ? "Lanjutkan putar otomatis" : "Jeda putar otomatis"
      );
    }

    function updateSegments() {
      for (var i = 0; i < segments.length; i++) {
        var isCurrent = i === activeIndex;
        segments[i].classList.toggle("is-active", isCurrent);
        if (isCurrent) {
          segments[i].setAttribute("aria-current", "true");
        } else {
          segments[i].removeAttribute("aria-current");
        }
      }
    }

    function setSlideState(slide, active) {
      if (active) {
        slide.classList.add("is-active");
        slide.removeAttribute("aria-hidden");
        slide.removeAttribute("inert");
        slide.inert = false;
      } else {
        slide.classList.remove("is-active");
        slide.setAttribute("aria-hidden", "true");
        slide.setAttribute("inert", "");
        slide.inert = true;
      }
      var link = slide.querySelector("a");
      if (link) {
        if (active) {
          link.removeAttribute("tabindex");
        } else {
          link.setAttribute("tabindex", "-1");
        }
      }
    }

    function removeDirection() {
      if (root.hasAttribute("data-hero-direction")) {
        root.removeAttribute("data-hero-direction");
      }
    }

    function resetTransient() {
      if (swapTimer !== null) {
        window.clearTimeout(swapTimer);
        swapTimer = null;
      }
      for (var i = 0; i < slides.length; i++) {
        slides[i].classList.remove("is-leaving", "is-entering");
      }
      removeDirection();
    }

    function goTo(index, direction) {
      var total = slides.length;
      index = ((index % total) + total) % total;
      if (direction !== "prev" && direction !== "next") {
        direction = index < activeIndex ? "prev" : "next";
      }
      if (index === activeIndex) {
        syncAutoplay();
        return;
      }
      if (swapTimer !== null) {
        window.clearTimeout(swapTimer);
        swapTimer = null;
      }

      var leaving = currentSlide;
      var entering = slides[index];
      root.setAttribute("data-hero-direction", direction);
      for (var i = 0; i < total; i++) {
        if (slides[i] !== leaving && slides[i] !== entering) {
          slides[i].classList.remove("is-leaving", "is-entering");
        }
      }
      leaving.classList.remove("is-entering");
      entering.classList.remove("is-leaving");
      if (stage) {
        void stage.offsetWidth;
      }

      activeIndex = index;
      currentSlide = entering;

      setSlideState(leaving, false);
      leaving.classList.add("is-leaving");
      setSlideState(entering, true);
      entering.classList.add("is-entering");
      updateSegments();

      if (isReduced()) {
        leaving.classList.remove("is-leaving");
        entering.classList.remove("is-entering");
        removeDirection();
      } else {
        swapTimer = window.setTimeout(function () {
          swapTimer = null;
          leaving.classList.remove("is-leaving");
          entering.classList.remove("is-entering");
          if (root.getAttribute("data-hero-direction") === direction) {
            removeDirection();
          }
        }, SWAP_MS);
      }
      syncAutoplay();
    }

    for (var s = 0; s < slides.length; s++) {
      setSlideState(slides[s], s === activeIndex);
    }
    updateSegments();
    updateToggle();
    if (controls) {
      controls.hidden = false;
    }

    segments.forEach(function (segment) {
      segment.addEventListener("click", function () {
        var index = parseInt(segment.getAttribute("data-hero-goto"), 10);
        if (isNaN(index)) {
          return;
        }
        goTo(index, index < activeIndex ? "prev" : "next");
      });
    });
    if (prevButton) {
      prevButton.addEventListener("click", function () {
        goTo(activeIndex - 1, "prev");
      });
    }
    if (nextButton) {
      nextButton.addEventListener("click", function () {
        goTo(activeIndex + 1, "next");
      });
    }
    if (toggleButton) {
      toggleButton.addEventListener("click", function () {
        userPaused = !userPaused;
        if (!userPaused) {
          focused = false;
        }
        updateToggle();
        syncAutoplay();
      });
    }

    if (hoverQuery.matches) {
      root.addEventListener("mouseenter", function () {
        hovered = true;
        syncAutoplay();
      });
      root.addEventListener("mouseleave", function () {
        hovered = false;
        syncAutoplay();
      });
    }

    root.addEventListener("focusin", function (event) {
      var keyboardFocus = true;
      try {
        keyboardFocus = !event.target || !event.target.matches || event.target.matches(":focus-visible");
      } catch (error) {}
      focused = keyboardFocus;
      syncAutoplay();
    });
    root.addEventListener("focusout", function (event) {
      if (event.relatedTarget && root.contains(event.relatedTarget)) {
        return;
      }
      focused = false;
      syncAutoplay();
    });

    document.addEventListener("visibilitychange", function () {
      pageVisible = !document.hidden;
      syncAutoplay();
    });

    if ("IntersectionObserver" in window) {
      var observer = new IntersectionObserver(
        function (entries) {
          for (var e = 0; e < entries.length; e++) {
            if (entries[e].target === root) {
              inView = entries[e].isIntersecting;
            }
          }
          syncAutoplay();
        },
        { threshold: 0.2 }
      );
      observer.observe(root);
    }

    function handleMotionChange() {
      if (isReduced()) {
        resetTransient();
      }
      updateToggle();
      syncAutoplay();
    }
    if (typeof reducedQuery.addEventListener === "function") {
      reducedQuery.addEventListener("change", handleMotionChange);
    } else if (typeof reducedQuery.addListener === "function") {
      reducedQuery.addListener(handleMotionChange);
    }

    if (stage) {
      stage.addEventListener("pointerdown", function (event) {
        if (event.pointerType !== "touch" && event.pointerType !== "pen") {
          return;
        }
        if (event.isPrimary === false) {
          return;
        }
        pointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        suppressClick = false;
        try {
          stage.setPointerCapture(event.pointerId);
        } catch (error) {}
      });
      stage.addEventListener("pointerup", function (event) {
        if (!pointer || event.pointerId !== pointer.id) {
          return;
        }
        var dx = event.clientX - pointer.x;
        var dy = event.clientY - pointer.y;
        pointer = null;
        var threshold = Math.max(36, stage.clientWidth * 0.12);
        if (Math.abs(dx) < threshold || Math.abs(dx) <= Math.abs(dy)) {
          return;
        }
        suppressClick = true;
        window.setTimeout(function () {
          suppressClick = false;
        }, 80);
        goTo(activeIndex + (dx < 0 ? 1 : -1), dx < 0 ? "next" : "prev");
      });
      stage.addEventListener("pointercancel", function (event) {
        if (pointer && event.pointerId === pointer.id) {
          pointer = null;
        }
      });
    }

    root.addEventListener(
      "click",
      function (event) {
        if (!suppressClick) {
          return;
        }
        suppressClick = false;
        event.preventDefault();
        event.stopPropagation();
      },
      true
    );

    syncAutoplay();
  }

  var sliders = document.querySelectorAll(SLIDER_SELECTOR);
  for (var n = 0; n < sliders.length; n++) {
    initSlider(sliders[n]);
  }
})();
