<?php
/**
 * ProShell ERP – Product QR Label Print
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Print Product QR';
$currentPage = 'products';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);
$companyName = APP_NAME;

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: index.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}
?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="app-shell">
  <?php include __DIR__ . '/../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Product QR Label</div>
          <div class="page-subtitle">Print QR code for <?= e($product['product_number']) ?></div>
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
      <div class="mb-4">
        <a href="index.php" class="btn btn-outline">
          <i class="bi bi-arrow-left"></i> Back to Registry
        </a>
      </div>

      <div class="qr-preview-section fade-in-up" id="qr-preview-section">
        <div class="card" style="max-width: 800px; margin: 0 auto;">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-qr-code" style="color:var(--accent);margin-right:6px;"></i>
              QR Print Preview
            </span>
            <div class="qr-preview-actions">
              <button type="button" class="btn btn-primary" id="qr-print-btn">
                <i class="bi bi-printer"></i> Print Label
              </button>
            </div>
          </div>
          <div class="card-body qr-preview-body" style="background:#f1f5f9; padding:30px; display:flex; justify-content:center;">
            
            <!-- Single Label Preview -->
            <div id="product-label-preview" style="background: white; width: 10cm; padding: 20px; border: 1px solid #ccc; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-radius: 8px;">
              <div style="text-align: center; font-weight: bold; font-size: 1.2rem; margin-bottom: 10px; border-bottom: 2px solid #000; padding-bottom: 5px;">
                <?= e($companyName) ?>
              </div>
              <div style="text-align: center; font-size: 1.4rem; font-weight: bold; margin-bottom: 15px;">
                <?= e($product['product_number']) ?>
              </div>
              
              <div style="display: flex; gap: 20px; align-items: flex-start;">
                <!-- QR Code container -->
                <div style="flex-shrink: 0; text-align: center;">
                  <div id="qr-code-container"></div>
                </div>
                
                <!-- Information -->
                <div style="flex-grow: 1; font-size: 0.95rem; line-height: 1.4;">
                  <div style="margin-bottom: 8px;">
                    <span style="color: #64748b; font-size: 0.85rem; display: block;">Product:</span>
                    <strong><?= e($product['product_name']) ?></strong>
                  </div>
                  <div style="margin-bottom: 8px;">
                    <span style="color: #64748b; font-size: 0.85rem; display: block;">Type:</span>
                    <strong><?= e($product['product_type']) ?></strong>
                  </div>
                  <?php if ($product['note']): ?>
                    <div>
                      <span style="color: #64748b; font-size: 0.85rem; display: block;">Note:</span>
                      <strong><?= e($product['note']) ?></strong>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Print-only area -->
<div class="qr-print-area" id="qr-print-area">
  <!-- The label will be cloned here during print via CSS logic or JS -->
</div>

<!-- Extra styles for printing -->
<style>
@media print {
  body * {
    visibility: hidden;
  }
  #qr-print-area, #qr-print-area * {
    visibility: visible;
  }
  #qr-print-area {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
  }
  #product-label-preview {
    box-shadow: none !important;
    border: none !important;
    margin: 0 !important;
    padding: 0 !important;
  }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var productNum = <?= json_encode($product['product_number']) ?>;
    
    // Generate QR
    new QRCode(document.getElementById("qr-code-container"), {
        text: productNum,
        width: 120,
        height: 120,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });

    document.getElementById('qr-print-btn').addEventListener('click', function() {
        // Clone preview to print area
        var printArea = document.getElementById('qr-print-area');
        printArea.innerHTML = '';
        var clone = document.getElementById('product-label-preview').cloneNode(true);
        printArea.appendChild(clone);
        window.print();
    });
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
