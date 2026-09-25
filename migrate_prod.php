<?php
require_once __DIR__ . '/includes/db.php';

try {
    $db = getDB();
    $sql = "
    CREATE TABLE IF NOT EXISTS `production_records` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `roll_id` INT(11) NOT NULL,
        `production_type` ENUM('Universal Box', 'Custom Box') NOT NULL,
        `process` ENUM('Paper Cutting', 'Corrugation', 'Pasting', 'Creasing', 'Slotting', 'Punching', 'Printing', 'Pin / Glue', 'Bundling') NOT NULL,
        `worker_id` INT(11) NOT NULL,
        `machine` VARCHAR(255) NULL,
        `started_at` TIMESTAMP NULL DEFAULT NULL,
        `ended_at` TIMESTAMP NULL DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `fk_prod_roll` (`roll_id`),
        KEY `fk_prod_worker` (`worker_id`),
        CONSTRAINT `fk_prod_roll_cnt` FOREIGN KEY (`roll_id`) REFERENCES `paper_rolls` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_prod_worker_cnt` FOREIGN KEY (`worker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $db->exec($sql);
    echo "Migration successful: production_records table created.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
