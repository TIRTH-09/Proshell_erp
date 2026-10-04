<?php
/**
 * ProShell ERP – Stock / Consumption
 *
 * Export Current Stock as an XLSX summary matrix
 *   Rows    : Deckle Size (numeric ascending)
 *   Columns : GSM-BF + Type of Paper (e.g. 100-16N)
 *   Cells   : "<n> Rolls\n<weight> kg" using current_remaining_weight
 *
 * Current stock = stock_status IN ('AVAILABLE','PARTIALLY USED')
 *                 AND current_remaining_weight > 0
 * (same status filter as the Current Stock page; FULLY CONSUMED excluded)
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/SimpleXlsxWriter.php';

requireLogin();
requireRole([ROLE_ADMIN, ROLE_PRODUCTION1, ROLE_PRODUCTION2]);

$db = getDB();

// ── GROUPED CURRENT STOCK ────────────────────────────────────
$sql = "SELECT deckle_size, gsm, bf, type_of_paper,
               COUNT(*)                      AS roll_count,
               SUM(current_remaining_weight) AS total_weight
          FROM paper_rolls
         WHERE stock_status IN ('AVAILABLE', 'PARTIALLY USED')
           AND current_remaining_weight > 0
      GROUP BY deckle_size, gsm, bf, type_of_paper";
$groups = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// ── HELPERS ──────────────────────────────────────────────────
$fmtNum = function ($n): string {
    return rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
};
$fmtKg = function ($w): string {
    $s = number_format((float)$w, 2);
    return (substr($s, -3) === '.00' ? substr($s, 0, -3) : rtrim($s, '0')) . ' kg';
};
$fmtRolls = fn(int $n): string => $n . ($n === 1 ? ' Roll' : ' Rolls');

$typeAbbr  = ['Natural' => 'N', 'Golden' => 'G', 'White' => 'W'];
$typeOrder = ['Natural' => 0, 'Golden' => 1, 'White' => 2];

// ── BUILD MATRIX ─────────────────────────────────────────────
$columns = [];   // key => [gsm, bf, type, label]
$deckles = [];   // deckle => true
$matrix  = [];   // [deckle][colKey] => [count, weight]

foreach ($groups as $g) {
    $deckle = trim((string)$g['deckle_size']);
    $type   = $g['type_of_paper'] ?? '';
    $colKey = $fmtNum($g['gsm']) . '|' . $fmtNum($g['bf']) . '|' . $type;

    if (!isset($columns[$colKey])) {
        $columns[$colKey] = [
            'gsm'   => (float)$g['gsm'],
            'bf'    => (float)$g['bf'],
            'type'  => $type,
            'label' => $fmtNum($g['gsm']) . '-' . $fmtNum($g['bf']) . ($typeAbbr[$type] ?? ''),
        ];
    }
    $deckles[$deckle] = true;

    // Accumulate (deckle values that differ only by whitespace merge together)
    $matrix[$deckle][$colKey][0] = ($matrix[$deckle][$colKey][0] ?? 0) + (int)$g['roll_count'];
    $matrix[$deckle][$colKey][1] = ($matrix[$deckle][$colKey][1] ?? 0) + (float)$g['total_weight'];
}

// Columns: GSM asc, BF asc, Natural → Golden → White (unspecified last)
uasort($columns, function ($a, $b) use ($typeOrder) {
    return [$a['gsm'], $a['bf'], $typeOrder[$a['type']] ?? 9]
       <=> [$b['gsm'], $b['bf'], $typeOrder[$b['type']] ?? 9];
});

// Rows: numeric deckle ascending; non-numeric values after, natural order
$deckles = array_keys($deckles);
usort($deckles, function ($a, $b) {
    $an = is_numeric($a); $bn = is_numeric($b);
    if ($an && $bn) return (float)$a <=> (float)$b;
    if ($an !== $bn) return $an ? -1 : 1;
    return strnatcasecmp($a, $b);
});

// ── SPREADSHEET ──────────────────────────────────────────────
$xlsx = new SimpleXlsxWriter('Paper Stock');

$sTitle  = $xlsx->addStyle(['bold' => true, 'size' => 16, 'h' => 'center']);
$sDate   = $xlsx->addStyle(['bold' => true, 'size' => 12, 'h' => 'left']);
$sHead   = $xlsx->addStyle(['bold' => true, 'size' => 12, 'h' => 'center', 'wrap' => true, 'border' => true, 'fill' => 'D9E1F2']);
$sDeckle = $xlsx->addStyle(['bold' => true, 'size' => 12, 'h' => 'center', 'border' => true, 'fill' => 'F2F2F2']);
$sCell   = $xlsx->addStyle(['size' => 11, 'h' => 'center', 'wrap' => true, 'border' => true]);
$sEmpty  = $xlsx->addStyle(['size' => 11, 'h' => 'center', 'border' => true, 'color' => 'A6A6A6']);
$sTotal  = $xlsx->addStyle(['bold' => true, 'size' => 11, 'h' => 'center', 'wrap' => true, 'border' => true, 'fill' => 'FFF2CC']);
$sLabel  = $xlsx->addStyle(['bold' => true, 'size' => 12, 'h' => 'left']);
$sValue  = $xlsx->addStyle(['bold' => true, 'size' => 12, 'h' => 'left', 'color' => '1F4E78']);

$colKeys  = array_keys($columns);
$totalCol = count($colKeys) + 2;          // A = Deckle, then matrix, then TOTAL
$lastCol  = max($totalCol, 4);

// Title + date
$xlsx->setCell(1, 1, 'PRO-SHELL PACKAGING - RAW MATERIALS (PAPER) STOCKS', $sTitle);
$xlsx->merge(1, 1, 1, $lastCol);
$xlsx->setRowHeight(1, 28);

$xlsx->setCell(2, 1, 'Date: ' . date('d-m-Y'), $sDate);
$xlsx->merge(2, 1, 2, $lastCol);
$xlsx->setRowHeight(2, 20);

// Header row
$hRow = 4;
$xlsx->setCell($hRow, 1, 'DECKLE', $sHead);
foreach ($colKeys as $i => $k) {
    $xlsx->setCell($hRow, $i + 2, $columns[$k]['label'], $sHead);
}
$xlsx->setCell($hRow, $totalCol, 'TOTAL', $sHead);
$xlsx->setRowHeight($hRow, 24);

// Matrix rows
$colTotals  = [];
$grandRolls = 0;
$grandKg    = 0.0;
$row = $hRow + 1;

foreach ($deckles as $d) {
    $xlsx->setCell($row, 1, is_numeric($d) ? $d + 0 : $d, $sDeckle);
    $rowRolls = 0; $rowKg = 0.0;

    foreach ($colKeys as $i => $k) {
        if (isset($matrix[$d][$k])) {
            [$cnt, $kg] = $matrix[$d][$k];
            $xlsx->setCell($row, $i + 2, $fmtRolls($cnt) . "\n" . $fmtKg($kg), $sCell);
            $rowRolls += $cnt; $rowKg += $kg;
            $colTotals[$k][0] = ($colTotals[$k][0] ?? 0) + $cnt;
            $colTotals[$k][1] = ($colTotals[$k][1] ?? 0) + $kg;
        } else {
            $xlsx->setCell($row, $i + 2, '-', $sEmpty);
        }
    }
    $xlsx->setCell($row, $totalCol, $fmtRolls($rowRolls) . "\n" . $fmtKg($rowKg), $sTotal);
    $xlsx->setRowHeight($row, 34);

    $grandRolls += $rowRolls;
    $grandKg    += $rowKg;
    $row++;
}

if (empty($deckles)) {
    $xlsx->setCell($row, 1, 'No current stock available.', $sCell);
    $xlsx->merge($row, 1, $row, $totalCol);
    $row++;
}

// Column totals row
$xlsx->setCell($row, 1, 'TOTAL', $sTotal);
foreach ($colKeys as $i => $k) {
    $xlsx->setCell($row, $i + 2, $fmtRolls($colTotals[$k][0] ?? 0) . "\n" . $fmtKg($colTotals[$k][1] ?? 0), $sTotal);
}
$xlsx->setCell($row, $totalCol, $fmtRolls($grandRolls) . "\n" . $fmtKg($grandKg), $sTotal);
$xlsx->setRowHeight($row, 34);

// Summary
$row += 2;
$xlsx->setCell($row, 1, 'Total Current-Stock Rolls:', $sLabel);
$xlsx->merge($row, 1, $row, 3);
$xlsx->setCell($row, 4, number_format($grandRolls), $sValue);
$row++;
$xlsx->setCell($row, 1, 'Total Current-Stock Weight:', $sLabel);
$xlsx->merge($row, 1, $row, 3);
$xlsx->setCell($row, 4, $fmtKg($grandKg), $sValue);

// Layout
$xlsx->setColWidth(1, 12);
for ($c = 2; $c < $totalCol; $c++) {
    $xlsx->setColWidth($c, 13);
}
$xlsx->setColWidth($totalCol, 15);
$xlsx->freeze($hRow + 1, 2);
$xlsx->setPrintTitleRows($hRow, $hRow);
$xlsx->setLandscape(true);

$xlsx->download('ProShell_Paper_Stock_' . date('Y-m-d') . '.xlsx');
