<?php
/**
 * Portal BIP - Excel & CSV Export/Import Helper
 * 
 * Reusable helper for handling Excel (.xlsx / .xls) and CSV spreadsheet exports,
 * formatted templates, and file upload parsing.
 */

class ExcelHelper
{
    /**
     * Helper to convert Excel column letters (A, B, AA, ...) to 0-based index
     */
    public static function colLetterToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef));
        $len = strlen($letters);
        if ($len === 0) return 0;
        $num = 0;
        for ($i = 0; $i < $len; $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $num - 1);
    }

    /**
     * Helper to convert 0-based column index to Excel column letters (0 -> A, 25 -> Z, 26 -> AA)
     */
    public static function colIndexToLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n = intdiv($n - 1, 26);
        }
        return $letter;
    }

    /**
     * Sanitize Excel worksheet name (max 31 chars, strip invalid characters : \ / ? * [ ])
     */
    public static function sanitizeSheetName(string $title): string
    {
        $clean = preg_replace('/[:\\\\\/?*\[\]]/', ' ', trim($title));
        $clean = preg_replace('/\s+/', ' ', (string)$clean);
        $clean = trim((string)$clean);
        if ($clean === '') {
            $clean = 'Data';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($clean, 0, 31, 'UTF-8');
        }
        return substr($clean, 0, 31);
    }

    /**
     * Escape text safely for XML 1.0 (strips illegal control characters)
     */
    private static function xmlEscape(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        if ($clean === null) {
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
        }
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Tulis arsip ZIP standar (PKZIP 2.0) untuk .xlsx: gunakan ZipArchive jika ada,
     * atau pure-PHP ZIP writer (gzdeflate/STORE) agar tetap menghasilkan .xlsx valid tanpa ekstensi php-zip.
     */
    private static function writeZipEntries(string $filePath, array $entries): void
    {
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach ($entries as $name => $content) {
                    $zip->addFromString($name, $content);
                }
                $zip->close();
                return;
            }
        }

        // Pure-PHP ZIP writer (zero external extension dependency)
        $useDeflate = function_exists('gzdeflate');
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $name => $content) {
            $name = str_replace('\\', '/', (string)$name);
            $uncompLen = strlen($content);
            $crc = crc32($content);
            if ($useDeflate) {
                $compData = gzdeflate($content, 6);
                $method = 8; // DEFLATE
            } else {
                $compData = $content;
                $method = 0; // STORE
            }
            $compLen = strlen($compData);
            $nameLen = strlen($name);

            // Local file header (30 bytes + filename + data)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50, // local file header signature
                20,         // version needed to extract (2.0)
                0,          // general purpose bit flag
                $method,    // compression method
                0,          // last mod file time
                0x5421,     // last mod file date
                $crc,       // crc-32
                $compLen,   // compressed size
                $uncompLen, // uncompressed size
                $nameLen,   // file name length
                0           // extra field length
            );
            $localData .= $localHeader . $name . $compData;

            // Central directory file header (46 bytes + filename)
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50, // central file header signature
                20,         // version made by
                20,         // version needed to extract
                0,          // general purpose bit flag
                $method,    // compression method
                0,          // last mod file time
                0x5421,     // last mod file date
                $crc,       // crc-32
                $compLen,   // compressed size
                $uncompLen, // uncompressed size
                $nameLen,   // file name length
                0,          // extra field length
                0,          // file comment length
                0,          // disk number start
                0,          // internal file attributes
                0,          // external file attributes
                $offset     // relative offset of local header
            ) . $name;

            $offset += strlen($localHeader) + $nameLen + $compLen;
            $count++;
        }

        // End of central directory record (22 bytes)
        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,         // end of central dir signature
            0,                  // number of this disk
            0,                  // disk with start of central directory
            $count,             // entries on this disk
            $count,             // total entries
            strlen($centralDir),// size of central directory
            $offset,            // offset of start of central directory
            0                   // comment length
        );

        if (file_put_contents($filePath, $localData . $centralDir . $eocd) === false) {
            throw new Exception('Gagal menulis file Excel (.xlsx).');
        }
    }

    /**
     * Build a native Microsoft Excel OpenXML (.xlsx) file on disk
     */
    public static function buildXlsxFile(string $filePath, array $headers, array $data, string $title = 'Data'): void
    {
        $sheetName = self::sanitizeSheetName($title);
        $headers = array_values($headers);
        $colCount = count($headers);

        // Hitung lebar kolom otomatis berdasarkan header & sampel data
        $colWidths = [];
        for ($c = 0; $c < $colCount; $c++) {
            $len = function_exists('mb_strlen') ? mb_strlen((string)$headers[$c], 'UTF-8') : strlen((string)$headers[$c]);
            $colWidths[$c] = max(12, min(45, $len + 5));
        }

        $rowsXml = '';
        // Header row (row 1)
        $rowsXml .= '<row r="1" ht="26" customHeight="1">';
        for ($c = 0; $c < $colCount; $c++) {
            $ref = self::colIndexToLetter($c) . '1';
            $rowsXml .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . self::xmlEscape((string)$headers[$c]) . '</t></is></c>';
        }
        $rowsXml .= '</row>';

        // Data rows (row 2..N)
        $rowNum = 2;
        foreach ($data as $row) {
            $vals = array_values(is_array($row) ? $row : [$row]);
            $rowsXml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            $limitCols = max($colCount, count($vals));
            for ($c = 0; $c < $limitCols; $c++) {
                $val = $vals[$c] ?? '';
                $ref = self::colIndexToLetter($c) . $rowNum;
                if (is_int($val)) {
                    $rowsXml .= '<c r="' . $ref . '" s="3"><v>' . $val . '</v></c>';
                    $len = strlen((string)$val) + 3;
                } elseif (is_float($val)) {
                    $styleIdx = (floor($val) == $val) ? '3' : '4';
                    $rowsXml .= '<c r="' . $ref . '" s="' . $styleIdx . '"><v>' . $val . '</v></c>';
                    $len = strlen((string)$val) + 4;
                } else {
                    $str = (string)($val ?? '');
                    $rowsXml .= '<c r="' . $ref . '" s="2" t="inlineStr"><is><t xml:space="preserve">' . self::xmlEscape($str) . '</t></is></c>';
                    $len = (function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str)) + 3;
                }
                if ($rowNum <= 200) {
                    $curW = $colWidths[$c] ?? 12;
                    $colWidths[$c] = max($curW, min(48, $len));
                }
            }
            $rowsXml .= '</row>';
            $rowNum++;
        }

        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml = '<cols>';
            foreach ($colWidths as $cIdx => $w) {
                $col1 = $cIdx + 1;
                $colsXml .= '<col min="' . $col1 . '" max="' . $col1 . '" width="' . number_format((float)$w, 1, '.', '') . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $autoFilterXml = '';
        if ($colCount > 0) {
            $lastCol = self::colIndexToLetter($colCount - 1);
            $lastRow = max(1, $rowNum - 1);
            $autoFilterXml = '<autoFilter ref="A1:' . $lastCol . $lastRow . '"/>';
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $autoFilterXml
            . '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0284C7"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF0369A1"/></left><right style="thin"><color rgb="FF0369A1"/></right><top style="thin"><color rgb="FF0369A1"/></top><bottom style="thin"><color rgb="FF0369A1"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="2" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="2" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xmlEscape($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        self::writeZipEntries($filePath, [
            '[Content_Types].xml'        => $contentTypesXml,
            '_rels/.rels'                => $rootRelsXml,
            'xl/workbook.xml'            => $workbookXml,
            'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
            'xl/styles.xml'              => $stylesXml,
            'xl/worksheets/sheet1.xml'   => $sheetXml,
        ]);
    }

    /**
     * Export data to native Microsoft Excel (.xlsx), with automatic fallback to .xls XML if temp write fails
     */
    public static function exportXLSX(string $filename, array $headers, array $data, string $title = 'Data'): void
    {
        $filename = preg_replace('/\.(csv|xls|xlsx)$/i', '', $filename) . '.xlsx';

        $tmpFile = tempnam(sys_get_temp_dir(), 'bip_xlsx_');
        if ($tmpFile === false) {
            self::exportXLS($filename, $headers, $data, $title);
            return;
        }

        try {
            self::buildXlsxFile($tmpFile, $headers, $data, $title);

            while (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($tmpFile));
            header('Cache-Control: max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');

            readfile($tmpFile);
            @unlink($tmpFile);
            exit;
        } catch (Throwable $e) {
            @unlink($tmpFile);
            self::exportXLS($filename, $headers, $data, $title);
        }
    }

    /**
     * Alias standar ekspor Excel (.xlsx) di seluruh modul Portal BIP
     */
    public static function exportExcel(string $filename, array $headers, array $data, string $title = 'Data'): void
    {
        self::exportXLSX($filename, $headers, $data, $title);
    }

    /**
     * Export data to Native XML Spreadsheet 2003 (.xls) with beautiful formatting
     */
    public static function exportXLS(string $filename, array $headers, array $data, string $title = 'Data'): void
    {
        $filename = preg_replace('/\.(csv|xls|xlsx)$/i', '', $filename) . '.xls';
        $safeTitle = self::sanitizeSheetName($title);

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        ?>
        <Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
                  xmlns:o="urn:schemas-microsoft-com:office:office"
                  xmlns:x="urn:schemas-microsoft-com:office:excel"
                  xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
                  xmlns:html="http://www.w3.org/TR/REC-html40">
            <Styles>
                <Style ss:ID="Default" ss:Name="Normal">
                    <Alignment ss:Vertical="Center"/>
                    <Font ss:FontName="Calibri" ss:Size="11" ss:Color="#0F172A"/>
                </Style>
                <Style ss:ID="Header">
                    <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0284C7"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0284C7"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0284C7"/>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0284C7"/>
                    </Borders>
                    <Font ss:FontName="Calibri" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
                    <Interior ss:Color="#0284C7" ss:Pattern="Solid"/>
                </Style>
                <Style ss:ID="DataRow">
                    <Alignment ss:Vertical="Center"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                    </Borders>
                </Style>
                <Style ss:ID="DataRowCenter">
                    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                    </Borders>
                </Style>
                <Style ss:ID="DataRowRight">
                    <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
                    </Borders>
                    <NumberFormat ss:Format="#,##0"/>
                </Style>
            </Styles>
            <Worksheet ss:Name="<?= htmlspecialchars($safeTitle, ENT_XML1 | ENT_QUOTES, 'UTF-8') ?>">
                <Table>
                    <?php foreach ($headers as $h): ?>
                        <Column ss:Width="<?= max(120, strlen($h) * 9) ?>"/>
                    <?php endforeach; ?>
                    <Row ss:Height="30">
                        <?php foreach ($headers as $h): ?>
                            <Cell ss:StyleID="Header"><Data ss:Type="String"><?= htmlspecialchars($h) ?></Data></Cell>
                        <?php endforeach; ?>
                    </Row>
                    <?php foreach ($data as $row): ?>
                        <Row ss:Height="22">
                            <?php foreach ($row as $val): 
                                $isNumeric = is_int($val) || is_float($val);
                            ?>
                                <?php if ($isNumeric): ?>
                                    <Cell ss:StyleID="DataRowRight"><Data ss:Type="Number"><?= $val ?></Data></Cell>
                                <?php else: ?>
                                    <Cell ss:StyleID="DataRow"><Data ss:Type="String"><?= htmlspecialchars((string)($val ?? '')) ?></Data></Cell>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </Row>
                    <?php endforeach; ?>
                </Table>
            </Worksheet>
        </Workbook>
        <?php
        exit;
    }

    /**
     * Download Excel Template for Import
     */
    public static function downloadTemplate(string $filename, array $headers, array $sampleRows = []): void
    {
        if (str_ends_with(strtolower($filename), '.csv')) {
            $filename = substr($filename, 0, -4) . '.xls';
        } elseif (!str_ends_with(strtolower($filename), '.xls')) {
            $filename .= '.xls';
        }
        self::exportXLS($filename, $headers, $sampleRows, 'Template Import');
    }

    /**
     * Legacy CSV wrapper — diarahkan otomatis ke Excel (.xlsx) agar seluruh export menggunakan format Excel
     */
    public static function exportCSV(string $filename, array $headers, array $data, string $title = 'Data'): void
    {
        self::exportExcel($filename, $headers, $data, $title);
    }

    /**
     * Parse uploaded spreadsheet file (Supports XLSX, XLS XML, HTML Table, and CSV)
     */
    public static function parseUpload(array $file, array $options = []): array
    {
        if (!isset($file['tmp_name']) || !file_exists($file['tmp_name'])) {
            throw new Exception("File upload tidak ditemukan.");
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Terjadi kesalahan saat upload file (Kode: {$file['error']}).");
        }

        $filePath = $file['tmp_name'];
        $origName = $file['name'] ?? '';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // Read file header bytes
        $handle = fopen($filePath, 'rb');
        $magic = fread($handle, 8);
        fclose($handle);

        // 1. Check if XLSX (Zip format starting with 'PK\x03\x04')
        if (str_starts_with($magic, "PK\x03\x04") || $ext === 'xlsx') {
            try {
                return self::parseXLSX($filePath, $options);
            } catch (Throwable $e) {
                // Fallback to text parsing if zip fails
            }
        }

        $content = file_get_contents($filePath);

        // 2. Check if XML Spreadsheet 2003
        if (stripos($content, '<Workbook') !== false && stripos($content, '<Table') !== false) {
            return self::parseXMLSpreadsheet($content);
        }

        // 3. Check if HTML Table (.xls generated from HTML)
        if (stripos($content, '<table') !== false && stripos($content, '<tr') !== false) {
            return self::parseHTMLTable($content);
        }

        // 4. Default: Parse as CSV / TXT
        return self::parseCSV($filePath);
    }

    /**
     * Format angka Excel sesuai numFmtId / formatCode dari xl/styles.xml (misal #,##0 -> 600.000, Rp #,##0 -> Rp 600.000)
     */
    private static function formatXlsxNumericValue(string $rawVal, int $numFmtId, string $formatCode): string
    {
        if (!is_numeric($rawVal)) {
            return $rawVal;
        }

        $num = (float)$rawVal;
        $codeClean = trim($formatCode);
        // Ambil bagian format angka positif (sebelum ';' pertama)
        $posSection = explode(';', $codeClean)[0] ?? '';
        // Deteksi mata uang Rupiah sebelum menghapus bracket/quote (termasuk [$Rp-421], "Rp ", Rp.)
        $hasRp = (bool)preg_match('/(?:^|[\[\$\s"\'])Rp\.?(?:[\s"\'\-\]]|$)/i', $posSection);
        // Bersihkan tag warna/locale [Red], [$Rp-421] dan literal string "..."
        $stripped = preg_replace('/\[[^\]]*\]/', '', $posSection);
        $stripped = preg_replace('/"[^"]*"/', '', (string)$stripped);
        $stripped = str_replace('\\', '', (string)$stripped);

        // Built-in Excel thousands/currency format IDs: 3,4,5,6,7,8,37,38,39,40,41,42,43,44
        $builtinThousandsIds = [3, 4, 5, 6, 7, 8, 37, 38, 39, 40, 41, 42, 43, 44];
        $hasThousandsGrouping = in_array($numFmtId, $builtinThousandsIds, true)
            || (bool)preg_match('/[#0]\s*,\s*[#0]{2,}/', $stripped);

        if ($hasThousandsGrouping) {
            $roundedInt = round($num);
            $hasFraction = abs($num - $roundedInt) > 0.00001;
            $formatted = $hasFraction
                ? rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',')
                : number_format($roundedInt, 0, ',', '.');
            return $hasRp ? ('Rp ' . $formatted) : $formatted;
        }

        return $rawVal;
    }

    /**
     * Parse modern Microsoft Excel OpenXML (.xlsx) files
     */
    public static function parseXLSX(string $filePath, array $options = []): array
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception("Ekstensi ZipArchive PHP tidak aktif.");
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Gagal membuka file Excel (.xlsx). Pastikan file tidak terkunci atau rusak.");
        }

        $formatNumbers = !empty($options['format_numbers']);
        $customNumFmts = [];
        $xfNumFmtIds = [];

        // 0. Optional: Read styles.xml untuk membaca format ribuan / mata uang (misal 600.000 / Rp 600.000)
        if ($formatNumbers) {
            $stylesXmlContent = $zip->getFromName('xl/styles.xml');
            if ($stylesXmlContent !== false) {
                $prev = libxml_use_internal_errors(true);
                $xmlSt = simplexml_load_string($stylesXmlContent);
                libxml_clear_errors();
                libxml_use_internal_errors($prev);

                if ($xmlSt !== false) {
                    if (isset($xmlSt->numFmts->numFmt)) {
                        foreach ($xmlSt->numFmts->numFmt as $nf) {
                            $nfId = (int)$nf['numFmtId'];
                            $customNumFmts[$nfId] = (string)$nf['formatCode'];
                        }
                    }
                    if (isset($xmlSt->cellXfs->xf)) {
                        $xfIdx = 0;
                        foreach ($xmlSt->cellXfs->xf as $xf) {
                            $xfNumFmtIds[$xfIdx] = (int)$xf['numFmtId'];
                            $xfIdx++;
                        }
                    }
                }
            }
        }

        // 1. Read Shared Strings
        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml !== false) {
            $prev = libxml_use_internal_errors(true);
            $xmlSS = simplexml_load_string($sharedStringsXml);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            if ($xmlSS !== false) {
                foreach ($xmlSS->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Locate Sheet 1
        $sheetXmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXmlContent === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (preg_match('#xl/worksheets/sheet\d+\.xml#i', $stat['name'])) {
                    $sheetXmlContent = $zip->getFromName($stat['name']);
                    break;
                }
            }
        }

        $zip->close();

        if ($sheetXmlContent === false) {
            throw new Exception("Worksheet lembar kerja Excel tidak ditemukan.");
        }

        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($sheetXmlContent);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false || !isset($xml->sheetData)) {
            throw new Exception("Format isi Excel tidak valid atau kosong.");
        }

        $rawRows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            $maxCol = -1;
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $colIdx = self::colLetterToIndex($ref);
                $type = (string)$c['t'];
                $val = '';

                if ($type === 's') {
                    $sIndex = intval((string)$c->v);
                    $val = $sharedStrings[$sIndex] ?? '';
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string)$c->is->t;
                } elseif (isset($c->v)) {
                    $val = (string)$c->v;
                    if ($formatNumbers && ($type === '' || $type === 'n') && isset($c['s']) && is_numeric($val)) {
                        $xfIdx = (int)$c['s'];
                        $nfId = $xfNumFmtIds[$xfIdx] ?? 0;
                        $nfCode = $customNumFmts[$nfId] ?? '';
                        if ($nfId > 0) {
                            $val = self::formatXlsxNumericValue($val, $nfId, $nfCode);
                        }
                    }
                }

                $rowData[$colIdx] = trim($val);
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }
            }

            if ($maxCol >= 0) {
                $normalizedRow = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalizedRow[$i] = $rowData[$i] ?? '';
                }

                $hasData = false;
                foreach ($normalizedRow as $cell) {
                    if ($cell !== '') {
                        $hasData = true;
                        break;
                    }
                }
                if ($hasData) {
                    $rawRows[] = $normalizedRow;
                }
            }
        }

        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map('trim', array_shift($rawRows));
        $rows = [];
        foreach ($rawRows as $row) {
            $rowObj = [];
            foreach ($headers as $idx => $header) {
                $rowObj[$header] = $row[$idx] ?? '';
            }
            $rowObj['_raw'] = $row;
            $rows[] = $rowObj;
        }

        return [
            'headers' => $headers,
            'rows' => $rows
        ];
    }

    /**
     * Parse XML Spreadsheet 2003 (.xls)
     */
    public static function parseXMLSpreadsheet(string $content): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false) {
            throw new Exception("Gagal membaca format XML Spreadsheet.");
        }

        $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $tables = $xml->xpath('//ss:Worksheet[1]//ss:Table');
        if (empty($tables)) {
            $tables = $xml->xpath('//Table');
        }

        $rawRows = [];
        if (!empty($tables)) {
            $table = $tables[0];
            $rows = $table->xpath('.//ss:Row');
            if (empty($rows)) {
                $rows = $table->xpath('.//Row');
            }

            foreach ($rows as $row) {
                $cells = $row->xpath('.//ss:Cell');
                if (empty($cells)) {
                    $cells = $row->xpath('.//Cell');
                }

                $rowData = [];
                $colIdx = 0;
                foreach ($cells as $cell) {
                    $indexAttr = (string)($cell->attributes('urn:schemas-microsoft-com:office:spreadsheet')['Index'] ?? '');
                    if ($indexAttr !== '') {
                        $colIdx = max(0, intval($indexAttr) - 1);
                    }
                    $dataTags = $cell->xpath('.//ss:Data');
                    if (empty($dataTags)) {
                        $dataTags = $cell->xpath('.//Data');
                    }
                    $val = !empty($dataTags) ? (string)$dataTags[0] : (string)$cell;
                    $rowData[$colIdx] = trim($val);
                    $colIdx++;
                }

                $maxCol = !empty($rowData) ? max(array_keys($rowData)) : -1;
                if ($maxCol >= 0) {
                    $normalizedRow = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $normalizedRow[$i] = $rowData[$i] ?? '';
                    }

                    $hasData = false;
                    foreach ($normalizedRow as $c) {
                        if ($c !== '') {
                            $hasData = true;
                            break;
                        }
                    }
                    if ($hasData) {
                        $rawRows[] = $normalizedRow;
                    }
                }
            }
        }

        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map('trim', array_shift($rawRows));
        $rows = [];
        foreach ($rawRows as $row) {
            $rowObj = [];
            foreach ($headers as $idx => $header) {
                $rowObj[$header] = $row[$idx] ?? '';
            }
            $rowObj['_raw'] = $row;
            $rows[] = $rowObj;
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * Parse HTML table format (.xls exported from web)
     */
    public static function parseHTMLTable(string $content): array
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        @$dom->loadHTML(mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $trs = $dom->getElementsByTagName('tr');
        $rawRows = [];
        foreach ($trs as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $node) {
                if (in_array(strtolower($node->nodeName), ['th', 'td'])) {
                    $cells[] = trim($node->textContent);
                }
            }
            if (!empty($cells)) {
                $hasData = false;
                foreach ($cells as $c) {
                    if ($c !== '') { $hasData = true; break; }
                }
                if ($hasData) {
                    $rawRows[] = $cells;
                }
            }
        }

        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map('trim', array_shift($rawRows));
        $rows = [];
        foreach ($rawRows as $row) {
            $rowObj = [];
            foreach ($headers as $idx => $header) {
                $rowObj[$header] = $row[$idx] ?? '';
            }
            $rowObj['_raw'] = $row;
            $rows[] = $rowObj;
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * Parse CSV file with auto-detected delimiter
     */
    public static function parseCSV(string $filePath): array
    {
        $content = file_get_contents($filePath);
        $firstLine = strtok($content, "\r\n");
        $delimiter = ';';
        if (substr_count($firstLine, ',') > substr_count($firstLine, ';')) {
            $delimiter = ',';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ';')) {
            $delimiter = "\t";
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new Exception("Gagal membaca file spreadsheet.");
        }

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headers = null;
        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $hasData = false;
            foreach ($data as $cell) {
                if (trim((string)$cell) !== '') {
                    $hasData = true;
                    break;
                }
            }
            if (!$hasData) continue;

            if ($headers === null) {
                $headers = array_map(function($h) {
                    return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h));
                }, $data);
            } else {
                $row = [];
                foreach ($headers as $index => $colName) {
                    $row[$colName] = isset($data[$index]) ? trim($data[$index]) : '';
                }
                $row['_raw'] = $data;
                $rows[] = $row;
            }
        }

        fclose($handle);
        return [
            'headers' => $headers ?? [],
            'rows' => $rows
        ];
    }
}
