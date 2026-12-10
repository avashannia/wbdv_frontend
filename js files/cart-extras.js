/* cart-extras.js
   Load AFTER shop-core.js and the page's own script (script.js / products_script.js).
   1) "Proceed to checkout" opens the shared multi-step modal.
   2) Adds a compact Recommendations strip + Vouchers + discount totals inside the cart sidebar. */
(function () {
  "use strict";
  var S = window.CSSPShop;
  if (!S) return;

  function toast(m) {
    var container = document.getElementById("toastContainer");
    if (!container) {
      container = document.createElement("div");
      container.id = "toastContainer";
      document.body.appendChild(container);
    }
    var t = document.createElement("div");
    t.className = "toast";
    t.setAttribute("role", "status");
    t.textContent = m;
    container.appendChild(t);
    setTimeout(function () {
      t.remove();
    }, 2400);
  }
  function cartWithCurrentSelections() {
    var items = S.cart(),
      checkboxes = document.querySelectorAll("#cartList [data-cart-select]"),
      changed = false;
    checkboxes.forEach(function (checkbox) {
      var index = Number(checkbox.dataset.cartSelect);
      if (!Number.isInteger(index) || !items[index]) return;
      var selected = checkbox.checked;
      if (items[index].selected !== selected) {
        items[index].selected = selected;
        changed = true;
      }
    });
    if (changed) {
      if (!window.CSSPSiteState || !window.CSSPSiteState.setCart(items)) return null;
      return S.cart();
    }
    return items;
  }
  function blocked() {
    var all = cartWithCurrentSelections(),
      c;
    if (!all) return "Your cart selection could not be saved. Please try again.";
    c = all.filter(function (item) { return item.selected !== false; });
    if (!all.length) return "Add a product to your cart before checking out.";
    if (!c.length) return "Select at least one item to continue to checkout.";
    if (
      c.some(function (i) {
        return !i.sku || !i.size;
      })
    )
      return "Remove quote-only items from your cart before online checkout.";
    return "";
  }

  /* Capture phase on document: runs before the page's own checkout handlers, which we replace */
  document.addEventListener(
    "click",
    function (e) {
      var b =
        e.target.closest &&
        e.target.closest("[data-proceed-checkout],[data-checkout]");
      if (!b) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      var msg = blocked();
      if (msg) return toast(msg);
      if (window.CSSPCheckout && window.CSSPCheckout.open) {
        window.CSSPCheckout.open();
      } else {
        toast("Checkout is still loading. Please try again.");
      }
    },
    true,
  );

  var confirmOverlay;
  function confirmAction(message, action) {
    if (!confirmOverlay) {
      confirmOverlay = document.createElement("div");
      confirmOverlay.className = "cart-confirm";
      confirmOverlay.setAttribute("aria-hidden", "true");
      confirmOverlay.innerHTML =
        '<div class="cart-confirm-box" role="dialog" aria-modal="true" aria-labelledby="cartConfirmTitle">' +
        '<span class="drawer-kicker">PLEASE CONFIRM</span><h3 id="cartConfirmTitle"></h3>' +
        '<p>This change cannot be undone.</p><div class="cart-confirm-actions">' +
        '<button type="button" class="pill o" data-confirm-cancel>Keep items</button>' +
        '<button type="button" class="pill" data-confirm-yes>Confirm</button></div></div>';
      document.body.appendChild(confirmOverlay);
      confirmOverlay.addEventListener("click", function (event) {
        if (event.target === confirmOverlay || event.target.closest("[data-confirm-cancel]")) {
          confirmOverlay.classList.remove("open");
          confirmOverlay.setAttribute("aria-hidden", "true");
          return;
        }
        if (event.target.closest("[data-confirm-yes]")) {
          var pending = confirmOverlay.pendingAction;
          confirmOverlay.pendingAction = null;
          confirmOverlay.classList.remove("open");
          confirmOverlay.setAttribute("aria-hidden", "true");
          if (pending) pending();
        }
      });
    }
    confirmOverlay.querySelector("#cartConfirmTitle").textContent = message;
    confirmOverlay.pendingAction = action;
    confirmOverlay.classList.add("open");
    confirmOverlay.setAttribute("aria-hidden", "false");
    confirmOverlay.querySelector("[data-confirm-cancel]").focus();
  }
  window.CSSPCartConfirm = { open: confirmAction };
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && confirmOverlay && confirmOverlay.classList.contains("open")) {
      confirmOverlay.classList.remove("open");
      confirmOverlay.setAttribute("aria-hidden", "true");
      confirmOverlay.pendingAction = null;
    }
  });

  document.addEventListener("click", function (event) {
    var clear = event.target.closest && event.target.closest("[data-cart-clear]");
    if (!clear) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    confirmAction("Clear all items from your cart?", function () {
      if (window.CSSPSiteState.setCart([])) {
        S.remove();
        toast("Your cart has been cleared.");
      } else {
        toast("Your cart could not be cleared. Please try again.");
      }
    });
  }, true);

  var drawer = document.getElementById("drawer");
  if (!drawer) return;

  /* ---------- build the extras block ---------- */
  var box = document.createElement("div");
  box.className = "cx";
  box.id = "cxExtras";
  box.innerHTML =
    '<details class="cx-sec" id="cxRecoSec" open hidden><summary>You may also like</summary><div class="cx-reco" id="cxReco"></div></details>' +
    '<details class="cx-sec" open><summary>Vouchers</summary><div id="cxV"></div></details>';
  var tot = drawer.querySelector(".tot"),
    sum = document.createElement("div");
  sum.className = "cx-sum";
  sum.id = "cxSum";
  sum.hidden = true;
  if (tot && tot.parentNode) {
    tot.parentNode.insertBefore(box, tot);
    tot.parentNode.insertBefore(sum, tot.nextSibling);
  } else {
    drawer.appendChild(box);
    drawer.appendChild(sum);
  }
  S.mount(document.getElementById("cxV"));

  /* ---------- discount totals ---------- */
  function renderSum() {
    var t = S.totals(),
      label = tot && tot.firstElementChild;
    if (label) label.textContent = t.discount > 0 ? "Selected subtotal" : "Selected total";
    sum.hidden = !(t.discount > 0);
    sum.innerHTML =
      t.discount > 0
        ? '<div class="cx-row cx-disc"><span><i class="fa-solid fa-ticket" aria-hidden="true"></i> ' +
          S.esc(t.code) +
          "</span><span>−" +
          S.money(t.discount) +
          '</span></div><div class="cx-row cx-total"><span>Total</span><span>' +
          S.money(t.total) +
          "</span></div>"
        : "";
  }

  /* ---------- recommendations ---------- */
  var UNI = [
      ["S", "Small"],
      ["M", "Medium"],
      ["L", "Large"],
      ["XL", "X-Large"],
      ["2XL", "XX-Large"],
    ],
    SHOE = [
      ["7", "PH 7 (EU 41 · 26.0 cm)"],
      ["8", "PH 8 (EU 42 · 26.7 cm)"],
      ["9", "PH 9 (EU 43 · 27.3 cm)"],
      ["10", "PH 10 (EU 44 · 28.0 cm)"],
      ["11", "PH 11 (EU 45 · 28.7 cm)"],
    ],
    catalog = [],
    recoKey = "cssp-reco-v1";

  function sizesFor(sku) {
    return sku.indexOf("SHO-") === 0 ? SHOE : UNI;
  }
  function readCards(root) {
    return Array.prototype.slice
      .call(root.querySelectorAll(".product-card[data-sku]"))
      .map(function (c) {
        return {
          sku: c.dataset.sku || "",
          name: c.dataset.name || "",
          price: Number(c.dataset.price),
          type: c.dataset.type || "",
          img: c.dataset.front || "",
          stock_qty: c.dataset.stock === undefined ? null : Number(c.dataset.stock),
        };
      })
      .filter(function (p) {
        return p.sku && p.name && isFinite(p.price) && p.price >= 0;
      });
  }
  function withStock(items) {
    return fetch("./api/catalog.php", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    }).then(function (response) {
      if (!response.ok) throw new Error("Stock information unavailable.");
      return response.json();
    }).then(function (result) {
      var stock = {};
      (result.products || []).forEach(function (product) { stock[product.sku] = Number(product.stock_qty); });
      return items.map(function (item) {
        item.stock_qty = Object.prototype.hasOwnProperty.call(stock, item.sku) ? stock[item.sku] : 0;
        return item;
      });
    }).catch(function () {
      return items.map(function (item) { item.stock_qty = 0; return item; });
    });
  }
  function loadCatalog() {
    var here = readCards(document);
    if (here.length) return withStock(here);
    try {
      var c = JSON.parse(localStorage.getItem(recoKey) || "null");
      if (c && Date.now() - c.t < 6 * 3600e3 && c.items && c.items.length)
        return withStock(c.items);
    } catch (e) {}
    /* the product list lives on products.php: read its cards (same site, no extra backend) */
    return fetch("./products.php", { credentials: "same-origin" })
      .then(function (r) {
        return r.text();
      })
      .then(function (html) {
        var items = readCards(
          new DOMParser().parseFromString(html, "text/html"),
        );
        return withStock(items).then(function (stocked) {
          try {
            localStorage.setItem(recoKey, JSON.stringify({ t: Date.now(), items: stocked }));
          } catch (e) {}
          return stocked;
        });
      })
      .catch(function () {
        return [];
      });
  }

  function renderReco() {
    var sec = document.getElementById("cxRecoSec"),
      list = document.getElementById("cxReco"),
      inCart = S.cart(),
      skus = {},
      types = {};
    inCart.forEach(function (i) {
      skus[i.sku] = 1;
    });
    catalog.forEach(function (p) {
      if (skus[p.sku]) types[p.type] = 1;
    });
    /* suggest things from OTHER categories first (e.g. boots with a coverall) */
    var picks = catalog
      .filter(function (p) {
        return !skus[p.sku] && Number(p.stock_qty) > 0;
      })
      .sort(function (a, b) {
        return (types[a.type] ? 1 : 0) - (types[b.type] ? 1 : 0);
      })
      .slice(0, 6);
    sec.hidden = !picks.length;
    list.innerHTML = picks
      .map(function (p) {
        var sizes = sizesFor(p.sku),
          def = p.sku.indexOf("SHO-") === 0 ? "8" : "M";
        return (
          '<div class="cx-r" data-sku="' +
          S.esc(p.sku) +
          '"><div class="cx-r-img">' +
          (p.img
            ? '<img src="' +
              S.esc(p.img) +
              '" alt="" loading="lazy" onerror="this.remove()">'
            : "") +
          '<i class="fa-solid fa-shirt" aria-hidden="true"></i></div><div class="cx-r-t"><b title="' +
          S.esc(p.name) +
          '">' +
          S.esc(p.name) +
          "</b><span>" +
          S.money(p.price) +
          '</span></div><div class="cx-r-a"><select aria-label="Size for ' +
          S.esc(p.name) +
          '">' +
          sizes
            .map(function (s) {
              return (
                '<option value="' +
                s[0] +
                '"' +
                (s[0] === def ? " selected" : "") +
                ">" +
                s[0] +
                "</option>"
              );
            })
            .join("") +
          '</select><button type="button" class="cx-add" aria-label="Add ' +
          S.esc(p.name) +
          ' to cart"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add</button></div></div>'
        );
      })
      .join("");
  }

  function addItem(p, size) {
    if (!Number(p.stock_qty)) {
      toast("This product is out of stock.");
      return false;
    }
    var label = (sizesFor(p.sku).filter(function (s) {
      return s[0] === size;
    })[0] || [size, size])[1];
    var item = {
      sku: p.sku,
      name: p.name,
      price: p.price,
      quantity: 1,
      size: size,
      sizeLabel: label,
      selected: true,
    };
    /* each page registers CSSPCartBridge so its own cart + sidebar update immediately */
    if (window.CSSPCartBridge && window.CSSPCartBridge.add) {
      return window.CSSPCartBridge.add(item);
    }
    try {
      var c = (window.CSSPSiteState.getCart() || []).slice(),
        f = c.filter(function (i) {
          return i.sku === item.sku && i.size === item.size;
        })[0];
      if (f) {
        f.quantity = Math.min(999, (parseInt(f.quantity, 10) || 0) + 1);
        f.selected = true;
      }
      else c.push(item);
      window.CSSPSiteState.setCart(c);
      toast(p.name + " added to your cart.");
      return true;
    } catch (e) {
      toast("Could not add this item. Please try again.");
      return false;
    }
  }

  document.getElementById("cxReco").addEventListener("click", function (e) {
    var b = e.target.closest(".cx-add");
    if (!b) return;
    var card = b.closest(".cx-r"),
      p = catalog.filter(function (x) {
        return x.sku === card.dataset.sku;
      })[0];
    if (p) addItem(p, card.querySelector("select").value);
  });

  /* ---------- keep everything in sync ---------- */
  var raf = 0;
  function refresh() {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(function () {
      renderSum();
      renderReco();
      S.emit(); /* re-checks voucher eligibility against the new subtotal */
    });
  }
  /* the pages rewrite #cartTot on every cart or currency change: that is our signal */
  var cartTot = document.getElementById("cartTot");
  if (cartTot)
    new MutationObserver(refresh).observe(cartTot, {
      childList: true,
      characterData: true,
      subtree: true,
    });
  S.on(function () {
    renderSum();
  });
  document.addEventListener("cssp:stock-updated", function (event) {
    var stock = event.detail || {};
    catalog.forEach(function (product) {
      product.stock_qty = Object.prototype.hasOwnProperty.call(stock, product.sku)
        ? Number(stock[product.sku])
        : 0;
    });
    renderReco();
  });

  var loaded = false;
  function init() {
    if (loaded) return;
    loaded = true;
    loadCatalog().then(function (items) {
      catalog = items;
      renderReco();
    });
  }
  var cartBtn = document.getElementById("cartBtn");
  if (cartBtn) cartBtn.addEventListener("click", init);
  if (readCards(document).length)
    init(); /* products page: cards are already here */
  renderSum();
})();

