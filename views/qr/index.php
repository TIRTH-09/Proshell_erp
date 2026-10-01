<?php
/**
 * ProShell ERP – QR Labels Generator (Paper Roll / Stock)
 *
 * Generates QR labels for existing registered paper rolls.
 * QR payload = System Roll Number (e.g. "29-09-26-001").
 *
 * Workflow:
 *   1. Search / select registered roll(s)
 *   2. Review roll information
 *   3. Generate QR codes
 *   4. Preview A4 sheet (2 col × 2 row = 4 labels per page)
 *   5. Print
 *
 * Access: Admin, Production 1, Production 2.
 * v1.4.0 – QR Labels module.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$pageTitle   = 'QR Labels';
$currentPage = 'qr';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

// Company name for label header
$companyName = APP_NAME;
?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<!-- QRCode.js library (client-side QR generation – davidshimjs) -->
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
          <div class="page-title">QR Labels</div>
          <div class="page-subtitle">Generate & print QR labels for paper rolls</div>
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

      <!-- ── Step 1: Search & Select Rolls ──────────────────── -->
      <div class="qr-search-section fade-in-up">
        <div class="card">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-search" style="color:var(--accent);margin-right:6px;"></i>
              Search & Select Rolls
            </span>
            <span class="text-muted text-sm" id="selected-count-badge">0 rolls selected</span>
          </div>
          <div class="card-body">
            <!-- Search Input -->
            <div class="qr-search-bar">
              <div class="input-group">
                <span class="input-icon"><i class="bi bi-search"></i></span>
                <input
                  type="text"
                  id="qr-search-input"
                  class="form-control"
                  placeholder="Search by System Roll No., Supplier, or Reel No. …"
                  autocomplete="off"
                >
              </div>
            </div>

            <!-- Available Rolls List -->
            <div class="qr-search-results" id="qr-search-results">
              <div class="qr-search-results-inner" id="qr-search-results-inner">
                <div class="qr-search-empty"><i class="bi bi-arrow-repeat spin-slow"></i> Loading rolls…</div>
              </div>
            </div>

            <!-- Selected Rolls List -->
            <div class="qr-selected-rolls" id="qr-selected-rolls" style="display:none;">
              <div class="qr-selected-header">
                <span class="qr-selected-title">
                  <i class="bi bi-check2-square"></i>
                  Selected Rolls
                </span>
                <button type="button" class="btn btn-outline btn-sm" id="qr-clear-all" title="Clear all selected rolls">
                  <i class="bi bi-x-lg"></i> Clear All
                </button>
              </div>
              <div class="qr-selected-list" id="qr-selected-list"></div>
            </div>

            <!-- Generate Button -->
            <div class="qr-generate-actions" id="qr-generate-actions" style="display:none;">
              <button type="button" class="btn btn-primary btn-lg" id="qr-generate-btn">
                <i class="bi bi-qr-code"></i>
                <span class="btn-text">Generate QR Labels</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Step 2: A4 Preview ─────────────────────────────── -->
      <div class="qr-preview-section fade-in-up fade-in-up-delay-1" id="qr-preview-section" style="display:none;">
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

  </div><!-- /main-wrapper -->
</div><!-- /app-shell -->

<!-- ═══════════════════════════════════════════════════════════
     PRINT-ONLY AREA – Hidden on screen, shown only in print
     ═══════════════════════════════════════════════════════════ -->
<div class="qr-print-area" id="qr-print-area"></div>

<?php
$searchUrl = BASE_URL . '/views/qr/search_rolls.php';
$extraJs = <<<JS
<script>
(function () {
  'use strict';

  // ── Config ──────────────────────────────────────────────────────────
  var COMPANY_NAME    = '{$companyName}';
  var SEARCH_URL      = '{$searchUrl}';
  var LABELS_PER_PAGE = 4; // 2×2 grid

  // ── DOM refs ────────────────────────────────────────────────────────
  var searchInput    = document.getElementById('qr-search-input');
  var searchResults  = document.getElementById('qr-search-results');
  var searchInner    = document.getElementById('qr-search-results-inner');
  var selectedPanel  = document.getElementById('qr-selected-rolls');
  var selectedList   = document.getElementById('qr-selected-list');
  var selectedBadge  = document.getElementById('selected-count-badge');
  var clearAllBtn    = document.getElementById('qr-clear-all');
  var genActions     = document.getElementById('qr-generate-actions');
  var genBtn         = document.getElementById('qr-generate-btn');
  var previewSection = document.getElementById('qr-preview-section');
  var a4Container    = document.getElementById('qr-a4-container');
  var printArea      = document.getElementById('qr-print-area');
  var printBtn       = document.getElementById('qr-print-btn');
  var pageInfoLabel  = document.getElementById('page-info-label');

  // ── State ───────────────────────────────────────────────────────────
  var selectedRolls = []; // Array of roll objects
  var searchTimer   = null;
  var currentSearchRolls = []; // Authoritative state for current search list

  // ── Search ──────────────────────────────────────────────────────────
  // Load ALL rolls immediately on page init
  doSearch('');

  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    var q = this.value.trim();
    searchTimer = setTimeout(function () { doSearch(q); }, 300);
  });

  function doSearch(q) {
    fetch(SEARCH_URL + '?q=' + encodeURIComponent(q))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        currentSearchRolls = data;
        renderSearchResults(data);
      })
      .catch(function (err) {
        console.error('Search error:', err);
      });
  }

  function renderSearchResults(rolls) {
    searchInner.innerHTML = '';
    if (rolls.length === 0) {
      var isSearch = searchInput.value.trim() !== '';
      searchInner.innerHTML = '<div class="qr-search-empty"><i class="bi bi-inbox"></i> ' +
        (isSearch ? 'No rolls match your search' : 'No paper rolls registered yet') +
        '</div>';
      return;
    }

    rolls.forEach(function (roll) {
      var isSelected = selectedRolls.some(function (r) { return r.id === roll.id; });
      var item = document.createElement('div');
      item.className = 'qr-search-item' + (isSelected ? ' qr-search-item--selected' : '');
      item.setAttribute('data-roll-id', roll.id);
      item.innerHTML =
        '<div class="qr-search-item-left">' +
          '<div class="qr-search-item-main">' +
            '<span class="roll-number-badge">' + escHtml(roll.system_roll_number) + '</span>' +
            '<span class="qr-search-item-supplier">' + escHtml(roll.supplier_name) + '</span>' +
          '</div>' +
          '<div class="qr-search-item-details text-muted text-sm">' +
            escHtml(roll.gsm) + ' GSM &middot; BF ' + escHtml(roll.bf) +
            ' &middot; ' + escHtml(roll.deckle_size) +
            ' &middot; ' + escHtml(roll.gross_weight) + ' kg' +
            ' &middot; Reel: ' + escHtml(roll.supplier_reel_number) +
          '</div>' +
        '</div>' +
        '<div class="qr-search-item-right">' +
          (isSelected
            ? '<span class="badge badge-green"><i class="bi bi-check-lg"></i> Selected</span>'
            : '<button type="button" class="btn btn-outline btn-sm qr-add-btn"><i class="bi bi-plus-lg"></i> Add</button>'
          ) +
        '</div>';

      if (!isSelected) {
        item.querySelector('.qr-add-btn').addEventListener('click', function (e) {
          e.stopPropagation();
          addRoll(roll);
        });
      }

      searchInner.appendChild(item);
    });
  }


  // ── Selection Management ────────────────────────────────────────────
  function addRoll(roll) {
    // Allow same roll to be selected multiple times for multi-label printing
    selectedRolls.push(JSON.parse(JSON.stringify(roll)));
    updateSelectedUI();
    renderSearchResults(currentSearchRolls);
  }

  function removeRoll(index) {
    selectedRolls.splice(index, 1);
    updateSelectedUI();
    renderSearchResults(currentSearchRolls);
  }

  function clearAll() {
    selectedRolls = [];
    updateSelectedUI();
    renderSearchResults(currentSearchRolls);
    // Also hide preview
    previewSection.style.display = 'none';
    a4Container.innerHTML = '';
    printArea.innerHTML   = '';
  }

  clearAllBtn.addEventListener('click', clearAll);

  function updateSelectedUI() {
    var count = selectedRolls.length;
    selectedBadge.textContent = count + ' roll' + (count !== 1 ? 's' : '') + ' selected';

    if (count === 0) {
      selectedPanel.style.display = 'none';
      genActions.style.display    = 'none';
      return;
    }

    selectedPanel.style.display = '';
    genActions.style.display    = '';

    selectedList.innerHTML = '';
    selectedRolls.forEach(function (roll, idx) {
      var row = document.createElement('div');
      row.className = 'qr-selected-item';
      row.innerHTML =
        '<div class="qr-selected-item-info">' +
          '<span class="qr-selected-item-num">' +
            '<span class="qr-selected-position">' + (idx + 1) + '</span>' +
            '<span class="roll-number-badge">' + escHtml(roll.system_roll_number) + '</span>' +
          '</span>' +
          '<span class="text-muted text-sm">' + escHtml(roll.supplier_name) + ' · ' + escHtml(roll.deckle_size) + ' · ' + escHtml(roll.gsm) + ' GSM · ' + escHtml(roll.gross_weight) + ' kg</span>' +
        '</div>' +
        '<button type="button" class="btn btn-outline btn-sm qr-remove-btn" title="Remove" data-idx="' + idx + '">' +
          '<i class="bi bi-x-lg"></i>' +
        '</button>';
      row.querySelector('.qr-remove-btn').addEventListener('click', function () {
        removeRoll(idx);
      });
      selectedList.appendChild(row);
    });
  }

  // ── QR Generation ───────────────────────────────────────────────────
  genBtn.addEventListener('click', function () {
    if (selectedRolls.length === 0) return;
    generateLabels();
  });

  function generateLabels() {
    // Clear previous
    a4Container.innerHTML = '';
    printArea.innerHTML   = '';

    var totalPages = Math.ceil(selectedRolls.length / LABELS_PER_PAGE);
    pageInfoLabel.textContent = totalPages + ' page' + (totalPages !== 1 ? 's' : '') + ' · ' + selectedRolls.length + ' label' + (selectedRolls.length !== 1 ? 's' : '');

    for (var page = 0; page < totalPages; page++) {
      var a4Screen = createA4Page(page, false);
      a4Container.appendChild(a4Screen);

      var a4Print = createA4Page(page, true);
      printArea.appendChild(a4Print);
    }

    // Show preview
    previewSection.style.display = '';
    previewSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

    // Fill empty positions so the grid stays 2×2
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

    // Company header
    var header = document.createElement('div');
    header.className = 'qr-label-company';
    header.textContent = COMPANY_NAME;

    // Body container
    var body = document.createElement('div');
    body.className = 'qr-label-body';

    // ── MIDDLE: QR Code Section ──
    var qrWrap = document.createElement('div');
    qrWrap.className = 'qr-label-qr';

    var qrDiv = document.createElement('div');
    qrDiv.className = 'qr-label-qr-code';
    qrDiv.id = 'qr-' + qrId;
    qrWrap.appendChild(qrDiv);

    // Roll number directly below QR
    var qrCaption = document.createElement('div');
    qrCaption.className = 'qr-label-qr-caption';
    qrCaption.textContent = roll.system_roll_number;
    qrWrap.appendChild(qrCaption);

    // ── BOTTOM: Info Section ──
    var info = document.createElement('div');
    info.className = 'qr-label-info';

    var infoGrid = document.createElement('div');
    infoGrid.className = 'qr-label-info-grid';

    // Helper to create grid rows
    function createField(lbl, val, isFull) {
      var row = document.createElement('div');
      row.className = 'qr-label-row' + (isFull ? ' qr-label-row--full' : '');
      row.innerHTML = '<span class="qr-label-field">' + escHtml(lbl) + '</span> ' +
                      '<span class="qr-label-value">' + escHtml(val) + '</span>';
      return row;
    }

    // Full width fields
    infoGrid.appendChild(createField('Supplier:', roll.supplier_name, true));
    infoGrid.appendChild(createField('Invoice Date:', roll.invoice_date, true));

    // Two-column fields
    infoGrid.appendChild(createField('GSM:', roll.gsm));
    infoGrid.appendChild(createField('BF:', roll.bf));
    infoGrid.appendChild(createField('Deckle:', roll.deckle_size));
    infoGrid.appendChild(createField('Gross Wt:', roll.gross_weight + ' kg'));

    // Full width fields again
    infoGrid.appendChild(createField('Supplier Reel No.:', roll.supplier_reel_number, true));
    
    if (roll.note && roll.note.trim() !== '') {
      infoGrid.appendChild(createField('Note:', roll.note, true));
    }

    info.appendChild(infoGrid);

    // Append in correct order
    body.appendChild(qrWrap);
    body.appendChild(info);

    label.appendChild(header);
    label.appendChild(body);

    // Generate QR code after DOM insertion (deferred)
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

  // ── Print ───────────────────────────────────────────────────────────
  printBtn.addEventListener('click', function () {
    window.print();
  });

  // ── Util ────────────────────────────────────────────────────────────
  function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
  }

})();
</script>
JS;
?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
