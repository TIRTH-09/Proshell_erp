<?php
require_once __DIR__ . '/includes/db.php';

$sql = "CREATE TABLE IF NOT EXISTS `paper_rolls` (
    `id`            INT(11)         NOT NULL AUTO_INCREMENT,
    `roll_number`   VARCHAR(20)     NOT NULL,
    `paper_details` VARCHAR(255)    NOT NULL,
    `deckle_size`   VARCHAR(50)     NOT NULL,
    `gsm`           DECIMAL(10,2)   NOT NULL,
    `bf`            DECIMAL(10,2)   NOT NULL,
    `weight`        DECIMAL(10,2)   NOT NULL,
    `color`         ENUM('Natural','Golden','White') NOT NULL,
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roll_number` (`roll_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Paper Roll Registry';";

try {
    $db = getDB();
    $db->exec($sql);
    echo "Table paper_rolls created successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
