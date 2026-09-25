<?php
/**
 * ProShell ERP – Scan QR / Record Production
 * Accessible to Admin and Production roles.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ...WORKER_ROLES]);

$pageTitle   = 'Scan QR / Record Production';
$currentPage = 'scan';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));
$userId   = sessionGet('user_id');

$db = getDB();

$error = '';
$success = '';
$roll = null;

// Handle form submission for recording production
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_production') {
    $rollId = $_POST['roll_id'] ?? null;
    $productionType = $_POST['production_type'] ?? '';
    $process = $_POST['process'] ?? '';
    $machine = $_POST['machine'] ?? '';
    $rollNumber = $_POST['roll_number'] ?? '';
    
    if (!$rollId || !$productionType || !$process) {
        $error = 'Missing required fields.';
    } else {
        $stmt = $db->prepare("
            INSERT INTO production_records (roll_id, production_type, process, worker_id, machine, started_at) 
            VALUES (:roll_id, :prod_type, :process, :worker_id, :machine, NOW())
        ");
        try {
            $stmt->execute([
                'roll_id' => $rollId,
                'prod_type' => $productionType,
                'process' => $process,
                'worker_id' => $userId,
                'machine' => $machine ?: null
            ]);
            $success = "Production recorded successfully for Roll $rollNumber ($process).";
        } catch (Exception $e) {
            $error = 'Failed to record production: ' . $e->getMessage();
        }
    }
}

// Handle roll lookup
$searchRollNumber = $_GET['roll_number'] ?? ($_POST['roll_number'] ?? '');
if ($searchRollNumber !== '' && !$success) {
    $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE roll_number = :rn LIMIT 1");
    $stmt->execute(['rn' => $searchRollNumber]);
    $roll = $stmt->fetch();
    if (!$roll) {
        $error = 'Roll not found. Please check the roll number and try again.';
    }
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
          <div class="page-title">Record Production</div>
          <div class="page-subtitle">Scan QR or enter Roll Number to record activity</div>
        </div>
      </div>
      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge"><?= getRoleLabel(sessionGet('role')) ?></span>
        </div>
      </div>
    </header>

    <main class="page-content" id="main-content">
      
      <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom:24px;">
        <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
        <div>
          <strong>Success!</strong> &nbsp;·&nbsp; <?= e($success) ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($error): ?>
      <div class="alert alert-error" style="margin-bottom:24px;">
        <span class="alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
        <div>
          <strong>Error</strong> &nbsp;·&nbsp; <?= e($error) ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="grid-2" style="gap:24px;">
          <!-- Left: Scan / Search -->
          <div>
              <div class="card fade-in-up">
                <div class="card-header">
                  <span class="card-title">
                    <i class="bi bi-upc-scan" style="margin-right:6px;color:#3b82f6;"></i>
                    Scan QR or Enter Roll Number
                  </span>
                </div>
                <div class="card-body">
                    <form method="GET" action="scan.php" style="display:flex; flex-direction:column; gap:16px;">
                        <div>
                            <label class="form-label" style="font-weight:600;">Roll Number</label>
                            <input type="text" name="roll_number" class="form-input" style="font-size: 1.25rem; padding: 12px; font-family: monospace; text-transform: uppercase;" placeholder="e.g. ROLL-000001" autofocus required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="padding: 12px; font-size: 1.1rem; width: 100%;">
                            <i class="bi bi-search"></i> Find Roll
                        </button>
                    </form>
                    
                    <div style="margin-top:24px; text-align:center; padding: 24px; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 8px;">
                        <i class="bi bi-camera" style="font-size: 48px; color: #94a3b8; margin-bottom: 12px; display: block;"></i>
                        <p style="color: #64748b; font-size: 0.875rem; margin-bottom: 0;">Clicking a camera input to scan QR codes will be supported here.</p>
                        <p style="color: #64748b; font-size: 0.875rem;">(Use your device's built-in scanner to populate the field above)</p>
                    </div>
                </div>
              </div>
          </div>

          <!-- Right: Roll Details & Record Form -->
          <div>
              <?php if ($roll): ?>
              <div class="card fade-in-up">
                <div class="card-header" style="background:#f0fdf4; border-bottom:1px solid #bbf7d0;">
                  <span class="card-title" style="color:#15803d;">
                    <i class="bi bi-check-circle-fill" style="margin-right:6px;"></i>
                    Roll Found: <?= e($roll['roll_number']) ?>
                  </span>
                </div>
                <div class="card-body">
                    <div style="background: #f8fafc; padding: 16px; border-radius: 8px; margin-bottom: 24px;">
                        <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">Roll Information</div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.875rem;">
                            <div><strong style="color: #475569;">GSM:</strong> <?= e($roll['gsm']) ?></div>
                            <div><strong style="color: #475569;">Deckle:</strong> <?= e($roll['deckle_size']) ?></div>
                            <div><strong style="color: #475569;">BF:</strong> <?= e($roll['bf']) ?></div>
                            <div><strong style="color: #475569;">Weight:</strong> <?= e($roll['weight']) ?> kg</div>
                            <div><strong style="color: #475569;">Color:</strong> <?= e($roll['color']) ?></div>
                        </div>
                        <?php if (!empty($roll['paper_details'])): ?>
                            <div style="margin-top:8px; font-size:0.875rem;">
                                <strong style="color: #475569;">Details:</strong> <?= e($roll['paper_details']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="scan.php">
                        <input type="hidden" name="action" value="record_production">
                        <input type="hidden" name="roll_id" value="<?= $roll['id'] ?>">
                        <input type="hidden" name="roll_number" value="<?= e($roll['roll_number']) ?>">
                        
                        <div style="margin-bottom: 16px;">
                            <label class="form-label" style="font-weight:600;">Production Type <span style="color:red">*</span></label>
                            <select name="production_type" class="form-input" required style="padding: 10px; font-size: 1rem;">
                                <option value="" disabled selected>Select Production Type...</option>
                                <option value="Universal Box">Universal Box</option>
                                <option value="Custom Box">Custom Box</option>
                            </select>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label class="form-label" style="font-weight:600;">Process <span style="color:red">*</span></label>
                            <select name="process" class="form-input" required style="padding: 10px; font-size: 1rem;">
                                <option value="" disabled selected>Select Process...</option>
                                <?php
                                $processes = [
                                    'Paper Cutting', 'Corrugation', 'Pasting', 'Creasing', 'Slotting', 'Punching', 'Printing', 'Pin / Glue', 'Bundling'
                                ];
                                foreach ($processes as $p) {
                                    echo '<option value="' . e($p) . '">' . e($p) . '</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div style="margin-bottom: 24px;">
                            <label class="form-label" style="font-weight:600;">Machine (Optional)</label>
                            <input type="text" name="machine" class="form-input" style="padding: 10px; font-size: 1rem;" placeholder="e.g. Corrugator 1">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-size: 1.1rem; font-weight: 600; background: #22c55e; border-color: #22c55e;">
                            <i class="bi bi-save"></i> Record Production Activity
                        </button>
                    </form>
                </div>
              </div>
              <?php else: ?>
              <div class="card fade-in-up" style="height: 100%; display:flex; align-items:center; justify-content:center; background: #f8fafc; border: 2px dashed #e2e8f0; box-shadow: none;">
                  <div style="text-align:center; padding: 40px; color: #94a3b8;">
                      <i class="bi bi-clipboard2-data" style="font-size:48px; margin-bottom:16px; display:block; color:#cbd5e1;"></i>
                      <p style="margin:0;">Scan a roll to begin recording production.</p>
                  </div>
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

<?php include __DIR__ . '/../layout/footer.php'; ?>
