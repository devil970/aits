<?php
/**
 * AITS – SAMPLE / DEMO PAGE
 * Service 3: Bug Fixing / Code Debugging
 */

$aitsBasePath = '../';
require_once __DIR__ . '/../includes/sample_helpers.php';

$service         = aits_load_sample_service_meta('bug-fixing-code-debugging');
$currentPage     = 'digital-services';
$pageTitle       = 'Bug Fixing & Code Debugging Demo | AITS – Atharva IT Services';
$pageDescription = 'SAMPLE / DEMO before-and-after debugging demonstrations for HTML, CSS, JavaScript, PHP, and MySQL issues by AITS – Atharva IT Services.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/samples/bug-fixing-demo.php';

$examples = [
    'html' => [
        'label'       => 'HTML',
        'badge'       => 'Broken Markup & Viewport',
        'broken_code' => "<!-- Missing viewport & unclosed card wrapper -->\n<div class=\"card-row\">\n  <div class=\"service-box\">\n    <h3>Web Development\n    <p>Learn HTML, CSS and PHP.</p>\n  <!-- Missing </h3> and closing </div> -->\n  <div class=\"service-box\">\n    <h3>Python Programming</h3>\n  </div>\n</div>",
        'error_desc'  => 'An unclosed <h3> heading and missing closing </div> cause the second card to nest inside the first card header, inflating font size and breaking grid columns. Missing the mobile viewport meta tag also shrinks desktop layouts onto phones.',
        'fixed_code'  => "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n<div class=\"row g-3\">\n  <div class=\"col-md-6\">\n    <article class=\"p-3 border rounded-3\">\n      <h3 class=\"h6 fw-bold\">Web Development</h3>\n      <p class=\"small mb-0\">Learn HTML, CSS and PHP.</p>\n    </article>\n  </div>\n  <div class=\"col-md-6\">\n    <article class=\"p-3 border rounded-3\">\n      <h3 class=\"h6 fw-bold\">Python Programming</h3>\n      <p class=\"small mb-0\">Core scripting &amp; OOP.</p>\n    </article>\n  </div>\n</div>",
    ],
    'css' => [
        'label'       => 'CSS',
        'badge'       => 'Mobile Horizontal Overflow',
        'broken_code' => ".feature-strip {\n  display: flex;\n  width: 960px; /* Fixed px breaks < 960px screens */\n}\n.feature-card {\n  width: 300px;\n  margin-right: 20px;\n}",
        'error_desc'  => 'Using a rigid width: 960px on a flex row without flex-wrap forces mobile viewports (360px–430px) to scroll horizontally and clips content off the right edge.',
        'fixed_code'  => ".feature-strip {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 1rem;\n  max-width: 100%;\n}\n.feature-card {\n  flex: 1 1 260px;\n  min-width: 0;\n}",
    ],
    'js' => [
        'label'       => 'JavaScript',
        'badge'       => 'Null Reference & Form Reload',
        'broken_code' => "// Runs before DOM loads & forgets preventDefault()\ndocument.getElementById('calcBtn').addEventListener('click', function() {\n  const qty = document.getElementById('qtyInput').value;\n  document.getElementById('out').innerHTML = 'Total: ' + (qty * 100);\n});",
        'error_desc'  => 'If the script runs in <head> before elements exist, getElementById() returns null and throws TypeError. Using innerHTML with raw user text also risks XSS, and unguarded NaN values display "NaN".',
        'fixed_code'  => "document.addEventListener('DOMContentLoaded', () => {\n  const btn = document.getElementById('calcBtn');\n  const inp = document.getElementById('qtyInput');\n  const out = document.getElementById('out');\n  if (!btn || !inp || !out) return;\n  btn.addEventListener('click', (e) => {\n    e.preventDefault();\n    const qty = Math.max(0, Number(inp.value) || 0);\n    out.textContent = 'Total: ₹' + (qty * 100);\n  });\n});",
    ],
    'php' => [
        'label'       => 'PHP',
        'badge'       => 'Undefined Key & Unsafe SQL',
        'broken_code' => "<?php\n// Warning: Undefined array key \"email\" + SQL Injection risk\n\$email = \$_POST['email'];\n\$res = \$pdo->query(\"SELECT * FROM students WHERE email = '\$email'\");\n\$row = \$res->fetch();",
        'error_desc'  => 'Directly accessing $_POST[\'email\'] triggers PHP 8.2 "Undefined array key" warnings when omitted, and string interpolation inside query() exposes SQL injection and breaks on quotes.',
        'fixed_code'  => "<?php\n\$email = filter_var(trim((string)(\$_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);\nif (\$email === false) {\n    throw new InvalidArgumentException('Invalid email address.');\n}\n\$stmt = \$pdo->prepare('SELECT id, full_name FROM students WHERE email = :email LIMIT 1');\n\$stmt->execute([':email' => \$email]);\n\$row = \$stmt->fetch();",
    ],
    'mysql' => [
        'label'       => 'MySQL',
        'badge'       => '#1055 ONLY_FULL_GROUP_BY Error',
        'broken_code' => "-- Fails in MySQL 8 strict mode & misses zero-order services\nSELECT s.service_name, o.customer_name, COUNT(o.id) AS total_orders\nFROM digital_services s\nINNER JOIN digital_service_orders o ON o.service_id_fk = s.id;",
        'error_desc'  => 'Selecting non-aggregated columns (s.service_name, o.customer_name) alongside COUNT() without GROUP BY fails with MySQL Error #1140/#1055. INNER JOIN also hides services with 0 orders.',
        'fixed_code'  => "SELECT s.service_name, COUNT(o.id) AS total_orders\nFROM digital_services s\nLEFT JOIN digital_service_orders o ON o.service_id_fk = s.id\nGROUP BY s.id, s.service_name\nORDER BY total_orders DESC;",
    ],
];

