<?php

require_once __DIR__ . '/db.php';
cssp_start_session();

/* check and save customer orders on the server */
function cssp_order_size($type, $size)
{
    if ($type === 'Shoes') {
        $shoeSizes = array(
            '7' => array('PH 7', 'EU 41', '26.0 cm'),
            '8' => array('PH 8', 'EU 42', '26.7 cm'),
            '9' => array('PH 9', 'EU 43', '27.3 cm'),
            '10' => array('PH 10', 'EU 44', '28.0 cm'),
            '11' => array('PH 11', 'EU 45', '28.7 cm'),
        );
        return isset($shoeSizes[$size]) ? $shoeSizes[$size][0] : null;
    }

    $uniformSizes = array(
        'S' => 'Small',
        'M' => 'Medium',
        'L' => 'Large',
        'XL' => 'X-Large',
        '2XL' => 'XX-Large',
    );
    return isset($uniformSizes[$size]) ? $uniformSizes[$size] : null;
}

function cssp_order_country($country)
{
    $countries = array(
        'PH' => array('PHP', 'Philippines'),
        'US' => array('USD', 'United States'),
        'DE' => array('EUR', 'Germany'),
        'FR' => array('EUR', 'France'),
        'ES' => array('EUR', 'Spain'),
        'IT' => array('EUR', 'Italy'),
        'NL' => array('EUR', 'Netherlands'),
        'BE' => array('EUR', 'Belgium'),
        'AT' => array('EUR', 'Austria'),
        'PT' => array('EUR', 'Portugal'),
        'IE' => array('EUR', 'Ireland'),
        'GR' => array('EUR', 'Greece'),
    );
    return isset($countries[$country]) ? $countries[$country] : null;
}

function cssp_orders_for_account($connection, $userId = null)
{
    $userFilter = $userId === null ? '' : 'WHERE o.user_id = :user_id';
    $sql =
        'SELECT o.id, o.order_no, o.status, o.payment_status, o.currency, o.subtotal, o.discount_amount,
                o.voucher_code, o.shipping_fee, o.payment_method, o.card_brand, o.card_last4,
                o.card_expiry, o.total,
                o.contact_name, o.contact_email, o.contact_phone, o.shipping_address, o.notes,
                o.created_at, u.full_name AS account_name,
                oi.product_name, oi.size, oi.unit_price, oi.quantity, oi.line_total
         FROM orders o
         LEFT JOIN users u ON u.id = o.user_id
         LEFT JOIN order_items oi ON oi.order_id = o.id
         ' . $userFilter . '
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT 200';
    $statement = $connection->prepare($sql);
    $statement->execute($userId === null ? array() : array('user_id' => (int) $userId));

    $orders = array();
    while ($row = $statement->fetch()) {
        $id = (int) $row['id'];
        if (!isset($orders[$id])) {
            $orders[$id] = array(
                'id' => $id,
                'order_no' => $row['order_no'],
                'status' => $row['status'],
                'payment_status' => $row['payment_status'],
                'currency' => $row['currency'],
                'subtotal' => (float) $row['subtotal'],
                'discount_amount' => (float) $row['discount_amount'],
                'voucher_code' => $row['voucher_code'],
                'shipping_fee' => (float) $row['shipping_fee'],
                'payment_method' => $row['payment_method'],
                'card_brand' => $row['card_brand'],
                'card_last4' => $row['card_last4'],
                'card_expiry' => $row['card_expiry'],
                'total' => (float) $row['total'],
                'contact_name' => $row['contact_name'],
                'contact_email' => $row['contact_email'],
                'contact_phone' => $row['contact_phone'],
                'shipping_address' => $row['shipping_address'],
                'notes' => $row['notes'],
                'created_at' => $row['created_at'],
                'account_name' => $row['account_name'],
                'items' => array(),
            );
        }
        if ($row['product_name'] !== null) {
            $orders[$id]['items'][] = array(
                'product_name' => $row['product_name'],
                'size' => $row['size'],
                'unit_price' => (float) $row['unit_price'],
                'quantity' => (int) $row['quantity'],
                'line_total' => (float) $row['line_total'],
            );
        }
    }
    return array_values($orders);
}

