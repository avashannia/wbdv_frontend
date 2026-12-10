<?php
require_once __DIR__ . '/api/db.php';
cssp_start_session();

try {
    $connection = cssp_db();
    $checkoutUser = cssp_current_user($connection);
} catch (PDOException $error) {
    error_log('CSSP checkout database error: ' . $error->getMessage());
    http_response_code(503);
    exit('Checkout is unavailable. Check the database setup and try again.');
}

if (!$checkoutUser) {
    header('Location: ./products.php?auth=checkout');
    exit;
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    
    <title>CSSP Garments Trading</title>
    <link rel="icon" href="./assets/logo.png" />

    <script src="./js files/site_state.js?v=1"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./css files/style.css?v=7">
    <link rel="stylesheet" href="./css files/checkout.css?v=2">
</head>
<body class="checkout-body">
    <main class="checkout-page" id="checkoutPage"
        data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        data-user-name="<?= htmlspecialchars($checkoutUser['full_name'], ENT_QUOTES, 'UTF-8') ?>"
        data-user-email="<?= htmlspecialchars($checkoutUser['email'], ENT_QUOTES, 'UTF-8') ?>"
        data-user-phone="<?= htmlspecialchars($checkoutUser['phone'], ENT_QUOTES, 'UTF-8') ?>">
        <header class="checkout-header">
            <a class="checkout-brand" href="./index.php" aria-label="CSSP home">CSSP<span>Garments Trading</span></a>
            <a href="./account.php#orders">My account and orders</a>
        </header>

        <div class="checkout-title">
            <p class="checkout-kicker">SECURE ORDER REQUEST</p>
            <h1>Checkout</h1>
            <p>Signed in as <strong><?= htmlspecialchars($checkoutUser['full_name'], ENT_QUOTES, 'UTF-8') ?></strong> · <?= htmlspecialchars($checkoutUser['email'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="checkout-layout">
            <section class="checkout-card checkout-summary" aria-labelledby="summaryTitle">
                <h2 id="summaryTitle">Your order</h2>
                <div id="checkoutItems" aria-live="polite"></div>
                <p class="checkout-restriction" id="checkoutRestriction" hidden></p>
                <div class="checkout-total"><span>Subtotal</span><strong id="checkoutTotal">₱0.00</strong></div>
                <p class="checkout-note">Delivery cost will be confirmed by CSSP. This places an order request; online payment is not available here.</p>
                <a class="checkout-back" href="./products.php">Continue shopping</a>
            </section>

            <form class="checkout-card checkout-form" id="checkoutForm">
                <h2>Delivery details</h2>
                <label for="checkoutPhone">Phone number</label>
                <input id="checkoutPhone" name="phone" type="tel" maxlength="30" autocomplete="tel" required>

                <label for="checkoutAddress">Street address</label>
                <textarea id="checkoutAddress" name="address" rows="3" maxlength="1200" autocomplete="street-address" required></textarea>

                <div class="checkout-fields">
                    <div>
                        <label for="checkoutCity">City / municipality</label>
                        <input id="checkoutCity" name="city" maxlength="120" autocomplete="address-level2" required>
                    </div>
                    <div>
                        <label for="checkoutPostal">Postal code</label>
                        <input id="checkoutPostal" name="postal_code" maxlength="20" autocomplete="postal-code" required>
                    </div>
                </div>

                <label for="checkoutNotes">Order notes <span>(optional)</span></label>
                <textarea id="checkoutNotes" name="notes" rows="3" maxlength="1000"></textarea>
                <p class="checkout-message" id="checkoutMessage" role="status" aria-live="polite"></p>
                <button class="checkout-submit" id="checkoutSubmit" type="submit">Place order</button>
                <a class="checkout-account-link" id="checkoutAccountLink" href="./account.php#orders" hidden>View your order in My Account</a>
            </form>
        </div>
    </main>
    <script src="./js files/checkout-page.js?v=1"></script>
</body>
</html>
