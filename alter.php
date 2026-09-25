<?php
require_once __DIR__ . '/includes/db.php';
try {
    $db = getDB();
    $db->exec("ALTER TABLE paper_rolls MODIFY paper_details VARCHAR(255) NULL");
    echo "Success";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
