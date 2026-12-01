<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/db.php';
$rows = db()->query('SELECT id, original_name, created_at FROM documents ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['documents' => $rows], JSON_UNESCAPED_UNICODE);
?>