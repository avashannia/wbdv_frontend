/* checkout.js: the Checkout tab on account.php (simulation).
   Needs: shop-core.js, receipt.js, account_data.php (place_order) and window.CSSP_CK set by account.php. */
(function () {
  "use strict";
  var CFG = window.CSSP_CK,
    S = window.CSSPShop;
  if (!CFG || !S || !document.getElementById("ckForm")) return;

  var $ = function (s, c) {
      return (c || document).querySelector(s);
    },
    $$ = function (s, c) {  
      return Array.prototype.slice.call((c || document).querySelectorAll(s));
    },
    esc = S.esc,
    form = $("#ckForm"),
    finished = false,
    busy = false,
    method = "",
    lastReceipt = null;

  /* Card expiry rule: the card must expire AFTER the current month/year.
     Set to true if you would rather accept a card that expires this month. */
  var ALLOW_CURRENT_MONTH = false;

  /* =========================================================
     1. Validation (the server repeats the same rules)
     ========================================================= */
  var RX_NAME = /^\p{L}[\p{L}\p{M} .'’-]*$/u,
    RX_PLACE = /^\p{L}[\p{L}\p{M} .'’()-]*$/u,
    RX_ADDR = /^[\p{L}\p{N} .,#'’\/()-]+$/u,
    RX_EMAIL =
      /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;

  function clean(s) {
    return String(s == null ? "" : s)
      .replace(/[\u0000-\u001F\u007F]/g, "")
      .replace(/\s+/g, " ")
      .trim();
  }
  function letters(s) {
    return (s.match(/\p{L}/gu) || []).length;
  }

  var FIVE = [
      "Germany",
      "France",
      "Spain",
      "Italy",
      "Finland",
      "Estonia",
      "Croatia",
      "Monaco",
      "Montenegro",
    ],
    FOUR = [
      "Austria",
      "Belgium",
      "Luxembourg",
      "Slovenia",
      "Cyprus",
      "Bulgaria",
      "El Salvador",
      "Panama",
    ],
    POSTAL = {
      Philippines: [/^\d{4}$/, "4 digits, e.g. 1900"],
      "United States": [/^\d{5}(-\d{4})?$/, "e.g. 10001"],
      "Puerto Rico": [/^\d{5}(-\d{4})?$/, "e.g. 00901"],
      Guam: [/^\d{5}(-\d{4})?$/, "e.g. 96910"],
      Ecuador: [/^\d{6}$/, "6 digits"],
      Netherlands: [/^\d{4} ?[A-Za-z]{2}$/, "e.g. 1012 AB"],
      Portugal: [/^\d{4}-\d{3}$/, "e.g. 1000-001"],
      Ireland: [/^[A-Za-z0-9]{3} ?[A-Za-z0-9]{4}$/, "Eircode, e.g. D02 X285"],
      Malta: [/^[A-Za-z]{3} ?\d{2,4}$/, "e.g. VLT 1117"],
      Latvia: [/^(LV-)?\d{4}$/, "e.g. LV-1050"],
      Greece: [/^\d{3} ?\d{2}$/, "e.g. 105 57"],
      Slovakia: [/^\d{3} ?\d{2}$/, "e.g. 811 01"],
    };
  FIVE.forEach(function (c) {
    POSTAL[c] = [/^\d{5}$/, "5 digits"];
  });
  FOUR.forEach(function (c) {
    POSTAL[c] = [/^\d{4}$/, "4 digits"];
  });
  var POSTAL_ANY = [
    /^[A-Za-z0-9][A-Za-z0-9 -]{2,9}$/,
    "3 to 10 letters or numbers",
  ];

  function country() {
    return $("#ck-country").value;
  }

  var V = {
    name: function (v) {
      v = clean(v);
      if (!v) return "Enter your full name.";
      if (v.length > 80) return "Name is too long (80 characters max).";
      if (!RX_NAME.test(v))
        return "Use letters, spaces, apostrophes, hyphens or periods only (no numbers or symbols).";
      if (letters(v) < 2) return "Name must have at least 2 letters.";
      return "";
    },
    email: function (v) {
      v = String(v || "").trim();
      if (!v) return "Enter your email address.";
      if (v.indexOf("@") < 0) return "Email must contain an @ symbol.";
      if (v.indexOf("@") !== v.lastIndexOf("@"))
        return "Email can only contain one @ symbol.";
      if (v.length > 120) return "Email is too long (120 characters max).";
      if (!RX_EMAIL.test(v) || /\.\./.test(v))
        return "Enter a valid email address, like name@example.com.";
      return "";
    },
    phone: function (v) {
      v = String(v || "").trim();
      if (!v) return "Enter your phone number.";
      if (/[^\d+\s-]/.test(v))
        return "Phone number can only contain numbers (optional + at the start, spaces and dashes are fine). Letters and symbols are not allowed.";
      if (v.indexOf("+") > 0 || (v.match(/\+/g) || []).length > 1)
        return "The + sign is only allowed once, at the start.";
      var d = v.replace(/\D/g, "");
      if (d.length < 7 || d.length > 15)
        return "Phone number must have 7 to 15 digits.";
      if (/^(\d)\1+$/.test(d)) return "Enter a real phone number.";
      return "";
    },
    country: function (v) {
      return v ? "" : "Choose your country.";
    },
    region: function (v) {
      v = clean(v);
      var what = country() === "Philippines" ? "province" : "state or region";
      if (!v) return "Enter your " + what + ".";
      if (v.length < 2 || v.length > 60)
        return "Enter a valid " + what + " (2 to 60 characters).";
      if (!RX_PLACE.test(v))
        return "Use letters, spaces, hyphens or periods only.";
      return "";
    },
    city: function (v) {
      v = clean(v);
      if (!v) return "Enter or choose your city.";
      if (v.length < 2 || v.length > 60)
        return "City must be 2 to 60 characters.";
      if (!RX_PLACE.test(v))
        return "City can only contain letters, spaces, hyphens or periods.";
      return "";
    },
    postal: function (v) {
      v = clean(v);
      if (!v) return "Enter your postal code.";
      var r = POSTAL[country()] || POSTAL_ANY;
      return r[0].test(v) ? "" : "Enter a valid postal code (" + r[1] + ").";
    },
    line1: function (v) {
      v = clean(v);
      if (!v) return "Enter your street address.";
      if (v.length < 5) return "Address is too short (at least 5 characters).";
      if (v.length > 120) return "Address is too long (120 characters max).";
      if (!letters(v))
        return "Include a street or building name, not just numbers.";
      if (!RX_ADDR.test(v))
        return "Address has characters that are not allowed (use letters, numbers and . , # ' / ( ) -).";
      return "";
    },
    line2: function (v) {
      v = clean(v);
      if (!v) return "";
      if (v.length < 2 || v.length > 120)
        return "Address line 2 must be 2 to 120 characters.";
      if (!RX_ADDR.test(v))
        return "Address has characters that are not allowed.";
      return "";
    },
    notes: function (v) {
      return clean(v).length > 200
        ? "Notes are limited to 200 characters."
        : "";
    },
  };
  var FIELDS = [
    "name",
    "email",
    "phone",
    "country",
    "region",
    "city",
    "postal",
    "line1",
    "line2",
    "notes",
  ];

  function setErr(el, msg) {
    var wrap = el.closest(".ac-f");
    if (!wrap) return;
    var small = $(".ac-err", wrap);
    wrap.classList.toggle("has-err", !!msg);
    if (msg) {
      el.setAttribute("aria-invalid", "true");
      if (!small) {
        small = document.createElement("small");
        small.className = "ac-err";
        small.id = "err-" + el.id;
        wrap.appendChild(small);
        el.setAttribute("aria-describedby", small.id);
      }
      small.textContent = msg;
    } else {
      el.removeAttribute("aria-invalid");
      if (small) small.remove();
    }
  }
  function check(name) {
    var el = $("#ck-" + name),
      msg = V[name](el.value);
    setErr(el, msg);
    return msg;
  }

  /* =========================================================
     2. Country + city picker (restcountries + countriesnow, with built-in fallback)
     ========================================================= */
  var FALLBACK = {
      ph: ["Philippines"],
      usd: [
        "United States",
        "Puerto Rico",
        "Guam",
        "Ecuador",
        "El Salvador",
        "Panama",
        "Timor-Leste",
      ],
      eur: [
        "Austria",
        "Belgium",
        "Bulgaria",
        "Croatia",
        "Cyprus",
        "Estonia",
        "Finland",
        "France",
        "Germany",
        "Greece",
        "Ireland",
        "Italy",
        "Latvia",
        "Lithuania",
        "Luxembourg",
        "Malta",
        "Netherlands",
        "Portugal",
        "Slovakia",
        "Slovenia",
        "Spain",
      ],
    },
    CITIES = {
      Philippines: [
        "Manila",
        "Quezon City",
        "Makati",
        "Pasig",
        "Taguig",
        "Mandaluyong",
        "Marikina",
        "Cainta",
        "Antipolo",
        "San Mateo",
        "Taytay",
        "Pasay",
        "Parañaque",
        "Las Piñas",
        "Muntinlupa",
        "Caloocan",
        "Valenzuela",
        "Malabon",
        "Navotas",
        "San Juan",
        "Cebu City",
        "Davao City",
        "Cagayan de Oro",
        "Iloilo City",
        "Bacolod",
        "Baguio",
        "Angeles",
        "Olongapo",
        "Batangas City",
        "Lipa",
        "Calamba",
        "Santa Rosa",
        "Dasmariñas",
        "Bacoor",
        "Imus",
        "General Santos",
        "Zamboanga City",
        "Tacloban",
        "Legazpi",
        "Naga",
        "Puerto Princesa",
        "Subic",
      ],
      "United States": [
        "New York",
        "Los Angeles",
        "Chicago",
        "Houston",
        "Phoenix",
        "Philadelphia",
        "San Antonio",
        "San Diego",
        "Dallas",
        "San Jose",
        "Austin",
        "San Francisco",
        "Seattle",
        "Denver",
        "Boston",
        "Miami",
        "Atlanta",
        "Las Vegas",
        "Portland",
        "Honolulu",
        "Norfolk",
        "Long Beach",
      ],
      Germany: [
        "Berlin",
        "Hamburg",
        "Munich",
        "Cologne",
        "Frankfurt",
        "Stuttgart",
        "Düsseldorf",
        "Bremen",
        "Rostock",
      ],
      France: [
        "Paris",
        "Marseille",
        "Lyon",
        "Toulouse",
        "Nice",
        "Nantes",
        "Strasbourg",
        "Le Havre",
      ],
      Spain: ["Madrid", "Barcelona", "Valencia", "Seville", "Bilbao", "Málaga"],
      Italy: ["Rome", "Milan", "Naples", "Turin", "Genoa", "Venice"],
      Netherlands: [
        "Amsterdam",
        "Rotterdam",
        "The Hague",
        "Utrecht",
        "Eindhoven",
      ],
      Belgium: ["Brussels", "Antwerp", "Ghent", "Bruges"],
      Austria: ["Vienna", "Graz", "Salzburg", "Linz"],
      Portugal: ["Lisbon", "Porto", "Braga", "Faro"],
      Ireland: ["Dublin", "Cork", "Galway", "Limerick"],
      Greece: ["Athens", "Thessaloniki", "Piraeus", "Patras"],
      Finland: ["Helsinki", "Espoo", "Tampere", "Turku"],
      Croatia: ["Zagreb", "Split", "Rijeka"],
      Panama: ["Panama City", "Colón"],
      Ecuador: ["Quito", "Guayaquil", "Cuenca"],
      "Puerto Rico": ["San Juan", "Ponce", "Bayamón"],
    },
    cityCache = {};

  function getJson(url, opts, ms) {
    var ctl = "AbortController" in window ? new AbortController() : null,
      timer = setTimeout(function () {
        if (ctl) ctl.abort();
      }, ms || 5000);
    opts = Object.assign({}, opts || {});
    if (ctl) opts.signal = ctl.signal;
    return fetch(url, opts)
      .then(function (r) {
        if (!r.ok) throw new Error("HTTP " + r.status);
        return r.json();
      })
      .finally(function () {
        clearTimeout(timer);
      });
  }
  function names(list) {
    return (Array.isArray(list) ? list : [])
      .map(function (c) {
        return c && c.name && c.name.common;
      })
      .filter(function (n) {
        return typeof n === "string" && n.length > 1 && n.length < 61;
      })
      .sort(function (a, b) {
        return a.localeCompare(b);
      });
  }
  function loadCountries() {
    var KEY = "cssp-geo-v1";
    try {
      var c = JSON.parse(localStorage.getItem(KEY) || "null");
      if (c && Date.now() - c.t < 7 * 864e5 && c.g && c.g.eur.length)
        return Promise.resolve(c.g);
    } catch (e) {}
    var base = "https://restcountries.com/v3.1/currency/";
    return Promise.all([
      getJson(base + "usd?fields=name", {}, 5000),
      getJson(base + "eur?fields=name", {}, 5000),
    ])
      .then(function (r) {
        var eur = names(r[1]),
          usd = names(r[0]).filter(function (n) {
            return n !== "Philippines" && eur.indexOf(n) < 0;
          });
        if (usd.length < 3 || eur.length < 10) throw new Error("incomplete");
        var g = { ph: ["Philippines"], usd: usd, eur: eur };
        try {
          localStorage.setItem(KEY, JSON.stringify({ t: Date.now(), g: g }));
        } catch (e) {}
        return g;
      })
      .catch(function () {
        return FALLBACK;
      });
  }
  function loadCities(name) {
    if (cityCache[name]) return Promise.resolve(cityCache[name]);
    return getJson(
      "https://countriesnow.space/api/v0.1/countries/cities",
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ country: name }),
      },
      6000,
    )
      .then(function (d) {
        var seen = {},
          list = ((d && d.data) || [])
            .filter(function (c) {
              return (
                typeof c === "string" &&
                c.length > 1 &&
                c.length < 61 &&
                !seen[c] &&
                (seen[c] = 1)
              );
            })
            .sort(function (a, b) {
              return a.localeCompare(b);
            })
            .slice(0, 1500);
        if (!list.length) throw new Error("empty");
        return (cityCache[name] = list);
      })
      .catch(function () {
        return (cityCache[name] = CITIES[name] || []);
      });
  }
  function fillCities(name) {
    var dl = $("#ckCities");
    loadCities(name).then(function (list) {
      if (country() !== name) return; /* user already picked another country */
      dl.innerHTML = list
        .map(function (c) {
          return '<option value="' + esc(c) + '"></option>';
        })
        .join("");
    });
  }
  function fillCountries(g) {
    var sel = $("#ck-country"),
      keep = sel.value || CFG.country || defaultCountry();
    function grp(label, arr) {
      return arr.length
        ? '<optgroup label="' +
            label +
            '">' +
            arr
              .map(function (n) {
                return '<option value="' + esc(n) + '">' + esc(n) + "</option>";
              })
              .join("") +
            "</optgroup>"
        : "";
    }
    sel.innerHTML =
      '<option value="">Select country…</option>' +
      grp("Philippines (PHP)", g.ph) +
      grp("USD-based countries", g.usd) +
      grp("EUR-based countries", g.eur);
    setCountry(keep);
  }
  function setCountry(name) {
    var sel = $("#ck-country");
    if (
      name &&
      !$$("option", sel).some(function (o) {
        return o.value === name;
      })
    ) {
      var o =
        document.createElement(
          "option",
        ); /* e.g. a saved address in a country the API list lacks */
      o.value = o.textContent = name;
      sel.appendChild(o);
    }
    sel.value = name || "";
    onCountry();
  }
  function defaultCountry() {
    var c = S.curr();
    return c === "USD"
      ? "United States"
      : c === "EUR"
        ? "Germany"
        : "Philippines";
  }
  function onCountry() {
    var c = country();
    $("label[for=ck-region]").textContent =
      c === "Philippines" ? "Province" : "State / Region";
    $("#ck-postal").placeholder = (POSTAL[c] || POSTAL_ANY)[1];
    if (c) fillCities(c);
    else $("#ckCities").innerHTML = "";
    renderPay();
  }

  /* =========================================================
     3. Payment methods (depend on currency + country) and the simulated card
     ========================================================= */
  var METHODS = {
    gcash: {
      label: "GCash",
      icon: "mobile-screen-button",
      sub: "E-wallet · simulated approval",
    },
    maya: {
      label: "PayMaya",
      icon: "wallet",
      sub: "E-wallet · simulated approval",
    },
    cod: {
      label: "Cash on Delivery",
      icon: "money-bill-wave",
      sub: "Pay the rider in cash",
    },
    card: {
      label: "Credit / debit card",
      icon: "credit-card",
      sub: "Visa, Mastercard, Amex, JCB",
    },
  };
  function isPH() {
    return S.curr() === "PHP" && country() === "Philippines";
  }
  function renderPay() {
    var list = isPH() ? ["gcash", "maya", "cod", "card"] : ["maya", "card"];
    if (list.indexOf(method) < 0) method = "";
    $("#ckPay").innerHTML = list
      .map(function (k) {
        var m = METHODS[k];
        return (
          '<label class="ck-opt' +
          (method === k ? " on" : "") +
          '"><input type="radio" name="pay" value="' +
          k +
          '"' +
          (method === k ? " checked" : "") +
          '><i class="fa-solid fa-' +
          m.icon +
          '" aria-hidden="true"></i><span><b>' +
          m.label +
          "</b><small>" +
          m.sub +
          "</small></span></label>"
        );
      })
      .join("");
    $("#ckPayHint").hidden = isPH();
    $("#ckPayHint").textContent = isPH()
      ? ""
      : "GCash and Cash on Delivery are only for PHP orders delivered in the Philippines. Switch the currency to PHP and choose Philippines to use them.";
    showMethod();
  }
  function showMethod() {
    $("#ckCard").hidden = method !== "card";
    var note = $("#ckPayNote");
    note.hidden = !method || method === "card";
    note.textContent =
      method === "cod"
        ? "Pay in cash when your order is delivered. Delivery cost is confirmed by CSSP first."
        : method === "gcash" || method === "maya"
          ? "You will approve the payment in a simulated " +
            METHODS[method].label +
            " step. No real money moves."
          : "";
  }
  $("#ckPay").addEventListener("change", function (e) {
    if (e.target.name !== "pay") return;
    method = e.target.value;
    $$(".ck-opt", this).forEach(function (l) {
      l.classList.toggle("on", $("input", l).checked);
    });
    $("#ckPayErr").hidden = true;
    showMethod();
  });

  /* ---- card ---- */
  function brandOf(d) {
    if (/^4/.test(d)) return "Visa";
    if (/^(5[1-5]|222[1-9]|22[3-9]|2[3-6]|27[01]|2720)/.test(d))
      return "Mastercard";
    if (/^3[47]/.test(d)) return "Amex";
    if (/^35(2[89]|[3-8])/.test(d)) return "JCB";
    if (/^(6011|65|64[4-9])/.test(d)) return "Discover";
    return "";
  }
  function luhn(n) {
    var s = 0,
      alt = false;
    for (var i = n.length - 1; i >= 0; i--) {
      var d = +n.charAt(i);
      if (alt) {
        d *= 2;
        if (d > 9) d -= 9;
      }
      s += d;
      alt = !alt;
    }
    return s % 10 === 0;
  }
  function fmtNum(v) {
    var d = v.replace(/\D/g, ""),
      b = brandOf(d);
    if (b === "Amex") {
      d = d.slice(0, 15);
      return [d.slice(0, 4), d.slice(4, 10), d.slice(10)]
        .filter(Boolean)
        .join(" ");
    }
    return d.slice(0, 19).replace(/(\d{4})(?=\d)/g, "$1 ");
  }
  function fmtExp(v) {
    var d = v.replace(/\D/g, "").slice(0, 4);
    if (d.length === 1 && +d > 1) d = "0" + d;
    return d.length > 2 ? d.slice(0, 2) + "/" + d.slice(2) : d;
  }
  function reformat(input, fn) {
    var pos = input.selectionStart,
      digits = input.value
        .slice(0, pos == null ? 0 : pos)
        .replace(/\D/g, "").length,
      out = fn(input.value);
    input.value = out;
    if (document.activeElement === input && pos != null) {
      var seen = 0,
        i = 0;
      for (; i < out.length && seen < digits; i++)
        if (/\d/.test(out.charAt(i))) seen++;
      input.setSelectionRange(i, i);
    }
  }
  var CC = {
    name: function (v) {
      v = clean(v);
      if (!v) return "Enter the name on the card.";
      if (v.length < 2 || v.length > 26)
        return "Cardholder name must be 2 to 26 characters.";
      if (!/^[A-Za-z][A-Za-z .'-]*$/.test(v))
        return "Use letters only for the cardholder name.";
      return "";
    },
    num: function (v) {
      var d = v.replace(/\D/g, "");
      if (!d) return "Enter your card number.";
      if (/[^\d ]/.test(v)) return "Card number can only contain digits.";
      var b = brandOf(d);
      if (b === "Amex" ? d.length !== 15 : d.length < 13 || d.length > 19)
        return "Card number has the wrong number of digits.";
      if (!luhn(d))
        return "This card number is not valid. Check it and try again.";
      return "";
    },
    exp: function (v) {
      var m = /^(\d{2})\/(\d{2})$/.exec(v.trim());
      if (!m) return "Enter the expiry as MM/YY.";
      var mm = +m[1],
        yy = 2000 + +m[2],
        now = new Date(),
        cy = now.getFullYear(),
        cm = now.getMonth() + 1;
      if (mm < 1 || mm > 12) return "Expiry month must be 01 to 12.";
      var cur = ("0" + cm).slice(-2) + "/" + cy;
      if (yy < cy || (yy === cy && mm < cm))
        return "This card has expired. The expiry must be after " + cur + ".";
      if (yy === cy && mm === cm && !ALLOW_CURRENT_MONTH)
        return "The expiry must be after the current month (" + cur + ").";
      if (yy > cy + 20) return "Expiry year is too far ahead.";
      return "";
    },
    cvv: function (v) {
      var amex = brandOf($("#ck-cc-num").value.replace(/\D/g, "")) === "Amex",
        n = amex ? 4 : 3;
      if (!v) return "Enter the security code.";
      if (!/^\d+$/.test(v)) return "Security code must be numbers only.";
      return v.length === n
        ? ""
        : "Security code is " + n + " digits" + (amex ? " (Amex)." : ".");
    },
  };
  function ccCheck(k) {
    var el = $("#ck-cc-" + k),
      msg = CC[k](el.value);
    setErr(el, msg);
    return msg;
  }
  function ccPreview() {
    var d = $("#ck-cc-num").value.replace(/\D/g, ""),
      b = brandOf(d);
    $("#ckCpBrand").textContent = b || "CARD";
    $("#ckCpNum").textContent = d ? fmtNum(d) : "•••• •••• •••• ••••";
    $("#ckCpName").textContent =
      clean($("#ck-cc-name").value).toUpperCase() || "CARDHOLDER NAME";
    $("#ckCpExp").textContent = $("#ck-cc-exp").value || "MM/YY";
    $("#ck-cc-cvv").maxLength = b === "Amex" ? 4 : 3;
  }
  $("#ck-cc-num").addEventListener("input", function () {
    reformat(this, fmtNum);
    ccPreview();
    if (this.closest(".ac-f").classList.contains("has-err")) ccCheck("num");
  });
  $("#ck-cc-exp").addEventListener("input", function () {
    reformat(this, fmtExp);
    ccPreview();
    if (this.closest(".ac-f").classList.contains("has-err")) ccCheck("exp");
  });
  $("#ck-cc-name").addEventListener("input", function () {
    ccPreview();
    if (this.closest(".ac-f").classList.contains("has-err")) ccCheck("name");
  });
  $("#ck-cc-cvv").addEventListener("input", function () {
    this.value = this.value.replace(/\D/g, "");
    if (this.closest(".ac-f").classList.contains("has-err")) ccCheck("cvv");
  });
  ["name", "num", "exp", "cvv"].forEach(function (k) {
    $("#ck-cc-" + k).addEventListener("blur", function () {
      if (this.value || this.closest(".ac-f").classList.contains("has-err"))
        ccCheck(k);
    });
  });

  /* =========================================================
     4. Field events + prefill
     ========================================================= */
  FIELDS.forEach(function (n) {
    var el = $("#ck-" + n),
      touched = false;
    el.addEventListener("blur", function () {
      touched = true;
      if (n === "line2" && !el.value) return setErr(el, "");
      check(n);
    });
    el.addEventListener(n === "country" ? "change" : "input", function () {
      if (n === "country") {
        onCountry();
        if ($("#ck-postal").value) check("postal");
        if (touched) check(n);
        return;
      }
      /* phone: flag a bad character straight away, other fields once the person has left them once */
      if (touched || (n === "phone" && /[^\d+\s-]/.test(el.value))) check(n);
    });
  });

  var saved = Array.isArray(CFG.addresses) ? CFG.addresses : [];
  function fillAddress(a) {
    if (!a) return;
    $("#ck-line1").value = a.line1 || "";
    $("#ck-line2").value = a.line2 || "";
    $("#ck-city").value = a.city || "";
    $("#ck-region").value = a.province || "";
    $("#ck-postal").value = a.postal || "";
    if (a.phone && !$("#ck-phone").value) $("#ck-phone").value = a.phone;
    setCountry(a.country || "Philippines");
    ["line1", "line2", "city", "region", "postal", "phone"].forEach(
      function (n) {
        setErr($("#ck-" + n), "");
      },
    );
  }
  (function prefill() {
    var p = CFG.profile || {};
    $("#ck-name").value = p.name || "";
    $("#ck-email").value = p.email || "";
    $("#ck-phone").value = p.phone || "";
    var sel = $("#ckSaved");
    if (saved.length) {
      sel.innerHTML =
        '<option value="">Enter a new address</option>' +
        saved
          .map(function (a, i) {
            return (
              '<option value="' +
              i +
              '">' +
              esc((a.label || "Address") + " — " + a.line1 + ", " + a.city) +
              "</option>"
            );
          })
          .join("");
      sel.value = "0";
      CFG.country = saved[0].country;
      fillAddress(saved[0]);
      sel.addEventListener("change", function () {
        if (this.value === "") {
          ["line1", "line2", "city", "region", "postal"].forEach(function (n) {
            $("#ck-" + n).value = "";
            setErr($("#ck-" + n), "");
          });
        } else fillAddress(saved[+this.value]);
      });
    } else {
      $("#ckSavedWrap").hidden = true;
      $("#ckSaveAddr").checked = true;
    }
  })();
  loadCountries().then(fillCountries);

  /* =========================================================
     5. Summary (items, vouchers, totals)
     ========================================================= */
  S.mount($("#ckV"), { input: true });

  function renderSummary() {
    var lines = S.cart(),
      t = S.totals(),
      empty = !lines.length && !finished,
      n = lines.reduce(function (s, i) {
        return s + i.quantity;
      }, 0);
    $("#ckEmpty").hidden = !empty;
    $("#ckMain").hidden = empty || finished;
    $("#ckDone").hidden = !finished;
    var note = $("#ckNote");
    if (note) {
      note.hidden = !n || finished;
      $("b", note).textContent = n + (n === 1 ? " item" : " items");
    }
    if (empty || finished) return;
    $("#ckItems").innerHTML = lines
      .map(function (i) {
        return (
          '<li><span class="ck-it-n"><b>' +
          esc(i.name) +
          "</b><small>" +
          esc(i.sizeLabel || i.size || "") +
          (i.sizeLabel || i.size ? " · " : "") +
          S.money(i.price) +
          " × " +
          i.quantity +
          '</small></span><span class="ck-it-p">' +
          S.money(i.price * i.quantity) +
          "</span></li>"
        );
      })
      .join("");
    $("#ckTotals").innerHTML =
      "<div><span>Subtotal</span><span>" +
      S.money(t.sub) +
      "</span></div>" +
      (t.discount > 0
        ? '<div class="ck-disc"><span><i class="fa-solid fa-ticket" aria-hidden="true"></i> Voucher ' +
          esc(t.code) +
          "</span><span>−" +
          S.money(t.discount) +
          "</span></div>"
        : "") +
      "<div><span>Delivery</span><span>To be confirmed</span></div>" +
      '<div class="t"><span>Total</span><span>' +
      S.money(t.total) +
      "</span></div>" +
      (t.discount > 0
        ? '<p class="ck-save">You are saving ' +
          S.money(t.discount) +
          " with this voucher.</p>"
        : "") +
      (t.message && S.applied()
        ? '<p class="ck-save ck-warn">' +
          esc(S.applied()) +
          ": " +
          esc(t.message) +
          "</p>"
        : "");
  }
  S.on(renderSummary);
  try {
    window.CSSPSiteState.onCartChange(function () {
      renderSummary();
      S.emit();
    });
  } catch (e) {}
  document.addEventListener("click", function (e) {
    if (e.target.closest("[data-cur]"))
      setTimeout(function () {
        renderSummary();
        renderPay();
        S.emit();
      }, 0);
  });
  window.addEventListener("hashchange", function () {
    if (location.hash === "#checkout") renderSummary();
  });

  /* =========================================================
     6. Place the order
     ========================================================= */
  function showFormErr(msg) {
    var el = $("#ckFormErr");
    el.hidden = !msg;
    el.textContent = msg || "";
  }
  function validateAll() {
    var first = null;
    FIELDS.forEach(function (n) {
      var m = check(n);
      if (m && !first) first = $("#ck-" + n);
    });
    if (!method) {
      $("#ckPayErr").hidden = false;
      $("#ckPayErr").textContent = "Choose a payment method.";
      if (!first) first = $("#ckPay input") || $("#ckPay");
    } else if (method === "card") {
      ["name", "num", "exp", "cvv"].forEach(function (k) {
        var m = ccCheck(k);
        if (m && !first) first = $("#ck-cc-" + k);
      });
    }
    return first;
  }
  function delay(ms) {
    return new Promise(function (r) {
      setTimeout(r, ms);
    });
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    place();
  });

  function place() {
    if (busy) return;
    var lines = S.cart();
    if (!lines.length) return renderSummary();
    if (
      lines.some(function (i) {
        return !i.sku || !i.size;
      })
    ) {
      return showFormErr(
        "Remove quote-only items from your cart before online checkout.",
      );
    }
    var bad = validateAll();
    if (bad) {
      showFormErr("Please fix the highlighted fields.");
      bad.scrollIntoView({ block: "center", behavior: "smooth" });
      if (bad.focus) bad.focus({ preventScroll: true });
      return;
    }
    showFormErr("");

    var t = S.totals(),
      digits = $("#ck-cc-num").value.replace(/\D/g, ""),
      payload = {
        action: "place_order",
        csrf: CFG.csrf,
        name: clean($("#ck-name").value),
        email: $("#ck-email").value.trim(),
        phone: $("#ck-phone").value.trim(),
        country: country(),
        region: clean($("#ck-region").value),
        city: clean($("#ck-city").value),
        postal: clean($("#ck-postal").value),
        line1: clean($("#ck-line1").value),
        line2: clean($("#ck-line2").value),
        notes: clean($("#ck-notes").value),
        save_address: $("#ckSaveAddr").checked,
        currency: S.curr(),
        voucher: t.code,
        payment: method,
        /* the card number and security code never leave this page: only brand, last 4 and expiry are sent */
        card_brand: method === "card" ? brandOf(digits) || "Card" : "",
        card_last4: method === "card" ? digits.slice(-4) : "",
        card_exp: method === "card" ? $("#ck-cc-exp").value : "",
        items: lines.map(function (i) {
          return {
            sku: i.sku,
            name: i.name,
            variant: i.sizeLabel || i.size,
            qty: i.quantity,
            price: i.price,
          };
        }),
      };

    var btn = $("#ckPlace"),
      label = btn.innerHTML;
    busy = true;
    btn.disabled = true;
    btn.innerHTML =
      '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> ' +
      (method === "cod" ? "Placing order…" : "Processing payment…");

    (method === "cod" ? Promise.resolve() : delay(900))
      .then(function () {
        return fetch("account.php", {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
          },
          body: JSON.stringify(payload),
        });
      })
      .then(function (res) {
        return res.json().catch(function () {
          throw new Error(
            "The server returned an unexpected response. Please try again.",
          );
        });
      })
      .then(function (data) {
        if (!data || !data.ok) return fail(data || {});
        success(data.receipt);
      })
      .catch(function (err) {
        showFormErr(err.message || "Something went wrong. Please try again.");
      })
      .finally(function () {
        busy = false;
        btn.disabled = false;
        btn.innerHTML = label;
      });
  }

  function fail(data) {
    var errs = data.errors || {},
      rest = [],
      first = null;
    Object.keys(errs).forEach(function (k) {
      var el = $("#ck-" + k);
      if (el && FIELDS.indexOf(k) >= 0) {
        setErr(el, errs[k]);
        if (!first) first = el;
      } else rest.push(errs[k]);
    });
    if (errs.voucher) S.remove();
    showFormErr(
      rest.join(" ") ||
        data.message ||
        (first
          ? "Please fix the highlighted fields."
          : "We could not place your order."),
    );
    if (first) first.scrollIntoView({ block: "center", behavior: "smooth" });
  }

  function success(r) {
    lastReceipt = r;
    finished = true;
    if (r.voucher) S.markUsed(r.voucher);
    S.remove();
    S.setOrdersCount(S.ordersCount() + 1);
    try {
      window.CSSPSiteState.setCart([]);
    } catch (e) {}
    var badge = $("#cartCount");
    if (badge) {
      badge.textContent = "0";
      badge.setAttribute("aria-label", "0 items in cart");
    }
    var cur = r.currency || "PHP",
      first = String(r.ship_name || "").split(" ")[0] || "there";
    $("#ckDone").innerHTML =
      '<div class="ck-done"><span class="ck-done-ic"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>' +
      "<h2>Thank you, " +
      esc(first) +
      "! Your order is placed.</h2>" +
      '<p class="ac-muted">Keep your Order ID for any questions. Your PDF receipt is ready to download.</p>' +
      '<div class="ck-oid"><small>Order ID</small><b>' +
      esc(r.order_no) +
      "</b></div>" +
      '<dl class="ac-meta">' +
      "<div><dt>Total</dt><dd>" +
      S.money(r.total, cur) +
      "</dd></div>" +
      (r.discount > 0
        ? "<div><dt>Voucher</dt><dd>" +
          esc(r.voucher) +
          " (−" +
          S.money(r.discount, cur) +
          ")</dd></div>"
        : "") +
      "<div><dt>Payment</dt><dd>" +
      esc(r.payment) +
      "</dd></div>" +
      "<div><dt>Delivery</dt><dd>To be confirmed by CSSP</dd></div></dl>" +
      '<div class="ac-actions"><button type="button" class="pill" data-dl><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Download PDF receipt</button>' +
      '<button type="button" class="pill o" data-orders><i class="fa-solid fa-box" aria-hidden="true"></i> View my orders</button>' +
      '<a class="pill o" href="./products.php"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Continue shopping</a></div>' +
      '<p class="ac-err" id="ckDlErr" role="alert" hidden></p></div>';
    renderSummary();
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  $("#ckDone").addEventListener("click", function (e) {
    if (e.target.closest("[data-orders]")) {
      location.hash =
        "orders"; /* the orders list is rendered by the server, so reload to include the new order */
      location.reload();
      return;
    }
    var b = e.target.closest("[data-dl]");
    if (!b || !lastReceipt) return;
    var err = $("#ckDlErr");
    err.hidden = true;
    b.disabled = true;
    window.CSSPReceipt.download(lastReceipt)
      .catch(function (x) {
        err.textContent =
          x.message || "Could not create the PDF. Please try again.";
        err.hidden = false;
      })
      .finally(function () {
        b.disabled = false;
      });
  });

  renderPay();
  ccPreview();
  renderSummary();
})();
