(function () {
  "use strict";

  function isHidden(field) {
    return Boolean(field.closest("[hidden], [aria-hidden='true']"));
  }
  function digitsOnly(value, allowPlus) {
    var digits = String(value || "").replace(/\D/g, "");
    return allowPlus && String(value || "").trim().charAt(0) === "+" ? "+" + digits : digits;
  }
  document.addEventListener("input", function (event) {
    var field = event.target;
    if (!field || !/^(INPUT|TEXTAREA)$/.test(field.tagName)) return;
    if (field.type === "tel") {
      field.value = digitsOnly(field.value, true).slice(0, 16);
    } else if (field.inputMode === "numeric" && field.name !== "card_expiry") {
      field.value = digitsOnly(field.value, false).slice(0, field.maxLength > 0 ? field.maxLength : 20);
    } else if (field.tagName === "TEXTAREA") {
      field.value = field.value.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, "");
    }
  });

  document.addEventListener("submit", function (event) {
    var form = event.target;
    if (!form || form.tagName !== "FORM") return;
    var fields = Array.prototype.slice.call(form.querySelectorAll("input,textarea,select"));
    for (var i = 0; i < fields.length; i++) {
      var field = fields[i];
      if (field.disabled || isHidden(field) || field.type === "password") continue;
      if (field.type === "text" || field.type === "email" || field.type === "tel" || field.tagName === "TEXTAREA") {
        field.value = field.value.trim();
      }
      field.setCustomValidity("");
      if (field.required && !field.value.trim()) {
        field.setCustomValidity("This field is required.");
      } else if (field.type === "email" && field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
        field.setCustomValidity("Enter a valid email address.");
      } else if (field.type === "tel" && field.value && !/^\+?[0-9]{7,15}$/.test(field.value)) {
        field.setCustomValidity("Use 7 to 15 digits with an optional leading +.");
      }
      if (!field.checkValidity()) {
        event.preventDefault();
        field.reportValidity();
        event.stopImmediatePropagation();
        return;
      }
    }
  }, true);
})();
