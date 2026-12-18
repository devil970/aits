<?php
$currentPage     = 'home';
$pageTitle       = 'AITS – Atharva IT Services | Practical IT Internships & Technical Training';
$pageDescription = 'Build your future with practical IT experience. Explore internship programs, technical training, and project-based learning at AITS – Atharva IT Services.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/';

require_once __DIR__ . '/includes/header.php';

$featuredInternships = array_filter($aitsConfig['internships'], static fn($item) => !empty($item['featured']));
?>

<main id="mainContent">

    <!-- A. HERO SECTION -->
    <section class="aits-hero position-relative overflow-hidden">
        <div class="aits-hero-bg-grid" aria-hidden="true"></div>
        <div class="container position-relative z-1 py-5">
            <div class="row align-items-center gy-5 py-lg-4">
                <div class="col-lg-6">
                    <div class="aits-pill-badge mb-3">
                        <span class="aits-pill-dot" aria-hidden="true"></span>
                        <span><?php echo aits_esc($aitsConfig['brand']['tagline']); ?></span>
                    </div>

                    <h1 class="aits-hero-title mb-3">
                        <?php echo aits_esc($aitsConfig['content']['hero_heading_prefix']); ?>
                        <span class="text-gradient-blue"><?php echo aits_esc($aitsConfig['content']['hero_heading_highlight']); ?></span>
                    </h1>

                    <p class="aits-hero-subtitle mb-4">
                        <?php echo aits_esc($aitsConfig['content']['hero_subtitle']); ?>
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="internships.php" class="btn btn-aits-primary btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Explore Internships <i class="bi bi-grid-fill ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="programs.php" class="btn btn-aits-outline btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Discover Our Programs <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="aits-hero-highlights d-flex flex-wrap gap-3 pt-2" aria-label="Key Highlights">
                        <div class="aits-highlight-chip">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Practical Learning</span>
                        </div>
                        <div class="aits-highlight-chip">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Skill Development</span>
                        </div>
                        <div class="aits-highlight-chip">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <span>Project-Based Experience</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="aits-hero-visual-wrap">
                        <div class="aits-hero-image-card">
                            <picture>
                                <source srcset="assets/images/hero-workspace.webp" type="image/webp">
                                <img src="assets/images/hero-workspace.jpg"
                                     alt="IT students collaborating on coding, web development, and software projects in a modern AITS technology workspace"
                                     class="img-fluid w-100 aits-hero-img"
                                     width="1200"
                                     height="900">
                            </picture>
                        </div>

                        <div class="aits-float-badge aits-float-top" aria-hidden="true">
                            <div class="aits-float-icon bg-primary-subtle text-primary">
                                <i class="bi bi-code-slash"></i>
                            </div>
                            <div>
                                <div class="fw-bold small text-navy">Coding &amp; Development</div>
                                <div class="text-muted extra-small">Hands-on Technical Tasks</div>
                            </div>
                        </div>

                        <div class="aits-float-badge aits-float-bottom" aria-hidden="true">
                            <div class="aits-float-icon bg-royal text-white">
                                <i class="bi bi-laptop"></i>
                            </div>
                            <div>
                                <div class="fw-bold small text-navy">IT Workspace</div>
                                <div class="text-muted extra-small">Guided Project Practice</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- B. ABOUT AITS INTRODUCTION -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-lg-7">
                    <span class="aits-section-eyebrow">About AITS</span>
                    <h2 class="aits-section-title mt-2 mb-3">Empowering Students Through Practical Technology Learning</h2>
                    <p class="aits-section-lead mb-3">
                        <?php echo aits_esc($aitsConfig['content']['about_intro']); ?>
                    </p>
                    <p class="text-secondary mb-4">
                        Whether you are starting with foundational computing skills or building full-stack web and software modules, our approach prioritizes clarity, steady practice, and technical confidence.
                    </p>
                    <a href="about.php" class="btn btn-aits-outline rounded-pill px-4 py-2 fw-semibold">
                        Learn More About AITS <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="col-lg-5">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="aits-card h-100 p-4">
                                <div class="aits-icon-box mb-3"><i class="bi bi-bullseye" aria-hidden="true"></i></div>
                                <h3 class="h6 fw-bold text-navy mb-1">Our Mission</h3>
                                <p class="small text-secondary mb-0">Accessible practical learning that builds real technical confidence.</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="aits-card h-100 p-4">
                                <div class="aits-icon-box mb-3"><i class="bi bi-eye-fill" aria-hidden="true"></i></div>
                                <h3 class="h6 fw-bold text-navy mb-1">Our Vision</h3>
                                <p class="small text-secondary mb-0">Supporting capable learners through continuous hands-on growth.</p>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="aits-card p-4 d-flex align-items-center gap-3">
                                <div class="aits-icon-box flex-shrink-0"><i class="bi bi-diagram-2-fill" aria-hidden="true"></i></div>
                                <div>
                                    <h3 class="h6 fw-bold text-navy mb-1">Guided Project Approach</h3>
                                    <p class="small text-secondary mb-0">Concept clarity, structured assignments, project work, and fair assessment.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- C. FEATURED INTERNSHIPS -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Featured Internships</span>
                    <h2 class="aits-section-title mt-2 mb-3">Explore Popular Internship Tracks</h2>
                    <p class="aits-section-lead mb-0">
                        Start building practical competence in high-demand software and web development domains.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($featuredInternships as $program): ?>
                    <?php $typeLabel = trim((string)($program['type'] ?? '')); ?>
                    <div class="col-sm-6 col-lg-4">
                        <article class="aits-card h-100 d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                <div class="aits-icon-box">
                                    <i class="bi <?php echo aits_esc($program['icon']); ?>" aria-hidden="true"></i>
                                </div>
                                <?php if ($typeLabel !== ''): ?>
                                    <span class="aits-type-badge <?php echo aits_esc(aits_type_badge_class($typeLabel)); ?>">
                                        <?php echo aits_esc($typeLabel); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h3 class="h5 fw-bold text-navy mb-2">
                                <?php echo aits_esc($program['title']); ?>
                            </h3>

                            <p class="text-secondary small flex-grow-1 mb-4">
                                <?php echo aits_esc($program['short_desc']); ?>
                            </p>

                            <div class="d-flex gap-2">
                                <button type="button"
                                        class="btn btn-aits-card flex-grow-1 rounded-pill fw-semibold js-learn-more"
                                        data-bs-toggle="modal"
                                        data-bs-target="#programDetailModal"
                                        <?php echo aits_program_modal_attrs($program); ?>>
                                    Learn More
                                </button>
                                <a href="contact.php?subject=<?php echo urlencode('Internship Application: ' . $program['title']); ?>"
                                   class="btn btn-aits-primary rounded-pill px-3 fw-semibold">
                                    Apply
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="internships.php" class="btn btn-aits-primary btn-lg px-5 py-3 rounded-pill fw-semibold">
                    View All 12 Internships <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- D. TRAINING HIGHLIGHTS -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row align-items-end mb-5 gy-3">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Training Highlights</span>
                    <h2 class="aits-section-title mt-2 mb-2">Technical Training Categories</h2>
                    <p class="aits-section-lead mb-0">
                        Structured skill development modules across core programming, web design, databases, and project workflows.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="training.php" class="btn btn-aits-outline rounded-pill px-4 fw-semibold">
                        Explore Training Page <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($aitsConfig['training_skills'] as $skill): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="aits-card h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="aits-icon-box flex-shrink-0">
                                    <i class="bi <?php echo aits_esc($skill['icon']); ?>" aria-hidden="true"></i>
                                </div>
                                <h3 class="h5 fw-bold text-navy mb-0"><?php echo aits_esc($skill['title']); ?></h3>
                            </div>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($skill['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- E. WHY CHOOSE AITS? -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Why Choose AITS?</span>
                    <h2 class="aits-section-title mt-2 mb-3">Built for Meaningful Student Skill Growth</h2>
                    <p class="aits-section-lead mb-0">
                        Focused learning tracks designed around practical execution, structured guidance, and transparent outcomes.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($aitsConfig['why_choose'] as $feature): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="aits-why-card bg-white h-100">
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

    <!-- F. HOW IT WORKS -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">How It Works</span>
                    <h2 class="aits-section-title mt-2 mb-3">Your Four-Step Learning Journey</h2>
                    <p class="aits-section-lead mb-0">
                        From selecting your ideal technical track to completing practical projects and earning eligible recognition.
                    </p>
                </div>
            </div>

            <div class="aits-timeline position-relative">
                <div class="row g-4 position-relative z-1">
                    <?php foreach ($aitsConfig['how_it_works'] as $step): ?>
                        <div class="col-lg-3 col-md-6">
                            <article class="aits-timeline-step h-100">
                                <div class="aits-step-marker">
                                    <span class="aits-step-num"><?php echo aits_esc($step['step']); ?></span>
                                </div>
                                <div class="aits-timeline-card">
                                    <div class="aits-step-icon mb-2">
                                        <i class="bi <?php echo aits_esc($step['icon']); ?>" aria-hidden="true"></i>
                                    </div>
                                    <h3 class="h6 fw-bold text-navy mb-2"><?php echo aits_esc($step['title']); ?></h3>
                                    <p class="text-secondary small mb-0"><?php echo aits_esc($step['desc']); ?></p>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- G. CALL TO ACTION -->
    <section class="aits-cta-section text-white text-center">
        <div class="container position-relative z-1 py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h2 class="display-6 fw-bold mb-3"><?php echo aits_esc($aitsConfig['content']['cta_heading']); ?></h2>
                    <p class="lead text-white-75 mb-4">
                        <?php echo aits_esc($aitsConfig['content']['cta_subtitle']); ?>
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="internships.php" class="btn btn-light text-navy btn-lg px-4 py-3 rounded-pill fw-bold">
                            Explore Internships <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="contact.php?subject=Internship+Application+Inquiry" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Apply Now <i class="bi bi-send ms-2" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- H. CONTACT PREVIEW -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="aits-card p-4 p-lg-5">
                <div class="row align-items-center gy-4">
                    <div class="col-lg-7">
                        <span class="aits-section-eyebrow">Contact Preview</span>
                        <h2 class="h3 fw-bold text-navy mt-2 mb-3">Have Questions About Our Internships or Programs?</h2>
                        <p class="text-secondary mb-4">
                            Reach out to AITS – Atharva IT Services for guidance on free or paid internship availability, eligibility criteria, training schedules, and application steps.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="contact.php" class="btn btn-aits-primary rounded-pill px-4 py-2 fw-semibold">
                                Go to Contact Page <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                            <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="btn btn-aits-outline rounded-pill px-4 py-2 fw-semibold">
                                <i class="bi bi-envelope me-2" aria-hidden="true"></i>Email Us
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="p-4 rounded-4 aits-bg-soft border">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <i class="bi bi-building text-royal fs-4" aria-hidden="true"></i>
                                <div>
                                    <div class="extra-small text-muted text-uppercase fw-semibold">Organization</div>
                                    <div class="fw-bold text-navy small"><?php echo aits_esc($aitsConfig['contact']['company']); ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <i class="bi bi-globe text-royal fs-4" aria-hidden="true"></i>
                                <div>
                                    <div class="extra-small text-muted text-uppercase fw-semibold">Website</div>
                                    <div class="fw-semibold text-navy small"><?php echo aits_esc($aitsConfig['contact']['website']); ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <i class="bi bi-envelope-fill text-royal fs-4" aria-hidden="true"></i>
                                <div>
                                    <div class="extra-small text-muted text-uppercase fw-semibold">Email</div>
                                    <div class="fw-semibold text-navy small"><?php echo aits_esc($aitsConfig['contact']['email']); ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <i class="bi bi-clock-fill text-royal fs-4" aria-hidden="true"></i>
                                <div>
                                    <div class="extra-small text-muted text-uppercase fw-semibold">Support Hours</div>
                                    <div class="fw-semibold text-navy small"><?php echo aits_esc($aitsConfig['contact']['hours']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
