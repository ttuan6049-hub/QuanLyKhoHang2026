<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/kho_data.php';

requireLoginApi();

header('Content-Type: application/json; charset=utf-8');

$range = $_GET['range'] ?? 'tatca';
$data = layThongKeTongQuan($pdo, $range);

echo json_encode([
    'ok'   => true,
    'data' => $data,
], JSON_UNESCAPED_UNICODE);
