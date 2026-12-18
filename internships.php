<?php
$currentPage     = 'internships';
$pageTitle       = 'Internships | AITS – Atharva IT Services';
$pageDescription = 'Explore 12 practical IT internship opportunities at AITS – Atharva IT Services including Web, Python, Java, PHP & MySQL, AI, Data Analytics, and Software Testing.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/internships.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Internships</li>
                </ol>
            </nav>
            <div class="row align-items-center gy-3">
                <div class="col-lg-9">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Explore Internship Opportunities</h1>
                    <p class="lead text-white-75 mb-0">
                        Gain practical exposure, improve your technical skills and work on structured learning activities through AITS internship opportunities.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- A & B. INTERNSHIP CATEGORIES (12 Detailed Cards) -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row align-items-end mb-4 gy-3">
                <div class="col-lg-7">
                    <span class="aits-section-eyebrow">12 Internship Tracks</span>
                    <h2 class="aits-section-title mt-2 mb-2">Internship Categories</h2>
                    <p class="aits-section-lead mb-0">
                        Review skills, technologies, eligibility background, and track details for each domain.
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="btn-group aits-filter-group" role="group" aria-label="Filter internship tracks by type">
                        <button type="button" class="btn btn-sm btn-aits-filter active" data-filter="all">All Tracks</button>
                        <button type="button" class="btn btn-sm btn-aits-filter" data-filter="free">Free Available</button>
                        <button type="button" class="btn btn-sm btn-aits-filter" data-filter="paid">Paid Available</button>
                    </div>
                </div>
            </div>

            <div class="row g-4" id="internshipGrid">
                <?php foreach ($aitsConfig['internships'] as $program): ?>
                    <?php
                    $typeLabel = trim((string)($program['type'] ?? ''));
                    $modeLabel = trim((string)($program['mode'] ?? ''));
                    $durationLabel = trim((string)($program['duration'] ?? ''));

                    $filterTokens = ['all'];
                    if (stripos($typeLabel, 'free') !== false) {
                        $filterTokens[] = 'free';
                    }
                    if (stripos($typeLabel, 'paid') !== false) {
                        $filterTokens[] = 'paid';
                    }
                    ?>
                    <div class="col-md-6 col-xl-4 js-internship-item"
                         id="<?php echo aits_esc($program['id']); ?>"
                         data-filter-tags="<?php echo aits_esc(implode(' ', $filterTokens)); ?>">
                        <article class="aits-card aits-internship-detail-card h-100 d-flex flex-column">
                            <!-- Card Header: Icon + Optional Configured Type -->
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                <div class="aits-icon-box">
                                    <i class="bi <?php echo aits_esc($program['icon']); ?>" aria-hidden="true"></i>
                                </div>
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    <?php if ($typeLabel !== ''): ?>
                                        <span class="aits-type-badge <?php echo aits_esc(aits_type_badge_class($typeLabel)); ?>">
                                            <?php echo aits_esc($typeLabel); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Title & Detailed Description -->
                            <h3 class="h5 fw-bold text-navy mb-2">
                                <?php echo aits_esc($program['title']); ?>
                            </h3>
                            <p class="text-secondary small mb-3">
                                <?php echo aits_esc($program['detailed_desc']); ?>
                            </p>

                            <!-- Mode & Duration (where configured) -->
                            <?php if ($modeLabel !== '' || $durationLabel !== ''): ?>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php if ($modeLabel !== ''): ?>
                                        <span class="aits-meta-chip">
                                            <i class="bi bi-laptop me-1" aria-hidden="true"></i><?php echo aits_esc($modeLabel); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($durationLabel !== ''): ?>
                                        <span class="aits-meta-chip">
                                            <i class="bi bi-clock me-1" aria-hidden="true"></i><?php echo aits_esc($durationLabel); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Skills You Will Learn -->
                            <div class="mb-3">
                                <div class="extra-small fw-bold text-navy text-uppercase mb-1">Skills You Will Learn</div>
                                <ul class="list-unstyled aits-mini-list mb-0">
                                    <?php foreach ($program['skills'] as $skill): ?>
                                        <li>
                                            <i class="bi bi-check2 text-royal" aria-hidden="true"></i>
                                            <span><?php echo aits_esc($skill); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <!-- Technologies Used -->
                            <div class="mb-3">
                                <div class="extra-small fw-bold text-navy text-uppercase mb-1">Technologies Used</div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($program['technologies'] as $tech): ?>
                                        <span class="aits-tech-pill"><?php echo aits_esc($tech); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Suitable Educational Background -->
                            <div class="p-2 px-3 rounded-3 aits-bg-soft border small text-secondary mb-4 flex-grow-1">
                                <span class="fw-semibold text-navy d-block extra-small text-uppercase mb-1">Suitable Background</span>
                                <?php echo aits_esc($program['background']); ?>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex gap-2 mt-auto">
                                <button type="button"
                                        class="btn btn-aits-card flex-grow-1 rounded-pill fw-semibold js-learn-more"
                                        data-bs-toggle="modal"
                                        data-bs-target="#programDetailModal"
                                        <?php echo aits_program_modal_attrs($program); ?>>
                                    Learn More
                                </button>
                                <a href="contact.php?subject=<?php echo urlencode('Internship Application: ' . $program['title']); ?>"
                                   class="btn btn-aits-primary rounded-pill px-3 fw-semibold">
                                    Apply Now
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- C & D. FREE INTERNSHIP SECTION & PAID INTERNSHIP SECTION -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Track Formats</span>
                    <h2 class="aits-section-title mt-2 mb-3">Free &amp; Paid Internship Options</h2>
                    <p class="aits-section-lead mb-0">
                        Transparent program formats tailored to your learning needs, eligibility, and guidance preferences.
                    </p>
                </div>
            </div>

            <div class="row g-4 justify-content-center align-items-stretch">
                <!-- C. Free Internship Section -->
                <div class="col-lg-6">
                    <article class="aits-opportunity-card aits-opportunity-free h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="aits-opp-tag aits-opp-tag-free">Free Internship</span>
                            <div class="aits-opp-icon text-royal"><i class="bi bi-award" aria-hidden="true"></i></div>
                        </div>
                        <h3 class="h4 fw-bold text-navy mb-2">Free Internship Track</h3>
                        <p class="text-secondary small mb-4">
                            Designed to promote accessible practical exposure and foundational project practice for eligible learners.
                        </p>

                        <h4 class="h6 fw-bold text-navy mb-2">Eligibility, Objectives &amp; Program Terms</h4>
                        <ul class="aits-feature-list list-unstyled mb-4 flex-grow-1">
                            <li>
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Eligibility:</strong> Open to students meeting basic track prerequisites, subject to selection and seat availability.</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Learning Objectives:</strong> Complete practical tasks, self-paced exercises, and project milestones to build real experience.</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Program Terms:</strong> No tuition fee; completion recognition is granted strictly upon meeting attendance, task submission, and evaluation criteria.</span>
                            </li>
                        </ul>

                        <a href="contact.php?subject=Free+Internship+Application+Inquiry"
                           class="btn btn-aits-outline w-100 py-3 rounded-pill fw-semibold">
                            Apply for Free Internship <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>

                <!-- D. Paid Internship Section -->
                <div class="col-lg-6">
                    <article class="aits-opportunity-card aits-opportunity-paid h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="aits-opp-tag aits-opp-tag-paid">Paid Internship</span>
                            <div class="aits-opp-icon text-white"><i class="bi bi-rocket-takeoff-fill" aria-hidden="true"></i></div>
                        </div>
                        <h3 class="h4 fw-bold text-white mb-2">Paid Structured Internship Track</h3>
                        <p class="text-white-75 small mb-4">
                            Ideal for students seeking guided technical training alongside hands-on project execution and dedicated support.
                        </p>

                        <h4 class="h6 fw-bold text-white mb-2">Training Benefits, Fees &amp; Terms Transparency</h4>
                        <ul class="aits-feature-list aits-feature-list-light list-unstyled mb-4 flex-grow-1">
                            <li>
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Training Benefits:</strong> Structured module sessions, guided debugging, technical learning support, and project reviews.</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Transparent Fees:</strong> Applicable program fees depend on the chosen track and duration and are clearly shared in writing prior to enrollment.</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span><strong>Program Terms:</strong> Certificates are earned through successful completion of required assignments and projects—never purchased without participation.</span>
                            </li>
                        </ul>

                        <a href="contact.php?subject=Paid+Internship+Program+Inquiry"
                           class="btn btn-light text-navy w-100 py-3 rounded-pill fw-bold">
                            Inquire About Paid Track <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- E. INTERNSHIP LEARNING PROCESS (7 Steps) -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Learning Process</span>
                    <h2 class="aits-section-title mt-2 mb-3">Internship Learning Process</h2>
                    <p class="aits-section-lead mb-0">
                        A structured seven-stage progression from your initial inquiry to program completion.
                    </p>
                </div>
            </div>

            <div class="row g-3 justify-content-center">
                <?php foreach ($aitsConfig['internship_process'] as $stage): ?>
                    <div class="col-sm-6 col-lg-3">
                        <article class="aits-card h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="aits-obj-num"><?php echo aits_esc($stage['num']); ?></span>
                                <i class="bi <?php echo aits_esc($stage['icon']); ?> text-royal fs-4" aria-hidden="true"></i>
                            </div>
                            <h3 class="h6 fw-bold text-navy mb-2"><?php echo aits_esc($stage['title']); ?></h3>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($stage['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- F. FREQUENTLY ASKED QUESTIONS -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="text-center mb-5">
                        <span class="aits-section-eyebrow">FAQs</span>
                        <h2 class="aits-section-title mt-2 mb-3">Frequently Asked Questions</h2>
                        <p class="aits-section-lead mb-0">
                            Answers to common questions about AITS internship eligibility, tracks, modes, and certificates.
                        </p>
                    </div>

                    <div class="accordion aits-accordion" id="internshipFaqAccordion">
                        <?php foreach ($aitsConfig['internship_faqs'] as $idx => $faq): ?>
                            <?php
                            $collapseId = 'faqCollapse' . $idx;
                            $headingId = 'faqHeading' . $idx;
                            $isFirst = ($idx === 0);
                            ?>
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="<?php echo aits_esc($headingId); ?>">
                                    <button class="accordion-button <?php echo $isFirst ? '' : 'collapsed'; ?>"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?php echo aits_esc($collapseId); ?>"
                                            aria-expanded="<?php echo $isFirst ? 'true' : 'false'; ?>"
                                            aria-controls="<?php echo aits_esc($collapseId); ?>">
                                        <?php echo aits_esc($faq['q']); ?>
                                    </button>
                                </h3>
                                <div id="<?php echo aits_esc($collapseId); ?>"
                                     class="accordion-collapse collapse <?php echo $isFirst ? 'show' : ''; ?>"
                                     aria-labelledby="<?php echo aits_esc($headingId); ?>"
                                     data-bs-parent="#internshipFaqAccordion">
                                    <div class="accordion-body text-secondary">
                                        <?php echo aits_esc($faq['a']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- G. FINAL APPLY NOW SECTION -->
    <section class="aits-cta-section text-white text-center">
        <div class="container position-relative z-1 py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="display-6 fw-bold mb-3">Ready to Apply for an Internship?</h2>
                    <p class="lead text-white-75 mb-4">
                        Select your preferred technology domain and get in touch with AITS – Atharva IT Services to begin your practical learning journey.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="contact.php?subject=Internship+Application+Inquiry" class="btn btn-light text-navy btn-lg px-5 py-3 rounded-pill fw-bold">
                            Apply Now <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="programs.php" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Compare Our Programs
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
