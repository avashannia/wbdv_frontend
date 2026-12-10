(function () {
  "use strict";

  /* =========================================
     DROPDOWN 
     ========================================= */
  var curDropdown = document.querySelector("#nav .ctl .dd");
  if (curDropdown) {
    var oldCurBtn = curDropdown.querySelector(".cur");
    if (oldCurBtn) {
      var cleanCurBtn = oldCurBtn.cloneNode(true);
      oldCurBtn.parentNode.replaceChild(cleanCurBtn, oldCurBtn);

      cleanCurBtn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        var willOpen = !curDropdown.classList.contains("open");
        document.querySelectorAll("#nav .dd.open").forEach(function (dd) {
          dd.classList.remove("open");
          var btn = dd.querySelector("button");
          if (btn) btn.setAttribute("aria-expanded", "false");
        });
        curDropdown.classList.toggle("open", willOpen);
        cleanCurBtn.setAttribute("aria-expanded", String(willOpen));
      });

      curDropdown.addEventListener("mouseenter", function () {
        if (window.innerWidth > 900) {
          curDropdown.classList.add("open");
          cleanCurBtn.setAttribute("aria-expanded", "true");
        }
      });

      curDropdown.addEventListener("mouseleave", function () {
        if (window.innerWidth > 900) {
          curDropdown.classList.remove("open");
          cleanCurBtn.setAttribute("aria-expanded", "false");
        }
      });
    }
  }

  /* =========================================
     CONTACT FORM VALIDATION
     ========================================= */
  var form = document.getElementById("contactForm");
  if (!form) return;

  var nameInput = document.getElementById("cuName");
  var emailInput = document.getElementById("cuEmail");
  var phoneInput = document.getElementById("cuPhone");
  var subjectInput = document.getElementById("cuSubject");
  var messageInput = document.getElementById("cuMessage");
  var statusEl = document.getElementById("cuStatus");

  var nameErr = document.getElementById("cuNameErr");
  var emailErr = document.getElementById("cuEmailErr");
  var phoneErr = document.getElementById("cuPhoneErr");
  var subjectErr = document.getElementById("cuSubjectErr");
  var messageErr = document.getElementById("cuMessageErr");

  var toastHideTimer = null;

  var CURRENCY_PHONE_PATTERNS = {
    PHP: {
      maxDigits: 11,
      maxLength: 19,
      ph: "XXXX - XXX - XXXX",
      format: function (d) {
        if (d.length <= 4) return d;
        if (d.length <= 7) return d.slice(0, 4) + " - " + d.slice(4);
        return d.slice(0, 4) + " - " + d.slice(4, 7) + " - " + d.slice(7, 11);
      },
    },
    USD: {
      maxDigits: 10,
      maxLength: 16,
      ph: "XXX - XXX - XXXX",
      format: function (d) {
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + " - " + d.slice(3);
        return d.slice(0, 3) + " - " + d.slice(3, 6) + " - " + d.slice(6, 10);
      },
    },
    EUR: {
      maxDigits: 11,
      maxLength: 17,
      ph: "XXXXX - XXXXXX",
      format: function (d) {
        if (d.length <= 5) return d;
        return d.slice(0, 5) + " - " + d.slice(5, 11);
      },
    },
  };

  var activeRule = CURRENCY_PHONE_PATTERNS.PHP;

  var fieldPairs = [
    { input: nameInput, err: nameErr },
    { input: emailInput, err: emailErr },
    { input: phoneInput, err: phoneErr },
    { input: subjectInput, err: subjectErr },
    { input: messageInput, err: messageErr },
  ];

  function sanitizeName(value) {
    return String(value || "")
      .replace(/\d+/g, "")
      .replace(/[^\p{L}\s.'-]/gu, "");
  }

  function extractDigits(value, maxDigits) {
    return String(value || "").replace(/\D+/g, "").slice(0, maxDigits);
  }

  function formatPhoneValue(value, rule) {
    var raw = String(value || "").trim(),
      international = raw.charAt(0) === "+",
      digits = extractDigits(raw, rule.maxDigits);
    return (international ? "+" : "") + rule.format(digits);
  }

  function applyPhoneRule(rule, shouldFormat) {
    if (!rule) return;
    activeRule = rule;

    if (phoneInput) {
      phoneInput.maxLength = rule.maxLength + 1;
      phoneInput.placeholder = rule.ph;
      if (shouldFormat) {
        phoneInput.value = formatPhoneValue(phoneInput.value, rule);
      }
    }
  }

  function getCurrentCurrency() {
    try {
      var saved = localStorage.getItem("cssp-cur");
      if (saved && CURRENCY_PHONE_PATTERNS[saved]) return saved;
    } catch (e) {}
    var codeEl = document.getElementById("curCode");
    var domCur = codeEl
      ? String(codeEl.textContent || "").trim().toUpperCase()
      : "PHP";
    return CURRENCY_PHONE_PATTERNS[domCur] ? domCur : "PHP";
  }

  function syncPhoneWithCurrency(shouldFormat) {
    var cur = getCurrentCurrency();
    applyPhoneRule(
      CURRENCY_PHONE_PATTERNS[cur] || CURRENCY_PHONE_PATTERNS.PHP,
      shouldFormat
    );
  }

  function showNotification(message, isError) {
    var toastContainer = document.getElementById("toastContainer");
    if (!toastContainer) {
      toastContainer = document.createElement("div");
      toastContainer.id = "toastContainer";
      toastContainer.setAttribute("aria-live", "polite");
      document.body.appendChild(toastContainer);
    }

    window.clearTimeout(toastHideTimer);
    toastContainer.replaceChildren();

    var toast = document.createElement("div");
    toast.className = "toast";
    toast.setAttribute("role", isError ? "alert" : "status");

    var icon = document.createElement("i");
    icon.className = isError
      ? "fa-solid fa-triangle-exclamation"
      : "fa-solid fa-circle-check";
    icon.setAttribute("aria-hidden", "true");

    var text = document.createElement("span");
    text.textContent = message;

    toast.appendChild(icon);
    toast.appendChild(text);
    toastContainer.appendChild(toast);

    toastHideTimer = window.setTimeout(function () {
      toast.remove();
    }, 3200);
  }

  function triggerShake(input) {
    if (!input) return;
    input.classList.remove("cu-shake");
    void input.offsetWidth;
    input.classList.add("cu-shake");
  }

  function renderErrorContent(errEl, msg) {
    if (!errEl) return;
    errEl.replaceChildren();
    if (!msg) return;

    var icon = document.createElement("i");
    icon.className = "fa-solid fa-circle-exclamation";
    icon.setAttribute("aria-hidden", "true");

    var text = document.createElement("span");
    text.textContent = " " + msg;

    errEl.appendChild(icon);
    errEl.appendChild(text);
  }

  function setFieldError(input, errEl, msg) {
    renderErrorContent(errEl, msg);
    if (input) {
      input.classList.toggle("is-invalid", Boolean(msg));
      if (msg) {
        triggerShake(input);
      } else {
        input.classList.remove("cu-shake");
      }
    }
  }

  syncPhoneWithCurrency(false);

  Array.prototype.slice
    .call(document.querySelectorAll("[data-cur]"))
    .forEach(function (btn) {
      btn.addEventListener("click", function () {
        var chosen = String(btn.getAttribute("data-cur") || "").toUpperCase();
        if (CURRENCY_PHONE_PATTERNS[chosen]) {
          applyPhoneRule(CURRENCY_PHONE_PATTERNS[chosen], true);
          if (
            phoneInput &&
            phoneInput.classList.contains("is-invalid") &&
            extractDigits(phoneInput.value, activeRule.maxDigits)
          ) {
            setFieldError(phoneInput, phoneErr, "");
          }
        }
      });
    });

  window.addEventListener("storage", function (e) {
    if (e.key === "cssp-cur") {
      syncPhoneWithCurrency(true);
    }
  });

  var curCodeEl = document.getElementById("curCode");
  if (curCodeEl && typeof MutationObserver !== "undefined") {
    new MutationObserver(function () {
      syncPhoneWithCurrency(true);
    }).observe(curCodeEl, { childList: true, characterData: true, subtree: true });
  }

  if (nameInput) {
    nameInput.addEventListener("input", function () {
      var cleaned = sanitizeName(nameInput.value);
      if (nameInput.value !== cleaned) {
        nameInput.value = cleaned;
      }
      if (nameInput.classList.contains("is-invalid") && cleaned.trim()) {
        setFieldError(nameInput, nameErr, "");
      }
    });
  }

  if (phoneInput) {
    phoneInput.addEventListener("input", function () {
      var formatted = formatPhoneValue(phoneInput.value, activeRule);
      if (phoneInput.value !== formatted) {
        phoneInput.value = formatted;
      }
      var digits = extractDigits(formatted, activeRule.maxDigits);
      if (phoneInput.classList.contains("is-invalid") && digits) {
        setFieldError(phoneInput, phoneErr, "");
      }
    });
  }

  function validateContactForm() {
    var valid = true;

    var cleanedName = nameInput ? sanitizeName(nameInput.value).trim() : "";
    if (nameInput) nameInput.value = cleanedName;

    if (cleanedName.length < 2) {
      setFieldError(nameInput, nameErr, "Enter your name using at least 2 characters.");
      valid = false;
    } else {
      setFieldError(nameInput, nameErr, "");
    }

    var emailVal = emailInput ? emailInput.value.trim() : "";
    if (!emailVal || !/^\S+@\S+\.\S+$/.test(emailVal)) {
      setFieldError(emailInput, emailErr, "Please enter a valid email address.");
      valid = false;
    } else {
      setFieldError(emailInput, emailErr, "");
    }

    var digits = phoneInput
      ? extractDigits(phoneInput.value, activeRule.maxDigits)
      : "";
    if (phoneInput) {
      phoneInput.value = formatPhoneValue(phoneInput.value, activeRule);
    }
    if (!digits) {
      setFieldError(phoneInput, phoneErr, "Please enter your phone number.");
      valid = false;
    } else if (!new RegExp("^\\d{7," + activeRule.maxDigits + "}$").test(digits)) {
      setFieldError(
        phoneInput,
        phoneErr,
        "Use 7 to " + activeRule.maxDigits + " digits."
      );
      valid = false;
    } else {
      setFieldError(phoneInput, phoneErr, "");
    }

    var subjectVal = subjectInput ? subjectInput.value.trim() : "";
    if (subjectVal.length < 3 || subjectVal.length > 160) {
      setFieldError(subjectInput, subjectErr, "Enter a subject using 3 to 160 characters.");
      valid = false;
    } else {
      setFieldError(subjectInput, subjectErr, "");
    }

    var msgVal = messageInput ? messageInput.value.trim() : "";
    var phonePrefix = phoneInput ? "Phone: " + phoneInput.value.trim() + "\n\n" : "";
    if (msgVal.length < 3 || msgVal.length + phonePrefix.length > 3000) {
      setFieldError(messageInput, messageErr, msgVal.length < 3
        ? "Enter a message using at least 3 characters."
        : "Keep the message and phone details within 3,000 characters.");
      valid = false;
    } else {
      setFieldError(messageInput, messageErr, "");
    }

    return valid;
  }

  fieldPairs.forEach(function (pair) {
    if (!pair.input) return;

    pair.input.addEventListener("focus", function () {
      setFieldError(pair.input, pair.err, "");
    });

    pair.input.addEventListener("input", function () {
      if (pair.input === nameInput) return;
      if (pair.input.classList.contains("is-invalid")) {
        setFieldError(pair.input, pair.err, "");
      }
    });
  });

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    if (statusEl) statusEl.textContent = "";

    if (!validateContactForm()) {
      showNotification("Please check the highlighted fields!", true);
      return;
    }

    var submitButton = form.querySelector('button[type="submit"]'),
      phone = phoneInput ? phoneInput.value.trim() : "",
      message = messageInput.value.trim(),
      payload = {
        action: "create",
        category: "contact",
        name: nameInput.value.trim(),
        email: emailInput.value.trim(),
        subject: subjectInput.value.trim(),
        message: (phone ? "Phone: " + phone + "\n\n" : "") + message,
      };
    if (submitButton) submitButton.disabled = true;
    if (statusEl) statusEl.textContent = "Sending your message…";

    fetch("./api/auth.php?action=session", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    })
      .then(function (response) {
        return response.json().then(function (result) {
          if (!response.ok) throw new Error(result.error || "Could not verify the session.");
          return result;
        });
      })
      .then(function (session) {
        payload.csrf_token = session.csrf_token || "";
        return fetch("./api/support.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { Accept: "application/json", "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });
      })
      .then(function (response) {
        return response.json().then(function (result) {
          if (!response.ok) throw new Error(result.error || "Your message could not be sent.");
          return result;
        });
      })
      .then(function () {
        if (statusEl) statusEl.textContent = "Your message was sent to CSSP.";
        showNotification("Message sent to CSSP's admin inbox.", false);
        form.reset();
        syncPhoneWithCurrency(false);
      })
      .catch(function (error) {
        if (statusEl) statusEl.textContent = error.message;
        showNotification(error.message, true);
      })
      .finally(function () {
        if (submitButton) submitButton.disabled = false;
      });
  });
})();
