<?php
include '../../includes/db.php';

$data = $pdo->query("
SELECT DATE(created_at) as date, SUM(total) as total
FROM orders
GROUP BY DATE(created_at)
ORDER BY DATE(created_at) ASC
")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($data);