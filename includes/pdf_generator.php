<?php
/**
 * AITS – Atharva IT Services
 * Official PDF Generator (Offer Letters & Certificates with Vector QR)
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

/**
 * Convert UTF-8 strings safely for core FPDF fonts (ISO-8859-1 / Windows-1252).
 */
function aits_pdf_str(string $value): string
{
    $normalized = str_replace(['–', '—', '•', '’', '‘', '“', '”'], ['-', '-', '*', "'", "'", '"', '"'], $value);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
        if ($converted !== false) {
            return $converted;
        }
    }
    return preg_replace('/[^\x20-\x7E]/', '?', $normalized) ?? $normalized;
}

/**
 * Ensure document output directory exists and return absolute storage path.
 */
function aits_ensure_doc_dir(): string
{
    $dir = dirname(__DIR__) . '/storage/documents';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

/**
 * Draw a crisp vector QR code on an FPDF canvas using kazuhikoarase/qrcode.php.
 */
function aits_draw_vector_qr(FPDF $pdf, string $data, float $x, float $y, float $sizeMm): void
{
    if (!class_exists('QRCode')) {
        return;
    }

    $qr = QRCode::getMinimumQRCode($data, QR_ERROR_CORRECT_LEVEL_M);
    $moduleCount = $qr->getModuleCount();
    if ($moduleCount <= 0) {
        return;
    }

    // White quiet-zone background
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect($x - 2, $y - 2, $sizeMm + 4, $sizeMm + 4, 'F');

    $cellSize = $sizeMm / $moduleCount;
    $pdf->SetFillColor(11, 31, 58); // AITS Navy Blue

    for ($r = 0; $r < $moduleCount; $r++) {
        for ($c = 0; $c < $moduleCount; $c++) {
            if ($qr->isDark($r, $c)) {
                $pdf->Rect($x + ($c * $cellSize), $y + ($r * $cellSize), $cellSize + 0.05, $cellSize + 0.05, 'F');
            }
        }
    }
}

/**
 * Generate an official AITS Internship Offer Letter PDF and return relative path.
 */
function aits_generate_offer_letter_pdf(array $data): string
{
    $docCode = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)($data['offer_letter_code'] ?? 'OFFER'));
    $dir     = aits_ensure_doc_dir();
    $relPath = 'storage/documents/offer_' . $docCode . '.pdf';
    $absPath = $dir . '/offer_' . $docCode . '.pdf';

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(20, 18, 20);
    $pdf->AddPage();

    // Top Navy & Royal Header Band
    $pdf->SetFillColor(11, 31, 58);
    $pdf->Rect(0, 0, 210, 34, 'F');
    $pdf->SetFillColor(29, 95, 214);
    $pdf->Rect(0, 34, 210, 2.5, 'F');

    $logoPath = dirname(__DIR__) . '/assets/images/aits-logo-sm.png';
    if (is_file($logoPath)) {
        $pdf->Image($logoPath, 18, 6, 22, 22);
    }

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetXY(45, 9);
    $pdf->Cell(145, 7, aits_pdf_str('AITS - ATHARVA IT SERVICES'), 0, 1, 'L');
    $pdf->SetFont('Arial', '', 9.5);
    $pdf->SetX(45);
    $pdf->SetTextColor(147, 197, 253);
    $pdf->Cell(145, 5, aits_pdf_str('Learn. Develop. Achieve.  |  aits.atharvacybercafe.store'), 0, 1, 'L');

    // Document Title
    $pdf->SetY(46);
    $pdf->SetTextColor(11, 31, 58);
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->Cell(0, 8, aits_pdf_str('OFFICIAL INTERNSHIP OFFER LETTER'), 0, 1, 'C');
    $pdf->Ln(4);

    // Metadata Row
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(29, 95, 214);
    $pdf->Cell(90, 6, aits_pdf_str('Offer Letter ID: ' . $docCode), 0, 0, 'L');
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(80, 6, aits_pdf_str('Issue Date: ' . ($data['issued_date'] ?? date('d M Y'))), 0, 1, 'R');
    $pdf->Ln(4);

    // Recipient Block
    $pdf->SetFillColor(244, 247, 251);
    $pdf->SetDrawColor(219, 234, 254);
    $pdf->Rect(20, $pdf->GetY(), 170, 26, 'DF');
    $yBox = $pdf->GetY() + 4;
    $pdf->SetXY(25, $yBox);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(11, 31, 58);
    $pdf->Cell(160, 6, aits_pdf_str('To: ' . ($data['student_name'] ?? 'Student')), 0, 1);
    $pdf->SetX(25);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(51, 65, 85);
    $pdf->Cell(160, 5.5, aits_pdf_str('Student ID: ' . ($data['student_id'] ?? '') . '   |   Course: ' . ($data['course'] ?? '')), 0, 1);
    $pdf->SetX(25);
    $pdf->Cell(160, 5.5, aits_pdf_str('College: ' . ($data['college_name'] ?? '')), 0, 1);
    $pdf->SetY($yBox + 26);

    // Letter Body
    $pdf->SetFont('Arial', '', 10.5);
    $pdf->SetTextColor(30, 41, 59);
    $pdf->MultiCell(0, 6.2, aits_pdf_str(
        "Dear " . ($data['student_name'] ?? 'Student') . ",\n\n"
        . "We are pleased to offer you an internship opportunity with AITS - Atharva IT Services based on your application and eligibility review. Below are the confirmed program details:"
    ));
    $pdf->Ln(4);

    // Program Details Table
    $details = [
        ['Internship Program', (string)($data['program_title'] ?? '')],
        ['Program Track',      (string)($data['program_track'] ?? '')],
        ['Learning Mode',      (string)($data['learning_mode'] ?? '')],
        ['Duration',           (string)($data['duration'] ?: 'As per program schedule')],
        ['Student ID',         (string)($data['student_id'] ?? '')],
    ];
    foreach ($details as $row) {
        $pdf->SetFillColor(248, 250, 254);
        $pdf->SetDrawColor(226, 232, 240);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->Cell(58, 8, aits_pdf_str($row[0]), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetTextColor(11, 31, 58);
        $pdf->Cell(112, 8, aits_pdf_str($row[1]), 1, 1, 'L', false);
    }

    $pdf->Ln(6);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(51, 65, 85);
    $pdf->MultiCell(0, 6, aits_pdf_str(
        "During this internship, you are expected to complete practical tasks, adhere to program guidelines, and submit assigned project deliverables on time. Upon successful completion of all program requirements, you will be eligible to receive your official AITS completion certificate.\n\n"
        . "We look forward to supporting your learning and technical growth at AITS."
    ));

    // Signature Block
    $pdf->Ln(14);
    $pdf->SetFont('Arial', 'B', 10.5);
    $pdf->SetTextColor(11, 31, 58);
    $pdf->Cell(0, 6, aits_pdf_str('Authorized Signatory'), 0, 1);
    $pdf->SetFont('Arial', '', 9.5);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(0, 5, aits_pdf_str('Program Coordinator - AITS - Atharva IT Services'), 0, 1);
    $pdf->Cell(0, 5, aits_pdf_str('Email: atharvastore@atharvacybercafe.store  |  Web: aits.atharvacybercafe.store'), 0, 1);

    $pdf->Output('F', $absPath);
    return $relPath;
}

