<?php
/**
 * core/ExcelHelper.php
 * Helper untuk Export, Template, dan Import Excel (SpreadsheetML / CSV)
 * Mendukung format string murni sehingga angka NIM, NIP, dan No HP tidak berubah menjadi scientific notation.
 */

class ExcelHelper
{
    /**
     * Download file Excel (.xls SpreadsheetML)
     */
    public static function exportXml(string $filename, string $sheetTitle, array $headers, array $rows): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate');
            header('Pragma: public');
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
  <Author>Sistem SIDANG TIK PNJ</Author>
  <Created><?= date('Y-m-d\TH:i:s\Z') ?></Created>
 </DocumentProperties>
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Borders/>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <Interior/>
   <NumberFormat/>
   <Protection/>
  </Style>
  <Style ss:ID="Header">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#004684" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="CellText">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
  <Style ss:ID="CellCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
  <Style ss:ID="SampleCell">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#64748B" ss:Italic="1"/>
   <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="@"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="<?= htmlspecialchars(substr($sheetTitle, 0, 31)) ?>">
  <Table ss:DefaultRowHeight="22">
   <!-- Header Row -->
   <Row ss:Height="26">
    <?php foreach ($headers as $h): ?>
     <Cell ss:StyleID="Header"><Data ss:Type="String"><?= htmlspecialchars((string) $h) ?></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <!-- Data Rows -->
   <?php foreach ($rows as $row): ?>
   <Row ss:Height="22">
    <?php foreach ($row as $val): ?>
     <Cell ss:StyleID="CellText"><Data ss:Type="String"><?= htmlspecialchars((string) $val) ?></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <?php endforeach; ?>
  </Table>
  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
   <FreezePanes/>
   <FrozenNoSplit/>
   <SplitPane>1</SplitPane>
   <SplitPaneRow>1</SplitPaneRow>
   <TopRowBottomPane>1</TopRowBottomPane>
  </WorksheetOptions>
 </Worksheet>
</Workbook>
        <?php
        exit;
    }

    /**
     * Download Template Excel (.xls) — hanya header + baris kosong, tanpa data contoh
     */
    public static function exportTemplate(string $filename, string $sheetTitle, array $headers, int $emptyRows = 20): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate');
            header('Pragma: public');
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
  <Author>Sistem SIDANG TIK PNJ</Author>
 </DocumentProperties>
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
  </Style>
  <Style ss:ID="Header">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#004684" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="InputCell">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="<?= htmlspecialchars(substr($sheetTitle, 0, 31)) ?>">
  <Table ss:DefaultRowHeight="22">
   <!-- Header Row -->
   <Row ss:Height="26">
    <?php foreach ($headers as $h): ?>
     <Cell ss:StyleID="Header"><Data ss:Type="String"><?= htmlspecialchars((string) $h) ?></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <!-- Empty rows for user input -->
   <?php for ($i = 0; $i < $emptyRows; $i++): ?>
   <Row ss:Height="22">
    <?php foreach ($headers as $h): ?>
     <Cell ss:StyleID="InputCell"><Data ss:Type="String"></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <?php endfor; ?>
  </Table>
 </Worksheet>
</Workbook>
        <?php
        exit;
    }

    /**
     * Membaca file yang di-upload (Mendukung .csv dan XML Spreadsheet .xls)
     * Mengembalikan array baris asosiatif berdasarkan header kolom.
     */
    public static function parseUploadedFile(string $filePath): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new Exception("File tidak dapat dibaca atau tidak ditemukan.");
        }

        $content = file_get_contents($filePath);
        $rows = [];

        // 1. Cek apakah format XML Spreadsheet (Excel 2003 XML)
        if (strpos($content, '<?xml') !== false && strpos($content, 'urn:schemas-microsoft-com:office:spreadsheet') !== false) {
            $rows = self::parseXmlSpreadsheet($content);
        } else {
            // 2. Fallback ke CSV parser (dengan deteksi separator koma / titik koma)
            $rows = self::parseCsv($filePath);
        }

        return $rows;
    }

    /**
     * Parser XML Spreadsheet
     */
    private static function parseXmlSpreadsheet(string $xmlContent): array
    {
        $xml = @simplexml_load_string($xmlContent);
        if ($xml === false) {
            throw new Exception("Format file XML Spreadsheet tidak valid.");
        }

        // Daftarkan namespace ss
        $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $tables = $xml->xpath('//ss:Worksheet[1]//ss:Table');

        if (empty($tables)) {
            return [];
        }

        $table = $tables[0];
        $table->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $xmlRows = $table->xpath('ss:Row');

        if (empty($xmlRows)) {
            return [];
        }

        $rawRows = [];
        foreach ($xmlRows as $r) {
            $r->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            $cells = $r->xpath('ss:Cell');
            $rowVals = [];
            foreach ($cells as $c) {
                $c->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
                $data = $c->xpath('ss:Data');
                $val = !empty($data) ? (string) $data[0] : '';
                $rowVals[] = trim($val);
            }
            if (!empty(array_filter($rowVals, fn($v) => $v !== ''))) {
                $rawRows[] = $rowVals;
            }
        }

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map('strtolower', array_map('trim', $rawRows[0]));
        $result = [];

        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $assoc = [];
            foreach ($headers as $idx => $h) {
                $assoc[$h] = $row[$idx] ?? '';
            }
            $result[] = $assoc;
        }

        return $result;
    }

    /**
     * Parser CSV (Otomatis mendeteksi pemisah koma vs titik koma)
     */
    private static function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new Exception("Gagal membuka file CSV.");
        }

        // Baca baris pertama untuk deteksi delimiter
        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        // Lewati BOM UTF-8 jika ada
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $rawRows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $cleaned = array_map('trim', $row);
            if (!empty(array_filter($cleaned, fn($v) => $v !== ''))) {
                $rawRows[] = $cleaned;
            }
        }
        fclose($handle);

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map('strtolower', array_map('trim', $rawRows[0]));
        $result = [];

        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $assoc = [];
            foreach ($headers as $idx => $h) {
                $assoc[$h] = $row[$idx] ?? '';
            }
            $result[] = $assoc;
        }

        return $result;
    }
}
