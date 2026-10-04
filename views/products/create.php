<?php
/**
 * ProShell ERP – Register Product
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Register Product';
$currentPage = 'products';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$error = '';
$success = '';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    
    $productName = trim($_POST['product_name'] ?? '');
        $productType = trim($_POST['product_type'] ?? '');
        $note        = trim($_POST['note'] ?? '');

        if ($productName === '') {
            $error = "Product Name is required.";
        } elseif (!in_array($productType, ['Universal Box', 'Custom Box'])) {
            $error = "Invalid Product Type.";
        } else {
            // Generate product number (transaction lock to ensure safety)
            try {
                $db->beginTransaction();

                // Get latest ID to generate next number
                $stmt = $db->query("SELECT id FROM products ORDER BY id DESC LIMIT 1 FOR UPDATE");
                $lastId = $stmt->fetchColumn();
                if (!$lastId) $lastId = 0;
                
                $nextId = $lastId + 1;
                $productNumber = 'PROD-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);

                $sql = "INSERT INTO products (product_number, product_name, product_type, note) 
                        VALUES (?, ?, ?, ?)";
                $stmt = $db->prepare($sql);
                $stmt->execute([$productNumber, $productName, $productType, $note]);
                $newId = $db->lastInsertId();

                $db->commit();
                
                // Redirect to QR print page or index
                header("Location: index.php");
                exit;
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to register product: " . $e->getMessage();
            }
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
          <div class="page-title">Register Product</div>
          <div class="page-subtitle">Add a new product to the system</div>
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
        <a href="index.php" class="btn btn-outline">
          <i class="bi bi-arrow-left"></i> Back to Registry
        </a>
      </div>

      <div class="card" style="max-width: 600px; margin: 0 auto;">
        <div class="card-header">
           <span class="card-title">Product Details</span>
        </div>
        <div class="card-body">
          <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom: 20px;">
              <i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="create.php">
            <?= csrfField() ?>
            
            <div class="form-group">
              <label class="form-label">Product Name <span class="required">*</span></label>
              <input type="text" name="product_name" class="form-control" required value="<?= e($_POST['product_name'] ?? '') ?>" placeholder="e.g. 5-Ply Export Box">
            </div>

            <div class="form-group">
              <label class="form-label">Type of Product <span class="required">*</span></label>
              <select name="product_type" class="form-control" required>
                <option value="">-- Select Type --</option>
                <option value="Universal Box" <?= ($_POST['product_type'] ?? '') === 'Universal Box' ? 'selected' : '' ?>>Universal Box</option>
                <option value="Custom Box" <?= ($_POST['product_type'] ?? '') === 'Custom Box' ? 'selected' : '' ?>>Custom Box</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Note (Optional)</label>
              <textarea name="note" class="form-control" rows="3" placeholder="Additional details, customer name, etc."><?= e($_POST['note'] ?? '') ?></textarea>
            </div>

            <div class="form-actions" style="margin-top: 30px; display: flex; justify-content: flex-end;">
              <button type="submit" class="btn btn-primary" style="padding-left: 30px; padding-right: 30px;">
                Register Product
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
