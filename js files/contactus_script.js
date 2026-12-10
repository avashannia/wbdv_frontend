(function () {
  "use strict";

  /* =========================================
     FIX CURRENCY DROPDOWN CONFLICT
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
     CONTACT FORM VALIDATION & TOAST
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
  var toastRemoveTimer = null;

  var fieldPairs = [
    { input: nameInput, err: nameErr },
    { input: emailInput, err: emailErr },
    { input: phoneInput, err: phoneErr },
    { input: subjectInput, err: subjectErr },
    { input: messageInput, err: messageErr },
  ];

  function showNotification(message, isError) {
    var toastContainer = document.getElementById("toastContainer");
    if (!toastContainer) {
      toastContainer = document.createElement("div");
      toastContainer.id = "toastContainer";
      toastContainer.setAttribute("aria-live", "polite");
      document.body.appendChild(toastContainer);
    }

    window.clearTimeout(toastHideTimer);
    window.clearTimeout(toastRemoveTimer);
    toastContainer.replaceChildren();

    var toast = document.createElement("div");
    toast.className = isError ? "cu-toast" : "cu-toast is-success";
    toast.setAttribute("role", "status");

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
      toast.classList.add("cu-toast-hide");
      toastRemoveTimer = window.setTimeout(function () {
        toast.remove();
      }, 240);
    }, 2600);
  }

  function triggerShake(input) {
    if (!input) return;
    input.classList.remove("cu-shake");
    void input.offsetWidth;
    input.classList.add("cu-shake");
  }

  function setFieldError(input, errEl, msg) {
    if (errEl) errEl.textContent = msg || "";
    if (input) {
      input.classList.toggle("is-invalid", Boolean(msg));
      if (msg) {
        triggerShake(input);
      } else {
        input.classList.remove("cu-shake");
      }
    }
  }

  function validateContactForm() {
    var valid = true;

    var nameVal = nameInput ? nameInput.value.trim() : "";
    if (!nameVal) {
      setFieldError(nameInput, nameErr, "Please enter your full name.");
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

    var phoneVal = phoneInput ? phoneInput.value.trim() : "";
    if (phoneVal && !/^[+\d\s()-]{7,20}$/.test(phoneVal)) {
      setFieldError(phoneInput, phoneErr, "Please enter a valid phone number.");
      valid = false;
    } else {
      setFieldError(phoneInput, phoneErr, "");
    }

    var subjectVal = subjectInput ? subjectInput.value.trim() : "";
    if (!subjectVal) {
      setFieldError(subjectInput, subjectErr, "Please enter a subject.");
      valid = false;
    } else {
      setFieldError(subjectInput, subjectErr, "");
    }

    var msgVal = messageInput ? messageInput.value.trim() : "";
    if (!msgVal) {
      setFieldError(messageInput, messageErr, "Please enter your message.");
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

    showNotification("Message sent! We will get back to you soon.", false);
    form.reset();
  });
})();