try {
    $connection = cssp_db();
    $user = cssp_current_user($connection);
    if (!$user) {
        cssp_json_response(401, array('error' => 'Sign in to continue.'));
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
    if ($method === 'GET') {
        $isAdmin = in_array($user['role'], array('owner', 'admin'), true);
        $ownOrders = isset($_GET['scope']) && $_GET['scope'] === 'mine';
        $orders = cssp_orders_for_account(
            $connection,
            $isAdmin && !$ownOrders ? null : (int) $user['id']
        );
        cssp_json_response(200, array('orders' => $orders));
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        cssp_json_response(405, array('error' => 'Method not allowed.'));
    }

    $data = cssp_json_input();
    cssp_require_csrf($data);
    if (isset($data['action']) && $data['action'] === 'confirm_cod') {
        $orderNo = isset($data['order_no']) && is_string($data['order_no'])
            ? trim($data['order_no'])
            : '';
        $orderQuery = $connection->prepare(
            'SELECT id, status, payment_method, payment_status FROM orders
             WHERE order_no = :order_no AND user_id = :user_id LIMIT 1'
        );
        $orderQuery->execute(array('order_no' => $orderNo, 'user_id' => (int) $user['id']));
        $order = $orderQuery->fetch();
        if (!$order || $order['payment_method'] !== 'cod' || $order['status'] !== 'delivered') {
            cssp_json_response(409, array('error' => 'Only delivered Cash on Delivery orders can be confirmed.'));
        }
        if ($order['payment_status'] !== 'paid') {
            $connection->prepare(
                'UPDATE orders SET payment_status = \'paid\' WHERE id = :id AND payment_status = \'pending\''
            )->execute(array('id' => (int) $order['id']));
        }
        cssp_json_response(200, array('payment_status' => 'paid'));
    }

    $phone = isset($data['phone']) && is_string($data['phone']) ? trim($data['phone']) : '';
    $contactName = isset($data['full_name']) && is_string($data['full_name']) ? trim($data['full_name']) : '';
    $contactEmail = isset($data['email']) && is_string($data['email']) ? strtolower(trim($data['email'])) : '';
    $address = isset($data['address']) && is_string($data['address']) ? trim($data['address']) : '';
    $city = isset($data['city']) && is_string($data['city']) ? trim($data['city']) : '';
    $province = isset($data['province']) && is_string($data['province']) ? trim($data['province']) : '';
    $country = isset($data['country']) && is_string($data['country']) ? strtoupper(trim($data['country'])) : '';
    $postal = isset($data['postal_code']) && is_string($data['postal_code']) ? trim($data['postal_code']) : '';
    $notes = isset($data['notes']) && is_string($data['notes']) ? trim($data['notes']) : '';
    $paymentMethod = isset($data['payment_method']) && is_string($data['payment_method']) ? $data['payment_method'] : '';
    $voucher = isset($data['voucher_code']) && is_string($data['voucher_code'])
        ? strtoupper(trim($data['voucher_code']))
        : '';
    $cardBrandInput = isset($data['card_brand']) && is_string($data['card_brand']) ? $data['card_brand'] : '';
    $cardLast4Input = isset($data['card_last4']) && is_string($data['card_last4']) ? $data['card_last4'] : '';
    $cardExpiry = isset($data['card_expiry']) && is_string($data['card_expiry']) ? trim($data['card_expiry']) : '';
    $walletAccount = isset($data['wallet_account']) && is_string($data['wallet_account'])
        ? trim($data['wallet_account'])
        : '';
    $paymentAuthorized = isset($data['payment_authorized']) && $data['payment_authorized'] === true;
    $codConfirmed = isset($data['cod_confirmed']) && $data['cod_confirmed'] === true;
    $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();

    if (strlen($contactName) < 2 || strlen($contactName) > 120 ||
        !filter_var($contactEmail, FILTER_VALIDATE_EMAIL) || strlen($contactEmail) > 190 ||
        !preg_match('/^\+?[0-9]{7,15}$/', $phone) || strlen($address) < 3 || strlen($address) > 1200 ||
        strlen($city) < 2 || strlen($city) > 120 || strlen($province) < 2 || strlen($province) > 120 ||
        !preg_match('/^[0-9]{3,12}$/', $postal)) {
        cssp_json_response(422, array('error' => 'Complete the required delivery details.'));
    }
    if (strlen($notes) > 1000 || ($notes !== '' && strlen($notes) < 2)) {
        cssp_json_response(422, array('error' => 'Order notes must be blank or 2 to 1,000 characters.'));
    }
    $countryInfo = cssp_order_country($country);
    if (!$countryInfo) {
        cssp_json_response(422, array('error' => 'Choose a supported shipping country.'));
    }
    $currency = $countryInfo[0];
    $rates = array('PHP' => 1, 'USD' => 0.0172, 'EUR' => 0.0159);
    $allowedPayments = $country === 'PH' ? array('gcash', 'maya', 'cod', 'card') : array('maya', 'card');
    if (!in_array($paymentMethod, $allowedPayments, true)) {
        cssp_json_response(422, array('error' => 'Choose a payment method available for the selected country.'));
    }
    $cardBrand = null;
    $cardLast4 = null;
    $storedCardExpiry = null;
    if ($paymentMethod === 'card') {
        if (!$paymentAuthorized) {
            cssp_json_response(422, array('error' => 'Confirm the simulated card payment before placing the order.'));
        }
        if (!in_array($cardBrandInput, array('Visa', 'Mastercard', 'Card'), true) ||
            !preg_match('/^[0-9]{4}$/', $cardLast4Input) ||
            !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $cardExpiry, $expiryParts)) {
            cssp_json_response(422, array('error' => 'Enter valid simulated card details.'));
        }
        $month = (int) $expiryParts[1];
        $year = 2000 + (int) $expiryParts[2];
        if ($year < (int) date('Y') || ($year === (int) date('Y') && $month <= (int) date('n'))) {
            cssp_json_response(422, array('error' => 'Card expiry must be after the current month.'));
        }
        $cardBrand = $cardBrandInput;
        $cardLast4 = $cardLast4Input;
        $storedCardExpiry = $cardExpiry;
    } elseif ($paymentMethod === 'gcash' || $paymentMethod === 'maya') {
        $validWallet = $paymentMethod === 'gcash'
            ? preg_match('/^\+?[0-9]{7,15}$/', $walletAccount)
            : (preg_match('/^\+?[0-9]{7,15}$/', $walletAccount) || filter_var($walletAccount, FILTER_VALIDATE_EMAIL));
        if (!$validWallet || !$paymentAuthorized) {
            cssp_json_response(422, array('error' => 'Enter a valid wallet account and confirm the simulated authorization.'));
        }
    } elseif ($paymentMethod === 'cod' && !$codConfirmed) {
        cssp_json_response(422, array('error' => 'Confirm this Cash on Delivery order before placing it.'));
    }
    if (!$items || count($items) > 40) {
        cssp_json_response(422, array('error' => 'Your cart is empty or has too many different items.'));
    }

    $requested = array();
    $totalQuantity = 0;
    foreach ($items as $item) {
        if (!is_array($item)) {
            cssp_json_response(422, array('error' => 'One or more cart items are invalid. Review your cart and try again.'));
        }
        $sku = isset($item['sku']) && is_string($item['sku']) ? trim($item['sku']) : '';
        $size = isset($item['size']) && is_string($item['size']) ? trim($item['size']) : '';
        $quantityValue = isset($item['quantity']) ? $item['quantity'] : null;
        $quantity = is_int($quantityValue) || is_string($quantityValue)
            ? filter_var($quantityValue, FILTER_VALIDATE_INT)
            : false;
        if (!preg_match('/^[A-Z]{3}-PR[0-9]{1,2}$/', $sku) || !$quantity || $quantity < 1 || $quantity > 999) {
            cssp_json_response(422, array('error' => 'One or more cart items are invalid. Review your cart and try again.'));
        }
        $totalQuantity += $quantity;
        if ($totalQuantity > 20) {
            cssp_json_response(422, array('error' => 'Online orders are limited to 20 units. Request a quote for orders of 21 or more.'));
        }
        $key = $sku . '|' . $size;
        if (!isset($requested[$key])) {
            $requested[$key] = array('sku' => $sku, 'size' => $size, 'quantity' => 0);
        }
        $requested[$key]['quantity'] += $quantity;
        if ($requested[$key]['quantity'] > 999) {
            cssp_json_response(422, array('error' => 'Item quantity exceeds the order limit.'));
        }
    }

    $connection->beginTransaction();
    $productQuery = $connection->prepare(
        'SELECT id, sku, name, type, price, stock_qty
         FROM products WHERE sku = :sku AND is_active = 1 AND is_hidden = 0
         FOR UPDATE'
    );
    $products = array();
    foreach ($requested as $key => $line) {
        $productQuery->execute(array('sku' => $line['sku']));
        $product = $productQuery->fetch();
        if (!$product) {
            $connection->rollBack();
            cssp_json_response(422, array('error' => 'A product in your cart is no longer available.'));
        }
        $storedSize = cssp_order_size($product['type'], $line['size']);
        if ($storedSize === null) {
            $connection->rollBack();
            cssp_json_response(422, array('error' => 'Choose a valid size for every item.'));
        }
        if ((int) $product['stock_qty'] < $line['quantity']) {
            $connection->rollBack();
            cssp_json_response(409, array('error' => $product['name'] . ' does not have enough stock for that quantity.'));
        }
        $line['product'] = $product;
        $line['stored_size'] = $storedSize;
        $products[$key] = $line;
    }

    $subtotal = 0;
    foreach ($products as $line) {
        $unitPrice = round((float) $line['product']['price'] * $rates[$currency], 2);
        $subtotal += $unitPrice * $line['quantity'];
    }
    $subtotal = round($subtotal, 2);
    $discount = 0;
    if ($voucher !== '') {
        if ($voucher === 'HOLIDAY2026') {
            if (date('Y-m-d') > '2027-01-31') {
                $connection->rollBack();
                cssp_json_response(422, array('error' => 'The Holiday Sale voucher has expired.'));
            }
            $discount = min(round($subtotal * 0.10, 2), round(500 * $rates[$currency], 2));
        } elseif ($voucher === 'NEWUSER') {
            $orderCount = $connection->prepare('SELECT COUNT(*) FROM orders WHERE user_id = :user_id');
            $orderCount->execute(array('user_id' => (int) $user['id']));
            if ((int) $orderCount->fetchColumn() > 0) {
                $connection->rollBack();
                cssp_json_response(422, array('error' => 'NEWUSER is available on your first order only.'));
            }
            if ($subtotal < round(1000 * $rates[$currency], 2)) {
                $connection->rollBack();
                cssp_json_response(422, array('error' => 'NEWUSER requires a minimum item subtotal of ' . round(1000 * $rates[$currency], 2) . ' ' . $currency . '.'));
            }
            $discount = min(round(150 * $rates[$currency], 2), $subtotal);
        } else {
            $connection->rollBack();
            cssp_json_response(422, array('error' => 'That voucher code is not valid.'));
        }
    }
    $shippingFee = $country === 'PH' ? 5.00 : 20.00;
    $total = max(0, round($subtotal - $discount + $shippingFee, 2));
    do {
        $orderNo = date('Ymd') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $orderCheck = $connection->prepare('SELECT id FROM orders WHERE order_no = :order_no');
        $orderCheck->execute(array('order_no' => $orderNo));
    } while ($orderCheck->fetch());
    $shippingAddress = $address . "\n" . $city . ', ' . $province . ' ' . $postal . "\n" . $countryInfo[1];

    $connection->prepare(
        'INSERT INTO orders (order_no, user_id, status, payment_status, currency, subtotal, discount_amount, voucher_code,
                             shipping_fee, total, payment_method, card_brand, card_last4, card_expiry,
                             contact_name, contact_email, contact_phone, shipping_address, notes)
         VALUES (:order_no, :user_id, \'pending\', :payment_status, :currency, :subtotal, :discount, :voucher,
                 :shipping_fee, :total, :payment_method, :card_brand, :card_last4, :card_expiry,
                 :contact_name, :contact_email, :phone, :address, :notes)'
    )->execute(array(
        'order_no' => $orderNo,
        'user_id' => (int) $user['id'],
        'payment_status' => $paymentMethod === 'cod' ? 'pending' : 'simulated_authorized',
        'currency' => $currency,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'voucher' => $voucher !== '' ? $voucher : null,
        'shipping_fee' => $shippingFee,
        'total' => $total,
        'payment_method' => $paymentMethod,
        'card_brand' => $cardBrand,
        'card_last4' => $cardLast4,
        'card_expiry' => $storedCardExpiry,
        'contact_name' => $contactName,
        'contact_email' => $contactEmail,
        'phone' => $phone,
        'address' => $shippingAddress,
        'notes' => $notes !== '' ? $notes : null,
    ));
    $orderId = (int) $connection->lastInsertId();
    $insertItem = $connection->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, quantity)
         VALUES (:order_id, :product_id, :product_name, :size, :unit_price, :quantity)'
    );
    $decrementStock = $connection->prepare(
        'UPDATE products SET stock_qty = stock_qty - :quantity_to_subtract
         WHERE id = :id AND stock_qty >= :minimum_quantity'
    );
    foreach ($products as $line) {
        $product = $line['product'];
        $unitPrice = round((float) $product['price'] * $rates[$currency], 2);
        $insertItem->execute(array(
            'order_id' => $orderId,
            'product_id' => (int) $product['id'],
            'product_name' => $product['name'],
            'size' => $line['stored_size'],
            'unit_price' => $unitPrice,
            'quantity' => $line['quantity'],
        ));
        $decrementStock->execute(array(
            'quantity_to_subtract' => $line['quantity'],
            'id' => (int) $product['id'],
            'minimum_quantity' => $line['quantity'],
        ));
        if ($decrementStock->rowCount() !== 1) {
            throw new RuntimeException('Stock changed during order creation.');
        }
    }
    if ($notes !== '') {
        $connection->prepare(
            'INSERT INTO support_tickets
                (user_id, order_id, category, subject, contact_name, contact_email)
             VALUES (:user_id, :order_id, \'order_note\', :subject, :name, :email)'
        )->execute(array(
            'user_id' => (int) $user['id'],
            'order_id' => $orderId,
            'subject' => 'Order note: ' . $orderNo,
            'name' => $contactName,
            'email' => $contactEmail,
        ));
        $ticketId = (int) $connection->lastInsertId();
        $connection->prepare(
            'INSERT INTO support_messages (ticket_id, author_user_id, author_role, message)
             VALUES (:ticket_id, :user_id, \'customer\', :message)'
        )->execute(array(
            'ticket_id' => $ticketId,
            'user_id' => (int) $user['id'],
            'message' => $notes,
        ));
    }
    $connection->commit();
    cssp_json_response(201, array(
        'order_no' => $orderNo,
        'status' => 'pending',
        'payment_status' => $paymentMethod === 'cod' ? 'pending' : 'simulated_authorized',
        'currency' => $currency,
        'subtotal' => $subtotal,
        'discount_amount' => $discount,
        'voucher_code' => $voucher,
        'shipping_fee' => $shippingFee,
        'total' => $total,
        'payment_method' => $paymentMethod,
    ));
} catch (PDOException $error) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    error_log('CSSP order database error: ' . $error->getMessage());
    cssp_json_response(503, array('error' => 'Orders are unavailable. Check the database setup and try again.'));
} catch (RuntimeException $error) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    error_log('CSSP order transaction error: ' . $error->getMessage());
    cssp_json_response(409, array('error' => 'Stock changed while you were checking out. Review your cart and try again.'));
}

