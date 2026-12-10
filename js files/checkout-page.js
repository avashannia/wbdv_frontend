(function () {
  "use strict";

  var page = document.getElementById("checkoutPage"),
    form = document.getElementById("checkoutForm"),
    itemsNode = document.getElementById("checkoutItems"),
    totalNode = document.getElementById("checkoutTotal"),
    messageNode = document.getElementById("checkoutMessage"),
    submitButton = document.getElementById("checkoutSubmit"),
    accountLink = document.getElementById("checkoutAccountLink"),
    rates = { PHP: 1, USD: 0.0172, EUR: 0.0159 },
    symbols = { PHP: "₱", USD: "$", EUR: "€" };

  function cart() {
    return window.CSSPSiteState.getCart() || [];
  }

  function currency() {
    var code = localStorage.getItem("cssp-cur") || "PHP";
    return rates[code] ? code : "PHP";
  }

  function money(amount) {
    var code = currency();
    return symbols[code] + (amount * rates[code]).toLocaleString("en-US", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

  function render() {
    var saved = cart(),
      total = 0,
      restriction = document.getElementById("checkoutRestriction"),
      hasUnsupportedItems = saved.some(function (item) {
        return !item.sku || !item.size;
      });
    itemsNode.replaceChildren();

    if (!saved.length) {
      var empty = document.createElement("p");
      empty.className = "checkout-empty";
      empty.textContent = "Your cart is empty. Add products before checking out.";
      itemsNode.appendChild(empty);
    }

    saved.forEach(function (item) {
      var line = document.createElement("div"),
        name = document.createElement("strong"),
        details = document.createElement("small"),
        price = document.createElement("span");
      line.className = "checkout-line";
      name.textContent = item.name;
      details.textContent =
        (item.sizeLabel || item.size || "Size not selected") +
        " · Qty " + item.quantity;
      price.textContent = money(Number(item.price) * Number(item.quantity));
      line.append(name, details, price);
      itemsNode.appendChild(line);
      total += Number(item.price) * Number(item.quantity);
    });

    totalNode.textContent = money(total);
    restriction.hidden = !hasUnsupportedItems;
    restriction.textContent = hasUnsupportedItems
      ? "Your cart contains quote-only items or products without a selected size. Return to the shop to remove them or select sizes before ordering."
      : "";
    submitButton.disabled = !saved.length || hasUnsupportedItems;
    document.getElementById("checkoutPhone").value =
      document.getElementById("checkoutPhone").value ||
      page.dataset.userPhone || "";
  }

  function showMessage(message, type) {
    messageNode.textContent = message;
    messageNode.className = "checkout-message" + (type ? " " + type : "");
  }

  window.CSSPSiteState.onCartChange(render);
  window.addEventListener("storage", function (event) {
    if (event.key === "cssp-cur") render();
  });
  render();

  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    if (!form.reportValidity()) return;

    var items = cart();
    if (!items.length || items.some(function (item) { return !item.sku || !item.size; })) {
      showMessage("Every item must have a supported product and selected size.", "error");
      render();
      return;
    }

    submitButton.disabled = true;
    showMessage("Submitting your order…");
    try {
      var response = await fetch("./api/orders.php", {
          method: "POST",
          credentials: "same-origin",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            csrf_token: page.dataset.csrf,
            phone: form.elements.phone.value.trim(),
            address: form.elements.address.value.trim(),
            city: form.elements.city.value.trim(),
            postal_code: form.elements.postal_code.value.trim(),
            notes: form.elements.notes.value.trim(),
            currency: currency(),
            items: items.map(function (item) {
              return {
                sku: item.sku,
                size: item.size,
                quantity: item.quantity,
              };
            }),
          }),
        }),
        payload;
      try {
        payload = await response.json();
      } catch (error) {
        throw new Error("The server returned an invalid response. Please try again.");
      }
      if (response.status === 401) {
        window.location.href = "./products.php?auth=checkout";
        return;
      }
      if (!response.ok) {
        throw new Error(payload.error || "Your order could not be submitted.");
      }

      var cartCleared = window.CSSPSiteState.setCart([]);
      submitButton.disabled = true;
      accountLink.hidden = false;
      showMessage(
        "Order " + payload.order_no +
          " was submitted. Delivery cost will be confirmed by CSSP. No payment was processed." +
          (cartCleared ? "" : " Your browser could not clear the saved cart; please avoid submitting it again."),
        "success",
      );
    } catch (error) {
      showMessage(error.message, "error");
      submitButton.disabled = false;
    }
  });
})();
