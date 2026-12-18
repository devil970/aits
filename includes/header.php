<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
aits_start_session();

$isStudentLoggedIn = aits_is_student_logged_in();
$aitsBasePath    = $aitsBasePath ?? '';
$currentPage     = $currentPage ?? '';
$pageTitle       = $pageTitle ?? $aitsConfig['seo']['title'];
$pageDescription = $pageDescription ?? $aitsConfig['seo']['description'];
$canonicalUrl    = $canonicalUrl ?? $aitsConfig['brand']['url'] . '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- Primary SEO Meta Tags -->
    <title><?php echo aits_esc($pageTitle); ?></title>
    <meta name="description" content="<?php echo aits_esc($pageDescription); ?>">
    <meta name="keywords" content="<?php echo aits_esc($aitsConfig['seo']['keywords']); ?>">
    <meta name="author" content="<?php echo aits_esc($aitsConfig['brand']['display']); ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo aits_esc($canonicalUrl); ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo aits_esc($aitsConfig['brand']['display']); ?>">
    <meta property="og:url" content="<?php echo aits_esc($canonicalUrl); ?>">
    <meta property="og:title" content="<?php echo aits_esc($pageTitle); ?>">
    <meta property="og:description" content="<?php echo aits_esc($pageDescription); ?>">
    <meta property="og:image" content="<?php echo aits_esc($aitsConfig['brand']['og_image']); ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo aits_esc($pageTitle); ?>">
    <meta name="twitter:description" content="<?php echo aits_esc($pageDescription); ?>">
    <meta name="twitter:image" content="<?php echo aits_esc($aitsConfig['brand']['og_image']); ?>">

    <!-- Theme & Favicons -->
    <meta name="theme-color" content="#0B1F3A">
    <link rel="icon" href="<?php echo aits_esc($aitsBasePath); ?>favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo aits_esc($aitsBasePath); ?>assets/images/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo aits_esc($aitsBasePath); ?>assets/images/apple-touch-icon.png">

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom Stylesheet -->
    <link href="<?php echo aits_esc($aitsBasePath); ?>assets/css/style.css?v=<?php echo (int)@filemtime(__DIR__ . '/../assets/css/style.css'); ?>" rel="stylesheet">
</head>
<body>

<?php if (!empty($aitsConfig['content']['announcement_banner'])): ?>
<div class="bg-royal text-white text-center py-2 px-3 small fw-medium">
    <i class="bi bi-megaphone-fill me-2" aria-hidden="true"></i>
    <?php echo aits_esc($aitsConfig['content']['announcement_banner']); ?>
    <?php if (!empty($aitsConfig['content']['announcement_link'])): ?>
        <a href="<?php echo aits_esc($aitsConfig['content']['announcement_link']); ?>" class="text-white fw-bold text-decoration-underline ms-2">Learn More</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Corporate Top Utility Bar (Desktop) -->
<div class="aits-topbar d-none d-lg-block">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between py-2">
            <div class="d-flex align-items-center gap-4 aits-topbar-info">
                <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>">
                    <i class="bi bi-envelope-fill me-1 text-info" aria-hidden="true"></i>
                    <?php echo aits_esc($aitsConfig['contact']['email']); ?>
                </a>
                <a href="tel:<?php echo aits_esc(preg_replace('/[^+\d]/', '', $aitsConfig['contact']['phone'])); ?>">
                    <i class="bi bi-telephone-fill me-1 text-info" aria-hidden="true"></i>
                    <?php echo aits_esc($aitsConfig['contact']['phone']); ?>
                </a>
            </div>
            <div class="d-flex align-items-center gap-3 aits-topbar-actions">
                <a href="<?php echo aits_esc($aitsBasePath); ?>verify-certificate.php">
                    <i class="bi bi-patch-check me-1 text-info" aria-hidden="true"></i>Verify Certificate
                </a>
                <span class="aits-topbar-dot" aria-hidden="true"></span>
                <?php if ($isStudentLoggedIn): ?>
                    <a href="<?php echo aits_esc($aitsBasePath); ?>student-dashboard.php" class="fw-semibold text-white">
                        <i class="bi bi-person-circle me-1 text-info" aria-hidden="true"></i>Student Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?php echo aits_esc($aitsBasePath); ?>student-login.php">
                        <i class="bi bi-box-arrow-in-right me-1 text-info" aria-hidden="true"></i>Student Login
                    </a>
                    <span class="aits-topbar-dot" aria-hidden="true"></span>
                    <a href="<?php echo aits_esc($aitsBasePath); ?>student-register.php">
                        <i class="bi bi-person-plus me-1 text-info" aria-hidden="true"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Sticky Header & Multi-Page Responsive Navigation -->
