<?php
/**
 * ProShell ERP – Edit Paper Roll (placeholder)
 *
 * REMOVED – Foundation Cleanup (v1.1.0)
 *
 * The old Edit Roll view has been removed.  The new Paper Roll Registry
 * module will be implemented in the next task.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole(ROLE_ADMIN);

header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
exit;
