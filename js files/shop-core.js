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
          selected: !i || i.selected !== false,
        };
      })
      .filter(function (i) {
        return i.quantity > 0 && i.name;
      });
  }
  function subtotal() {
    return round2(
      cart().reduce(function (s, i) {
        return s + (i.selected ? i.price * i.quantity : 0);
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
