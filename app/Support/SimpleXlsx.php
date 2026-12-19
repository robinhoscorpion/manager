<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Gerador mínimo de planilhas .xlsx (uma aba) com formatação:
 * estilos (fonte, cor, preenchimento, bordas, formato numérico, alinhamento),
 * mesclagem, larguras de coluna, congelamento de painel, autofiltro e fórmulas.
 *
 * Usa só ZipArchive (ext-zip). Não depende da extensão GD nem de bibliotecas externas.
 */
class SimpleXlsx
{
    private array $rows = [];
    private array $widths = [];
    private array $merges = [];
    private ?string $freezeCell = null;
    private ?string $autoFilter = null;

    private array $fonts = ['<font><sz val="10"/><color rgb="FF1F2937"/><name val="Calibri"/><family val="2"/></font>'];
    private array $fills = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>'];
    private array $borders = ['<border><left/><right/><top/><bottom/><diagonal/></border>'];
    private array $numFmts = [];
    private array $xfs = ['<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'];
    private array $styleCache = [];

    public function __construct(private string $sheetName = 'Planilha')
    {
        $this->sheetName = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName), 0, 31);
    }

    /**
     * Registra um estilo e devolve o índice.
     * Chaves: bold, italic, size, color (hex RRGGBB), fill (hex), border ('thin'|'total'|'bottom'),
     * borderColor, numFmt (código Excel), align (left|center|right), valign (top|center|bottom), wrap, indent.
     */
    public function style(array $s): int
    {
        ksort($s);
        $key = json_encode($s);
        if (isset($this->styleCache[$key])) {
            return $this->styleCache[$key];
        }

        $font = '<font>' . (! empty($s['bold']) ? '<b/>' : '') . (! empty($s['italic']) ? '<i/>' : '')
            . '<sz val="' . ($s['size'] ?? 10) . '"/><color rgb="FF' . strtoupper($s['color'] ?? '1F2937') . '"/>'
            . '<name val="Calibri"/><family val="2"/></font>';
        $fontId = $this->indexOf($this->fonts, $font);

        $fillId = 0;
        if (! empty($s['fill'])) {
            $fillId = $this->indexOf($this->fills, '<fill><patternFill patternType="solid"><fgColor rgb="FF' . strtoupper($s['fill'])
                . '"/><bgColor indexed="64"/></patternFill></fill>');
        }

        $borderId = 0;
        if (! empty($s['border'])) {
            $c = '<color rgb="FF' . strtoupper($s['borderColor'] ?? 'D1D5DB') . '"/>';
            $thin = fn ($side) => "<$side style=\"thin\">$c</$side>";
            $border = match ($s['border']) {
                'total' => '<border>' . $thin('left') . $thin('right') . '<top style="medium"><color rgb="FF' . strtoupper($s['borderColor'] ?? '5A6B46') . '"/></top>' . $thin('bottom') . '<diagonal/></border>',
                'bottom' => '<border><left/><right/><top/><bottom style="medium"><color rgb="FF' . strtoupper($s['borderColor'] ?? '5A6B46') . '"/></bottom><diagonal/></border>',
                default => '<border>' . $thin('left') . $thin('right') . $thin('top') . $thin('bottom') . '<diagonal/></border>',
            };
            $borderId = $this->indexOf($this->borders, $border);
        }

        $numFmtId = 0;
        if (! empty($s['numFmt'])) {
            $idx = array_search($s['numFmt'], $this->numFmts, true);
            if ($idx === false) {
                $this->numFmts[] = $s['numFmt'];
                $idx = count($this->numFmts) - 1;
            }
            $numFmtId = 164 + $idx;
        }

        $align = '';
        if (! empty($s['align']) || ! empty($s['valign']) || ! empty($s['wrap']) || ! empty($s['indent'])) {
            $align = '<alignment' . (! empty($s['align']) ? ' horizontal="' . $s['align'] . '"' : '')
                . ' vertical="' . ($s['valign'] ?? 'center') . '"'
                . (! empty($s['wrap']) ? ' wrapText="1"' : '')
                . (! empty($s['indent']) ? ' indent="' . (int) $s['indent'] . '"' : '') . '/>';
        }

        $this->xfs[] = '<xf numFmtId="' . $numFmtId . '" fontId="' . $fontId . '" fillId="' . $fillId . '" borderId="' . $borderId . '" xfId="0"'
            . ($numFmtId ? ' applyNumberFormat="1"' : '') . ' applyFont="1"' . ($fillId ? ' applyFill="1"' : '')
            . ($borderId ? ' applyBorder="1"' : '') . ($align ? ' applyAlignment="1">' . $align . '</xf>' : '/>');

        return $this->styleCache[$key] = count($this->xfs) - 1;
    }

    /** Larguras das colunas em "caracteres" (índice 0 = coluna A). */
    public function setWidths(array $widths): void
    {
        $this->widths = $widths;
    }

    /**
     * Adiciona uma linha. Cada célula: valor simples (string/número/null) ou
     * ['v' => valor, 's' => estilo, 'f' => fórmula opcional, 'date' => 'Y-m-d' opcional].
     * Devolve o número (1-based) da linha.
     */
    public function addRow(array $cells, ?float $height = null): int
    {
        $this->rows[] = ['cells' => $cells, 'height' => $height];

        return count($this->rows);
    }

    public function merge(string $range): void
    {
        $this->merges[] = $range;
    }

    /** Congela linhas acima/colunas à esquerda da célula informada (ex.: "A9"). */
    public function freeze(string $cell): void
    {
        $this->freezeCell = $cell;
    }

    public function autoFilter(string $range): void
    {
        $this->autoFilter = $range;
    }

    public static function col(int $index): string
    {
        $s = '';
        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $s = chr(65 + (($n - 1) % 26)) . $s;
        }

        return $s;
    }

    /** Converte 'Y-m-d' (ou data/hora) em número de série do Excel. */
    public static function excelDate(?string $date): ?int
    {
        if (! $date) {
            return null;
        }
        $ts = strtotime(substr($date, 0, 10) . ' 00:00:00 UTC');

        return $ts === false ? null : (int) round($ts / 86400) + 25569;
    }

    /** Gera o arquivo e devolve o conteúdo binário. */
    public function toString(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar a planilha.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $sheet = $this->esc($this->sheetName);
        $defined = $this->autoFilter
            ? '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . str_replace("'", "''", $sheet) . '\'!' . $this->absRange($this->autoFilter) . '</definedName></definedNames>'
            : '';
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView/></bookViews>'
            . '<sheets><sheet name="' . $sheet . '" sheetId="1" r:id="rId1"/></sheets>' . $defined
            . '<calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>');

        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml());
        $zip->close();

        $content = file_get_contents($tmp);
        @unlink($tmp);

        return $content;
    }

    private function sheetXml(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">';
        if ($this->freezeCell && preg_match('/^([A-Z]+)(\d+)$/', $this->freezeCell, $m)) {
            $ySplit = (int) $m[2] - 1;
            $x .= '<pane' . ($ySplit ? ' ySplit="' . $ySplit . '"' : '') . ' topLeftCell="' . $this->freezeCell . '" activePane="bottomLeft" state="frozen"/>'
                . '<selection pane="bottomLeft" activeCell="' . $this->freezeCell . '" sqref="' . $this->freezeCell . '"/>';
        }
        $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';

        if ($this->widths) {
            $x .= '<cols>';
            foreach ($this->widths as $i => $w) {
                $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            }
            $x .= '</cols>';
        }

        $x .= '<sheetData>';
        foreach ($this->rows as $r => $row) {
            $rowNum = $r + 1;
            $x .= '<row r="' . $rowNum . '"' . ($row['height'] ? ' ht="' . $row['height'] . '" customHeight="1"' : '') . '>';
            foreach ($row['cells'] as $c => $cell) {
                $x .= $this->cellXml(self::col($c) . $rowNum, $cell);
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';

        if ($this->autoFilter) {
            $x .= '<autoFilter ref="' . $this->autoFilter . '"/>';
        }
        if ($this->merges) {
            $x .= '<mergeCells count="' . count($this->merges) . '">';
            foreach ($this->merges as $m) {
                $x .= '<mergeCell ref="' . $m . '"/>';
            }
            $x .= '</mergeCells>';
        }

        return $x . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function cellXml(string $ref, mixed $cell): string
    {
        if (! is_array($cell)) {
            $cell = ['v' => $cell];
        }
        $s = isset($cell['s']) && $cell['s'] ? ' s="' . (int) $cell['s'] . '"' : '';
        $v = $cell['v'] ?? null;

        if (! empty($cell['f'])) {
            return '<c r="' . $ref . '"' . $s . '><f>' . $this->esc(ltrim($cell['f'], '=')) . '</f>'
                . (is_numeric($v) ? '<v>' . $v . '</v>' : '') . '</c>';
        }
        if (array_key_exists('date', $cell)) {
            $v = self::excelDate($cell['date']);
        }
        if ($v === null || $v === '') {
            return '<c r="' . $ref . '"' . $s . '/>';
        }
        if (is_int($v) || is_float($v)) {
            return '<c r="' . $ref . '"' . $s . '><v>' . $v . '</v></c>';
        }

        return '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . $this->esc((string) $v) . '</t></is></c>';
    }

    private function stylesXml(): string
    {
        $numFmts = '';
        if ($this->numFmts) {
            $numFmts = '<numFmts count="' . count($this->numFmts) . '">';
            foreach ($this->numFmts as $i => $code) {
                $numFmts .= '<numFmt numFmtId="' . (164 + $i) . '" formatCode="' . $this->esc($code) . '"/>';
            }
            $numFmts .= '</numFmts>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . $numFmts
            . '<fonts count="' . count($this->fonts) . '">' . implode('', $this->fonts) . '</fonts>'
            . '<fills count="' . count($this->fills) . '">' . implode('', $this->fills) . '</fills>'
            . '<borders count="' . count($this->borders) . '">' . implode('', $this->borders) . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count($this->xfs) . '">' . implode('', $this->xfs) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function indexOf(array &$list, string $xml): int
    {
        $i = array_search($xml, $list, true);
        if ($i === false) {
            $list[] = $xml;
            $i = count($list) - 1;
        }

        return $i;
    }

    private function absRange(string $range): string
    {
        return preg_replace('/([A-Z]+)(\d+)/', '\$$1\$$2', $range);
    }

    private function esc(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
