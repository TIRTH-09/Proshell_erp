<?php
/**
 * API to fetch transaction timeline for a paper roll
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

requireLogin();

$rollId = $_GET['roll_id'] ?? 0;
if (!$rollId) {
    echo json_encode([]);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM stock_transactions WHERE paper_roll_id = ? ORDER BY created_at ASC");
$stmt->execute([$rollId]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($transactions);
