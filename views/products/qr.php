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
            <div id="product-label-preview" style="background: white; width: 148mm; min-height: 210mm; padding: 25px; border: 1px solid #ccc; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-radius: 8px; position: relative; display: flex; flex-direction: column;">
              
              <!-- Header -->
              <div style="text-align: center; font-weight: bold; font-size: 1.1rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 25px; border-bottom: 2px solid #000; padding-bottom: 8px;">
                <?= e($companyName) ?>
              </div>
              
              <!-- Primary Identifier: Product Name -->
              <div style="text-align: center; margin-bottom: 20px;">
                <h1 style="font-size: 2.2rem; font-weight: 800; margin: 0 0 10px 0; line-height: 1.2; color: #000;">
                  <?= e($product['product_name']) ?>
                </h1>
                <div style="font-size: 1.4rem; font-weight: 600; color: #333; margin-bottom: 5px;">
                  <?= e($product['product_number']) ?>
                </div>
                <div style="font-size: 1.1rem; color: #555; text-transform: uppercase; letter-spacing: 0.5px;">
                  <?= e($product['product_type']) ?>
                </div>
              </div>
              
              <!-- QR Code -->
              <div style="flex-grow: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 30px 0;">
                <div id="qr-code-container" style="padding: 15px; background: #fff;"></div>
              </div>
              
              <!-- Footer / Note -->
              <?php if ($product['note']): ?>
              <div style="margin-top: auto; border-top: 1px dashed #ccc; padding-top: 15px;">
                <span style="font-size: 0.95rem; font-weight: bold; color: #666; display: block; margin-bottom: 5px;">NOTE:</span>
                <div style="font-size: 1.1rem; color: #000; line-height: 1.4;">
                  <?= e($product['note']) ?>
                </div>
              </div>
              <?php endif; ?>
              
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
  @page {
    size: A5 portrait;
    margin: 0;
  }
  body {
    margin: 0;
    padding: 0;
    background: #fff;
  }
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
    width: 148mm;
    height: 210mm;
    margin: 0;
    padding: 0;
  }
  #product-label-preview {
    box-shadow: none !important;
    border: none !important;
    margin: 0 !important;
    padding: 25px !important;
    width: 148mm !important;
    height: 210mm !important;
    box-sizing: border-box;
  }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var productNum = <?= json_encode($product['product_number']) ?>;
    
    // Generate QR
    new QRCode(document.getElementById("qr-code-container"), {
        text: productNum,
        width: 250,
        height: 250,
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
