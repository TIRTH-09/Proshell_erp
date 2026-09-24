<?php
/**
 * ProShell ERP – Edit Paper Roll
 * Admin only.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ...WORKER_ROLES]);

$pageTitle   = 'Edit Paper Roll';
$currentPage = 'rolls';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));

$db = getDB();
$error = '';

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id = :id");
$stmt->execute(['id' => $id]);
$roll = $stmt->fetch();

if (!$roll) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    $paperDetails = trim($_POST['paper_details'] ?? '');
    $deckleSize   = trim($_POST['deckle_size'] ?? '');
    $gsm          = trim($_POST['gsm'] ?? '');
    $bf           = trim($_POST['bf'] ?? '');
    $weight       = trim($_POST['weight'] ?? '');
    $color        = $_POST['color'] ?? '';
    
    $allowedColors = ['Natural', 'Golden', 'White'];

    if ($paperDetails === '' || $deckleSize === '' || $gsm === '' || $bf === '' || $weight === '' || $color === '') {
        $error = 'All fields are required.';
    } elseif (!is_numeric($gsm) || !is_numeric($bf) || !is_numeric($weight)) {
        $error = 'GSM, BF, and Weight must be valid numbers.';
    } elseif (!in_array($color, $allowedColors, true)) {
        $error = 'Invalid color selected.';
    } else {
        try {
            $updateStmt = $db->prepare("
                UPDATE paper_rolls
                SET paper_details = :paper_details,
                    deckle_size = :deckle_size,
                    gsm = :gsm,
                    bf = :bf,
                    weight = :weight,
                    color = :color
                WHERE id = :id
            ");
            
            $updateStmt->execute([
                'paper_details' => $paperDetails,
                'deckle_size'   => $deckleSize,
                'gsm'           => $gsm,
                'bf'            => $bf,
                'weight'        => $weight,
                'color'         => $color,
                'id'            => $id,
            ]);

            // Redirect on success
            header('Location: index.php?updated=' . urlencode($roll['roll_number']));
            exit;

        } catch (Exception $e) {
            $error = 'An error occurred while updating the roll. Please try again.';
            error_log('[ProShell ERP] Edit Roll Error: ' . $e->getMessage());
        }
    }
}
?>
<?php include __DIR__ . '/../../layout/header.php'; ?>

<div class="app-shell">
  <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Edit Paper Roll</div>
          <div class="page-subtitle">Update details for <?= e($roll['roll_number']) ?></div>
        </div>
      </div>
      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge">Administrator</span>
        </div>
      </div>
    </header>

    <main class="page-content" id="main-content">
      
      <div class="card fade-in-up" style="max-width: 800px;">
        <div class="card-header">
          <span class="card-title">
            <i class="bi bi-pencil" style="margin-right:6px;color:#3b82f6;"></i>
            Roll Information
          </span>
        </div>
        <div class="card-body">
          
          <?php if ($error): ?>
          <div class="alert alert-error" style="margin-bottom: 24px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 8px;">
            <i class="bi bi-exclamation-triangle-fill" style="margin-right:8px;"></i> <?= e($error) ?>
          </div>
          <?php endif; ?>

          <form method="POST" action="edit.php?id=<?= e($id) ?>">
            <div style="margin-bottom: 16px;">
              <label style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">Roll Number</label>
              <input type="text" value="<?= e($roll['roll_number']) ?>" class="form-input" disabled style="background-color: #f1f5f9; color: #94a3b8; cursor: not-allowed; width: 100%;">
              <div style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">The Roll Number is permanent and cannot be changed.</div>
            </div>

            <div style="margin-bottom: 16px;">
              <label for="paper_details" style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">Paper Details</label>
              <input type="text" id="paper_details" name="paper_details" value="<?= isset($_POST['paper_details']) ? e($_POST['paper_details']) : e($roll['paper_details']) ?>" class="form-input" required style="width: 100%;">
            </div>

            <div class="grid-2" style="margin-bottom: 16px;">
              <div>
                <label for="deckle_size" style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">Deckle Size</label>
                <input type="text" id="deckle_size" name="deckle_size" value="<?= isset($_POST['deckle_size']) ? e($_POST['deckle_size']) : e($roll['deckle_size']) ?>" class="form-input" required style="width: 100%;">
              </div>
              <div>
                <label for="gsm" style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">GSM</label>
                <input type="number" step="0.01" id="gsm" name="gsm" value="<?= isset($_POST['gsm']) ? e($_POST['gsm']) : (float)$roll['gsm'] ?>" class="form-input" required style="width: 100%;">
              </div>
            </div>

            <div class="grid-2" style="margin-bottom: 16px;">
              <div>
                <label for="bf" style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">Bursting Factor (BF)</label>
                <input type="number" step="0.01" id="bf" name="bf" value="<?= isset($_POST['bf']) ? e($_POST['bf']) : (float)$roll['bf'] ?>" class="form-input" required style="width: 100%;">
              </div>
              <div>
                <label for="weight" style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">Weight (kg)</label>
                <input type="number" step="0.01" id="weight" name="weight" value="<?= isset($_POST['weight']) ? e($_POST['weight']) : (float)$roll['weight'] ?>" class="form-input" required style="width: 100%;">
              </div>
            </div>

            <div style="margin-bottom: 24px;">
              <label for="color" style="display:block; margin-bottom: 6px; font-weight: 600; font-size: 0.875rem; color: #475569;">Color</label>
              <?php $selectedColor = isset($_POST['color']) ? $_POST['color'] : $roll['color']; ?>
              <select id="color" name="color" class="form-input" required style="width: 100%; background-color: white;">
                <option value="">Select a color</option>
                <option value="Natural" <?= ($selectedColor === 'Natural') ? 'selected' : '' ?>>Natural</option>
                <option value="Golden" <?= ($selectedColor === 'Golden') ? 'selected' : '' ?>>Golden</option>
                <option value="White" <?= ($selectedColor === 'White') ? 'selected' : '' ?>>White</option>
              </select>
            </div>

            <div style="display: flex; gap: 12px;">
              <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">Update Paper Roll</button>
              <a href="index.php" class="btn btn-secondary" style="padding: 10px 24px;">Cancel</a>
            </div>
          </form>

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

<?php include __DIR__ . '/../../layout/footer.php'; ?>
