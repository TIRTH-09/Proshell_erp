<?php
/**
 * ProShell ERP – Stock / Consumption
 *
 * Fully Consumed Rolls Page
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Fully Consumed Rolls';
$currentPage = 'stock';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$db = getDB();

// ── BUILD QUERY ──────────────────────────────────────────────
$whereParts = ["stock_status = 'FULLY CONSUMED'"];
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

$whereSql = implode(' AND ', $whereParts);

$sortCol = trim($_GET['sort'] ?? 'consumed_at');
$sortDir = strtoupper(trim($_GET['dir'] ?? 'DESC'));
if (!in_array($sortDir, ['ASC', 'DESC'])) $sortDir = 'DESC';

$allowedSorts = ['consumed_at', 'supplier_reel_number', 'supplier_name', 'gsm', 'bf', 'deckle_size', 'gross_weight'];
if (!in_array($sortCol, $allowedSorts)) {
    $sortCol = 'consumed_at';
}

$sql = "SELECT * FROM paper_rolls WHERE $whereSql ORDER BY $sortCol $sortDir";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rolls = $stmt->fetchAll();

$totalRolls = count($rolls);

// ── GET DROPDOWN FILTER OPTIONS ──────────────────────────────
$optStmt = $db->query("SELECT DISTINCT supplier_name FROM paper_rolls WHERE stock_status = 'FULLY CONSUMED' ORDER BY supplier_name");
$suppliers = $optStmt->fetchAll(PDO::FETCH_COLUMN);

$optStmt = $db->query("SELECT DISTINCT gsm FROM paper_rolls WHERE stock_status = 'FULLY CONSUMED' ORDER BY gsm");
$gsms = $optStmt->fetchAll(PDO::FETCH_COLUMN);

$optStmt = $db->query("SELECT DISTINCT bf FROM paper_rolls WHERE stock_status = 'FULLY CONSUMED' ORDER BY bf");
$bfs = $optStmt->fetchAll(PDO::FETCH_COLUMN);

$optStmt = $db->query("SELECT DISTINCT deckle_size FROM paper_rolls WHERE stock_status = 'FULLY CONSUMED' ORDER BY deckle_size");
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
          <div class="page-title">Fully Consumed</div>
          <div class="page-subtitle">View rolls that have been completely used</div>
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
          <a href="index.php" class="btn btn-outline">
            <i class="bi bi-list"></i> Current Stock
          </a>
          <a href="consumed.php" class="btn btn-primary">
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
          <form method="GET" action="consumed.php" class="stock-filters" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            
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

            <div>
              <button type="submit" class="btn btn-secondary">Filter</button>
              <?php if(count($_GET) > 0): ?>
                <a href="consumed.php" class="btn btn-outline" style="padding-left:12px; padding-right:12px;" title="Clear Filters"><i class="bi bi-x-lg"></i></a>
              <?php endif; ?>
            </div>

          </form>
        </div>
      </div>

      <!-- Summary & Table -->
      <div class="card fade-in-up">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
          <div>
             <span class="card-title"><i class="bi bi-trash3" style="color:var(--accent);margin-right:6px;"></i> Fully Consumed Rolls</span>
          </div>
          <div style="display: flex; gap: 16px; font-size: 14px;">
            <div style="background: var(--bg-surface); padding: 4px 12px; border-radius: 20px; border: 1px solid var(--border-color);">
              <span class="text-muted">Total Consumed:</span> <strong style="color: var(--text-main); font-size: 1.05rem;"><?= number_format($totalRolls) ?> rolls</strong>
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
                echo thSort('gross_weight', 'Weights');
                echo thSort('consumed_at', 'Consumed On');
                echo "<th>Action</th>";
                ?>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rolls)): ?>
                <tr><td colspan="8" class="text-center text-muted" style="padding: 30px;">No consumed rolls found matching your filters.</td></tr>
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
                      <strong style="color: var(--text-main); font-size: 1rem; display: block;">Orig: <?= e((float)$r['gross_weight']) ?> kg</strong>
                      <div class="text-muted text-sm" style="margin-top: 2px; font-size: 0.85rem;">Paper: <?= e((float)$r['actual_paper_weight']) ?> | Core: <?= e((float)$r['core_weight']) ?></div>
                    </td>
                    <td style="vertical-align: middle;">
                      <div style="color: var(--text-main);"><?= e(date('d M Y', strtotime($r['consumed_at']))) ?></div>
                      <div class="text-muted text-sm" style="font-size: 0.85rem;"><?= e(date('h:i A', strtotime($r['consumed_at']))) ?></div>
                    </td>
                    <td style="vertical-align: middle;">
                      <button type="button" class="btn btn-outline btn-sm view-roll-btn" data-roll='<?= e(json_encode($r)) ?>' style="padding: 4px 10px; font-size: 0.85rem;">
                        <i class="bi bi-clock-history"></i> Details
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
      <span class="card-title">Roll Timeline</span>
      <button type="button" id="close-modal" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">&times;</button>
    </div>
    <div class="card-body">
      
      <table style="width: 100%; font-size: 0.95rem; margin-bottom: 20px;">
        <tr><td style="padding: 6px 0; border-bottom: 1px solid var(--border-color); color: var(--text-muted);">System Roll No:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid var(--border-color);" id="mod-sys-roll"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid var(--border-color); color: var(--text-muted);">Supplier Reel No:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid var(--border-color);" id="mod-reel-no"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid var(--border-color); color: var(--text-muted);">Supplier Name:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid var(--border-color);" id="mod-supplier"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid var(--border-color); color: var(--text-muted);">Original Gross Wt:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid var(--border-color);" id="mod-gross"></td></tr>
        <tr><td style="padding: 6px 0; border-bottom: 1px solid var(--border-color); color: var(--text-muted);">Status:</td><td style="text-align: right; font-weight: 600; border-bottom: 1px solid var(--border-color);" id="mod-status"></td></tr>
      </table>
      
      <h4 style="margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--text-main);">CONSUMPTION TIMELINE</h4>
      
      <div id="timeline-container" style="display: flex; flex-direction: column; gap: 15px; position: relative;">
        <!-- Timeline items will be injected here -->
      </div>
      
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('roll-modal');
    const closeBtn = document.getElementById('close-modal');
    const timelineContainer = document.getElementById('timeline-container');
    
    document.querySelectorAll('.view-roll-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const roll = JSON.parse(this.getAttribute('data-roll'));
            
            document.getElementById('mod-sys-roll').textContent = roll.system_roll_number;
            document.getElementById('mod-reel-no').textContent = roll.supplier_reel_number;
            document.getElementById('mod-supplier').textContent = roll.supplier_name;
            document.getElementById('mod-gross').textContent = parseFloat(roll.gross_weight) + ' kg';
            document.getElementById('mod-status').innerHTML = '<span class="badge badge-red">FULLY CONSUMED</span>';
            
            // Clear previous timeline
            timelineContainer.innerHTML = '<div style="text-align: center; color: var(--text-muted);"><i class="bi bi-hourglass-split"></i> Loading...</div>';
            
            // Fetch transactions
            fetch('api_transactions.php?roll_id=' + roll.id)
                .then(res => res.json())
                .then(data => {
                    timelineContainer.innerHTML = '';
                    
                    if (!data || data.length === 0) {
                        timelineContainer.innerHTML = '<div style="text-align: center; color: var(--text-muted);">No timeline data found.</div>';
                        return;
                    }
                    
                    data.forEach(tx => {
                        const d = new Date(tx.created_at);
                        const dateStr = d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                        const timeStr = d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                        
                        let itemHtml = `
                          <div style="position: relative; padding-left: 20px; border-left: 2px solid var(--border-color);">
                            <div style="position: absolute; left: -6px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: var(--accent);"></div>
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 4px;">
                              <strong>${dateStr}</strong> &bull; ${timeStr}
                            </div>
                            <div style="font-size: 0.95rem; color: var(--text-main);">
                              Remaining: ${parseFloat(tx.previous_remaining_weight)} kg &rarr; ${parseFloat(tx.remaining_weight_after)} kg
                            </div>
                            <div style="font-size: 0.95rem; color: var(--text-main); font-weight: 500;">
                              Consumed: <span style="color: #047857;">${parseFloat(tx.calculated_weight_change)} kg</span>
                            </div>
                          </div>
                        `;
                        
                        timelineContainer.insertAdjacentHTML('beforeend', itemHtml);
                    });
                    
                    // Final Core entry
                    if (roll.core_weight !== null) {
                        const dFinal = new Date(roll.consumed_at);
                        const dateFinal = dFinal.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                        const timeFinal = dFinal.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                        
                        let finalHtml = `
                          <div style="position: relative; padding-left: 20px; border-left: 2px solid transparent;">
                            <div style="position: absolute; left: -6px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: #ef4444;"></div>
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 4px;">
                              <strong>${dateFinal}</strong> &bull; ${timeFinal}
                            </div>
                            <div style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.2); padding: 10px; border-radius: 6px; display: inline-block;">
                              <div style="font-size: 0.95rem; color: var(--text-main);">Core Weight: <strong>${parseFloat(roll.core_weight)} kg</strong></div>
                              <div style="font-size: 0.95rem; color: var(--text-main);">Actual Paper: <strong>${parseFloat(roll.actual_paper_weight)} kg</strong></div>
                            </div>
                          </div>
                        `;
                        timelineContainer.insertAdjacentHTML('beforeend', finalHtml);
                    }
                })
                .catch(err => {
                    timelineContainer.innerHTML = '<div style="color: #ef4444;">Error loading timeline.</div>';
                });
            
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
