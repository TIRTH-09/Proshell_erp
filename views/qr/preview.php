<?php
/**
 * ProShell ERP – QR Labels Preview & Print
 *
 * Dedicated page for previewing and printing selected QR labels.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'Print QR Labels';
$currentPage = 'qr';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$companyName = APP_NAME;

// 1. Validate input
$rollIds = $_POST['roll_ids'] ?? [];
if (!is_array($rollIds) || empty($rollIds)) {
    // No rolls selected, redirect back to selection
    header('Location: ' . BASE_URL . '/views/qr/index.php');
    exit;
}

// 2. Fetch selected rolls from DB securely
$db = getDB();
$selectedRollsData = [];

// Prepare query for fetching one by one, or use IN. Since we want to preserve 
// duplicate selections (if the user selected the same roll multiple times),
// we should fetch the unique list of rolls first, then map them back.
$uniqueIds = array_unique(array_filter($rollIds, 'is_numeric'));
if (empty($uniqueIds)) {
    header('Location: ' . BASE_URL . '/views/qr/index.php');
    exit;
}

$placeholders = implode(',', array_fill(0, count($uniqueIds), '?'));
$stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id IN ($placeholders)");
$stmt->execute(array_values($uniqueIds));
$rollsFromDb = $stmt->fetchAll();

// Map by ID for easy lookup
$rollsById = [];
foreach ($rollsFromDb as $r) {
    $rollsById[$r['id']] = $r;
}

// Rebuild the selected list maintaining the exact requested order and duplicates
foreach ($rollIds as $id) {
    if (isset($rollsById[$id])) {
        $selectedRollsData[] = $rollsById[$id];
    }
}

if (empty($selectedRollsData)) {
    header('Location: ' . BASE_URL . '/views/qr/index.php');
    exit;
}
?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<!-- QRCode.js library -->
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
          <div class="page-title">Print QR Labels</div>
          <div class="page-subtitle">Preview and print A4 label sheets</div>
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
        <a href="<?= BASE_URL ?>/views/qr/index.php" class="btn btn-outline">
          <i class="bi bi-arrow-left"></i> Back to Selection
        </a>
      </div>

      <div class="qr-preview-section fade-in-up" id="qr-preview-section">
        <div class="card">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-file-earmark-text" style="color:var(--accent);margin-right:6px;"></i>
              A4 Print Preview
            </span>
            <div class="qr-preview-actions">
              <span class="text-muted text-sm" id="page-info-label"></span>
              <button type="button" class="btn btn-primary" id="qr-print-btn">
                <i class="bi bi-printer"></i> Print Labels
              </button>
            </div>
          </div>
          <div class="card-body qr-preview-body">
            <div class="qr-a4-scroll-container" id="qr-a4-container"></div>
          </div>
        </div>
      </div>
    </main>

    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>
  </div>
</div>

<div class="qr-print-area" id="qr-print-area"></div>

<script>
(function () {
  'use strict';

  var COMPANY_NAME = <?= json_encode($companyName) ?>;
  var LABELS_PER_PAGE = 4;
  var selectedRolls = <?= json_encode($selectedRollsData) ?>;

  var a4Container = document.getElementById('qr-a4-container');
  var printArea = document.getElementById('qr-print-area');
  var printBtn = document.getElementById('qr-print-btn');
  var pageInfoLabel = document.getElementById('page-info-label');

  function init() {
    generateLabels();
  }

  function generateLabels() {
    a4Container.innerHTML = '';
    printArea.innerHTML = '';

    var totalPages = Math.ceil(selectedRolls.length / LABELS_PER_PAGE);
    pageInfoLabel.textContent = totalPages + ' page' + (totalPages !== 1 ? 's' : '') + ' · ' + selectedRolls.length + ' label' + (selectedRolls.length !== 1 ? 's' : '');

    for (var page = 0; page < totalPages; page++) {
      var a4Screen = createA4Page(page, false);
      a4Container.appendChild(a4Screen);

      var a4Print = createA4Page(page, true);
      printArea.appendChild(a4Print);
    }
  }

  function createA4Page(pageIndex, forPrint) {
    var prefix = forPrint ? 'print' : 'screen';
    var a4 = document.createElement('div');
    a4.className = 'qr-a4-page';
    if (forPrint) a4.classList.add('qr-a4-page--print');

    var labelGrid = document.createElement('div');
    labelGrid.className = 'qr-label-grid';

    var startIdx = pageIndex * LABELS_PER_PAGE;
    var endIdx   = Math.min(startIdx + LABELS_PER_PAGE, selectedRolls.length);

    for (var i = startIdx; i < endIdx; i++) {
      var label = createLabel(selectedRolls[i], prefix + '-' + i);
      labelGrid.appendChild(label);
    }

    var remaining = LABELS_PER_PAGE - (endIdx - startIdx);
    for (var j = 0; j < remaining; j++) {
      var empty = document.createElement('div');
      empty.className = 'qr-label qr-label--empty';
      labelGrid.appendChild(empty);
    }

    a4.appendChild(labelGrid);
    return a4;
  }

  function createLabel(roll, qrId) {
    var label = document.createElement('div');
    label.className = 'qr-label';

    var header = document.createElement('div');
    header.className = 'qr-label-company';
    header.textContent = COMPANY_NAME;

    var body = document.createElement('div');
    body.className = 'qr-label-body';

    var qrWrap = document.createElement('div');
    qrWrap.className = 'qr-label-qr';

    var qrDiv = document.createElement('div');
    qrDiv.className = 'qr-label-qr-code';
    qrDiv.id = 'qr-' + qrId;
    qrWrap.appendChild(qrDiv);

    var qrCaption = document.createElement('div');
    qrCaption.className = 'qr-label-qr-caption';
    qrCaption.textContent = roll.system_roll_number;
    qrWrap.appendChild(qrCaption);

    var info = document.createElement('div');
    info.className = 'qr-label-info';

    var infoGrid = document.createElement('div');
    infoGrid.className = 'qr-label-info-grid';

    function createField(lbl, val, isFull) {
      var row = document.createElement('div');
      row.className = 'qr-label-row' + (isFull ? ' qr-label-row--full' : '');
      row.innerHTML = '<span class="qr-label-field">' + escHtml(lbl) + '</span> ' +
                      '<span class="qr-label-value">' + escHtml(val) + '</span>';
      return row;
    }

    infoGrid.appendChild(createField('Supplier:', roll.supplier_name, true));
    infoGrid.appendChild(createField('Invoice Date:', roll.invoice_date, true));
    infoGrid.appendChild(createField('Type of Paper:', roll.type_of_paper || '—', true));
    infoGrid.appendChild(createField('GSM:', roll.gsm));
    infoGrid.appendChild(createField('BF:', roll.bf));
    infoGrid.appendChild(createField('Deckle:', roll.deckle_size));
    infoGrid.appendChild(createField('Gross Wt:', roll.gross_weight + ' kg'));
    infoGrid.appendChild(createField('Supplier Reel No.:', roll.supplier_reel_number, true));
    
    if (roll.note && roll.note.trim() !== '') {
      infoGrid.appendChild(createField('Note:', roll.note, true));
    }

    info.appendChild(infoGrid);
    body.appendChild(qrWrap);
    body.appendChild(info);
    label.appendChild(header);
    label.appendChild(body);

    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        var el = document.getElementById('qr-' + qrId);
        if (el) {
          new QRCode(el, {
            text:         roll.system_roll_number,
            width:        200,
            height:       200,
            colorDark:    '#000000',
            colorLight:   '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
          });
        }
      });
    });

    return label;
  }

  printBtn.addEventListener('click', function () {
    window.print();
  });

  function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
  }

  init();
})();
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
