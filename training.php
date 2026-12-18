<?php
$currentPage     = 'training';
$pageTitle       = 'Technical Training | AITS – Atharva IT Services';
$pageDescription = 'Develop practical IT skills with AITS technical training modules across programming, web technologies, databases, computer applications, and project development.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/training.php';

require_once __DIR__ . '/includes/header.php';

$trainingMethodology = [
    ['step' => '01', 'title' => 'Concept Foundations',   'icon' => 'bi-book',            'desc' => 'Clear walkthroughs of syntax, architecture, and core technical principles without unnecessary jargon.'],
    ['step' => '02', 'title' => 'Hands-On Coding Labs',  'icon' => 'bi-code-square',     'desc' => 'Guided practical exercises to practice implementing concepts directly on real tools.'],
    ['step' => '03', 'title' => 'Debugging & Support',   'icon' => 'bi-wrench-adjustable', 'desc' => 'Learn systematic troubleshooting, clean formatting, and best practices during technical tasks.'],
    ['step' => '04', 'title' => 'Project Implementation','icon' => 'bi-rocket',          'desc' => 'Apply acquired skills in structured mini-projects to build measurable confidence.'],
];

$learnerProfiles = [
    ['title' => 'College & Diploma Students', 'icon' => 'bi-mortarboard-fill', 'desc' => 'Undergraduate and diploma learners looking to complement academic theory with practical implementation.'],
    ['title' => 'Beginners in Technology',    'icon' => 'bi-stars',            'desc' => 'First-time learners building strong computing, logic, and programming habits step by step.'],
    ['title' => 'Aspiring Web & App Builders','icon' => 'bi-window-stack',     'desc' => 'Students eager to understand frontend interfaces, backend PHP/Python logic, and MySQL workflows.'],
    ['title' => 'Skill Upgraders',            'icon' => 'bi-arrow-up-circle',  'desc' => 'Learners seeking structured revision, guided project practice, and hands-on portfolio deliverables.'],
];
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Training</li>
                </ol>
            </nav>
            <div class="row align-items-center gy-3">
                <div class="col-lg-9">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Develop Skills That Matter</h1>
                    <p class="lead text-white-75 mb-0">
                        Structured technical training designed to strengthen coding fundamentals, web engineering, database management, and project execution.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Core Training Modules -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Skill Tracks</span>
                    <h2 class="aits-section-title mt-2 mb-3">Technical Training Categories</h2>
                    <p class="aits-section-lead mb-0">
                        Each category focuses on practical competencies and real implementation exercises.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($aitsConfig['training_skills'] as $skill): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="aits-card h-100 d-flex flex-column">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="aits-icon-box flex-shrink-0">
                                    <i class="bi <?php echo aits_esc($skill['icon']); ?>" aria-hidden="true"></i>
                                </div>
                                <h3 class="h5 fw-bold text-navy mb-0"><?php echo aits_esc($skill['title']); ?></h3>
                            </div>
                            <p class="text-secondary small mb-3"><?php echo aits_esc($skill['desc']); ?></p>

                            <div class="mt-auto pt-3 border-top">
                                <div class="extra-small fw-bold text-navy text-uppercase mb-2">Key Topics Covered</div>
                                <ul class="list-unstyled aits-mini-list mb-3">
                                    <?php foreach ($skill['modules'] as $mod): ?>
                                        <li>
                                            <i class="bi bi-check2-circle text-royal" aria-hidden="true"></i>
                                            <span><?php echo aits_esc($mod); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <a href="contact.php?subject=<?php echo urlencode('Training Inquiry: ' . $skill['title']); ?>"
                                   class="btn btn-aits-card w-100 rounded-pill fw-semibold">
                                    Inquire About Training <i class="bi bi-arrow-right-short ms-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Training Methodology -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Training Methodology</span>
                    <h2 class="aits-section-title mt-2 mb-3">How Our Technical Training Works</h2>
                    <p class="aits-section-lead mb-0">
                        Practical learning structured around clear progression and active implementation.
                    </p>
                </div>
            </div>

            <div class="aits-timeline position-relative">
                <div class="row g-4 position-relative z-1">
                    <?php foreach ($trainingMethodology as $item): ?>
                        <div class="col-lg-3 col-md-6">
                            <article class="aits-timeline-step h-100">
                                <div class="aits-step-marker">
                                    <span class="aits-step-num"><?php echo aits_esc($item['step']); ?></span>
                                </div>
                                <div class="aits-timeline-card">
                                    <div class="aits-step-icon mb-2">
                                        <i class="bi <?php echo aits_esc($item['icon']); ?>" aria-hidden="true"></i>
                                    </div>
                                    <h3 class="h6 fw-bold text-navy mb-2"><?php echo aits_esc($item['title']); ?></h3>
                                    <p class="text-secondary small mb-0"><?php echo aits_esc($item['desc']); ?></p>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Who Can Join -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Who It Is For</span>
                    <h2 class="aits-section-title mt-2 mb-3">Built for Learners at Every Starting Point</h2>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($learnerProfiles as $profile): ?>
                    <div class="col-md-6 col-lg-3">
                        <article class="aits-card h-100 text-center">
                            <div class="aits-icon-box mx-auto mb-3">
                                <i class="bi <?php echo aits_esc($profile['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <h3 class="h6 fw-bold text-navy mb-2"><?php echo aits_esc($profile['title']); ?></h3>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($profile['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="aits-cta-section text-white text-center">
        <div class="container position-relative z-1 py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="display-6 fw-bold mb-3">Start Building Practical Technical Skills</h2>
                    <p class="lead text-white-75 mb-4">
                        Combine our technical training tracks with structured internship projects at AITS – Atharva IT Services.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="programs.php" class="btn btn-light text-navy btn-lg px-4 py-3 rounded-pill fw-bold">
                            Discover Our Programs <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="contact.php?subject=Technical+Training+Inquiry" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
