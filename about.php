<?php
$currentPage     = 'about';
$pageTitle       = 'About Us | AITS – Atharva IT Services';
$pageDescription = 'Learn about AITS – Atharva IT Services: our mission, vision, objectives, core values, working approach, and IT domains.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/about.php';

require_once __DIR__ . '/includes/header.php';

$objectives = [
    'Promote practical IT learning.',
    'Encourage technical skill development.',
    'Provide structured internship opportunities.',
    'Help students understand real-world project workflows.',
    'Encourage innovation and problem-solving.',
    'Support professional growth.',
];

$coreValues = [
    ['title' => 'Learning',        'icon' => 'bi-book-half',        'desc' => 'Curiosity and continuous improvement sit at the center of every technical task.'],
    ['title' => 'Innovation',      'icon' => 'bi-lightbulb-fill',   'desc' => 'Encouraging thoughtful problem-solving and modern approaches to building solutions.'],
    ['title' => 'Integrity',       'icon' => 'bi-shield-check',     'desc' => 'Honest communication, clear program terms, and transparent expectations with learners.'],
    ['title' => 'Quality',         'icon' => 'bi-gem',              'desc' => 'Focusing on clean structure, readable code, and dependable project execution.'],
    ['title' => 'Professionalism', 'icon' => 'bi-briefcase-fill',   'desc' => 'Cultivating discipline, responsibility, documentation habits, and workplace readiness.'],
    ['title' => 'Growth',          'icon' => 'bi-graph-up-arrow',   'desc' => 'Helping students move steadily from foundational concepts to practical confidence.'],
];

$workingSteps = [
    ['title' => 'Structured Learning',    'icon' => 'bi-journal-code',     'desc' => 'Clear concepts and foundational workflows so students understand the "why" behind every tool.'],
    ['title' => 'Guided Practice',        'icon' => 'bi-laptop',           'desc' => 'Focused hands-on assignments designed to turn theoretical knowledge into working ability.'],
    ['title' => 'Project Activities',     'icon' => 'bi-kanban-fill',      'desc' => 'Realistic mini-projects and module builds that reinforce teamwork, debugging, and delivery.'],
    ['title' => 'Performance Assessment', 'icon' => 'bi-clipboard2-check', 'desc' => 'Review of submitted tasks and project deliverables against transparent completion criteria.'],
];

