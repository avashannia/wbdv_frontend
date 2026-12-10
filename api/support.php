<?php

require_once __DIR__ . '/db.php';
cssp_start_session();

/* customer notes and admin replies share this inbox */
function cssp_support_admin($connection)
{
    $user = cssp_current_user($connection);
    if (!$user) {
        cssp_json_response(401, array('error' => 'Sign in to continue.'));
    }
    if (!in_array($user['role'], array('owner', 'admin'), true)) {
        cssp_json_response(403, array('error' => 'Administrator access is required.'));
    }
    return $user;
}

function cssp_support_list($connection, $user, $all)
{
    if ($all) {
        $tickets = $connection->query(
            'SELECT t.id, t.user_id, t.order_id, t.category, t.subject, t.contact_name,
                    t.contact_email, t.rating, t.status, t.created_at, t.updated_at,
                    o.order_no
             FROM support_tickets t
             LEFT JOIN orders o ON o.id = t.order_id
             ORDER BY t.updated_at DESC, t.id DESC
             LIMIT 200'
        )->fetchAll();
    } else {
        $statement = $connection->prepare(
            'SELECT t.id, t.user_id, t.order_id, t.category, t.subject, t.contact_name,
                    t.contact_email, t.rating, t.status, t.created_at, t.updated_at,
                    o.order_no
             FROM support_tickets t
             LEFT JOIN orders o ON o.id = t.order_id
             WHERE t.user_id = :user_id
                OR (t.user_id IS NULL AND LOWER(t.contact_email) = LOWER(:email))
             ORDER BY t.updated_at DESC, t.id DESC
             LIMIT 100'
        );
        $statement->execute(array('user_id' => (int) $user['id'], 'email' => $user['email']));
        $tickets = $statement->fetchAll();
    }

    if (!$tickets) {
        return array();
    }
    $ids = array_map('intval', array_column($tickets, 'id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $messages = $connection->prepare(
        'SELECT id, ticket_id, author_user_id, author_role, message, created_at
         FROM support_messages WHERE ticket_id IN (' . $placeholders . ')
         ORDER BY ticket_id ASC, id ASC'
    );
    $messages->execute($ids);
    $byTicket = array();
    while ($message = $messages->fetch()) {
        $id = (int) $message['ticket_id'];
        if (!isset($byTicket[$id])) {
            $byTicket[$id] = array();
        }
        $byTicket[$id][] = $message;
    }
    foreach ($tickets as &$ticket) {
        $ticket['id'] = (int) $ticket['id'];
        $ticket['rating'] = $ticket['rating'] === null ? null : (int) $ticket['rating'];
        $ticket['messages'] = isset($byTicket[$ticket['id']]) ? $byTicket[$ticket['id']] : array();
    }
    unset($ticket);
    return $tickets;
}

try {
    $connection = cssp_db();
    $user = cssp_current_user($connection);
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

    if ($method === 'GET') {
        if (!$user) {
            cssp_json_response(401, array('error' => 'Sign in to view your messages.'));
        }
        $all = isset($_GET['scope']) && $_GET['scope'] === 'all';
        if ($all) {
            cssp_support_admin($connection);
        }
        cssp_json_response(200, array('tickets' => cssp_support_list($connection, $user, $all)));
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        cssp_json_response(405, array('error' => 'Method not allowed.'));
    }

    $data = cssp_json_input();
    cssp_require_csrf($data);
    $action = isset($data['action']) && is_string($data['action']) ? $data['action'] : '';

    if ($action === 'create') {
        $category = isset($data['category']) && is_string($data['category']) ? $data['category'] : '';
        $subject = isset($data['subject']) && is_string($data['subject']) ? trim($data['subject']) : '';
        $message = isset($data['message']) && is_string($data['message']) ? trim($data['message']) : '';
        $name = $user ? trim($user['full_name']) : (isset($data['name']) ? trim((string) $data['name']) : '');
        $email = $user ? strtolower(trim($user['email'])) : (isset($data['email']) ? strtolower(trim((string) $data['email'])) : '');
        $rating = isset($data['rating']) && $data['rating'] !== '' ? filter_var($data['rating'], FILTER_VALIDATE_INT) : null;
        $orderId = isset($data['order_id']) && $data['order_id'] !== ''
            ? filter_var($data['order_id'], FILTER_VALIDATE_INT)
            : null;
        $allowed = array('quote', 'concern', 'feedback', 'contact');
        if (!in_array($category, $allowed, true) ||
            strlen($subject) < 3 || strlen($subject) > 160 ||
            strlen($message) < 3 || strlen($message) > 3000 ||
            strlen($name) < 2 || strlen($name) > 120 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            cssp_json_response(422, array('error' => 'Complete the name, valid email, subject and message fields.'));
        }
        if ($category === 'feedback' && ($rating === false || $rating === null || $rating < 1 || $rating > 5)) {
            cssp_json_response(422, array('error' => 'Choose a rating from 1 to 5.'));
        }
        if ($category !== 'feedback' && $rating !== null) {
            cssp_json_response(422, array('error' => 'Only feedback messages can include a rating.'));
        }
        if (!$user && $category === 'feedback') {
            cssp_json_response(401, array('error' => 'Sign in to send rated feedback.'));
        }
        if ($orderId === false || ($category !== 'feedback' && $orderId !== null)) {
            cssp_json_response(422, array('error' => 'Order ratings must be attached to a valid delivered order.'));
        }
        if ($orderId !== null) {
            if (!$user || $user['role'] !== 'customer') {
                cssp_json_response(403, array('error' => 'A customer account is required to rate an order.'));
            }
            $eligible = $connection->prepare(
                'SELECT id FROM orders
                 WHERE id = :order_id AND user_id = :user_id AND status = \'delivered\' LIMIT 1'
            );
            $eligible->execute(array('order_id' => (int) $orderId, 'user_id' => (int) $user['id']));
            if (!$eligible->fetch()) {
                cssp_json_response(409, array('error' => 'You can rate an order after it is marked delivered.'));
            }
            $existingRating = $connection->prepare(
                'SELECT id FROM support_tickets
                 WHERE order_id = :order_id AND user_id = :user_id AND category = \'feedback\' LIMIT 1'
            );
            $existingRating->execute(array('order_id' => (int) $orderId, 'user_id' => (int) $user['id']));
            if ($existingRating->fetch()) {
                cssp_json_response(409, array('error' => 'You have already rated this order.'));
            }
        }

        $connection->beginTransaction();
        $insert = $connection->prepare(
            'INSERT INTO support_tickets
                (user_id, order_id, category, subject, contact_name, contact_email, rating)
             VALUES (:user_id, :order_id, :category, :subject, :name, :email, :rating)'
        );
        $insert->execute(array(
            'user_id' => $user ? (int) $user['id'] : null,
            'order_id' => $orderId === null ? null : (int) $orderId,
            'category' => $category,
            'subject' => $subject,
            'name' => $name,
            'email' => $email,
            'rating' => $rating,
        ));
        $ticketId = (int) $connection->lastInsertId();
        $connection->prepare(
            'INSERT INTO support_messages (ticket_id, author_user_id, author_role, message)
             VALUES (:ticket_id, :user_id, \'customer\', :message)'
        )->execute(array(
            'ticket_id' => $ticketId,
            'user_id' => $user ? (int) $user['id'] : null,
            'message' => $message,
        ));
        $connection->commit();
        cssp_json_response(201, array('id' => $ticketId, 'status' => 'open'));
    }

    if ($action === 'message') {
        if (!$user || $user['role'] !== 'customer') {
            cssp_json_response(403, array('error' => 'A customer account is required to reply.'));
        }
        $ticketId = isset($data['ticket_id']) ? filter_var($data['ticket_id'], FILTER_VALIDATE_INT) : false;
        $message = isset($data['message']) && is_string($data['message']) ? trim($data['message']) : '';
        if (!$ticketId || strlen($message) < 2 || strlen($message) > 3000) {
            cssp_json_response(422, array('error' => 'Enter a message of 2 to 3,000 characters.'));
        }
        $check = $connection->prepare(
            'SELECT id FROM support_tickets
             WHERE id = :id AND status <> \'closed\'
               AND (user_id = :user_id OR (user_id IS NULL AND LOWER(contact_email) = LOWER(:email)))'
        );
        $check->execute(array('id' => $ticketId, 'user_id' => (int) $user['id'], 'email' => $user['email']));
        if (!$check->fetch()) {
            cssp_json_response(404, array('error' => 'This message thread is unavailable.'));
        }
        $connection->beginTransaction();
        $connection->prepare(
            'INSERT INTO support_messages (ticket_id, author_user_id, author_role, message)
             VALUES (:ticket_id, :user_id, \'customer\', :message)'
        )->execute(array('ticket_id' => $ticketId, 'user_id' => (int) $user['id'], 'message' => $message));
        $connection->prepare(
            'UPDATE support_tickets SET status = \'open\' WHERE id = :id'
        )->execute(array('id' => $ticketId));
        $connection->commit();
        cssp_json_response(200, array('status' => 'open'));
    }

    if ($action === 'reply' || $action === 'status') {
        $admin = cssp_support_admin($connection);
        $ticketId = isset($data['ticket_id']) ? filter_var($data['ticket_id'], FILTER_VALIDATE_INT) : false;
        if (!$ticketId) {
            cssp_json_response(422, array('error' => 'Choose a valid support thread.'));
        }
        $check = $connection->prepare('SELECT id FROM support_tickets WHERE id = :id');
        $check->execute(array('id' => $ticketId));
        if (!$check->fetch()) {
            cssp_json_response(404, array('error' => 'Support thread not found.'));
        }
        if ($action === 'reply') {
            $message = isset($data['message']) && is_string($data['message']) ? trim($data['message']) : '';
            if (strlen($message) < 2 || strlen($message) > 3000) {
                cssp_json_response(422, array('error' => 'Enter a reply of 2 to 3,000 characters.'));
            }
            $connection->beginTransaction();
            $connection->prepare(
                'INSERT INTO support_messages (ticket_id, author_user_id, author_role, message)
                 VALUES (:ticket_id, :user_id, \'admin\', :message)'
            )->execute(array('ticket_id' => $ticketId, 'user_id' => (int) $admin['id'], 'message' => $message));
            $connection->prepare(
                'UPDATE support_tickets SET status = \'answered\' WHERE id = :id'
            )->execute(array('id' => $ticketId));
            $connection->commit();
            cssp_json_response(200, array('status' => 'answered'));
        }
        $status = isset($data['status']) && is_string($data['status']) ? $data['status'] : '';
        if (!in_array($status, array('open', 'in_progress', 'answered', 'closed'), true)) {
            cssp_json_response(422, array('error' => 'Choose a valid inbox status.'));
        }
        $connection->prepare('UPDATE support_tickets SET status = :status WHERE id = :id')
            ->execute(array('status' => $status, 'id' => $ticketId));
        cssp_json_response(200, array('status' => $status));
    }

    cssp_json_response(404, array('error' => 'Unknown support action.'));
} catch (PDOException $error) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    error_log('CSSP support database error: ' . $error->getMessage());
    cssp_json_response(503, array('error' => 'The message service is temporarily unavailable.'));
}
