<?php
/**
 * ProShell ERP – Paper Roll Registry
 * Admin only.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ...WORKER_ROLES]);

$pageTitle   = 'Paper Roll Registry';
$currentPage = 'rolls';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));

$db = getDB();

// Handle search
$search = $_GET['search'] ?? '';
$whereClause = '';
$params = [];

if ($search !== '') {
    $whereClause = "WHERE roll_number LIKE :search OR paper_details LIKE :search";
    $params['search'] = '%' . $search . '%';
}

$stmt = $db->prepare("SELECT * FROM paper_rolls $whereClause ORDER BY id DESC");
$stmt->execute($params);
$rolls = $stmt->fetchAll();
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
          <div class="page-title">Paper Roll Registry</div>
          <div class="page-subtitle">Manage incoming paper rolls</div>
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
      
      <?php if (isset($_GET['success'])): ?>
      <div class="alert alert-success" style="margin-bottom:24px;">
        <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
        <div>
          <strong>Success!</strong> &nbsp;·&nbsp;
          Roll <strong><?= e($_GET['success']) ?></strong> was created successfully.
        </div>
      </div>
      <?php endif; ?>

      <?php if (isset($_GET['updated'])): ?>
      <div class="alert alert-success" style="margin-bottom:24px;">
        <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
        <div>
          <strong>Success!</strong> &nbsp;·&nbsp;
          Roll <strong><?= e($_GET['updated']) ?></strong> was updated successfully.
        </div>
      </div>
      <?php endif; ?>

      <div class="card fade-in-up">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
          <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search Roll Number or Details..." class="form-input" style="width:300px;">
            <button type="submit" class="btn btn-primary" style="padding: 8px 16px;"><i class="bi bi-search"></i> Search</button>
            <?php if ($search !== ''): ?>
              <a href="index.php" class="btn btn-secondary" style="padding: 8px 16px;">Clear</a>
            <?php endif; ?>
          </form>
          <a href="add.php" class="btn btn-primary" style="padding: 8px 16px;"><i class="bi bi-plus-circle"></i> Add New Roll</a>
        </div>
        
        <div class="card-body">
          <?php if (empty($rolls)): ?>
            <div style="text-align:center; padding: 40px; color: #64748b;">
              <i class="bi bi-inboxes" style="font-size:48px; color: #cbd5e1; margin-bottom: 16px; display:block;"></i>
              <p>No paper rolls found.</p>
            </div>
          <?php else: ?>
            <div style="overflow-x:auto;">
              <table style="width:100%; border-collapse:collapse; min-width: 800px;">
                <thead>
                  <tr style="border-bottom: 2px solid #e2e8f0; text-align:left;">
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Roll Number</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Details</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Deckle</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">GSM</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">BF</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Weight</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Color</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Date</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($rolls as $roll): ?>
                  <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 12px; font-size:0.875rem; font-weight:600; color:#0f172a;"><?= e($roll['roll_number']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569; max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= e($roll['paper_details']) ?>"><?= e($roll['paper_details']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['deckle_size']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['gsm']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['bf']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['weight']) ?> kg</td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;">
                      <?php
                      $colorBadge = match($roll['color']) {
                        'Natural' => 'background:#fef3c7; color:#b45309;',
                        'Golden' => 'background:#fef08a; color:#854d0e;',
                        'White' => 'background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;',
                        default => 'background:#f1f5f9; color:#475569;'
                      };
                      ?>
                      <span style="display:inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; <?= $colorBadge ?>">
                        <?= e($roll['color']) ?>
                      </span>
                    </td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= date('d M Y', strtotime($roll['created_at'])) ?></td>
                    <td style="padding: 12px; font-size:0.875rem;">
                      <a href="edit.php?id=<?= $roll['id'] ?>" class="btn btn-secondary" style="padding: 4px 8px; font-size: 0.75rem;">
                        <i class="bi bi-pencil"></i> View/Edit
                      </a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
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
