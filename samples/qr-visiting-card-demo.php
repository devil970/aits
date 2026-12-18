<?php
/**
 * AITS – SAMPLE / DEMO PAGE
 * Service 5: QR Code & Digital Visiting Card
 *
 * Uses fictional business details only. Encodes a real scannable vector QR
 * pointing to this live demo visiting card URL via kazuhikoarase/qrcode.php.
 */

$aitsBasePath = '../';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/sample_helpers.php';

/**
 * Render a crisp scannable vector SVG QR code without external image dependencies.
 */
function aits_render_vector_qr_svg(string $payload, int $modulePx = 6, int $marginModules = 3): string
{
    if (!class_exists('QRCode') || strlen($payload) > 190) {
        return '';
    }
    $qr = QRCode::getMinimumQRCode($payload, QR_ERROR_CORRECT_LEVEL_L);
    $n  = $qr->getModuleCount();
    if ($n <= 0) {
        return '';
    }
    $size = ($n + ($marginModules * 2)) * $modulePx;

    $rects = '';
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($qr->isDark($r, $c)) {
                $x = ($c + $marginModules) * $modulePx;
                $y = ($r + $marginModules) * $modulePx;
                $rects .= '<rect x="' . $x . '" y="' . $y . '" width="' . $modulePx . '" height="' . $modulePx . '"/>';
            }
        }
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="100%" height="100%" role="img" aria-label="Scannable Demo QR Code">'
        . '<rect width="' . $size . '" height="' . $size . '" fill="#FFFFFF"/>'
        . '<g fill="#0B1F3A">' . $rects . '</g>'
        . '</svg>';
}

// Compute live URL of this demo page so scanning opens the real demo card
$liveCardUrl = rtrim(aits_base_url(), '/') . '/qr-visiting-card-demo.php#demoDigitalCard';

// Fictional business card details (never real customer info)
$demoBiz = [
    'person'   => 'Rohan Deshmukh',
    'role'     => 'Founder & Print Consultant (Sample)',
    'company'  => 'Apex Print & Digital Studio (Fictional Demo)',
    'phone'    => '+91 90000 12345',
    'email'    => 'demo.studio@example.invalid',
    'website'  => 'https://aits.atharvacybercafe.store/samples/qr-visiting-card-demo.php',
    'location' => 'Shivajinagar, Pune, Maharashtra (Demo Address)',
    'hours'    => 'Mon – Sat, 10:00 AM – 7:00 PM',
];

// Compact vCard text sized safely within Type 1–10 QR matrix limits (fictional demo contact)
$vcardText = "BEGIN:VCARD\n"
    . "VERSION:3.0\n"
    . "FN:" . $demoBiz['person'] . "\n"
    . "ORG:Apex Print Studio (Demo)\n"
    . "TEL:" . preg_replace('/\s+/', '', $demoBiz['phone']) . "\n"
    . "EMAIL:" . $demoBiz['email'] . "\n"
    . "END:VCARD";

// Optional Downloads (Vector SVG QR & Fictional Sample .VCF Contact Card)
$dl = trim((string)($_GET['download'] ?? ''));
if ($dl === 'svg') {
    $svg = aits_render_vector_qr_svg($liveCardUrl, 8, 3);
    if ($svg !== '') {
        if (ob_get_length()) @ob_end_clean();
        header('Content-Type: image/svg+xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="AITS_Sample_Visiting_Card_QR.svg"');
        header('X-Content-Type-Options: nosniff');
        echo $svg;
        exit;
    }
}
if ($dl === 'vcf') {
    if (ob_get_length()) @ob_end_clean();
    header('Content-Type: text/vcard; charset=UTF-8');
    header('Content-Disposition: attachment; filename="Apex_Print_Studio_Sample.vcf"');
    header('X-Content-Type-Options: nosniff');
    echo $vcardText;
    exit;
}

$pageQrSvg  = aits_render_vector_qr_svg($liveCardUrl, 6, 3);
$vcardQrSvg = aits_render_vector_qr_svg($vcardText, 5, 3);

$service         = aits_load_sample_service_meta('qr-code-digital-visiting-card');
$currentPage     = 'digital-services';
$pageTitle       = 'QR Code & Digital Visiting Card Demo | AITS – Atharva IT Services';
$pageDescription = 'SAMPLE / DEMO digital visiting card and real scannable QR code demonstration built by AITS – Atharva IT Services using fictional business data.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/samples/qr-visiting-card-demo.php';

require_once __DIR__ . '/../includes/header.php';
?>

