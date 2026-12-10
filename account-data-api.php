<?php
declare(strict_types=1);

require_once __DIR__ . '/account_data.php';

/* serve saved checkout details to the signed-in customer */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function cssp_account_api_response(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function cssp_account_api_has_order(array $who): bool
{
    foreach (cssp_orders($who) as $order) {
        if (($order['status'] ?? '') !== 'cancelled') {
            return true;
        }
    }
    return false;
}

function cssp_account_api_text(array $data, string $key, int $max): string
{
    $value = isset($data[$key]) && is_string($data[$key]) ? trim($data[$key]) : '';
    $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? '';
    return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
}

try {
    $user = cssp_identity();
    if (!$user || !empty($user['demo']) || !in_array($user['role'], ['customer'], true)) {
        cssp_account_api_response(401, ['error' => 'Sign in with a customer account to continue.']);
    }
    if (empty($_SESSION['cssp_csrf'])) {
        $_SESSION['cssp_csrf'] = bin2hex(random_bytes(32));
    }
    $hasOrder = cssp_account_api_has_order($user);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        cssp_account_api_response(200, [
            'csrf_token' => (string) $_SESSION['cssp_csrf'],
            'has_order' => $hasOrder,
            'addresses' => $hasOrder ? cssp_addresses($user['key']) : [],
            'payment_methods' => $hasOrder ? cssp_saved_payment_methods($user['key']) : [],
        ]);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        cssp_account_api_response(405, ['error' => 'Method not allowed.']);
    }
    $input = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($input)) {
        cssp_account_api_response(400, ['error' => 'Request body must be valid JSON.']);
    }
    $token = isset($input['csrf_token']) && is_string($input['csrf_token']) ? $input['csrf_token'] : '';
    if (!hash_equals((string) $_SESSION['cssp_csrf'], $token)) {
        cssp_account_api_response(403, ['error' => 'Your session expired. Refresh the page and try again.']);
    }
    if (!$hasOrder) {
        cssp_account_api_response(409, ['error' => 'Saved checkout details become available after your first completed order.']);
    }

    $action = isset($input['action']) && is_string($input['action']) ? $input['action'] : '';
    if ($action === 'save_address') {
        $address = [
            'label' => 'Checkout',
            'recipient' => cssp_account_api_text($input, 'recipient', 80),
            'phone' => cssp_account_api_text($input, 'phone', 16),
            'line1' => cssp_account_api_text($input, 'line1', 120),
            'line2' => cssp_account_api_text($input, 'line2', 120),
            'city' => cssp_account_api_text($input, 'city', 60),
            'province' => cssp_account_api_text($input, 'province', 60),
            'postal' => cssp_account_api_text($input, 'postal', 12),
            'country' => cssp_account_api_text($input, 'country', 60),
            'is_default' => 0,
        ];
        if (strlen($address['recipient']) < 2 || !preg_match('/^\+?[0-9]{7,15}$/', $address['phone']) ||
            strlen($address['line1']) < 5 || strlen($address['city']) < 2 ||
            strlen($address['province']) < 2 || !preg_match('/^[0-9]{3,12}$/', $address['postal']) ||
            !in_array($address['country'], ['Philippines', 'United States', 'Germany', 'France', 'Spain', 'Italy', 'Netherlands', 'Belgium', 'Austria', 'Portugal', 'Ireland', 'Greece'], true)) {
            cssp_account_api_response(422, ['error' => 'The delivery address could not be saved because one or more details are invalid.']);
        }
        $addresses = cssp_addresses($user['key']);
        foreach ($addresses as $saved) {
            if (strcasecmp($saved['line1'], $address['line1']) === 0 &&
                strcasecmp($saved['city'], $address['city']) === 0 &&
                $saved['postal'] === $address['postal'] &&
                $saved['country'] === $address['country']) {
                cssp_account_api_response(200, ['saved' => true, 'duplicate' => true]);
            }
        }
        if (count($addresses) >= 10) {
            cssp_account_api_response(422, ['error' => 'You already have the maximum of 10 saved addresses.']);
        }
        cssp_address_save($user['key'], null, $address);
        cssp_account_api_response(201, ['saved' => true]);
    }

    if ($action === 'save_payment') {
        $payment = isset($input['method']) && is_string($input['method']) ? $input['method'] : '';
        if (!in_array($payment, ['gcash', 'maya', 'card'], true)) {
            cssp_account_api_response(422, ['error' => 'Choose a supported simulated payment method.']);
        }
        $accountRef = '';
        $brand = '';
        $last4 = '';
        $expiry = '';
        if ($payment === 'card') {
            $brand = cssp_account_api_text($input, 'card_brand', 24);
            $last4 = cssp_account_api_text($input, 'card_last4', 4);
            $expiry = cssp_account_api_text($input, 'card_expiry', 5);
            if (!in_array($brand, ['Visa', 'Mastercard', 'Card'], true) || !preg_match('/^[0-9]{4}$/', $last4) ||
                !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiry, $parts)) {
                cssp_account_api_response(422, ['error' => 'Only valid masked card details can be saved.']);
            }
            $expiryMonth = (int) $parts[1];
            $expiryYear = 2000 + (int) $parts[2];
            if ($expiryYear < (int) date('Y') || ($expiryYear === (int) date('Y') && $expiryMonth <= (int) date('n'))) {
                cssp_account_api_response(422, ['error' => 'The saved card must expire after the current month.']);
            }
        } else {
            $accountRef = cssp_account_api_text($input, 'account_ref', 190);
            $validPhone = preg_match('/^\+?[0-9]{7,15}$/', $accountRef);
            $validEmail = filter_var($accountRef, FILTER_VALIDATE_EMAIL);
            if (($payment === 'gcash' && !$validPhone) ||
                ($payment === 'maya' && !$validPhone && !$validEmail)) {
                cssp_account_api_response(422, ['error' => 'Enter a valid wallet account identifier.']);
            }
        }

        $db = cssp_db();
        $lookup = $db->prepare('SELECT id FROM account_saved_payments WHERE user_key = ? AND method = ?');
        $lookup->execute([$user['key'], $payment]);
        $existing = $lookup->fetchColumn();
        if ($existing) {
            $db->prepare(
                'UPDATE account_saved_payments
                 SET account_ref = ?, card_brand = ?, card_last4 = ?, card_expiry = ?, updated_at = ?
                 WHERE id = ? AND user_key = ?'
            )->execute([$accountRef, $brand, $last4, $expiry, time(), (int) $existing, $user['key']]);
        } else {
            $db->prepare(
                'INSERT INTO account_saved_payments
                 (user_key, method, account_ref, card_brand, card_last4, card_expiry, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$user['key'], $payment, $accountRef, $brand, $last4, $expiry, time()]);
        }
        cssp_account_api_response(201, ['saved' => true]);
    }

    cssp_account_api_response(404, ['error' => 'Unknown account data action.']);
} catch (Throwable $error) {
    error_log('[cssp account data API] ' . $error->getMessage());
    cssp_account_api_response(503, ['error' => 'Saved account details are temporarily unavailable.']);
}
