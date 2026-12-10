(function () {
  "use strict";

  var $ = function (selector, context) {
    return (context || document).querySelector(selector);
  };
  var $$ = function (selector, context) {
    return Array.prototype.slice.call(
      (context || document).querySelectorAll(selector),
    );
  };

  /* =========================================
     1. SHOWCASE SLIDES & STACKED WORDS (#manifesto)
     ========================================= */
  var showcaseSlides = $$(".ab-showcase-slides img.slot");
  var showcaseWords = $$(".ab-stack-words span");

  if (showcaseSlides.length > 0 && showcaseWords.length === showcaseSlides.length) {
    var slideIdx = 0;

    function setShowcaseSlide(nextIdx) {
      if (nextIdx === slideIdx) return;
      showcaseSlides[slideIdx].classList.remove("active");
      showcaseWords[slideIdx].classList.remove("active");
      slideIdx = nextIdx;
      showcaseSlides[slideIdx].classList.add("active");
      showcaseWords[slideIdx].classList.add("active");
    }

    showcaseWords[0].classList.add("active");

    var showcaseTimer = window.setInterval(function () {
      setShowcaseSlide((slideIdx + 1) % showcaseSlides.length);
    }, 4200);

    showcaseWords.forEach(function (word, idx) {
      word.addEventListener("mouseenter", function () {
        setShowcaseSlide(idx);
      });
      word.addEventListener("click", function () {
        window.clearInterval(showcaseTimer);
        setShowcaseSlide(idx);
      });
    });
  }

  /* =========================================
     2. MAKERS SLIDESHOW (#makers)
     ========================================= */
  var reel = $(".about-page [data-makers-slideshow]");
  if (reel) {
    var slides = $$(".ab-ppl-aes-slide, .ab-makers-slide", reel);
    var dots = $$("[data-aes-dot]", reel);
    var labelEl = $("[data-aes-label]", reel);
    var prevBtn = $("[data-aes-prev]", reel);
    var nextBtn = $("[data-aes-next]", reel);

    if (slides.length > 0) {
      var idx = slides.findIndex(function (slide) {
        return slide.classList.contains("is-active");
      });
      if (idx < 0) idx = 0;
      var timer = null;

      function renderSlide(next) {
        idx = (next + slides.length) % slides.length;
        slides.forEach(function (slide, i) {
          slide.classList.toggle("is-active", i === idx);
        });
        dots.forEach(function (dot, i) {
          dot.classList.toggle("is-active", i === idx);
        });
        var active = slides[idx];
        if (labelEl && active) {
          labelEl.textContent = active.getAttribute("data-aes-caption") || "";
        }
      }

      function startAuto() {
        window.clearInterval(timer);
        if (slides.length > 1) {
          timer = window.setInterval(function () {
            renderSlide(idx + 1);
          }, 3800);
        }
      }

      dots.forEach(function (dot) {
        dot.addEventListener("click", function () {
          var target = parseInt(dot.getAttribute("data-aes-dot"), 10);
          if (!isNaN(target)) {
            renderSlide(target);
            startAuto();
          }
        });
      });

      if (prevBtn) {
        prevBtn.addEventListener("click", function () {
          renderSlide(idx - 1);
          startAuto();
        });
      }

      if (nextBtn) {
        nextBtn.addEventListener("click", function () {
          renderSlide(idx + 1);
          startAuto();
        });
      }

      renderSlide(idx);
      startAuto();
    }
  }

  /* =========================================
     3. LOCATIONS SCROLL REVEAL (#locations)
     ========================================= */
  var locSection = $(
    ".about-page .ab-locations-section, #locations, [data-locations-reveal]",
  );
  if (locSection) {
    if (locSection.hasAttribute("data-locations-reveal")) {
      if (!("IntersectionObserver" in window)) {
        locSection.classList.add("is-visible");
      } else {
        var sectionObserver = new IntersectionObserver(
          function (entries, obs) {
            entries.forEach(function (entry) {
              if (entry.isIntersecting) {
                entry.target.classList.add("is-visible");
                obs.unobserve(entry.target);
              }
            });
          },
          { threshold: 0.18 },
        );
        sectionObserver.observe(locSection);
      }
    }

    var targets = $$(
      "[data-locations-reveal], .lbl, h2, h3, p, .ab-loc-card, .ab-loc-item, .card, article, .btn, a",
      locSection,
    );
    var items = targets.length ? targets : [locSection];

    items.forEach(function (el, i) {
      el.classList.add("loc-reveal");
      el.style.transitionDelay = Math.min(i * 75, 450) + "ms";
    });

    if (!("IntersectionObserver" in window)) {
      items.forEach(function (el) {
        el.classList.add("is-inview");
      });
    } else {
      var itemObserver = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add("is-inview");
              itemObserver.unobserve(entry.target);
            }
          });
        },
        {
          threshold: 0.14,
          rootMargin: "0px 0px -40px 0px",
        },
      );
      items.forEach(function (el) {
        itemObserver.observe(el);
      });
    }
  }
})();
