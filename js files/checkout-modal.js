(function () {
  "use strict";
  var   rates = { PHP: 1, USD: 0.0172, EUR: 0.0159 },
    currencies = { PH: "PHP", US: "USD", DE: "EUR", FR: "EUR", ES: "EUR", IT: "EUR", NL: "EUR", BE: "EUR", AT: "EUR", PT: "EUR", IE: "EUR", GR: "EUR" },
  countryNames = { PH: "Philippines", US: "United States", DE: "Germany", FR: "France", ES: "Spain", IT: "Italy", NL: "Netherlands", BE: "Belgium", AT: "Austria", PT: "Portugal", IE: "Ireland", GR: "Greece" },
    form, step = 1, user = null, csrf = "", authMode = "login", lastReceipt = null,
    accountLoginOnly = false, accountCsrf = "", savedAddresses = [],
    savedPaymentMethods = [], hasPreviousOrder = false, activeSavedPayment = null;

  function makeCheckout() {
    var existing = document.getElementById("checkoutForm");
    if (existing && existing.dataset.checkoutVersion === "2") return;
    if (existing) {
      var oldOverlay = document.getElementById("checkout");
      if (oldOverlay) oldOverlay.remove();
    }
    var overlay = document.createElement("div");
    overlay.className = "ov";
    overlay.id = "checkout";
    overlay.innerHTML =
      '<form class="box checkout-form cssp-checkout" id="checkoutForm" data-checkout-version="2" novalidate>' +
      '<button type="button" class="ib x" data-close aria-label="Close checkout">×</button><span class="drawer-kicker">SECURE CHECKOUT</span>' +
      '<h3 id="checkoutTitle">Sign in to continue</h3><p class="checkout-progress" id="checkoutProgress"></p>' +
      '<div class="checkout-step" data-checkout-step="1"><p id="checkoutAccount">Sign in or create an account before placing an order.</p><p class="checkout-payment-note">Online orders are limited to 20 units. For 21 or more, use Request a Quote.</p>' +
      '<div class="checkout-auth-tabs"><button type="button" class="is-active" data-auth-mode="login">Log in</button><button type="button" data-auth-mode="register">Create account</button></div>' +
      '<label class="checkout-register-field" hidden>Full name<input name="auth_name" autocomplete="name" maxlength="120"></label>' +
      '<label>Email<input name="auth_email" type="email" autocomplete="email"></label><label>Password<input name="auth_password" type="password" autocomplete="current-password"></label>' +
      '<button class="pill" type="button" id="checkoutAuthSubmit">Log in</button><p class="checkout-error" id="checkoutAuthError"></p></div>' +
      '<div class="checkout-step" data-checkout-step="2" hidden><div class="checkout-fields"><label>Full name<input id="checkoutName" name="full_name" maxlength="120" required></label><label>Email<input id="checkoutEmail" name="email" type="email" maxlength="190" required></label><label>Phone<input id="checkoutPhone" name="phone" type="tel" inputmode="tel" required></label></div></div>' +
      '<div class="checkout-step" data-checkout-step="3" hidden><label id="checkoutSavedAddressWrap" hidden>Would you like to use a saved address?<select id="checkoutSavedAddress"><option value="">Enter a new address</option></select></label><label>Country<select id="checkoutCountry" name="country"><option value="PH">Philippines (PHP)</option><option value="US">United States (USD)</option><option value="DE">Germany (EUR)</option><option value="FR">France (EUR)</option><option value="ES">Spain (EUR)</option><option value="IT">Italy (EUR)</option><option value="NL">Netherlands (EUR)</option><option value="BE">Belgium (EUR)</option><option value="AT">Austria (EUR)</option><option value="PT">Portugal (EUR)</option><option value="IE">Ireland (EUR)</option><option value="GR">Greece (EUR)</option></select></label>' +
      '<div class="checkout-fields"><label>City / location<input id="checkoutCity" name="city" list="checkoutCityOptions" required><datalist id="checkoutCityOptions"></datalist></label><label>Province / region<input id="checkoutProvince" name="province" required></label><label>Postal code<input id="checkoutPostal" name="postal_code" inputmode="numeric" pattern="[0-9]{3,12}" required></label></div><label>Street address<textarea id="checkoutAddress" name="address" required></textarea></label>' +
      '<label class="checkout-check"><input id="checkoutSaveAddress" type="checkbox" checked> Save this address to my account after the order</label></div>' +
      '<div class="checkout-step" data-checkout-step="4" hidden><p class="checkout-fee-note">Delivery is simulated, not a carrier quote; actual delivery fees may differ.</p><p>Simulated delivery fee: <strong id="checkoutFee"></strong></p><label>Payment method<select id="checkoutPayment" name="payment_method"></select></label>' +
      '<label id="checkoutSavedPaymentWrap" hidden>Use a saved payment method<select id="checkoutSavedPayment"><option value="">Enter payment details</option></select></label>' +
      '<div class="checkout-wallet-fields" id="checkoutWalletFields" hidden><label id="checkoutWalletIdentifierTypeLabel">Account type<select id="checkoutWalletIdentifierType"><option value="mobile">Mobile number</option><option value="email">Email address</option></select></label><label id="checkoutWalletAccountLabel">Wallet account<input id="checkoutWalletAccount" name="wallet_account" autocomplete="off"></label></div>' +
      '<div class="checkout-card-fields" id="checkoutCardFields" hidden><label>Card number<input id="checkoutCardNumber" name="card_number" inputmode="numeric" maxlength="19"></label><label>Expiry (MM/YY)<input id="checkoutCardExpiry" name="card_expiry" inputmode="numeric" maxlength="5"></label><label>Security code (simulation only)<input id="checkoutCardCvv" name="card_cvv" type="password" inputmode="numeric" maxlength="4"></label></div>' +
      '<p class="checkout-saved-card" id="checkoutSavedCardNote" hidden></p>' +
      '<label class="checkout-check" id="checkoutAuthorizeWrap" hidden><input id="checkoutPaymentAuthorized" type="checkbox"> <span id="checkoutAuthorizeText">Confirm simulated payment authorization</span></label>' +
      '<label class="checkout-check" id="checkoutCodWrap" hidden><input id="checkoutCodConfirmed" type="checkbox"> I confirm this Cash on Delivery order and will pay upon delivery</label>' +
      '<label class="checkout-check" id="checkoutSavePaymentWrap" hidden><input id="checkoutSavePayment" type="checkbox" checked> Save this simulated payment method to my account</label>' +
      '<p class="checkout-payment-note">No real payment is processed. Never enter a wallet password, PIN, OTP or real card security code. Full card numbers and security codes are never sent or saved.</p></div>' +
      '<div class="checkout-step" data-checkout-step="5" hidden><div id="checkoutSummary" class="checkout-summary"></div><label>Message / notes to owner<textarea id="checkoutNotes" name="notes" maxlength="1000"></textarea></label><p class="checkout-payment-note">Your note will be attached to the order and sent to the admin inbox.</p></div>' +
      '<div class="checkout-step" data-checkout-step="6" hidden><div id="checkoutReceipt" class="checkout-receipt"></div><button type="button" class="pill" id="downloadReceipt">Download PDF Receipt</button></div>' +
      '<div class="err checkout-error" id="checkoutError"></div><div class="checkout-actions"><button class="pill o" type="button" id="checkoutBack" hidden>Back</button><button class="pill" type="button" id="checkoutNext">Next</button><button class="pill o" type="button" id="checkoutClose" data-close hidden>Close</button></div></form>';
    document.body.appendChild(overlay);
  }

  function $(selector, root) { return (root || document).querySelector(selector); }
  function esc(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }
  function money(amount, currency) {
    var symbol = { PHP: "₱", USD: "$", EUR: "€" }[currency] || currency + " ";
    return symbol + Number(amount || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function cart() {
    return window.CSSPShop
      ? window.CSSPShop.cart().filter(function (item) { return item.selected !== false; })
      : [];
  }
  function selectedUnits() {
    return cart().reduce(function (sum, item) { return sum + Number(item.quantity || 0); }, 0);
  }
  function openQuoteForLargeOrder() {
    notify("Online checkout is limited to 20 units. Opening Request a Quote for larger orders.");
    var quoteButton = document.querySelector('#drawer [data-open="quote"]') ||
      document.querySelector('[data-open="quote"]');
    if ($("#checkout") && $("#checkout").classList.contains("open")) close();
    if (quoteButton) window.setTimeout(function () { quoteButton.click(); }, 120);
  }
  function subtotal() {
    return cart().reduce(function (sum, item) { return sum + item.price * item.quantity; }, 0);
  }
  function selectedCountry() { return $("#checkoutCountry").value; }
  function selectedCurrency() { return currencies[selectedCountry()] || "PHP"; }
  function fee() { return selectedCountry() === "PH" ? 5 : 20; }
  function voucherTotals() {
    var sub = subtotal(), currency = selectedCurrency(), discountPHP = 0, code = "";
    if (window.CSSPShop) {
      var picked = window.CSSPShop.totals();
      code = picked.code || "";
      discountPHP = picked.discount || 0;
    }
    return { sub: sub * rates[currency], discount: discountPHP * rates[currency], code: code, total: Math.max(0, sub * rates[currency] - discountPHP * rates[currency] + fee()) };
  }
  function showStep(next) {
    step = next;
    form.querySelectorAll("[data-checkout-step]").forEach(function (panel) {
      panel.hidden = Number(panel.dataset.checkoutStep) !== step;
    });
    var titles = ["", "Sign in to continue", "Your information", "Shipping details", "Delivery & payment", "Review your order", "Order confirmed"];
    $("#checkoutTitle").textContent = titles[step];
    $("#checkoutProgress").textContent = step === 6 ? "Complete" : "Step " + step + " of 5";
    $("#checkoutBack").hidden = step <= 2 || step >= 6;
    $("#checkoutNext").hidden = step === 1 || step >= 6;
    $("#checkoutClose").hidden = step !== 6;
    $("#checkoutNext").textContent = step === 5 ? "Place order" : "Next";
    $("#checkoutError").textContent = "";
    if (step === 4) refreshPaymentOptions();
    if (step === 5) renderSummary();
  }
  async function getJson(url, options) {
    var response = await fetch(url, Object.assign({
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    }, options || {}));
    var result;
    try { result = await response.json(); }
    catch (error) { throw new Error("The server returned an invalid response."); }
    if (!response.ok) {
      var err = new Error(result.error || "The request could not be completed.");
      err.status = response.status;
      throw err;
    }
    return result;
  }
  async function refreshSession() {
    var session = await getJson("./api/auth.php?action=session");
    user = session.authenticated ? session.user : null;
    csrf = session.csrf_token || "";
    if (user && (user.role === "owner" || user.role === "admin")) {
      window.location.href = "./dashboard.php";
      return false;
    }
    return true;
  }
  async function loadAccountData() {
    if (!user) {
      accountCsrf = "";
      savedAddresses = [];
      savedPaymentMethods = [];
      hasPreviousOrder = false;
      return;
    }
    var data = await getJson("./account-data-api.php");
    accountCsrf = data.csrf_token || "";
    hasPreviousOrder = Boolean(data.has_order);
    savedAddresses = Array.isArray(data.addresses) ? data.addresses : [];
    savedPaymentMethods = Array.isArray(data.payment_methods) ? data.payment_methods : [];
    renderSavedAddresses();
  }
  function renderSavedAddresses() {
    var wrap = $("#checkoutSavedAddressWrap"),
      select = $("#checkoutSavedAddress");
    if (!wrap || !select) return;
    select.replaceChildren();
    var empty = document.createElement("option");
    empty.value = "";
    empty.textContent = "Enter a new address";
    select.appendChild(empty);
    savedAddresses.forEach(function (address) {
      var option = document.createElement("option");
      option.value = String(address.id);
      option.textContent = (address.label || address.recipient || "Saved address") + " · " +
        [address.city, address.province].filter(Boolean).join(", ");
      select.appendChild(option);
    });
    wrap.hidden = !hasPreviousOrder || savedAddresses.length === 0;
  }
  function applySavedAddress() {
    var address = savedAddresses.find(function (item) {
      return String(item.id) === $("#checkoutSavedAddress").value;
    });
    if (!address) return;
    var countryValue = String(address.country || ""),
      country = countryNames[countryValue.toUpperCase()]
        ? countryValue.toUpperCase()
        : Object.keys(countryNames).find(function (code) {
          return countryNames[code].toLowerCase() === countryValue.toLowerCase();
        });
    $("#checkoutName").value = address.recipient || $("#checkoutName").value;
    $("#checkoutPhone").value = address.phone || $("#checkoutPhone").value;
    $("#checkoutCity").value = address.city || "";
    $("#checkoutProvince").value = address.province || "";
    $("#checkoutPostal").value = address.postal || "";
    $("#checkoutAddress").value = [address.line1, address.line2].filter(Boolean).join(", ");
    if (country) {
      $("#checkoutCountry").value = country;
      loadCities(country);
    }
  }
  function syncUserFields() {
    if (!user) return;
    $("#checkoutName").value = user.full_name || "";
    $("#checkoutEmail").value = user.email || "";
    $("#checkoutPhone").value = user.phone || "";
    $("#checkoutAccount").textContent = "Signed in as " + user.full_name + " (" + user.email + ").";
  }
  function open() {
    accountLoginOnly = false;
    var allLines = window.CSSPShop ? window.CSSPShop.cart() : [];
    var lines = cart();
    if (!allLines.length) return notify("Add a product to your cart before checking out.");
    if (!lines.length) return notify("Select at least one item to continue to checkout.");
    if (lines.some(function (item) { return !item.sku || !item.size; })) return notify("Remove quote-only items from your cart before online checkout.");
    if (selectedUnits() > 20) return openQuoteForLargeOrder();
    refreshSession().then(function (ready) {
      if (!ready) return;
      return loadAccountData().catch(function (error) {
        accountCsrf = "";
        savedAddresses = [];
        savedPaymentMethods = [];
        hasPreviousOrder = false;
        notify("Saved checkout details could not be loaded: " + error.message);
      }).then(function () {
        form.reset();
        activeSavedPayment = null;
        $("#checkoutError").textContent = "";
        $("#checkoutAuthError").textContent = "";
        var currency = window.CSSPShop ? window.CSSPShop.curr() : "PHP";
        $("#checkoutCountry").value = currency === "USD" ? "US" : currency === "EUR" ? "DE" : "PH";
        loadCities($("#checkoutCountry").value);
        renderSavedAddresses();
        syncUserFields();
        showStep(user ? 2 : 1);
        var drawer = document.getElementById("drawer"),
          scrims = document.querySelectorAll("#cartScrim,.cart-scrim,.cart-backdrop");
        if (drawer) {
          drawer.classList.remove("open");
          drawer.setAttribute("aria-hidden", "true");
        }
        scrims.forEach(function (scrim) {
          scrim.classList.remove("open");
          scrim.setAttribute("aria-hidden", "true");
        });
        $("#checkout").classList.add("open");
        $("#checkout").setAttribute("aria-hidden", "false");
        document.body.classList.add("modal-open");
      });
    }).catch(function (error) { notify(error.message); });
  }
  function openLogin() {
    accountLoginOnly = true;
    refreshSession().then(function (ready) {
      if (!ready) return;
      if (user) {
        window.location.href = "./account.php";
        return;
      }
      form.reset();
      $("#checkoutAuthError").textContent = "";
      setAuthMode("login");
      showStep(1);
      $("#checkout").classList.add("open");
      $("#checkout").setAttribute("aria-hidden", "false");
      document.body.classList.add("modal-open");
      window.setTimeout(function () { $('input[name="auth_email"]', form).focus(); }, 100);
    }).catch(function (error) { notify(error.message); });
  }
  function close() {
    $("#checkout").classList.remove("open");
    $("#checkout").setAttribute("aria-hidden", "true");
    document.body.classList.remove("modal-open");
  }
  function notify(message) {
    var el = document.getElementById("toastContainer");
    if (!el) {
      el = document.createElement("div");
      el.id = "toastContainer";
      document.body.appendChild(el);
    }
    var toast = document.createElement("div");
    toast.className = "toast";
    toast.setAttribute("role", "alert");
    toast.textContent = message;
    el.appendChild(toast);
    window.setTimeout(function () { toast.remove(); }, 3200);
  }
  function validateStep() {
    var panel = $('[data-checkout-step="' + step + '"]', form),
      fields = Array.prototype.slice.call(panel.querySelectorAll("input[required], select[required], textarea[required]"));
    for (var i = 0; i < fields.length; i++) {
      var field = fields[i], value = field.type === "checkbox"
        ? (field.checked ? "checked" : "")
        : field.value.trim();
      field.setCustomValidity("");
      if (!value) field.setCustomValidity("This field is required.");
      else if (field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) field.setCustomValidity("Enter a valid email address.");
      else if (field.name === "phone" && !/^\+?[0-9]{7,15}$/.test(value)) field.setCustomValidity("Use 7 to 15 digits, with an optional leading +.");
      else if (field.name === "postal_code" && !/^[0-9]{3,12}$/.test(value)) field.setCustomValidity("Use 3 to 12 digits.");
      else if ((field.name === "full_name" || field.name === "city" || field.name === "province" || field.name === "address") && value.length < 2) field.setCustomValidity("Enter at least 2 characters.");
      if (!field.checkValidity()) {
        var fieldMessage = field.validationMessage || "Please check this field.";
        field.reportValidity();
        notify(fieldMessage);
        return false;
      }
    }
    if (step === 4) {
      var method = $("#checkoutPayment").value,
        wallet = $("#checkoutWalletAccount").value.trim(),
        walletType = $("#checkoutWalletIdentifierType").value,
        savedCard = activeSavedPayment && activeSavedPayment.method === "card";
      if ((method === "gcash" || method === "maya") &&
          (method === "gcash" || walletType === "mobile"
            ? !/^\+?[0-9]{7,15}$/.test(wallet)
            : !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(wallet))) {
        notify(method === "gcash" ? "Enter a valid GCash mobile number." : "Enter a valid PayMaya email or mobile number.");
        $("#checkoutWalletAccount").focus();
        return false;
      }
      if ((method === "gcash" || method === "maya" || method === "card") && !$("#checkoutPaymentAuthorized").checked) {
        notify("Confirm the simulated payment authorization to continue.");
        return false;
      }
      if (method === "cod" && !$("#checkoutCodConfirmed").checked) {
        notify("Confirm that you want to place this Cash on Delivery order.");
        return false;
      }
      if (savedCard && !validExpiry(activeSavedPayment.card_expiry)) {
        notify("Your saved card has expired. Enter a different card.");
        return false;
      }
    }
    if (step === 4 && $("#checkoutPayment").value === "card" && !activeSavedPayment) {
      var number = $("#checkoutCardNumber").value.replace(/\D/g, ""),
        expiry = $("#checkoutCardExpiry").value,
        cvv = $("#checkoutCardCvv").value;
      if (!luhn(number)) {
        var numberError = "Enter a valid simulated card number.";
        $("#checkoutCardNumber").setCustomValidity(numberError);
        $("#checkoutCardNumber").reportValidity();
        $("#checkoutCardNumber").setCustomValidity("");
        notify(numberError);
        return false;
      }
      var match = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(expiry), now = new Date();
      if (!match || 2000 + Number(match[2]) < now.getFullYear() || (2000 + Number(match[2]) === now.getFullYear() && Number(match[1]) <= now.getMonth() + 1)) {
        var expiryError = "Expiry must be after the current month in MM/YY format.";
        $("#checkoutCardExpiry").setCustomValidity(expiryError);
        $("#checkoutCardExpiry").reportValidity();
        $("#checkoutCardExpiry").setCustomValidity("");
        notify(expiryError);
        return false;
      }
      if (!/^[0-9]{3,4}$/.test(cvv)) {
        var cvvError = "Enter a 3 or 4 digit security code.";
        $("#checkoutCardCvv").setCustomValidity(cvvError);
        $("#checkoutCardCvv").reportValidity();
        $("#checkoutCardCvv").setCustomValidity("");
        notify(cvvError);
        return false;
      }
    }
    if (step === 5 && $("#checkoutNotes").value.trim().length === 1) {
      var notesError = "Leave notes blank or enter at least 2 characters.";
      $("#checkoutNotes").setCustomValidity(notesError);
      $("#checkoutNotes").reportValidity();
      $("#checkoutNotes").setCustomValidity("");
      notify(notesError);
      return false;
    }
    return true;
  }
  function luhn(number) {
    if (!/^[0-9]{13,19}$/.test(number)) return false;
    var sum = 0, doubleDigit = false;
    for (var i = number.length - 1; i >= 0; i--) {
      var digit = Number(number.charAt(i));
      if (doubleDigit) { digit *= 2; if (digit > 9) digit -= 9; }
      sum += digit;
      doubleDigit = !doubleDigit;
    }
    return sum % 10 === 0;
  }
  function validExpiry(expiry) {
    var match = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(String(expiry || "")),
      now = new Date();
    return Boolean(match && (2000 + Number(match[2]) > now.getFullYear() ||
      (2000 + Number(match[2]) === now.getFullYear() && Number(match[1]) > now.getMonth() + 1)));
  }
  function refreshPaymentOptions() {
    var country = selectedCountry(),
      currency = selectedCurrency(),
      current = $("#checkoutPayment").value,
      options = country === "PH"
        ? [["gcash", "GCash"], ["maya", "PayMaya"], ["cod", "Cash on Delivery"], ["card", "Card"]]
        : [["maya", "PayMaya"], ["card", "Card"]];
    $("#checkoutPayment").innerHTML = options.map(function (item) { return '<option value="' + item[0] + '">' + item[1] + "</option>"; }).join("");
    $("#checkoutPayment").value = options.some(function (item) { return item[0] === current; }) ? current : options[0][0];
    $("#checkoutFee").textContent = money(fee(), currency);
    updatePaymentFields();
  }
  function updatePaymentFields() {
    var method = $("#checkoutPayment").value,
      isWallet = method === "gcash" || method === "maya",
      isCard = method === "card",
      isDigital = isWallet || isCard,
      savedSelect = $("#checkoutSavedPayment"),
      previousSavedId = savedSelect.value,
      available = savedPaymentMethods.filter(function (payment) { return payment.method === method; });
    savedSelect.replaceChildren();
    var newOption = document.createElement("option");
    newOption.value = "";
    newOption.textContent = "Enter payment details";
    savedSelect.appendChild(newOption);
    available.forEach(function (payment) {
      var option = document.createElement("option");
      option.value = String(payment.id);
      option.textContent = payment.method === "card"
        ? payment.card_brand + " •••• " + payment.card_last4
        : payment.method === "gcash" ? "GCash saved mobile" : "PayMaya saved account";
      savedSelect.appendChild(option);
    });
    savedSelect.value = available.some(function (payment) { return String(payment.id) === previousSavedId; })
      ? previousSavedId
      : "";
    activeSavedPayment = available.find(function (payment) {
      return String(payment.id) === savedSelect.value;
    }) || null;
    if (method === "maya" && activeSavedPayment) {
      $("#checkoutWalletIdentifierType").value = (activeSavedPayment.account_ref || "").indexOf("@") === -1
        ? "mobile"
        : "email";
    }
    $("#checkoutSavedPaymentWrap").hidden = available.length === 0;
    $("#checkoutWalletFields").hidden = !isWallet;
    var walletIsMobile = method === "gcash" || $("#checkoutWalletIdentifierType").value === "mobile";
    $("#checkoutWalletIdentifierTypeLabel").hidden = method !== "maya";
    $("#checkoutWalletAccount").type = walletIsMobile ? "tel" : "text";
    $("#checkoutWalletAccount").inputMode = walletIsMobile ? "tel" : "email";
    $("#checkoutWalletAccount").required = isWallet;
    $("#checkoutWalletAccountLabel").firstChild.textContent = method === "gcash"
      ? "GCash mobile number"
      : walletIsMobile ? "PayMaya mobile number" : "PayMaya email address";
    $("#checkoutCardFields").hidden = !isCard || Boolean(activeSavedPayment);
    $("#checkoutCardNumber").required = isCard && !activeSavedPayment;
    $("#checkoutCardExpiry").required = isCard && !activeSavedPayment;
    $("#checkoutCardCvv").required = isCard && !activeSavedPayment;
    $("#checkoutSavedCardNote").hidden = !(isCard && activeSavedPayment);
    if (isCard && activeSavedPayment) {
      $("#checkoutSavedCardNote").textContent = "Using saved " + activeSavedPayment.card_brand + " •••• " +
        activeSavedPayment.card_last4 + ". Full card details and security code are not stored.";
    }
    $("#checkoutAuthorizeWrap").hidden = !isDigital;
    $("#checkoutPaymentAuthorized").required = isDigital;
    $("#checkoutAuthorizeText").textContent = isWallet
      ? "Simulate signing in and approving this wallet payment"
      : "I authorize this simulated card payment";
    $("#checkoutCodWrap").hidden = method !== "cod";
    $("#checkoutCodConfirmed").required = method === "cod";
    $("#checkoutSavePaymentWrap").hidden = !isDigital;
    if (isWallet && activeSavedPayment) {
      $("#checkoutWalletAccount").value = activeSavedPayment.account_ref || "";
    }
  }
  var fallbackCities = {
    PH: ["Manila", "Quezon City", "Cebu City", "Davao City", "Makati", "Iloilo City"],
    US: ["New York", "Los Angeles", "Chicago", "Houston", "Miami", "San Francisco"],
    DE: ["Berlin", "Hamburg", "Munich", "Cologne", "Frankfurt"],
    FR: ["Paris", "Marseille", "Lyon", "Toulouse", "Nice"],
    ES: ["Madrid", "Barcelona", "Valencia", "Seville", "Bilbao"],
    IT: ["Rome", "Milan", "Naples", "Turin", "Florence"],
    NL: ["Amsterdam", "Rotterdam", "The Hague", "Utrecht"],
    BE: ["Brussels", "Antwerp", "Ghent", "Bruges"],
    AT: ["Vienna", "Graz", "Linz", "Salzburg"],
    PT: ["Lisbon", "Porto", "Braga", "Coimbra"],
    IE: ["Dublin", "Cork", "Galway", "Limerick"],
    GR: ["Athens", "Thessaloniki", "Patras", "Heraklion"],
  };
  function setCityOptions(list) {
    var datalist = $("#checkoutCityOptions");
    datalist.replaceChildren();
    list.forEach(function (city) {
      var option = document.createElement("option");
      option.value = city;
      datalist.appendChild(option);
    });
  }
  function loadCities(country) {
    var name = countryNames[country],
      fallback = fallbackCities[country] || [];
    setCityOptions(fallback);
    fetch("https://countriesnow.space/api/v0.1/countries/cities", {
      method: "POST",
      headers: { Accept: "application/json", "Content-Type": "application/json" },
      body: JSON.stringify({ country: name }),
    }).then(function (response) {
      if (!response.ok) throw new Error("City list unavailable.");
      return response.json();
    }).then(function (result) {
      if (result.error || !Array.isArray(result.data) || !result.data.length) throw new Error("City list unavailable.");
      setCityOptions(result.data);
    }).catch(function () { setCityOptions(fallback); });
  }
  function renderSummary() {
    var totals = voucherTotals(), currency = selectedCurrency(),
      lines = cart().map(function (item) {
        return '<div class="checkout-line"><strong>' + esc(item.name) + (item.size ? " · " + esc(item.sizeLabel || item.size) : "") +
          '</strong><span>' + money(item.price * item.quantity * rates[currency], currency) + '</span><small>Qty ' + item.quantity + " × " + money(item.price * rates[currency], currency) + "</small></div>";
      }).join("");
    $("#checkoutSummary").innerHTML = lines +
      '<div class="checkout-total"><span>Subtotal</span><strong>' + money(totals.sub, currency) + "</strong></div>" +
      (totals.discount ? '<div class="checkout-total checkout-discount"><span>Voucher ' + esc(totals.code) + '</span><strong>−' + money(totals.discount, currency) + "</strong></div>" : "") +
      '<div class="checkout-total"><span>Simulated delivery</span><strong>' + money(fee(), currency) + "</strong></div>" +
      '<div class="checkout-total"><span>Payment method</span><strong>' + esc(paymentLabel($("#checkoutPayment").value)) + "</strong></div>" +
      '<div class="checkout-total checkout-grand"><span>Total</span><strong>' + money(totals.total, currency) + "</strong></div>";
  }
  async function authenticate() {
    var button = $("#checkoutAuthSubmit"),
      name = $('input[name="auth_name"]', form).value.trim(),
      email = $('input[name="auth_email"]', form).value.trim(),
      password = $('input[name="auth_password"]', form).value;
    $("#checkoutAuthError").textContent = "";
    if (authMode === "register" && name.length < 2) {
      $("#checkoutAuthError").textContent = "Enter your full name.";
      notify("Enter your full name.");
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || !password) {
      $("#checkoutAuthError").textContent = "Enter a valid email and password.";
      notify("Enter a valid email and password.");
      return;
    }
    button.disabled = true;
    try {
      var action = authMode === "register" ? "register" : "login",
        payload = { email: email, password: password, csrf_token: csrf };
      if (action === "register") payload.full_name = name;
      var result = await getJson("./api/auth.php?action=" + action, {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      user = result.user;
      csrf = result.csrf_token || csrf;
      if (user.role === "owner" || user.role === "admin") { window.location.href = "./dashboard.php"; return; }
      if (accountLoginOnly) {
        window.location.href = "./account.php";
        return;
      }
      try {
        await loadAccountData();
      } catch (accountError) {
        accountCsrf = "";
        savedAddresses = [];
        savedPaymentMethods = [];
        hasPreviousOrder = false;
        notify("Saved checkout details could not be loaded: " + accountError.message);
      }
      syncUserFields();
      showStep(2);
    } catch (error) {
      $("#checkoutAuthError").textContent = error.message;
      notify(error.message);
    } finally { button.disabled = false; }
  }
  async function persistAccountData(data) {
    var jobs = [];
    if ($("#checkoutSaveAddress").checked) {
      jobs.push({
        label: "delivery address",
        body: {
          action: "save_address",
          csrf_token: accountCsrf,
          recipient: data.full_name,
          phone: data.phone,
          line1: data.address,
          line2: "",
          city: data.city,
          province: data.province,
          postal: data.postal_code,
          country: countryNames[data.country] || "Philippines",
        },
      });
    }
    if ($("#checkoutSavePayment").checked && data.payment_method !== "cod") {
      jobs.push({
        label: "payment method",
        body: {
          action: "save_payment",
          csrf_token: accountCsrf,
          method: data.payment_method,
          account_ref: data.wallet_account,
          card_brand: data.card_brand,
          card_last4: data.card_last4,
          card_expiry: data.card_expiry,
        },
      });
    }
    for (var i = 0; i < jobs.length; i++) {
      try {
        await getJson("./account-data-api.php", {
          method: "POST",
          headers: { Accept: "application/json", "Content-Type": "application/json" },
          body: JSON.stringify(jobs[i].body),
        });
      } catch (error) {
        notify("Order placed, but the " + jobs[i].label + " was not saved: " + error.message);
      }
    }
  }
  async function placeOrder() {
    var button = $("#checkoutNext"),
      method = $("#checkoutPayment").value,
      savedCard = activeSavedPayment && activeSavedPayment.method === "card",
      data = {
        csrf_token: csrf,
        full_name: $("#checkoutName").value.trim(),
        email: $("#checkoutEmail").value.trim(),
        phone: $("#checkoutPhone").value.trim(),
        country: selectedCountry(),
        city: $("#checkoutCity").value.trim(),
        province: $("#checkoutProvince").value.trim(),
        postal_code: $("#checkoutPostal").value.trim(),
        address: $("#checkoutAddress").value.trim(),
        notes: $("#checkoutNotes").value.trim(),
        payment_method: method,
        wallet_account: method === "gcash" || method === "maya" ? $("#checkoutWalletAccount").value.trim() : "",
        payment_authorized: method !== "cod" && $("#checkoutPaymentAuthorized").checked,
        cod_confirmed: method === "cod" && $("#checkoutCodConfirmed").checked,
        card_brand: savedCard ? activeSavedPayment.card_brand : cardBrand($("#checkoutCardNumber").value),
        card_last4: savedCard ? activeSavedPayment.card_last4 : $("#checkoutCardNumber").value.replace(/\D/g, "").slice(-4),
        card_expiry: savedCard ? activeSavedPayment.card_expiry : $("#checkoutCardExpiry").value,
        voucher_code: window.CSSPShop ? window.CSSPShop.totals().code : "",
        items: cart().map(function (item) { return { sku: item.sku, size: item.size, quantity: item.quantity }; }),
      };
    if (selectedUnits() > 20) return openQuoteForLargeOrder();
    button.disabled = true;
    $("#checkoutError").textContent = "";
    try {
      var order = await getJson("./api/orders.php", {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify(data),
      });
      await persistAccountData(data);
      var currentCart = cart(),
        cur = order.currency,
        rawSubtotal = currentCart.reduce(function (sum, item) { return sum + item.price * item.quantity; }, 0),
        discountBase = Number(order.discount_amount) / rates[cur],
        shippingBase = Number(order.shipping_fee) / rates[cur],
        orderCountry = countryNames[selectedCountry()];
      lastReceipt = {
        order_no: order.order_no,
        created_at: Math.floor(Date.now() / 1000),
        payment: paymentLabel(data.payment_method),
        currency: cur,
        status: order.status,
        items: currentCart.map(function (item) { return { name: item.name, variant: item.sizeLabel || item.size, qty: item.quantity, price: item.price }; }),
        subtotal: rawSubtotal,
        discount: discountBase,
        voucher: order.voucher_code,
        shipping: shippingBase,
        total: rawSubtotal - discountBase + shippingBase,
        ship_name: data.full_name,
        ship_to: data.address + "\n" + data.city + ", " + data.province + " " + data.postal_code + "\n" + orderCountry,
        email: data.email,
        phone: data.phone,
        notes: data.notes,
      };
      $("#checkoutReceipt").innerHTML = '<h4>Thank you, ' + esc(data.full_name) + '.</h4><p>Order <strong>' + esc(order.order_no) + '</strong> is confirmed as pending.</p><p>' + esc(data.email) + '<br>' + esc(lastReceipt.ship_to).replace(/\n/g, "<br>") + '</p>' +
        '<p>Payment method: ' + esc(paymentLabel(data.payment_method)) + '<br>Subtotal: ' + money(order.subtotal, cur) + '<br>Voucher: ' + money(order.discount_amount, cur) + '<br>Simulated delivery: ' + money(order.shipping_fee, cur) + '<br><strong>Total: ' + money(order.total, cur) + '</strong></p>' +
        (data.payment_method === "cod" ? '<p>Cash payment remains pending until delivery and your confirmation in Account.</p>' : '<p>Payment is simulated; no real charge was made.</p>') +
        (data.notes ? '<p>Message to owner: ' + esc(data.notes) + "</p>" : "");
      if (window.CSSPShop) {
        window.CSSPShop.markUsed(order.voucher_code);
        window.CSSPShop.setOrdersCount(window.CSSPShop.ordersCount() + 1);
        window.CSSPShop.remove();
      }
      var purchased = {};
      currentCart.forEach(function (item) {
        purchased[item.sku + "\u0000" + item.size] = true;
      });
      var remaining = (window.CSSPSiteState.getCart() || []).filter(function (item) {
        return !item.selected || !purchased[item.sku + "\u0000" + item.size];
      });
      window.CSSPSiteState.setCart(remaining);
      document.dispatchEvent(new CustomEvent("cssp:order-placed", { detail: order }));
      showStep(6);
      notify("Order " + order.order_no + " placed.");
    } catch (error) {
      if (error.status === 401) {
        user = null;
        $("#checkoutAuthError").textContent = "Your session expired. Please sign in again.";
        showStep(1);
        notify("Your session expired. Please sign in again.");
      } else {
        $("#checkoutError").textContent = error.message;
        notify(error.message);
      }
    } finally { button.disabled = false; }
  }
  function paymentLabel(value) {
    return { gcash: "GCash", maya: "PayMaya", cod: "Cash on Delivery", card: "Card (simulated)" }[value] || value;
  }
  function cardBrand(value) {
    var number = String(value || "").replace(/\D/g, "");
    if (number.charAt(0) === "4") return "Visa";
    if (/^(5[1-5]|2(2[2-9]|[3-6][0-9]|7[01]|720))/.test(number)) return "Mastercard";
    return "Card";
  }
  function setAuthMode(mode) {
    authMode = mode;
    $$authTabs().forEach(function (button) {
      button.classList.toggle("is-active", button.dataset.authMode === mode);
    });
    $(".checkout-register-field", form).hidden = mode !== "register";
    $('input[name="auth_name"]', form).required = mode === "register";
    $("#checkoutAuthSubmit").textContent = mode === "register" ? "Create account" : "Log in";
    $('input[name="auth_password"]', form).autocomplete = mode === "register" ? "new-password" : "current-password";
  }
  function $$authTabs() { return Array.prototype.slice.call(form.querySelectorAll("[data-auth-mode]")); }
  var stockErrorShown = false;
  function syncStock() {
    fetch("./api/catalog.php", { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(async function (response) {
        var result = await response.json();
        if (!response.ok) throw new Error(result.error || "Stock availability could not be loaded.");
        return result;
      })
      .then(function (result) {
        var stock = {};
        (result.products || []).forEach(function (product) { stock[product.sku] = Number(product.stock_qty); });
        window.CSSPInventory = stock;
        document.querySelectorAll(".product-card[data-sku]").forEach(function (card) {
          var count = Object.prototype.hasOwnProperty.call(stock, card.dataset.sku) ? stock[card.dataset.sku] : 0,
            button = card.querySelector(".add-to-cart-btn"),
            note = card.querySelector(".card-desc");
          card.dataset.stock = String(count);
          if (note) note.textContent = count > 0 ? count + " in stock" : "Out of Stock";
          if (button) {
            button.disabled = count <= 0;
            button.setAttribute("aria-disabled", String(count <= 0));
            button.title = count <= 0 ? "Out of Stock" : "";
          }
        });
        document.querySelectorAll("[data-stock-sku]").forEach(function (item) {
          var sku = item.dataset.stockSku;
          if (!Object.prototype.hasOwnProperty.call(stock, sku)) return;
          var available = stock[sku],
            label = document.querySelector('[data-stock-label="' + sku + '"]');
          item.disabled = available <= 0;
          item.setAttribute("aria-disabled", String(available <= 0));
          if (label) label.textContent = available > 0 ? available + " in stock" : "Out of Stock";
        });
        var productForm = document.getElementById("productOptionsForm"),
          productSku = productForm && productForm.dataset.sku;
        if (productForm && productSku && Number.isFinite(stock[productSku])) {
          var addButton = productForm.querySelector('button[type="submit"]');
          if (addButton) addButton.disabled = stock[productSku] <= 0;
        }
        stockErrorShown = false;
        document.dispatchEvent(new CustomEvent("cssp:stock-updated", { detail: stock }));
      })
      .catch(function (error) {
        window.CSSPInventory = {};
        document.querySelectorAll(".product-card[data-sku] .add-to-cart-btn,[data-stock-sku]").forEach(function (button) {
          if (button.tagName === "BUTTON") button.disabled = true;
        });
        document.querySelectorAll(".product-card[data-sku] .card-desc,[data-stock-label]").forEach(function (label) {
          label.textContent = "Stock check unavailable";
        });
        if (!stockErrorShown) {
          stockErrorShown = true;
          notify(error.message);
        }
      });
  }
  function submitQuote(formElement) {
    var fields = new FormData(formElement),
      name = String(fields.get("name") || "").trim(),
      email = String(fields.get("email") || "").trim(),
      type = String(fields.get("type") || "Quote request"),
      qty = String(fields.get("qty") || "").trim(),
      message = String(fields.get("msg") || "").trim();
    if (name.length < 2 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || !/^[0-9]{1,6}$/.test(qty) || Number(qty) < 1 || message.length < 2) {
      notify("Complete the quote form with a valid name, email, quantity and message.");
      return;
    }
    getJson("./api/support.php", {
      method: "POST",
      headers: { Accept: "application/json", "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "create", category: "quote", subject: "Quote request: " + type,
        name: name, email: email, message: "Quantity: " + qty + "\n" + message, csrf_token: csrf,
      }),
    }).then(function () {
      formElement.reset();
      close();
      notify("Quote request sent to CSSP.");
    }).catch(function (error) { notify(error.message); });
  }

  makeCheckout();
  form = document.getElementById("checkoutForm");
  if (!form) return;
  $("#checkoutAuthSubmit").addEventListener("click", authenticate);
  $$authTabs().forEach(function (button) {
    button.addEventListener("click", function () { setAuthMode(button.dataset.authMode); });
  });
  $("#checkoutBack").addEventListener("click", function () { showStep(step - 1); });
  $("#checkoutNext").addEventListener("click", function () {
    if (selectedUnits() > 20) return openQuoteForLargeOrder();
    if (!validateStep()) return;
    if (step === 5) { placeOrder(); return; }
    if (step === 3) refreshPaymentOptions();
    showStep(step + 1);
  });
  $("#checkoutCountry").addEventListener("change", function () {
    refreshPaymentOptions();
    loadCities(this.value);
  });
  $("#checkoutSavedAddress").addEventListener("change", applySavedAddress);
  $("#checkoutSavedPayment").addEventListener("change", updatePaymentFields);
  $("#checkoutWalletIdentifierType").addEventListener("change", function () {
    $("#checkoutWalletAccount").value = "";
    updatePaymentFields();
  });
  $("#checkoutPayment").addEventListener("change", function () {
    $("#checkoutPaymentAuthorized").checked = false;
    $("#checkoutCodConfirmed").checked = false;
    refreshPaymentOptions();
  });
  $("#checkoutCardNumber").addEventListener("input", function () { this.value = this.value.replace(/\D/g, "").slice(0, 19); });
  $("#checkoutCardExpiry").addEventListener("input", function () {
    var value = this.value.replace(/\D/g, "").slice(0, 4);
    this.value = value.length > 2 ? value.slice(0, 2) + "/" + value.slice(2) : value;
  });
  $("#checkoutCardCvv").addEventListener("input", function () { this.value = this.value.replace(/\D/g, "").slice(0, 4); });
  $("#checkoutPostal").addEventListener("input", function () { this.value = this.value.replace(/\D/g, "").slice(0, 12); });
  $("#checkout").addEventListener("click", function (event) {
    if (event.target.id === "checkout" || event.target.closest("[data-close]")) close();
  });
  document.addEventListener("keydown", function (event) { if (event.key === "Escape" && $("#checkout").classList.contains("open")) close(); });
  document.addEventListener("click", function (event) {
    var button = event.target.closest("[data-proceed-checkout],[data-checkout]");
    if (!button) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    open();
  }, true);
  document.addEventListener("submit", function (event) {
    if (event.target.id === "checkoutForm") {
      event.preventDefault();
      event.stopImmediatePropagation();
    } else if (event.target.closest("#quote")) {
      event.preventDefault();
      event.stopImmediatePropagation();
      submitQuote(event.target);
    }
  }, true);
  $("#downloadReceipt").addEventListener("click", function () {
    if (!lastReceipt || !window.CSSPReceipt) return;
    window.CSSPReceipt.download(lastReceipt).catch(function (error) { notify(error.message); });
  });
  window.CSSPCheckout = { open: open, openLogin: openLogin };
  getJson("./api/auth.php?action=session").then(function (session) {
    user = session.authenticated ? session.user : null;
    csrf = session.csrf_token || "";
    if (user && (user.role === "owner" || user.role === "admin")) window.location.replace("./dashboard.php");
  }).catch(function () {});
  syncStock();
  window.setInterval(syncStock, 60000);
  document.addEventListener("visibilitychange", function () { if (!document.hidden) syncStock(); });
  var params = new URLSearchParams(location.search);
  if (params.get("checkout") === "1" || params.get("auth") === "checkout") window.setTimeout(open, 0);
})();