/* shop-core.js
   Shared by the cart sidebar (cart-extras.js) and the checkout on account.php (checkout.js).
   Holds the voucher rules, cart totals and money formatting so both places always agree.
   Amounts are PHP internally (same as the rest of the site) and converted for display. */
(function () {
  "use strict";
  if (window.CSSPShop) return;

  var RATES = { PHP: 1, USD: 0.0172, EUR: 0.0159 },
    SYM = { PHP: "₱", USD: "$", EUR: "€" },
    K = {
      voucher: "cssp-voucher",
      used: "cssp-voucher-used",
      orders: "cssp-orders-n",
      cur: "cssp-cur",
    };

  /* ---- The 2 vouchers. Keep these numbers identical to CSSP_VOUCHERS in account_data.php ---- */
  var VOUCHERS = {
    HOLIDAY2026: {
      title: "Holiday Sale",
      icon: "gift",
      type: "percent",
      value: 10, // 10% off
      cap: 500, // ...but never more than PHP 500
      min: 0,
      expires: "2027-01-31",
      firstOrder: false,
    },
    NEWUSER: {
      title: "New User",
      icon: "user-plus",
      type: "fixed",
      value: 150, // PHP 150 off
      cap: 0,
      min: 1000, // on orders of PHP 1,000 or more
      expires: "",
      firstOrder: true, // first order only
    },
  };

  function rd(k) {
    try {
      return localStorage.getItem(k);
    } catch (e) {
      return null;
    }
  }
  function wr(k, v) {
    try {
      localStorage.setItem(k, v);
    } catch (e) {}
  }
  function rm(k) {
    try {
      localStorage.removeItem(k);
    } catch (e) {}
  }
  function round2(n) {
    return Math.round(n * 100) / 100;
  }
  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
      }[c];
    });
  }

  /* ---- Currency ---- */
  function curr() {
    var c = rd(K.cur);
    return RATES[c] ? c : "PHP";
  }
  function money(php, cur) {
    cur = RATES[cur] ? cur : curr();
    return (
      SYM[cur] +
      (php * RATES[cur]).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })
    );
  }

  /* ---- Cart (read from the same store the shop pages use) ---- */
  function cart() {
    var c = null;
    try {
      c = window.CSSPSiteState && window.CSSPSiteState.getCart();
    } catch (e) {}
    if (!Array.isArray(c)) return [];
    return c
      .map(function (i) {
        return {
          sku: String((i && i.sku) || ""),
          name: String((i && i.name) || ""),
          price: Number(i && i.price) || 0,
          quantity: parseInt((i && (i.quantity || i.qty)) || 1, 10) || 0,
          size: String((i && i.size) || ""),
          sizeLabel: String((i && i.sizeLabel) || ""),
        };
      })
      .filter(function (i) {
        return i.quantity > 0 && i.name;
      });
  }
  function subtotal() {
    return round2(
      cart().reduce(function (s, i) {
        return s + i.price * i.quantity;
      }, 0),
    );
  }

  /* ---- Voucher state ---- */
  function applied() {
    return String(rd(K.voucher) || "").toUpperCase();
  }
  function used() {
    try {
      var u = JSON.parse(rd(K.used) || "[]");
      return Array.isArray(u) ? u : [];
    } catch (e) {
      return [];
    }
  }
  function ordersCount() {
    return parseInt(rd(K.orders) || "0", 10) || 0;
  }
  function setOrdersCount(n) {
    wr(K.orders, String(Math.max(0, n | 0)));
    emit();
  }
  function markUsed(code) {
    code = String(code || "").toUpperCase();
    if (!code) return;
    var u = used();
    if (u.indexOf(code) < 0) u.push(code);
    wr(K.used, JSON.stringify(u));
  }

  function blurb(v) {
    return v.type === "percent"
      ? v.value + "% off" + (v.cap ? " (max " + money(v.cap) + ")" : "")
      : money(v.value) +
          " off" +
          (v.min ? " · min. spend " + money(v.min) : "");
  }

  /* Can this code be used on this subtotal? */
  function check(code, sub) {
    var c = String(code || "")
        .trim()
        .toUpperCase(),
      v = VOUCHERS[c];
    if (!c) return { ok: false, message: "Enter a voucher code." };
    if (!v) return { ok: false, message: c + " is not a valid voucher code." };
    if (v.expires && new Date(v.expires + "T23:59:59") < new Date())
      return { ok: false, message: "The " + v.title + " voucher has expired." };
    if (v.firstOrder && (used().indexOf(c) >= 0 || ordersCount() > 0))
      return { ok: false, message: c + " is for first orders only." };
    if (sub <= 0)
      return { ok: false, message: "Add items to your cart to use a voucher." };
    if (sub < v.min)
      return {
        ok: false,
        message: "Spend " + money(v.min - sub) + " more to use this.",
      };
    var d =
      v.type === "percent"
        ? Math.min(round2((sub * v.value) / 100), v.cap || Infinity)
        : Math.min(v.value, sub);
    return { ok: true, code: c, voucher: v, discount: round2(d), message: "" };
  }

  function totals() {
    var sub = subtotal(),
      code = applied(),
      r = code ? check(code, sub) : null,
      d = r && r.ok ? r.discount : 0;
    return {
      sub: sub,
      code: r && r.ok ? code : "",
      discount: d,
      total: round2(sub - d),
      message: r && !r.ok ? r.message : "",
      voucher: r && r.ok ? r.voucher : null,
    };
  }

  /* ---- Change notifications (same tab + other tabs) ---- */
  var listeners = [];
  function on(fn) {
    listeners.push(fn);
  }
  function emit() {
    listeners.slice().forEach(function (fn) {
      try {
        fn();
      } catch (e) {}
    });
  }
  window.addEventListener("storage", function (e) {
    if (
      e.key === K.voucher ||
      e.key === K.cur ||
      e.key === K.used ||
      e.key === K.orders
    )
      emit();
  });

  function apply(code) {
    var r = check(code, subtotal());
    if (r.ok) {
      wr(K.voucher, r.code);
      emit();
    }
    return r;
  }
  function remove() {
    rm(K.voucher);
    emit();
  }

  /* ---- Voucher picker (used in the cart sidebar and in the checkout summary) ---- */
  function mount(el, opts) {
    opts = opts || {};
    if (!el) return { render: function () {} };
    el.classList.add("cx-vbox");
    var note = "";

    function render() {
      var kept = el.querySelector("input"),
        typed = kept ? kept.value : "",
        focused = kept && document.activeElement === kept,
        sub = subtotal(),
        cur = applied(),
        h = "";
      if (opts.input) {
        h +=
          '<form class="cx-vform" novalidate><input type="text" name="vcode" placeholder="Have a code? Enter it here" maxlength="20" autocomplete="off" spellcheck="false" aria-label="Voucher code"><button type="submit">Apply</button></form>';
      }
      h += '<div class="cx-vlist">';
      Object.keys(VOUCHERS).forEach(function (c) {
        var v = VOUCHERS[c],
          r = check(c, sub),
          on = cur === c && r.ok,
          sm = on
            ? v.title + " · −" + money(r.discount) + " applied"
            : v.title + " · " + (r.ok ? blurb(v) : r.message);
        h +=
          '<div class="cx-v' +
          (on ? " is-on" : "") +
          (!r.ok && !on ? " is-off" : "") +
          '" data-code="' +
          c +
          '"><i class="fa-solid fa-' +
          v.icon +
          '" aria-hidden="true"></i><span class="cx-v-t"><b>' +
          c +
          "</b><small>" +
          esc(sm) +
          '</small></span><button type="button" data-v="' +
          (on ? "remove" : "apply") +
          '"' +
          (!r.ok && !on ? " disabled" : "") +
          ">" +
          (on ? "Remove" : "Apply") +
          "</button></div>";
      });
      h += "</div>";
      if (opts.input)
        h += '<p class="cx-vmsg" role="status">' + esc(note) + "</p>";
      el.innerHTML = h;
      if (opts.input && typed) {
        var inp = el.querySelector("input");
        inp.value = typed;
        if (focused) inp.focus();
      }
    }

    el.addEventListener("click", function (e) {
      var b = e.target.closest("[data-v]");
      if (!b) return;
      var code = b.closest(".cx-v").dataset.code;
      note = "";
      if (b.dataset.v === "remove") remove();
      else {
        var r = apply(code);
        if (!r.ok) {
          note = r.message;
          render();
        }
      }
    });
    el.addEventListener("submit", function (e) {
      e.preventDefault();
      var inp = el.querySelector("input"),
        r = apply(inp.value);
      note = r.ok
        ? r.voucher.title +
          " voucher applied: you save " +
          money(r.discount) +
          "."
        : r.message;
      if (r.ok) inp.value = "";
      render();
    });

    on(render);
    render();
    return { render: render };
  }

  window.CSSPShop = {
    RATES: RATES,
    SYM: SYM,
    VOUCHERS: VOUCHERS,
    curr: curr,
    money: money,
    cart: cart,
    subtotal: subtotal,
    totals: totals,
    check: check,
    apply: apply,
    remove: remove,
    applied: applied,
    markUsed: markUsed,
    ordersCount: ordersCount,
    setOrdersCount: setOrdersCount,
    on: on,
    emit: emit,
    mount: mount,
    esc: esc,
    round2: round2,
  };
})();