$techDomains = [
    ['name' => 'Web Development',           'icon' => 'bi-globe2'],
    ['name' => 'Python & Java Programming', 'icon' => 'bi-terminal-fill'],
    ['name' => 'PHP & MySQL Databases',     'icon' => 'bi-hdd-stack-fill'],
    ['name' => 'Frontend & Full Stack',     'icon' => 'bi-layers-fill'],
    ['name' => 'AI & Data Analytics',       'icon' => 'bi-cpu-fill'],
    ['name' => 'Software Testing & QA',     'icon' => 'bi-bug-fill'],
    ['name' => 'Graphic Designing',         'icon' => 'bi-palette-fill'],
    ['name' => 'Digital Marketing & Office IT', 'icon' => 'bi-megaphone-fill'],
];
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">About Us</li>
                </ol>
            </nav>
            <div class="row align-items-center gy-3">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-3">About AITS – Atharva IT Services</h1>
                    <p class="lead text-white-75 mb-0">
                        Dedicated to IT skill development, practical learning, structured internships, technical training, and meaningful project-based experience.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- A. ABOUT AITS & B. WHO WE ARE -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row g-4 align-items-stretch">
                <div class="col-lg-6">
                    <article class="aits-card h-100 p-4 p-md-5">
                        <span class="aits-section-eyebrow">About AITS</span>
                        <h2 class="h3 fw-bold text-navy mt-2 mb-3">Focused on Practical IT Learning</h2>
                        <p class="text-secondary">
                            <strong>AITS – Atharva IT Services</strong> is an information technology learning and services organization dedicated to helping students build strong technical foundations through practical exposure.
                        </p>
                        <p class="text-secondary mb-0">
                            We focus on bridging the gap between classroom concepts and applied technical execution—combining structured internship opportunities, technical training modules, and guided project-based activities across core software, web, data, and digital domains.
                        </p>
                    </article>
                </div>

                <div class="col-lg-6">
                    <article class="aits-card aits-bg-soft h-100 p-4 p-md-5">
                        <span class="aits-section-eyebrow">Who We Are</span>
                        <h2 class="h3 fw-bold text-navy mt-2 mb-3">Our Purpose &amp; Working Philosophy</h2>
                        <p class="text-secondary">
                            Many learners understand theory in textbooks yet feel uncertain when building real applications or working through technical workflows. AITS was created to provide a supportive, structured environment where students learn by actually building.
                        </p>
                        <p class="text-secondary mb-0">
                            Through transparent free and paid program tracks, clear task milestones, and practical guidance, we encourage learners to practice consistently, solve technical problems independently, and grow into confident professionals.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- C. OUR MISSION & D. OUR VISION -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-6">
                    <article class="aits-opportunity-card aits-opportunity-free h-100">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="aits-icon-box"><i class="bi bi-bullseye" aria-hidden="true"></i></div>
                            <h2 class="h4 fw-bold text-navy mb-0">Our Mission</h2>
                        </div>
                        <p class="fs-5 text-navy fw-medium mb-0">
                            "<?php echo aits_esc($aitsConfig['content']['mission_text']); ?>"
                        </p>
                    </article>
                </div>

                <div class="col-md-6">
                    <article class="aits-opportunity-card aits-opportunity-paid text-white h-100">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="aits-contact-icon bg-white bg-opacity-15 text-white">
                                <i class="bi bi-eye-fill" aria-hidden="true"></i>
                            </div>
                            <h2 class="h4 fw-bold text-white mb-0">Our Vision</h2>
                        </div>
                        <p class="fs-5 text-white-75 fw-medium mb-0">
                            "<?php echo aits_esc($aitsConfig['content']['vision_text']); ?>"
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- E. OUR OBJECTIVES -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Our Objectives</span>
                    <h2 class="aits-section-title mt-2 mb-3">What Drives Every Program at AITS</h2>
                    <p class="aits-section-lead mb-0">
                        Clear goals centered on student skill acquisition, practical workflows, and steady professional development.
                    </p>
                </div>
            </div>

            <div class="row g-3">
                <?php foreach ($objectives as $idx => $objective): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="aits-card h-100 d-flex align-items-start gap-3">
                            <span class="aits-obj-num"><?php echo str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT); ?></span>
                            <p class="fw-semibold text-navy mb-0 pt-1"><?php echo aits_esc($objective); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- F. OUR CORE VALUES -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Core Values</span>
                    <h2 class="aits-section-title mt-2 mb-3">Our Core Values</h2>
                    <p class="aits-section-lead mb-0">
                        Principles that guide how we design learning modules, interact with students, and evaluate project work.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($coreValues as $val): ?>
                    <div class="col-sm-6 col-lg-4">
                        <article class="aits-card h-100">
                            <div class="aits-icon-box mb-3">
                                <i class="bi <?php echo aits_esc($val['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <h3 class="h5 fw-bold text-navy mb-2"><?php echo aits_esc($val['title']); ?></h3>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($val['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- G. OUR WORKING APPROACH -->
    <section class="aits-section bg-white">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Methodology</span>
                    <h2 class="aits-section-title mt-2 mb-3">Our Working Approach</h2>
                    <p class="aits-section-lead mb-0">
                        Every internship and training program follows a practical cycle combining learning, guided practice, project activities, and fair performance assessment.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($workingSteps as $step): ?>
                    <div class="col-md-6 col-lg-3">
                        <article class="aits-why-card h-100 text-center">
                            <div class="aits-why-icon mx-auto mb-3">
                                <i class="bi <?php echo aits_esc($step['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <h3 class="h5 fw-bold text-navy mb-2"><?php echo aits_esc($step['title']); ?></h3>
                            <p class="text-secondary small mb-0"><?php echo aits_esc($step['desc']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- H. TECHNOLOGY DOMAINS -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="aits-section-eyebrow">Capabilities</span>
                    <h2 class="aits-section-title mt-2 mb-3">Supported Technology Domains</h2>
                    <p class="aits-section-lead mb-0">
                        Explore the technical and digital domains supported across our internship and training initiatives.
                    </p>
                </div>
            </div>

            <div class="row g-3">
                <?php foreach ($techDomains as $domain): ?>
                    <div class="col-sm-6 col-lg-3">
                        <div class="aits-card p-3 d-flex align-items-center gap-3 h-100">
                            <div class="aits-icon-box flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.15rem;">
                                <i class="bi <?php echo aits_esc($domain['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <span class="fw-bold text-navy small"><?php echo aits_esc($domain['name']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- I. CALL TO ACTION -->
    <section class="aits-cta-section text-white text-center">
        <div class="container position-relative z-1 py-4">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="display-6 fw-bold mb-3">Explore Internship Opportunities</h2>
                    <p class="lead text-white-75 mb-4">
                        Discover practical internship domains and structured technical training tracks tailored for aspiring learners.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="internships.php" class="btn btn-light text-navy btn-lg px-4 py-3 rounded-pill fw-bold">
                            View All Internships <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                        </a>
                        <a href="contact.php" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill fw-semibold">
                            Contact AITS <i class="bi bi-chat-dots ms-2" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
