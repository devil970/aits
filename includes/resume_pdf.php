<?php
/**
 * AITS – Atharva IT Services
 * True Text-Based ATS-Friendly A4 Resume PDF Generator (FPDF)
 *
 * Generates selectable, searchable single-column A4 PDFs with proper
 * page-break protection, standard headings, and zero complex tables/icons.
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/resume_helpers.php';

class AitsResumePdf extends FPDF
{
    public string $footerName = '';

    public function Footer(): void
    {
        $this->SetY(-11);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(120, 130, 145);
        $label = $this->footerName !== '' ? $this->footerName . '  |  ' : '';
        $this->Cell(0, 5, aits_pdf_str_resume($label . 'Page ' . $this->PageNo() . ' of {nb}'), 0, 0, 'R');
    }

    /**
     * Prevent headings or small entries from breaking awkwardly across pages.
     */
    public function ensureSpace(float $requiredMm): void
    {
        if ($this->GetY() + $requiredMm > $this->PageBreakTrigger) {
            $this->AddPage();
        }
    }

    /**
     * Render a clean wrapped bullet point with hanging indent.
     */
    public function writeBullet(string $text, string $fontFamily, float $fontSize = 9.5, array $textRgb = [35, 45, 60]): void
    {
        $clean = trim($text);
        if ($clean === '') {
            return;
        }
        $this->ensureSpace(9);
        $leftX = $this->lMargin;
        $this->SetFont($fontFamily, '', $fontSize);
        $this->SetTextColor($textRgb[0], $textRgb[1], $textRgb[2]);
        $this->SetX($leftX + 3);
        $this->Cell(4, 4.8, chr(149), 0, 0, 'L');
        $this->SetX($leftX + 7);
        $this->MultiCell($this->w - $this->lMargin - $this->rMargin - 7, 4.8, aits_pdf_str_resume($clean), 0, 'L');
    }
}

/**
 * Convert UTF-8 strings cleanly for core PDF fonts while preserving readability.
 */
function aits_pdf_str_resume(string $value): string
{
    $normalized = str_replace(
        ['–', '—', '•', '’', '‘', '“', '”', '→', '✓'],
        ['-', '-', '*', "'", "'", '"', '"', '->', '*'],
        $value
    );
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
        if ($converted !== false) {
            return $converted;
        }
    }
    return preg_replace('/[^\x20-\x7E]/', '?', $normalized) ?? $normalized;
}

/**
 * Derive clean ATS-safe download filename such as Rahul_Sharma_Resume.pdf.
 */
function aits_build_resume_pdf_filename(array $data): string
{
    $name = trim((string)($data['personal_details']['full_name'] ?? ''));
    if ($name === '') {
        $name = 'Candidate';
    }
    $safe = preg_replace('/[^A-Za-z0-9]+/', '_', $name) ?? 'Candidate';
    $safe = trim($safe, '_');
    if ($safe === '') {
        $safe = 'Candidate';
    }
    return $safe . '_Resume.pdf';
}

/**
 * Stream or return a text-based A4 ATS Resume PDF using the selected template.
 *
 * @param string $outputMode 'D' (download), 'I' (inline), or 'S' (string)
 */
