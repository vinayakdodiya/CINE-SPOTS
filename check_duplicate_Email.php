<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$email = strtolower(trim($_POST['email'] ?? $_GET['email'] ?? ''));
if ($email === '') {
    echo json_encode(['exists' => false]);
    exit;
}

$row = db_one("SELECT id FROM users WHERE email = ? LIMIT 1", [$email]);
echo json_encode(['exists' => (bool) $row]);
