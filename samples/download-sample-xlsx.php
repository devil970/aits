<?php
/**
 * AITS – Genuine OpenXML (.xlsx) Sample Generator
 * Builds and streams a real Excel 2007+ workbook using ZipArchive
 * containing formatted fictional data + real SUM and AVERAGE formulas.
 */

if (!class_exists('ZipArchive')) {
    http_response_code(501);
    exit('ZipArchive PHP extension is required to build XLSX workbooks.');
}

function aits_sample_xlsx_rows(): array
{
    return [
        ['STU-101', 'Ananya Deshmukh', 'Web Development',  '10 Jan 2026', 1500, 92],
        ['STU-102', 'Rohan Kulkarni',  'Python Basics',    '12 Jan 2026', 1200, 88],
        ['STU-103', 'Priya Joshi',     'Web Development',  '15 Jan 2026', 1500, 95],
        ['STU-104', 'Karan Shinde',    'PHP & MySQL',      '18 Jan 2026', 1800, 84],
        ['STU-105', 'Neha Patil',      'Excel & Office',   '20 Jan 2026',  900, 91],
        ['STU-106', 'Vikram Nair',     'PHP & MySQL',      '22 Jan 2026', 1800, 79],
        ['STU-107', 'Sneha Jadhav',    'Web Development',  '25 Jan 2026', 1500, 96],
        ['STU-108', 'Aditya Verma',    'Excel & Office',   '28 Jan 2026',  900, 87],
    ];
}

function aits_xml_esc(string $v): string
{
    return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$rows = aits_sample_xlsx_rows();
$totalFee = 0;
$totalAtt = 0;
foreach ($rows as $r) {
    $totalFee += (int)$r[4];
    $totalAtt += (int)$r[5];
}
$avgAtt = round($totalAtt / count($rows), 2);

$sheetRowsXml = '';
// Row 1: Styled Header (style s="1")
$headers = ['Student ID', 'Full Name', 'Course Track', 'Join Date', 'Fee (INR)', 'Attendance (%)'];
$cols = ['A', 'B', 'C', 'D', 'E', 'F'];
$sheetRowsXml .= '<row r="1" ht="22" customHeight="1">';
foreach ($headers as $ci => $h) {
    $ref = $cols[$ci] . '1';
    $sheetRowsXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . aits_xml_esc($h) . '</t></is></c>';
}
$sheetRowsXml .= '</row>';

// Data Rows 2..9
foreach ($rows as $idx => $r) {
    $rowNum = $idx + 2;
    $sheetRowsXml .= '<row r="' . $rowNum . '">';
    $sheetRowsXml .= '<c r="A' . $rowNum . '" t="inlineStr" s="3"><is><t>' . aits_xml_esc($r[0]) . '</t></is></c>';
    $sheetRowsXml .= '<c r="B' . $rowNum . '" t="inlineStr" s="2"><is><t>' . aits_xml_esc($r[1]) . '</t></is></c>';
    $sheetRowsXml .= '<c r="C' . $rowNum . '" t="inlineStr" s="2"><is><t>' . aits_xml_esc($r[2]) . '</t></is></c>';
    $sheetRowsXml .= '<c r="D' . $rowNum . '" t="inlineStr" s="3"><is><t>' . aits_xml_esc($r[3]) . '</t></is></c>';
    $sheetRowsXml .= '<c r="E' . $rowNum . '" s="4"><v>' . (int)$r[4] . '</v></c>';
    $sheetRowsXml .= '<c r="F' . $rowNum . '" s="4"><v>' . (int)$r[5] . '</v></c>';
    $sheetRowsXml .= '</row>';
}

// Row 10: Real SUM & AVERAGE Formulas (style s="5")
$sheetRowsXml .= '<row r="10" ht="20" customHeight="1">';
$sheetRowsXml .= '<c r="A10" t="inlineStr" s="5"><is><t>SUMMARY (SAMPLE)</t></is></c>';
$sheetRowsXml .= '<c r="D10" t="inlineStr" s="5"><is><t>Total Fee / Avg %</t></is></c>';
$sheetRowsXml .= '<c r="E10" s="5"><f>SUM(E2:E9)</f><v>' . $totalFee . '</v></c>';
$sheetRowsXml .= '<c r="F10" s="5"><f>AVERAGE(F2:F9)</f><v>' . $avgAtt . '</v></c>';
$sheetRowsXml .= '</row>';

$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<cols>'
    . '<col min="1" max="1" width="14" customWidth="1"/>'
    . '<col min="2" max="2" width="22" customWidth="1"/>'
    . '<col min="3" max="3" width="20" customWidth="1"/>'
    . '<col min="4" max="4" width="16" customWidth="1"/>'
    . '<col min="5" max="5" width="14" customWidth="1"/>'
    . '<col min="6" max="6" width="16" customWidth="1"/>'
    . '</cols>'
    . '<sheetData>' . $sheetRowsXml . '</sheetData>'
    . '</worksheet>';

$stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<fonts count="3">'
    . '<font><sz val="11"/><name val="Calibri"/></font>'
    . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
    . '<font><b/><sz val="11"/><color rgb="FF0B1F3A"/><name val="Calibri"/></font>'
    . '</fonts>'
    . '<fills count="4">'
    . '<fill><patternFill patternType="none"/></fill>'
    . '<fill><patternFill patternType="gray125"/></fill>'
    . '<fill><patternFill patternType="solid"><fgColor rgb="FF0B1F3A"/></patternFill></fill>'
    . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF4FF"/></patternFill></fill>'
    . '</fills>'
    . '<borders count="2">'
    . '<border><left/><right/><top/><bottom/><diagonal/></border>'
    . '<border><left style="thin"><color rgb="FFD1DCEB"/></left><right style="thin"><color rgb="FFD1DCEB"/></right><top style="thin"><color rgb="FFD1DCEB"/></top><bottom style="thin"><color rgb="FFD1DCEB"/></bottom></border>'
    . '</borders>'
    . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    . '<cellXfs count="6">'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
    . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
    . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
    . '</cellXfs>'
    . '</styleSheet>';

$contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    . '<Default Extension="xml" ContentType="application/xml"/>'
    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
    . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
    . '</Types>';

$rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
    . '</Relationships>';

$wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
    . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
    . '</Relationships>';

$workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
    . '<sheets><sheet name="Cleaned Student Data" sheetId="1" r:id="rId1"/></sheets>'
    . '</workbook>';

$tmpXlsx = tempnam(sys_get_temp_dir(), 'aits_xlsx_');
$zip = new ZipArchive();
if ($zip->open($tmpXlsx, ZipArchive::OVERWRITE) !== true) {
    @unlink($tmpXlsx);
    http_response_code(500);
    exit('Unable to build sample XLSX workbook.');
}

$zip->addFromString('[Content_Types].xml', $contentTypesXml);
$zip->addFromString('_rels/.rels', $rootRelsXml);
$zip->addFromString('xl/workbook.xml', $workbookXml);
$zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsXml);
$zip->addFromString('xl/styles.xml', $stylesXml);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
$zip->close();

$bytes = file_get_contents($tmpXlsx);
@unlink($tmpXlsx);

if (ob_get_length()) {
    @ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="AITS_Sample_Cleaned_Student_Data.xlsx"');
header('Content-Length: ' . strlen((string)$bytes));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
echo $bytes;
exit;
