/* receipt.js
   window.CSSPReceipt.download(receipt) builds and saves a PDF receipt in the browser (jsPDF from cdnjs,
   loaded only when someone clicks "Download PDF receipt").
   receipt = { order_no, created_at (unix seconds), payment, currency, status, items:[{name,variant,qty,price}],
               subtotal, discount, voucher, shipping, total, ship_name, ship_to, email, phone, notes }
   All money in the receipt is in PHP; it is converted to receipt.currency here. */
(function () {
  "use strict";
  var JSPDF_URL = "https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js",
    RATES = { PHP: 1, USD: 0.0172, EUR: 0.0159 },
    loading = null;

  function load() {
    if (window.jspdf && window.jspdf.jsPDF) return Promise.resolve(window.jspdf.jsPDF);
    if (loading) return loading;
    loading = new Promise(function (resolve, reject) {
      var s = document.createElement("script");
      s.src = JSPDF_URL;
      s.onload = function () {
        window.jspdf && window.jspdf.jsPDF
          ? resolve(window.jspdf.jsPDF)
          : reject(new Error("The PDF library did not load correctly."));
      };
      s.onerror = function () {
        loading = null;
        reject(new Error("Could not load the PDF library. Check your internet connection and try again."));
      };
      document.head.appendChild(s);
    });
    return loading;
  }

  /* jsPDF's built-in fonts only know Latin-1, so keep text inside that */
  function safe(s) {
    return String(s == null ? "" : s)
      .replace(/[\u2018\u2019]/g, "'")
      .replace(/[\u201C\u201D]/g, '"')
      .replace(/[\u2013\u2014\u2212]/g, "-")
      .replace(/[\u00A0\u202F\u2009]/g, " ")
      .replace(/\u00B7/g, "-")
      .replace(/[^\x20-\x7E\u00A1-\u00FF\n]/g, "?");
  }
  function amount(php, cur) {
    var v = Math.round((Number(php) || 0) * RATES[cur] * 100) / 100;
    return (
      cur +
      " " +
      v.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    );
  }
  function dateText(ts) {
    var d = ts ? new Date(Number(ts) * 1000) : new Date();
    return safe(
      d.toLocaleString("en-PH", { year: "numeric", month: "short", day: "numeric", hour: "numeric", minute: "2-digit" }),
    );
  }

  function build(jsPDF, r) {
    var doc = new jsPDF({ unit: "pt", format: "a4" }),
      W = 595.28,
      H = 841.89,
      M = 46,
      R = W - M,
      cur = RATES[r.currency] ? r.currency : "PHP",
      items = r.items || [],
      sub = Number(r.subtotal),
      y;
    if (!isFinite(sub))
      sub = items.reduce(function (s, i) {
        return s + Number(i.price) * Number(i.qty);
      }, 0);
    var disc = Number(r.discount) || 0,
      ship = Number(r.shipping) || 0,
      total = isFinite(Number(r.total)) && r.total !== undefined ? Number(r.total) : sub + ship - disc;

    function ink() {
      doc.setTextColor(15, 61, 44);
    }
    function grey() {
      doc.setTextColor(100, 110, 105);
    }
    function font(style, size) {
      doc.setFont("helvetica", style);
      doc.setFontSize(size);
    }
    function ensure(h) {
      if (y + h > H - 70) {
        doc.addPage();
        y = 56;
      }
    }

    /* header band */
    doc.setFillColor(15, 61, 44);
    doc.rect(0, 0, W, 80, "F");
    doc.setTextColor(235, 230, 213);
    font("bold", 20);
    doc.text("CSSP Garments Trading", M, 42);
    font("normal", 10);
    doc.text("Maritime uniforms, PPE and safety footwear", M, 60);
    font("bold", 16);
    doc.text("ORDER RECEIPT", R, 42, { align: "right" });
    font("normal", 9);
    doc.text("Simulated checkout", R, 58, { align: "right" });

    /* order id + date */
    y = 116;
    grey();
    font("normal", 8.5);
    doc.text("ORDER ID", M, y - 14);
    doc.text("DATE", R, y - 14, { align: "right" });
    ink();
    font("bold", 19);
    doc.text(safe(r.order_no), M, y + 6);
    font("bold", 11);
    doc.text(dateText(r.created_at), R, y + 4, { align: "right" });

    /* customer + order details, two columns */
    y += 38;
    var colX = W / 2 + 10,
      top = y;
    grey();
    font("bold", 8.5);
    doc.text("CUSTOMER / DELIVER TO", M, y);
    doc.text("ORDER DETAILS", colX, y);
    y += 14;
    ink();
    font("normal", 10);
    var left = [r.ship_name].concat(String(r.ship_to || "").split("\n")),
      lines = [];
    if (r.email) left.push(r.email);
    if (r.phone) left.push(r.phone);
    left.forEach(function (t, i) {
      var t2 = safe(t);
      if (!t2.trim()) return;
      doc.splitTextToSize(t2, colX - M - 20).forEach(function (l) {
        lines.push({ t: l, b: i === 0 });
      });
    });
    lines.forEach(function (l, i) {
      font(l.b ? "bold" : "normal", 10);
      doc.text(l.t, M, y + i * 13);
    });
    var right = [
      ["Payment", r.payment || "-"],
      ["Currency", cur],
      ["Status", r.status ? String(r.status).charAt(0).toUpperCase() + String(r.status).slice(1) : "Order placed"],
    ];
    if (r.voucher) right.push(["Voucher", r.voucher]);
    right.forEach(function (p, i) {
      font("normal", 10);
      grey();
      doc.text(p[0], colX, y + i * 15);
      ink();
      font("bold", 10);
      var v = doc.splitTextToSize(safe(p[1]), R - colX - 62)[0];
      doc.text(v, colX + 62, y + i * 15);
    });
    y += Math.max(lines.length * 13, right.length * 15) + 22;
    if (r.notes) {
      ensure(30);
      grey();
      font("bold", 8.5);
      doc.text("NOTES", M, y);
      ink();
      font("normal", 10);
      var nl = doc.splitTextToSize(safe(r.notes), R - M);
      doc.text(nl, M, y + 13);
      y += 13 + nl.length * 12 + 14;
    }

    /* items table */
    var cV = 300,
      cQ = 400,
      cU = 478;
    function head() {
      doc.setFillColor(235, 230, 213);
      doc.rect(M, y, R - M, 24, "F");
      ink();
      font("bold", 9);
      doc.text("ITEM", M + 8, y + 15.5);
      doc.text("SIZE", cV, y + 15.5);
      doc.text("QTY", cQ, y + 15.5, { align: "right" });
      doc.text("UNIT PRICE", cU, y + 15.5, { align: "right" });
      doc.text("AMOUNT", R - 8, y + 15.5, { align: "right" });
      y += 24;
    }
    ensure(60);
    head();
    items.forEach(function (it) {
      var nm = doc.splitTextToSize(safe(it.name), cV - M - 20),
        vr = doc.splitTextToSize(safe(it.variant || "-"), cQ - cV - 38),
        rows = Math.max(nm.length, vr.length),
        h = rows * 12 + 12;
      if (y + h > H - 70) {
        doc.addPage();
        y = 56;
        head();
      }
      ink();
      font("normal", 10);
      doc.text(nm, M + 8, y + 15);
      doc.text(vr, cV, y + 15);
      doc.text(String(Number(it.qty) || 0), cQ, y + 15, { align: "right" });
      doc.text(amount(it.price, cur), cU, y + 15, { align: "right" });
      font("bold", 10);
      doc.text(amount(Number(it.price) * Number(it.qty), cur), R - 8, y + 15, { align: "right" });
      y += h;
      doc.setDrawColor(215, 212, 200);
      doc.line(M, y, R, y);
    });

    /* totals */
    y += 18;
    ensure(120);
    var lx = R - 220;
    function row(label, value, bold, color) {
      font(bold ? "bold" : "normal", bold ? 12 : 10);
      if (color) doc.setTextColor(color[0], color[1], color[2]);
      else ink();
      doc.text(label, lx, y);
      doc.text(value, R - 8, y, { align: "right" });
      y += bold ? 20 : 16;
    }
    row("Subtotal", amount(sub, cur));
    if (disc > 0) row("Voucher discount" + (r.voucher ? " (" + safe(r.voucher) + ")" : ""), "-" + amount(disc, cur), false, [47, 143, 99]);
    row("Delivery", ship > 0 ? amount(ship, cur) : "To be confirmed");
    doc.setDrawColor(15, 61, 44);
    doc.line(lx, y - 8, R, y - 8);
    y += 4;
    row("TOTAL", amount(total, cur), true);

    /* footer note */
    y += 14;
    ensure(60);
    grey();
    font("normal", 9);
    doc.text(
      doc.splitTextToSize(
        "Thank you for your order. Delivery cost will be confirmed by CSSP before dispatch. This receipt comes from a simulated checkout: no real payment was processed.",
        R - M,
      ),
      M,
      y,
    );

    var pages = doc.getNumberOfPages();
    for (var p = 1; p <= pages; p++) {
      doc.setPage(p);
      grey();
      font("normal", 8);
      doc.text("CSSP Garments Trading  |  " + safe(r.order_no), M, H - 30);
      doc.text("Page " + p + " of " + pages, R, H - 30, { align: "right" });
    }
    return doc;
  }

  window.CSSPReceipt = {
    download: function (receipt) {
      return load().then(function (jsPDF) {
        var doc = build(jsPDF, receipt || {});
        doc.save(String(receipt.order_no || "receipt").replace(/[^A-Za-z0-9_-]/g, "") + ".pdf");
      });
    },
  };
})();