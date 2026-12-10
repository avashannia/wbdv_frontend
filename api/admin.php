<?php

require_once __DIR__ . '/db.php';
cssp_start_session();

/* check admin access before changing store data */
function cssp_admin_user($connection)
{
    $user = cssp_current_user($connection);
    if (!$user) {
        cssp_json_response(401, array('error' => 'Sign in with an administrator account.'));
    }
    if (!in_array($user['role'], array('owner', 'admin'), true)) {
        cssp_json_response(403, array('error' => 'Administrator access is required.'));
    }
    return $user;
}

try {
    $connection = cssp_db();
    $user = cssp_admin_user($connection);
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

    if ($method === 'GET') {
        $resource = isset($_GET['resource']) ? $_GET['resource'] : '';
        if ($resource === 'products') {
            $products = $connection->query(
                'SELECT sku, name, type, category, price, stock_qty, is_active, is_hidden
                 FROM products ORDER BY name ASC'
            )->fetchAll();
            cssp_json_response(200, array('products' => $products));
        }
        cssp_json_response(404, array('error' => 'Unknown admin resource.'));
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        cssp_json_response(405, array('error' => 'Method not allowed.'));
    }

    $data = cssp_json_input();
    cssp_require_csrf($data);
    $action = isset($data['action']) && is_string($data['action']) ? $data['action'] : '';

    if ($action === 'stock') {
        $sku = isset($data['sku']) && is_string($data['sku']) ? trim($data['sku']) : '';
        $stock = isset($data['stock_qty']) && (is_int($data['stock_qty']) || is_string($data['stock_qty']))
            ? filter_var($data['stock_qty'], FILTER_VALIDATE_INT)
            : false;
        if (!preg_match('/^[A-Z]{3}-PR[0-9]{1,2}$/', $sku) || $stock === false || $stock < 0 || $stock > 1000000) {
            cssp_json_response(422, array('error' => 'Enter a stock quantity from 0 to 1,000,000.'));
        }
        $statement = $connection->prepare(
            'UPDATE products SET stock_qty = :stock WHERE sku = :sku'
        );
        $statement->execute(array('stock' => $stock, 'sku' => $sku));
        if ($statement->rowCount() === 0) {
            $check = $connection->prepare('SELECT sku FROM products WHERE sku = :sku');
            $check->execute(array('sku' => $sku));
            if (!$check->fetch()) {
                cssp_json_response(404, array('error' => 'Product not found.'));
            }
        }
        cssp_json_response(200, array('sku' => $sku, 'stock_qty' => (int) $stock));
    }

    if ($action === 'order_status') {
        $orderNo = isset($data['order_no']) && is_string($data['order_no']) ? trim($data['order_no']) : '';
        $status = isset($data['status']) && is_string($data['status']) ? $data['status'] : '';
        $allowed = array('pending', 'confirmed', 'in_production', 'ready_to_ship', 'shipped', 'delivered', 'cancelled');
        if ($orderNo === '' || strlen($orderNo) > 20 || !in_array($status, $allowed, true)) {
            cssp_json_response(422, array('error' => 'Choose a valid order and progress stage.'));
        }
        $statement = $connection->prepare('UPDATE orders SET status = :status WHERE order_no = :order_no');
        $statement->execute(array('status' => $status, 'order_no' => $orderNo));
        if ($statement->rowCount() === 0) {
            $check = $connection->prepare('SELECT id FROM orders WHERE order_no = :order_no');
            $check->execute(array('order_no' => $orderNo));
            if (!$check->fetch()) {
                cssp_json_response(404, array('error' => 'Order not found.'));
            }
        }
        cssp_json_response(200, array('order_no' => $orderNo, 'status' => $status));
    }

    cssp_json_response(404, array('error' => 'Unknown admin action.'));
} catch (PDOException $error) {
    error_log('CSSP admin database error: ' . $error->getMessage());
    cssp_json_response(503, array('error' => 'The admin workspace is temporarily unavailable.'));
}
