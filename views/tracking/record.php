<?php
/**
 * ProShell ERP – Record Process
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Record Process';
$currentPage = 'tracking';

$userId    = sessionGet('user_id');
$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$db = getDB();
$error = '';
$success = '';

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: index.php');
    exit;
}

// Fetch Product
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

$processesList = [
    'Paper Cutting', 'Corrugation', 'Pasting', 'Creasing', 'Slotting', 
    'Punching', 'Printing', 'Pin / Glue', 'Bundling'
];

// Handle Recording or Completion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? 'record';

    if ($action === 'complete') {
        if ($role === ROLE_ADMIN) {
            $stmt = $db->prepare("UPDATE products SET status = 'COMPLETED', completed_at = NOW(), completed_by = ? WHERE id = ?");
            if ($stmt->execute([$userId, $id])) {
                header("Location: completed.php?msg=completed");
                exit;
            } else {
                $error = "Failed to complete product.";
            }
        } else {
            $error = "Access denied.";
        }
    } else if ($action === 'record') {
        if ($product['status'] === 'COMPLETED') {
            $error = "Product is already completed.";
        } else {
            $process = $_POST['process'] ?? '';
            if (!in_array($process, $processesList)) {
                $error = "Invalid process selected.";
            } else {
                $stmt = $db->prepare("INSERT INTO product_process_records (product_id, process_name, worker_id) VALUES (?, ?, ?)");
                if ($stmt->execute([$id, $process, $userId])) {
                    $success = "Process '$process' recorded successfully.";
                } else {
                    $error = "Failed to record process.";
                }
            }
        }
    }
}

// Fetch History
$stmt = $db->prepare("
    SELECT r.*, u.full_name 
    FROM product_process_records r 
    JOIN users u ON r.worker_id = u.id 
    WHERE r.product_id = ? 
    ORDER BY r.recorded_at DESC
");
$stmt->execute([$id]);
$history = $stmt->fetchAll();

// Map history for active state highlighting
$recordedMap = [];
foreach ($history as $h) {
    $recordedMap[$h['process_name']] = true;
}

?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="app-shell">
  <?php include __DIR__ . '/../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Record Process</div>
          <div class="page-subtitle"><?= e($product['product_number']) ?> &middot; <?= e($product['product_name']) ?></div>
        </div>
      </div>
      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge"><?= e($roleLabel) ?></span>
        </div>
      </div>
    </header>

    <main class="page-content" id="main-content">
      <div class="page-actions" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
        <a href="index.php" class="btn btn-outline">
          <i class="bi bi-arrow-left"></i> Back to Tracking
        </a>
        
        <?php if ($role === ROLE_ADMIN && $product['status'] !== 'COMPLETED'): ?>
        <form method="POST" action="record.php?id=<?= $id ?>" style="margin: 0;" onsubmit="return confirm('Do you want to close this production track?');">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="complete">
          <button type="submit" class="btn btn-primary" style="background: var(--text-main); border-color: var(--text-main);">
            <i class="bi bi-check-all"></i> Mark as Completed
          </button>
        </form>
        <?php endif; ?>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom: 20px;">
          <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
        </div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success" style="margin-bottom: 20px;">
          <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
        </div>
      <?php endif; ?>

      <div class="dashboard-grid">
        <div class="dashboard-main" style="display: flex; flex-direction: column; gap: 24px;">
          
          <!-- SECTION B: PRODUCT INFORMATION -->
          <div class="card fade-in-up">
            <div class="card-header">
               <span class="card-title"><i class="bi bi-box-seam" style="color:var(--accent);margin-right:6px;"></i> Product Information</span>
            </div>
            <div class="card-body">
              <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; padding: 20px;">
                <div style="color: var(--text-muted); font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">PRODUCT</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--text-main); margin-bottom: 8px;"><?= e($product['product_name']) ?></div>
                <div style="font-size: 1.1rem; font-weight: 600; color: var(--accent); margin-bottom: 12px;"><?= e($product['product_number']) ?> &bull; <span style="color: var(--text-muted); font-size: 0.95rem; font-weight: normal;"><?= e($product['product_type']) ?></span></div>
                
                <div style="display: flex; flex-direction: column; gap: 8px;">
                  <?php if ($product['note']): ?>
                  <div>
                    <span style="color: var(--text-muted); font-size: 0.9rem; display: inline-block; width: 60px;">Note:</span>
                    <span style="color: var(--text-main); font-weight: 500; font-size: 0.95rem;"><?= e($product['note']) ?></span>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION C: PROCESS TRACKER -->
          <div class="card fade-in-up" style="animation-delay: 0.05s;">
            <div class="card-header">
               <span class="card-title"><i class="bi bi-layout-three-columns" style="color:var(--accent);margin-right:6px;"></i> Process Status</span>
            </div>
            <div class="card-body">
              <div style="overflow-x: auto; padding: 10px 0;">
                <div style="display: flex; min-width: 800px; justify-content: space-between; position: relative;">
                  <?php 
                    $latestProc = $history[0]['process_name'] ?? null;
                  ?>
                  <?php foreach ($processesList as $idx => $proc): ?>
                    <?php 
                      $isRecorded = isset($recordedMap[$proc]);
                      $isLatest = ($proc === $latestProc);
                      $iconColor = $isRecorded ? '#10b981' : '#cbd5e1';
                      $textColor = $isRecorded ? 'var(--text-main)' : 'var(--text-muted)';
                      $icon = $isRecorded ? 'bi-check-circle-fill' : 'bi-circle';
                    ?>
                    <div style="text-align: center; flex: 1; position: relative; display: flex; flex-direction: column; align-items: center;">
                      <?php if ($idx < count($processesList) - 1): ?>
                        <div style="position: absolute; top: 14px; left: 50%; width: 100%; height: 2px; background: #e2e8f0; z-index: 1;"></div>
                        <?php if ($isRecorded && isset($recordedMap[$processesList[$idx+1]])): ?>
                          <div style="position: absolute; top: 14px; left: 50%; width: 100%; height: 2px; background: #10b981; z-index: 2;"></div>
                        <?php endif; ?>
                      <?php endif; ?>
                      
                      <div style="position: relative; z-index: 3; background: #fff; display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; padding: 0;">
                        <i class="bi <?= $icon ?>" style="font-size: 1.4rem; color: <?= $iconColor ?>;"></i>
                      </div>
                      <div style="font-size: 0.8rem; font-weight: 600; color: <?= $textColor ?>; margin-top: 8px; line-height: 1.2; width: 100%;">
                        <?= e($proc) ?>
                        <?php if ($isLatest): ?>
                          <div style="font-size: 0.7rem; color: #10b981; margin-top: 2px; text-transform: uppercase;">Latest</div>
                        <?php elseif ($isRecorded): ?>
                          <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; text-transform: uppercase;">Recorded</div>
                        <?php else: ?>
                          <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; text-transform: uppercase;">Not Recorded</div>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION D: RECORD PROCESS -->
          <?php if ($product['status'] !== 'COMPLETED'): ?>
          <div class="card fade-in-up" style="animation-delay: 0.1s;">
            <div class="card-header">
               <span class="card-title"><i class="bi bi-plus-circle" style="color:var(--accent);margin-right:6px;"></i> Record Process</span>
            </div>
            <div class="card-body">
              <form method="POST" action="record.php?id=<?= $id ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="record">
                <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                  <div style="flex: 2; min-width: 200px;">
                    <label class="form-label">Select Process</label>
                    <select name="process" class="form-control" required style="padding: 10px; font-size: 1rem;">
                      <option value="">-- Choose a process --</option>
                      <?php foreach ($processesList as $proc): ?>
                        <option value="<?= e($proc) ?>"><?= e($proc) ?><?= isset($recordedMap[$proc]) ? ' (Already Recorded)' : '' ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div style="flex: 1; min-width: 150px;">
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px; font-size: 1rem; white-space: nowrap;">
                      <i class="bi bi-check2"></i> Record Process
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <?php endif; ?>

        </div>

        <div class="dashboard-sidebar">
          <!-- SECTION E: PROCESS HISTORY -->
          <div class="card fade-in-up" style="animation-delay: 0.15s;">
            <div class="card-header">
               <span class="card-title"><i class="bi bi-clock-history" style="color:var(--accent);margin-right:6px;"></i> Process History</span>
            </div>
            <div class="card-body">
              <?php if (empty($history)): ?>
                <div class="table-empty" style="padding: 30px 10px;">
                  <div class="table-empty-icon"><i class="bi bi-inbox"></i></div>
                  <p style="margin: 0; font-size: 0.95rem;">No history found for this product.</p>
                </div>
              <?php else: ?>
                <div class="history-timeline" style="position: relative; padding-left: 20px; border-left: 2px solid #e2e8f0; margin-top: 10px; margin-bottom: 10px;">
                  <?php foreach ($history as $h): ?>
                    <div class="history-item" style="position: relative; margin-bottom: 24px;">
                      <div style="position: absolute; left: -27px; top: 0; width: 12px; height: 12px; border-radius: 50%; background: var(--accent); border: 2px solid #fff;"></div>
                      <div style="font-weight: 600; color: var(--text-main); font-size: 1.05rem;">
                          <?= e($h['process_name']) ?>
                      </div>
                      <div style="color: var(--text-muted); font-size: 0.9rem; margin-top: 6px;">
                          <div style="margin-bottom: 2px;"><i class="bi bi-person" style="margin-right:4px;"></i> <?= e($h['full_name']) ?></div>
                          <div><i class="bi bi-calendar3" style="margin-right:4px;"></i> <?= e(date('d M Y', strtotime($h['recorded_at']))) ?></div>
                          <div><i class="bi bi-clock" style="margin-right:4px;"></i> <?= e(date('h:i A', strtotime($h['recorded_at']))) ?></div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