<main>
    <?php aits_render_sample_hero(
        $service,
        'Preview a mobile-ready digital visiting card alongside real, scannable QR codes pointing directly to this demo card page and a sample contact vCard.',
        'SAMPLE / DEMO ONLY: Fictional business details ("Apex Print & Digital Studio"). Scan the QR code below with any smartphone camera to open this demo digital card.'
    ); ?>

    <section class="py-5 bg-white">
        <div class="container py-2">
            <div class="row g-4 align-items-stretch">
                <!-- Left: Mobile-Friendly Digital Visiting Card Preview -->
                <div class="col-lg-6">
                    <div id="demoDigitalCard" class="aits-card p-3 p-md-4 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge rounded-pill bg-warning-subtle text-dark border">MOBILE CARD PREVIEW (SAMPLE)</span>
                            <span class="extra-small text-muted">Fictional Demo Business</span>
                        </div>

                        <!-- Simulated Smartphone Card Frame -->
                        <div class="mx-auto bg-white rounded-4 shadow border overflow-hidden" style="max-width: 390px;">
                            <div class="p-4 text-white text-center" style="background: linear-gradient(135deg, #0B1F3A 0%, #1D5FD6 100%);">
                                <div class="rounded-circle bg-white text-navy fw-bold d-inline-flex align-items-center justify-content-center mb-2 shadow-sm" style="width: 64px; height: 64px; font-size: 1.35rem;">
                                    AP
                                </div>
                                <h2 class="h5 fw-bold mb-0"><?php echo aits_esc($demoBiz['person']); ?></h2>
                                <div class="extra-small text-info fw-semibold"><?php echo aits_esc($demoBiz['role']); ?></div>
                                <div class="small text-white-75 mt-1"><?php echo aits_esc($demoBiz['company']); ?></div>
                            </div>

                            <div class="p-4">
                                <div class="d-grid gap-2 mb-3">
                                    <a href="tel:+919000012345" class="btn btn-aits-primary btn-sm rounded-pill fw-semibold">
                                        <i class="bi bi-telephone-fill me-2" aria-hidden="true"></i><?php echo aits_esc($demoBiz['phone']); ?>
                                    </a>
                                    <a href="mailto:demo.studio@example.invalid" class="btn btn-aits-outline btn-sm rounded-pill fw-semibold">
                                        <i class="bi bi-envelope-fill me-2" aria-hidden="true"></i><?php echo aits_esc($demoBiz['email']); ?>
                                    </a>
                                    <a href="qr-visiting-card-demo.php?download=vcf" class="btn btn-aits-card btn-sm rounded-pill fw-semibold">
                                        <i class="bi bi-person-plus-fill me-2" aria-hidden="true"></i>Save Sample Contact (.VCF)
                                    </a>
                                </div>

                                <div class="p-3 rounded-3 aits-bg-soft border extra-small text-secondary d-flex flex-column gap-1 mb-3">
                                    <div><i class="bi bi-geo-alt-fill text-royal me-1"></i><?php echo aits_esc($demoBiz['location']); ?></div>
                                    <div><i class="bi bi-clock-fill text-royal me-1"></i><?php echo aits_esc($demoBiz['hours']); ?></div>
                                </div>

                                <div class="text-center border-top pt-3">
                                    <div class="extra-small fw-bold text-navy text-uppercase mb-2">Card QR (Scan to Open Page)</div>
                                    <div class="mx-auto border rounded-3 p-2 bg-white shadow-sm" style="width: 140px; height: 140px;">
                                        <?php echo $pageQrSvg; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: QR Code Scanning Demonstration & Types -->
                <div class="col-lg-6">
                    <div class="aits-card p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                <h2 class="h4 fw-bold text-navy mb-0">
                                    <i class="bi bi-qr-code-scan me-2 text-royal" aria-hidden="true"></i>Live QR Scanning Demonstration
                                </h2>
                                <span class="badge rounded-pill bg-success-subtle text-success border">SCANNABLE SVG QR</span>
                            </div>

                            <p class="small text-secondary mb-3">
                                Both QR codes below are generated dynamically using real QR matrix encoding—not static placeholder images.
                            </p>

                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-4 aits-bg-soft border text-center h-100">
                                        <div class="extra-small fw-bold text-royal text-uppercase mb-2">1. Digital Card URL QR</div>
                                        <div class="mx-auto border rounded-3 p-2 bg-white mb-2" style="width: 155px; height: 155px;">
                                            <?php echo $pageQrSvg; ?>
                                        </div>
                                        <p class="extra-small text-secondary mb-2">Points directly to this demo card URL when scanned on mobile.</p>
                                        <a href="qr-visiting-card-demo.php?download=svg" class="btn btn-sm btn-aits-outline rounded-pill px-3">
                                            Download .SVG QR
                                        </a>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-4 aits-bg-soft border text-center h-100">
                                        <div class="extra-small fw-bold text-navy text-uppercase mb-2">2. Direct Contact vCard QR</div>
                                        <div class="mx-auto border rounded-3 p-2 bg-white mb-2" style="width: 155px; height: 155px;">
                                            <?php echo $vcardQrSvg; ?>
                                        </div>
                                        <p class="extra-small text-secondary mb-2">Encodes sample contact fields (Name, Phone, Org, Email) directly.</p>
                                        <a href="qr-visiting-card-demo.php?download=vcf" class="btn btn-sm btn-aits-card rounded-pill px-3">
                                            Download .VCF Card
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 aits-bg-soft border">
                            <div class="extra-small fw-bold text-navy text-uppercase mb-1">
                                <i class="bi bi-link-45deg me-1 text-royal" aria-hidden="true"></i>Encoded QR Target URL
                            </div>
                            <code class="extra-small text-break"><?php echo aits_esc($liveCardUrl); ?></code>
                            <p class="extra-small text-muted mb-0 mt-1">
                                Tip: Point your phone camera at QR #1 above to verify it resolves directly to this demo visiting card page.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php aits_render_sample_details_and_cta($service, [
        ['title' => 'Business & Contact Intake', 'desc' => 'Collect verified contact numbers, email, website/WhatsApp links, address, and branding preferences.'],
        ['title' => 'Digital Visiting Card Design', 'desc' => 'Design a mobile-responsive card layout or shareable print/digital visiting card PDF.'],
        ['title' => 'Custom QR Generation', 'desc' => 'Generate clean high-resolution Website URL QR, vCard Contact QR, and Business Information QR codes.'],
        ['title' => 'Scan & Device Testing', 'desc' => 'Verify scan reliability across Android/iOS camera scanners and deliver crisp print-ready QR assets.'],
    ]); ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
