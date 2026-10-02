<?php
/**
 * ProShell ERP – Stock / Consumption
 *
 * Stock Page - View current available paper rolls.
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

// ── BUILD QUERY ──────────────────────────────────────────────
$whereParts = ["stock_status IN ('AVAILABLE', 'PARTIALLY USED')"];
$params = [];

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $whereParts[] = "(system_roll_number LIKE ? OR supplier_reel_number LIKE ? OR supplier_name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$filterSupplier = trim($_GET['supplier'] ?? '');
if ($filterSupplier !== '') {
    $whereParts[] = "supplier_name = ?";
    $params[] = $filterSupplier;
}

$filterGsm = trim($_GET['gsm'] ?? '');
if ($filterGsm !== '') {
    $whereParts[] = "gsm = ?";
    $params[] = $filterGsm;
}

$filterBf = trim($_GET['bf'] ?? '');
if ($filterBf !== '') {
    $whereParts[] = "bf = ?";
    $params[] = $filterBf;
}

$filterSize = trim($_GET['deckle_size'] ?? '');
if ($filterSize !== '') {
    $whereParts[] = "deckle_size = ?";
    $params[] = $filterSize;
}

$filterStatus = trim($_GET['stock_status'] ?? '');
if ($filterStatus !== '') {
    $whereParts[] = "stock_status = ?";
    $params[] = $filterStatus;
}

$whereSql = implode(' AND ', $whereParts);

$sortCol = trim($_GET['sort'] ?? 'id');
$sortDir = strtoupper(trim($_GET['dir'] ?? 'DESC'));
if (!in_array($sortDir, ['ASC', 'DESC'])) $sortDir = 'DESC';

$allowedSorts = ['id', 'supplier_reel_number', 'supplier_name', 'gsm', 'bf', 'deckle_size', 'current_remaining_weight', 'invoice_date'];
if (!in_array($sortCol, $allowedSorts)) {
    $sortCol = 'id';
}

$sql = "SELECT * FROM paper_rolls WHERE $whereSql ORDER BY $sortCol $sortDir";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rolls = $stmt->fetchAll();

// ── TOTALS ───────────────────────────────────────────────────
$totalWeight = 0;
foreach ($rolls as $r) {
    $totalWeight += (float)$r['current_remaining_weight'];
}
$totalRolls = count($rolls);

// ── GET DROPDOWN FILTER OPTIONS ──────────────────────────────
// Only fetching for available/partial stock
$optStmt = $db->query("SELECT DISTINCT supplier_name FROM paper_rolls WHERE stock_status IN ('AVAILABLE', 'PARTIALLY USED') ORDER BY supplier_name");
$suppliers = $optStmt->fetchAll(PDO::FETCH_COLUMN);

$optStmt = $db->query("SELECT DISTINCT gsm FROM paper_rolls WHERE stock_status IN ('AVAILABLE', 'PARTIALLY USED') ORDER BY gsm");
$gsms = $optStmt->fetchAll(PDO::FETCH_COLUMN);

$optStmt = $db->query("SELECT DISTINCT bf FROM paper_rolls WHERE stock_status IN ('AVAILABLE', 'PARTIALLY USED') ORDER BY bf");
$bfs = $optStmt->fetchAll(PDO::FETCH_COLUMN);

$optStmt = $db->query("SELECT DISTINCT deckle_size FROM paper_rolls WHERE stock_status IN ('AVAILABLE', 'PARTIALLY USED') ORDER BY deckle_size");
$sizes = $optStmt->fetchAll(PDO::FETCH_COLUMN);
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
          <div class="page-title">Stock / Consumption</div>
          <div class="page-subtitle">View current available paper rolls</div>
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
      <div class="page-actions" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: center; justify-content: space-between;">
        <div style="display: flex; gap: 12px;">
          <a href="index.php" class="btn btn-primary">
            <i class="bi bi-list"></i> Current Stock
          </a>
          <a href="consumed.php" class="btn btn-outline">
            <i class="bi bi-trash3"></i> Fully Consumed
          </a>
          <a href="consume.php" class="btn btn-outline">
            <i class="bi bi-upc-scan"></i> Consume Stock
          </a>
        </div>
      </div>

      <!-- Filters & Search -->
      <div class="card" style="margin-bottom: 24px; overflow: visible;">
        <div class="card-body">
          <form method="GET" action="index.php" class="stock-filters" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            
            <div style="flex: 1; min-width: 250px;">
              <label class="form-label" style="font-size: 13px;">Search</label>
              <div class="input-group">
                <span class="input-icon"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Reel No, Roll No, Supplier..." value="<?= e($search) ?>">
              </div>
            </div>

            <div style="width: 150px;">
              <label class="form-label" style="font-size: 13px;">Supplier</label>
              <select name="supplier" class="form-control">
                <option value="">All Suppliers</option>
                <?php foreach($suppliers as $sup): ?>
                  <option value="<?= e($sup) ?>" <?= $filterSupplier === $sup ? 'selected' : '' ?>><?= e($sup) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="width: 110px;">
              <label class="form-label" style="font-size: 13px;">GSM</label>
              <select name="gsm" class="form-control">
                <option value="">All GSM</option>
                <?php foreach($gsms as $g): ?>
                  <option value="<?= e($g) ?>" <?= $filterGsm == $g ? 'selected' : '' ?>><?= e((float)$g) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="width: 110px;">
              <label class="form-label" style="font-size: 13px;">BF</label>
              <select name="bf" class="form-control">
                <option value="">All BF</option>
                <?php foreach($bfs as $b): ?>
                  <option value="<?= e($b) ?>" <?= $filterBf == $b ? 'selected' : '' ?>><?= e((float)$b) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="width: 120px;">
              <label class="form-label" style="font-size: 13px;">Deckle Size</label>
              <select name="deckle_size" class="form-control">
                <option value="">All Sizes</option>
                <?php foreach($sizes as $s): ?>
                  <option value="<?= e($s) ?>" <?= $filterSize === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="width: 140px;">
              <label class="form-label" style="font-size: 13px;">Status</label>
              <select name="stock_status" class="form-control">
                <option value="">All Available</option>
                <option value="AVAILABLE" <?= $filterStatus === 'AVAILABLE' ? 'selected' : '' ?>>Available</option>
                <option value="PARTIALLY USED" <?= $filterStatus === 'PARTIALLY USED' ? 'selected' : '' ?>>Partially Used</option>
              </select>
            </div>

            <div>
              <button type="submit" class="btn btn-secondary">Filter</button>
              <?php if(count($_GET) > 0): ?>
                <a href="index.php" class="btn btn-outline" style="padding-left:12px; padding-right:12px;" title="Clear Filters"><i class="bi bi-x-lg"></i></a>
              <?php endif; ?>
            </div>

          </form>
        </div>
      </div>

      <!-- Summary & Table -->
      <div class="card fade-in-up">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
          <div>
             <span class="card-title"><i class="bi bi-archive" style="color:var(--accent);margin-right:6px;"></i> Current Stock</span>
          </div>
          <div style="display: flex; gap: 16px; font-size: 14px;">
            <div style="background: var(--bg-surface); padding: 4px 12px; border-radius: 20px; border: 1px solid var(--border-color);">
              <span class="text-muted">Rolls:</span> <strong style="color: var(--text-main); font-size: 1.05rem;"><?= number_format($totalRolls) ?></strong>
            </div>
            <div style="background: rgba(16, 185, 129, 0.1); padding: 4px 12px; border-radius: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
              <span class="text-muted" style="color: #065f46 !important;">Total Weight:</span> <strong style="color: #047857; font-size: 1.05rem;"><?= number_format($totalWeight, 2) ?> kg</strong>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <?php
                function thSort($col, $label) {
                    global $sortCol, $sortDir;
                    $isSorted = ($sortCol === $col);
                    $newDir = ($isSorted && $sortDir === 'ASC') ? 'DESC' : 'ASC';
                    
                    // rebuild query string for link
                    $qs = $_GET;
                    $qs['sort'] = $col;
                    $qs['dir'] = $newDir;
                    $url = '?' . http_build_query($qs);
                    
                    $icon = '';
                    if ($isSorted) {
                        $icon = $sortDir === 'ASC' ? '<i class="bi bi-sort-up"></i>' : '<i class="bi bi-sort-down"></i>';
                    } else {
                        $icon = '<i class="bi bi-arrow-down-up text-muted" style="font-size: 0.8em; opacity: 0.5;"></i>';
                    }
                    
                    return "<th><a href=\"$url\" style=\"text-decoration:none; color:inherit; display:flex; align-items:center; gap:6px;\">$label $icon</a></th>";
                }
                echo thSort('supplier_reel_number', 'Reel No.');
                echo thSort('supplier_name', 'Supplier');
                echo thSort('gsm', 'GSM');
                echo thSort('bf', 'BF');
                echo thSort('deckle_size', 'Size');
                echo thSort('current_remaining_weight', 'Current Weight');
                echo "<th>Status</th>";
                echo "<th>Action</th>";
                ?>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rolls)): ?>
                <tr><td colspan="8" class="text-center text-muted" style="padding: 30px;">No active rolls found matching your filters.</td></tr>
              <?php else: ?>
                <?php foreach ($rolls as $r): ?>
                  <tr>
                    <td style="vertical-align: middle;">
                      <div style="font-weight: 600; color: var(--text-main); font-size: 1.05rem;"><?= e($r['supplier_reel_number']) ?></div>
                      <div class="text-muted text-sm" style="margin-top: 2px; font-size: 0.85rem;"><?= e($r['system_roll_number']) ?></div>
                    </td>
                    <td style="vertical-align: middle;">
                      <div style="font-weight: 500; color: var(--text-main);"><?= e($r['supplier_name']) ?></div>
                      <div class="text-muted text-sm" style="margin-top: 2px; font-size: 0.85rem;"><?= e($r['invoice_date']) ?></div>
                    </td>
                    <td style="vertical-align: middle; color: var(--text-main);"><?= e((float)$r['gsm']) ?></td>
                    <td style="vertical-align: middle; color: var(--text-main);"><?= e((float)$r['bf']) ?></td>
                    <td style="vertical-align: middle; color: var(--text-main);"><?= e($r['deckle_size']) ?></td>
                    <td style="vertical-align: middle;">
                      <strong style="color: var(--text-main); font-size: 1.1rem; display: block;"><?= e((float)$r['current_remaining_weight']) ?> kg</strong>
                      <div class="text-muted text-sm" style="margin-top: 2px; font-size: 0.85rem;">Orig: <?= e((float)$r['gross_weight']) ?> kg</div>
                    </td>
                    <td style="vertical-align: middle;">
                      <?php
                        $bClass = $r['stock_status'] === 'PARTIALLY USED' ? 'badge-amber' : 'badge-green';
                      ?>
                      <span class="badge <?= $bClass ?>"><?= e($r['stock_status']) ?></span>
                    </td>
                    <td style="vertical-align: middle;">
                      <button type="button" class="btn btn-outline btn-sm view-roll-btn" data-roll='<?= e(json_encode($r)) ?>' style="padding: 4px 10px; font-size: 0.85rem;">
                        <i class="bi bi-eye"></i> Details
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>

    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>
  </div>
</div>

<!-- Roll Detail Modal -->
<div id="roll-modal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
  <div class="card fade-in-up" style="width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; background: var(--bg-surface, #fff);">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
      <span class="card-title">Roll Details</span>
      <button type="button" id="close-modal" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">&times;</button>
    </div>
    <div class="card-body">
      <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 6px; padding: 15px; margin-bottom: 20px; text-align: center;">
        <span class="text-muted" style="font-size: 0.9rem;">CURRENT STOCK</span>
        <div style="font-size: 2rem; font-weight: 700; color: var(--accent);" id="mod-current-weight"></div>
      </div>
      
      <table style="width: 100%; font-size: 0.95rem;">
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">System Roll No:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-sys-roll"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">Supplier Reel No:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-reel-no"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">Supplier Name:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-supplier"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">Invoice Date:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-inv-date"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">GSM:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-gsm"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">BF:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-bf"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">Size / Deckle:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-size"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">Original Gross Wt:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-gross"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: var(--text-muted);">Status:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid #f1f5f9;" id="mod-status"></td></tr>
        <tr><td style="padding: 6px 0; color: var(--text-muted); vertical-align: top;">Note:</td><td style="text-align: right; padding: 6px 0;" id="mod-note"></td></tr>
      </table>
      
      <div style="margin-top: 20px; text-align: center;">
        <a href="consume.php?roll=" id="mod-consume-btn" class="btn btn-primary" style="width: 100%;"><i class="bi bi-upc-scan"></i> Consume This Roll</a>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('roll-modal');
    const closeBtn = document.getElementById('close-modal');
    
    document.querySelectorAll('.view-roll-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const roll = JSON.parse(this.getAttribute('data-roll'));
            
            document.getElementById('mod-current-weight').textContent = parseFloat(roll.current_remaining_weight) + ' kg';
            document.getElementById('mod-sys-roll').textContent = roll.system_roll_number;
            document.getElementById('mod-reel-no').textContent = roll.supplier_reel_number;
            document.getElementById('mod-supplier').textContent = roll.supplier_name;
            document.getElementById('mod-inv-date').textContent = roll.invoice_date;
            document.getElementById('mod-gsm').textContent = parseFloat(roll.gsm);
            document.getElementById('mod-bf').textContent = parseFloat(roll.bf);
            document.getElementById('mod-size').textContent = roll.deckle_size;
            document.getElementById('mod-gross').textContent = parseFloat(roll.gross_weight) + ' kg';
            document.getElementById('mod-status').textContent = roll.stock_status;
            document.getElementById('mod-note').textContent = roll.note || '-';
            
            document.getElementById('mod-consume-btn').href = 'consume.php?roll=' + encodeURIComponent(roll.system_roll_number);
            
            modal.style.display = 'flex';
        });
    });
    
    closeBtn.addEventListener('click', function() {
        modal.style.display = 'none';
    });
    
    // Close modal on click outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
