<?php
/**
 * ProShell ERP – QR Label Generator (A4 Multi-Label)
 * Accessible to Admin and Production roles.
 *
 * Layout: A4 portrait, 2 columns × 5 rows = 10 labels per page.
 * Multiple pages are produced automatically when > 10 rolls are selected.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole([ROLE_ADMIN, ...WORKER_ROLES]);

$pageTitle   = 'QR Label Generator';
$currentPage = 'qr';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));

$db = getDB();
$search = $_GET['search'] ?? '';

/* ── Resolve which rolls to show labels for ──────────────────────────── */
// Single roll (legacy link): ?roll_id=123
// Multiple rolls (checkbox selection): ?roll_ids[]=1&roll_ids[]=2…
$selectedRolls = [];

if (!empty($_GET['roll_ids']) && is_array($_GET['roll_ids'])) {
    $ids = array_map('intval', $_GET['roll_ids']);
    $ids = array_filter($ids, fn($i) => $i > 0);
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id IN ($placeholders) ORDER BY id ASC");
        $stmt->execute(array_values($ids));
        $selectedRolls = $stmt->fetchAll();
    }
} elseif (!empty($_GET['roll_id'])) {
    $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['roll_id']]);
    $roll = $stmt->fetch();
    if ($roll) {
        $selectedRolls = [$roll];
    }
}

/* ── Roll list (search / browse) ──────────────────────────────────── */
$rolls = [];
if (empty($selectedRolls)) {
    if ($search !== '') {
        $stmt = $db->prepare("SELECT * FROM paper_rolls WHERE roll_number LIKE :s OR paper_details LIKE :s ORDER BY id DESC LIMIT 50");
        $stmt->execute(['s' => '%' . $search . '%']);
        $rolls = $stmt->fetchAll();
    } else {
        $stmt = $db->query("SELECT * FROM paper_rolls ORDER BY id DESC LIMIT 20");
        $rolls = $stmt->fetchAll();
    }
}

define('LABEL_COMPANY', 'ProShell');
?>
<?php include __DIR__ . '/../../layout/header.php'; ?>

<style>
/* ══════════════════════════════════════════════════════════════
   QR A4 Label Sheet — Screen + Print Styles
   ══════════════════════════════════════════════════════════════ */

/* ── A4 sheet rendered on screen ────────────────────────────── */
.a4-sheet {
    width: 794px;
    min-height: 1123px;
    background: #fff;
    border: 1px solid #cbd5e1;
    box-shadow: 0 4px 20px rgba(0,0,0,.12);
    padding: 24px 20px;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: 1fr 1fr;
    grid-template-rows: repeat(5, 1fr);
    gap: 10px;
}

/* Scale to fit card on screen */
.a4-scale-host {
    width: 100%;
    overflow: hidden;
    /* height = 1123 * 0.72 */
    height: 808px;
    margin-bottom: 24px;
}
.a4-scale-inner {
    transform: scale(0.72);
    transform-origin: top left;
    width: 794px;
}

/* ── Individual label ────────────────────────────────────────── */
.roll-label {
    border: 1px solid #94a3b8;
    border-radius: 3px;
    padding: 6px 8px;
    display: flex;
    flex-direction: column;
    background: #fff;
    box-sizing: border-box;
    overflow: hidden;
}

.roll-label.empty {
    border-style: dashed;
    border-color: #e2e8f0;
    background: #f8fafc;
}

.label-company {
    font-size: 8pt;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    color: #0f172a;
    text-align: center;
    border-bottom: 1.5px solid #0f172a;
    width: 100%;
    padding-bottom: 3px;
    margin-bottom: 5px;
    font-family: 'Inter', sans-serif;
}

.label-content {
    display: flex;
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    flex-grow: 1;
}

