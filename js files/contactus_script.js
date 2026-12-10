(function () {
  "use strict";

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

  function setFieldError(input, errEl, msg) {
    if (errEl) errEl.textContent = msg || "";
    if (input) input.classList.toggle("is-invalid", Boolean(msg));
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

  [nameInput, emailInput, phoneInput, subjectInput, messageInput].forEach(function (el) {
    if (!el) return;
    el.addEventListener("input", function () {
      if (el.classList.contains("is-invalid")) {
        validateContactForm();
      }
    });
  });

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    if (statusEl) statusEl.textContent = "";

    if (!validateContactForm()) {
      if (statusEl) statusEl.textContent = "Please check the highlighted fields.";
      return;
    }

    if (statusEl) {
      statusEl.textContent = "Message ready. Connect your backend endpoint to send emails directly.";
    }

    var toastContainer = document.getElementById("toastContainer");
    if (toastContainer) {
      var toast = document.createElement("div");
      toast.className = "toast";
      toast.setAttribute("role", "status");
      toast.textContent = "Contact details validated and ready.";
      toastContainer.appendChild(toast);
      window.setTimeout(function () {
        toast.remove();
      }, 2400);
    }

    form.reset();
  });
})();
