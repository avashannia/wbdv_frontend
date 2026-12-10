(function () {
  "use strict";
  var $ = function (s, c) {
      return (c || document).querySelector(s);
    },
    $$ = function (s, c) {
      return Array.from((c || document).querySelectorAll(s));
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
    };

  /* Home-page orderable catalog mirrors the seeded products table in wbdv_dashboard.sql. */
  var CAT = {
    U: "Coveralls & Uniforms",
    K: "Chef & Kitchen",
    J: "Jackets & Rainwear",
    F: "Safety Footwear",
  };
  var P = [
    ["U", "Coveralls (Royal Blue)", 1000, "user-shield", "Bestseller", "UNI-PR1", "assets/Products/UNI-PR1-Front-Coverall (Blue).png"],
    ["U", "Coveralls (Orange)", 1000, "user-shield", "New", "UNI-PR2", "assets/Products/UNI-PR2-Front-Coverall (Orange).png"],
    ["U", "Coveralls (Khaki)", 1000, "user-shield", "Sale", "UNI-PR3", "assets/Products/UNI-PR3-Front-Coverall (Khaki).png"],
    ["K", "Chef's Polo Long Sleeve (Ver. 1)", 800, "utensils", "New", "UNI-PR4", "assets/Products/UNI-PR4-Front-Top1.png"],
    ["K", "Chef's Polo Long Sleeve (Ver. 2)", 950, "utensils", "New", "UNI-PR5", "assets/Products/UNI-PR5-Front-Top2.png"],
    ["K", "Kitchen Crew Polo", 800, "utensils", "Bestseller", "UNI-PR6", "assets/Products/UNI-PR6-Front-Top3.png"],
    ["K", "Chef's Pants", 500, "utensils", "Sale", "UNI-PR7", "assets/Products/UNI-PR7-Front-Pants1.png"],
    ["K", "Kitchen Crew Checkered Pants", 500, "utensils", "Bestseller", "UNI-PR8", "assets/Products/UNI-PR8-Front-Pants2.png"],
    ["J", "Winter Jacket", 1500, "wind", "New", "UNI-PR9", "assets/Products/UNI-PR9-Front-Jacket1.png"],
    ["J", "Ordinary Jacket", 1500, "wind", "New", "UNI-PR10", "assets/Products/UNI-PR10-Front-Jacket2.png"],
    ["F", "MG Safety (High Cut)", 1500, "shoe-prints", "Bestseller", "SHO-PR1", "assets/Products/SHO-PR1-Front-High Cut (MG Safety).png"],
    ["F", "Rockwinner (Low Cut)", 1200, "shoe-prints", "New", "SHO-PR2", "assets/Products/SHO-PR2-Front-Low Cut (Rockwinner).png"],
    ["F", "MG Safety (Low Cut)", 1200, "shoe-prints", "Sale", "SHO-PR3", "assets/Products/SHO-PR3-Front-Low Cut (MG Safety).png"],
  ];
  var SLIDES = P.map(function (_, index) { return index; });
  var UNIFORM_SIZES = [
      ["S", "Small"],
      ["M", "Medium"],
      ["L", "Large"],
      ["XL", "X-Large"],
      ["2XL", "XX-Large"],
    ],
    SHOE_SIZES = [
      ["7", "PH 7 (EU 41 · 26.0 cm)"],
      ["8", "PH 8 (EU 42 · 26.7 cm)"],
      ["9", "PH 9 (EU 43 · 27.3 cm)"],
      ["10", "PH 10 (EU 44 · 28.0 cm)"],
      ["11", "PH 11 (EU 45 · 28.7 cm)"],
    ];

  function productSizes(product) {
    return product[5].indexOf("SHO-") === 0 ? SHOE_SIZES : UNIFORM_SIZES;
  }

  function sizeSelect(product, index) {
    return (
      '<select class="product-size" aria-label="Choose size for ' +
      product[1] +
      '" data-size-choice="' +
      index +
      '"><option value="">Choose size</option>' +
      productSizes(product)
        .map(function (size) {
          return '<option value="' + size[0] + '">' + size[1] + "</option>";
        })
        .join("") +
      "</select>"
    );
  }

  /* ---- Theme (saved, respects system preference) ---- */
  function setTheme(t) {
    root.setAttribute("data-theme", t);
    $("#tg").innerHTML =
      '<i class="fa-solid fa-' + (t === "dark" ? "sun" : "moon") + '"></i>';
    store.set("cssp-theme", t);
  }
  setTheme(
    store.get("cssp-theme") ||
      (matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light"),
  );
  $("#tg").onclick = function () {
    setTheme(root.getAttribute("data-theme") === "dark" ? "light" : "dark");
  };

  /* ---- Navbar: dropdowns (click, desktop hover, keyboard), mobile menu, scroll state ---- */
  var nav = $("#nav"),
    menu = $("#menu"),
    burger = $("#burger"),
    hoverMQ = matchMedia("(hover:hover) and (min-width:992px)"),
    hT;
  function closeDD() {
    $$(".dd.open").forEach(function (d) {
      d.classList.remove("open");
      $("button", d).setAttribute("aria-expanded", "false");
    });
  }
  function openDD(d, byHover) {
    closeDD();
    d.classList.add("open");
    d.dataset.h = byHover ? "1" : "";
    $("button", d).setAttribute("aria-expanded", "true");
  }
  function setMenu(o) {
    menu.classList.toggle("open", o);
    burger.setAttribute("aria-expanded", o);
  }
  $$(".dd").forEach(function (d) {
    $("button", d).addEventListener("click", function (e) {
      e.stopPropagation();
      var was = d.classList.contains("open") && d.dataset.h !== "1";
      was ? closeDD() : openDD(d, false);
    });
    if (!d.closest(".menu")) return;
    d.addEventListener("pointerenter", function (e) {
      if (e.pointerType === "mouse" && hoverMQ.matches) {
        clearTimeout(hT);
        hT = setTimeout(function () {
          openDD(d, true);
        }, 90);
      }
    });
    d.addEventListener("pointerleave", function (e) {
      if (e.pointerType === "mouse" && hoverMQ.matches) {
        clearTimeout(hT);
        hT = setTimeout(closeDD, 220);
      }
    });
  });
  burger.onclick = function (e) {
    e.stopPropagation();
    setMenu(!menu.classList.contains("open"));
  };
  $$(".menu a").forEach(function (a) {
    a.addEventListener("click", function () {
      closeDD();
      setMenu(false);
    });
  });
  document.addEventListener("click", function (e) {
    if (!e.target.closest(".dd")) closeDD();
    if (!e.target.closest("#menu,#burger")) setMenu(false);
  });

  /* ---- Scroll: navbar shrink, back-to-top, progress bar, scroll-fill statement ---- */
  var fillText = $("#fillText"),
    fillIn = $(".fill-in"),
    sec = $(".fill"),
    spans = [];
  if (fillText && fillIn && sec) {
    var fillParts = [];
    Array.prototype.slice.call(fillText.childNodes).forEach(function (nd) {
      if (nd.nodeType === 3)
        nd.textContent
          .split(/\s+/)
          .filter(Boolean)
          .forEach(function (w) {
            fillParts.push('<span class="w">' + w + "</span>");
          });
      else if (nd.nodeType === 1) {
        nd.classList.add("w");
        fillParts.push(nd.outerHTML);
      }
    });
    fillText.innerHTML = fillParts.join(" ");
    spans = $$("#fillText .w");
  }
  function onScroll() {
    var h = root.scrollHeight - innerHeight;
    nav.classList.toggle("scrolled", scrollY > 10);
    var toTop = $("#toTop"),
      progress = $("#prog");
    if (toTop) toTop.classList.toggle("show", scrollY > 500);
    if (progress && h > 0) progress.style.width = (scrollY / h) * 100 + "%";
    if (fillText && fillIn && sec) {
      var r = sec.getBoundingClientRect(),
        pin =
          r.height -
          parseFloat(getComputedStyle(sec).paddingBottom) -
          fillIn.offsetHeight,
        st = innerHeight * 0.7,
        en = innerHeight * 0.26 - pin * 0.8,
        k = Math.min(Math.max((st - r.top) / (st - en), 0), 1);
      spans.forEach(function (s, i) {
        s.classList.toggle("on", i < Math.ceil(k * spans.length));
      });
      fillIn.classList.toggle("done", k >= 0.98);
    }
    closeDD();
  }
  addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  var toTopButton = $("#toTop");
  if (toTopButton) toTopButton.onclick = function () {
    try {
      scrollTo({ top: 0, behavior: "smooth" });
    } catch (err) {
      scrollTo(0, 0);
    }
  };

  /* ---- Currency (base PHP) ---- */
  var rates = { PHP: 1, USD: 0.0172, EUR: 0.0159 },
    sym = { PHP: "₱", USD: "$", EUR: "€" },
    cur = store.get("cssp-cur") || "PHP";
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
    $$("[data-price]").forEach(function (el) {
      $(".price", el).textContent = fmt(+el.dataset.price);
    });
    $("#curCode").textContent = cur;
    renderCart();
  }
  $$("[data-cur]").forEach(function (b) {
    b.onclick = function () {
      cur = b.dataset.cur;
      store.set("cssp-cur", cur);
      closeDD();
      renderPrices();
    };
  });

  /* ---- Cart ---- */
  var cart = window.CSSPSiteState.getCart() || [];
  function saveCart() {
    if (!window.CSSPSiteState.setCart(cart)) {
      toast("Your cart could not be saved in this browser.");
    }
  }
  function itemImg(item) {
    var src = item.image || item.img || item.picture || item.front || "";
    var p = P.find(function (x) {
      return x[1] === item.name;
    });
    if (!src && p && p[6]) src = p[6];
    return { src: src, icon: (p && p[3]) || "shirt" };
  }
  function renderCart() {
    var n = 0,
      t = 0,
      list = $("#cartList");
    list.replaceChildren();
    if (cart.length === 0) {
      var empty = document.createElement("div");
      empty.className = "cart-empty";
      empty.innerHTML =
        '<i class="fa-solid fa-bag-shopping"></i>Your cart is empty.';
      list.appendChild(empty);
    }
    cart.forEach(function (item, index) {
      n += item.quantity;
      if (item.selected !== false) t += item.price * item.quantity;
      var im = itemImg(item),
        row = document.createElement("div"),
        pic = document.createElement("div"),
        info = document.createElement("div"),
        name = document.createElement("b"),
        selection = document.createElement("label"),
        checkbox = document.createElement("input"),
        meta = document.createElement("small"),
        qty = document.createElement("div"),
        right = document.createElement("div"),
        price = document.createElement("span"),
        remove = document.createElement("button");
      row.className = "ci";
      pic.className = "ci-img";
      var icon = '<i class="fa-solid fa-' + im.icon + '"></i>';
      if (im.src) {
        var img = document.createElement("img");
        img.alt = item.name;
        img.loading = "lazy";
        img.src = im.src;
        img.onerror = function () {
          pic.innerHTML = icon;
        };
        pic.appendChild(img);
      } else pic.innerHTML = icon;
      info.className = "ci-info";
      selection.className = "ci-select";
      checkbox.type = "checkbox";
      checkbox.checked = item.selected !== false;
      checkbox.dataset.cartSelect = String(index);
      checkbox.setAttribute("aria-label", "Select " + item.name + " for checkout");
      selection.appendChild(checkbox);
      selection.appendChild(document.createTextNode(" Checkout"));
      name.textContent = item.name;
      meta.textContent =
        (item.sizeLabel
          ? item.sizeLabel + " · "
          : item.sku
            ? ""
            : "Quote item · ") +
        fmt(item.price) +
        " each";
      qty.className = "ci-qty";
      qty.innerHTML =
        '<button type="button" data-q="-1" data-i="' +
        index +
        '" aria-label="Decrease quantity">&minus;</button><span>' +
        item.quantity +
        '</span><button type="button" data-q="1" data-i="' +
        index +
        '" aria-label="Increase quantity">+</button>';
      right.className = "ci-r";
      price.textContent = fmt(item.price * item.quantity);
      remove.type = "button";
      remove.dataset.rm = String(index);
      remove.setAttribute("aria-label", "Remove " + item.name);
      remove.innerHTML = '<i class="fa-solid fa-trash"></i>';
      info.appendChild(name);
      info.appendChild(selection);
      info.appendChild(meta);
      info.appendChild(qty);
      right.appendChild(price);
      right.appendChild(remove);
      row.appendChild(pic);
      row.appendChild(info);
      row.appendChild(right);
      list.appendChild(row);
    });
    $("#cartCount").textContent = String(n);
    $("#cartCount").setAttribute(
      "aria-label",
      n + (n === 1 ? " item in cart" : " items in cart"),
    );
    $("#cartTot").textContent = fmt(t);
  }
  function add(i, size) {
    var product = P[i];
    var sku = product[5],
      sizeChoice = productSizes(product).find(function (choice) {
        return choice[0] === size;
      });
    if (!sizeChoice) {
      toast("Choose a size before adding this product.");
      return;
    }
    var f = cart.find(function (c) {
      return c.sku === sku && c.size === size;
    });
    if (window.CSSPInventory && Number.isFinite(window.CSSPInventory[sku])) {
      if (window.CSSPInventory[sku] <= 0) {
        toast("This product is out of stock.");
        return;
      }
      if ((f ? f.quantity : 0) >= window.CSSPInventory[sku]) {
        toast("Only " + window.CSSPInventory[sku] + " unit(s) are currently available.");
        return;
      }
    }
    if (f && f.quantity >= 999) {
      toast("A maximum of 999 units can be ordered per item.");
      return;
    }
    if (f) {
      f.quantity += 1;
      f.selected = true;
    }
    else {
      cart.push({
        sku: sku,
        name: product[1],
        price: product[2],
        quantity: 1,
        size: size,
        sizeLabel: sizeChoice[1],
        selected: true,
      });
    }
    saveCart();
    renderCart();
    toast(product[1] + " added to cart");
    var c = $("#cartCount");
    c.classList.remove("bump");
    void c.offsetWidth;
    c.classList.add("bump");
  }
  function toast(m) {
    var container = $("#toastContainer");
    if (!container) {
      container = document.createElement("div");
      container.id = "toastContainer";
      document.body.appendChild(container);
    }
    var t = document.createElement("div");
    t.className = "toast";
    t.textContent = m;
    container.appendChild(t);
    setTimeout(function () {
      t.remove();
    }, 1800);
  }
  $("#cartList").onclick = function (e) {
    var select = e.target.closest("[data-cart-select]");
    if (select) {
      var selectedItem = cart[Number(select.dataset.cartSelect)];
      if (!selectedItem) return;
      selectedItem.selected = select.checked;
      saveCart();
      renderCart();
      return;
    }
    var q = e.target.closest("[data-q]");
    if (q) {
      var it = cart[Number(q.dataset.i)];
      if (!it) return;
      var next = it.quantity + Number(q.dataset.q);
      if (next < 1) return;
      if (next > 999) {
        toast("A maximum of 999 units can be ordered per item.");
        return;
      }
      if (next > 0 && window.CSSPInventory &&
          Number.isFinite(window.CSSPInventory[it.sku]) &&
          next > window.CSSPInventory[it.sku]) {
        toast("Only " + window.CSSPInventory[it.sku] + " unit(s) are currently available.");
        return;
      }
      it.quantity = next;
      saveCart();
      renderCart();
      return;
    }
    var b = e.target.closest("[data-rm]");
    var index = b ? Number(b.dataset.rm) : -1;
    if (Number.isInteger(index) && cart[index]) {
      var item = cart[index];
      if (window.CSSPCartConfirm) {
        window.CSSPCartConfirm.open("Remove this item from your cart?", function () {
          var currentIndex = cart.findIndex(function (entry) {
            return entry.sku === item.sku && entry.size === item.size;
          });
          if (currentIndex < 0) return;
          cart.splice(currentIndex, 1);
          saveCart();
          renderCart();
        });
      } else {
        cart.splice(index, 1);
        saveCart();
        renderCart();
      }
    }
  };
  window.CSSPSiteState.onCartChange(function (updatedCart) {
    cart = updatedCart;
    renderCart();
  });
  var proceedCheckout = $("[data-proceed-checkout]");
  if (proceedCheckout) proceedCheckout.addEventListener("click", function (event) {
    event.preventDefault();
    event.stopPropagation();
    if (!cart.length) {
      toast("Add a product to your cart before checking out.");
      return;
    }
    if (
      cart.some(function (item) {
        return !item.sku || !item.size;
      })
    ) {
      toast("Remove quote-only items from your cart before online checkout.");
      return;
    }
    if (window.CSSPCheckout && window.CSSPCheckout.open) {
      window.CSSPCheckout.open();
    } else {
      toast("Checkout is unavailable. Please refresh and try again.");
    }
  });

  /* ---- Product marquee ---- */
  var tiles = SLIDES.map(function (i) {
    var p = P[i];
    return (
      '<div class="mt" data-price="' +
      p[2] +
      '" data-stock-sku="' +
      p[5] +
      '">' +
      (p[6]
        ? '<img src="' + p[6] + '" alt="' + p[1] + '" loading="lazy">'
        : '<i class="fa-solid fa-' + p[3] + '"></i>') +
      '<div class="cap"><b>' +
      p[1] +
      '</b><span class="price"></span><span class="home-stock" data-stock-label="' +
      p[5] +
      '">Checking stock…</span>' +
      sizeSelect(p, i) +
      '<button class="pill" data-add="' +
      i +
      '" data-stock-sku="' +
      p[5] +
      '">Add to cart</button></div></div>'
    );
  }).join("");
  var productMarquee = $("#mrq");
  if (productMarquee) {
    productMarquee.innerHTML = '<div class="trk">' + tiles + tiles + "</div>";
    productMarquee.onclick = function (e) {
      var b = e.target.closest("[data-add]");
      if (b) {
        var index = Number(b.dataset.add),
          choice = $('[data-size-choice="' + index + '"]', b.closest(".mt"));
        add(index, choice && choice.value);
      }
    };
  }

  /* ---- Overlays: drawer, modals, search, Esc ---- */
  function closeAll() {
    $$(".ov.open,.drawer.open,.cart-scrim.open").forEach(function (o) {
      o.classList.remove("open");
    });
  }
  function placeSearch() {
    var bx = $("#search .box");
    if (bx)
      bx.style.marginTop =
        Math.round(nav.getBoundingClientRect().bottom + 8) + "px";
  }
  addEventListener(
    "scroll",
    function () {
      if ($("#search").classList.contains("open")) placeSearch();
    },
    { passive: true },
  );
  function openOv(el) {
    closeAll();
    el.classList.add("open");
    if (el.id === "drawer") {
      var scrim = $("#cartScrim");
      if (scrim) scrim.classList.add("open");
    }
    if (el.id === "search") placeSearch();
    var f = $("input", el);
    if (f)
      setTimeout(function () {
        f.focus();
      }, 120);
  }
  $("#cartBtn").onclick = function () {
    openOv($("#drawer"));
  };
  $("#searchBtn").onclick = function () {
    if ($("#search").classList.contains("open")) closeAll();
    else openOv($("#search"));
  };
  document.addEventListener("click", function (e) {
    var accountLink = e.target.closest("[data-account-link]");
    if (accountLink) {
      e.preventDefault();
      e.stopImmediatePropagation();
      if (window.CSSPCheckout && window.CSSPCheckout.openLogin) {
        window.CSSPCheckout.openLogin();
      } else {
        toast("Sign in is loading. Please try again.");
      }
      return;
    }
    var o = e.target.closest("[data-open]");
    if (o) {
      e.preventDefault();
      setMenu(false);
      if (o.dataset.open === "quote" && cart.length) {
        var message = $('textarea[name="msg"]', $("#quote"));
        if (message && !message.value.trim()) {
          message.value = cart
            .map(function (item) {
              return (
                item.name +
                (item.sizeLabel ? " (" + item.sizeLabel + ")" : "") +
                " × " +
                item.quantity
              );
            })
            .join("\n");
        }
      }
      openOv($("#" + o.dataset.open));
    }
    if (
      e.target.closest("[data-close]") ||
      e.target.classList.contains("ov") ||
      e.target.id === "cartScrim"
    )
      closeAll();
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      closeAll();
      closeDD();
      setMenu(false);
      fmSet(false);
    }
  });

  /* ---- Live search over the orderable catalog ---- */
  $("#q").oninput = function () {
    var v = this.value.toLowerCase().trim();
    $("#sr").innerHTML = v
      ? P.map(function (p, i) {
          return p[1].toLowerCase().includes(v) ||
            CAT[p[0]].toLowerCase().includes(v)
            ? '<div class="search-result"><img class="search-result-image" src="' +
                p[6] +
                '" alt="" loading="lazy"><div class="search-result-info"><b>' +
                p[1] +
                "</b><span>" +
                fmt(p[2]) +
                "</span></div>" +
                sizeSelect(p, i).replace('class="product-size"', 'class="search-size-pill"') +
                '<button class="pill" data-add="' +
                i +
                '" data-stock-sku="' +
                p[5] +
                '"' +
                (!window.CSSPInventory || !Object.prototype.hasOwnProperty.call(window.CSSPInventory, p[5]) || window.CSSPInventory[p[5]] <= 0 ? " disabled" : "") +
                '">Add</button></div>'
            : "";
        }).join("") || "<p>No matches.</p>"
      : "";
  };
  $("#sr").onclick = function (e) {
    var b = e.target.closest("[data-add]");
    if (b) {
      var index = Number(b.dataset.add),
        choice = $('[data-size-choice="' + index + '"]', b.parentElement);
      add(index, choice && choice.value);
    }
  };

  /* ---- Forms with validation ---- */
  function validate(f) {
    var ok = true;
    $$("input[required]", f).forEach(function (i) {
      var bad =
        !i.value.trim() ||
        (i.type === "email" && !/^\S+@\S+\.\S+$/.test(i.value)) ||
        (i.minLength > 0 && i.value.length < i.minLength);
      i.nextElementSibling.textContent = bad
        ? "Please enter a valid " +
          (i.name === "pw" ? "password (6+ chars)" : i.name)
        : "";
      if (bad) ok = false;
    });
    return ok;
  }
  $("#quote form").onsubmit = function (e) {
    e.preventDefault();
    var form = this;
    if (validate(form)) {
      toast("Quote request sent!");
      form.reset();
      closeAll();
    }
  };

  /* ---- Floating contact buttons with chat bubble beside the tapped button ---- */
  var fm = $("#fm"),
    fi = $("#finfo"),
    pinned = null,
    INFO = {
      call: [
        "Call us",
        "Mon to Sat, 8 AM to 6 PM",
        "+63 900 000 0000",
        "tel:+639000000000",
      ],
      msg: [
        "Email us",
        "We reply within one business day.",
        "hello@example.com",
        "mailto:hello@example.com",
      ],
      share: [
        "Share this page",
        "Copy or share the link with your team.",
        "Share now",
        "#",
      ],
    };
  var fabs = $(".fabs"),
    hideT;
  function fmSet(o) {
    fm.classList.toggle("open", o);
    fabs.classList.toggle("menu-open", o);
    $("#fmMain").setAttribute("aria-expanded", o);
    if (!o) {
      fi.classList.remove("show");
      pinned = null;
    }
  }
  function bubble(b) {
    var t = INFO[b.dataset.info],
      a = $("a", fi),
      r = b.getBoundingClientRect();
    $("b", fi).textContent = t[0];
    $("span", fi).textContent = t[1];
    a.textContent = t[2];
    a.href = t[3];
    a.dataset.act = b.dataset.info;
    fi.style.top = r.top + r.height / 2 + "px";
    fi.style.right = innerWidth - r.left + 16 + "px";
    fi.classList.add("show");
  }
  $("#fmMain").onclick = function (e) {
    e.stopPropagation();
    fmSet(!fm.classList.contains("open"));
  };
  $$(".fm-list .fb").forEach(function (b) {
    b.onpointerenter = function (e) {
      if (e.pointerType === "mouse" && !pinned) bubble(b);
    };
    b.onpointerleave = function (e) {
      if (e.pointerType === "mouse" && !pinned) {
        clearTimeout(hideT);
        hideT = setTimeout(function () {
          fi.classList.remove("show");
        }, 250);
      }
    };
    b.onclick = function (e) {
      e.stopPropagation();
      if (b.dataset.info === "share") {
        fi.classList.remove("show");
        pinned = null;
        doShare();
        return;
      }
      pinned = b;
      bubble(b);
    };
  });
  fi.onpointerenter = function () {
    clearTimeout(hideT);
  };
  fi.onpointerleave = function (e) {
    if (e.pointerType === "mouse" && !pinned) {
      hideT = setTimeout(function () {
        fi.classList.remove("show");
      }, 250);
    }
  };
  /* copy works on http too (clipboard API needs https/localhost, so fall back to execCommand) */
  function copyText(t) {
    if (navigator.clipboard && window.isSecureContext)
      return navigator.clipboard.writeText(t);
    return new Promise(function (ok, no) {
      var ta = document.createElement("textarea");
      ta.value = t;
      ta.setAttribute("readonly", "");
      ta.style.cssText = "position:fixed;top:-100px;opacity:0";
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand("copy") ? ok() : no();
      } catch (err) {
        no(err);
      }
      ta.remove();
    });
  }
  function copyLink(u) {
    copyText(u).then(
      function () {
        toast("Link copied");
      },
      function () {
        window.prompt("Copy this link:", u);
      },
    );
  }
  function doShare() {
    var u = location.href.split("#")[0];
    if (navigator.share) {
      navigator.share({ title: document.title, url: u }).catch(function (err) {
        if (!err || err.name !== "AbortError") copyLink(u);
      });
    } else copyLink(u);
  }
  $("a", fi).onclick = function (e) {
    if (this.dataset.act !== "share") return;
    e.preventDefault();
    fmSet(false);
    doShare();
  };
  document.addEventListener("click", function (e) {
    if (!e.target.closest("#fm,#finfo")) fmSet(false);
  });

  /* ---- Interactive previews: size picker, name-tag embroidery ---- */
  var CHEST = {
    XS: "32–34",
    S: "34–36",
    M: "38–40",
    L: "42–44",
    XL: "46–48",
    "2XL": "50–52",
    "3XL": "54–56",
  };
  var sizePreview = $("#sizes");
  if (sizePreview) sizePreview.onclick = function (e) {
    var b = e.target.closest("button");
    if (!b) return;
    $$("#sizes button").forEach(function (x) {
      x.classList.toggle("on", x === b);
    });
    $("#sizeOut").textContent =
      "Size " + b.textContent + " · chest " + CHEST[b.textContent] + " in";
  };
  var tagInput = $("#tagIn");
  if (tagInput) tagInput.oninput = function () {
    $("#tagOut").textContent = this.value.toUpperCase() || "YOUR NAME";
  };

  /* ---- Reveal on scroll: animations replay every time a part re-enters the screen ---- */
  var chatT = [];
  function chatReset() {
    chatT.forEach(clearTimeout);
    chatT = [];
    $$("#chat .msg").forEach(function (m) {
      m.classList.remove("show");
    });
    $("#dots").classList.remove("on");
  }
  function typeChat() {
    chatReset();
    var m = $$("#chat .msg"),
      d = $("#dots");
    [0, 1, 2].forEach(function (i) {
      chatT.push(
        setTimeout(function () {
          m[i].classList.add("show");
        }, i * 1100),
      );
    });
    chatT.push(
      setTimeout(function () {
        d.classList.add("on");
      }, 3400),
    );
    chatT.push(
      setTimeout(function () {
        d.classList.remove("on");
        m[3].classList.add("show");
      }, 4800),
    );
  }
  function count(el, on) {
    var id = (el._c = (el._c || 0) + 1);
    if (!on) {
      el.textContent = "0";
      return;
    }
    var end = +el.dataset.count,
      t0 = performance.now();
    (function s(t) {
      if (el._c !== id) return;
      var k = Math.min((t - t0) / 1400, 1);
      el.textContent =
        Math.round(end * (1 - Math.pow(1 - k, 3))) + (el.dataset.suf || "");
      if (k < 1) requestAnimationFrame(s);
    })(t0);
  }
  var io = new IntersectionObserver(
    function (es) {
      es.forEach(function (en) {
        var el = en.target,
          on = en.isIntersecting;
        if (el.id === "chat") return on ? typeChat() : chatReset();
        if (el.dataset.count) return count(el, on);
        el.classList.toggle("in", on);
      });
    },
    { threshold: 0.2 },
  );
  $$(".rv,[data-count],#chat").forEach(function (el, i) {
    el.style.setProperty("--i", i % 4);
    io.observe(el);
  });

  /* ---- Hero greeting: PHP prints it for a logged-in session; this also lets your login code call CSSPHello("Name") ---- */
  (function () {
    var box = $("#hiHello");
    if (!box) return;
    function show(name) {
      name = String(name || "")
        .trim()
        .split(/\s+/)[0];
      if (!name) return;
      $("#hiName").textContent = name;
      box.hidden = false;
    }
    window.CSSPHello = show;
    if (!box.hidden) return;
    var S = window.CSSPSiteState || {};
    ["getUserName", "getUser", "getCurrentUser"].some(function (k) {
      if (typeof S[k] !== "function") return false;
      var u;
      try {
        u = S[k]();
      } catch (e) {}
      if (u && typeof u === "object")
        u = u.first_name || u.firstName || u.username || u.name || u.fullName;
      if (u) {
        show(u);
        return true;
      }
      return false;
    });
  })();

  /* ---- Headlines: word-mask reveal ---- */
  $$("h2").forEach(function (h) {
    if (h.closest(".ov") || h.querySelector(".mw")) return;
    var n = 0,
      frag = document.createDocumentFragment();
    h.setAttribute("aria-label", h.textContent.replace(/\s+/g, " ").trim());
    Array.prototype.slice.call(h.childNodes).forEach(function (nd) {
      if (nd.nodeType !== 3) return frag.appendChild(nd);
      nd.textContent.split(/(\s+)/).forEach(function (w) {
        if (!w) return;
        if (/^\s+$/.test(w))
          return frag.appendChild(document.createTextNode(" "));
        var m = document.createElement("span"),
          s = document.createElement("span");
        m.className = "mw";
        m.setAttribute("aria-hidden", "true");
        s.textContent = w;
        s.style.setProperty("--w", n++);
        m.appendChild(s);
        frag.appendChild(m);
      });
    });
    h.textContent = "";
    h.appendChild(frag);
  });

  /* ---- Hero: scroll-driven card transition ----
     p = 0..1 over the pinned runway: card grows to full-bleed, copy swaps, video flies through,
     then the next section slides over as a sheet (that part is plain scroll). */
  (function () {
    var runEl = $(".hero-run");
    if (!runEl) return;
    var card = $(".card"),
      wrap = $(".card-wrap"),
      bks = $$(".bk"),
      hi = $(".hi"),
      lines = $$(".hi .ln > span"),
      hiRest = $$(".hi-hello,.hi-sub,.hi-cta"),
      expl = $(".explore"),
      reduce = matchMedia("(prefers-reduced-motion: reduce)").matches,
      vw,
      vh,
      sw,
      st,
      run,
      small,
      tgt = 0,
      cur = 0,
      raf = 0;
    function clamp01(v) {
      return Math.min(Math.max(v, 0), 1);
    }
    function seg(p, a, b) {
      return clamp01((p - a) / (b - a));
    }
    function ease(t) {
      return t < 0.5
        ? 4 * t * t * t
        : 1 - Math.pow(-2 * t + 2, 3) / 2; /* cubic-bezier(.65,0,.35,1) */
    }
    function render(p) {
      var t = ease(seg(p, 0, 0.32)),
        u = ease(seg(p, 0.3, 0.5)),
        ex = ease(seg(p, 0, 0.2)),
        z = seg(p, 0.3, 1),
        c = ease(seg(p, 0.58, 1)),
        side = ((vw - sw) / 2) * (1 - t),
        tilt = small ? 0 : 1;
      card.style.clipPath =
        "inset(" +
        (st * (1 - t)).toFixed(1) +
        "px " +
        side.toFixed(1) +
        "px " +
        (vh * 0.2 * t).toFixed(1) +
        "px " +
        side.toFixed(1) +
        "px round " +
        (32 * (1 - t) + 24 * c).toFixed(1) +
        "px)";
      wrap.style.transform =
        "rotate(" +
        (2.5 * tilt * (1 - t)).toFixed(2) +
        "deg) scale(" +
        (1 - 0.06 * c).toFixed(4) +
        ")";
      card.style.setProperty("--k", (1 + 0.15 * z + 0.12 * (1 - t)).toFixed(4));
      card.style.setProperty("--dim", (0.35 * c).toFixed(3));
      bks.forEach(function (b, i) {
        b.style.transform =
          "translate(" +
          (-sw * (i ? 0.012 : 0.026) * (1 - t)).toFixed(1) +
          "px," +
          (t * vh * 0.55).toFixed(1) +
          "px) rotate(" +
          ((i ? -2.5 : -5) * tilt * (1 - t)).toFixed(2) +
          "deg)";
        b.style.opacity = (1 - seg(p, 0.04, 0.2)).toFixed(3);
      });
      lines.forEach(function (s) {
        s.style.transform = "translateY(" + (-115 * ex).toFixed(1) + "%)";
      });
      hiRest.forEach(function (e) {
        e.style.transform = "translateY(" + (-40 * ex).toFixed(1) + "px)";
        e.style.opacity = (1 - ex).toFixed(3);
      });
      hi.style.visibility = ex >= 1 ? "hidden" : "visible";
      expl.style.opacity = (
        seg(p, 0.3, 0.42) *
        (1 - seg(p, 0.52, 0.64))
      ).toFixed(3);
    }
    function tick() {
      cur += (tgt - cur) * 0.16;
      if (Math.abs(tgt - cur) < 0.0005) cur = tgt;
      render(cur);
      raf = cur === tgt ? 0 : requestAnimationFrame(tick);
    }
    function kick() {
      tgt = clamp01(scrollY / run);
      if (!raf) raf = requestAnimationFrame(tick);
    }
    function geo() {
      vw = innerWidth;
      vh = innerHeight;
      small = vw < 992;
      sw = Math.min(vw * 0.88, 1240);
      st = vh * 0.58;
      run = Math.max(runEl.offsetHeight - vh, 1);
      bks.forEach(function (b) {
        b.style.left = (vw - sw) / 2 + "px";
        b.style.top = st + "px";
        b.style.width = sw + "px";
        b.style.height = vh + "px";
      });
      if (reduce) {
        render(0.5);
      } else {
        kick();
        cur = tgt;
        render(cur);
      }
    }
    geo();
    addEventListener("resize", geo);
    if (!reduce) addEventListener("scroll", kick, { passive: true });
  })();

  /* ---- What we do: click a service, the number rolls and the picture wipes in ---- */
  var svcGrid = $("#svcGrid");
  if (svcGrid) {
    var svcItems = $$(".svc-item", svcGrid),
      svcImgs = $$(".svc-img", svcGrid),
      svcCur = 0,
      svcT;
    var svcPick = function (i) {
      if (i === svcCur) return;
      svcImgs[svcCur].classList.remove("on");
      svcImgs[svcCur].classList.add("prev");
      svcImgs[i].classList.remove("prev");
      svcImgs[i].classList.add("on");
      svcCur = i;
      clearTimeout(svcT);
      svcT = setTimeout(function () {
        svcImgs.forEach(function (m, k) {
          if (k !== svcCur) m.classList.remove("prev");
        });
      }, 900);
      svcItems.forEach(function (it, k) {
        it.classList.toggle("on", k === i);
        $(".svc-b", it).setAttribute("aria-expanded", k === i);
      });
      svcGrid.style.setProperty("--svc", i);
    };
    svcItems.forEach(function (it, i) {
      $(".svc-b", it).onclick = function () {
        svcPick(i);
      };
    });
  }

  /* ---- Four checks: pinned title height, so the stacking cards sit right under it ---- */
  var craftEl = $("#craft"),
    craftHead = $(".craft-head");
  function craftSync() {
    if (craftEl && craftHead)
      craftEl.style.setProperty("--ch", craftHead.offsetHeight + "px");
  }
  craftSync();
  addEventListener("resize", craftSync);
  addEventListener("load", craftSync);

  renderPrices();
})();