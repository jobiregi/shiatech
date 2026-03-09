<?php
function logAction($admin,$action,$pdo){
    $stmt = $pdo->prepare("INSERT INTO audit_logs(admin,action) VALUES(?,?)");
    $stmt->execute([$admin,$action]);
}