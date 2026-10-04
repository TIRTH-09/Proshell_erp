<?php
/**
 * ProShell ERP – Register New Paper Roll
 *
 * Handles GET (show form) and POST (save roll).
 * System Roll Number is generated server-side – never entered by user.
 * Format: DD-MM-YY-SEQ  e.g. 29-09-26-001
 *
 * Duplicate prevention:
 *   1. SELECT MAX(seq) … FOR UPDATE / advisory lock before insert.
 *   2. UNIQUE KEY uq_system_roll_number at DB level is the final guard.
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

$pageTitle   = 'Register New Roll';
$currentPage = 'rolls';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

// ─── Roll Number Generator ────────────────────────────────────────────────────
/**
 * Generate the next System Roll Number for today's date.
 *
 * Steps:
 *   1. Open transaction.
 *   2. Find the highest existing sequence for today using
 *      LIKE 'DD-MM-YY-%' with a LOCK IN SHARE MODE to block
 *      concurrent inserts from seeing stale data.
 *   3. Compute next = max + 1.
 *   4. Return the candidate – the UNIQUE constraint is the last safety net.
 *
 * @param  PDO    $db
 * @param  string $today  Date string Y-m-d (defaults to current date)
 * @return string  e.g. "29-09-26-001"
 */
function generateSystemRollNumber(PDO $db, string $today = ''): string
{
    if ($today === '') $today = date('Y-m-d');

    // Build the prefix:  DD-MM-YY
    $d  = date('d', strtotime($today));
    $m  = date('m', strtotime($today));
    $y2 = date('y', strtotime($today));   // 2-digit year
    $prefix = "{$d}-{$m}-{$y2}-";        // e.g. "29-09-26-"

    // Find the max sequence already used today (lock to serialise concurrency)
    $stmt = $db->prepare(
        "SELECT MAX(CAST(SUBSTRING_INDEX(system_roll_number, '-', -1) AS UNSIGNED)) AS max_seq
         FROM   paper_rolls
         WHERE  system_roll_number LIKE :prefix
         FOR UPDATE"
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $row    = $stmt->fetch();
    $maxSeq = (int) ($row['max_seq'] ?? 0);
    $nextSeq = $maxSeq + 1;

    return $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
}

// ─── POST Handler ─────────────────────────────────────────────────────────────
$errors   = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // Collect
    $formData = [
        'supplier_name'        => trim($_POST['supplier_name']       ?? ''),
        'invoice_date'         => trim($_POST['invoice_date']        ?? ''),
        'gsm'                  => trim($_POST['gsm']                 ?? ''),
        'bf'                   => trim($_POST['bf']                  ?? ''),
        'deckle_size'          => trim($_POST['deckle_size']         ?? ''),
        'gross_weight'         => trim($_POST['gross_weight']        ?? ''),
        'supplier_reel_number' => trim($_POST['supplier_reel_number'] ?? ''),
        'type_of_paper'        => trim($_POST['type_of_paper']        ?? ''),
        'note'                 => trim($_POST['note']                ?? ''),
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
            $db = getDB();
            $db->beginTransaction();

            $rollNumber = generateSystemRollNumber($db);

            $stmt = $db->prepare(
                "INSERT INTO paper_rolls
                     (system_roll_number, supplier_name, invoice_date,
                      gsm, bf, deckle_size, gross_weight, type_of_paper, current_remaining_weight, stock_status,
                      supplier_reel_number, note)
                 VALUES
                     (:srn, :supplier, :inv_date,
                      :gsm, :bf, :deckle, :gross_wt, :type_of_paper, :curr_wt, 'AVAILABLE',
                      :reel_no, :note)"
            );
            $stmt->execute([
                ':srn'      => $rollNumber,
                ':supplier' => $formData['supplier_name'],
                ':inv_date' => $formData['invoice_date'],
                ':gsm'      => (float)$formData['gsm'],
                ':bf'       => (float)$formData['bf'],
                ':deckle'   => $formData['deckle_size'],
                ':gross_wt' => (float)$formData['gross_weight'],
                ':type_of_paper' => $formData['type_of_paper'],
                ':curr_wt'  => (float)$formData['gross_weight'],
                ':reel_no'  => $formData['supplier_reel_number'],
                ':note'     => $formData['note'] !== '' ? $formData['note'] : null,
            ]);

            $newId = (int) $db->lastInsertId();
            $db->commit();

            // Redirect to view page with success message
            $msg = urlencode("Roll {$rollNumber} registered successfully.");
            header('Location: ' . BASE_URL . '/views/rolls/view.php?id=' . $newId . '&success=' . $msg);
            exit;

        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            error_log('[Register Roll] ' . $e->getMessage());

            // SQLSTATE 23000 = unique constraint violation
            if ($e->getCode() === '23000') {
                $errors['_general'] = 'A roll with that System Roll Number already exists. Please try again.';
            } else {
                $errors['_general'] = 'A database error occurred. Please try again.';
            }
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
          <div class="page-title">Register New Roll</div>
          <div class="page-subtitle">
            <a href="<?= BASE_URL ?>/views/rolls/index.php" style="color:var(--text-muted);">
              Paper Roll Registry
            </a>
            &nbsp;/&nbsp; New Roll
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

        <!-- Form Card -->
        <div class="card fade-in-up" style="max-width:720px; width:100%;">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-plus-circle" style="color:var(--accent);margin-right:6px;"></i>
              Roll Registration
            </span>
            <span class="text-muted text-sm">System Roll Number is generated automatically</span>
          </div>
          <div class="card-body">

            <!-- System Roll Number info box -->
            <div class="roll-number-info-box">
              <div class="roll-number-info-icon"><i class="bi bi-info-circle"></i></div>
              <div>
                <strong>System Roll Number</strong> — auto-generated on save.<br>
                <span class="text-muted text-sm">Format: DD-MM-YY-001 &nbsp;(e.g. <?= date('d-m-y') ?>-001)</span>
              </div>
            </div>

            <form method="POST" action="" id="register-form" novalidate>
              <?= csrfField() ?>

              <div class="grid-2">
                <!-- Supplier Name -->
                <div class="form-group <?= isset($errors['supplier_name']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="supplier_name">
                    Supplier Name <span class="required-star">*</span>
                  </label>
                  <input type="text" id="supplier_name" name="supplier_name"
                         class="form-control <?= isset($errors['supplier_name']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['supplier_name'] ?? '') ?>"
                         placeholder="e.g. ABC Paper Mills"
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
                         value="<?= e($formData['invoice_date'] ?? '') ?>"
                         required>
                  <?php if (isset($errors['invoice_date'])): ?>
                    <div class="form-error"><?= e($errors['invoice_date']) ?></div>
                  <?php endif; ?>
                </div>
              </div><!-- /grid-2 -->

              <div class="grid-3">
                <!-- GSM -->
                <div class="form-group <?= isset($errors['gsm']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="gsm">
                    GSM <span class="required-star">*</span>
                  </label>
                  <input type="number" id="gsm" name="gsm"
                         class="form-control <?= isset($errors['gsm']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['gsm'] ?? '') ?>"
                         placeholder="e.g. 150" min="0.01" step="any" required>
                  <?php if (isset($errors['gsm'])): ?>
                    <div class="form-error"><?= e($errors['gsm']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- BF -->
                <div class="form-group <?= isset($errors['bf']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="bf">
                    BF (Bursting Factor) <span class="required-star">*</span>
                  </label>
                  <input type="number" id="bf" name="bf"
                         class="form-control <?= isset($errors['bf']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['bf'] ?? '') ?>"
                         placeholder="e.g. 18" min="0.01" step="any" required>
                  <?php if (isset($errors['bf'])): ?>
                    <div class="form-error"><?= e($errors['bf']) ?></div>
                  <?php endif; ?>
                </div>

                <!-- Gross Weight -->
                <div class="form-group <?= isset($errors['gross_weight']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="gross_weight">
                    Gross Roll Weight (kg) <span class="required-star">*</span>
                  </label>
                  <input type="number" id="gross_weight" name="gross_weight"
                         class="form-control <?= isset($errors['gross_weight']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['gross_weight'] ?? '') ?>"
                         placeholder="e.g. 250" min="0.01" step="any" required>
                  <?php if (isset($errors['gross_weight'])): ?>
                    <div class="form-error"><?= e($errors['gross_weight']) ?></div>
                  <?php endif; ?>
                </div>
              </div><!-- /grid-3 -->

              <div class="grid-3">
                <!-- Deckle Size -->
                <div class="form-group <?= isset($errors['deckle_size']) ? 'form-group--error' : '' ?>">
                  <label class="form-label" for="deckle_size">
                    Deckle Size <span class="required-star">*</span>
                  </label>
                  <input type="text" id="deckle_size" name="deckle_size"
                         class="form-control <?= isset($errors['deckle_size']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['deckle_size'] ?? '') ?>"
                         placeholder="e.g. 170" maxlength="50" required>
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
                  <label class="form-label" for="supplier_reel_number">
                    Supplier Reel Number <span class="required-star">*</span>
                  </label>
                  <input type="text" id="supplier_reel_number" name="supplier_reel_number"
                         class="form-control <?= isset($errors['supplier_reel_number']) ? 'form-control--error' : '' ?>"
                         value="<?= e($formData['supplier_reel_number'] ?? '') ?>"
                         placeholder="e.g. SR-45871" maxlength="100" required>
                  <?php if (isset($errors['supplier_reel_number'])): ?>
                    <div class="form-error"><?= e($errors['supplier_reel_number']) ?></div>
                  <?php endif; ?>
                </div>
              </div><!-- /grid-3 -->

              <!-- Note -->
              <div class="form-group">
                <label class="form-label" for="note">
                  Note <span class="text-muted" style="font-weight:400;">(optional)</span>
                </label>
                <textarea id="note" name="note" class="form-control"
                          rows="3" maxlength="1000"
                          placeholder="Any optional notes about this roll …"><?= e($formData['note'] ?? '') ?></textarea>
              </div>

              <!-- Actions -->
              <div class="form-actions">
                <a href="<?= BASE_URL ?>/views/rolls/index.php" class="btn btn-secondary">
                  <i class="bi bi-arrow-left"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary" id="register-btn">
                  <i class="bi bi-check-lg"></i>
                  <span class="btn-text">Register Roll</span>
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
  var form = document.getElementById('register-form');
  var btn  = document.getElementById('register-btn');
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
