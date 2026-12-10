<?php
require_once __DIR__ . '/api/db.php';
cssp_start_session();

/* only signed-in owners and admins can use this page */
try {
  $dashboardConnection = cssp_db();
  $dashboardUser = cssp_current_user($dashboardConnection);
} catch (PDOException $error) {
  error_log('CSSP dashboard database error: ' . $error->getMessage());
  http_response_code(503);
  exit('The dashboard is unavailable. Check the database setup and try again.');
}

if (!$dashboardUser) {
  header('Location: ./products.php?auth=required');
  exit;
}
if (!in_array($dashboardUser['role'], array('owner', 'admin'), true)) {
  http_response_code(403);
  exit('Administrator access is required.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>CSSP Garments Trading</title>
  <link rel="icon" href="./assets/logo.png" />

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <script src="./js files/site_state.js?v=1"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="./css files/dashboard.css?v=7">
</head>
<body>
<div class="app">

  <!-- SIDEBAR -->
  <aside class="side" id="side">
    <div class="side-brand">
      <img src="assets/logo.png" alt="" onerror="this.remove()">
      <div><b>CSSP GARMENTS</b><span>Trading Dashboard</span></div>
    </div>
    <div class="side-lbl">Workspace</div>
    <nav class="side-nav" id="sideNav">
      <button class="on" data-view="overview"><i class="fa-solid fa-gauge-high"></i>Overview</button>
      <button data-view="accounts"><i class="fa-solid fa-user-shield"></i>User Accounts &amp; Logs</button>
      <button data-view="products"><i class="fa-solid fa-shirt"></i>Product Workspace</button>
      <button data-view="orders"><i class="fa-solid fa-box-open"></i>Orders</button>
      <button data-view="inbox"><i class="fa-solid fa-envelope-open-text"></i>Messages &amp; Inbox</button>
    </nav>
    <div class="side-foot">
      <a href="./products.php"><i class="fa-solid fa-arrow-left"></i>Back to shop</a>
      <button type="button" class="side-logout" id="dashboardLogout" data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-right-from-bracket"></i>Logout</button>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">
    <header class="top">
      <button class="ic menu-btn" id="menuBtn" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
      <h1 id="topTitle">People &amp; Access</h1>
      <div class="top-r">
        <span class="who">Signed in as <b><?= htmlspecialchars($dashboardUser['full_name'], ENT_QUOTES, 'UTF-8') ?></b></span>
        <button class="ic" id="themeBtn" aria-label="Toggle theme"><i class="fa-solid fa-circle-half-stroke"></i></button>
      </div>
    </header>

    <!-- OVERVIEW -->
    <section class="view on" id="v-overview">
      <div class="head">
        <div>
          <p class="eyebrow"><i class="fa-solid fa-gauge-high"></i>CSSP Garments Trading / People</p>
          <h2>Welcome, <?= htmlspecialchars($dashboardUser['full_name'], ENT_QUOTES, 'UTF-8') ?>.</h2>
          <p class="sub">Manage account access and review recent sign-in activity.</p>
        </div>
        <span class="chip y"><i class="fa-solid fa-shield-halved"></i>Administrator view</span>
      </div>
      <div class="stats" id="stats"></div>

      <div class="grid2">
        <div class="card">
          <div class="card-h"><h3><i class="fa-solid fa-right-to-bracket"></i>Recent sign-ins</h3><button class="link" data-go="accounts" data-tab="logs">View all logs</button></div>
          <div id="recentLogs"></div>
        </div>
        <div class="card">
          <div class="card-h"><h3><i class="fa-solid fa-bell"></i>Needs attention</h3></div>
          <div id="attention"></div>
        </div>
      </div>
    </section>

    <!-- ACCOUNTS & LOGS -->
    <section class="view" id="v-accounts">
      <div class="head">
        <div>
          <p class="eyebrow"><i class="fa-solid fa-user-shield"></i>People &amp; access</p>
          <h2>Registered accounts</h2>
          <p class="sub">Review registrations, edit details and control account access in one place.</p>
        </div>
        <button class="btn dark" id="addBtn"><i class="fa-solid fa-plus"></i><span id="addLbl">Add account</span></button>
      </div>

      <div class="tabs" id="tabs">
        <button class="on" data-tab="users"><i class="fa-solid fa-users"></i>User accounts</button>
        <button data-tab="logs"><i class="fa-solid fa-clock-rotate-left"></i>Login logs</button>
      </div>

      <div class="bar">
        <div class="search"><i class="fa-solid fa-magnifying-glass"></i><input id="q" placeholder="Search..." autocomplete="off"></div>
        <select id="f1"></select>
        <select id="f2"></select>
        <label class="sw"><input type="checkbox" id="showHidden"><span class="track"></span>Show hidden</label>
        <span class="count" id="count"></span>
        <span class="chip y push"><i class="fa-solid fa-shield-halved"></i>Administrator controls enabled</span>
      </div>

      <div class="table-wrap">
        <table id="tbl"><thead></thead><tbody></tbody></table>
        <div class="empty" id="empty" hidden><i class="fa-regular fa-folder-open"></i><p>Nothing to show.</p></div>
      </div>
      <p class="note"><i class="fa-solid fa-circle-info"></i> "Hide" is a soft delete. The record stays in the database and can be restored any time. Nothing is permanently removed.</p>
    </section>

    <!-- PRODUCTS -->
    <section class="view" id="v-products">
      <div class="head">
        <div>
          <p class="eyebrow"><i class="fa-solid fa-shirt"></i>Catalog</p>
          <h2>Product workspace</h2>
          <p class="sub">Update live quantities. Changes appear in the storefront catalog.</p>
        </div>
        <button class="btn dark" id="refreshProducts" type="button"><i class="fa-solid fa-rotate"></i> Refresh products</button>
      </div>
      <p class="orders-status" id="productsStatus" role="status" aria-live="polite"></p>
      <div class="table-wrap">
        <table class="orders-table" id="productsTable">
          <thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Price (PHP)</th><th>Available stock</th><th>Update</th></tr></thead>
          <tbody></tbody>
        </table>
        <div class="empty" id="productsEmpty" hidden><i class="fa-regular fa-folder-open"></i><p>No products found.</p></div>
      </div>
    </section>

    <!-- ORDERS -->
    <section class="view" id="v-orders">
      <div class="head">
        <div>
          <p class="eyebrow"><i class="fa-solid fa-box-open"></i>Sales</p>
          <h2>Customer orders</h2>
          <p class="sub">Review delivery details and update each order’s progress.</p>
        </div>
        <button class="btn dark" id="refreshOrders" type="button"><i class="fa-solid fa-rotate"></i> Refresh orders</button>
      </div>
      <p class="orders-status" id="ordersStatus" role="status" aria-live="polite"></p>
      <div class="table-wrap">
        <table class="orders-table" id="ordersTable">
          <thead><tr><th>Order</th><th>Customer &amp; delivery</th><th>Items</th><th>Total</th><th>Status</th><th>Placed</th><th>Update</th></tr></thead>
          <tbody></tbody>
        </table>
        <div class="empty" id="ordersEmpty" hidden><i class="fa-regular fa-folder-open"></i><p>No customer orders yet.</p></div>
      </div>
      <p class="note"><i class="fa-solid fa-circle-info"></i> Orders are simulations; payments are not processed by a payment provider.</p>
    </section>

    <section class="view" id="v-inbox">
      <div class="head">
        <div>
          <p class="eyebrow"><i class="fa-solid fa-envelope-open-text"></i>Customer care</p>
          <h2>Messages &amp; Inbox</h2>
          <p class="sub">Quote requests, concerns, checkout notes, ratings and customer replies.</p>
        </div>
        <button class="btn dark" id="refreshInbox" type="button"><i class="fa-solid fa-rotate"></i> Refresh inbox</button>
      </div>
      <p class="orders-status" id="inboxStatus" role="status" aria-live="polite"></p>
      <div class="inbox-list" id="inboxList"></div>
      <div class="empty" id="inboxEmpty" hidden><i class="fa-regular fa-envelope"></i><p>No messages yet.</p></div>
    </section>
  </div>
</div>

<!-- MODAL -->
<div class="ov" id="ov">
  <form class="modal" id="modal" novalidate>
    <button type="button" class="ic x" data-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    <h3 id="mTitle"></h3>
    <p class="mdesc" id="mDesc"></p>
    <div id="mBody"></div>
    <div class="m-actions">
      <button type="button" class="btn ghost" data-close>Cancel</button>
      <button class="btn dark" id="mOk">Save</button>
    </div>
  </form>
</div>

<div class="scrim" id="scrim"></div>
<script src="./js files/input-guards.js?v=3"></script>
<script src="./js files/dashboard.js?v=6"></script>
</body>
</html>