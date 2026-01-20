<?php
include('db_connect.php');

$queries = [
    // Update products table
    "ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `buying_price` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `category_id` ",
    "ALTER TABLE `products` CHANGE COLUMN `price` `selling_price` DECIMAL(10,2) NOT NULL DEFAULT 0 ",
    
    // Update sales table to record historical buying price
    "ALTER TABLE `sales` ADD COLUMN IF NOT EXISTS `buying_price` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `product_id` ",
    
    // Ensure categories exists (for FK health check)
    "INSERT IGNORE INTO `categories` (category_name, description) VALUES ('Default', 'General Category') "
];

foreach ($queries as $sql) {
    if ($conn->query($sql)) {
        echo "Success: $sql\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
?>
