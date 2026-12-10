<?php

require_once __DIR__ . '/db.php';

/* storefront stock comes from the active product catalog */
try {
    $connection = cssp_db();
    $statement = $connection->query(
        'SELECT sku, name, stock_qty
         FROM products
         WHERE is_active = 1 AND is_hidden = 0
         ORDER BY id ASC'
    );
    cssp_json_response(200, array('products' => $statement->fetchAll()));
} catch (PDOException $error) {
    error_log('CSSP catalog database error: ' . $error->getMessage());
    cssp_json_response(503, array('error' => 'Product availability is temporarily unavailable.'));
}
