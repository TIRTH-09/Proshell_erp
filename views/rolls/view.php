<?php
/**
 * ProShell ERP – View Paper Roll
 *
 * Displays full details of a single registered roll.
 * System Roll Number is displayed prominently (it will be the QR identity).
 *
 * Access: Admin, Production 1, Production 2.
 * v1.3.0 – Paper Roll Registry module.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'View Roll';
$currentPage = 'rolls';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/views/rolls/index.php');
    exit;
}

try {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $roll = $stmt->fetch();
} catch (PDOException $e) {
    error_log('[View Roll] ' . $e->getMessage());
    $roll = null;
}

if (!$roll) {
    header('Location: ' . BASE_URL . '/views/rolls/index.php?error=' . urlencode('Roll not found.'));
    exit;
}

$pageTitle = 'Roll ' . $roll['system_roll_number'];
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
          <div class="page-title">Roll Details</div>
          <div class="page-subtitle">
            <a href="<?= BASE_URL ?>/views/rolls/index.php" style="color:var(--text-muted);">
              Paper Roll Registry
            </a>
            &nbsp;/&nbsp; <?= e($roll['system_roll_number']) ?>
          </div>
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

      <?php if (!empty($_GET['success'])): ?>
      <div class="alert alert-success" data-auto-dismiss="6000">
        <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
        <div><?= e($_GET['success']) ?></div>
      </div>
      <?php endif; ?>

      <div class="form-page-layout">
        <div class="roll-view-card fade-in-up">

          <!-- Roll Number Hero -->
          <div class="roll-hero">
            <div class="roll-hero-label">
              <i class="bi bi-upc-scan"></i>
              System Roll Number
            </div>
            <div class="roll-hero-number"><?= e($roll['system_roll_number']) ?></div>
            <div class="roll-hero-sub">
              Registered <?= e(date('d M Y, H:i', strtotime($roll['created_at']))) ?>
            </div>
          </div>

          <!-- Details Grid -->
          <div class="roll-detail-grid">
            <div class="roll-detail-item">
              <div class="roll-detail-label">Supplier Name</div>
              <div class="roll-detail-value"><?= e($roll['supplier_name']) ?></div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Invoice Date</div>
              <div class="roll-detail-value"><?= e(date('d M Y', strtotime($roll['invoice_date']))) ?></div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Type of Paper</div>
              <div class="roll-detail-value"><?= e($roll['type_of_paper'] ?? '—') ?></div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">GSM</div>
              <div class="roll-detail-value">
                <?= e(rtrim(rtrim(number_format((float)$roll['gsm'], 2), '0'), '.')) ?>
              </div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">BF (Bursting Factor)</div>
              <div class="roll-detail-value">
                <?= e(rtrim(rtrim(number_format((float)$roll['bf'], 2), '0'), '.')) ?>
              </div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Deckle Size</div>
              <div class="roll-detail-value"><?= e($roll['deckle_size']) ?></div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Gross Roll Weight</div>
              <div class="roll-detail-value">
                <?= e(number_format((float)$roll['gross_weight'], 2)) ?> <span class="text-muted">kg</span>
              </div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Supplier Reel Number</div>
              <div class="roll-detail-value"><?= e($roll['supplier_reel_number']) ?></div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Note</div>
              <div class="roll-detail-value">
                <?php if ($roll['note'] !== null && $roll['note'] !== ''): ?>
                  <?= nl2br(e($roll['note'])) ?>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="roll-detail-item">
              <div class="roll-detail-label">Last Updated</div>
              <div class="roll-detail-value text-muted">
                <?= e(date('d M Y, H:i', strtotime($roll['updated_at']))) ?>
              </div>
            </div>
          </div><!-- /roll-detail-grid -->

          <!-- Actions -->
          <div class="roll-view-actions">
            <a href="<?= BASE_URL ?>/views/rolls/index.php" class="btn btn-secondary">
              <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <a href="<?= BASE_URL ?>/views/rolls/edit.php?id=<?= (int)$roll['id'] ?>" class="btn btn-primary">
              <i class="bi bi-pencil"></i> Edit Roll
            </a>
          </div>

        </div><!-- /roll-view-card -->
      </div>

    </main>

    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>

  </div><!-- /main-wrapper -->
</div><!-- /app-shell -->

<?php include __DIR__ . '/../layout/footer.php'; ?>
