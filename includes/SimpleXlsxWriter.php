<?php
/**
 * ProShell ERP – SimpleXlsxWriter
 *
 * Minimal, dependency-free writer for genuine .xlsx (Office Open XML) files.
 * Builds the ZIP container manually using PHP's built-in zlib, so it does not
 * require ext-zip, ext-gd or Composer.
 *
 * Supports: single worksheet, inline strings / numbers, cell styles (font,
 * fill, border, alignment, wrap), merged cells, column widths, row heights,
 * frozen panes, landscape / fit-to-width page setup and print title rows.
 */

class SimpleXlsxWriter
{
    private string $sheetName;
    private array  $cells      = [];   // [row][col] => [value, styleId]
    private array  $colWidths  = [];   // col => width
    private array  $rowHeights = [];   // row => height
    private array  $merges     = [];
    private ?array $freeze     = null; // [col, row] of top-left unfrozen cell
    private bool   $landscape  = false;
    private ?string $printTitleRows = null;

    private array $fonts   = ['<font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/><family val="2"/></font>'];
    private array $fills   = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>'];
    private array $borders = ['<border><left/><right/><top/><bottom/><diagonal/></border>'];
    private array $xfs     = ['<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'];

    public function __construct(string $sheetName = 'Sheet1')
    {
        $this->sheetName = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName), 0, 31);
    }

    /**
     * Register a cell style. Options:
     *   bold(bool) size(int) color(hex RRGGBB) fill(hex RRGGBB) border(bool)
     *   h(left|center|right) v(top|center|bottom) wrap(bool)
     * Returns the style id to pass to setCell().
     */
    public function addStyle(array $o): int
    {
        $font = '<font>' . (!empty($o['bold']) ? '<b/>' : '')
              . '<sz val="' . (int)($o['size'] ?? 11) . '"/>'
              . '<color rgb="FF' . strtoupper($o['color'] ?? '000000') . '"/>'
              . '<name val="Calibri"/><family val="2"/></font>';
        $fontId = $this->indexOf($this->fonts, $font);

        $fillId = 0;
        if (!empty($o['fill'])) {
            $fill = '<fill><patternFill patternType="solid"><fgColor rgb="FF' . strtoupper($o['fill'])
                  . '"/><bgColor indexed="64"/></patternFill></fill>';
            $fillId = $this->indexOf($this->fills, $fill);
        }

        $borderId = 0;
        if (!empty($o['border'])) {
            $side = fn($n) => '<' . $n . ' style="thin"><color rgb="FF000000"/></' . $n . '>';
            $border = '<border>' . $side('left') . $side('right') . $side('top') . $side('bottom') . '<diagonal/></border>';
            $borderId = $this->indexOf($this->borders, $border);
        }

        $align = '<alignment'
               . (isset($o['h']) ? ' horizontal="' . $o['h'] . '"' : '')
               . ' vertical="' . ($o['v'] ?? 'center') . '"'
               . (!empty($o['wrap']) ? ' wrapText="1"' : '')
               . '/>';

        $this->xfs[] = '<xf numFmtId="0" fontId="' . $fontId . '" fillId="' . $fillId . '" borderId="' . $borderId
                     . '" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $align . '</xf>';
        return count($this->xfs) - 1;
    }

    /** Set a cell (1-based row / column). Numeric PHP values are written as numbers. */
    public function setCell(int $row, int $col, $value, int $style = 0): void
    {
        $this->cells[$row][$col] = [$value, $style];
    }

    public function setColWidth(int $col, float $width): void   { $this->colWidths[$col] = $width; }
    public function setRowHeight(int $row, float $height): void { $this->rowHeights[$row] = $height; }
    public function setLandscape(bool $on = true): void         { $this->landscape = $on; }

    /** Merge a rectangular range given as 1-based coordinates. */
    public function merge(int $r1, int $c1, int $r2, int $c2): void
    {
        $this->merges[] = self::colLetter($c1) . $r1 . ':' . self::colLetter($c2) . $r2;
    }

    /** Freeze panes so that (row, col) is the first scrollable cell. */
    public function freeze(int $row, int $col): void { $this->freeze = [$col, $row]; }

    /** Repeat the given rows (e.g. "4:4") at the top of every printed page. */
    public function setPrintTitleRows(int $from, int $to): void { $this->printTitleRows = '$' . $from . ':$' . $to; }

    /** Send the workbook to the browser as a download and terminate. */
    public function download(string $filename): void
    {
        $bin = $this->build();
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . strlen($bin));
        header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        echo $bin;
        exit;
    }

    // ── Internals ────────────────────────────────────────────────

    public static function colLetter(int $col): string
    {
        $s = '';
        while ($col > 0) {
            $m = ($col - 1) % 26;
            $s = chr(65 + $m) . $s;
            $col = intdiv($col - 1, 26);
        }
        return $s;
    }

    private function indexOf(array &$list, string $xml): int
    {
        $i = array_search($xml, $list, true);
        if ($i === false) { $list[] = $xml; $i = count($list) - 1; }
        return $i;
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function build(): string
    {
        $files = [
            '[Content_Types].xml'        => $this->contentTypesXml(),
            '_rels/.rels'                => $this->rootRelsXml(),
            'xl/workbook.xml'            => $this->workbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml'              => $this->stylesXml(),
            'xl/worksheets/sheet1.xml'   => $this->sheetXml(),
        ];
        return self::zip($files);
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        $defined = '';
        if ($this->printTitleRows !== null) {
            $defined = '<definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">'
                     . self::esc("'" . str_replace("'", "''", $this->sheetName) . "'!" . $this->printTitleRows)
                     . '</definedName></definedNames>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::esc($this->sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . $defined
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="' . count($this->fonts) . '">' . implode('', $this->fonts) . '</fonts>'
            . '<fills count="' . count($this->fills) . '">' . implode('', $this->fills) . '</fills>'
            . '<borders count="' . count($this->borders) . '">' . implode('', $this->borders) . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count($this->xfs) . '">' . implode('', $this->xfs) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function sheetXml(): string
    {
        ksort($this->cells);
        $maxRow = 1; $maxCol = 1;
        foreach ($this->cells as $r => $cols) {
            $maxRow = max($maxRow, $r);
            $maxCol = max($maxCol, max(array_keys($cols)));
        }

        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
           . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
           . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
           . '<dimension ref="A1:' . self::colLetter($maxCol) . $maxRow . '"/>';

        // Sheet view / frozen panes
        $x .= '<sheetViews><sheetView workbookViewId="0">';
        if ($this->freeze) {
            [$fc, $fr] = $this->freeze;
            $xs = $fc - 1; $ys = $fr - 1;
            $tl = self::colLetter($fc) . $fr;
            $pane = ($xs > 0 && $ys > 0) ? 'bottomRight' : ($ys > 0 ? 'bottomLeft' : 'topRight');
            $x .= '<pane' . ($xs > 0 ? ' xSplit="' . $xs . '"' : '') . ($ys > 0 ? ' ySplit="' . $ys . '"' : '')
                . ' topLeftCell="' . $tl . '" activePane="' . $pane . '" state="frozen"/>'
                . '<selection pane="' . $pane . '" activeCell="' . $tl . '" sqref="' . $tl . '"/>';
        }
        $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';

        if ($this->colWidths) {
            ksort($this->colWidths);
            $x .= '<cols>';
            foreach ($this->colWidths as $c => $w) {
                $x .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
            }
            $x .= '</cols>';
        }

        $x .= '<sheetData>';
        foreach ($this->cells as $r => $cols) {
            ksort($cols);
            $x .= '<row r="' . $r . '"'
                . (isset($this->rowHeights[$r]) ? ' ht="' . $this->rowHeights[$r] . '" customHeight="1"' : '') . '>';
            foreach ($cols as $c => [$val, $s]) {
                $ref = self::colLetter($c) . $r;
                if ($val === null || $val === '') {
                    $x .= '<c r="' . $ref . '" s="' . $s . '"/>';
                } elseif (is_int($val) || is_float($val)) {
                    $x .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $val . '</v></c>';
                } else {
                    $x .= '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">'
                        . self::esc((string)$val) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';

        if ($this->merges) {
            $x .= '<mergeCells count="' . count($this->merges) . '">';
            foreach ($this->merges as $m) { $x .= '<mergeCell ref="' . $m . '"/>'; }
            $x .= '</mergeCells>';
        }

        $x .= '<printOptions horizontalCentered="1"/>'
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="' . ($this->landscape ? 'landscape' : 'portrait') . '" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
        return $x;
    }

    /** Build a ZIP archive (deflate) from [name => content] without ext-zip. */
    private static function zip(array $files): string
    {
        $t = getdate();
        $dosTime = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
        $dosDate = (max($t['year'] - 1980, 0) << 9) | ($t['mon'] << 5) | $t['mday'];

        $data = ''; $central = ''; $offset = 0;
        foreach ($files as $name => $content) {
            $crc  = crc32($content);
            $comp = gzdeflate($content, 6);
            $cLen = strlen($comp);
            $uLen = strlen($content);
            $nLen = strlen($name);

            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, $dosTime, $dosDate, $crc, $cLen, $uLen, $nLen, 0)
                   . $name . $comp;

            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, $dosTime, $dosDate,
                             $crc, $cLen, $uLen, $nLen, 0, 0, 0, 0, 32, $offset) . $name;

            $data   .= $local;
            $offset += strlen($local);
        }
        $count = count($files);
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), $offset, 0);
        return $data . $central . $end;
    }
}