require_once __DIR__ . '/../includes/header.php';
?>

<main>
    <?php aits_render_sample_hero(
        $service,
        'Review realistic SAMPLE before-and-after code fixes across HTML, CSS, JavaScript, PHP 8.2, and MySQL—showing original bugs, root causes, and tested solutions.',
        'SAMPLE / DEMO ONLY: Educational before-and-after code examples illustrating how AITS diagnoses and resolves common full-stack bugs.'
    ); ?>

    <section class="py-5 bg-white">
        <div class="container py-2">
            <!-- Stack Filter Tabs -->
            <ul class="nav nav-pills justify-content-center gap-2 mb-4" id="debugTabs" role="tablist">
                <?php $first = true; foreach ($examples as $key => $ex): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-4 fw-semibold <?php echo $first ? 'active' : ''; ?>"
                                id="tab-<?php echo $key; ?>"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-<?php echo $key; ?>"
                                type="button"
                                role="tab">
                            <?php echo aits_esc($ex['label']); ?>
                        </button>
                    </li>
                <?php $first = false; endforeach; ?>
            </ul>

            <div class="tab-content" id="debugTabsContent">
                <?php $first = true; foreach ($examples as $key => $ex): ?>
                    <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" id="pane-<?php echo $key; ?>" role="tabpanel">
                        <div class="aits-card p-4 mb-4 border-primary-subtle">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h2 class="h4 fw-bold text-navy mb-0"><?php echo aits_esc($ex['label'] . ': ' . $ex['badge']); ?></h2>
                                <span class="badge rounded-pill bg-warning-subtle text-dark border">SAMPLE DEBUG CASE</span>
                            </div>

                            <div class="row g-3 mb-4">
                                <!-- Original Code -->
                                <div class="col-lg-6">
                                    <div class="h-100 rounded-3 border border-danger-subtle overflow-hidden">
                                        <div class="bg-danger-subtle text-danger px-3 py-2 extra-small fw-bold text-uppercase">
                                            <i class="bi bi-x-octagon me-1"></i>Before: Original Buggy Code
                                        </div>
                                        <pre class="bg-dark text-light p-3 mb-0 small" style="white-space: pre-wrap;"><code><?php echo aits_esc($ex['broken_code']); ?></code></pre>
                                    </div>
                                </div>

                                <!-- Corrected Code -->
                                <div class="col-lg-6">
                                    <div class="h-100 rounded-3 border border-success-subtle overflow-hidden">
                                        <div class="bg-success-subtle text-success px-3 py-2 extra-small fw-bold text-uppercase">
                                            <i class="bi bi-check-circle me-1"></i>After: Corrected Code
                                        </div>
                                        <pre class="bg-dark text-light p-3 mb-0 small" style="white-space: pre-wrap;"><code><?php echo aits_esc($ex['fixed_code']); ?></code></pre>
                                    </div>
                                </div>
                            </div>

                            <!-- Error Explanation -->
                            <div class="p-3 rounded-3 aits-bg-soft border mb-4">
                                <div class="extra-small fw-bold text-royal text-uppercase mb-1">Root Cause Explanation</div>
                                <p class="small text-navy mb-0"><?php echo aits_esc($ex['error_desc']); ?></p>
                            </div>

                            <!-- Final Working Preview Box -->
                            <div class="p-3 rounded-3 border bg-white">
                                <div class="extra-small fw-bold text-success text-uppercase mb-2">
                                    <i class="bi bi-play-circle me-1"></i>Final Working Preview (Sample Result)
                                </div>
                                <?php if ($key === 'html'): ?>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border border-danger-subtle bg-danger-subtle bg-opacity-10">
                                                <div class="extra-small fw-bold text-danger mb-2">Broken Layout Preview</div>
                                                <div class="p-2 bg-white border rounded">
                                                    <div class="h5 fw-bold text-navy mb-1">Web Development <span class="fw-normal small text-muted">(unclosed heading leaks!)</span></div>
                                                    <div class="h5 fw-bold text-royal ps-3 mb-0">Python Programming (nested inside heading)</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border border-success-subtle bg-success-subtle bg-opacity-10">
                                                <div class="extra-small fw-bold text-success mb-2">Fixed Semantic Preview</div>
                                                <div class="row g-2">
                                                    <div class="col-6"><div class="p-2 bg-white border rounded"><strong class="small text-navy d-block">Web Development</strong><span class="extra-small text-muted">Learn HTML, CSS, PHP.</span></div></div>
                                                    <div class="col-6"><div class="p-2 bg-white border rounded"><strong class="small text-navy d-block">Python Programming</strong><span class="extra-small text-muted">Core scripting &amp; OOP.</span></div></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif ($key === 'css'): ?>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border border-danger-subtle">
                                                <div class="extra-small fw-bold text-danger mb-2">Broken Fixed-Width Strip (Clips Container)</div>
                                                <div class="border rounded p-2 overflow-hidden bg-light">
                                                    <div class="d-flex gap-2" style="width: 560px;">
                                                        <span class="badge bg-secondary p-2">Box 1 (Fixed px)</span>
                                                        <span class="badge bg-secondary p-2">Box 2 (Fixed px)</span>
                                                        <span class="badge bg-danger p-2">Box 3 (Clipped / Overflow!)</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border border-success-subtle">
                                                <div class="extra-small fw-bold text-success mb-2">Fixed Responsive Wrap</div>
                                                <div class="border rounded p-2 bg-light d-flex flex-wrap gap-2">
                                                    <span class="badge bg-primary p-2 flex-fill">Box 1</span>
                                                    <span class="badge bg-primary p-2 flex-fill">Box 2</span>
                                                    <span class="badge bg-primary p-2 flex-fill">Box 3</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif ($key === 'js'): ?>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-auto">
                                            <label for="demoJsQty" class="small fw-semibold text-navy mb-0">Quantity:</label>
                                        </div>
                                        <div class="col-auto">
                                            <input type="number" id="demoJsQty" value="3" min="0" class="form-control form-control-sm" style="width: 90px;">
                                        </div>
                                        <div class="col-auto">
                                            <button type="button" id="demoJsCalcBtn" class="btn btn-sm btn-aits-primary rounded-pill px-3">Run Fixed JS</button>
                                        </div>
                                        <div class="col-auto">
                                            <span id="demoJsOut" class="badge bg-success-subtle text-success border px-3 py-2">Total: ₹300</span>
                                        </div>
                                    </div>
                                <?php elseif ($key === 'php'): ?>
                                    <div class="p-3 rounded-3 aits-bg-soft border small text-navy">
                                        <strong>Verified Output:</strong> Safely checks missing keys with <code>?? ''</code>, validates email format via <code>filter_var()</code>, and executes a parameterized PDO query with zero PHP 8.2 warnings or SQL injection exposure.
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm small mb-0">
                                            <thead class="table-light"><tr><th>service_name</th><th>total_orders (Sample Result)</th></tr></thead>
                                            <tbody>
                                                <tr><td>Domain Registration Assistance</td><td>4</td></tr>
                                                <tr><td>Website Deployment</td><td>3</td></tr>
                                                <tr><td>QR Code &amp; Digital Visiting Card</td><td>0 <span class="extra-small text-muted">(Preserved by LEFT JOIN)</span></td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php $first = false; endforeach; ?>
            </div>
        </div>
    </section>

    <?php aits_render_sample_details_and_cta($service, [
        ['title' => 'Issue Reproduction & Logs', 'desc' => 'Inspect browser console, CSS overflow/breakpoints, PHP error logs, or SQL failure messages.'],
        ['title' => 'Targeted Root-Cause Fix', 'desc' => 'Patch HTML, CSS, JavaScript, PHP 8.2+, or MySQL code cleanly without breaking unrelated pages.'],
        ['title' => 'Cross-Device & Edge Testing', 'desc' => 'Verify form inputs, prepared statements, and desktop/mobile layout behavior.'],
        ['title' => 'Change Summary Delivery', 'desc' => 'Receive clean updated code along with a concise explanation of what caused the bug and how it was fixed.'],
    ]); ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('demoJsCalcBtn');
    const inp = document.getElementById('demoJsQty');
    const out = document.getElementById('demoJsOut');
    if (btn && inp && out) {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const qty = Math.max(0, Number(inp.value) || 0);
            out.textContent = 'Total: ₹' + (qty * 100);
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
