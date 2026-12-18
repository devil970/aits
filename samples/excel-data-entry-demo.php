<?php
/**
 * AITS – SAMPLE / DEMO PAGE
 * Service 4: Excel / Data Entry Services
 */

$aitsBasePath = '../';
require_once __DIR__ . '/../includes/sample_helpers.php';

$service         = aits_load_sample_service_meta('excel-data-entry-services');
$currentPage     = 'digital-services';
$pageTitle       = 'Excel & Data Entry Services Demo | AITS – Atharva IT Services';
$pageDescription = 'SAMPLE / DEMO spreadsheet cleanup showing unformatted raw input vs. cleaned formatted Excel data, sorting, filtering, SUM & AVERAGE formulas, and real XLSX sample download.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/samples/excel-data-entry-demo.php';

$rawMessyRows = [
    ['stu-101', '  ananya deshmukh ', 'web dev',         '10/1/26',     'rs 1500 ', '92%'],
    ['102',     'ROHAN KULKARNI',     'PYTHON',          '2026-01-12',  '1200',     '88'],
    ['STU 103', 'priya   joshi',      'Web Development', '15.01.2026',  '1,500/-',  '95 percent'],
    ['stu104',  'karan shinde',       'php mysql',       '18 Jan 26',   '1800',     '84%'],
];

$cleanRows = [
    ['id' => 'STU-101', 'name' => 'Ananya Deshmukh', 'course' => 'Web Development', 'date' => '10 Jan 2026', 'fee' => 1500, 'att' => 92],
    ['id' => 'STU-102', 'name' => 'Rohan Kulkarni',  'course' => 'Python Basics',   'date' => '12 Jan 2026', 'fee' => 1200, 'att' => 88],
    ['id' => 'STU-103', 'name' => 'Priya Joshi',     'course' => 'Web Development', 'date' => '15 Jan 2026', 'fee' => 1500, 'att' => 95],
    ['id' => 'STU-104', 'name' => 'Karan Shinde',    'course' => 'PHP & MySQL',     'date' => '18 Jan 2026', 'fee' => 1800, 'att' => 84],
    ['id' => 'STU-105', 'name' => 'Neha Patil',      'course' => 'Excel & Office',  'date' => '20 Jan 2026', 'fee' => 900,  'att' => 91],
    ['id' => 'STU-106', 'name' => 'Vikram Nair',     'course' => 'PHP & MySQL',     'date' => '22 Jan 2026', 'fee' => 1800, 'att' => 79],
    ['id' => 'STU-107', 'name' => 'Sneha Jadhav',    'course' => 'Web Development', 'date' => '25 Jan 2026', 'fee' => 1500, 'att' => 96],
    ['id' => 'STU-108', 'name' => 'Aditya Verma',    'course' => 'Excel & Office',  'date' => '28 Jan 2026', 'fee' => 900,  'att' => 87],
];

require_once __DIR__ . '/../includes/header.php';
?>

