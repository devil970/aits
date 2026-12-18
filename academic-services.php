<?php
$currentPage     = 'academic-services';
$pageTitle       = 'Academic & Documentation Services | AITS';
$pageDescription = 'Explore academic documentation services from AITS, including project synopsis, thesis formatting, SIP reports, project documentation, presentations and research formatting support.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/academic-services.php';

require_once __DIR__ . '/includes/header.php';

$academicData = $aitsConfig['academic_services'];
?>

<main id="mainContent">

    <!-- 1. HERO SECTION -->
    <section class="aits-hero position-relative overflow-hidden">
        <div class="aits-hero-bg-grid" aria-hidden="true"></div>
        <div class="container position-relative z-1 py-5">
            <div class="row align-items-center gy-5 py-lg-3">
                <div class="col-lg-6">
                    <nav aria-label="breadcrumb" class="mb-3">
                        <ol class="breadcrumb small mb-0">
                            <li class="breadcrumb-item"><a href="index.php" class="text-royal text-decoration-none fw-semibold">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Academic &amp; Documentation Services</li>
                        </ol>
                    </nav>

                    <div class="aits-pill-badge mb-3">
                        <span class="aits-pill-dot" aria-hidden="true"></span>
                        <span>Academic &amp; Documentation Services</span>
                    </div>

                    <h1 class="aits-hero-title mb-3">
                        Complete <span class="text-gradient-blue">Academic Documentation</span> Solutions
                    </h1>

                    <p class="aits-hero-subtitle mb-4">
                        From project synopsis and research documentation to thesis, SIP reports and professional presentations, AITS – Atharva IT Services provides academic documentation, formatting and design support to students across different educational streams.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="#services" class="btn btn-aits-primary btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Explore Our Services <i class="bi bi-grid-fill ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="#enquiry-form" class="btn btn-aits-outline btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Request an Enquiry <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="aits-hero-highlights d-flex flex-wrap gap-3 pt-2" aria-label="Service Highlights">
                        <div class="aits-highlight-chip">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Clean Document Formatting</span>
                        </div>
                        <div class="aits-highlight-chip">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Multiple Academic Streams</span>
                        </div>
                        <div class="aits-highlight-chip">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Presentation Design Support</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="aits-hero-visual-wrap">
                        <div class="aits-hero-image-card">
                            <picture>
                                <source srcset="assets/images/academic-hero.webp" type="image/webp">
                                <img src="assets/images/academic-hero.jpg"
                                     alt="AITS Academic and Documentation workspace showing structured thesis reports, research diagrams, and presentation slides"
                                     class="img-fluid w-100 aits-hero-img"
                                     width="1200"
                                     height="900">
                            </picture>
                        </div>

                        <div class="aits-float-badge aits-float-top" aria-hidden="true">
                            <div class="aits-float-icon bg-primary-subtle text-primary">
                                <i class="bi bi-file-earmark-check"></i>
                            </div>
                            <div>
                                <div class="fw-bold small text-navy">Reports &amp; Thesis</div>
                                <div class="text-muted extra-small">Consistent Formatting</div>
                            </div>
                        </div>

                        <div class="aits-float-badge aits-float-bottom" aria-hidden="true">
                            <div class="aits-float-icon bg-royal text-white">
                                <i class="bi bi-easel2"></i>
                            </div>
                            <div>
                                <div class="fw-bold small text-navy">Viva &amp; Seminar PPTs</div>
                                <div class="text-muted extra-small">Structured Slide Design</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. MAIN SERVICES (A - H Detailed Cards) -->
    <section id="services" class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Our Services</span>
                    <h2 class="aits-section-title mt-2 mb-3">Academic &amp; Documentation Services</h2>
                    <p class="aits-section-lead mb-0">
                        Explore our structured formatting, documentation, and presentation design services tailored to university and college requirements.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($academicData['services'] as $service): ?>
                    <div class="col-lg-6" id="<?php echo aits_esc($service['id']); ?>">
                        <article class="aits-card aits-acad-card h-100 d-flex flex-column">
                            <!-- Card Header -->
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="aits-icon-box flex-shrink-0">
                                        <i class="bi <?php echo aits_esc($service['icon']); ?>" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <span class="extra-small fw-bold text-royal text-uppercase">Service <?php echo aits_esc($service['code']); ?></span>
                                        <h3 class="h5 fw-bold text-navy mb-0"><?php echo aits_esc($service['title']); ?></h3>
                                    </div>
                                </div>
                                <span class="aits-type-badge aits-type-paid">
                                    <?php echo aits_esc($service['pricing']); ?>
                                </span>
                            </div>

                            <p class="text-secondary small mb-3">
                                <?php echo aits_esc($service['desc']); ?>
                            </p>

                            <!-- Scope, Deliverables & Suitable Students -->
                            <div class="p-3 rounded-3 aits-bg-soft border small mb-3">
                                <div class="mb-1">
                                    <strong class="text-navy">Scope of Work:</strong>
                                    <span class="text-secondary"><?php echo aits_esc($service['scope']); ?></span>
                                </div>
                                <div class="mb-1">
                                    <strong class="text-navy">Included Deliverables:</strong>
                                    <span class="text-secondary"><?php echo aits_esc($service['deliverables']); ?></span>
                                </div>
                                <div>
                                    <strong class="text-navy">Suitable Students:</strong>
                                    <span class="text-secondary"><?php echo aits_esc($service['suitable']); ?></span>
                                </div>
                            </div>

                            <?php if (!empty($service['streams'])): ?>
                                <div class="mb-3">
                                    <div class="extra-small fw-bold text-navy text-uppercase mb-1">Supported Academic Streams</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($service['streams'] as $streamTag): ?>
                                            <span class="aits-tech-pill"><?php echo aits_esc($streamTag); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Included Sections / Features Checklist -->
                            <div class="mb-4 flex-grow-1">
                                <div class="extra-small fw-bold text-navy text-uppercase mb-2">What Is Included</div>
                                <ul class="list-unstyled row g-1 aits-mini-list mb-0">
                                    <?php foreach ($service['items'] as $item): ?>
                                        <li class="col-sm-6 d-flex align-items-start gap-1">
                                            <i class="bi bi-check2-circle text-royal flex-shrink-0" aria-hidden="true"></i>
                                            <span><?php echo aits_esc($item); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <div class="mt-auto">
                                <a href="#enquiry-form"
                                   class="btn btn-aits-primary w-100 rounded-pill py-2 fw-semibold js-academic-enquiry-trigger"
                                   data-service-name="<?php echo aits_esc($service['enquiry_opt']); ?>">
                                    Request Enquiry <i class="bi bi-arrow-right-short ms-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 3. ACADEMIC STREAMS -->
    <section id="streams" class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Streams Supported</span>
                    <h2 class="aits-section-title mt-2 mb-3">Academic Documentation for Every Stream</h2>
                    <p class="aits-section-lead mb-0">
                        Structured formatting and documentation support adapted to the conventions of your academic discipline.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($academicData['streams'] as $stream): ?>
                    <div class="col-sm-6 col-lg-4">
                        <article class="aits-card h-100">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="aits-icon-box flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.2rem;">
                                    <i class="bi <?php echo aits_esc($stream['icon']); ?>" aria-hidden="true"></i>
                                </div>
                                <h3 class="h6 fw-bold text-navy mb-0"><?php echo aits_esc($stream['title']); ?></h3>
                            </div>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($stream['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 4. HOW OUR SERVICE WORKS (4-Step Timeline) -->
    <section id="how-service-works" class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Workflow</span>
                    <h2 class="aits-section-title mt-2 mb-3">How Our Service Works</h2>
                    <p class="aits-section-lead mb-0">
                        A clear four-step process from submitting your documentation requirements to receiving formatted deliverables.
                    </p>
                </div>
            </div>

            <div class="aits-timeline position-relative">
                <div class="row g-4 position-relative z-1">
                    <?php foreach ($academicData['process'] as $step): ?>
                        <div class="col-lg-3 col-md-6">
                            <article class="aits-timeline-step h-100">
                                <div class="aits-step-marker">
                                    <span class="aits-step-num"><?php echo aits_esc($step['step']); ?></span>
                                </div>
                                <div class="aits-timeline-card">
                                    <div class="aits-step-icon mb-2">
                                        <i class="bi <?php echo aits_esc($step['icon']); ?>" aria-hidden="true"></i>
                                    </div>
                                    <h3 class="h6 fw-bold text-navy mb-2">
                                        <?php echo aits_esc($step['step'] . ' – ' . $step['title']); ?>
                                    </h3>
                                    <p class="text-secondary small mb-0"><?php echo aits_esc($step['desc']); ?></p>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. WHY CHOOSE AITS -->
    <section id="why-academic-aits" class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Why Choose AITS</span>
                    <h2 class="aits-section-title mt-2 mb-3">Quality Formatting &amp; Dependable Support</h2>
                    <p class="aits-section-lead mb-0">
                        Dedicated attention to layout consistency, institutional guidelines, and clear communication.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($academicData['why_choose'] as $feature): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="aits-why-card h-100">
                            <div class="aits-why-icon mb-3">
                                <i class="bi <?php echo aits_esc($feature['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <h3 class="h5 fw-bold text-navy mb-2"><?php echo aits_esc($feature['title']); ?></h3>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($feature['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 6. ACADEMIC INTEGRITY DISCLAIMER -->
    <section id="academic-integrity" class="aits-section py-4 bg-white">
        <div class="container">
            <div class="aits-integrity-box p-4 p-md-5 rounded-4">
                <div class="row align-items-center gy-3">
                    <div class="col-md-auto text-center text-md-start">
                        <div class="aits-icon-box mx-auto mx-md-0" style="width: 60px; height: 60px; font-size: 1.6rem;">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                        </div>
                    </div>
                    <div class="col">
                        <h2 class="h5 fw-bold text-navy mb-2">Academic Integrity Policy</h2>
                        <p class="text-secondary small mb-0">
                            AITS provides academic documentation, formatting, proofreading, presentation design and learning support. Students are responsible for their own academic research, analysis and submissions. All work must comply with their institution's academic integrity guidelines. We do not provide fabricated research data, fake certificates or plagiarism-based academic submissions.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 7. ENQUIRY FORM -->
    <section id="enquiry-form" class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Quick Enquiry</span>
                    <h2 class="aits-section-title mt-2 mb-3">Request Academic &amp; Documentation Support</h2>
                    <p class="aits-section-lead mb-0">
                        Enter your basic contact details and service needed—we'll follow up with you promptly.
                    </p>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-8 col-xl-7">
                    <div class="aits-card p-4 p-md-5">
                        <form id="academicEnquiryForm"
                              class="needs-validation"
                              novalidate
                              data-contact-email="<?php echo aits_esc($aitsConfig['contact']['email']); ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="acadStudentName" class="form-label fw-semibold text-navy small">
                                        Your Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control aits-input"
                                           id="acadStudentName"
                                           name="student_name"
                                           placeholder="Enter your name"
                                           minlength="2"
                                           maxlength="120"
                                           required>
                                    <div class="invalid-feedback">Please enter your name (at least 2 characters).</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="acadMobile" class="form-label fw-semibold text-navy small">
                                        Mobile Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="tel"
                                           class="form-control aits-input"
                                           id="acadMobile"
                                           name="mobile"
                                           placeholder="e.g. +91 98765 43210"
                                           pattern="^[+]?[0-9\s\-]{10,16}$"
                                           required>
                                    <div class="invalid-feedback">Please enter a valid 10-to-15 digit mobile number.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="acadEmail" class="form-label fw-semibold text-navy small">
                                        Email Address <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           class="form-control aits-input"
                                           id="acadEmail"
                                           name="email"
                                           placeholder="student@example.com"
                                           required>
                                    <div class="invalid-feedback">Please enter a valid email address.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="acadRequiredService" class="form-label fw-semibold text-navy small">
                                        Required Service <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select aits-input" id="acadRequiredService" name="required_service" required>
                                        <option value="">Select Required Service</option>
                                        <?php foreach ($academicData['enquiry_services'] as $srvOpt): ?>
                                            <option value="<?php echo aits_esc($srvOpt); ?>"><?php echo aits_esc($srvOpt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select the required service.</div>
                                </div>

                                <div class="col-12">
                                    <label for="acadRequirements" class="form-label fw-semibold text-navy small">
                                        Brief Note <span class="text-muted fw-normal">(Optional)</span>
                                    </label>
                                    <textarea class="form-control aits-input"
                                              id="acadRequirements"
                                              name="additional_requirements"
                                              rows="3"
                                              placeholder="Optional: mention your course, topic, or expected deadline..."
                                              maxlength="1000"></textarea>
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="acadAcceptPrivacy" name="accept_privacy" value="1" required>
                                        <label class="form-check-label extra-small text-secondary" for="acadAcceptPrivacy">
                                            I accept the <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Privacy Policy</a>,
                                            <a href="terms-and-conditions.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Terms &amp; Conditions</a>, and
                                            <a href="disclaimer.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Academic Integrity Disclaimer</a>. <span class="text-danger">*</span>
                                        </label>
                                        <div class="invalid-feedback">Please confirm the privacy and academic integrity terms to proceed.</div>
                                    </div>
                                </div>

                                <div class="col-12 mt-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <button type="submit" class="btn btn-aits-primary btn-lg px-5 py-3 rounded-pill fw-semibold">
                                        Submit Enquiry <i class="bi bi-check2-circle ms-2" aria-hidden="true"></i>
                                    </button>
                                    <span class="extra-small text-muted">
                                        Direct Contact:
                                        <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal fw-semibold text-decoration-none">
                                            <?php echo aits_esc($aitsConfig['contact']['email']); ?>
                                        </a>
                                        &bull; <?php echo aits_esc($aitsConfig['contact']['phone']); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Honest Frontend-Only Status Container (no fake submission) -->
                            <div id="academicEnquiryStatus" class="mt-4 d-none" role="status" aria-live="polite"></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
