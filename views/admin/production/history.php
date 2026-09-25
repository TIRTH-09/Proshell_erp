<?php
/**
 * ProShell ERP – Production History (Admin)
 * Admin only.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole(ROLE_ADMIN);

$pageTitle   = 'Production History';
$currentPage = 'records';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));

$rollId = $_GET['roll_id'] ?? null;
if (!$rollId) {
    header("Location: index.php");
    exit;
}

$db = getDB();

// Get roll
$stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id = :id");
$stmt->execute(['id' => $rollId]);
$roll = $stmt->fetch();
if (!$roll) {
    die("Roll not found.");
}

// Get production records
$stmt = $db->prepare("
    SELECT pr.*, u.full_name AS worker_name 
    FROM production_records pr 
    JOIN users u ON pr.worker_id = u.id 
    WHERE pr.roll_id = :roll_id 
    ORDER BY pr.created_at ASC
");
$stmt->execute(['roll_id' => $rollId]);
$history = $stmt->fetchAll();

// Find production type (from latest record)
$productionType = $history ? end($history)['production_type'] : 'Unknown';
reset($history);
?>
<?php include __DIR__ . '/../../layout/header.php'; ?>

<style>
/* Timeline Styles */
.timeline {
    position: relative;
    padding-left: 2rem;
    margin-top: 1rem;
}
.timeline::before {
    content: '';
    position: absolute;
    left: 11px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
}
.timeline-item {
    position: relative;
    margin-bottom: 1.5rem;
}
.timeline-item:last-child {
    margin-bottom: 0;
}
.timeline-icon {
    position: absolute;
    left: -2rem;
    top: 2px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #3b82f6;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    border: 3px solid #fff;
    box-shadow: 0 0 0 2px #3b82f6;
}
.timeline-content {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 16px;
}
.timeline-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}
</style>

<div class="app-shell">
  <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Production History</div>
          <div class="page-subtitle"><?= e($roll['roll_number']) ?></div>
        </div>
      </div>
      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge">Administrator</span>
        </div>
      </div>
    </header>

    <main class="page-content" id="main-content">
      
      <div class="card fade-in-up" style="max-width: 800px; margin: 0 auto;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
          <span class="card-title">
            <i class="bi bi-clock-history" style="margin-right:6px;color:#3b82f6;"></i>
            <?= e($roll['roll_number']) ?> &mdash; <?= e($productionType) ?>
          </span>
          <a href="index.php" class="btn btn-secondary" style="padding: 6px 12px; font-size:0.75rem;"><i class="bi bi-arrow-left"></i> Back to Tracking</a>
        </div>
        
        <div class="card-body">
          <div style="background: #f8fafc; padding: 16px; border-radius: 8px; margin-bottom: 24px; border: 1px solid #e2e8f0;">
              <div style="font-size: 0.875rem; font-weight: 600; color: #475569; margin-bottom: 8px;">Roll Information</div>
              <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.875rem;">
                  <div><strong style="color: #64748b;">GSM:</strong> <?= e($roll['gsm']) ?></div>
                  <div><strong style="color: #64748b;">Deckle:</strong> <?= e($roll['deckle_size']) ?></div>
                  <div><strong style="color: #64748b;">BF:</strong> <?= e($roll['bf']) ?></div>
                  <div><strong style="color: #64748b;">Weight:</strong> <?= e($roll['weight']) ?> kg</div>
                  <div><strong style="color: #64748b;">Color:</strong> <?= e($roll['color']) ?></div>
                  <?php if (!empty($roll['paper_details'])): ?>
                      <div><strong style="color: #64748b;">Details:</strong> <?= e($roll['paper_details']) ?></div>
                  <?php endif; ?>
              </div>
          </div>

          <?php if (empty($history)): ?>
            <div style="text-align:center; padding: 40px; color: #64748b;">
              <i class="bi bi-clock" style="font-size:48px; color: #cbd5e1; margin-bottom: 16px; display:block;"></i>
              <p>No production activity recorded yet.</p>
            </div>
          <?php else: ?>
            <div class="timeline">
                <?php foreach ($history as $index => $event): ?>
                <div class="timeline-item">
                    <div class="timeline-icon"><?= $index + 1 ?></div>
                    <div class="timeline-content">
                        <div class="timeline-header">
                            <strong style="font-size: 1rem; color: #0f172a;"><?= e($event['process']) ?></strong>
                            <span style="font-size: 0.75rem; color: #64748b; font-family: monospace;">
                                <?= date('d M Y, h:i A', strtotime($event['created_at'])) ?>
                            </span>
                        </div>
                        <div style="font-size: 0.875rem; color: #475569;">
                            <div><i class="bi bi-person" style="margin-right:4px;"></i> <?= e($event['worker_name']) ?></div>
                            <?php if ($event['machine']): ?>
                            <div><i class="bi bi-cpu" style="margin-right:4px;"></i> <?= e($event['machine']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
    </main>

    <footer style="padding:16px 28px;border-top:1px solid #e2e8f0;background:#fff;text-align:center;">
      <p style="font-size:0.75rem;color:#94a3b8;">
        <?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?>
      </p>
    </footer>
  </div>
</div>

<?php include __DIR__ . '/../../layout/footer.php'; ?>
