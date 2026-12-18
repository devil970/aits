<?php
/**
 * AITS – Atharva IT Services
 * Real Resume Document Parser, Server Capability Detector & Structured Extractor
 *
 * Supports: PDF (native zlib/stream/CMap + optional pdftotext), DOCX (ZipArchive+XML),
 * ODT (ZipArchive+XML), RTF (native control-word parser), TXT, DOC (LibreOffice/antiword
 * or binary stream fallback), and Images/Scanned PDFs via Tesseract OCR when installed.
 */

require_once __DIR__ . '/resume_helpers.php';

/**
 * Clean stale temporary uploaded resumes older than 15 minutes from storage/resume_tmp/.
 */
function aits_cleanup_stale_resume_tmp(): void
{
    $dir = dirname(__DIR__) . '/storage/resume_tmp';
    if (!is_dir($dir)) {
        return;
    }
    $now = time();
    foreach (@glob($dir . '/tmp_res_*') ?: [] as $file) {
        if (is_file($file) && ($now - (int)@filemtime($file)) > 900) {
            @unlink($file);
        }
    }
}

/**
 * Safely locate a server CLI binary if installed and proc_open is available.
 */
function aits_find_server_binary(string $name): ?string
{
    if (!function_exists('proc_open')) {
        return null;
    }
    $allowed = ['tesseract', 'pdftotext', 'pdftoppm', 'soffice', 'antiword'];
    if (!in_array($name, $allowed, true)) {
        return null;
    }

    $isWin = (stripos(PHP_OS_FAMILY, 'Windows') === 0);
    $probeCmd = $isWin ? 'where.exe ' . escapeshellarg($name) : 'command -v ' . escapeshellarg($name);
    $proc = @proc_open($probeCmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        return null;
    }
    $out = trim((string)@stream_get_contents($pipes[1]));
    @fclose($pipes[1]);
    @fclose($pipes[2]);
    $code = @proc_close($proc);
    if ($code === 0 && $out !== '') {
        $lines = preg_split('/\r?\n/', $out) ?: [];
        $candidate = trim((string)($lines[0] ?? ''));
        if ($candidate !== '' && is_file($candidate)) {
            return $candidate;
        }
    }
    return null;
}

/**
 * Run a verified binary safely using an argument array (zero shell interpolation).
 */
function aits_exec_binary_safe(array $cmdArgs, int $timeoutSec = 20): array
{
    if (!function_exists('proc_open')) {
        return ['code' => -1, 'stdout' => '', 'stderr' => 'proc_open disabled'];
    }
    $proc = @proc_open($cmdArgs, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        return ['code' => -1, 'stdout' => '', 'stderr' => 'Failed to start process'];
    }
    $stdout = (string)@stream_get_contents($pipes[1]);
    $stderr = (string)@stream_get_contents($pipes[2]);
    @fclose($pipes[1]);
    @fclose($pipes[2]);
    $code = @proc_close($proc);
    return ['code' => (int)$code, 'stdout' => $stdout, 'stderr' => $stderr];
}

/**
 * Validate uploaded resume strictly on the server (extension, size <= 10MB, MIME, magic bytes)
 * and move to randomized temp filename outside public HTTP webroot (`storage/resume_tmp/`).
 */
function aits_validate_and_stage_resume_upload(?array $file): array
{
    aits_cleanup_stale_resume_tmp();

    if ($file === null || !isset($file['error']) || (int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose a resume file to upload.'];
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code ' . (int)$file['error'] . '). Ensure file size is within 10 MB.'];
    }

    $maxBytes = 10 * 1024 * 1024;
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => 'Resume file must be between 1 byte and 10 MB.'];
    }

    $tmpUpload = (string)($file['tmp_name'] ?? '');
    if ($tmpUpload === '' || !is_uploaded_file($tmpUpload)) {
        return ['ok' => false, 'error' => 'Invalid file upload payload.'];
    }

    $origName = basename((string)($file['name'] ?? 'resume'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    if (preg_match('/\.(php\d*|phtml|phar|exe|sh|bat|cmd|ps1|pl|py|cgi|asp|aspx|jsp|js|html?|svg)\b/i', $origName)) {
        return ['ok' => false, 'error' => 'Potentially unsafe filename or double extension rejected.'];
    }

    $supportedExts = ['pdf', 'doc', 'docx', 'txt', 'rtf', 'odt', 'jpg', 'jpeg', 'png', 'webp'];
    if ($ext === '' || !in_array($ext, $supportedExts, true)) {
        return ['ok' => false, 'error' => 'Unsupported file format. Supported formats: PDF, DOC, DOCX, TXT, RTF, ODT, JPG, PNG, WEBP.'];
    }

    $head1024 = (string)@file_get_contents($tmpUpload, false, null, 0, 2048);
    $head = substr($head1024, 0, 512);
    if ($head === '') {
        return ['ok' => false, 'error' => 'Uploaded file appears empty or unreadable.'];
    }

    // Reject embedded PHP/script payloads disguised inside documents or images
    if (preg_match('/<\?(?:php|=)|\b__halt_compiler\s*\(/i', $head1024)) {
        return ['ok' => false, 'error' => 'Potentially unsafe executable script signature detected in uploaded file.'];
    }
    if (in_array($ext, ['txt', 'rtf'], true) && preg_match('/<script\b/i', $head1024)) {
        return ['ok' => false, 'error' => 'Potentially unsafe script content detected in uploaded file.'];
    }

    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = (string)@finfo_file($finfo, $tmpUpload);
            @finfo_close($finfo);
        }
    }

    // Format-specific signature & MIME validation
    if ($ext === 'pdf') {
        if (!str_contains($head1024, '%PDF-')) {
            return ['ok' => false, 'error' => 'Invalid or corrupted PDF file (missing %PDF header).'];
        }
    } elseif ($ext === 'docx' || $ext === 'odt') {
        if (!str_starts_with($head, 'PK')) {
            return ['ok' => false, 'error' => 'Invalid or corrupted .' . strtoupper($ext) . ' archive.'];
        }
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($tmpUpload) !== true) {
                return ['ok' => false, 'error' => 'Corrupted .' . strtoupper($ext) . ' document archive.'];
            }
            $requiredEntry = ($ext === 'docx') ? 'word/document.xml' : 'content.xml';
            $hasEntry = ($zip->locateName($requiredEntry) !== false);
            $zip->close();
            if (!$hasEntry) {
                return ['ok' => false, 'error' => 'Uploaded ZIP is not a valid .' . strtoupper($ext) . ' document.'];
            }
        }
    } elseif ($ext === 'rtf') {
        if (!str_starts_with(ltrim($head), '{\\rtf')) {
            return ['ok' => false, 'error' => 'Invalid RTF file (missing {\\rtf signature).'];
        }
    } elseif ($ext === 'doc') {
        $isOle2 = str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        $isRtfDoc = str_starts_with(ltrim($head), '{\\rtf');
        $isHtmlDoc = (stripos($head, '<html') !== false || stripos($head, '<body') !== false);
        if (!$isOle2 && !$isRtfDoc && !$isHtmlDoc) {
            return ['ok' => false, 'error' => 'Unrecognized or corrupted legacy .DOC file. Try saving as .DOCX or .PDF.'];
        }
    } elseif ($ext === 'txt') {
        if (str_contains($head, "\x00")) {
            return ['ok' => false, 'error' => 'Binary content detected inside .TXT upload.'];
        }
        if ($detectedMime !== '' && !str_starts_with($detectedMime, 'text/') && $detectedMime !== 'application/octet-stream') {
            return ['ok' => false, 'error' => 'File MIME type (' . $detectedMime . ') is not valid plain text.'];
        }
    } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $imgInfo = @getimagesize($tmpUpload);
        $allowedImgTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG];
        if (defined('IMAGETYPE_WEBP')) {
            $allowedImgTypes[] = IMAGETYPE_WEBP;
        }
        if (!$imgInfo || !in_array((int)$imgInfo[2], $allowedImgTypes, true)) {
            return ['ok' => false, 'error' => 'Uploaded image file is corrupted or unsupported (use JPG, PNG, or WEBP).'];
        }
    }

    $tmpDir = dirname(__DIR__) . '/storage/resume_tmp';
    if (!is_dir($tmpDir)) {
        @mkdir($tmpDir, 0755, true);
    }

    $safeTmpName = 'tmp_res_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $destPath    = $tmpDir . '/' . $safeTmpName;

    if (!@move_uploaded_file($tmpUpload, $destPath)) {
        return ['ok' => false, 'error' => 'Unable to stage uploaded resume file securely on the server.'];
    }

    return [
        'ok'            => true,
        'tmp_path'      => $destPath,
        'ext'           => $ext,
        'original_name' => preg_replace('/[^A-Za-z0-9._\- ]/', '_', $origName) ?? 'resume',
        'mime'          => $detectedMime,
        'size'          => $size,
    ];
}

