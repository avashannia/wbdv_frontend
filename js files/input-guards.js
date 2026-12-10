(function () {
  "use strict";

  var textLimits = {
    name: 120,
    recipient: 120,
    subject: 160,
    email: 190,
    phone: 16,
    postal: 12,
    message: 3000,
    notes: 3000,
    reply: 3000,
    address: 1200,
    city: 120,
    province: 120,
  };

  function isHidden(field) {
    return Boolean(field.closest("[hidden], [aria-hidden='true']"));
  }

  function isTextEntry(field) {
    return /^(text|email|tel|search|url|password)$/.test(field.type) ||
      field.tagName === "TEXTAREA";
  }

  function isPhoneField(field) {
    return field.type === "tel" || /phone|telephone|mobile/i.test(String(field.name || field.id || ""));
  }

  function digitsOnly(value, allowPlus) {
    var raw = String(value || ""),
      digits = raw.replace(/\D/g, "");
    return allowPlus && raw.trim().charAt(0) === "+" ? "+" + digits : digits;
  }

  function defaultLimit(field) {
    var key = String(field.name || field.id || "").toLowerCase();
    var names = Object.keys(textLimits);
    for (var i = 0; i < names.length; i++) {
      if (key.indexOf(names[i]) !== -1) return textLimits[names[i]];
    }
    if (/quantity|(^|_)qty|stock|postal/.test(key)) return 8;
    return 500;
  }

  function limitText(field, value) {
    var max = field.maxLength > 0 ? field.maxLength : defaultLimit(field);
    return value.slice(0, max);
  }

  function errorNode(field) {
    var parent = field.parentElement;
    var id = field.id ? field.id + "-validation-error" : "";
    var node = id ? document.getElementById(id) : null;
    if (!node) {
      node = document.createElement("small");
      node.className = "input-validation-error";
      node.setAttribute("role", "alert");
      if (id) node.id = id;
      field.insertAdjacentElement("afterend", node);
    }
    if (id) {
      var describedBy = (field.getAttribute("aria-describedby") || "")
        .split(/\s+/).filter(Boolean);
      if (describedBy.indexOf(id) === -1) describedBy.push(id);
      field.setAttribute("aria-describedby", describedBy.join(" "));
    }
    if (parent) parent.classList.add("has-input-error");
    return node;
  }

  function showError(field, message) {
    field.setAttribute("aria-invalid", "true");
    field.classList.add("has-input-error");
    errorNode(field).textContent = message;
  }

  function clearError(field) {
    field.removeAttribute("aria-invalid");
    field.classList.remove("has-input-error");
    var id = field.id ? field.id + "-validation-error" : "";
    var node = id ? document.getElementById(id) : null;
    if (node) node.remove();
    if (id) {
      var describedBy = (field.getAttribute("aria-describedby") || "")
        .split(/\s+/).filter(function (value) { return value && value !== id; });
      if (describedBy.length) field.setAttribute("aria-describedby", describedBy.join(" "));
      else field.removeAttribute("aria-describedby");
    }
    if (field.parentElement && !field.parentElement.querySelector(".input-validation-error")) {
      field.parentElement.classList.remove("has-input-error");
    }
    field.setCustomValidity("");
  }

  function showToast(message) {
    var container = document.getElementById("toastContainer");
    if (!container) {
      container = document.createElement("div");
      container.id = "toastContainer";
      container.setAttribute("aria-live", "assertive");
      document.body.appendChild(container);
    }
    var toast = document.createElement("div");
    toast.className = "toast";
    toast.setAttribute("role", "alert");
    toast.textContent = message;
    container.appendChild(toast);
    window.setTimeout(function () { toast.remove(); }, 3200);
  }

  function sanitize(field) {
    var value = field.value;
    if (isPhoneField(field)) {
      var sanitizedPhone = limitText(field, digitsOnly(value, true));
      if (value !== sanitizedPhone) {
        showToast("Phone numbers accept digits only, with an optional leading +.");
        if (typeof navigator !== "undefined" && typeof navigator.vibrate === "function") {
          navigator.vibrate([45, 30, 45]);
        }
      }
      field.value = sanitizedPhone;
      return;
    }
    if (field.name === "card_expiry") {
      var expiryDigits = value.replace(/\D/g, "").slice(0, 4);
      field.value = expiryDigits.length > 2
        ? expiryDigits.slice(0, 2) + "/" + expiryDigits.slice(2)
        : expiryDigits;
      return;
    }
    if (field.type === "number") {
      var decimal = field.getAttribute("step") === "any" ||
        (field.getAttribute("step") || "1").indexOf(".") !== -1;
      var numeric = value.replace(decimal ? /[^\d.]/g : /\D/g, "");
      if (decimal) {
        var dot = numeric.indexOf(".");
        if (dot !== -1) numeric = numeric.slice(0, dot + 1) + numeric.slice(dot + 1).replace(/\./g, "");
      }
      field.value = limitText(field, numeric);
      return;
    }
    if (field.name === "postal_code" || field.inputMode === "numeric") {
      field.value = limitText(field, digitsOnly(value, false));
      return;
    }
    if (field.tagName === "TEXTAREA") {
      value = value.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, "");
    }
    if (/(^|_)(name|full_name|contact_name|recipient_name|auth_name)(_|$)/.test(String(field.name || "").toLowerCase())) {
      value = value.replace(/[^\p{L}\s.'-]/gu, "");
    }
    if (field.type !== "password") field.value = limitText(field, value);
  }

  function validateField(field) {
    if (field.disabled || isHidden(field) || field.type === "hidden") return "";
    if (isTextEntry(field) && field.type !== "password") {
      field.value = field.value.trim();
    }
    field.setCustomValidity("");

    var value = String(field.value || "");
    if (field.required && !value.trim()) return "This field is required.";
    if (field.type === "email" && value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      return "Enter a valid email address.";
    }
    if (isPhoneField(field) && value && !/^\+?[0-9]{7,15}$/.test(value)) {
      return "Use 7 to 15 digits with an optional leading +.";
    }
    if (field.name === "postal_code" && value && !/^[0-9]{3,12}$/.test(value)) {
      return "Use 3 to 12 digits.";
    }

    var key = String(field.name || field.id || "").toLowerCase();
    if (value && /(name|subject|address|city|province|recipient|message|notes|reply)/.test(key) && value.length < 2) {
      return "Enter at least 2 characters.";
    }
    if (!field.checkValidity()) return field.validationMessage || "Check this field.";
    return "";
  }

  document.addEventListener("input", function (event) {
    var field = event.target;
    if (!field || !/^(INPUT|TEXTAREA)$/.test(field.tagName)) return;
    sanitize(field);
    clearError(field);
  });

  document.addEventListener("blur", function (event) {
    var field = event.target;
    if (field && /^(INPUT|TEXTAREA)$/.test(field.tagName) && field.type !== "password") {
      field.value = field.value.trim();
    }
  }, true);

  document.addEventListener("invalid", function (event) {
    var field = event.target;
    if (!field || !/^(INPUT|TEXTAREA|SELECT)$/.test(field.tagName) || isHidden(field)) return;
    event.preventDefault();
    showError(field, field.validationMessage || "Check this field.");
  }, true);

  document.addEventListener("submit", function (event) {
    var form = event.target;
    if (!form || form.tagName !== "FORM") return;
    var fields = Array.prototype.slice.call(form.querySelectorAll("input,textarea,select"));
    for (var i = 0; i < fields.length; i++) {
      var field = fields[i];
      clearError(field);
      var message = validateField(field);
      if (message) {
        event.preventDefault();
        showError(field, message);
        showToast(message);
        field.focus();
        event.stopImmediatePropagation();
        return;
      }
    }
  }, true);
})();