<header class="aits-header sticky-top" id="siteHeader">
    <nav class="navbar navbar-expand-xl py-2" aria-label="Primary Navigation">
        <div class="container">
            <!-- Brand: Logo + AITS + ATHARVA IT SERVICES -->
            <a class="navbar-brand aits-brand d-flex align-items-center gap-2 me-xl-3" href="<?php echo aits_esc($aitsBasePath); ?>index.php">
                <img src="<?php echo aits_esc($aitsBasePath . $aitsConfig['brand']['logo_path']); ?>"
                     alt="<?php echo aits_esc($aitsConfig['brand']['display']); ?> Logo"
                     width="44"
                     height="44"
                     class="aits-logo-img">
                <span class="aits-brand-text d-flex flex-column lh-1">
                    <span class="d-flex align-items-center gap-1">
                        <span class="aits-wordmark">AITS</span>
                        <span class="aits-brand-sep" aria-hidden="true"></span>
                        <span class="aits-company-title">ATHARVA IT SERVICES</span>
                    </span>
                    <span class="aits-brand-tagline"><?php echo aits_esc($aitsConfig['brand']['tagline']); ?></span>
                </span>
            </a>

            <!-- Mobile Toggler -->
            <button class="navbar-toggler aits-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#aitsNavbarNav"
                    aria-controls="aitsNavbarNav"
                    aria-expanded="false"
                    aria-label="Toggle navigation menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Links & Primary CTA -->
            <?php
            $programChildPages = ['programs', 'internships', 'training', 'academic-services'];
            $isProgramsActive  = in_array($currentPage, $programChildPages, true);
            $programDropdownItems = [
                [
                    'key'   => 'programs',
                    'label' => 'All Programs Overview',
                    'desc'  => 'Explore structured AITS learning tracks',
                    'icon'  => 'bi-grid-1x2',
                    'href'  => 'programs.php',
                ],
                [
                    'key'   => 'internships',
                    'label' => 'Internships',
                    'desc'  => 'Practical & project-based internships',
                    'icon'  => 'bi-laptop',
                    'href'  => 'internships.php',
                ],
                [
                    'key'   => 'training',
                    'label' => 'Training',
                    'desc'  => 'Industry technical skill development',
                    'icon'  => 'bi-code-square',
                    'href'  => 'training.php',
                ],
                [
                    'key'   => 'academic-services',
                    'label' => 'Academic & Documentation',
                    'desc'  => 'Synopsis, thesis, SIP & PPT support',
                    'icon'  => 'bi-journal-richtext',
                    'href'  => 'academic-services.php',
                ],
            ];
            ?>
            <div class="collapse navbar-collapse" id="aitsNavbarNav">
                <ul class="navbar-nav mx-auto my-3 my-xl-0 aits-nav-links">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($currentPage === 'home') ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>index.php"
                           <?php echo ($currentPage === 'home') ? 'aria-current="page"' : ''; ?>>
                            Home
                        </a>
                    </li>
                    <li class="nav-item dropdown aits-nav-dropdown">
                        <a class="nav-link dropdown-toggle aits-dropdown-toggle <?php echo $isProgramsActive ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>programs.php"
                           id="ourProgramsDropdown"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            Our Programs
                            <i class="bi bi-chevron-down aits-dropdown-caret" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu aits-dropdown-menu" aria-labelledby="ourProgramsDropdown">
                            <?php foreach ($programDropdownItems as $subItem): ?>
                                <?php $isSubActive = ($currentPage === $subItem['key']); ?>
                                <li>
                                    <a class="dropdown-item aits-dropdown-item <?php echo $isSubActive ? 'active' : ''; ?>"
                                       href="<?php echo aits_esc($aitsBasePath . $subItem['href']); ?>"
                                       <?php echo $isSubActive ? 'aria-current="page"' : ''; ?>>
                                        <span class="aits-dropdown-icon">
                                            <i class="bi <?php echo aits_esc($subItem['icon']); ?>" aria-hidden="true"></i>
                                        </span>
                                        <span class="aits-dropdown-text">
                                            <span class="aits-dropdown-title"><?php echo aits_esc($subItem['label']); ?></span>
                                            <span class="aits-dropdown-desc"><?php echo aits_esc($subItem['desc']); ?></span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($currentPage === 'resume-builder') ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>resume-builder.php"
                           <?php echo ($currentPage === 'resume-builder') ? 'aria-current="page"' : ''; ?>>
                            Resume Builder
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($currentPage === 'web-hosting') ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>web-hosting.php"
                           <?php echo ($currentPage === 'web-hosting') ? 'aria-current="page"' : ''; ?>>
                            Web Hosting
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($currentPage === 'digital-services') ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>digital-services.php"
                           <?php echo ($currentPage === 'digital-services') ? 'aria-current="page"' : ''; ?>>
                            Digital Services
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($currentPage === 'contact') ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>contact.php"
                           <?php echo ($currentPage === 'contact') ? 'aria-current="page"' : ''; ?>>
                            Contact Us
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($currentPage === 'about') ? 'active' : ''; ?>"
                           href="<?php echo aits_esc($aitsBasePath); ?>about.php"
                           <?php echo ($currentPage === 'about') ? 'aria-current="page"' : ''; ?>>
                            About Us
                        </a>
                    </li>
                </ul>

                <div class="aits-nav-cta d-grid d-xl-flex align-items-center gap-2 pb-2 pb-xl-0">
                    <!-- Student Quick Links shown inside mobile/tablet drawer -->
                    <div class="d-grid d-lg-none gap-2 mb-1">
                        <?php if ($isStudentLoggedIn): ?>
                            <a href="<?php echo aits_esc($aitsBasePath); ?>student-dashboard.php" class="btn btn-aits-outline btn-sm py-2 rounded-pill fw-semibold">
                                <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Student Dashboard
                            </a>
                        <?php else: ?>
                            <a href="<?php echo aits_esc($aitsBasePath); ?>student-login.php" class="btn btn-aits-outline btn-sm py-2 rounded-pill fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Student Login
                            </a>
                        <?php endif; ?>
                    </div>

                    <a href="<?php echo aits_esc($aitsBasePath); ?>contact.php?subject=Internship+Application+Inquiry"
                       class="btn btn-aits-primary px-4 py-2 rounded-pill fw-semibold text-nowrap">
                        Apply Now <i class="bi bi-arrow-right-short ms-1" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>