function aits_render_resume_pdf(array $data, string $outputMode = 'D', ?string $overridePhotoAbs = null): ?string
{
    $templates   = aits_resume_templates();
    $tplKey      = (string)($data['selected_template'] ?? 'classic');
    $tpl         = $templates[$tplKey] ?? $templates['classic'];
    $sectionOrder = $tpl['section_order'];

    // Per-template subtle typography & accent palette (all high-contrast ATS readable)
    $styles = [
        'classic' => [
            'font'      => 'Times',
            'accent'    => [11, 31, 58],
            'heading'   => [11, 31, 58],
            'muted'     => [75, 85, 99],
            'headerAlign' => 'C',
            'ruleWidth' => 0.45,
        ],
        'modern' => [
            'font'      => 'Helvetica',
            'accent'    => [29, 95, 214],
            'heading'   => [15, 23, 42],
            'muted'     => [71, 85, 105],
            'headerAlign' => 'L',
            'ruleWidth' => 0.4,
        ],
        'fresher' => [
            'font'      => 'Helvetica',
            'accent'    => [20, 74, 166],
            'heading'   => [11, 31, 58],
            'muted'     => [71, 85, 105],
            'headerAlign' => 'L',
            'ruleWidth' => 0.35,
        ],
        'technical' => [
            'font'      => 'Helvetica',
            'accent'    => [15, 23, 42],
            'heading'   => [15, 23, 42],
            'muted'     => [71, 85, 105],
            'headerAlign' => 'L',
            'ruleWidth' => 0.4,
        ],
        'experienced' => [
            'font'      => 'Helvetica',
            'accent'    => [11, 31, 58],
            'heading'   => [11, 31, 58],
            'muted'     => [71, 85, 105],
            'headerAlign' => 'L',
            'ruleWidth' => 0.5,
        ],
        'academic' => [
            'font'      => 'Times',
            'accent'    => [30, 58, 138],
            'heading'   => [15, 23, 42],
            'muted'     => [71, 85, 105],
            'headerAlign' => 'L',
            'ruleWidth' => 0.35,
        ],
    ];
    $st = $styles[$tplKey] ?? $styles['classic'];
    $font = $st['font'];

    $p = $data['personal_details'];
    $pdf = new AitsResumePdf('P', 'mm', 'A4');
    $pdf->AliasNbPages();
    $pdf->SetTitle(aits_pdf_str_resume($p['full_name'] . ' - Resume'));
    $pdf->SetAuthor(aits_pdf_str_resume($p['full_name']));
    $pdf->SetCreator('AITS ATS Resume Builder');
    $pdf->SetMargins(15, 14, 15);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->footerName = $p['full_name'];
    $pdf->AddPage();

    $contentW = 210 - 30; // 180mm printable width

    // Optional photo ONLY when enabled and template supports photo
    $photoAbs = null;
    if (!empty($data['include_photo']) && !empty($tpl['supports_photo'])) {
        if ($overridePhotoAbs !== null && is_file($overridePhotoAbs)) {
            $photoAbs = $overridePhotoAbs;
        } elseif (!empty($data['photo_path'])) {
            $photoAbs = aits_resolve_safe_resume_photo($data['photo_path']);
        }
    }

    // Header Section
    $headerTextW = $photoAbs !== null ? ($contentW - 28) : $contentW;
    $startY = $pdf->GetY();

    if ($photoAbs !== null) {
        $photoW = 23;
        $photoH = 26;
        $pdf->SetDrawColor(210, 218, 230);
        $pdf->Rect(15 + $contentW - $photoW, $startY, $photoW, $photoH);
        @$pdf->Image($photoAbs, 15 + $contentW - $photoW + 0.5, $startY + 0.5, $photoW - 1, $photoH - 1);
    }

    $pdf->SetFont($font, 'B', 19);
    $pdf->SetTextColor($st['heading'][0], $st['heading'][1], $st['heading'][2]);
    $pdf->Cell($headerTextW, 8, aits_pdf_str_resume(mb_strtoupper($p['full_name'])), 0, 1, $photoAbs ? 'L' : $st['headerAlign']);

    if ($data['target_job_role'] !== '') {
        $pdf->SetFont($font, 'B', 10.5);
        $pdf->SetTextColor($st['accent'][0], $st['accent'][1], $st['accent'][2]);
        $pdf->Cell($headerTextW, 5.5, aits_pdf_str_resume($data['target_job_role']), 0, 1, $photoAbs ? 'L' : $st['headerAlign']);
    }

    $contactParts = array_filter([
        $p['email'],
        $p['mobile'],
        $p['location'],
    ]);
    if (!empty($contactParts)) {
        $pdf->SetFont($font, '', 9.2);
        $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
        $pdf->MultiCell($headerTextW, 4.8, aits_pdf_str_resume(implode('  |  ', $contactParts)), 0, $photoAbs ? 'L' : $st['headerAlign']);
    }

    $linkParts = array_filter([
        $p['linkedin'] !== '' ? 'LinkedIn: ' . $p['linkedin'] : '',
        $p['github'] !== '' ? 'GitHub: ' . $p['github'] : '',
        $p['portfolio'] !== '' ? 'Portfolio: ' . $p['portfolio'] : '',
    ]);
    if (!empty($linkParts)) {
        $pdf->SetFont($font, '', 8.7);
        $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
        $pdf->MultiCell($headerTextW, 4.5, aits_pdf_str_resume(implode('  |  ', $linkParts)), 0, $photoAbs ? 'L' : $st['headerAlign']);
    }

    if ($photoAbs !== null && $pdf->GetY() < ($startY + 28)) {
        $pdf->SetY($startY + 28);
    }

    $pdf->Ln(2);
    $pdf->SetDrawColor($st['accent'][0], $st['accent'][1], $st['accent'][2]);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
    $pdf->SetLineWidth(0.2);
    $pdf->Ln(3.5);

    // Helper for ATS Section Heading
    $renderSectionHeading = static function (string $title) use ($pdf, $font, $st): void {
        $pdf->ensureSpace(18);
        $pdf->Ln(1.5);
        $pdf->SetFont($font, 'B', 11);
        $pdf->SetTextColor($st['accent'][0], $st['accent'][1], $st['accent'][2]);
        $pdf->Cell(0, 5.5, aits_pdf_str_resume(strtoupper($title)), 0, 1, 'L');
        $pdf->SetDrawColor(200, 210, 224);
        $pdf->SetLineWidth($st['ruleWidth']);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->SetLineWidth(0.2);
        $pdf->Ln(2.5);
    };

    // Helper for splitting multiline bullet text cleanly
    $splitLines = static function (string $text): array {
        $rawLines = preg_split('/\n+/', trim($text)) ?: [];
        $out = [];
        foreach ($rawLines as $line) {
            $cleaned = ltrim(trim($line), "-*• \t");
            if ($cleaned !== '') {
                $out[] = $cleaned;
            }
        }
        return $out;
    };

    foreach ($sectionOrder as $secKey) {
        if ($secKey === 'summary') {
            $sumText = trim($data['professional_summary']['summary']);
            $objText = trim($data['professional_summary']['objective']);
            if ($sumText === '' && $objText === '') {
                continue;
            }
            if ($sumText !== '') {
                $renderSectionHeading('Professional Summary');
                $pdf->SetFont($font, '', 9.5);
                $pdf->SetTextColor(35, 45, 60);
                $pdf->MultiCell($contentW, 4.9, aits_pdf_str_resume($sumText), 0, 'L');
                $pdf->Ln(1.5);
            }
            if ($objText !== '') {
                $renderSectionHeading('Career Objective');
                $pdf->SetFont($font, '', 9.5);
                $pdf->SetTextColor(35, 45, 60);
                $pdf->MultiCell($contentW, 4.9, aits_pdf_str_resume($objText), 0, 'L');
                $pdf->Ln(1.5);
            }
        } elseif ($secKey === 'skills') {
            if (empty($data['skills_data'])) {
                continue;
            }
            $renderSectionHeading('Technical & Professional Skills');
            $pdf->SetFont($font, '', 9.5);
            $pdf->SetTextColor(35, 45, 60);
            $pdf->MultiCell($contentW, 5.2, aits_pdf_str_resume(implode('  |  ', $data['skills_data'])), 0, 'L');
            $pdf->Ln(1.5);
        } elseif ($secKey === 'experience') {
            if (empty($data['experience_data'])) {
                continue;
            }
            $renderSectionHeading('Work Experience & Internships');
            foreach ($data['experience_data'] as $exp) {
                $pdf->ensureSpace(18);
                $dateSpan = trim(($exp['start_date'] !== '' ? $exp['start_date'] : '') . (($exp['start_date'] !== '' && $exp['end_date'] !== '') ? ' - ' : '') . $exp['end_date']);
                $pdf->SetFont($font, 'B', 10);
                $pdf->SetTextColor($st['heading'][0], $st['heading'][1], $st['heading'][2]);
                $pdf->Cell(125, 5, aits_pdf_str_resume($exp['job_title'] !== '' ? $exp['job_title'] : $exp['company']), 0, 0, 'L');
                $pdf->SetFont($font, '', 9);
                $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
                $pdf->Cell(55, 5, aits_pdf_str_resume($dateSpan), 0, 1, 'R');

                if ($exp['company'] !== '' && $exp['job_title'] !== '') {
                    $pdf->SetFont($font, 'I', 9.2);
                    $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
                    $pdf->Cell($contentW, 4.6, aits_pdf_str_resume($exp['company']), 0, 1, 'L');
                }

                foreach ($splitLines($exp['responsibilities']) as $line) {
                    $pdf->writeBullet($line, $font);
                }
                foreach ($splitLines($exp['achievements']) as $achLine) {
                    $pdf->writeBullet('Achievement: ' . $achLine, $font);
                }
                $pdf->Ln(2);
            }
        } elseif ($secKey === 'projects') {
            if (empty($data['projects_data'])) {
                continue;
            }
            $renderSectionHeading('Projects');
            foreach ($data['projects_data'] as $proj) {
                $pdf->ensureSpace(18);
                $pdf->SetFont($font, 'B', 10);
                $pdf->SetTextColor($st['heading'][0], $st['heading'][1], $st['heading'][2]);
                $pdf->Cell($contentW, 5, aits_pdf_str_resume($proj['title']), 0, 1, 'L');

                if ($proj['technologies'] !== '') {
                    $pdf->SetFont($font, 'I', 9);
                    $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
                    $pdf->MultiCell($contentW, 4.6, aits_pdf_str_resume('Technologies Used: ' . $proj['technologies']), 0, 'L');
                }
                foreach ($splitLines($proj['description']) as $line) {
                    $pdf->writeBullet($line, $font);
                }
                foreach ($splitLines($proj['contributions']) as $cLine) {
                    $pdf->writeBullet('Key Contribution: ' . $cLine, $font);
                }
                if ($proj['url'] !== '') {
                    $pdf->SetFont($font, '', 8.8);
                    $pdf->SetTextColor($st['accent'][0], $st['accent'][1], $st['accent'][2]);
                    $pdf->MultiCell($contentW, 4.5, aits_pdf_str_resume('Project Link: ' . $proj['url']), 0, 'L');
                }
                $pdf->Ln(2);
            }
        } elseif ($secKey === 'education') {
            if (empty($data['education_data'])) {
                continue;
            }
            $renderSectionHeading('Education');
            foreach ($data['education_data'] as $edu) {
                $pdf->ensureSpace(15);
                $titleLine = trim($edu['degree'] . ($edu['specialization'] !== '' ? ' - ' . $edu['specialization'] : ''));
                if ($titleLine === '') {
                    $titleLine = $edu['qualification'];
                }
                $pdf->SetFont($font, 'B', 9.8);
                $pdf->SetTextColor($st['heading'][0], $st['heading'][1], $st['heading'][2]);
                $pdf->Cell(135, 5, aits_pdf_str_resume($titleLine), 0, 0, 'L');

                $pdf->SetFont($font, '', 9);
                $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
                $pdf->Cell(45, 5, aits_pdf_str_resume($edu['passing_year']), 0, 1, 'R');

                $subParts = array_filter([
                    $edu['institution'],
                    $edu['qualification'] !== '' && $edu['degree'] !== '' ? $edu['qualification'] : '',
                    $edu['grade'] !== '' ? 'Score/CGPA: ' . $edu['grade'] : '',
                ]);
                if (!empty($subParts)) {
                    $pdf->SetFont($font, '', 9.2);
                    $pdf->SetTextColor(45, 55, 72);
                    $pdf->MultiCell($contentW, 4.6, aits_pdf_str_resume(implode('  |  ', $subParts)), 0, 'L');
                }
                $pdf->Ln(1.5);
            }
        } elseif ($secKey === 'certifications') {
            if (empty($data['certifications_data'])) {
                continue;
            }
            $renderSectionHeading('Certifications & Achievements');
            foreach ($data['certifications_data'] as $cert) {
                $pdf->ensureSpace(12);
                $certTitle = trim($cert['name'] . ($cert['organization'] !== '' ? ' - ' . $cert['organization'] : ''));
                $pdf->SetFont($font, 'B', 9.5);
                $pdf->SetTextColor($st['heading'][0], $st['heading'][1], $st['heading'][2]);
                $pdf->Cell(140, 4.8, aits_pdf_str_resume($certTitle), 0, 0, 'L');
                $pdf->SetFont($font, '', 8.8);
                $pdf->SetTextColor($st['muted'][0], $st['muted'][1], $st['muted'][2]);
                $pdf->Cell(40, 4.8, aits_pdf_str_resume($cert['date']), 0, 1, 'R');

                if ($cert['details'] !== '') {
                    foreach ($splitLines($cert['details']) as $line) {
                        $pdf->writeBullet($line, $font);
                    }
                }
                $pdf->Ln(1);
            }
        } elseif ($secKey === 'additional') {
            $add = $data['additional_data'];
            $hasAdd = ($add['languages'] !== '' || $add['volunteer'] !== '' || $add['hobbies'] !== '' || $add['other'] !== '');
            if (!$hasAdd) {
                continue;
            }
            $renderSectionHeading('Additional Information');
            if ($add['languages'] !== '') {
                $pdf->writeBullet('Languages Known: ' . $add['languages'], $font);
            }
            if ($add['volunteer'] !== '') {
                $pdf->writeBullet('Volunteer Experience: ' . $add['volunteer'], $font);
            }
            if ($add['hobbies'] !== '') {
                $pdf->writeBullet('Interests & Hobbies: ' . $add['hobbies'], $font);
            }
            if ($add['other'] !== '') {
                $pdf->writeBullet($add['other'], $font);
            }
            $pdf->Ln(1);
        }
    }

    $filename = aits_build_resume_pdf_filename($data);
    if ($outputMode === 'S') {
        return $pdf->Output('S', $filename);
    }

    if (ob_get_length()) {
        @ob_end_clean();
    }
    $disposition = ($outputMode === 'I') ? 'inline' : 'attachment';
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    echo $pdf->Output('S', $filename);
    return null;
}
