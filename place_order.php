<?php
require_once('includes/auth.php');
checkAuth();
require_once('config/database.php');

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $cart = $input['cart'] ?? [];

    if (empty($cart)) {
        throw new Exception('Cart is empty');
    }

    // Calculate total amount using server-side prices
    $total_amount = 0;
    $product_prices = [];
    $product_ids = array_column($cart, 'id');
    if (empty($product_ids)) {
        throw new Exception('No product IDs found in cart.');
    }

    // Build a safe IN-list with bound parameters
    $product_ids = array_map('intval', $product_ids);
    $placeholders = [];
    $bind_map = [];
    foreach ($product_ids as $i => $pid) {
        $ph = ":pid" . $i;
        $placeholders[] = $ph;
        $bind_map[$ph] = $pid;
    }
    $in_list = implode(', ', $placeholders);

    $price_sql = "SELECT id, price FROM products WHERE id IN ($in_list)";
    $price_stmt = oci_parse($conn, $price_sql);
    // Bind each id to a stable variable so OCI can reference it
    $bind_vars = [];
    foreach ($bind_map as $ph => $val) {
        $bind_vars[$ph] = $val;
        oci_bind_by_name($price_stmt, $ph, $bind_vars[$ph]);
    }
    oci_execute($price_stmt);
    while ($row = oci_fetch_assoc($price_stmt)) {
        $product_prices[$row['ID']] = $row['PRICE'];
    }
    oci_free_statement($price_stmt);

    // Check if all products were found
    foreach ($product_ids as $pid) {
        if (!isset($product_prices[$pid])) {
            throw new Exception("Product with ID $pid not found.");
        }
    }

    // Calculate total amount
    foreach ($cart as $item) {
        $product_id = intval($item['id']);
        $quantity = intval($item['quantity']);
        $current_price = $product_prices[$product_id];
        $total_amount += $current_price * $quantity;
    }

    // Create order
    $sql = "INSERT INTO orders (user_id, total_amount) VALUES (:user_id, :total_amount) 
            RETURNING id INTO :order_id";
    $stmt = oci_parse($conn, $sql);

    $user_id = $_SESSION['user_id'];
    $order_id = 0;

    oci_bind_by_name($stmt, ":user_id", $user_id);
    oci_bind_by_name($stmt, ":total_amount", $total_amount);
    oci_bind_by_name($stmt, ":order_id", $order_id, -1, SQLT_INT);

    oci_execute($stmt);
    oci_free_statement($stmt);

    // Insert order items
    $sql = "INSERT INTO order_items (order_id, product_id, quantity, price) 
            VALUES (:order_id, :product_id, :quantity, :price)";
    $stmt = oci_parse($conn, $sql);

    foreach ($cart as $item) {
        $product_id = $item['id'];
        $quantity = $item['quantity'];
        $current_price = $product_prices[$product_id];

        oci_bind_by_name($stmt, ":order_id", $order_id);
        oci_bind_by_name($stmt, ":product_id", $product_id);
        oci_bind_by_name($stmt, ":quantity", $quantity);
        oci_bind_by_name($stmt, ":price", $current_price);
        oci_execute($stmt);
    }

    oci_commit($conn);
    echo json_encode(['success' => true, 'order_id' => $order_id]);
} catch (Exception $e) {
    oci_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

oci_close($conn);
