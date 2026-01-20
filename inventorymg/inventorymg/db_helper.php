<?php
include_once('db_connect.php');

// Function-kan wuxuu soo tiriyaa safafka miis kasta (Table row count)
function getCount($table) {
    global $conn;
    $res = $conn->query("SELECT COUNT(*) as total FROM $table");
    return $res->fetch_assoc()['total'];
}

// Function-kan wuxuu diiwaangeliyaa dhaqdhaqaaqa (Sales, Purchases, Expenses)
function logTransaction($product_name, $amount, $type) {
    global $conn;
    $sql = "INSERT INTO transaction_logs (product_name, amount, transaction_type) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sds", $product_name, $amount, $type);
    $stmt->execute();
}

// Xogta Charts-ka (Sales trend)
$sales_data = $conn->query("SELECT sale_date, SUM(total_amount) as daily_total FROM sales GROUP BY sale_date LIMIT 7");