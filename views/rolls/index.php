<?php
/**
 * ProShell ERP – Paper Roll Registry (List + Search)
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

$pageTitle   = 'Paper Roll Registry';
$currentPage = 'rolls';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

// ─── Search ──────────────────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$params = [];

$sql = "SELECT id, system_roll_number, supplier_name, invoice_date,
               gsm, bf, deckle_size, type_of_paper, gross_weight, supplier_reel_number,
               created_at
        FROM   paper_rolls";

if ($search !== '') {
    $sql   .= " WHERE system_roll_number  LIKE :q
                   OR  supplier_reel_number LIKE :q
                   OR  supplier_name        LIKE :q";
    $params[':q'] = '%' . $search . '%';
}

$sql .= " ORDER BY id DESC";

try {
    $db   = getDB();
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rolls = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[Rolls index] ' . $e->getMessage());
    $rolls = [];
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
          <div class="page-title">Paper Roll Registry</div>
          <div class="page-subtitle">Manage incoming paper rolls</div>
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

      <?php if (!empty($_GET['error'])): ?>
      <div class="alert alert-error">
        <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
        <div><?= e($_GET['error']) ?></div>
      </div>
      <?php endif; ?>

      <!-- Page Toolbar -->
      <div class="page-toolbar fade-in-up">
        <!-- Search -->
        <form method="GET" action="" class="toolbar-search" id="search-form">
          <div class="input-group">
            <span class="input-icon"><i class="bi bi-search"></i></span>
            <input
              type="text"
              id="search-input"
              name="q"
              class="form-control"
              placeholder="Search by Roll No., Supplier, Reel No. …"
              value="<?= e($search) ?>"
              autocomplete="off"
            >
          </div>
          <?php if ($search !== ''): ?>
          <a href="<?= BASE_URL ?>/views/rolls/index.php" class="btn btn-secondary btn-sm" title="Clear search">
            <i class="bi bi-x-lg"></i> Clear
          </a>
          <?php endif; ?>
        </form>

        <!-- Register button -->
        <a href="<?= BASE_URL ?>/views/rolls/register.php" class="btn btn-primary" id="btn-register-roll">
          <i class="bi bi-plus-lg"></i> Register New Roll
        </a>
      </div><!-- /page-toolbar -->

      <!-- Roll List Table -->
      <div class="card fade-in-up fade-in-up-delay-1">
        <div class="card-header">
          <span class="card-title">
            <i class="bi bi-upc-scan" style="color:var(--accent);margin-right:6px;"></i>
            Registered Rolls
          </span>
          <span class="text-muted text-sm">
            <?php if ($search !== ''): ?>
              <?= count($rolls) ?> result<?= count($rolls) !== 1 ? 's' : '' ?> for "<strong><?= e($search) ?></strong>"
            <?php else: ?>
              <?= count($rolls) ?> roll<?= count($rolls) !== 1 ? 's' : '' ?> registered
            <?php endif; ?>
          </span>
        </div>

        <div class="table-responsive">
          <?php if (empty($rolls)): ?>
          <div class="table-empty">
            <div class="table-empty-icon"><i class="bi bi-inbox"></i></div>
            <?php if ($search !== ''): ?>
            <p>No rolls found for "<strong><?= e($search) ?></strong>".</p>
            <a href="<?= BASE_URL ?>/views/rolls/index.php" class="btn btn-outline btn-sm">Clear Search</a>
            <?php else: ?>
            <p>No paper rolls have been registered yet.</p>
            <a href="<?= BASE_URL ?>/views/rolls/register.php" class="btn btn-primary btn-sm">
              <i class="bi bi-plus-lg"></i> Register First Roll
            </a>
            <?php endif; ?>
          </div>
          <?php else: ?>
          <table class="data-table" id="rolls-table">
            <thead>
              <tr>
                <th>System Roll No.</th>
                <th>Supplier</th>
                <th>Invoice Date</th>
                <th>Type</th>
                <th class="text-right">GSM</th>
                <th class="text-right">BF</th>
                <th>Deckle</th>
                <th class="text-right">Gross Wt (kg)</th>
                <th>Supplier Reel No.</th>
                <th>Registered</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rolls as $r): ?>
              <tr>
                <td>
                  <span class="roll-number-badge"><?= e($r['system_roll_number']) ?></span>
                </td>
                <td><?= e($r['supplier_name']) ?></td>
                <td><?= e(date('d M Y', strtotime($r['invoice_date']))) ?></td>
                <td><?= e($r['type_of_paper'] ?? '—') ?></td>
                <td class="text-right"><?= e(rtrim(rtrim(number_format((float)$r['gsm'], 2), '0'), '.')) ?></td>
                <td class="text-right"><?= e(rtrim(rtrim(number_format((float)$r['bf'], 2), '0'), '.')) ?></td>
                <td><?= e($r['deckle_size']) ?></td>
                <td class="text-right"><?= e(number_format((float)$r['gross_weight'], 2)) ?></td>
                <td><span class="text-muted"><?= e($r['supplier_reel_number']) ?></span></td>
                <td class="text-muted text-sm"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
                <td class="text-center">
                  <div class="table-actions">
                    <a href="<?= BASE_URL ?>/views/rolls/view.php?id=<?= (int)$r['id'] ?>"
                       class="btn btn-outline btn-sm" title="View details">
                      <i class="bi bi-eye"></i>
                    </a>
                    <a href="<?= BASE_URL ?>/views/rolls/edit.php?id=<?= (int)$r['id'] ?>"
                       class="btn btn-outline btn-sm" title="Edit roll">
                      <i class="bi bi-pencil"></i>
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div><!-- /table-responsive -->
      </div><!-- /card -->

    </main>

    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>

  </div><!-- /main-wrapper -->
</div><!-- /app-shell -->

<?php
$extraJs = <<<JS
<script>
// Live search: submit form on each keystroke with a small debounce
(function(){
  var input   = document.getElementById('search-input');
  var form    = document.getElementById('search-form');
  var timer   = null;
  if (!input || !form) return;
  input.addEventListener('input', function(){
    clearTimeout(timer);
    timer = setTimeout(function(){ form.submit(); }, 380);
  });
})();
</script>
JS;
?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
