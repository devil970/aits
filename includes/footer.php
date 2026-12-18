<?php
$footerInternships = array_slice($aitsConfig['internships'], 0, 6);
$aitsBasePath      = $aitsBasePath ?? '';
?>

<!-- Shared Program Details Modal -->
<div class="modal fade" id="programDetailModal" tabindex="-1" aria-labelledby="programModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header aits-modal-header text-white border-0 px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="aits-modal-icon">
                        <i id="programModalIcon" class="bi bi-code-slash" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h4 class="modal-title h5 fw-bold mb-0" id="programModalTitle">Program Details</h4>
                        <div id="programModalBadges" class="d-flex flex-wrap gap-2 mt-1"></div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <h5 class="h6 fw-bold text-navy text-uppercase small mb-2">Program Overview</h5>
                <p id="programModalOverview" class="text-secondary mb-3"></p>

                <div id="programModalMeta" class="row g-2 mb-3"></div>

                <h5 class="h6 fw-bold text-navy text-uppercase small mb-2">Skills You Will Learn</h5>
                <ul id="programModalSkills" class="list-unstyled row g-2 mb-3"></ul>

                <div id="programModalTechWrap" class="mb-3 d-none">
                    <h5 class="h6 fw-bold text-navy text-uppercase small mb-2">Technologies Used</h5>
                    <div id="programModalTech" class="d-flex flex-wrap gap-2"></div>
                </div>

                <div class="p-3 rounded-3 aits-bg-soft border small text-secondary">
                    <i class="bi bi-info-circle-fill text-royal me-2" aria-hidden="true"></i>
                    Completion certificates are issued by AITS for eligible programs subject to meeting program requirements and successful project completion.
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 d-flex justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                <a href="<?php echo aits_esc($aitsBasePath); ?>contact.php?subject=Internship+Inquiry"
                   id="programModalApplyBtn"
                   class="btn btn-aits-primary rounded-pill px-4 fw-semibold">
                    Apply Now <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="aits-footer pt-5 pb-4" aria-label="Site Footer">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-white border-opacity-10">
            <!-- Brand & Company Introduction -->
            <div class="col-lg-4 col-md-6">
                <a href="<?php echo aits_esc($aitsBasePath); ?>index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3">
                    <img src="<?php echo aits_esc($aitsBasePath . $aitsConfig['brand']['logo_path']); ?>"
                         alt="<?php echo aits_esc($aitsConfig['brand']['display']); ?> Logo"
                         width="50"
                         height="50"
                         class="aits-footer-logo"
                         loading="lazy">
                    <span class="d-flex flex-column lh-1">
                        <span class="fw-bold text-white fs-5 tracking-tight">AITS</span>
                        <span class="text-info-subtle small fw-semibold" style="letter-spacing: 0.04em;">ATHARVA IT SERVICES</span>
                    </span>
                </a>
                <p class="text-white-75 small mb-3 pe-lg-3">
                    AITS – Atharva IT Services empowers students with practical learning opportunities, structured internships, technical skill training, and real-world project-based experience.
                </p>
                <p class="aits-footer-tagline mb-3">
                    <i class="bi bi-stars me-1 text-info" aria-hidden="true"></i>
                    <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                </p>

                <!-- Social Media Icons -->
                <div class="d-flex align-items-center gap-2" aria-label="Social Media Links">
                    <?php foreach ($aitsConfig['social'] as $social): ?>
                        <?php if (!empty($social['url'])): ?>
                            <a href="<?php echo aits_esc($social['url']); ?>"
                               class="aits-social-btn"
                               target="_blank"
                               rel="noopener noreferrer"
                               aria-label="<?php echo aits_esc($social['name']); ?>">
                                <i class="bi <?php echo aits_esc($social['icon']); ?>" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Quick Navigation -->
            <div class="col-lg-2 col-md-6 col-6">
                <h3 class="aits-footer-heading">Quick Links</h3>
                <ul class="list-unstyled aits-footer-links mb-0">
                    <?php foreach ($aitsConfig['navigation'] as $navItem): ?>
                        <li>
                            <a href="<?php echo aits_esc($aitsBasePath . $navItem['href']); ?>">
                                <?php echo aits_esc($navItem['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li><a href="<?php echo aits_esc($aitsBasePath); ?>student-login.php">Student Login</a></li>
                    <li><a href="<?php echo aits_esc($aitsBasePath); ?>student-register.php">Student Register</a></li>
                </ul>
            </div>

            <!-- Internship Programs -->
            <div class="col-lg-3 col-md-6 col-6">
                <h3 class="aits-footer-heading">Internships</h3>
                <ul class="list-unstyled aits-footer-links mb-0">
                    <?php foreach ($footerInternships as $item): ?>
                        <li>
                            <a href="<?php echo aits_esc($aitsBasePath); ?>internships.php#<?php echo aits_esc($item['id']); ?>">
                                <?php echo aits_esc($item['title']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Contact Information -->
            <div class="col-lg-3 col-md-6">
                <h3 class="aits-footer-heading">Contact Information</h3>
                <ul class="list-unstyled aits-footer-contact mb-0">
                    <li>
                        <i class="bi bi-building" aria-hidden="true"></i>
                        <span><?php echo aits_esc($aitsConfig['contact']['company']); ?></span>
                    </li>
                    <li>
                        <i class="bi bi-globe" aria-hidden="true"></i>
                        <a href="<?php echo aits_esc($aitsConfig['contact']['website_url']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo aits_esc($aitsConfig['contact']['website']); ?>
                        </a>
                    </li>
                    <li>
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>">
                            <?php echo aits_esc($aitsConfig['contact']['email']); ?>
                        </a>
                    </li>
                    <li>
                        <i class="bi bi-telephone" aria-hidden="true"></i>
                        <a href="tel:<?php echo aits_esc(preg_replace('/[^+\d]/', '', $aitsConfig['contact']['phone'])); ?>">
                            <?php echo aits_esc($aitsConfig['contact']['phone']); ?>
                        </a>
                    </li>
                    <li>
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <span><?php echo aits_esc($aitsConfig['contact']['location']); ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom Bar: Copyright & Legal Links -->
        <div class="row align-items-center pt-4 gy-2">
            <div class="col-md-5 text-center text-md-start">
                <p class="small text-white-50 mb-0">
                    <?php echo aits_esc($aitsConfig['brand']['copyright']); ?>
                </p>
            </div>
            <div class="col-md-7 text-center text-md-end">
                <ul class="list-inline mb-0 small aits-legal-links">
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>privacy-policy.php">Privacy Policy</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>terms-and-conditions.php">Terms</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>refund-policy.php">Refund Policy</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>disclaimer.php">Disclaimer</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>cookie-policy.php">Cookies</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>acceptable-use-policy.php">Acceptable Use</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>data-deletion.php">Data Deletion</a>
                    </li>
                    <li class="list-inline-item text-white-50" aria-hidden="true">•</li>
                    <li class="list-inline-item">
                        <a href="<?php echo aits_esc($aitsBasePath); ?>admin-login.php">Admin Panel</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<!-- Essential Cookie & Privacy Notice Banner -->
<div id="aitsCookieNotice" class="position-fixed bottom-0 start-0 end-0 p-3 d-none" style="z-index: 1080;" role="region" aria-label="Cookie Notice">
    <div class="container">
        <div class="bg-white border shadow-lg rounded-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
            <div class="text-secondary">
                <i class="bi bi-shield-check text-royal me-1" aria-hidden="true"></i>
                AITS uses strictly necessary session &amp; security cookies (zero advertising trackers). Review our
                <a href="<?php echo aits_esc($aitsBasePath); ?>cookie-policy.php" class="text-royal fw-semibold">Cookie Policy</a> and
                <a href="<?php echo aits_esc($aitsBasePath); ?>privacy-policy.php" class="text-royal fw-semibold">Privacy Policy</a>.
            </div>
            <button type="button" id="aitsAcceptCookieBtn" class="btn btn-sm btn-aits-primary rounded-pill px-4 fw-semibold">Got It</button>
        </div>
    </div>
</div>
<script>
(function () {
    try {
        var key = 'aits_cookie_notice_ack_v1';
        var banner = document.getElementById('aitsCookieNotice');
        var btn = document.getElementById('aitsAcceptCookieBtn');
        if (banner && btn && !window.localStorage.getItem(key)) {
            banner.classList.remove('d-none');
            btn.addEventListener('click', function () {
                try { window.localStorage.setItem(key, '1'); } catch (e) {}
                banner.classList.add('d-none');
            });
        }
    } catch (e) {}
})();
</script>

<!-- Back to Top Button -->
<button type="button" id="backToTopBtn" class="aits-back-to-top" aria-label="Back to top">
    <i class="bi bi-arrow-up" aria-hidden="true"></i>
</button>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- Custom Script -->
<script src="<?php echo aits_esc($aitsBasePath); ?>assets/js/main.js"></script>
</body>
</html>