/**
 * Extract readable UTF-8 text from DOCX (`word/document.xml` + `word/header*.xml`).
 */
function aits_extract_text_from_docx(string $filePath): string
{
    if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) {
        return '';
    }
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        return '';
    }

    $parts = [];
    // Include headers first (many resumes place name/contact inside Word header)
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entryName = (string)$zip->getNameIndex($i);
        if (preg_match('#^word/header\d*\.xml$#i', $entryName)) {
            $parts[] = $entryName;
        }
    }
    $parts[] = 'word/document.xml';

    $collected = [];
    foreach ($parts as $xmlEntry) {
        $xmlContent = $zip->getFromName($xmlEntry);
        if ($xmlContent === false || trim($xmlContent) === '') {
            continue;
        }
        $dom = new DOMDocument();
        $prevErr = libxml_use_internal_errors(true);
        $loaded = @$dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        if (!$loaded) {
            continue;
        }

        $paragraphs = $dom->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'p');
        if ($paragraphs->length === 0) {
            $paragraphs = $dom->getElementsByTagName('p');
        }
        foreach ($paragraphs as $pNode) {
            $lineBuf = '';
            $walker = static function (DOMNode $node) use (&$walker, &$lineBuf): void {
                if ($node->localName === 't' && $node->nodeType === XML_ELEMENT_NODE) {
                    $lineBuf .= $node->textContent;
                } elseif ($node->localName === 'tab') {
                    $lineBuf .= ' | ';
                } elseif ($node->localName === 'br' || $node->localName === 'cr') {
                    $lineBuf .= "\n";
                }
                foreach ($node->childNodes as $child) {
                    $walker($child);
                }
            };
            $walker($pNode);
            $trimmed = trim($lineBuf);
            if ($trimmed !== '') {
                $collected[] = $trimmed;
            }
        }
    }

    $zip->close();
    return implode("\n", $collected);
}

/**
 * Extract readable UTF-8 text from ODT (`content.xml`).
 */
function aits_extract_text_from_odt(string $filePath): string
{
    if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) {
        return '';
    }
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        return '';
    }
    $xmlContent = $zip->getFromName('content.xml');
    $zip->close();
    if ($xmlContent === false || trim($xmlContent) === '') {
        return '';
    }

    $dom = new DOMDocument();
    $prevErr = libxml_use_internal_errors(true);
    $loaded = @$dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErr);
    if (!$loaded) {
        return '';
    }

    $lines = [];
    $xpath = new DOMXPath($dom);
    foreach ($xpath->query('//*[local-name()="h" or local-name()="p"]') ?: [] as $node) {
        $text = trim(preg_replace('/\s+/u', ' ', (string)$node->textContent) ?? '');
        if ($text !== '') {
            $lines[] = $text;
        }
    }
    return implode("\n", $lines);
}

/**
 * Extract readable UTF-8 text from an RTF document natively in PHP.
 */
function aits_extract_text_from_rtf(string $filePath): string
{
    $raw = (string)@file_get_contents($filePath);
    if ($raw === '') {
        return '';
    }

    // Strip non-printable metadata/binary groups safely
    $skipGroups = [
        'fonttbl', 'colortbl', 'stylesheet', 'info', 'pict', 'object',
        'datastore', 'themedata', 'colorschememapping', 'latentstyles',
        'xmlnstbl', 'generator',
    ];

    $len   = strlen($raw);
    $stack = [];
    $skipDepth = -1;
    $out   = '';
    $ucSkip = 1;
    $i     = 0;

    while ($i < $len) {
        $ch = $raw[$i];
        if ($ch === '{') {
            $stack[] = $ucSkip;
            // Check ignorable destination \* or known metadata group
            if ($skipDepth === -1) {
                $peek = substr($raw, $i + 1, 32);
                if (str_starts_with($peek, '\\*')) {
                    $skipDepth = count($stack);
                } elseif (preg_match('/^\\\\([a-zA-Z]+)/', $peek, $m) && in_array($m[1], $skipGroups, true)) {
                    $skipDepth = count($stack);
                }
            }
            $i++;
        } elseif ($ch === '}') {
            if ($skipDepth === count($stack)) {
                $skipDepth = -1;
            }
            $ucSkip = !empty($stack) ? array_pop($stack) : 1;
            $i++;
        } elseif ($ch === '\\') {
            $i++;
            if ($i >= $len) break;
            $next = $raw[$i];
            if ($next === '\\' || $next === '{' || $next === '}') {
                if ($skipDepth === -1) $out .= $next;
                $i++;
            } elseif ($next === "'") {
                $hex = substr($raw, $i + 1, 2);
                if (ctype_xdigit($hex)) {
                    if ($skipDepth === -1) {
                        $byte = chr(hexdec($hex));
                        $utf8 = function_exists('iconv') ? (@iconv('Windows-1252', 'UTF-8//IGNORE', $byte) ?: '') : $byte;
                        $out .= $utf8;
                    }
                    $i += 3;
                } else {
                    $i++;
                }
            } elseif ($next === '~') {
                if ($skipDepth === -1) $out .= ' ';
                $i++;
            } elseif ($next === "\r" || $next === "\n") {
                if ($skipDepth === -1) $out .= "\n";
                $i++;
            } elseif (preg_match('/^([a-zA-Z]+)(-?\d+)? ?/', substr($raw, $i, 40), $m)) {
                $word = $m[1];
                $param = $m[2] ?? '';
                $i += strlen($m[0]);
                if ($word === 'uc' && $param !== '') {
                    $ucSkip = max(0, (int)$param);
                } elseif ($word === 'u' && $param !== '') {
                    if ($skipDepth === -1) {
                        $code = (int)$param;
                        if ($code < 0) $code += 65536;
                        if ($code >= 32) {
                            $out .= mb_chr($code, 'UTF-8');
                        }
                    }
                    // Skip ANSI fallback characters after \uN
                    $skipped = 0;
                    while ($skipped < $ucSkip && $i < $len) {
                        if ($raw[$i] === '\\' && substr($raw, $i + 1, 1) === "'") {
                            $i += 4;
                        } elseif ($raw[$i] === '{' || $raw[$i] === '}') {
                            break;
                        } else {
                            $i++;
                        }
                        $skipped++;
                    }
                } elseif ($skipDepth === -1) {
                    if (in_array($word, ['par', 'line', 'row'], true)) {
                        $out .= "\n";
                    } elseif (in_array($word, ['tab', 'cell'], true)) {
                        $out .= ' | ';
                    } elseif ($word === 'emdash' || $word === 'endash') {
                        $out .= '-';
                    } elseif ($word === 'bullet') {
                        $out .= '• ';
                    }
                }
            } else {
                $i++;
            }
        } elseif ($ch === "\r" || $ch === "\n") {
            $i++;
        } else {
            if ($skipDepth === -1) {
                $out .= $ch;
            }
            $i++;
        }
    }

    return trim(preg_replace("/[ \t]+\n/", "\n", $out) ?? $out);
}

