<?php
$currentPage     = 'programs';
$pageTitle       = 'Our Programs | AITS – Atharva IT Services';
$pageDescription = 'Compare Free and Paid Internship opportunities, structured training tracks, and eligible AITS completion certificates.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/programs.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Our Programs</li>
                </ol>
            </nav>
            <div class="row align-items-center gy-3">
                <div class="col-lg-9">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Choose Your Learning Opportunity</h1>
                    <p class="lead text-white-75 mb-0">
                        Explore our Free Internship, Paid Structured Internship, and Skill Development tracks designed around transparent terms and practical growth.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Free vs Paid Program Comparison -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Program Tracks</span>
                    <h2 class="aits-section-title mt-2 mb-3">Flexible Learning Formats</h2>
                    <p class="aits-section-lead mb-0">
                        Select the track that fits your current readiness, schedule, and support needs.
                    </p>
                </div>
            </div>

            <div class="row g-4 justify-content-center align-items-stretch">
                <!-- Free Internship -->
                <div class="col-lg-5 col-md-6">
                    <article class="aits-opportunity-card aits-opportunity-free h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="aits-opp-tag aits-opp-tag-free">Free Track</span>
                            <div class="aits-opp-icon text-royal"><i class="bi bi-award" aria-hidden="true"></i></div>
                        </div>
                        <h3 class="h4 fw-bold text-navy mb-2">FREE INTERNSHIP</h3>
                        <p class="text-secondary small mb-4">
                            Practical, task-oriented experience for learners ready to build projects independently.
                        </p>
                        <ul class="aits-feature-list list-unstyled mb-4 flex-grow-1">
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Practical learning opportunities.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Project-based tasks.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Skill development.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Eligibility and selection as per program terms.</span></li>
                        </ul>
                        <a href="contact.php?subject=Free+Internship+Application+Inquiry"
                           class="btn btn-aits-outline w-100 py-3 rounded-pill fw-semibold">
                            Apply Now <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>

                <!-- Paid Internship -->
                <div class="col-lg-5 col-md-6">
                    <article class="aits-opportunity-card aits-opportunity-paid h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="aits-opp-tag aits-opp-tag-paid">Guided Track</span>
                            <div class="aits-opp-icon text-white"><i class="bi bi-rocket-takeoff-fill" aria-hidden="true"></i></div>
                        </div>
                        <h3 class="h4 fw-bold text-white mb-2">PAID INTERNSHIP</h3>
                        <p class="text-white-75 small mb-4">
                            Structured training sessions combined with guided project work and technical learning support.
                        </p>
                        <ul class="aits-feature-list aits-feature-list-light list-unstyled mb-4 flex-grow-1">
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Structured training programs.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Guided project activities.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Technical learning support.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Clearly displayed program fees and terms.</span></li>
                        </ul>
                        <a href="contact.php?subject=Paid+Internship+Program+Inquiry"
                           class="btn btn-light text-navy w-100 py-3 rounded-pill fw-bold">
                            Apply Now <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- Program Pillars -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <article class="aits-card h-100">
                        <div class="aits-icon-box mb-3"><i class="bi bi-laptop" aria-hidden="true"></i></div>
                        <h3 class="h5 fw-bold text-navy mb-2">Internship Programs</h3>
                        <p class="text-secondary small mb-3">
                            12 practical technology and digital domains tailored to different academic streams and skill levels.
                        </p>
                        <a href="internships.php" class="fw-semibold text-royal text-decoration-none small">
                            Browse 12 Internships <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>

                <div class="col-md-4">
                    <article class="aits-card h-100">
                        <div class="aits-icon-box mb-3"><i class="bi bi-code-slash" aria-hidden="true"></i></div>
                        <h3 class="h5 fw-bold text-navy mb-2">Technical Skill Training</h3>
                        <p class="text-secondary small mb-3">
                            Structured training across programming languages, web technologies, databases, and office applications.
                        </p>
                        <a href="training.php" class="fw-semibold text-royal text-decoration-none small">
                            Explore Training <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>

                <div class="col-md-4">
                    <article class="aits-card h-100">
                        <div class="aits-icon-box mb-3"><i class="bi bi-kanban-fill" aria-hidden="true"></i></div>
                        <h3 class="h5 fw-bold text-navy mb-2">Project-Based Learning</h3>
                        <p class="text-secondary small mb-3">
                            Hands-on mini-projects and structured assignments that help learners apply concepts in practice.
                        </p>
                        <a href="contact.php?subject=Project+Mentorship+Inquiry" class="fw-semibold text-royal text-decoration-none small">
                            Ask About Projects <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- Certificate Section -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6">
                    <span class="aits-section-eyebrow">Completion Recognition</span>
                    <h2 class="aits-section-title mt-2 mb-3">Your Learning. Your Achievement.</h2>
                    <p class="aits-section-lead mb-4">
                        <?php echo aits_esc($aitsConfig['content']['certificate_desc']); ?>
                    </p>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-patch-check-fill text-royal fs-5 mt-1" aria-hidden="true"></i>
                                <div>
                                    <h3 class="h6 fw-bold text-navy mb-1">Program-Specific Recognition</h3>
                                    <p class="small text-secondary mb-0">Issued for eligible internship, training, and project tracks.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-clipboard-check-fill text-royal fs-5 mt-1" aria-hidden="true"></i>
                                <div>
                                    <h3 class="h6 fw-bold text-navy mb-1">Completion Criteria</h3>
                                    <p class="small text-secondary mb-0">Awarded upon meeting attendance, task, and project requirements.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="internships.php" class="btn btn-aits-primary btn-lg px-4 py-3 rounded-pill fw-semibold">
                        Explore Programs <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="col-lg-6">
                    <div class="aits-certificate-frame">
                        <div class="aits-certificate-inner">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?php echo aits_esc($aitsConfig['brand']['logo_path']); ?>"
                                         alt="AITS Seal"
                                         width="44"
                                         height="44"
                                         loading="lazy">
                                    <div>
                                        <div class="fw-bold text-navy small">AITS – ATHARVA IT SERVICES</div>
                                        <div class="text-muted extra-small"><?php echo aits_esc($aitsConfig['brand']['tagline']); ?></div>
                                    </div>
                                </div>
                                <span class="badge rounded-pill text-bg-light border text-royal fw-semibold">Sample Layout</span>
                            </div>

                            <div class="text-center py-3">
                                <div class="text-uppercase text-royal fw-bold extra-small tracking-widest mb-1">
                                    Certificate of Program Completion
                                </div>
                                <div class="text-muted small mb-2">This certificate is proudly presented to</div>
                                <div class="aits-cert-recipient mb-2">Participant Name</div>
                                <p class="small text-secondary mx-auto mb-3" style="max-width: 420px;">
                                    For successfully fulfilling the practical tasks and project requirements of an eligible AITS – Atharva IT Services internship or technical training program.
                                </p>
                            </div>

                            <div class="d-flex align-items-end justify-content-between pt-3 border-top">
                                <div>
                                    <div class="aits-cert-line"></div>
                                    <div class="extra-small fw-semibold text-navy mt-1">Program Coordinator</div>
                                    <div class="extra-small text-muted">AITS – Atharva IT Services</div>
                                </div>
                                <div class="aits-cert-seal" aria-hidden="true">
                                    <i class="bi bi-award-fill"></i>
                                </div>
                                <div class="text-end">
                                    <div class="aits-cert-line ms-auto"></div>
                                    <div class="extra-small fw-semibold text-navy mt-1">Completion Date</div>
                                    <div class="extra-small text-muted"><?php echo aits_esc($aitsConfig['contact']['website']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="aits-cta-section text-white text-center">
        <div class="container position-relative z-1 py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="display-6 fw-bold mb-3">Ready to Start Your IT Journey?</h2>
                    <p class="lead text-white-75 mb-4">
                        Take your first step towards practical learning and technical skill development with AITS.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="contact.php?subject=Internship+Application+Inquiry" class="btn btn-light text-navy btn-lg px-4 py-3 rounded-pill fw-bold">
                            Apply Now <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="internships.php" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill fw-semibold">
                            View Internships
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
