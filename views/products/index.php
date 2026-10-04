<?php
/**
 * ProShell ERP – Product Registry
 *
 * View active products.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Product Registry';
$currentPage = 'products';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$db = getDB();

// ── HANDLE REMOVE ACTION ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove') {
    verifyCsrf();
    
    $removeId = (int)($_POST['product_id'] ?? 0);
    if ($removeId > 0) {
        $db->beginTransaction();
        try {
            // Delete associated tracking records first (fallback if cascade is missing)
            $stmt = $db->prepare("DELETE FROM product_process_records WHERE product_id = ?");
            $stmt->execute([$removeId]);
            
            // Delete product
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$removeId]);
            
            $db->commit();
            header("Location: index.php?msg=removed");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Error removing product.";
        }
    }
}

// ── FILTER & SEARCH ──────────────────────────────────────────
$whereParts = ["1 = 1"];
$params = [];

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $whereParts[] = "(product_number LIKE ? OR product_name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$filterType = trim($_GET['product_type'] ?? '');
if ($filterType !== '') {
    $whereParts[] = "product_type = ?";
    $params[] = $filterType;
}

$whereSql = implode(' AND ', $whereParts);
$sql = "SELECT * FROM products WHERE $whereSql ORDER BY id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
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
          <div class="page-title">Product Registry</div>
          <div class="page-subtitle">Manage products and generate QRs</div>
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

      <div class="page-actions" style="margin-bottom: 24px;">
        <?php if ($msg === 'removed'): ?>
          <div class="alert alert-success" style="margin-bottom: 20px;">
            <i class="bi bi-check-circle-fill"></i> Product removed successfully.
          </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
          <div class="alert alert-error" style="margin-bottom: 20px;">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
          </div>
        <?php endif; ?>
        <a href="create.php" class="btn btn-primary">
          <i class="bi bi-plus-circle"></i> Register Product
        </a>
      </div>

      <!-- Filters & Search -->
      <div class="card" style="margin-bottom: 24px;">
        <div class="card-body">
          <form method="GET" action="index.php" class="stock-filters" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div style="flex: 1; min-width: 250px;">
              <label class="form-label" style="font-size: 13px;">Search</label>
              <div class="input-group">
                <span class="input-icon"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Product No, Name..." value="<?= e($search) ?>">
              </div>
            </div>
            <div style="width: 180px;">
              <label class="form-label" style="font-size: 13px;">Type</label>
              <select name="product_type" class="form-control">
                <option value="">All Types</option>
                <option value="Universal Box" <?= $filterType === 'Universal Box' ? 'selected' : '' ?>>Universal Box</option>
                <option value="Custom Box" <?= $filterType === 'Custom Box' ? 'selected' : '' ?>>Custom Box</option>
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

      <!-- Table -->
      <div class="card fade-in-up">
        <div class="card-header">
           <span class="card-title"><i class="bi bi-box-seam" style="color:var(--accent);margin-right:6px;"></i> Products</span>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Product No.</th>
                <th>Product Name</th>
                <th>Type</th>
                <th>Created</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr>
                  <td colspan="5">
                    <div class="table-empty">
                      <div class="table-empty-icon"><i class="bi bi-inbox"></i></div>
                      <p>No products found.</p>
                      <a href="create.php" class="btn btn-primary btn-sm">Register First Product</a>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td><span class="roll-number-badge"><?= e($p['product_number']) ?></span></td>
                    <td style="font-weight: 600; color: var(--text-main);"><?= e($p['product_name']) ?></td>
                    <td>
                      <span class="badge <?= $p['product_type'] === 'Custom Box' ? 'badge-amber' : 'badge-green' ?>">
                        <?= e($p['product_type']) ?>
                      </span>
                    </td>
                    <td><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
                    <td class="text-center">
                      <div class="table-actions" style="justify-content: center;">
                        <a href="qr.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" title="Print QR" target="_blank">
                          <i class="bi bi-qr-code"></i>
                        </a>
                        <a href="../tracking/index.php?product_number=<?= urlencode($p['product_number']) ?>" class="btn btn-primary btn-sm" title="Track Process">
                          <i class="bi bi-clipboard2-data"></i>
                        </a>
                        <form method="POST" action="index.php" style="display:inline; margin: 0; padding: 0;" onsubmit="return confirm('Remove this product?\n\n<?= e($p['product_name']) ?>\n<?= e($p['product_number']) ?>\n\nThis will remove the product and its associated process tracking records.');">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="remove">
                          <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                          <button type="submit" class="btn btn-outline btn-sm text-danger" title="Remove Product" style="color: #ef4444; border-color: #ef4444;">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
