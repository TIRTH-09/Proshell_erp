<?php
/**
 * ProShell ERP – QR Label Generator
 * Accessible to Admin and Production roles.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ...WORKER_ROLES]);

$pageTitle   = 'QR Label Generator';
$currentPage = 'qr';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));

$db = getDB();
$search = $_GET['search'] ?? '';
$rollId = $_GET['roll_id'] ?? null;
$selectedRoll = null;

if ($rollId) {
    $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id = :id");
    $stmt->execute(['id' => $rollId]);
    $selectedRoll = $stmt->fetch();
}

$rolls = [];
if (!$selectedRoll) {
    if ($search !== '') {
        $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE roll_number LIKE :search OR paper_details LIKE :search ORDER BY id DESC LIMIT 50");
        $stmt->execute(['search' => '%' . $search . '%']);
        $rolls = $stmt->fetchAll();
    } else {
        $stmt = $db->query("SELECT * FROM paper_rolls ORDER BY id DESC LIMIT 10");
        $rolls = $stmt->fetchAll();
    }
}
?>
<?php include __DIR__ . '/../../layout/header.php'; ?>

<style>
/* Print Styles */
@media print {
    body * {
        visibility: hidden;
    }
    #print-area, #print-area * {
        visibility: visible;
    }
    #print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    @page {
        margin: 0;
        size: auto;
    }
}
</style>

<!-- We load the qrcode.min.js library for QR generation -->
<script src="<?= BASE_URL ?>/public/assets/js/qrcode.min.js"></script>

<div class="app-shell">
  <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header no-print" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">QR Label Generator</div>
          <div class="page-subtitle">Generate labels for existing paper rolls</div>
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

    <main class="page-content no-print" id="main-content">
      
      <?php if ($selectedRoll): ?>
        <div class="card fade-in-up" style="max-width: 600px; margin: 0 auto;">
          <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <span class="card-title">
              <i class="bi bi-qr-code" style="margin-right:6px;color:#a855f7;"></i>
              QR Label Preview
            </span>
            <a href="index.php" class="btn btn-secondary" style="padding: 6px 12px; font-size:0.75rem;"><i class="bi bi-arrow-left"></i> Back to list</a>
          </div>
          <div class="card-body" style="text-align:center;">
            
            <div id="print-area" style="padding: 24px; border: 2px dashed #cbd5e1; display:inline-block; margin-bottom: 24px; background: #fff;">
                <div style="font-size: 1.25rem; font-weight: 800; color: #000; margin-bottom: 12px; font-family: monospace;">QR CODE</div>
                <div id="qrcode-container" style="display:flex; justify-content:center; margin-bottom: 12px;"></div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #000; font-family: monospace; letter-spacing: 2px;"><?= e($selectedRoll['roll_number']) ?></div>
            </div>

            <div style="margin-bottom: 24px; text-align:left; background: #f8fafc; padding: 16px; border-radius: 8px;">
                <div style="font-size: 0.875rem; font-weight: 600; color: #475569; margin-bottom: 8px;">Roll Information</div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.875rem;">
                    <div><strong style="color: #64748b;">Details:</strong> <?= e($selectedRoll['paper_details']) ?></div>
                    <div><strong style="color: #64748b;">Deckle:</strong> <?= e($selectedRoll['deckle_size']) ?></div>
                    <div><strong style="color: #64748b;">GSM:</strong> <?= e($selectedRoll['gsm']) ?></div>
                    <div><strong style="color: #64748b;">BF:</strong> <?= e($selectedRoll['bf']) ?></div>
                    <div><strong style="color: #64748b;">Weight:</strong> <?= e($selectedRoll['weight']) ?> kg</div>
                    <div><strong style="color: #64748b;">Color:</strong> <?= e($selectedRoll['color']) ?></div>
                </div>
            </div>

            <button onclick="window.print()" class="btn btn-primary" style="padding: 12px 24px; font-size: 1rem;">
                <i class="bi bi-printer"></i> Print Label
            </button>
            
          </div>
        </div>

        <script>
            // Generate QR code using the roll number
            var qrText = "<?= htmlspecialchars($selectedRoll['roll_number'], ENT_QUOTES, 'UTF-8') ?>";
            new QRCode(document.getElementById("qrcode-container"), {
                text: qrText,
                width: 200,
                height: 200,
                colorDark : "#000000",
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });
        </script>

      <?php else: ?>
        <div class="card fade-in-up">
          <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
            <span class="card-title">
              <i class="bi bi-upc-scan" style="margin-right:6px;color:#3b82f6;"></i>
              Select Roll to Generate QR
            </span>
            <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
              <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search Roll Number..." class="form-input" style="width:250px;">
              <button type="submit" class="btn btn-primary" style="padding: 8px 16px;"><i class="bi bi-search"></i> Search</button>
              <?php if ($search !== ''): ?>
                <a href="index.php" class="btn btn-secondary" style="padding: 8px 16px;">Clear</a>
              <?php endif; ?>
            </form>
          </div>
          <div class="card-body">
            <?php if (empty($rolls)): ?>
              <div style="text-align:center; padding: 40px; color: #64748b;">
                <i class="bi bi-search" style="font-size:48px; color: #cbd5e1; margin-bottom: 16px; display:block;"></i>
                <p>No paper rolls found.</p>
              </div>
            <?php else: ?>
              <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; min-width: 700px;">
                  <thead>
                    <tr style="border-bottom: 2px solid #e2e8f0; text-align:left;">
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Roll Number</th>
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Details</th>
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">GSM</th>
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">BF</th>
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Weight</th>
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Color</th>
                      <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem; text-align:right;">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($rolls as $roll): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                      <td style="padding: 12px; font-size:0.875rem; font-weight:600; color:#0f172a;"><?= e($roll['roll_number']) ?></td>
                      <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['paper_details']) ?></td>
                      <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['gsm']) ?></td>
                      <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['bf']) ?></td>
                      <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['weight']) ?> kg</td>
                      <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['color']) ?></td>
                      <td style="padding: 12px; font-size:0.875rem; text-align:right;">
                        <a href="index.php?roll_id=<?= $roll['id'] ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.75rem; background-color: #a855f7; border-color: #a855f7;">
                          <i class="bi bi-qr-code"></i> Generate QR
                        </a>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
      
    </main>

    <footer class="no-print" style="padding:16px 28px;border-top:1px solid #e2e8f0;background:#fff;text-align:center;">
      <p style="font-size:0.75rem;color:#94a3b8;">
        <?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?>
      </p>
    </footer>

  </div>
</div>

<?php include __DIR__ . '/../../layout/footer.php'; ?>
