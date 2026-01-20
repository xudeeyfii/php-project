<?php
include('db_connect.php');
$tables = ['products', 'sales', 'categories'];
foreach ($tables as $table) {
    echo "--- Table: $table ---\n";
    $res = $conn->query("DESCRIBE `$table` ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            echo "Field: {$row['Field']} | Type: {$row['Type']} | Null: {$row['Null']} | Key: {$row['Key']}\n";
        }
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
?>
