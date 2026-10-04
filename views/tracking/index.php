<?php
/**
 * ProShell ERP – Process Tracking
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Process Tracking';
$currentPage = 'tracking';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$db = getDB();
$error = '';

// Handle manual entry search
if (isset($_GET['product_number']) && trim($_GET['product_number']) !== '') {
    $productNumber = trim($_GET['product_number']);
    $stmt = $db->prepare("SELECT id FROM products WHERE product_number = ?");
    $stmt->execute([$productNumber]);
    $pid = $stmt->fetchColumn();
    if ($pid) {
        header("Location: record.php?id=" . urlencode($pid));
        exit;
    } else {
        $error = "Product not found.";
    }
}

// ── GET PRODUCTS & THEIR PROCESSES FOR ADMIN / TRACKER ──────────────────────
$processesList = [
    'Paper Cutting', 'Corrugation', 'Pasting', 'Creasing', 'Slotting', 
    'Punching', 'Printing', 'Pin / Glue', 'Bundling'
];

// Fetch recent products with their latest process info
$sql = "SELECT p.*,
        (SELECT process_name FROM product_process_records WHERE product_id = p.id ORDER BY recorded_at DESC LIMIT 1) as latest_process,
        (SELECT u.full_name FROM product_process_records r JOIN users u ON r.worker_id = u.id WHERE r.product_id = p.id ORDER BY r.recorded_at DESC LIMIT 1) as latest_worker,
        (SELECT recorded_at FROM product_process_records WHERE product_id = p.id ORDER BY recorded_at DESC LIMIT 1) as last_activity
        FROM products p
        WHERE p.status = 'ACTIVE'
        ORDER BY p.id DESC
        LIMIT 50";
$recentProducts = $db->query($sql)->fetchAll();

// Prepare a map of product_id => process_name => true
// to build the horizontal tracker efficiently.
$prodIds = array_column($recentProducts, 'id');
$processMap = [];
if (!empty($prodIds)) {
    $in = str_repeat('?,', count($prodIds) - 1) . '?';
    $stmt = $db->prepare("SELECT product_id, process_name FROM product_process_records WHERE product_id IN ($in)");
    $stmt->execute($prodIds);
    $allRecs = $stmt->fetchAll();
    foreach ($allRecs as $rec) {
        $processMap[$rec['product_id']][$rec['process_name']] = true;
    }
}
?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>

<div class="app-shell">
  <?php include __DIR__ . '/../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Process Tracking</div>
          <div class="page-subtitle">Track product production processes</div>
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
      
      <!-- Scan / Identify Product -->
      <div class="card" style="margin-bottom: 24px; max-width: 600px; margin-left: auto; margin-right: auto;">
        <div class="card-header">
           <span class="card-title"><i class="bi bi-upc-scan" style="color:var(--accent);margin-right:6px;"></i> Identify Product</span>
        </div>
        <div class="card-body">
          <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom: 20px;">
              <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
            </div>
          <?php endif; ?>

          <form method="GET" action="index.php">
            <p class="text-muted" style="margin-top:0; margin-bottom: 20px; font-size: 0.95rem;">Scan a Product QR or enter the Product Number manually.</p>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: stretch;">
              <button type="button" id="start-scanner-btn" class="btn btn-outline" style="padding: 12px 20px; white-space: nowrap; flex: 1; justify-content: center;">
                <i class="bi bi-qr-code-scan"></i> Scan Product QR
              </button>
              
              <div style="display: flex; flex: 2; min-width: 280px; position: relative;">
                <div class="input-group" style="width: 100%; margin: 0;">
                  <span class="input-icon"><i class="bi bi-box-seam"></i></span>
                  <input type="text" name="product_number" class="form-control" placeholder="e.g. PROD-000001" autofocus required style="border-top-right-radius:0; border-bottom-right-radius:0; height: 100%;">
                </div>
                <button type="submit" class="btn btn-primary" style="border-top-left-radius:0; border-bottom-left-radius:0; white-space: nowrap;">
                  Find Product
                </button>
              </div>
            </div>
          </form>

          <div id="scanner-error" class="alert alert-error" style="display: none; margin-top: 15px; font-size: 0.9rem;"></div>
          <div id="qr-reader" style="display: none; width: 100%; max-width: 500px; margin: 20px auto 0 auto; border: 2px solid var(--border-color); border-radius: 8px; overflow: hidden; background: #000;"></div>
        </div>
      </div>

      <!-- Horizontal Production Tracking View (Visible for all, or mainly Admin) -->
      <div class="card fade-in-up">
        <div class="card-header">
           <span class="card-title"><i class="bi bi-layout-three-columns" style="color:var(--accent);margin-right:6px;"></i> Active Production</span>
        </div>
        <div class="card-body">
            
          <?php if (empty($recentProducts)): ?>
            <div class="table-empty">
              <div class="table-empty-icon"><i class="bi bi-inbox"></i></div>
              <p>No products registered yet.</p>
            </div>
          <?php else: ?>
            <div class="production-tracker-list">
              <?php foreach ($recentProducts as $p): ?>
                <?php
                   $myProcs = $processMap[$p['id']] ?? [];
                   $latestP = $p['latest_process'];
                ?>
                <div class="tracker-item" style="border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 16px; overflow: hidden; background: var(--bg-surface);">
                  <!-- Header: Product Info -->
                  <div class="tracker-header" style="background: rgba(0,0,0,0.02); padding: 12px 16px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div>
                      <a href="record.php?id=<?= $p['id'] ?>" style="text-decoration: none;">
                        <strong style="color: var(--text-main); font-size: 1.25rem; display: block; margin-bottom: 4px;"><?= e($p['product_name']) ?></strong>
                      </a>
                      <span style="font-weight: 600; color: var(--accent);"><?= e($p['product_number']) ?></span>
                      <span class="text-muted" style="margin: 0 6px;">&bull;</span>
                      <span style="color: var(--text-muted); font-size: 0.9rem;"><?= e($p['product_type']) ?></span>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">
                      <?php if ($p['latest_process']): ?>
                        <span style="color: var(--text-main); font-weight: 600;"><?= e($p['latest_process']) ?></span> 
                        by <?= e($p['latest_worker']) ?> on <?= e(date('d M y H:i', strtotime($p['last_activity']))) ?>
                      <?php else: ?>
                        Not started
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Horizontal Process Tracker -->
                  <div class="tracker-process-row" style="padding: 16px; overflow-x: auto; white-space: nowrap;">
                    <div style="display: inline-flex; width: 100%; min-width: 800px; justify-content: space-between;">
                      <?php foreach ($processesList as $idx => $proc): ?>
                        <?php 
                          $isRecorded = isset($myProcs[$proc]);
                          $isLatest = ($proc === $latestP);
                          $iconColor = $isRecorded ? '#10b981' : '#cbd5e1';
                          $textColor = $isRecorded ? 'var(--text-main)' : 'var(--text-muted)';
                          $icon = $isRecorded ? 'bi-check-circle-fill' : 'bi-circle';
                          if ($isLatest) $icon = 'bi-check-circle-fill shadow-glow';
                        ?>
                        <div style="text-align: center; flex: 1; position: relative; display: flex; flex-direction: column; align-items: center;">
                          <!-- Connecting line -->
                          <?php if ($idx < count($processesList) - 1): ?>
                            <div style="position: absolute; top: 12px; left: 50%; width: 100%; height: 2px; background: #e2e8f0; z-index: 1;"></div>
                            <?php if ($isRecorded && isset($myProcs[$processesList[$idx+1]])): ?>
                              <div style="position: absolute; top: 12px; left: 50%; width: 100%; height: 2px; background: #10b981; z-index: 2;"></div>
                            <?php endif; ?>
                          <?php endif; ?>
                          
                          <!-- Node -->
                          <div style="position: relative; z-index: 3; background: var(--bg-surface); display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; padding: 0;">
                            <i class="bi <?= $icon ?>" style="font-size: 1.25rem; color: <?= $iconColor ?>; <?= $isLatest ? 'box-shadow: 0 0 8px rgba(16,185,129,0.4); border-radius: 50%;' : '' ?>"></i>
                          </div>
                          <div style="font-size: 0.75rem; font-weight: 600; color: <?= $textColor ?>; margin-top: 6px; white-space: normal; line-height: 1.2; width: 100%;">
                            <?= e($proc) ?>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

        </div>
      </div>

    </main>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const scannerBtn = document.getElementById('start-scanner-btn');
  const qrReader = document.getElementById('qr-reader');
  const errorBox = document.getElementById('scanner-error');
  let html5QrcodeScanner = null;

  if (scannerBtn) {
    scannerBtn.addEventListener('click', function() {
      if (qrReader.style.display === 'none') {
        qrReader.style.display = 'block';
        errorBox.style.display = 'none';
        scannerBtn.innerHTML = '<i class="bi bi-x-circle"></i> Stop Scanner';
        scannerBtn.classList.remove('btn-outline');
        scannerBtn.classList.add('btn-secondary');
        
        // Use Html5QrcodeScanner for robust built-in UI and camera handling
        html5QrcodeScanner = new Html5QrcodeScanner("qr-reader", { 
            fps: 10, 
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0,
            rememberLastUsedCamera: true
        });
        
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
      } else {
        stopScanner();
      }
    });
  }

  function stopScanner() {
    if (html5QrcodeScanner) {
      html5QrcodeScanner.clear().catch(err => console.error("Failed to clear scanner", err));
      html5QrcodeScanner = null;
    }
    qrReader.style.display = 'none';
    scannerBtn.innerHTML = '<i class="bi bi-qr-code-scan"></i> Scan Product QR';
    scannerBtn.classList.remove('btn-secondary');
    scannerBtn.classList.add('btn-outline');
  }

  function onScanSuccess(decodedText, decodedResult) {
    stopScanner();
    // Pre-fill the form and submit automatically
    document.querySelector('input[name="product_number"]').value = decodedText;
    document.querySelector('form[action="index.php"]').submit();
  }

  function onScanFailure(error) {
    // Only log internally, don't spam UI for constant scan frame failures
    // console.warn(error);
  }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
