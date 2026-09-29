<?php
/**
 * ProShell ERP – Production Completion Requests (placeholder)
 *
 * REMOVED – Foundation Cleanup (v1.1.0)
 *
 * The old Completion Requests view has been removed.  It queried and
 * mutated the old paper_rolls table (is_completed, completion_status,
 * completion_date) which are no longer part of the foundation schema.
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
