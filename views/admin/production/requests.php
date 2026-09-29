<?php
/**
 * ProShell ERP – Production Tracking (placeholder)
 *
 * REMOVED – Foundation Cleanup (v1.1.0)
 *
 * The old Production Tracking view has been removed.  It queried the
 * old paper_rolls and production_records tables which are no longer
 * part of the foundation schema.
 *
 * Product / Process Tracking will be re-implemented as a dedicated
 * module in a future task.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole(ROLE_ADMIN);

header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
exit;
