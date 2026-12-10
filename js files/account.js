(function () {
  "use strict";
  var $ = function (s, c) {
      return (c || document).querySelector(s);
    },
    $$ = function (s, c) {
      return Array.prototype.slice.call((c || document).querySelectorAll(s));
    },
    root = document.documentElement,
    store = {
      get: function (k) {
        try {
          return localStorage.getItem(k);
        } catch (e) {
          return null;
        }
      },
      set: function (k, v) {
        try {
          localStorage.setItem(k, v);
        } catch (e) {}
      },
      del: function (k) {
        try {
          localStorage.removeItem(k);
        } catch (e) {}
      },
    };

  /* ---- Theme (same storage key as the rest of the site) ---- */
  function systemTheme() {
    return matchMedia("(prefers-color-scheme: dark)").matches
      ? "dark"
      : "light";
  }
  function currentChoice() {
    var t = store.get("cssp-theme");
    return t === "dark" || t === "light" ? t : "system";
  }
  function applyTheme(choice) {
    var t = choice === "system" ? systemTheme() : choice;
    root.setAttribute("data-theme", t);
    $("#tg").innerHTML =
      '<i class="fa-solid fa-' + (t === "dark" ? "sun" : "moon") + '"></i>';
    $$("[data-theme-pick]").forEach(function (b) {
      b.setAttribute("aria-checked", String(b.dataset.themePick === choice));
    });
  }
  function pickTheme(choice) {
    if (choice === "system") store.del("cssp-theme");
    else store.set("cssp-theme", choice);
    applyTheme(choice);
  }
  applyTheme(currentChoice());
  $("#tg").onclick = function () {
    pickTheme(root.getAttribute("data-theme") === "dark" ? "light" : "dark");
  };
  $$("[data-theme-pick]").forEach(function (b) {
    b.onclick = function () {
      pickTheme(b.dataset.themePick);
    };
  });
  try {
    matchMedia("(prefers-color-scheme: dark)").addEventListener(
      "change",
      function () {
        if (currentChoice() === "system") applyTheme("system");
      },
    );
  } catch (e) {}

  /* ---- Currency (amounts are stored in PHP, same rates as the shop) ---- */
  var rates = { PHP: 1, USD: 0.0172, EUR: 0.0159 },
    sym = { PHP: "₱", USD: "$", EUR: "€" },
    cur = store.get("cssp-cur");
  if (!rates[cur]) cur = "PHP";
  function fmt(p) {
    return (
      sym[cur] +
      (p * rates[cur]).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })
    );
  }
  function renderPrices() {
    $$("[data-php]").forEach(function (el) {
      el.textContent = fmt(parseFloat(el.dataset.php) || 0);
    });
    $("#curCode").textContent = cur;
    $$("#acCur [data-cur]").forEach(function (b) {
      b.setAttribute("aria-checked", String(b.dataset.cur === cur));
    });
  }
  $$("[data-cur]").forEach(function (b) {
    b.addEventListener("click", function () {
      cur = b.dataset.cur;
      store.set("cssp-cur", cur);
      closeDD();
      renderPrices();
    });
  });
  renderPrices();

  /* ---- Navbar: currency dropdown + mobile menu ---- */
  var menu = $("#menu"),
    burger = $("#burger");
  function closeDD() {
    $$(".dd.open").forEach(function (d) {
      d.classList.remove("open");
      $("button", d).setAttribute("aria-expanded", "false");
    });
  }
  $$(".dd").forEach(function (d) {
    $("button", d).addEventListener("click", function (e) {
      e.stopPropagation();
      var was = d.classList.contains("open");
      closeDD();
      if (!was) {
        d.classList.add("open");
        $("button", d).setAttribute("aria-expanded", "true");
      }
    });
  });
  burger.onclick = function (e) {
    e.stopPropagation();
    var o = !menu.classList.contains("open");
    menu.classList.toggle("open", o);
    burger.setAttribute("aria-expanded", String(o));
  };
  document.addEventListener("click", function (e) {
    if (!e.target.closest(".dd")) closeDD();
    if (!e.target.closest(".menu") && !e.target.closest("#burger")) {
      menu.classList.remove("open");
      burger.setAttribute("aria-expanded", "false");
    }
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      closeDD();
      menu.classList.remove("open");
    }
  });

  /* ---- Cart count (same storage the shop uses) ---- */
  (function () {
    var n = 0;
    try {
      var c = window.CSSPSiteState && window.CSSPSiteState.getCart();
      (c || []).forEach(function () {
        n += 1;
      });
    } catch (e) {}
    var b = $("#cartCount");
    b.textContent = String(n);
    b.setAttribute(
      "aria-label",
      n + (n === 1 ? " item in cart" : " items in cart"),
    );
  })();

  /* ---- Tabs (works with the URL hash, so #orders can be linked to) ---- */
  var TABS = ["overview", "orders", "support", "profile", "addresses", "preferences"],
    tabBtns = $$("[data-tab]"),
    panels = $$("[data-panel]"),
    main = $("#acMain");
  function showTab(name, push) {
    if (TABS.indexOf(name) < 0) name = "overview";
    tabBtns.forEach(function (b) {
      var on = b.dataset.tab === name;
      b.setAttribute("aria-selected", String(on));
      b.tabIndex = on ? 0 : -1;
    });
    panels.forEach(function (p) {
      p.classList.toggle("on", p.dataset.panel === name);
    });
    if (push && location.hash !== "#" + name) {
      history.replaceState(null, "", "#" + name);
    }
    if (name === "support") loadSupport();
  }
  function fromHash() {
    var h = location.hash.replace("#", "");
    showTab(TABS.indexOf(h) >= 0 ? h : main.dataset.active, false);
  }
  tabBtns.forEach(function (b, i) {
    b.addEventListener("click", function () {
      showTab(b.dataset.tab, true);
      window.scrollTo({
        top: Math.max(
          0,
          $(".ac-layout").getBoundingClientRect().top + scrollY - 110,
        ),
        behavior: "smooth",
      });
    });
    b.addEventListener("keydown", function (e) {
      var d =
        e.key === "ArrowDown" || e.key === "ArrowRight"
          ? 1
          : e.key === "ArrowUp" || e.key === "ArrowLeft"
            ? -1
            : 0;
      if (!d) return;
      e.preventDefault();
      var n = tabBtns[(i + d + tabBtns.length) % tabBtns.length];
      n.focus();
      showTab(n.dataset.tab, true);
    });
  });
  $$("[data-go]").forEach(function (a) {
    a.addEventListener("click", function (e) {
      e.preventDefault();
      showTab(a.dataset.go, true);
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  });
  window.addEventListener("hashchange", fromHash);
  fromHash();

  var supportForm = $("#accountSupportForm"),
    supportStatus = $("#accountSupportStatus"),
    supportThreads = $("#accountSupportThreads");
  function supportToast(message) {
    var container = $("#toastContainer");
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
  function supportMessage(message, isError) {
    if (!supportStatus) return;
    supportStatus.textContent = message;
    supportStatus.classList.toggle("error", Boolean(isError));
    if (isError) supportToast(message);
  }
  function supportRequest(url, options) {
    return fetch(url, Object.assign({ credentials: "same-origin", headers: { Accept: "application/json" } }, options || {}))
      .then(async function (response) {
        var result;
        try { result = await response.json(); }
        catch (error) { throw new Error("The server returned an invalid response."); }
        if (!response.ok) throw new Error(result.error || "The request could not be completed.");
        return result;
      });
  }
  function sendSupport(payload) {
    return supportRequest("./api/auth.php?action=session").then(function (session) {
      payload.csrf_token = session.csrf_token || "";
      return supportRequest("./api/support.php", {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
    });
  }
  function loadSupport() {
    if (!supportThreads) return;
    supportThreads.replaceChildren();
    supportRequest("./api/support.php")
      .then(function (result) {
        var tickets = result.tickets || [];
        tickets.forEach(function (ticket) {
          var card = document.createElement("article"),
            heading = document.createElement("h3"),
            info = document.createElement("p"),
            messages = document.createElement("div");
          card.className = "ac-support-thread";
          heading.textContent = ticket.subject;
          info.className = "ac-muted";
          info.textContent = ticket.category.replace(/_/g, " ") + " · " + ticket.status.replace(/_/g, " ") +
            (ticket.rating ? " · " + ticket.rating + "/5" : "");
          messages.className = "ac-support-messages";
          (ticket.messages || []).forEach(function (message) {
            var line = document.createElement("p");
            line.textContent = (message.author_role === "admin" ? "CSSP: " : "You: ") + message.message;
            messages.appendChild(line);
          });
          card.append(heading, info, messages);
          if (ticket.status !== "closed") {
            var replyForm = document.createElement("form"),
              reply = document.createElement("textarea"),
              button = document.createElement("button");
            replyForm.className = "ac-support-reply";
            reply.maxLength = 3000;
            reply.required = true;
            reply.placeholder = "Reply to this thread";
            button.type = "submit";
            button.className = "pill o";
            button.textContent = "Send reply";
            replyForm.append(reply, button);
            replyForm.addEventListener("submit", function (event) {
              event.preventDefault();
              var text = reply.value.trim();
              if (text.length < 2) {
                reply.focus();
                supportMessage("Enter a reply of at least 2 characters.", true);
                return;
              }
              button.disabled = true;
              sendSupport({ action: "message", ticket_id: ticket.id, message: text })
                .then(function () { loadSupport(); supportMessage("Reply sent.", false); })
                .catch(function (error) { supportMessage(error.message, true); })
                .finally(function () { button.disabled = false; });
            });
            card.appendChild(replyForm);
          }
          supportThreads.appendChild(card);
        });
        if (!result.tickets || !result.tickets.length) {
          var empty = document.createElement("p");
          empty.className = "ac-muted";
          empty.textContent = "No message threads yet.";
          supportThreads.appendChild(empty);
        }
        renderOrderFeedback(tickets);
      })
      .catch(function (error) { supportMessage(error.message, true); });
  }
  function renderOrderFeedback(tickets) {
    $$(".ac-order-feedback[data-order-feedback]").forEach(function (container) {
      container.replaceChildren();
      var orderId = Number(container.dataset.orderFeedback),
        orderNo = container.dataset.orderNumber || "",
        previous = tickets.find(function (ticket) {
          return Number(ticket.order_id) === orderId && ticket.category === "feedback";
        });
      if (previous) {
        var thanks = document.createElement("p");
        thanks.className = "ac-order-rating-saved";
        thanks.textContent = "Thank you for rating this order " + previous.rating + "/5.";
        container.appendChild(thanks);
        return;
      }

      var form = document.createElement("form"),
        title = document.createElement("h4"),
        ratingLabel = document.createElement("label"),
        rating = document.createElement("select"),
        messageLabel = document.createElement("label"),
        message = document.createElement("textarea"),
        status = document.createElement("p"),
        button = document.createElement("button");
      form.className = "ac-order-rating-form";
      title.textContent = "Rate this delivered order";
      ratingLabel.textContent = "Rating";
      rating.name = "rating";
      rating.required = true;
      var placeholder = document.createElement("option");
      placeholder.value = "";
      placeholder.textContent = "Choose a rating";
      rating.appendChild(placeholder);
      [["5", "5 - Excellent"], ["4", "4 - Good"], ["3", "3 - Fair"], ["2", "2 - Poor"], ["1", "1 - Very poor"]]
        .forEach(function (item) {
          var option = document.createElement("option");
          option.value = item[0];
          option.textContent = item[1];
          rating.appendChild(option);
        });
      ratingLabel.appendChild(rating);
      messageLabel.textContent = "Feedback";
      message.name = "message";
      message.required = true;
      message.maxLength = 3000;
      message.rows = 3;
      message.placeholder = "Tell us how the order went";
      messageLabel.appendChild(message);
      status.className = "ac-muted";
      status.setAttribute("aria-live", "polite");
      button.type = "submit";
      button.className = "pill o";
      button.textContent = "Send rating";
      form.append(title, ratingLabel, messageLabel, status, button);
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        var text = message.value.trim();
        if (!/^[1-5]$/.test(rating.value) || text.length < 3) {
          supportToast("Choose a rating and enter feedback of at least 3 characters.");
          status.textContent = "Choose a rating and enter feedback of at least 3 characters.";
          return;
        }
        button.disabled = true;
        sendSupport({
          action: "create",
          category: "feedback",
          order_id: orderId,
          subject: "Order feedback: " + orderNo,
          rating: rating.value,
          message: text,
        }).then(function () {
          supportToast("Thank you for your order feedback.");
          loadSupport();
        }).catch(function (error) {
          status.textContent = error.message;
          supportToast(error.message);
        }).finally(function () { button.disabled = false; });
      });
      container.appendChild(form);
    });
  }

  document.addEventListener("click", function (event) {
    var button = event.target.closest("[data-confirm-cod]");
    if (!button) return;
    var orderNo = button.dataset.confirmCod;
    button.disabled = true;
    supportRequest("./api/auth.php?action=session").then(function (session) {
      return supportRequest("./api/orders.php", {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "confirm_cod",
          order_no: orderNo,
          csrf_token: session.csrf_token || "",
        }),
      });
    }).then(function () {
      supportToast("Cash payment confirmation saved.");
      window.setTimeout(function () { window.location.reload(); }, 500);
    }).catch(function (error) {
      button.disabled = false;
      supportToast(error.message);
    });
  });
  if (supportForm) {
    var categorySelect = $('select[name="category"]', supportForm),
      ratingWrap = $("#accountRatingWrap"),
      ratingSelect = $('select[name="rating"]', supportForm);
    categorySelect.addEventListener("change", function () {
      var isFeedback = categorySelect.value === "feedback";
      ratingWrap.hidden = !isFeedback;
      ratingSelect.required = isFeedback;
    });
    supportForm.addEventListener("submit", function (event) {
      event.preventDefault();
      var data = new FormData(supportForm),
        subject = String(data.get("subject") || "").trim(),
        message = String(data.get("message") || "").trim(),
        category = String(data.get("category") || "");
      if (subject.length < 3 || message.length < 3) {
        supportMessage("Enter a subject (at least 3 characters) and message (at least 3 characters).", true);
        return;
      }
      if (category === "feedback" && !/^[1-5]$/.test(String(data.get("rating") || ""))) {
        supportMessage("Choose a rating from 1 to 5.", true);
        return;
      }
      var button = $('button[type="submit"]', supportForm);
      button.disabled = true;
      supportMessage("Sending…", false);
      sendSupport({
        action: "create",
        category: category,
        subject: subject,
        message: message,
        rating: category === "feedback" ? String(data.get("rating")) : "",
      }).then(function () {
        supportForm.reset();
        ratingWrap.hidden = true;
        ratingSelect.required = false;
        supportMessage("Your message was sent to CSSP.", false);
        loadSupport();
      }).catch(function (error) { supportMessage(error.message, true); })
        .finally(function () { button.disabled = false; });
    });
    $("#refreshSupport").addEventListener("click", loadSupport);
  }
  if ($$(".ac-order-feedback[data-order-feedback]").length) loadSupport();

  /* ---- Flash message ---- */
  var flash = $("#acFlash");
  if (flash) {
    $("[data-dismiss]", flash).onclick = function () {
      flash.remove();
    };
    if (flash.classList.contains("ok")) {
      setTimeout(function () {
        if (flash.parentNode) flash.remove();
      }, 6000);
    } else if (flash.classList.contains("err")) {
      supportToast(flash.textContent.trim());
    }
  }

  /* ---- Orders: search + status filter ---- */
  var list = $("#acOrders");
  if (list) {
    var q = $("#acQ"),
      chips = $$("#acChips button"),
      none = $("#acNone"),
      count = $("#acCount"),
      orders = $$(".ac-order", list),
      group = "all";
    var apply = function () {
      var term = q.value.trim().toLowerCase(),
        shown = 0;
      orders.forEach(function (o) {
        var ok =
          (group === "all" || o.dataset.group === group) &&
          (!term || o.dataset.search.indexOf(term) >= 0);
        o.hidden = !ok;
        if (ok) shown++;
      });
      none.hidden = shown > 0;
      count.textContent =
        shown === orders.length
          ? orders.length + " total"
          : shown + " of " + orders.length;
    };
    q.addEventListener("input", apply);
    chips.forEach(function (c) {
      c.addEventListener("click", function () {
        chips.forEach(function (x) {
          x.classList.toggle("on", x === c);
        });
        group = c.dataset.f;
        apply();
      });
    });
  }

  /* ---- Print one order as a receipt ---- */
  $$("[data-print]").forEach(function (b) {
    b.addEventListener("click", function () {
      var o = b.closest(".ac-order");
      if (!o) return;
      o.classList.add("printing");
      document.body.classList.add("ac-printing");
      var done = function () {
        o.classList.remove("printing");
        document.body.classList.remove("ac-printing");
        window.removeEventListener("afterprint", done);
      };
      window.addEventListener("afterprint", done);
      window.print();
    });
  });

  /* ---- Confirm before cancelling an order / removing an address ---- */
  $$("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (!confirm(f.dataset.confirm)) e.preventDefault();
    });
  });

  /* ---- Profile: live avatar preview ---- */
  var prev = $("#acAvPrev"),
    nameIn = $("#pf-name"),
    hero = $("#acAvatar"),
    COLORS = ["forest", "pine", "olive", "sage", "moss", "charcoal"];
  function initials(s) {
    var p = s.trim().split(/\s+/).filter(Boolean);
    if (!p.length) return "?";
    return (
      p[0].charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : "")
    ).toUpperCase();
  }
  function setAv(el, color) {
    COLORS.forEach(function (c) {
      el.classList.remove("ac-av--" + c);
    });
    el.classList.add("ac-av--" + color);
  }
  if (prev && nameIn) {
    nameIn.addEventListener("input", function () {
      prev.textContent = initials(nameIn.value);
    });
    $$('input[name="avatar_color"]').forEach(function (r) {
      r.addEventListener("change", function () {
        setAv(prev, r.value);
        if (hero) setAv(hero, r.value);
      });
    });
  }

  /* ---- Log out through the shop's own login API ---- */
  $$("[data-logout]").forEach(function (b) {
    b.addEventListener("click", function () {
      b.disabled = true;
      var opts = {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      };
      fetch("./api/auth.php?action=session", opts)
        .then(function (r) {
          return r.json();
        })
        .then(function (d) {
          return fetch("./api/auth.php?action=logout", {
            method: "POST",
            credentials: "same-origin",
            headers: {
              Accept: "application/json",
              "Content-Type": "application/json",
            },
            body: JSON.stringify({ csrf_token: (d && d.csrf_token) || "" }),
          });
        })
        .catch(function () {})
        .then(function () {
          try {
            sessionStorage.removeItem("cssp-authed");
          } catch (e) {}
          window.location.href = "./index.php";
        });
    });
  });
})();