/**
 * Generate an official AITS Landscape Certificate PDF with Vector QR Verification.
 * Supports: internship_certificate, training_certificate, project_certificate.
 */
function aits_generate_certificate_pdf(array $data): string
{
    $docCode = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)($data['certificate_code'] ?? 'CERT'));
    $dir     = aits_ensure_doc_dir();
    $relPath = 'storage/documents/cert_' . $docCode . '.pdf';
    $absPath = $dir . '/cert_' . $docCode . '.pdf';

    $certType = (string)($data['document_type'] ?? 'internship_certificate');
    $certHeading = 'INTERNSHIP COMPLETION CERTIFICATE';
    $bodyVerb = 'successfully completed the practical tasks and project requirements of the internship program in';
    if ($certType === 'training_certificate') {
        $certHeading = 'TRAINING COMPLETION CERTIFICATE';
        $bodyVerb = 'successfully completed the structured technical training program in';
    } elseif ($certType === 'project_certificate') {
        $certHeading = 'PROJECT COMPLETION CERTIFICATE';
        $bodyVerb = 'successfully designed, implemented, and completed the assigned technical project';
    }

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(20, 18, 20);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Outer & Inner Corporate Border
    $pdf->SetDrawColor(11, 31, 58);
    $pdf->SetLineWidth(2.2);
    $pdf->Rect(10, 10, 277, 190);
    $pdf->SetDrawColor(29, 95, 214);
    $pdf->SetLineWidth(0.7);
    $pdf->Rect(14, 14, 269, 182);

    // Top Accent Header Bar
    $pdf->SetFillColor(11, 31, 58);
    $pdf->Rect(14, 14, 269, 26, 'F');

    $logoPath = dirname(__DIR__) . '/assets/images/aits-logo-sm.png';
    if (is_file($logoPath)) {
        $pdf->Image($logoPath, 22, 16.5, 21, 21);
    }

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetXY(48, 18);
    $pdf->Cell(160, 8, aits_pdf_str('AITS - ATHARVA IT SERVICES'), 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(147, 197, 253);
    $pdf->SetX(48);
    $pdf->Cell(160, 5.5, aits_pdf_str('Learn. Develop. Achieve.  |  aits.atharvacybercafe.store'), 0, 1, 'L');

    // Certificate ID top-right
    $pdf->SetXY(195, 21);
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(80, 6, aits_pdf_str('Certificate ID: ' . $docCode), 0, 1, 'R');

    // Certificate Title
    $pdf->SetY(50);
    $pdf->SetTextColor(29, 95, 214);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 8, aits_pdf_str($certHeading), 0, 1, 'C');

    $pdf->SetY(63);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('Arial', '', 11.5);
    $pdf->Cell(0, 7, aits_pdf_str('This certificate is proudly presented to'), 0, 1, 'C');

    // Student Name
    $pdf->SetY(75);
    $pdf->SetTextColor(11, 31, 58);
    $pdf->SetFont('Arial', 'B', 26);
    $pdf->Cell(0, 12, aits_pdf_str((string)($data['student_name'] ?? 'Student')), 0, 1, 'C');

    $pdf->SetDrawColor(203, 213, 225);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(82, 89, 215, 89);

    $pdf->SetY(92);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(29, 95, 214);
    $pdf->Cell(0, 6, aits_pdf_str('Student ID: ' . ($data['student_id'] ?? '')), 0, 1, 'C');

    // Description
    $pdf->SetY(104);
    $pdf->SetFont('Arial', '', 12);
    $pdf->SetTextColor(30, 41, 59);
    $programText = (string)($data['program_title'] ?? '');
    if (!empty($data['duration_text'])) {
        $programText .= ' (' . $data['duration_text'] . ')';
    }
    $pdf->SetX(35);
    $pdf->MultiCell(227, 7, aits_pdf_str(
        "For having {$bodyVerb}\n\"" . $programText . "\"\nsubject to AITS program standards and evaluation criteria."
    ), 0, 'C');

    // Footer Row: Signature, QR Code, Date
    $pdf->SetDrawColor(148, 163, 184);
    $pdf->Line(28, 165, 92, 165);
    $pdf->SetXY(28, 167);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(11, 31, 58);
    $pdf->Cell(64, 5, aits_pdf_str('Program Coordinator'), 0, 1, 'C');
    $pdf->SetX(28);
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(64, 4.5, aits_pdf_str('AITS - Atharva IT Services'), 0, 1, 'C');

    // Vector QR Code in bottom center
    $verifyUrl = (string)($data['verify_url'] ?? 'https://aits.atharvacybercafe.store/verify-certificate.php?code=' . urlencode($docCode));
    aits_draw_vector_qr($pdf, $verifyUrl, 134, 142, 29);
    $pdf->SetXY(118, 173);
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(61, 4, aits_pdf_str('Scan QR to Verify Certificate'), 0, 1, 'C');

    // Date on right
    $pdf->Line(205, 165, 269, 165);
    $pdf->SetXY(205, 167);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(11, 31, 58);
    $pdf->Cell(64, 5, aits_pdf_str('Issued: ' . ($data['issued_date'] ?? date('d M Y'))), 0, 1, 'C');
    $pdf->SetX(205);
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(64, 4.5, aits_pdf_str('aits.atharvacybercafe.store'), 0, 1, 'C');

    $pdf->Output('F', $absPath);
    return $relPath;
}
