<?php
/**
 * AITS – SAMPLE / DEMO PAGE
 * Service 1: Domain Registration Assistance
 */

$aitsBasePath = '../';
require_once __DIR__ . '/../includes/sample_helpers.php';

$service         = aits_load_sample_service_meta('domain-registration-assistance');
$currentPage     = 'digital-services';
$pageTitle       = 'Domain Registration Assistance Demo | AITS – Atharva IT Services';
$pageDescription = 'SAMPLE / DEMO page demonstrating AITS Domain Registration Assistance, example availability lookup for studentportfolio.in, DNS records, and domain connection guidance.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/samples/domain-registration-demo.php';

require_once __DIR__ . '/../includes/header.php';
?>

<main>
    <?php aits_render_sample_hero(
        $service,
        'Explore a SAMPLE demonstration of domain availability checking, registration guidance under client ownership, DNS setup, and hosting connection for studentportfolio.in.',
        'SAMPLE / DEMO ONLY: Availability checks and DNS statuses shown here are simulated for demonstration. No real domain has been registered. Domain price depends on the registrar and selected extension.'
    ); ?>

    <section class="py-5 bg-white">
        <div class="container py-2">
            <!-- 1. Interactive Demo Domain Availability Checker -->
            <div class="aits-card p-4 p-md-5 mb-4 border-primary-subtle">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <span class="badge rounded-pill bg-warning-subtle text-dark border border-warning-subtle mb-1">DEMO INTERFACE ONLY (No Live Registrar API)</span>
                        <h2 class="h4 fw-bold text-navy mb-0">Simulated Domain Availability Checker</h2>
                    </div>
                    <span class="extra-small text-muted">Example Domain: <code>studentportfolio.in</code></span>
                </div>

                <form id="demoDomainForm" class="row g-2 align-items-center mb-3" onsubmit="return false;">
                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">https://</span>
                            <input type="text" id="demoDomainInput" class="form-control aits-input" value="studentportfolio.in" placeholder="Enter example domain name">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select id="demoTldSelect" class="form-select aits-input">
                            <option value=".in" selected>.in (India Domain)</option>
                            <option value=".com">.com (Global Commercial)</option>
                            <option value=".co.in">.co.in (Business India)</option>
                            <option value=".org">.org (Organization)</option>
                            <option value=".tech">.tech (Technology)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" id="demoCheckDomainBtn" class="btn btn-aits-primary rounded-pill w-100 fw-semibold">
                            Check Demo
                        </button>
                    </div>
                </form>

                <div id="demoDomainResult" class="p-3 rounded-3 aits-bg-soft border">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle me-2">SAMPLE STATUS: AVAILABLE IN DEMO</span>
                            <strong class="text-navy">studentportfolio.in</strong>
                        </div>
                        <span class="extra-small text-secondary">
                            AITS Assistance: <strong><?php echo aits_esc($service['price_display']); ?></strong> (Registrar domain cost separate)
                        </span>
                    </div>
                    <p class="extra-small text-muted mb-0 mt-2">
                        Notice: Live availability and exact domain pricing depend on the registrar (e.g., Hostinger, GoDaddy, Namecheap) and chosen TLD extension (<code>.in</code>, <code>.com</code>, etc.) at checkout.
                    </p>
                </div>
            </div>

            <!-- 2. DNS Configuration Example + Completed Domain Setup Status -->
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="aits-card p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0">
                                <i class="bi bi-hdd-rack me-2 text-royal" aria-hidden="true"></i>Sample DNS Configuration (<code>studentportfolio.in</code>)
                            </h2>
                            <span class="badge rounded-pill text-bg-light border extra-small">SAMPLE RECORDS</span>
                        </div>
                        <p class="small text-secondary mb-3">
                            Example DNS zone entries configured after domain registration to connect the root domain and <code>www</code> subdomain to hosting:
                        </p>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle small mb-0">
                                <thead class="table-light text-navy">
                                    <tr>
                                        <th>Type</th>
                                        <th>Host / Name</th>
                                        <th>Points To / Value (Sample)</th>
                                        <th>TTL</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><span class="badge bg-primary-subtle text-primary">A</span></td>
                                        <td><code>@</code></td>
                                        <td><code>198.51.100.42</code> <span class="extra-small text-muted">(Demo IP)</span></td>
                                        <td>14400</td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge bg-info-subtle text-info-emphasis">CNAME</span></td>
                                        <td><code>www</code></td>
                                        <td><code>studentportfolio.in</code></td>
                                        <td>14400</td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge bg-secondary-subtle text-dark">TXT</span></td>
                                        <td><code>@</code></td>
                                        <td><code>v=spf1 include:_spf.example ~all</code></td>
                                        <td>3600</td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge bg-light text-navy border">NS</span></td>
                                        <td><code>@</code></td>
                                        <td><code>ns1.dns-sample.invalid</code> / <code>ns2...</code></td>
                                        <td>86400</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="aits-card p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0">
                                <i class="bi bi-check2-circle me-2 text-success" aria-hidden="true"></i>Sample Completed Domain Status
                            </h2>
                            <span class="badge rounded-pill bg-warning-subtle text-dark border extra-small">DEMO</span>
                        </div>
                        <ul class="list-unstyled small mb-3 d-flex flex-column gap-2">
                            <li class="d-flex justify-content-between border-bottom pb-2">
                                <span class="text-secondary">Example Domain</span>
                                <strong class="text-navy">studentportfolio.in</strong>
                            </li>
                            <li class="d-flex justify-content-between border-bottom pb-2">
                                <span class="text-secondary">Registrar Ownership</span>
                                <span class="badge bg-success-subtle text-success border">Student / Client Account</span>
                            </li>
                            <li class="d-flex justify-content-between border-bottom pb-2">
                                <span class="text-secondary">DNS Propagation Check</span>
                                <span class="badge bg-success-subtle text-success border">Simulated Pass</span>
                            </li>
                            <li class="d-flex justify-content-between border-bottom pb-2">
                                <span class="text-secondary">Hosting Binding</span>
                                <span class="badge bg-primary-subtle text-primary border">Connected (Sample)</span>
                            </li>
                            <li class="d-flex justify-content-between">
                                <span class="text-secondary">SSL Certificate</span>
                                <span class="badge bg-success-subtle text-success border">HTTPS Ready (Where Supported)</span>
                            </li>
                        </ul>
                        <div class="alert alert-light border extra-small text-muted mb-0">
                            Domain registration pricing varies by registrar and extension (<code>.in</code>, <code>.com</code>, etc.) and is paid directly by/with the customer separately from AITS service assistance fees.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php aits_render_sample_details_and_cta($service, [
        ['title' => 'Domain Shortlisting & Guidance', 'desc' => 'Help choose a clean, memorable domain extension (.in, .com, .org) suited to your portfolio or business.'],
        ['title' => 'Client-Owned Registration Assistance', 'desc' => 'Guide you through registering the domain under your own email/account; actual domain fee depends on the registrar and extension.'],
        ['title' => 'DNS & Nameserver Configuration', 'desc' => 'Configure A, CNAME, and Nameserver entries accurately so traffic resolves to your target web hosting.'],
        ['title' => 'Domain Connection Verification', 'desc' => 'Verify DNS resolution and HTTPS binding readiness after propagation.'],
    ]); ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('demoDomainForm');
    const inp  = document.getElementById('demoDomainInput');
    const tld  = document.getElementById('demoTldSelect');
    const box  = document.getElementById('demoDomainResult');

    const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    if (form && inp && tld && box) {
        form.addEventListener('submit', () => {
            let raw = inp.value.trim().toLowerCase().replace(/^https?:\/\//, '').replace(/\/.*$/, '');
            if (!raw) raw = 'studentportfolio';
            const stem = raw.split('.')[0].replace(/[^a-z0-9-]/g, '') || 'studentportfolio';
            const chosen = stem + tld.value;
            const isAltTaken = (stem === 'google' || stem === 'amazon' || stem === 'facebook');

            box.innerHTML = `
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="badge rounded-pill ${isAltTaken ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-success-subtle text-success border-success-subtle'} border me-2">
                            SAMPLE STATUS: ${isAltTaken ? 'EXAMPLE UNAVAILABLE' : 'AVAILABLE IN DEMO'}
                        </span>
                        <strong class="text-navy">${esc(chosen)}</strong>
                    </div>
                    <span class="extra-small text-secondary">Demo Suggestion: Try <code>${esc(stem)}-dev.in</code></span>
                </div>
                <p class="extra-small text-muted mb-0 mt-2">
                    <strong>Demo Notice:</strong> Simulated lookup only. Real availability and registrar charges vary by extension (<code>${esc(tld.value)}</code>) and registrar at booking time.
                </p>`;
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
