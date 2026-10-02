<?php
/**
 * ProShell ERP – Stock / Consumption
 *
 * Module for tracking paper roll consumption.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Stock / Consumption';
$currentPage = 'stock';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$db = getDB();
$error = '';
$success = '';
$roll = null;

// Helper to fetch roll by number
function getRollByNumber($db, $rollNumber) {
    $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE system_roll_number = ?");
    $stmt->execute([$rollNumber]);
    return $stmt->fetch();
}

// 1. Handle POST submission (Consumption Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $rollNumber = trim($_POST['system_roll_number'] ?? '');
    $newRemaining = trim($_POST['new_remaining_weight'] ?? '');
    $coreWeight = trim($_POST['core_weight'] ?? '');

    if ($rollNumber === '') {
        $error = 'Roll Number is missing.';
    } elseif ($newRemaining === '' || !is_numeric($newRemaining) || (float)$newRemaining < 0) {
        $error = 'Please enter a valid remaining weight (0 or more).';
    } else {
        $newRemaining = (float)$newRemaining;
        
        try {
            $db->beginTransaction();
            
            // Re-fetch roll FOR UPDATE to prevent race conditions
            $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE system_roll_number = ? FOR UPDATE");
            $stmt->execute([$rollNumber]);
            $lockedRoll = $stmt->fetch();
            
            if (!$lockedRoll) {
                $error = 'Roll not found.';
                $db->rollBack();
            } elseif ($lockedRoll['stock_status'] === 'FULLY CONSUMED') {
                $error = 'This roll is already fully consumed.';
                $db->rollBack();
            } else {
                $currentRemaining = (float)$lockedRoll['current_remaining_weight'];
                $grossWeight = (float)$lockedRoll['gross_weight'];
                
                if ($newRemaining > $currentRemaining) {
                    $error = "Remaining weight cannot be greater than current remaining weight ($currentRemaining kg).";
                    $db->rollBack();
                } elseif ($newRemaining == $currentRemaining) {
                    $error = 'No consumption occurred (new weight is the same as current weight).';
                    $db->rollBack();
                } else {
                    $isFullConsumption = ($newRemaining == 0);
                    $calculatedChange = $currentRemaining - $newRemaining;
                    $actualPaperWeight = null;
                    $finalCoreWeight = null;
                    $newStatus = 'PARTIALLY USED';
                    
                    if ($isFullConsumption) {
                        if ($coreWeight === '' || !is_numeric($coreWeight) || (float)$coreWeight <= 0) {
                            $error = 'Core weight is required for full consumption and must be greater than 0.';
                            $db->rollBack();
                        } else {
                            $finalCoreWeight = (float)$coreWeight;
                            if ($finalCoreWeight >= $grossWeight) {
                                $error = "Core weight ($finalCoreWeight kg) must be less than original gross weight ($grossWeight kg).";
                                $db->rollBack();
                            } else {
                                $actualPaperWeight = $grossWeight - $finalCoreWeight;
                                $newStatus = 'FULLY CONSUMED';
                            }
                        }
                    }
                    
                    if (!$error) {
                        // Update Roll
                        $updateSql = "UPDATE paper_rolls SET current_remaining_weight = ?, stock_status = ?";
                        $params = [$newRemaining, $newStatus];
                        
                        if ($isFullConsumption) {
                            $updateSql .= ", core_weight = ?, actual_paper_weight = ?, consumed_at = NOW()";
                            $params[] = $finalCoreWeight;
                            $params[] = $actualPaperWeight;
                        }
                        $updateSql .= " WHERE id = ?";
                        $params[] = $lockedRoll['id'];
                        
                        $stmt = $db->prepare($updateSql);
                        $stmt->execute($params);
                        
                        // Insert Transaction
                        $transType = $isFullConsumption ? 'FINAL_CONSUMPTION' : 'PARTIAL_CONSUMPTION';
                        $stmtTrans = $db->prepare("
                            INSERT INTO stock_transactions 
                            (paper_roll_id, previous_remaining_weight, remaining_weight_after, calculated_weight_change, transaction_type, core_weight, recorded_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmtTrans->execute([
                            $lockedRoll['id'],
                            $currentRemaining,
                            $newRemaining,
                            $calculatedChange,
                            $transType,
                            $finalCoreWeight,
                            sessionGet('user_id')
                        ]);
                        
                        $db->commit();
                        $success = "Stock updated successfully for Roll $rollNumber. Consumed $calculatedChange kg.";
                        
                        // Reload roll data
                        $roll = getRollByNumber($db, $rollNumber);
                    }
                }
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Database error during stock update.';
            error_log($e->getMessage());
        }
    }
}

// 2. Load Roll if requested via GET
if (!$roll && isset($_GET['roll'])) {
    $rollNumber = trim($_GET['roll']);
    if ($rollNumber !== '') {
        $roll = getRollByNumber($db, $rollNumber);
        if (!$roll) {
            $error = "Roll '$rollNumber' not found.";
        }
    }
}

// Ensure $roll is available if POST was successful or failed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['system_roll_number']) && !$roll) {
    $roll = getRollByNumber($db, trim($_POST['system_roll_number']));
}

?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<!-- HTML5 QR Code Scanner Library -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<div class="app-shell">
  <?php include __DIR__ . '/../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Stock / Consumption</div>
          <div class="page-subtitle">Scan or enter a roll number to record consumption</div>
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
      
      <!-- Module Navigation -->
      <div class="page-actions" style="margin-bottom: 24px; display: flex; gap: 12px;">
        <a href="index.php" class="btn btn-outline">
          <i class="bi bi-list"></i> Current Stock
        </a>
        <a href="consumed.php" class="btn btn-outline">
          <i class="bi bi-trash3"></i> Fully Consumed
        </a>
        <a href="consume.php" class="btn btn-primary">
          <i class="bi bi-upc-scan"></i> Consume Stock
        </a>
      </div>
      
      <?php if ($error): ?>
      <div class="alert alert-error">
        <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
        <div><?= e($error) ?></div>
      </div>
      <?php endif; ?>
      
      <?php if ($success): ?>
      <div class="alert alert-success">
        <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
        <div><?= e($success) ?></div>
      </div>
      <?php endif; ?>

      <div class="grid-2">
        
        <!-- Left: Scanner / Search -->
        <div class="card fade-in-up">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-upc-scan" style="color:var(--accent);margin-right:6px;"></i>
              Scan or Search Roll
            </span>
          </div>
          <div class="card-body">
            
            <div id="qr-reader" style="width: 100%; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 20px; overflow: hidden; display: none;"></div>
            
            <div style="text-align: center; margin-bottom: 20px;">
              <button class="btn btn-outline" id="start-scanner-btn">
                <i class="bi bi-camera"></i> Start Camera Scanner
              </button>
            </div>
            
            <div style="text-align: center; margin: 15px 0; color: #64748b; font-weight: 500; font-size: 14px;">
              &mdash; OR ENTER MANUALLY &mdash;
            </div>

            <form method="GET" action="" id="search-form">
              <div class="input-group">
                <span class="input-icon"><i class="bi bi-search"></i></span>
                <input type="text" name="roll" class="form-control" placeholder="e.g. 29-09-26-001" required value="<?= e($_GET['roll'] ?? '') ?>" id="manual-roll-input">
              </div>
              <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 15px;">
                Find Roll
              </button>
            </form>
          </div>
        </div>

        <!-- Right: Roll Info & Consumption Form -->
        <?php if ($roll): ?>
        <div class="card fade-in-up fade-in-up-delay-1">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-info-circle" style="color:var(--accent);margin-right:6px;"></i>
              Roll Information
            </span>
            <?php
              $badgeClass = 'badge-blue';
              if ($roll['stock_status'] === 'PARTIALLY USED') $badgeClass = 'badge-amber';
              if ($roll['stock_status'] === 'FULLY CONSUMED') $badgeClass = 'badge-red';
            ?>
            <span class="badge <?= $badgeClass ?>"><?= e($roll['stock_status']) ?></span>
          </div>
          
          <div class="card-body">
            <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 6px; padding: 15px; margin-bottom: 20px;">
              <h3 style="margin-top: 0; margin-bottom: 15px; color: var(--text-main); font-size: 1.1rem;">
                ROLL: <?= e($roll['system_roll_number']) ?>
              </h3>
              
              <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.9rem;">
                <div><span class="text-muted">Supplier:</span> <br><strong><?= e($roll['supplier_name']) ?></strong></div>
                <div><span class="text-muted">Invoice Date:</span> <br><strong><?= e($roll['invoice_date']) ?></strong></div>
                <div><span class="text-muted">GSM:</span> <br><strong><?= e($roll['gsm']) ?></strong></div>
                <div><span class="text-muted">BF:</span> <br><strong><?= e($roll['bf']) ?></strong></div>
                <div><span class="text-muted">Deckle:</span> <br><strong><?= e($roll['deckle_size']) ?></strong></div>
                <div><span class="text-muted">Reel No:</span> <br><strong><?= e($roll['supplier_reel_number']) ?></strong></div>
                
                <div style="grid-column: 1 / -1; margin-top: 10px; padding-top: 10px; border-top: 1px solid #cbd5e1;"></div>
                
                <div>
                  <span class="text-muted">Original Gross:</span> <br>
                  <strong style="font-size: 1.1rem; color: var(--text-muted);"><?= e((float)$roll['gross_weight']) ?> kg</strong>
                </div>
                <div>
                  <span class="text-muted">Current Remaining:</span> <br>
                  <strong style="font-size: 1.2rem; color: var(--text-main);" id="ui-current-remaining"><?= e((float)$roll['current_remaining_weight']) ?></strong> <strong>kg</strong>
                </div>
              </div>
            </div>

            <?php if ($roll['stock_status'] !== 'FULLY CONSUMED'): ?>
            <form method="POST" action="" id="consumption-form">
              <?= csrfField() ?>
              <input type="hidden" name="system_roll_number" value="<?= e($roll['system_roll_number']) ?>">
              <input type="hidden" id="sys-gross-weight" value="<?= e($roll['gross_weight']) ?>">
              
              <div class="form-group">
                <label class="form-label" for="new_remaining_weight" style="font-size: 1.05rem;">
                  Remaining Weight After Consumption <span class="required-star">*</span>
                </label>
                <div class="input-group">
                  <input type="number" id="new_remaining_weight" name="new_remaining_weight"
                         class="form-control" style="font-size: 1.2rem; font-weight: 600;"
                         placeholder="e.g. 50" min="0" max="<?= e((float)$roll['current_remaining_weight']) ?>" step="0.01" required>
                  <span class="input-icon" style="background:#f1f5f9; border-left: 1px solid #cbd5e1;">kg</span>
                </div>
                <div class="text-muted text-sm" style="margin-top: 6px;">Enter the exact weight currently remaining on the physical roll.</div>
              </div>

              <!-- Preview Calculation -->
              <div id="calc-preview" style="display: none; background: #eff6ff; border: 1px dashed #93c5fd; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                  <span style="color: #3b82f6; font-size: 0.9rem;">Current Remaining:</span>
                  <strong style="color: #1e3a8a;"><?= e((float)$roll['current_remaining_weight']) ?> kg</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                  <span style="color: #3b82f6; font-size: 0.9rem;">New Remaining:</span>
                  <strong style="color: #1e3a8a;" id="ui-new-remaining">-- kg</strong>
                </div>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid #bfdbfe; margin-top: 6px; padding-top: 6px;">
                  <span style="color: #1d4ed8; font-weight: 600;">Calculated Consumption:</span>
                  <strong style="color: #1d4ed8; font-size: 1.1rem;" id="ui-calculated-consumption">-- kg</strong>
                </div>
              </div>

              <!-- Core Weight (Full Consumption) -->
              <div id="core-weight-section" style="display: none; background: #fff1f2; border: 1px solid #fecdd3; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                <h4 style="color: #be123c; margin-top: 0; margin-bottom: 10px; font-size: 1rem;">
                  <i class="bi bi-exclamation-triangle"></i> Roll will be fully consumed
                </h4>
                
                <div class="form-group mb-0">
                  <label class="form-label" for="core_weight" style="color: #9f1239;">
                    Core Weight <span class="required-star">*</span>
                  </label>
                  <div class="input-group">
                    <input type="number" id="core_weight" name="core_weight"
                           class="form-control" style="border-color: #fda4af;"
                           placeholder="e.g. 5" min="0.01" step="0.01">
                    <span class="input-icon" style="background:#ffe4e6; border-left: 1px solid #fda4af; color: #9f1239;">kg</span>
                  </div>
                </div>
                
                <div id="actual-paper-preview" style="display: none; margin-top: 10px; padding-top: 10px; border-top: 1px solid #fecdd3; display: flex; justify-content: space-between;">
                  <span style="color: #9f1239; font-weight: 600;">Actual Paper Weight:</span>
                  <strong style="color: #881337; font-size: 1.05rem;" id="ui-actual-paper">-- kg</strong>
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;" id="update-stock-btn">
                <i class="bi bi-save"></i> <span id="update-btn-text">Update Stock</span>
              </button>
            </form>
            <?php else: ?>
              <!-- Already fully consumed -->
              <div class="alert alert-info" style="margin-bottom: 0;">
                This roll is fully consumed. No further stock updates can be made.
              </div>
              <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e2e8f0; display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div><span class="text-muted">Core Weight:</span> <br><strong><?= e((float)$roll['core_weight']) ?> kg</strong></div>
                <div><span class="text-muted">Actual Paper Weight:</span> <br><strong><?= e((float)$roll['actual_paper_weight']) ?> kg</strong></div>
                <div><span class="text-muted">Consumed On:</span> <br><strong><?= e(date('d-m-Y H:i', strtotime($roll['consumed_at']))) ?></strong></div>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>

    </main>

    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  
  // ── SCANNER LOGIC ──
  const scannerBtn = document.getElementById('start-scanner-btn');
  const qrReader = document.getElementById('qr-reader');
  let html5QrcodeScanner = null;

  if (scannerBtn) {
    scannerBtn.addEventListener('click', function() {
      if (qrReader.style.display === 'none') {
        qrReader.style.display = 'block';
        scannerBtn.innerHTML = '<i class="bi bi-x-circle"></i> Stop Scanner';
        scannerBtn.classList.remove('btn-outline');
        scannerBtn.classList.add('btn-secondary');
        
        html5QrcodeScanner = new Html5QrcodeScanner("qr-reader", { fps: 10, qrbox: 250 });
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
      } else {
        stopScanner();
      }
    });
  }

  function stopScanner() {
    if (html5QrcodeScanner) {
      html5QrcodeScanner.clear();
      html5QrcodeScanner = null;
    }
    qrReader.style.display = 'none';
    scannerBtn.innerHTML = '<i class="bi bi-camera"></i> Start Camera Scanner';
    scannerBtn.classList.remove('btn-secondary');
    scannerBtn.classList.add('btn-outline');
  }

  function onScanSuccess(decodedText, decodedResult) {
    // decodedText should be the System Roll Number
    stopScanner();
    document.getElementById('manual-roll-input').value = decodedText;
    document.getElementById('search-form').submit();
  }

  function onScanFailure(error) {
    // handle failure quietly
  }

  // ── CONSUMPTION LOGIC ──
  const remainInput = document.getElementById('new_remaining_weight');
  if (remainInput) {
    const calcPreview = document.getElementById('calc-preview');
    const uiNewRemain = document.getElementById('ui-new-remaining');
    const uiCalcConsump = document.getElementById('ui-calculated-consumption');
    const coreSection = document.getElementById('core-weight-section');
    const coreInput = document.getElementById('core_weight');
    const uiActualPaper = document.getElementById('ui-actual-paper');
    const actualPreview = document.getElementById('actual-paper-preview');
    const updateBtnText = document.getElementById('update-btn-text');
    
    const currentRemain = parseFloat(document.getElementById('ui-current-remaining').innerText);
    const grossWeight = parseFloat(document.getElementById('sys-gross-weight').value);

    remainInput.addEventListener('input', function() {
      const val = parseFloat(this.value);
      if (isNaN(val)) {
        calcPreview.style.display = 'none';
        coreSection.style.display = 'none';
        coreInput.removeAttribute('required');
        updateBtnText.textContent = 'Update Stock';
        return;
      }
      
      calcPreview.style.display = 'block';
      uiNewRemain.textContent = val + ' kg';
      
      const consumed = currentRemain - val;
      uiCalcConsump.textContent = consumed.toFixed(2) + ' kg';

      if (val === 0) {
        coreSection.style.display = 'block';
        coreInput.setAttribute('required', 'required');
        updateBtnText.textContent = 'Complete Consumption';
        calcActualPaper();
      } else {
        coreSection.style.display = 'none';
        coreInput.removeAttribute('required');
        coreInput.value = '';
        updateBtnText.textContent = 'Update Stock';
      }
    });

    coreInput.addEventListener('input', calcActualPaper);

    function calcActualPaper() {
      const core = parseFloat(coreInput.value);
      if (isNaN(core) || core <= 0) {
        uiActualPaper.textContent = '-- kg';
        actualPreview.style.display = 'none';
      } else {
        actualPreview.style.display = 'flex';
        const actual = grossWeight - core;
        uiActualPaper.textContent = actual.toFixed(2) + ' kg';
      }
    }
  }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
