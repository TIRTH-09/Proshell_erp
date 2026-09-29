<?php
/**
 * ProShell ERP – Paper Roll Registry (placeholder)
 *
 * REMOVED – Foundation Cleanup (v1.1.0)
 *
 * The old Paper Roll Registry views have been removed along with the
 * old paper_rolls table.  The new Paper Roll Registry module will be
 * implemented in the next task with the correct schema and business rules.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole(ROLE_ADMIN);

// Redirect admin back to their dashboard – this module is not yet available.
header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
exit;