<main>
    <?php aits_render_sample_hero(
        $service,
        'Compare unformatted raw text against a cleaned, aligned, sortable Excel spreadsheet with working SUM and AVERAGE formulas and a real generated .xlsx file download.',
        'SAMPLE / DEMO ONLY: All student names, fees, and attendance metrics below are fictional demo entries.'
    ); ?>

    <section class="py-5 bg-white">
        <div class="container py-2">
            <!-- 1. Before Cleanup: Unformatted Raw Data -->
            <div class="aits-card p-4 mb-4 border-danger-subtle">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle mb-1">BEFORE CLEANUP (UNFORMATTED INPUT)</span>
                        <h2 class="h5 fw-bold text-navy mb-0">Raw Unstandardized Spreadsheet Snippet</h2>
                    </div>
                    <span class="extra-small text-muted">Inconsistent IDs, casing, date formats &amp; mixed currency units</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm font-monospace extra-small mb-0 bg-light">
                        <thead>
                            <tr><th>id</th><th>student</th><th>course</th><th>joined</th><th>fees</th><th>att</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rawMessyRows as $rm): ?>
                                <tr>
                                    <?php foreach ($rm as $cell): ?>
                                        <td><?php echo aits_esc($cell); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. After Cleanup: Formatted, Aligned, Filterable & Sortable Spreadsheet + Formulas -->
            <div class="aits-card p-4 border-success-subtle">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-2 border-bottom">
                    <div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">AFTER CLEANUP (FORMATTED EXCEL OUTPUT)</span>
                        <h2 class="h4 fw-bold text-navy mb-0">Cleaned, Standardized &amp; Formula-Ready Sheet</h2>
                    </div>
                    <?php if (class_exists('ZipArchive')): ?>
                        <a href="download-sample-xlsx.php" class="btn btn-aits-primary btn-sm rounded-pill px-4 fw-semibold">
                            <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Download Real Sample .XLSX
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Interactive Filter & Sort Controls -->
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-5">
                        <label for="excelCourseFilter" class="extra-small fw-bold text-navy text-uppercase me-2">Filter Course:</label>
                        <select id="excelCourseFilter" class="form-select form-select-sm d-inline-block w-auto aits-input">
                            <option value="all">All Courses</option>
                            <option value="Web Development">Web Development</option>
                            <option value="Python Basics">Python Basics</option>
                            <option value="PHP & MySQL">PHP &amp; MySQL</option>
                            <option value="Excel & Office">Excel &amp; Office</option>
                        </select>
                    </div>
                    <div class="col-md-7 text-md-end">
                        <label for="excelSortSelect" class="extra-small fw-bold text-navy text-uppercase me-2">Sort Sheet By:</label>
                        <select id="excelSortSelect" class="form-select form-select-sm d-inline-block w-auto aits-input">
                            <option value="id">Student ID (A–Z)</option>
                            <option value="name">Full Name (A–Z)</option>
                            <option value="fee_desc">Fee (High to Low)</option>
                            <option value="att_desc">Attendance % (High to Low)</option>
                        </select>
                    </div>
                </div>

                <!-- Excel-Style Formula Bar Preview -->
                <div class="p-2 px-3 rounded-3 aits-bg-soft border mb-3 d-flex flex-wrap gap-3 extra-small">
                    <span><strong>SUM Formula (E10):</strong> <code>=SUM(E2:E9)</code> &rarr; <strong id="formulaSumVal" class="text-navy">₹11,100</strong></span>
                    <span><strong>AVERAGE Formula (F10):</strong> <code>=AVERAGE(F2:F9)</code> &rarr; <strong id="formulaAvgVal" class="text-royal">89.0%</strong></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0" id="cleanedExcelTable">
                        <thead class="bg-navy text-white">
                            <tr>
                                <th class="text-center">Student ID (A)</th>
                                <th class="text-start">Full Name (B)</th>
                                <th class="text-start">Course Track (C)</th>
                                <th class="text-center">Join Date (D)</th>
                                <th class="text-end">Fee INR (E)</th>
                                <th class="text-end">Attendance % (F)</th>
                            </tr>
                        </thead>
                        <tbody id="cleanedExcelBody"></tbody>
                        <tfoot class="table-light fw-bold text-navy">
                            <tr>
                                <td colspan="4" class="text-end">Visible Rows Summary (<code>SUM</code> &amp; <code>AVERAGE</code>):</td>
                                <td class="text-end text-navy" id="tfootSum">₹11,100</td>
                                <td class="text-end text-royal" id="tfootAvg">89.0%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <?php aits_render_sample_details_and_cta($service, [
        ['title' => 'Raw Data Audit', 'desc' => 'Review raw PDFs, messy spreadsheets, handwritten lists, or CSV files for formatting inconsistencies.'],
        ['title' => 'Standardization & Cleanup', 'desc' => 'Normalize text casing, date formats, phone columns, duplicate removal, and clear headers.'],
        ['title' => 'Alignment, Sorting & Formulas', 'desc' => 'Apply left/center/right cell alignment, filter headers, and basic Excel formulas (SUM, AVERAGE, COUNT).'],
        ['title' => 'Verified Workbook Delivery', 'desc' => 'Deliver clean `.xlsx` / `.csv` files ready for office reporting or printing.'],
    ]); ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const baseData = <?php echo json_encode($cleanRows, JSON_UNESCAPED_UNICODE); ?>;
    const tbody = document.getElementById('cleanedExcelBody');
    const filterEl = document.getElementById('excelCourseFilter');
    const sortEl = document.getElementById('excelSortSelect');
    const sumFormula = document.getElementById('formulaSumVal');
    const avgFormula = document.getElementById('formulaAvgVal');
    const tfootSum = document.getElementById('tfootSum');
    const tfootAvg = document.getElementById('tfootAvg');

    const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    const render = () => {
        const courseVal = filterEl ? filterEl.value : 'all';
        const sortVal = sortEl ? sortEl.value : 'id';

        let rows = baseData.filter((r) => courseVal === 'all' || r.course === courseVal);
        rows.sort((a, b) => {
            if (sortVal === 'name') return a.name.localeCompare(b.name);
            if (sortVal === 'fee_desc') return b.fee - a.fee;
            if (sortVal === 'att_desc') return b.att - a.att;
            return a.id.localeCompare(b.id);
        });

        let sum = 0;
        let attSum = 0;
        tbody.innerHTML = '';
        rows.forEach((r) => {
            sum += r.fee;
            attSum += r.att;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="text-center fw-semibold text-navy">${esc(r.id)}</td>
                <td class="text-start">${esc(r.name)}</td>
                <td class="text-start">${esc(r.course)}</td>
                <td class="text-center text-secondary">${esc(r.date)}</td>
                <td class="text-end fw-semibold">₹${r.fee.toLocaleString('en-IN')}</td>
                <td class="text-end">${r.att}%</td>`;
            tbody.appendChild(tr);
        });

        const avg = rows.length ? (attSum / rows.length).toFixed(1) : '0.0';
        const sumText = '₹' + sum.toLocaleString('en-IN');
        if (sumFormula) sumFormula.textContent = sumText;
        if (avgFormula) avgFormula.textContent = avg + '%';
        if (tfootSum) tfootSum.textContent = sumText;
        if (tfootAvg) tfootAvg.textContent = avg + '%';
    };

    if (filterEl) filterEl.addEventListener('change', render);
    if (sortEl) sortEl.addEventListener('change', render);
    render();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