.label-info {
    flex-grow: 1;
    font-size: 7pt;
    color: #334155;
    font-family: 'Inter', sans-serif;
    line-height: 1.45;
    padding-right: 8px;
}
.label-info table { width: 100%; border-collapse: collapse; }
.label-info td { padding: 0 2px; vertical-align: top; }
.label-info td:first-child {
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
    width: 40%;
}
.label-info td:last-child { color: #0f172a; }

.label-roll-number {
    font-size: 8.5pt;
    font-weight: 700;
    color: #1e293b;
    font-family: monospace;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
    text-align: left;
}

.label-qr {
    line-height: 0;
    flex-shrink: 0;
}
.label-qr canvas,
.label-qr img {
    width: 165px !important;
    height: 165px !important;
    display: block;
}

/* ══════════════════════════════════════════════════════════════
   PRINT STYLES — only #a4-print-root is rendered
   ══════════════════════════════════════════════════════════════ */
@media print {
    @page {
        size: A4 portrait;
        margin: 10mm;
    }

    /* Hide absolutely everything */
    body * { visibility: hidden; }

    /* Reveal only the label root */
    #a4-print-root,
    #a4-print-root * { visibility: visible; }

    #a4-print-root {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: #fff;
        display: block;
    }

    /* Reset screen scale for print */
    .a4-scale-host { height: auto !important; overflow: visible !important; }
    .a4-scale-inner { transform: none !important; width: auto !important; }

    .a4-sheet {
        width: 190mm;
        height: 277mm;
        min-height: 0;
        padding: 4mm 3mm;
        gap: 3mm;
        border: none;
        box-shadow: none;
        page-break-after: always;
    }
    .a4-sheet:last-child { page-break-after: avoid; }

    .roll-label {
        border: 0.5pt solid #666;
        padding: 3pt 5pt;
    }
    .roll-label.empty { border: 0.5pt dashed #bbb; }

    .label-company { font-size: 7pt; }
    .label-roll-number { font-size: 8pt; }

    .label-qr canvas,
    .label-qr img { width: 44mm !important; height: 44mm !important; }

    .label-info { font-size: 6.5pt; }
}
</style>

<!-- QR library -->
<script src="<?= BASE_URL ?>/public/assets/js/qrcode.min.js"></script>

<div class="app-shell">
  <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header no-print" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">QR Label Generator</div>
          <div class="page-subtitle">Generate A4 label sheets (2 × 5 = 10 labels per page)</div>
        </div>
      </div>
      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge"><?= getRoleLabel(sessionGet('role')) ?></span>
        </div>
      </div>
    </header>

    <main class="page-content" id="main-content">

      <?php if (!empty($selectedRolls)): ?>
      <!-- ═══════════════════════════════════════════════════════
           PREVIEW + PRINT VIEW
           ═══════════════════════════════════════════════════════ -->

        <!-- Action bar (hidden during print) -->
        <div class="card fade-in-up no-print" style="margin-bottom:20px;">
          <div class="card-body" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding:14px 20px;">
            <div style="display:flex; align-items:center; gap:12px;">
              <a href="index.php<?= $search ? '?search='.urlencode($search) : '' ?>"
                 class="btn btn-secondary" style="padding:6px 14px; font-size:0.8rem;">
                <i class="bi bi-arrow-left"></i> Back to List
              </a>
              <span style="font-size:0.875rem; color:#475569;">
                <i class="bi bi-info-circle" style="color:#3b82f6;"></i>
                &nbsp;<strong><?= count($selectedRolls) ?></strong> roll<?= count($selectedRolls) > 1 ? 's' : '' ?>
                &nbsp;·&nbsp;
                <strong><?= ceil(count($selectedRolls) / 10) ?></strong> A4 page<?= ceil(count($selectedRolls) / 10) > 1 ? 's' : '' ?>
                &nbsp;·&nbsp; 10 labels per page
              </span>
            </div>
            <button onclick="window.print()" class="btn btn-primary" style="padding:10px 24px;">
              <i class="bi bi-printer"></i>&nbsp; Print Label Sheet
            </button>
          </div>
        </div>

        <!-- Printable root — ONLY this block goes to the printer -->
        <div id="a4-print-root">
          <?php
          $pages = array_chunk($selectedRolls, 10);
          foreach ($pages as $pageIdx => $pageRolls):
          ?>
            <div class="a4-scale-host">
              <div class="a4-scale-inner">
                <div class="a4-sheet" id="sheet-<?= $pageIdx ?>">
                  <?php for ($slot = 0; $slot < 10; $slot++):
                    $r = $pageRolls[$slot] ?? null;
                  ?>
                    <?php if ($r): ?>
                      <div class="roll-label" id="label-<?= $pageIdx ?>-<?= $slot ?>">
                        <div class="label-company"><?= LABEL_COMPANY ?></div>
                        <div class="label-content">
                          <div class="label-info">
                            <div class="label-roll-number"><?= e($r['roll_number']) ?></div>
                            <table>
                              <tr><td>GSM:</td><td><?= e($r['gsm']) ?></td></tr>
                              <tr><td>Deckle:</td><td><?= e($r['deckle_size']) ?></td></tr>
                              <tr><td>BF:</td><td><?= e($r['bf']) ?></td></tr>
                              <tr><td>Weight:</td><td><?= e($r['weight']) ?> kg</td></tr>
                              <tr><td>Color:</td><td><?= e($r['color']) ?></td></tr>
                              <?php if (!empty($r['paper_details'])): ?>
                              <tr><td>Details:</td><td><?= e($r['paper_details']) ?></td></tr>
                              <?php endif; ?>
                            </table>
                          </div>
                          <div class="label-qr" id="qr-<?= $pageIdx ?>-<?= $slot ?>"></div>
                        </div>
                      </div>
                    <?php else: ?>
                      <div class="roll-label empty"></div>
                    <?php endif; ?>
                  <?php endfor; ?>
                </div><!-- /.a4-sheet -->
              </div><!-- /.a4-scale-inner -->
            </div><!-- /.a4-scale-host -->
            <?php if ($pageIdx < count($pages) - 1): ?>
              <div class="no-print" style="text-align:center; font-size:0.75rem; color:#94a3b8; padding:6px 0;">
                ── Page <?= $pageIdx + 1 ?> of <?= count($pages) ?> ──
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div><!-- /#a4-print-root -->

        <!-- QR generation script -->
        <script>
        (function () {
          var labels = <?= json_encode(array_values(array_map(fn($r) => $r['roll_number'], $selectedRolls))) ?>;
          var PER_PAGE = 10;

          labels.forEach(function (rollNum, idx) {
            var page = Math.floor(idx / PER_PAGE);
            var slot = idx % PER_PAGE;
            var el   = document.getElementById('qr-' + page + '-' + slot);
            if (!el) return;
            new QRCode(el, {
              text:         rollNum,
              width:        165,
              height:       165,
              colorDark:    '#000000',
              colorLight:   '#ffffff',
              correctLevel: QRCode.CorrectLevel.H
            });
          });
        })();
        </script>

      <?php else: ?>
      <!-- ═══════════════════════════════════════════════════════
           ROLL SELECTION LIST
           ═══════════════════════════════════════════════════════ -->

        <div class="card fade-in-up">
          <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
            <span class="card-title">
              <i class="bi bi-upc-scan" style="margin-right:6px;color:#3b82f6;"></i>
              Select Rolls to Generate Labels
            </span>
            <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
              <input type="text" name="search" value="<?= e($search) ?>"
                     placeholder="Search Roll Number..." class="form-input" style="width:250px;">
              <button type="submit" class="btn btn-primary" style="padding:8px 16px;">
                <i class="bi bi-search"></i> Search
              </button>
              <?php if ($search !== ''): ?>
                <a href="index.php" class="btn btn-secondary" style="padding:8px 16px;">Clear</a>
              <?php endif; ?>
            </form>
          </div>

          <div class="card-body">
            <?php if (empty($rolls)): ?>
              <div style="text-align:center; padding:40px; color:#64748b;">
                <i class="bi bi-search" style="font-size:48px; color:#cbd5e1; margin-bottom:16px; display:block;"></i>
                <p>No paper rolls found.</p>
              </div>
            <?php else: ?>

              <form method="GET" action="index.php" id="label-select-form">
                <?php if ($search !== ''): ?>
                  <input type="hidden" name="search" value="<?= e($search) ?>">
                <?php endif; ?>

                <!-- Toolbar -->
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:8px;">
                  <div style="display:flex; gap:8px; align-items:center;">
                    <button type="button" onclick="selectAll()" class="btn btn-secondary" style="padding:5px 12px; font-size:0.78rem;">
                      <i class="bi bi-check2-all"></i> Select All
                    </button>
                    <button type="button" onclick="clearAll()" class="btn btn-secondary" style="padding:5px 12px; font-size:0.78rem;">
                      <i class="bi bi-x-square"></i> Clear
                    </button>
                    <span id="sel-count" style="font-size:0.8rem; color:#64748b;">0 selected</span>
                  </div>
                  <button type="submit" class="btn btn-primary" id="generate-btn"
                          style="padding:8px 18px;" disabled>
                    <i class="bi bi-qr-code"></i> Generate Label Sheet
                  </button>
                </div>

                <div style="overflow-x:auto;">
                  <table style="width:100%; border-collapse:collapse; min-width:700px;">
                    <thead>
                      <tr style="border-bottom:2px solid #e2e8f0; text-align:left;">
                        <th style="padding:10px 12px; width:36px;">
                          <input type="checkbox" id="chk-all" onchange="toggleAll(this)"
                                 title="Select / Deselect all" style="cursor:pointer;">
                        </th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem;">Roll Number</th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem;">Details</th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem;">GSM</th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem;">BF</th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem;">Weight</th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem;">Color</th>
                        <th style="padding:10px 12px; font-weight:600; color:#475569; font-size:0.875rem; text-align:right;">Quick Print</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($rolls as $roll): ?>
                      <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:10px 12px;">
                          <input type="checkbox" name="roll_ids[]" value="<?= $roll['id'] ?>"
                                 class="roll-cb" onchange="updateCount()" style="cursor:pointer;">
                        </td>
                        <td style="padding:10px 12px; font-size:0.875rem; font-weight:600; color:#0f172a;"><?= e($roll['roll_number']) ?></td>
                        <td style="padding:10px 12px; font-size:0.875rem; color:#475569;"><?= e($roll['paper_details']) ?></td>
                        <td style="padding:10px 12px; font-size:0.875rem; color:#475569;"><?= e($roll['gsm']) ?></td>
                        <td style="padding:10px 12px; font-size:0.875rem; color:#475569;"><?= e($roll['bf']) ?></td>
                        <td style="padding:10px 12px; font-size:0.875rem; color:#475569;"><?= e($roll['weight']) ?> kg</td>
                        <td style="padding:10px 12px; font-size:0.875rem; color:#475569;"><?= e($roll['color']) ?></td>
                        <td style="padding:10px 12px; text-align:right;">
                          <a href="index.php?roll_id=<?= $roll['id'] ?>"
                             class="btn btn-primary"
                             style="padding:5px 10px; font-size:0.72rem; background:#a855f7; border-color:#a855f7;">
                            <i class="bi bi-qr-code"></i> Print 1
                          </a>
                        </td>
                      </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>

                <div style="margin-top:14px; text-align:right;">
                  <button type="submit" class="btn btn-primary" id="generate-btn2"
                          style="padding:10px 22px;" disabled>
                    <i class="bi bi-qr-code"></i> Generate Label Sheet for Selected
                  </button>
                </div>
              </form>

              <script>
              function updateCount() {
                var cbs      = document.querySelectorAll('.roll-cb');
                var checked  = document.querySelectorAll('.roll-cb:checked').length;
                document.getElementById('sel-count').textContent    = checked + ' selected';
                document.getElementById('generate-btn').disabled    = checked === 0;
                document.getElementById('generate-btn2').disabled   = checked === 0;
                document.getElementById('chk-all').indeterminate    =
                  checked > 0 && checked < cbs.length;
                document.getElementById('chk-all').checked          = checked === cbs.length && checked > 0;
              }
              function toggleAll(master) {
                document.querySelectorAll('.roll-cb').forEach(function(cb){ cb.checked = master.checked; });
                updateCount();
              }
              function selectAll() {
                document.querySelectorAll('.roll-cb').forEach(function(cb){ cb.checked = true; });
                document.getElementById('chk-all').checked = true;
                updateCount();
              }
              function clearAll() {
                document.querySelectorAll('.roll-cb').forEach(function(cb){ cb.checked = false; });
                document.getElementById('chk-all').checked = false;
                updateCount();
              }
              </script>

            <?php endif; ?>
          </div>
        </div>

      <?php endif; ?>

    </main>

    <footer class="no-print" style="padding:16px 28px;border-top:1px solid #e2e8f0;background:#fff;text-align:center;">
      <p style="font-size:0.75rem;color:#94a3b8;">
        <?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?>
      </p>
    </footer>
  </div><!-- /.main-wrapper -->
</div><!-- /.app-shell -->

<?php include __DIR__ . '/../../layout/footer.php'; ?>
