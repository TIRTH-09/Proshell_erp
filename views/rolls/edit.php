<?php
/**
 * ProShell ERP – Edit Paper Roll
 *
 * Allows editing all business fields EXCEPT system_roll_number.
 * The System Roll Number is shown for reference but is NOT editable.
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

$pageTitle   = 'Edit Roll';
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

// ─── Load Roll ────────────────────────────────────────────────────────────────
try {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $roll = $stmt->fetch();
} catch (PDOException $e) {
    error_log('[Edit Roll load] ' . $e->getMessage());
    $roll = null;
}

if (!$roll) {
    header('Location: ' . BASE_URL . '/views/rolls/index.php?error=' . urlencode('Roll not found.'));
    exit;
}

$pageTitle = 'Edit Roll ' . $roll['system_roll_number'];
$errors   = [];
$formData = [];

// ─── POST: Save changes ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $formData = [
        'supplier_name'        => trim($_POST['supplier_name']        ?? ''),
        'invoice_date'         => trim($_POST['invoice_date']         ?? ''),
        'gsm'                  => trim($_POST['gsm']                  ?? ''),
        'bf'                   => trim($_POST['bf']                   ?? ''),
        'deckle_size'          => trim($_POST['deckle_size']          ?? ''),
        'gross_weight'         => trim($_POST['gross_weight']         ?? ''),
        'supplier_reel_number' => trim($_POST['supplier_reel_number'] ?? ''),
        'type_of_paper'        => trim($_POST['type_of_paper']        ?? ''),
        'note'                 => trim($_POST['note']                 ?? ''),
    ];

    // Validate required text fields
    if ($formData['supplier_name'] === '') {
        $errors['supplier_name'] = 'Supplier Name is required.';
    }
    if ($formData['invoice_date'] === '') {
        $errors['invoice_date'] = 'Invoice Date is required.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $formData['invoice_date'])) {
        $errors['invoice_date'] = 'Invoice Date must be a valid date.';
    }
    if ($formData['supplier_reel_number'] === '') {
        $errors['supplier_reel_number'] = 'Supplier Reel Number is required.';
    }
    if ($formData['deckle_size'] === '') {
        $errors['deckle_size'] = 'Deckle Size is required.';
    }
    if ($formData['type_of_paper'] === '') {
        $errors['type_of_paper'] = 'Type of Paper is required.';
    } elseif (!in_array($formData['type_of_paper'], ['Natural', 'Golden', 'White'], true)) {
        $errors['type_of_paper'] = 'Invalid Type of Paper selected.';
    }

    // Validate numeric fields
    $numericChecks = [
        'gsm'          => ['label' => 'GSM',              'value' => $formData['gsm']],
        'bf'           => ['label' => 'BF (Bursting Factor)', 'value' => $formData['bf']],
        'gross_weight' => ['label' => 'Gross Roll Weight','value' => $formData['gross_weight']],
    ];
    foreach ($numericChecks as $field => $info) {
        $val = $info['value'];
        if ($val === '') {
            $errors[$field] = $info['label'] . ' is required.';
        } elseif (!is_numeric($val)) {
            $errors[$field] = $info['label'] . ' must be a number.';
        } elseif ((float)$val <= 0) {
            $errors[$field] = $info['label'] . ' must be greater than zero.';
        }
    }

    // ── Save if valid ─────────────────────────────────────────────────────────
    if (empty($errors)) {
        try {
            $stmt = $db->prepare(
                "UPDATE paper_rolls SET
                     supplier_name        = :supplier,
                     invoice_date         = :inv_date,
                     gsm                  = :gsm,
                     bf                   = :bf,
                     deckle_size          = :deckle,
                     gross_weight         = :gross_wt,
                     type_of_paper        = :type_of_paper,
                     supplier_reel_number = :reel_no,
                     note                 = :note
                 WHERE id = :id"
            );
            $stmt->execute([
                ':supplier' => $formData['supplier_name'],
                ':inv_date' => $formData['invoice_date'],
                ':gsm'      => (float)$formData['gsm'],
                ':bf'       => (float)$formData['bf'],
                ':deckle'   => $formData['deckle_size'],
                ':gross_wt' => (float)$formData['gross_weight'],
                ':type_of_paper' => $formData['type_of_paper'],
                ':reel_no'  => $formData['supplier_reel_number'],
                ':note'     => $formData['note'] !== '' ? $formData['note'] : null,
                ':id'       => $id,
            ]);

            $msg = urlencode('Roll ' . $roll['system_roll_number'] . ' updated successfully.');
            header('Location: ' . BASE_URL . '/views/rolls/view.php?id=' . $id . '&success=' . $msg);
            exit;

        } catch (PDOException $e) {
            error_log('[Edit Roll save] ' . $e->getMessage());
            $errors['_general'] = 'A database error occurred. Please try again.';
        }
    }
} else {
    // Pre-populate form with existing values
    $formData = [
        'supplier_name'        => $roll['supplier_name'],
        'invoice_date'         => $roll['invoice_date'],
        'gsm'                  => rtrim(rtrim(number_format((float)$roll['gsm'], 2), '0'), '.'),
        'bf'                   => rtrim(rtrim(number_format((float)$roll['bf'], 2), '0'), '.'),
        'deckle_size'          => $roll['deckle_size'],
        'gross_weight'         => rtrim(rtrim(number_format((float)$roll['gross_weight'], 2), '0'), '.'),
        'type_of_paper'        => $roll['type_of_paper'] ?? '',
        'supplier_reel_number' => $roll['supplier_reel_number'],
        'note'                 => $roll['note'] ?? '',
    ];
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
          <div class="page-title">Edit Roll</div>
          <div class="page-subtitle">
            <a href="<?= BASE_URL ?>/views/rolls/index.php" style="color:var(--text-muted);">
              Paper Roll Registry
            </a>
            &nbsp;/&nbsp;
            <a href="<?= BASE_URL ?>/views/rolls/view.php?id=<?= $id ?>" style="color:var(--text-muted);">
              <?= e($roll['system_roll_number']) ?>
            </a>
            &nbsp;/&nbsp; Edit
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

      <?php if (!empty($errors['_general'])): ?>
      <div class="alert alert-error">
        <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
        <div><?= e($errors['_general']) ?></div>
      </div>
      <?php endif; ?>

      <div class="form-page-layout">
        <div class="card fade-in-up" style="max-width:720px; width:100%;">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-pencil" style="color:var(--accent);margin-right:6px;"></i>
              Edit Roll Details
            </span>
            <!-- System Roll Number display (read-only) -->
            <div class="roll-number-readonly">
              <span class="roll-number-readonly-label">Roll No.</span>
              <span class="roll-number-badge"><?= e($roll['system_roll_number']) ?></span>
            </div>
          </div>
          <div class="card-body">

            <!-- System roll number locked notice -->
            <div class="roll-number-info-box roll-number-info-box--locked">
              <div class="roll-number-info-icon"><i class="bi bi-lock-fill"></i></div>
              <div>
                <strong>System Roll Number is permanent: <?= e($roll['system_roll_number']) ?></strong><br>
                <span class="text-muted text-sm">This number cannot be changed after registration.</span>
              </div>
            </div>

            <form method="POST" action="" id="edit-form" novalidate>
              <?= csrfField() ?>

              <div class="grid-2">
                <!-- Supplier Name -->
                <div class="form-group <?= isset($errors['supplier_name']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="supplier_name">
                    Supplier Name <span class="required-star">*</span>
                  </label>
                  <input type="text" id="supplier_name" name="supplier_name"
                         class="form-control <?= isset($errors['supplier_name']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['supplier_name']) ?>"
                         maxlength="150" required>
                  <?php if (isset($errors['supplier_name'])): ?>
                    <div class="form-error"><?= e($errors['supplier_name']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- Invoice Date -->
                <div class="form-group <?= isset($errors['invoice_date']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="invoice_date">
                    Invoice Date <span class="required-star">*</span>
                  </label>
                  <input type="date" id="invoice_date" name="invoice_date"
                         class="form-control <?= isset($errors['invoice_date']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['invoice_date']) ?>" required>
                  <?php if (isset($errors['invoice_date'])): ?>
                    <div class="form-error"><?= e($errors['invoice_date']) ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="grid-3">
                <!-- GSM -->
                <div class="form-group <?= isset($errors['gsm']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="gsm">GSM <span class="required-star">*</span></label>
                  <input type="number" id="gsm" name="gsm"
                         class="form-control <?= isset($errors['gsm']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['gsm']) ?>"
                         min="0.01" step="any" required>
                  <?php if (isset($errors['gsm'])): ?>
                    <div class="form-error"><?= e($errors['gsm']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- BF -->
                <div class="form-group <?= isset($errors['bf']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="bf">BF (Bursting Factor) <span class="required-star">*</span></label>
                  <input type="number" id="bf" name="bf"
                         class="form-control <?= isset($errors['bf']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['bf']) ?>"
                         min="0.01" step="any" required>
                  <?php if (isset($errors['bf'])): ?>
                    <div class="form-error"><?= e($errors['bf']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- Gross Weight -->
                <div class="form-group <?= isset($errors['gross_weight']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="gross_weight">Gross Roll Weight (kg) <span class="required-star">*</span></label>
                  <input type="number" id="gross_weight" name="gross_weight"
                         class="form-control <?= isset($errors['gross_weight']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['gross_weight']) ?>"
                         min="0.01" step="any" required>
                  <?php if (isset($errors['gross_weight'])): ?>
                    <div class="form-error"><?= e($errors['gross_weight']) ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="grid-3">
                <!-- Deckle Size -->
                <div class="form-group <?= isset($errors['deckle_size']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="deckle_size">Deckle Size <span class="required-star">*</span></label>
                  <input type="text" id="deckle_size" name="deckle_size"
                         class="form-control <?= isset($errors['deckle_size']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['deckle_size']) ?>"
                         maxlength="50" required>
                  <?php if (isset($errors['deckle_size'])): ?>
                    <div class="form-error"><?= e($errors['deckle_size']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- Type of Paper -->
                <div class="form-group <?= isset($errors['type_of_paper']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="type_of_paper">
                    Type of Paper <span class="required-star">*</span>
                  </label>
                  <select id="type_of_paper" name="type_of_paper"
                          class="form-control <?= isset($errors['type_of_paper']) ? 'form-control--error' : '' ?>" required>
                    <option value="" disabled <?= empty($formData['type_of_paper']) ? 'selected' : '' ?>>Select type...</option>
                    <option value="Natural" <?= ($formData['type_of_paper'] ?? '') === 'Natural' ? 'selected' : '' ?>>Natural</option>
                    <option value="Golden" <?= ($formData['type_of_paper'] ?? '') === 'Golden' ? 'selected' : '' ?>>Golden</option>
                    <option value="White" <?= ($formData['type_of_paper'] ?? '') === 'White' ? 'selected' : '' ?>>White</option>
                  </select>
                  <?php if (isset($errors['type_of_paper'])): ?>
                    <div class="form-error"><?= e($errors['type_of_paper']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- Supplier Reel Number -->
                <div class="form-group <?= isset($errors['supplier_reel_number']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="supplier_reel_number">Supplier Reel Number <span class="required-star">*</span></label>
                  <input type="text" id="supplier_reel_number" name="supplier_reel_number"
                         class="form-control <?= isset($errors['supplier_reel_number']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['supplier_reel_number']) ?>"
                         maxlength="100" required>
                  <?php if (isset($errors['supplier_reel_number'])): ?>
                    <div class="form-error"><?= e($errors['supplier_reel_number']) ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Note -->
              <div class="form-group">
                <label class="form-label" for="note">
                  Note <span class="text-muted" style="font-weight:400;">(optional)</span>
                </label>
                <textarea id="note" name="note" class="form-control"
                          rows="3" maxlength="1000"><?= e($formData['note']) ?></textarea>
              </div>

              <!-- Actions -->
              <div class="form-actions">
                <a href="<?= BASE_URL ?>/views/rolls/view.php?id=<?= $id ?>" class="btn btn-secondary">
                  <i class="bi bi-x-lg"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary" id="save-btn">
                  <i class="bi bi-check-lg"></i>
                  <span class="btn-text">Save Changes</span>
                </button>
              </div>

            </form>
          </div><!-- /card-body -->
        </div><!-- /card -->
      </div><!-- /form-page-layout -->

    </main>

    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>

  </div><!-- /main-wrapper -->
</div><!-- /app-shell -->

<?php
$extraJs = <<<JS
<script>
(function(){
  var form = document.getElementById('edit-form');
  var btn  = document.getElementById('save-btn');
  if (form && btn) {
    form.addEventListener('submit', function(){
      btn.disabled = true;
      btn.querySelector('.btn-text').textContent = 'Saving …';
    });
  }
})();
</script>
JS;
?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