/**
 * Decode a PDF literal string `(...)` or hex string `<...>` using optional ToUnicode CMap.
 */
function aits_pdf_decode_token(string $token, array $cmap): string
{
    $token = trim($token);
    if ($token === '') {
        return '';
    }

    if (str_starts_with($token, '<') && str_ends_with($token, '>')) {
        $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($token, 1, -1)) ?? '';
        if ($hex === '') return '';
        if (strlen($hex) % 2 !== 0) $hex .= '0';

        // Apply 4-hex-digit or 2-hex-digit CMap if present
        if (!empty($cmap)) {
            $mapped = '';
            $step = (strlen($hex) >= 4 && isset($cmap[strtoupper(substr($hex, 0, 4))])) ? 4 : 2;
            if ($step === 2 && !isset($cmap[strtoupper(substr($hex, 0, 2))]) && strlen($hex) >= 4) {
                // Check if any 4-char key exists in CMap
                foreach (array_keys($cmap) as $k) {
                    if (strlen($k) === 4) {
                        $step = 4;
                        break;
                    }
                }
            }
            $len = strlen($hex);
            $matchedAny = false;
            for ($i = 0; $i < $len; $i += $step) {
                $chunk = strtoupper(substr($hex, $i, $step));
                if (isset($cmap[$chunk])) {
                    $mapped .= $cmap[$chunk];
                    $matchedAny = true;
                } elseif (strlen($chunk) === 2) {
                    $ord = hexdec($chunk);
                    if ($ord >= 32 && $ord <= 126) $mapped .= chr($ord);
                } elseif (strlen($chunk) === 4) {
                    $ord = hexdec($chunk);
                    if ($ord >= 32 && $ord < 65534) $mapped .= mb_chr($ord, 'UTF-8');
                }
            }
            if ($matchedAny) return $mapped;
        }

        $bin = @hex2bin($hex);
        if ($bin === false) return '';
        if (str_starts_with($bin, "\xFE\xFF") && function_exists('iconv')) {
            return (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', substr($bin, 2));
        }
        return function_exists('iconv') ? ((string)@iconv('Windows-1252', 'UTF-8//IGNORE', $bin)) : $bin;
    }

    if (str_starts_with($token, '(') && str_ends_with($token, ')')) {
        $inner = substr($token, 1, -1);
        $len   = strlen($inner);
        $rawBytes = '';
        for ($i = 0; $i < $len; $i++) {
            $c = $inner[$i];
            if ($c === '\\' && $i + 1 < $len) {
                $n = $inner[$i + 1];
                if ($n === 'n') { $rawBytes .= "\n"; $i++; }
                elseif ($n === 'r') { $rawBytes .= "\r"; $i++; }
                elseif ($n === 't') { $rawBytes .= "\t"; $i++; }
                elseif ($n === 'b' || $n === 'f') { $i++; }
                elseif ($n === '(' || $n === ')' || $n === '\\') { $rawBytes .= $n; $i++; }
                elseif (preg_match('/^[0-7]{1,3}/', substr($inner, $i + 1, 3), $om)) {
                    $rawBytes .= chr(octdec($om[0]));
                    $i += strlen($om[0]);
                } else {
                    $i++;
                }
            } else {
                $rawBytes .= $c;
            }
        }
        if (!empty($cmap)) {
            $out = '';
            $rLen = strlen($rawBytes);
            $matched = false;
            for ($j = 0; $j < $rLen; $j++) {
                $hx = strtoupper(bin2hex($rawBytes[$j]));
                if (isset($cmap[$hx])) {
                    $out .= $cmap[$hx];
                    $matched = true;
                } else {
                    $out .= $rawBytes[$j];
                }
            }
            if ($matched) return $out;
        }
        if (str_starts_with($rawBytes, "\xFE\xFF") && function_exists('iconv')) {
            return (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', substr($rawBytes, 2));
        }
        return function_exists('iconv') ? ((string)@iconv('Windows-1252', 'UTF-8//IGNORE', $rawBytes)) : $rawBytes;
    }

    return '';
}

/**
 * Verify that extracted PDF text contains genuinely readable human words rather than
 * binary/CID-encoded glyph noise from PDFs lacking a ToUnicode CMap.
 */
function aits_is_usable_extracted_text(string $text): bool
{
    $trimmed = trim($text);
    if (mb_strlen($trimmed) < 20) {
        return false;
    }
    preg_match_all('/[A-Za-z0-9]/u', $trimmed, $alnum);
    preg_match_all('/[A-Za-z]{2,}/u', $trimmed, $words);
    $totalLen = mb_strlen(preg_replace('/\s+/u', '', $trimmed) ?? '');
    if ($totalLen === 0) {
        return false;
    }
    $ratio = count($alnum[0]) / $totalLen;
    return ($ratio >= 0.45 && count($words[0]) >= 3);
}

/**
 * Extract readable text natively in PHP from text-based PDFs (FlateDecode, ToUnicode CMap, Tj/TJ/Td/Tm).
 */
function aits_extract_text_from_pdf_native(string $filePath): string
{
    $raw = (string)@file_get_contents($filePath);
    if ($raw === '') {
        return '';
    }

    if (!preg_match_all('/stream[\r\n ]+(.*?)[\r\n]*endstream/s', $raw, $matches)) {
        return '';
    }

    $decodedStreams = [];
    $cmap = [];

    foreach ($matches[1] as $streamBytes) {
        $data = $streamBytes;
        if (function_exists('gzuncompress')) {
            $u = @gzuncompress($streamBytes);
            if ($u === false && function_exists('gzinflate')) {
                $u = @gzinflate($streamBytes);
                if ($u === false && strlen($streamBytes) > 2) {
                    $u = @gzinflate(substr($streamBytes, 2));
                }
            }
            if ($u !== false) {
                $data = $u;
            }
        }
        $decodedStreams[] = $data;

        // Parse ToUnicode CMap mappings if present
        if (str_contains($data, 'beginbfchar') || str_contains($data, 'beginbfrange')) {
            if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $data, $bfBlocks)) {
                foreach ($bfBlocks[1] as $block) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $pairs, PREG_SET_ORDER)) {
                        foreach ($pairs as $pr) {
                            $unicode = @hex2bin(strlen($pr[2]) % 2 ? '0' . $pr[2] : $pr[2]);
                            if ($unicode !== false && function_exists('iconv')) {
                                $cmap[strtoupper($pr[1])] = (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', $unicode);
                            }
                        }
                    }
                }
            }
            if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $data, $brBlocks)) {
                foreach ($brBlocks[1] as $block) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $ranges, PREG_SET_ORDER)) {
                        foreach ($ranges as $rg) {
                            $start = hexdec($rg[1]);
                            $end   = hexdec($rg[2]);
                            $dst   = hexdec($rg[3]);
                            $pad   = strlen($rg[1]);
                            if (($end - $start) <= 256) {
                                for ($c = $start; $c <= $end; $c++) {
                                    $key = strtoupper(str_pad(dechex($c), $pad, '0', STR_PAD_LEFT));
                                    $cmap[$key] = mb_chr($dst + ($c - $start), 'UTF-8');
                                }
                            }
                        }
                    }
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*\[([^\]]+)\]/', $block, $arrRanges, PREG_SET_ORDER)) {
                        foreach ($arrRanges as $ar) {
                            $start = hexdec($ar[1]);
                            $pad   = strlen($ar[1]);
                            if (preg_match_all('/<([0-9A-Fa-f]+)>/', $ar[3], $vals)) {
                                foreach ($vals[1] as $offset => $hexVal) {
                                    $key = strtoupper(str_pad(dechex($start + $offset), $pad, '0', STR_PAD_LEFT));
                                    $bin = @hex2bin(strlen($hexVal) % 2 ? '0' . $hexVal : $hexVal);
                                    if ($bin !== false && function_exists('iconv')) {
                                        $cmap[$key] = (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', $bin);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $textChunks = [];
    foreach ($decodedStreams as $stream) {
        if (!str_contains($stream, 'BT') && !str_contains($stream, 'Tj') && !str_contains($stream, 'TJ')) {
            continue;
        }
        if (preg_match_all('/BT(.*?)ET/s', $stream, $btBlocks)) {
            foreach ($btBlocks[1] as $bt) {
                $pattern = '/\[((?:[^\]\\\\]|\\\\.)*)\]\s*TJ|(\((?:[^)\\\\]|\\\\.)*\)|<[0-9A-Fa-f\s]+>)\s*(?:Tj|\'|")|(T\*)|(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+T[dD]|(?:-?\d+(?:\.\d+)?\s+){4}(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+Tm/s';
                if (preg_match_all($pattern, $bt, $ops, PREG_SET_ORDER)) {
                    $line = '';
                    $prevY = null;
                    $flushLine = static function () use (&$textChunks, &$line): void {
                        $t = trim(preg_replace('/\s+/u', ' ', $line) ?? '');
                        if ($t !== '') {
                            $textChunks[] = $t;
                        }
                        $line = '';
                    };

                    foreach ($ops as $op) {
                        if (!empty($op[1])) {
                            if (preg_match_all('/(\((?:[^)\\\\]|\\\\.)*\)|<[0-9A-Fa-f\s]+>)|(-?\d+(?:\.\d+)?)/', $op[1], $parts, PREG_SET_ORDER)) {
                                foreach ($parts as $pt) {
                                    if (!empty($pt[1])) {
                                        $line .= aits_pdf_decode_token($pt[1], $cmap);
                                    } elseif (isset($pt[2]) && (float)$pt[2] < -110) {
                                        $line .= ' ';
                                    }
                                }
                            }
                        } elseif (!empty($op[2])) {
                            $line .= aits_pdf_decode_token($op[2], $cmap);
                        } elseif (!empty($op[3])) {
                            $flushLine();
                        } elseif (isset($op[5]) && $op[5] !== '') {
                            $ty = (float)$op[5];
                            if (abs($ty) >= 2.0) {
                                $flushLine();
                            } elseif ($line !== '' && !str_ends_with($line, ' ')) {
                                $line .= ' ';
                            }
                        } elseif (isset($op[7]) && $op[7] !== '') {
                            $curY = (float)$op[7];
                            if ($prevY !== null && abs($curY - $prevY) >= 2.5) {
                                $flushLine();
                            } elseif ($line !== '' && !str_ends_with($line, ' ')) {
                                $line .= ' ';
                            }
                            $prevY = $curY;
                        }
                    }
                    $flushLine();
                }
            }
        }
    }

    $joined = implode("\n", $textChunks);
    $joined = preg_replace('/[^\PC\n\t]/u', '', $joined) ?? $joined;
    return trim($joined);
}

/**
 * Extract readable text from legacy binary .DOC safely.
 */
function aits_extract_text_from_doc(string $filePath): array
{
    $limitations = [];
    $head = (string)@file_get_contents($filePath, false, null, 0, 1024);

    if (str_starts_with(ltrim($head), '{\\rtf')) {
        return ['text' => aits_extract_text_from_rtf($filePath), 'parser' => 'RTF-inside-DOC Parser', 'limitations' => []];
    }

    if (stripos($head, '<html') !== false || stripos($head, '<body') !== false) {
        $html = (string)@file_get_contents($filePath);
        $plain = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</div>', '</li>'], "\n", $html)), ENT_QUOTES, 'UTF-8');
        return ['text' => trim($plain), 'parser' => 'HTML-inside-DOC Parser', 'limitations' => []];
    }

    // Prefer LibreOffice or antiword if installed on hosting server
    $soffice = aits_find_server_binary('soffice');
    if ($soffice !== null) {
        $outDir = dirname($filePath);
        $res = aits_exec_binary_safe([$soffice, '--headless', '--convert-to', 'txt:Text', '--outdir', $outDir, $filePath]);
        $txtFile = preg_replace('/\.doc$/i', '.txt', $filePath);
        if ($res['code'] === 0 && $txtFile && is_file($txtFile)) {
            $txt = (string)@file_get_contents($txtFile);
            @unlink($txtFile);
            if (trim($txt) !== '') {
                return ['text' => trim($txt), 'parser' => 'LibreOffice (.doc -> Text)', 'limitations' => []];
            }
        }
    }

    $antiword = aits_find_server_binary('antiword');
    if ($antiword !== null) {
        $res = aits_exec_binary_safe([$antiword, $filePath]);
        if ($res['code'] === 0 && trim($res['stdout']) !== '') {
            return ['text' => trim($res['stdout']), 'parser' => 'Antiword (.doc Parser)', 'limitations' => []];
        }
    }

    // Fallback: inspect OLE2 binary for clean printable ASCII/UTF-16LE paragraphs
    $raw = (string)@file_get_contents($filePath);
    $runs = [];
    if (preg_match_all('/(?:[\x20-\x7E\t\r\n]{16,})/', $raw, $asciiMatches)) {
        foreach ($asciiMatches[0] as $seg) {
            // Skip OLE metadata noise
            if (preg_match('/Root Entry|WordDocument|SummaryInformation|Microsoft Word|Calibri|Times New Roman/', $seg)) {
                continue;
            }
            $cleaned = trim(preg_replace('/\s+/', ' ', $seg) ?? '');
            if (mb_strlen($cleaned) >= 12) {
                $runs[] = $cleaned;
            }
        }
    }
    if (empty($runs) && function_exists('iconv') && preg_match_all('/(?:[\x20-\x7E]\x00){10,}/', $raw, $uniMatches)) {
        foreach ($uniMatches[0] as $uSeg) {
            $uTxt = trim((string)@iconv('UTF-16LE', 'UTF-8//IGNORE', $uSeg));
            if (mb_strlen($uTxt) >= 12 && !preg_match('/Root Entry|WordDocument|SummaryInformation/', $uTxt)) {
                $runs[] = $uTxt;
            }
        }
    }

    $combined = implode("\n", $runs);
    if (mb_strlen(trim($combined)) < 40) {
        return [
            'text'        => '',
            'parser'      => 'Legacy .DOC Binary Inspector',
            'limitations' => ['Legacy binary .DOC extraction requires LibreOffice/antiword, which is not installed on this server. Please save the resume as .DOCX, .PDF, or .TXT for complete extraction, or enter details manually.'],
        ];
    }

    $limitations[] = 'Extracted from legacy binary .DOC without LibreOffice; please review lines carefully or upload .DOCX / .PDF for higher accuracy.';
    return ['text' => $combined, 'parser' => 'OLE2 Binary Text Fallback (.doc)', 'limitations' => $limitations];
}

/**
 * Top-level dispatcher converting any validated temp upload into raw UTF-8 text.
 */
function aits_extract_raw_text_from_staged_file(array $staged): array
{
    $path = (string)$staged['tmp_path'];
    $ext  = (string)$staged['ext'];

    if ($ext === 'txt') {
        $raw = (string)@file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (!mb_check_encoding($raw, 'UTF-8') && function_exists('iconv')) {
            $raw = (string)@iconv('Windows-1252', 'UTF-8//IGNORE', $raw);
        }
        return ['ok' => true, 'text' => trim($raw), 'parser' => 'Plain Text Parser (.txt)', 'limitations' => []];
    }

    if ($ext === 'docx') {
        $txt = aits_extract_text_from_docx($path);
        if ($txt === '') {
            return ['ok' => false, 'error' => 'No readable text found in this DOCX file. It may contain only embedded images.', 'limitations' => []];
        }
        return ['ok' => true, 'text' => $txt, 'parser' => 'DOCX XML Parser (ZipArchive)', 'limitations' => []];
    }

    if ($ext === 'odt') {
        $txt = aits_extract_text_from_odt($path);
        if ($txt === '') {
            return ['ok' => false, 'error' => 'No readable text found in this ODT file.', 'limitations' => []];
        }
        return ['ok' => true, 'text' => $txt, 'parser' => 'ODT XML Parser (ZipArchive)', 'limitations' => []];
    }

    if ($ext === 'rtf') {
        $txt = aits_extract_text_from_rtf($path);
        if ($txt === '') {
            return ['ok' => false, 'error' => 'Unable to extract readable text from this RTF file.', 'limitations' => []];
        }
        return ['ok' => true, 'text' => $txt, 'parser' => 'RTF Parser (.rtf)', 'limitations' => []];
    }

    if ($ext === 'doc') {
        $res = aits_extract_text_from_doc($path);
        if (trim($res['text']) === '') {
            return ['ok' => false, 'error' => $res['limitations'][0] ?? 'Unable to extract readable text from this .DOC file.', 'limitations' => $res['limitations']];
        }
        return ['ok' => true, 'text' => $res['text'], 'parser' => $res['parser'], 'limitations' => $res['limitations']];
    }

    if ($ext === 'pdf') {
        $limitations = [];
        $parserUsed  = 'Native PHP PDF Text Parser';
        $txt = '';

        $pdftotext = aits_find_server_binary('pdftotext');
        if ($pdftotext !== null) {
            $res = aits_exec_binary_safe([$pdftotext, '-layout', $path, '-']);
            if ($res['code'] === 0 && mb_strlen(trim($res['stdout'])) >= 25) {
                $txt = trim($res['stdout']);
                $parserUsed = 'Poppler pdftotext';
            }
        }

        if ($txt === '') {
            $native = aits_extract_text_from_pdf_native($path);
            if (aits_is_usable_extracted_text($native)) {
                $txt = $native;
            }
        }

        if (!aits_is_usable_extracted_text($txt)) {
            // Try OCR on scanned/custom-font PDF if both pdftoppm & tesseract exist
            $pdftoppm  = aits_find_server_binary('pdftoppm');
            $tesseract = aits_find_server_binary('tesseract');
            if ($pdftoppm !== null && $tesseract !== null) {
                $imgPrefix = $path . '_page';
                aits_exec_binary_safe([$pdftoppm, '-png', '-r', '200', '-f', '1', '-l', '3', $path, $imgPrefix]);
                $ocrPages = [];
                foreach (@glob($imgPrefix . '-*.png') ?: [] as $pgImg) {
                    $oRes = aits_exec_binary_safe([$tesseract, $pgImg, 'stdout', '-l', 'eng']);
                    if ($oRes['code'] === 0 && trim($oRes['stdout']) !== '') {
                        $ocrPages[] = trim($oRes['stdout']);
                    }
                    @unlink($pgImg);
                }
                if (!empty($ocrPages)) {
                    return ['ok' => true, 'text' => implode("\n", $ocrPages), 'parser' => 'Scanned PDF OCR (Tesseract)', 'limitations' => ['OCR text may contain minor character errors—please review carefully.']];
                }
            }

            return [
                'ok'                    => false,
                'needs_client_fallback' => true,
                'fallback_mode'         => 'pdf_or_ocr',
                'error'                 => 'This PDF appears to be a scanned/image PDF or uses embedded custom-encoded fonts without selectable text mapping, and Tesseract/Poppler OCR is unavailable on this server. Please upload a standard text-based PDF, DOCX, ODT, RTF, or TXT resume, or enter details manually.',
                'limitations'           => ['Scanned PDF or custom CID font PDF requires pdftotext/Tesseract OCR on server.'],
            ];
        }

        return ['ok' => true, 'text' => $txt, 'parser' => $parserUsed, 'limitations' => $limitations];
    }

    // Images (JPG / PNG / WEBP) -> Require Tesseract OCR
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $tesseract = aits_find_server_binary('tesseract');
        if ($tesseract === null) {
            return [
                'ok'                    => false,
                'needs_client_fallback' => true,
                'fallback_mode'         => 'image_ocr',
                'error'                 => 'Image OCR (Tesseract) is not installed on this hosting environment, so text cannot be read from JPG/PNG/WEBP images automatically. Please upload a text-based PDF, DOCX, ODT, RTF, or TXT resume, or enter your details manually using Option 1.',
                'limitations'           => ['Tesseract OCR engine unavailable on server.'],
            ];
        }

        $res = aits_exec_binary_safe([$tesseract, $path, 'stdout', '-l', 'eng']);
        if ($res['code'] !== 0 || mb_strlen(trim($res['stdout'])) < 15) {
            return [
                'ok'          => false,
                'error'       => 'OCR ran on the uploaded image but could not detect readable resume text. Please try a clearer image or enter details manually.',
                'limitations' => ['Low OCR confidence on image.'],
            ];
        }

        return [
            'ok'          => true,
            'text'        => trim($res['stdout']),
            'parser'      => 'Tesseract OCR Engine',
            'limitations' => ['OCR output from scanned images may contain occasional recognition errors—please review extracted fields carefully.'],
        ];
    }

    return ['ok' => false, 'error' => 'Unsupported file format.', 'limitations' => []];
}

/**
 * Normalize raw extracted text into clean lines while preserving logical breaks.
 */
function aits_normalize_extracted_lines(string $text): array
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $rawLines = explode("\n", $text);
    $lines = [];
    foreach ($rawLines as $l) {
        $clean = trim(preg_replace('/[ \t]+/u', ' ', $l) ?? '');
        if ($clean !== '') {
            $lines[] = $clean;
        }
    }
    return $lines;
}

/**
 * Identify section boundaries honestly without fabricating data.
 */
function aits_split_resume_sections(array $lines): array
{
    $headingsMap = [
        'summary'        => '/^(professional\s+summary|career\s+summary|profile\s+summary|executive\s+summary|summary|profile|about\s+me|about|personal\s+profile|career\s+profile)$/i',
        'objective'      => '/^(career\s+objective|objective|goal)$/i',
        'education'      => '/^(education|educational\s+qualifications?|academic\s+qualifications?|academic\s+background|educational\s+background|qualifications?|academics|academic\s+details)$/i',
        'skills'         => '/^(skills|technical\s+skills|core\s+skills|key\s+skills|skills\s*&\s*competencies|core\s+competencies|technical\s+proficiency|areas\s+of\s+expertise|soft\s+skills|technologies)$/i',
        'experience'     => '/^(work\s+experience|experience|professional\s+experience|employment\s+history|internships?|internship\s+experience|work\s+history|industrial\s+training)$/i',
        'projects'       => '/^(projects|academic\s+projects|personal\s+projects|key\s+projects|major\s+projects|mini\s+projects)$/i',
        'certifications' => '/^(certifications?|certificates?|training|courses|achievements?|awards?|honors?|certifications?\s*&\s*achievements?)$/i',
        'additional'     => '/^(additional\s+information|languages?|hobbies|interests|volunteer(\s+experience)?|personal\s+details|co-?curricular(\s+activities)?|declaration)$/i',
    ];

    $sections = ['header' => []];
    $current  = 'header';

    foreach ($lines as $line) {
        $stripped = preg_replace('/^(?:\d+[.)]\s*|[•\-*▪■➤➢●\|]+\s*)/u', '', $line) ?? $line;
        $stripped = trim($stripped, ":-•*▪■➤➢●| \t");
        $matchedSec = null;
        if ($stripped !== '' && mb_strlen($stripped) <= 50) {
            foreach ($headingsMap as $secKey => $regex) {
                if (preg_match($regex, $stripped)) {
                    $matchedSec = $secKey;
                    break;
                }
            }
        }
        if ($matchedSec !== null) {
            $current = $matchedSec;
            if (!isset($sections[$current])) {
                $sections[$current] = [];
            }
        } else {
            $sections[$current][] = $line;
        }
    }

    return $sections;
}

/**
 * Parse extracted plain text into structured AITS Resume Builder review fields with confidence tags.
 */
function aits_parse_resume_text_to_fields(string $rawText): array
{
    $lines    = aits_normalize_extracted_lines($rawText);
    $sections = aits_split_resume_sections($lines);
    $fullBlob = implode("\n", $lines);

    // 1. Contact Info
    $email = '';
    if (preg_match('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $fullBlob, $m)) {
        $email = $m[0];
    }

    $mobile = '';
    if (preg_match_all('/(?:\+?\d{1,3}[\s\-\.]?)?(?:\(?\d{2,5}\)?[\s\-\.]?){2,4}\d{2,5}/', $fullBlob, $phoneMatches)) {
        foreach ($phoneMatches[0] as $cand) {
            $digits = preg_replace('/\D+/', '', $cand) ?? '';
            if (strlen($digits) >= 10 && strlen($digits) <= 13 && !preg_match('/^(19|20)\d{2}(19|20)\d{2}$/', $digits)) {
                $mobile = trim($cand);
                break;
            }
        }
    }

    $linkedin = '';
    if (preg_match('/(?:https?:\/\/)?(?:www\.)?linkedin\.com\/in\/[A-Za-z0-9\-_%]+/i', $fullBlob, $m)) {
        $linkedin = str_starts_with(strtolower($m[0]), 'http') ? $m[0] : 'https://' . $m[0];
    }

    $github = '';
    if (preg_match('/(?:https?:\/\/)?(?:www\.)?github\.com\/[A-Za-z0-9\-_]+/i', $fullBlob, $m)) {
        $github = str_starts_with(strtolower($m[0]), 'http') ? $m[0] : 'https://' . $m[0];
    }

    $portfolio = '';
    if (preg_match_all('/https?:\/\/[A-Za-z0-9.\-]+\.[A-Za-z]{2,}(?:\/[^\s,;|]*)?/i', $fullBlob, $urls)) {
        foreach ($urls[0] as $u) {
            if (!stripos($u, 'linkedin.com') && !stripos($u, 'github.com')) {
                $portfolio = rtrim($u, '.,;');
                break;
            }
        }
    }

    // Full Name & Location heuristic from top header lines
    $fullName = '';
    $location = '';
    foreach (array_slice($lines, 0, 12) as $hLine) {
        if (preg_match('/^(?:curriculum\s+vitae|resume|cv)$/i', trim($hLine))) {
            continue;
        }
        if (preg_match('/^(?:name|full\s+name)\s*[:\-]\s*(.+)$/i', $hLine, $nm)) {
            $fullName = trim($nm[1]);
            continue;
        }
        if (preg_match('/^(?:address|location|city)\s*[:\-]\s*(.+)$/i', $hLine, $lm)) {
            $location = trim($lm[1]);
            continue;
        }
        if ($fullName === '') {
            // Handle "Rahul Sharma | rahul@..." header line
            $beforeSep = trim(explode('|', $hLine)[0]);
            if ($beforeSep !== '' && !str_contains($beforeSep, '@') && !preg_match('/\d{4,}|https?:|linkedin|github/i', $beforeSep)
                && preg_match('/^[A-Za-z][A-Za-z .\'-]{2,55}$/', $beforeSep)
                && str_word_count($beforeSep) >= 1 && str_word_count($beforeSep) <= 5) {
                $fullName = $beforeSep;
                continue;
            }
        }
        if ($location === '' && preg_match('/\b([A-Za-z ]{2,25},\s*[A-Za-z ]{2,25})\b/', $hLine, $locM) && !str_contains($hLine, '@')) {
            $location = trim($locM[1]);
        }
    }

    // 2. Summary & Objective
    $summary   = isset($sections['summary']) ? trim(implode(' ', $sections['summary'])) : '';
    $objective = isset($sections['objective']) ? trim(implode(' ', $sections['objective'])) : '';

    // 3. Skills (extracted purely from Skills section + exact word matches against known skill pool present in document)
    $skills = [];
    $seenSk = [];
    $addSkillUnique = static function (string $s) use (&$skills, &$seenSk): void {
        $clean = trim($s, " \t•*-•·|");
        if ($clean === '' || mb_strlen($clean) > 45 || mb_strlen($clean) < 2) return;
        $k = mb_strtolower($clean);
        if (!isset($seenSk[$k])) {
            $seenSk[$k] = true;
            $skills[] = $clean;
        }
    };

    if (!empty($sections['skills'])) {
        foreach ($sections['skills'] as $skLine) {
            $skLine = preg_replace('/^(technical\s+skills|soft\s+skills|skills|languages|tools|technologies)\s*[:\-]\s*/i', '', $skLine) ?? $skLine;
            foreach (preg_split('/[,|•·\/]+/', $skLine) ?: [] as $part) {
                $addSkillUnique($part);
            }
        }
    } else {
        // Fallback: match ONLY exact tokens from master skill pool that genuinely appear in uploaded text
        foreach (aits_resume_skill_suggestions() as $poolSk) {
            if (preg_match('/(?<![A-Za-z0-9])' . preg_quote($poolSk, '/') . '(?![A-Za-z0-9])/i', $fullBlob)) {
                $addSkillUnique($poolSk);
            }
        }
    }

    // 4. Education (supports multiple entries)
    $education = [];
    if (!empty($sections['education'])) {
        $degRegex = '/\b(MCA|BCA|M\.?Tech|B\.?Tech|B\.?E\.?|M\.?Sc\.?(?:\s+IT|\s+CS)?|B\.?Sc\.?(?:\s+IT|\s+CS|\s+Computer\s+Science)?|MBA|BBA|B\.?Com|M\.?Com|B\.?A\.?|M\.?A\.?|Diploma|HSC|SSC|12th|10th|Bachelor[^,\n]{0,30}|Master[^,\n]{0,30})\b/i';
        $currEdu = null;
        foreach ($sections['education'] as $edLine) {
            $hasDeg  = preg_match($degRegex, $edLine, $dm);
            $hasYear = preg_match('/\b(19\d{2}|20\d{2}(?:\s*[\-–]\s*(?:20\d{2}|Present))?)\b/i', $edLine, $ym);
            $hasGrade = preg_match('/(\d+(?:\.\d+)?\s*(?:%|CGPA|SGPA|GPA))/i', $edLine, $gm);

            if ($hasDeg || $currEdu === null) {
                if ($currEdu !== null && ($currEdu['degree'] !== '' || $currEdu['institution'] !== '')) {
                    $education[] = $currEdu;
                }
                $currEdu = [
                    'qualification'  => '',
                    'degree'         => $hasDeg ? trim($dm[1]) : '',
                    'institution'    => '',
                    'passing_year'   => $hasYear ? trim($ym[1]) : '',
                    'grade'          => $hasGrade ? trim($gm[1]) : '',
                    'specialization' => '',
                ];
                // Remainder after stripping degree/year/grade often names college/university
                $rem = trim(preg_replace([$degRegex, '/\|/'], ['', ','], $edLine) ?? '', " ,-–");
                if ($rem !== '' && !$hasDeg) {
                    $currEdu['degree'] = mb_substr($edLine, 0, 120);
                } elseif (preg_match('/(university|college|institute|school|vidyalaya|polytechnic)/i', $edLine)) {
                    $currEdu['institution'] = mb_substr($rem ?: $edLine, 0, 180);
                }
            } else {
                if ($hasYear && $currEdu['passing_year'] === '') $currEdu['passing_year'] = trim($ym[1]);
                if ($hasGrade && $currEdu['grade'] === '') $currEdu['grade'] = trim($gm[1]);
                if ($currEdu['institution'] === '' && mb_strlen($edLine) > 4) {
                    $currEdu['institution'] = mb_substr($edLine, 0, 180);
                }
            }
        }
        if ($currEdu !== null && ($currEdu['degree'] !== '' || $currEdu['institution'] !== '')) {
            $education[] = $currEdu;
        }
    }

    // 5. Work Experience / Internships (supports multiple entries)
    $experience = [];
    if (!empty($sections['experience'])) {
        $dateSpanRegex = '/((?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.?\s*\d{4}|\d{4})\s*[-–to]+\s*((?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.?\s*\d{4}|\d{4}|Present|Current)/i';
        $currExp = null;
        foreach ($sections['experience'] as $exLine) {
            $isBullet = preg_match('/^[•\-*]\s+/', $exLine);
            $hasDate  = preg_match($dateSpanRegex, $exLine, $dsm);

            if ((!$isBullet && ($hasDate || preg_match('/(intern|developer|engineer|designer|analyst|operator|executive|associate|manager|assistant)/i', $exLine) || $currExp === null))
                && !($currExp !== null && $currExp['company'] === '' && mb_strlen($exLine) < 60 && !$hasDate && $currExp['responsibilities'] === '')) {
                if ($currExp !== null && ($currExp['job_title'] !== '' || $currExp['company'] !== '' || $currExp['responsibilities'] !== '')) {
                    $experience[] = $currExp;
                }
                $cleanHeader = trim(preg_replace($dateSpanRegex, '', $exLine) ?? '', " ,|-–");
                $parts = preg_split('/\s+(?:at|@|\||\-|–)\s+/i', $cleanHeader, 2) ?: [$cleanHeader];
                $currExp = [
                    'job_title'        => trim($parts[0] ?? ''),
                    'company'          => trim($parts[1] ?? ''),
                    'start_date'       => $hasDate ? trim($dsm[1]) : '',
                    'end_date'         => $hasDate ? trim($dsm[2]) : '',
                    'is_current'       => $hasDate && preg_match('/present|current/i', $dsm[2]),
                    'responsibilities' => '',
                    'achievements'     => '',
                ];
            } else {
                if ($currExp === null) {
                    $currExp = ['job_title' => '', 'company' => '', 'start_date' => '', 'end_date' => '', 'is_current' => false, 'responsibilities' => '', 'achievements' => ''];
                }
                if ($currExp['company'] === '' && !$isBullet && !$hasDate && mb_strlen($exLine) <= 75) {
                    $currExp['company'] = $exLine;
                } else {
                    $bulletClean = ltrim($exLine, "•-* \t");
                    $currExp['responsibilities'] = trim($currExp['responsibilities'] . ($currExp['responsibilities'] !== '' ? "\n" : '') . $bulletClean);
                }
            }
        }
        if ($currExp !== null && ($currExp['job_title'] !== '' || $currExp['company'] !== '' || $currExp['responsibilities'] !== '')) {
            $experience[] = $currExp;
        }
    }

    // 6. Projects (supports multiple entries)
    $projects = [];
    if (!empty($sections['projects'])) {
        $currProj = null;
        foreach ($sections['projects'] as $pLine) {
            $isBullet = preg_match('/^[•\-*]\s+/', $pLine);
            if (preg_match('/^(?:technologies|tech\s*stack|tools)\s*[:\-]\s*(.+)$/i', $pLine, $tm) && $currProj !== null) {
                $currProj['technologies'] = trim($tm[1]);
                continue;
            }
            if (preg_match('/https?:\/\/[^\s]+/i', $pLine, $um) && $currProj !== null) {
                $currProj['url'] = rtrim($um[0], '.,;');
                if (trim(str_replace($um[0], '', $pLine)) === '') continue;
            }

            if (!$isBullet && mb_strlen($pLine) <= 85 && ($currProj === null || $currProj['description'] !== '')) {
                if ($currProj !== null && ($currProj['title'] !== '' || $currProj['description'] !== '')) {
                    $projects[] = $currProj;
                }
                $currProj = ['title' => trim($pLine, " :-•"), 'technologies' => '', 'description' => '', 'contributions' => '', 'url' => ''];
            } else {
                if ($currProj === null) {
                    $currProj = ['title' => 'Project', 'technologies' => '', 'description' => '', 'contributions' => '', 'url' => ''];
                }
                $bulletClean = ltrim($pLine, "•-* \t");
                $currProj['description'] = trim($currProj['description'] . ($currProj['description'] !== '' ? "\n" : '') . $bulletClean);
            }
        }
        if ($currProj !== null && ($currProj['title'] !== '' || $currProj['description'] !== '')) {
            $projects[] = $currProj;
        }
    }

    // 7. Certifications & Achievements
    $certifications = [];
    if (!empty($sections['certifications'])) {
        foreach ($sections['certifications'] as $cLine) {
            $cLine = ltrim($cLine, "•-* \t");
            if (mb_strlen($cLine) < 4) continue;
            $parts = preg_split('/\s*[-–|]\s*/', $cLine, 3) ?: [$cLine];
            $certifications[] = [
                'name'         => trim($parts[0] ?? $cLine),
                'organization' => trim($parts[1] ?? ''),
                'date'         => trim($parts[2] ?? ''),
                'details'      => '',
            ];
        }
    }

    // 8. Additional Information (Languages / Hobbies / Volunteer / Other)
    $additional = ['languages' => '', 'hobbies' => '', 'volunteer' => '', 'other' => ''];
    if (!empty($sections['additional'])) {
        $otherNotes = [];
        foreach ($sections['additional'] as $aLine) {
            if (preg_match('/^languages?(?:\s+known)?\s*[:\-]\s*(.+)$/i', $aLine, $m)) {
                $additional['languages'] = trim($m[1]);
            } elseif (preg_match('/^(?:hobbies|interests)\s*[:\-]\s*(.+)$/i', $aLine, $m)) {
                $additional['hobbies'] = trim($m[1]);
            } elseif (preg_match('/^volunteer[^:\-]*[:\-]\s*(.+)$/i', $aLine, $m)) {
                $additional['volunteer'] = trim($m[1]);
            } elseif (!preg_match('/declaration|hereby\s+declare/i', $aLine)) {
                $otherNotes[] = ltrim($aLine, "•-* \t");
            }
        }
        if (!empty($otherNotes)) {
            $additional['other'] = mb_substr(implode(' | ', $otherNotes), 0, 500);
        }
    }

    // Build Review Items list with Confidence ratings
    $reviewItems = [];
    $pushReview = static function (string $key, string $label, string $targetPath, mixed $value, string $confidence, string $preview) use (&$reviewItems): void {
        if ($value === '' || $value === [] || $value === null) return;
        $reviewItems[] = [
            'key'         => $key,
            'label'       => $label,
            'target_path' => $targetPath,
            'value'       => $value,
            'confidence'  => $confidence,
            'preview'     => $preview,
        ];
    };

    $pushReview('full_name', 'Full Name', 'personal_details.full_name', $fullName, $fullName !== '' ? 'Medium' : 'Low', $fullName);
    $pushReview('email', 'Email Address', 'personal_details.email', $email, 'High', $email);
    $pushReview('mobile', 'Mobile Number', 'personal_details.mobile', $mobile, 'High', $mobile);
    $pushReview('location', 'City / Address', 'personal_details.location', $location, 'Medium', $location);
    $pushReview('linkedin', 'LinkedIn Profile', 'personal_details.linkedin', $linkedin, 'High', $linkedin);
    $pushReview('github', 'GitHub Profile', 'personal_details.github', $github, 'High', $github);
    $pushReview('portfolio', 'Portfolio Website', 'personal_details.portfolio', $portfolio, 'Medium', $portfolio);
    $pushReview('summary', 'Professional Summary', 'professional_summary.summary', $summary, mb_strlen($summary) > 40 ? 'High' : 'Medium', $summary);
    $pushReview('objective', 'Career Objective', 'professional_summary.objective', $objective, 'Medium', $objective);
    $pushReview('skills', 'Technical & Soft Skills', 'skills_data', $skills, !empty($sections['skills']) ? 'High' : 'Medium', implode(', ', $skills));
    $pushReview('education', 'Education (' . count($education) . ')', 'education_data', $education, !empty($education) ? 'Medium' : 'Low', json_encode($education, JSON_UNESCAPED_UNICODE));
    $pushReview('experience', 'Experience / Internships (' . count($experience) . ')', 'experience_data', $experience, !empty($experience) ? 'Medium' : 'Low', json_encode($experience, JSON_UNESCAPED_UNICODE));
    $pushReview('projects', 'Projects (' . count($projects) . ')', 'projects_data', $projects, !empty($projects) ? 'Medium' : 'Low', json_encode($projects, JSON_UNESCAPED_UNICODE));
    $pushReview('certifications', 'Certifications & Awards (' . count($certifications) . ')', 'certifications_data', $certifications, 'Medium', json_encode($certifications, JSON_UNESCAPED_UNICODE));
    $pushReview('languages', 'Languages Known', 'additional_data.languages', $additional['languages'], 'High', $additional['languages']);
    $pushReview('hobbies', 'Hobbies / Interests', 'additional_data.hobbies', $additional['hobbies'], 'Medium', $additional['hobbies']);
    $pushReview('volunteer', 'Volunteer Experience', 'additional_data.volunteer', $additional['volunteer'], 'Medium', $additional['volunteer']);
    $pushReview('other_info', 'Additional Information', 'additional_data.other', $additional['other'], 'Low', $additional['other']);

    // If readable text existed but headings didn't match cleanly, expose clean summary/excerpt for manual review instead of failing empty
    if (empty($reviewItems) && aits_is_usable_extracted_text($rawText)) {
        $excerptSummary = mb_substr(implode(' ', array_slice($lines, 0, 8)), 0, 900);
        $pushReview('summary', 'Extracted Resume Text (Review & Edit)', 'professional_summary.summary', $excerptSummary, 'Low', $excerptSummary);
    }

    return [
        'review_items' => $reviewItems,
        'raw_excerpt'  => mb_substr(implode("\n", array_slice($lines, 0, 12)), 0, 600),
        'line_count'   => count($lines),
    ];
}
