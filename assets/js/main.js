/**
 * AITS – Atharva IT Services
 * Multi-Page Frontend Interactions & Validation
 */

document.addEventListener('DOMContentLoaded', () => {
    const header = document.getElementById('siteHeader');
    const backToTopBtn = document.getElementById('backToTopBtn');
    const navbarCollapse = document.getElementById('aitsNavbarNav');

    // 1. Sticky header scroll shadow & Back-to-Top toggle
    const handleScrollState = () => {
        const y = window.scrollY || window.pageYOffset;
        if (header) {
            header.classList.toggle('scrolled', y > 24);
        }
        if (backToTopBtn) {
            backToTopBtn.classList.toggle('show', y > 400);
        }
    };

    handleScrollState();
    window.addEventListener('scroll', handleScrollState, { passive: true });

    if (backToTopBtn) {
        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 2. Collapse mobile menu automatically when clicking links (except dropdown toggles)
    if (navbarCollapse) {
        navbarCollapse.querySelectorAll('.nav-link:not(.dropdown-toggle), .dropdown-item, .btn').forEach((link) => {
            link.addEventListener('click', () => {
                if (navbarCollapse.classList.contains('show') && window.bootstrap) {
                    bootstrap.Collapse.getOrCreateInstance(navbarCollapse).hide();
                }
            });
        });
    }

    // 3. Internship Type Filter on internships.php
    const filterButtons = document.querySelectorAll('.btn-aits-filter');
    const internshipItems = document.querySelectorAll('.js-internship-item');

    if (filterButtons.length > 0 && internshipItems.length > 0) {
        filterButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const selected = btn.getAttribute('data-filter') || 'all';

                filterButtons.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');

                internshipItems.forEach((card) => {
                    const tags = (card.getAttribute('data-filter-tags') || 'all').split(' ');
                    const visible = selected === 'all' || tags.includes(selected);
                    card.classList.toggle('d-none', !visible);
                });
            });
        });
    }

    // 4. Shared Internship "Learn More" Modal Population
    const modalTitle = document.getElementById('programModalTitle');
    const modalBadges = document.getElementById('programModalBadges');
    const modalIcon = document.getElementById('programModalIcon');
    const modalOverview = document.getElementById('programModalOverview');
    const modalMeta = document.getElementById('programModalMeta');
    const modalSkills = document.getElementById('programModalSkills');
    const modalTechWrap = document.getElementById('programModalTechWrap');
    const modalTech = document.getElementById('programModalTech');
    const modalApplyBtn = document.getElementById('programModalApplyBtn');

    document.querySelectorAll('.js-learn-more').forEach((btn) => {
        btn.addEventListener('click', () => {
            const title = btn.getAttribute('data-title') || 'Internship Program';
            const type = (btn.getAttribute('data-type') || '').trim();
            const mode = (btn.getAttribute('data-mode') || '').trim();
            const duration = (btn.getAttribute('data-duration') || '').trim();
            const background = (btn.getAttribute('data-background') || '').trim();
            const overview = btn.getAttribute('data-overview') || '';
            const icon = btn.getAttribute('data-icon') || 'bi-code-slash';

            let skills = [];
            let technologies = [];
            try {
                skills = JSON.parse(btn.getAttribute('data-skills') || '[]');
            } catch (e) {
                skills = [];
            }
            try {
                technologies = JSON.parse(btn.getAttribute('data-technologies') || '[]');
            } catch (e) {
                technologies = [];
            }

            if (modalTitle) modalTitle.textContent = title;
            if (modalIcon) modalIcon.className = `bi ${icon}`;
            if (modalOverview) modalOverview.textContent = overview;

            if (modalBadges) {
                modalBadges.innerHTML = '';
                [
                    type ? `Type: ${type}` : '',
                    mode ? `Mode: ${mode}` : '',
                    duration ? `Duration: ${duration}` : '',
                ]
                    .filter(Boolean)
                    .forEach((label) => {
                        const badge = document.createElement('span');
                        badge.className = 'badge rounded-pill bg-white text-navy';
                        badge.textContent = label;
                        modalBadges.appendChild(badge);
                    });
            }

            if (modalMeta) {
                modalMeta.innerHTML = '';
                if (background) {
                    const col = document.createElement('div');
                    col.className = 'col-12';
                    const box = document.createElement('div');
                    box.className = 'p-2 px-3 rounded-3 aits-bg-soft border small text-secondary';
                    const strong = document.createElement('span');
                    strong.className = 'fw-bold text-navy me-1';
                    strong.textContent = 'Suitable Background:';
                    box.appendChild(strong);
                    box.appendChild(document.createTextNode(background));
                    col.appendChild(box);
                    modalMeta.appendChild(col);
                }
            }

            if (modalSkills) {
                modalSkills.innerHTML = '';
                skills.forEach((skill) => {
                    const li = document.createElement('li');
                    li.className = 'col-sm-6 d-flex align-items-center gap-2 small text-navy fw-medium';
                    const iconEl = document.createElement('i');
                    iconEl.className = 'bi bi-check-circle-fill text-royal flex-shrink-0';
                    iconEl.setAttribute('aria-hidden', 'true');
                    const spanEl = document.createElement('span');
                    spanEl.textContent = skill;
                    li.appendChild(iconEl);
                    li.appendChild(spanEl);
                    modalSkills.appendChild(li);
                });
            }

            if (modalTech && modalTechWrap) {
                modalTech.innerHTML = '';
                if (technologies.length > 0) {
                    modalTechWrap.classList.remove('d-none');
                    technologies.forEach((tech) => {
                        const pill = document.createElement('span');
                        pill.className = 'aits-tech-pill';
                        pill.textContent = tech;
                        modalTech.appendChild(pill);
                    });
                } else {
                    modalTechWrap.classList.add('d-none');
                }
            }

            if (modalApplyBtn) {
                modalApplyBtn.href = `contact.php?subject=${encodeURIComponent('Internship Application: ' + title)}`;
            }
        });
    });

    // 5. Contact Form Frontend Validation (No fake submission)
    const contactForm = document.getElementById('aitsContactForm');
    const contactStatus = document.getElementById('contactFormStatus');

    if (contactForm && contactStatus) {
        const fullNameInput = document.getElementById('fullName');
        const emailField = document.getElementById('emailAddress');
        const mobileField = document.getElementById('mobileNumber');
        const subjectInput = document.getElementById('contactSubject');
        const messageField = document.getElementById('contactMessage');

        const validateCustomFields = () => {
            [fullNameInput, subjectInput, messageField].forEach((field) => {
                if (!field) return;
                const trimmed = field.value.trim();
                const minLen = parseInt(field.getAttribute('minlength') || '1', 10);
                if (trimmed.length < minLen) {
                    field.setCustomValidity(`Minimum ${minLen} non-space characters required.`);
                } else {
                    field.setCustomValidity('');
                }
            });

            if (emailField) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
                emailField.setCustomValidity(
                    emailRegex.test(emailField.value.trim()) ? '' : 'Please enter a valid email address.'
                );
            }

            if (mobileField) {
                const digitsOnly = mobileField.value.replace(/\D/g, '');
                mobileField.setCustomValidity(
                    digitsOnly.length >= 10 && digitsOnly.length <= 15
                        ? ''
                        : 'Please enter a valid 10-to-15 digit mobile number.'
                );
            }
        };

        contactForm.querySelectorAll('input, textarea').forEach((input) => {
            input.addEventListener('input', () => {
                validateCustomFields();
                if (contactForm.classList.contains('was-validated')) {
                    contactStatus.classList.add('d-none');
                }
            });
        });

        contactForm.addEventListener('submit', (event) => {
            validateCustomFields();
            contactForm.classList.add('was-validated');

            if (!contactForm.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                contactStatus.className = 'alert alert-danger mt-4 mb-0 rounded-3';
                contactStatus.innerHTML =
                    '<i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>' +
                    'Please review and correct the highlighted fields before continuing.';
                return;
            }

            if (contactForm.getAttribute('data-backend-enabled') === '1') {
                return; // Allow native POST submission to PHP backend
            }

            event.preventDefault();
            event.stopPropagation();

            const targetEmail = contactForm.getAttribute('data-contact-email') || 'atharvastore@atharvacybercafe.store';
            const nameVal = fullNameInput ? fullNameInput.value.trim() : '';
            const emailVal = emailField ? emailField.value.trim() : '';
            const mobileVal = mobileField ? mobileField.value.trim() : '';
            const subjectVal = subjectInput ? subjectInput.value.trim() : 'AITS Inquiry';
            const msgVal = messageField ? messageField.value.trim() : '';

            const mailBody = encodeURIComponent(
                `Full Name: ${nameVal}\nEmail: ${emailVal}\nMobile: ${mobileVal}\n\nMessage:\n${msgVal}`
            );
            const mailHref = `mailto:${encodeURIComponent(targetEmail)}?subject=${encodeURIComponent(subjectVal)}&body=${mailBody}`;

            contactStatus.className = 'alert alert-info border-primary-subtle mt-4 mb-0 rounded-3';
            contactStatus.innerHTML = '';

            const titleDiv = document.createElement('div');
            titleDiv.className = 'fw-bold mb-1';
            titleDiv.innerHTML = '<i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>Validation Passed – Backend Not Connected Yet';

            const descDiv = document.createElement('p');
            descDiv.className = 'small mb-3';
            descDiv.textContent =
                'Your inquiry details passed client-side validation. Because this phase includes only the public frontend website without backend integration, this form has not been submitted to a server.';

            const mailLink = document.createElement('a');
            mailLink.href = mailHref;
            mailLink.className = 'btn btn-sm btn-aits-primary rounded-pill px-3';
            mailLink.innerHTML = '<i class="bi bi-envelope-fill me-1" aria-hidden="true"></i> Open in Your Email App Instead';

            contactStatus.appendChild(titleDiv);
            contactStatus.appendChild(descDiv);
            contactStatus.appendChild(mailLink);
        });
    }

    // 6. Subtle IntersectionObserver reveal animations for cards
    const revealTargets = document.querySelectorAll('.aits-card, .aits-why-card, .aits-opportunity-card, .aits-timeline-step');
    if ('IntersectionObserver' in window && revealTargets.length > 0) {
        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -24px 0px' }
        );

        revealTargets.forEach((el) => {
            el.classList.add('aits-reveal');
            observer.observe(el);
        });
    }

    // 7. Password Show/Hide Toggle (Student Auth Forms)
    document.querySelectorAll('.js-toggle-password').forEach((toggleBtn) => {
        toggleBtn.addEventListener('click', () => {
            const targetId = toggleBtn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // Shared helper for password strength & match validation
    const bindPasswordPolicy = (passwordEl, confirmEl, hintEl) => {
        if (!passwordEl) return () => {};
        const validate = () => {
            const val = passwordEl.value;
            const strong =
                val.length >= 8 &&
                /[A-Z]/.test(val) &&
                /[a-z]/.test(val) &&
                /\d/.test(val) &&
                /[^A-Za-z0-9]/.test(val);
            passwordEl.setCustomValidity(strong ? '' : 'Weak password');

            if (hintEl) {
                if (val.length === 0) {
                    hintEl.textContent = 'Min. 8 characters with uppercase, lowercase, number, and special symbol.';
                    hintEl.className = 'form-text extra-small text-muted';
                } else if (strong) {
                    hintEl.textContent = 'Strong password requirements met.';
                    hintEl.className = 'form-text extra-small text-success fw-semibold';
                } else {
                    hintEl.textContent = 'Include 8+ chars, uppercase, lowercase, number, and special symbol.';
                    hintEl.className = 'form-text extra-small text-danger';
                }
            }

            if (confirmEl) {
                confirmEl.setCustomValidity(
                    confirmEl.value !== '' && confirmEl.value === passwordEl.value
                        ? ''
                        : 'Passwords do not match.'
                );
            }
        };

        passwordEl.addEventListener('input', validate);
        if (confirmEl) confirmEl.addEventListener('input', validate);
        return validate;
    };

    // 8. Client-side UX Validation for Student Registration Form
    const studentRegisterForm = document.getElementById('studentRegisterForm');
    if (studentRegisterForm) {
        const regMobile = document.getElementById('regMobile');
        const validateRegPassword = bindPasswordPolicy(
            document.getElementById('regPassword'),
            document.getElementById('regConfirmPassword'),
            document.getElementById('passwordStrengthHint')
        );

        const checkRegistrationFields = () => {
            if (regMobile) {
                let digits = regMobile.value.replace(/\D/g, '');
                if (digits.length === 12 && digits.startsWith('91')) digits = digits.slice(2);
                else if (digits.length === 11 && digits.startsWith('0')) digits = digits.slice(1);
                regMobile.setCustomValidity(/^[6-9]\d{9}$/.test(digits) ? '' : 'Enter a valid 10-digit Indian mobile number.');
            }
            validateRegPassword();
        };

        studentRegisterForm.querySelectorAll('input, select').forEach((el) => {
            el.addEventListener('input', checkRegistrationFields);
            el.addEventListener('change', checkRegistrationFields);
        });

        studentRegisterForm.addEventListener('submit', (e) => {
            checkRegistrationFields();
            if (!studentRegisterForm.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            studentRegisterForm.classList.add('was-validated');
        });
    }

    // 9. Client-side UX Validation for Login, Forgot Password, Reset Password, and Dashboard Forms
    const resetPasswordForm = document.getElementById('resetPasswordForm');
    const validateResetPassword = resetPasswordForm
        ? bindPasswordPolicy(
            document.getElementById('resetPassword'),
            document.getElementById('resetConfirmPassword'),
            document.getElementById('resetStrengthHint')
        )
        : null;

    const changePasswordForm = document.getElementById('changePasswordForm');
    const validateDashPassword = changePasswordForm
        ? bindPasswordPolicy(
            document.getElementById('dashNewPassword'),
            document.getElementById('dashConfirmPassword'),
            document.getElementById('dashStrengthHint')
        )
        : null;

    const adminResetPasswordForm = document.getElementById('adminResetPasswordForm');
    const validateAdminResetPassword = adminResetPasswordForm
        ? bindPasswordPolicy(
            document.getElementById('adminNewPassword'),
            document.getElementById('adminConfirmPassword'),
            document.getElementById('adminResetStrengthHint')
        )
        : null;

    ['studentLoginForm', 'forgotPasswordForm', 'resetPasswordForm', 'dashboardApplyForm', 'changePasswordForm', 'adminResetPasswordForm'].forEach((formId) => {
        const formEl = document.getElementById(formId);
        if (!formEl) return;
        formEl.addEventListener('submit', (e) => {
            if (formId === 'resetPasswordForm' && validateResetPassword) {
                validateResetPassword();
            }
            if (formId === 'changePasswordForm' && validateDashPassword) {
                validateDashPassword();
            }
            if (formId === 'adminResetPasswordForm' && validateAdminResetPassword) {
                validateAdminResetPassword();
            }
            if (!formEl.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            formEl.classList.add('was-validated');
        });
    });

    // 10. Dashboard: Smart Track Hint when choosing an Internship Program
    const applyProgramSelect = document.getElementById('applyProgram');
    const applyTrackSelect = document.getElementById('applyTrack');
    if (applyProgramSelect && applyTrackSelect) {
        applyProgramSelect.addEventListener('change', () => {
            const selectedOption = applyProgramSelect.options[applyProgramSelect.selectedIndex];
            const progType = (selectedOption ? selectedOption.getAttribute('data-type') : '') || '';
            if (progType.trim().toLowerCase() === 'free') {
                applyTrackSelect.value = 'Free';
            } else if (progType.trim().toLowerCase() === 'paid') {
                applyTrackSelect.value = 'Paid';
            }
        });
    }

    // 11. Dashboard: Printable Offer Letter & Certificate Modal Population
    document.querySelectorAll('.js-view-document').forEach((btn) => {
        btn.addEventListener('click', () => {
            const kind = btn.getAttribute('data-doc-kind') || 'certificate';
            const code = btn.getAttribute('data-doc-code') || '';
            const program = btn.getAttribute('data-doc-program') || '';
            const track = btn.getAttribute('data-doc-track') || '';
            const dateVal = btn.getAttribute('data-doc-date') || '';
            const studentName = btn.getAttribute('data-student-name') || '';
            const studentId = btn.getAttribute('data-student-id') || '';

            const modalTitle = document.getElementById('studentDocModalTitle');
            const codeBadge = document.getElementById('docModalCodeBadge');
            const heading = document.getElementById('docModalHeading');
            const subtitle = document.getElementById('docModalSubtitle');
            const nameEl = document.getElementById('docModalStudentName');
            const idEl = document.getElementById('docModalStudentId');
            const bodyEl = document.getElementById('docModalBody');
            const dateValEl = document.getElementById('docModalDateValue');

            if (codeBadge) codeBadge.textContent = code;
            if (nameEl) nameEl.textContent = studentName;
            if (idEl) idEl.textContent = `Student ID: ${studentId}`;
            if (dateValEl) dateValEl.textContent = dateVal;

            if (kind === 'offer') {
                if (modalTitle) modalTitle.textContent = 'Internship Offer Letter';
                if (heading) heading.textContent = 'Internship Offer Letter';
                if (subtitle) subtitle.textContent = 'This internship offer is issued to';
                if (bodyEl) {
                    bodyEl.textContent = `Congratulations! You are selected for the ${program} internship (${track}) at AITS – Atharva IT Services, subject to program guidelines and completion criteria.`;
                }
            } else {
                if (modalTitle) modalTitle.textContent = 'Completion Certificate';
                if (heading) heading.textContent = 'Certificate of Program Completion';
                if (subtitle) subtitle.textContent = 'This certificate is proudly presented to';
                if (bodyEl) {
                    bodyEl.textContent = `For successfully completing all practical tasks and project requirements of the ${program} program at AITS – Atharva IT Services.`;
                }
            }
        });
    });

    // 12. Academic & Documentation Services: Pre-select service & validate Enquiry Form (no fake submit)
    const acadServiceSelect = document.getElementById('acadRequiredService');
    const acadNameInput = document.getElementById('acadStudentName');

    document.querySelectorAll('.js-academic-enquiry-trigger').forEach((btn) => {
        btn.addEventListener('click', () => {
            const serviceName = btn.getAttribute('data-service-name');
            if (acadServiceSelect && serviceName) {
                acadServiceSelect.value = serviceName;
                acadServiceSelect.classList.remove('is-invalid');
            }
            if (acadNameInput) {
                setTimeout(() => acadNameInput.focus({ preventScroll: true }), 450);
            }
        });
    });

    const academicForm = document.getElementById('academicEnquiryForm');
    const academicStatus = document.getElementById('academicEnquiryStatus');

    if (academicForm && academicStatus) {
        const acadEmail = document.getElementById('acadEmail');
        const acadMobile = document.getElementById('acadMobile');
        const acadReq = document.getElementById('acadRequirements');

        const validateAcademicFields = () => {
            if (acadNameInput) {
                const trimmed = acadNameInput.value.trim();
                acadNameInput.setCustomValidity(trimmed.length >= 2 ? '' : 'Minimum 2 non-space characters required.');
            }

            if (acadEmail) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
                acadEmail.setCustomValidity(
                    emailRegex.test(acadEmail.value.trim()) ? '' : 'Please enter a valid email address.'
                );
            }

            if (acadMobile) {
                const digitsOnly = acadMobile.value.replace(/\D/g, '');
                acadMobile.setCustomValidity(
                    digitsOnly.length >= 10 && digitsOnly.length <= 15
                        ? ''
                        : 'Please enter a valid 10-to-15 digit mobile number.'
                );
            }
        };

        academicForm.querySelectorAll('input, select, textarea').forEach((el) => {
            el.addEventListener('input', () => {
                validateAcademicFields();
                if (academicForm.classList.contains('was-validated')) {
                    academicStatus.classList.add('d-none');
                }
            });
            el.addEventListener('change', validateAcademicFields);
        });

        academicForm.addEventListener('submit', (event) => {
            event.preventDefault();
            event.stopPropagation();

            validateAcademicFields();
            academicForm.classList.add('was-validated');

            if (!academicForm.checkValidity()) {
                academicStatus.className = 'alert alert-danger mt-4 mb-0 rounded-3';
                academicStatus.innerHTML =
                    '<i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>' +
                    'Please review and correct the highlighted fields before submitting.';
                return;
            }

            const targetEmail = academicForm.getAttribute('data-contact-email') || 'atharvastore@atharvacybercafe.store';
            const serviceVal = acadServiceSelect ? acadServiceSelect.value : 'Academic Service';
            const noteVal = acadReq ? acadReq.value.trim() : '';
            const subject = `Academic Documentation Enquiry: ${serviceVal}`;
            const bodyText = [
                `Name: ${acadNameInput ? acadNameInput.value.trim() : ''}`,
                `Mobile: ${acadMobile ? acadMobile.value.trim() : ''}`,
                `Email: ${acadEmail ? acadEmail.value.trim() : ''}`,
                `Required Service: ${serviceVal}`,
                noteVal ? `\nNote:\n${noteVal}` : '',
            ].filter(Boolean).join('\n');

            const mailHref = `mailto:${encodeURIComponent(targetEmail)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(bodyText)}`;

            academicStatus.className = 'alert alert-info border-primary-subtle mt-4 mb-0 rounded-3';
            academicStatus.innerHTML = '';

            const titleDiv = document.createElement('div');
            titleDiv.className = 'fw-bold mb-1';
            titleDiv.innerHTML = '<i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>Validation Passed – Frontend Form Ready';

            const descDiv = document.createElement('p');
            descDiv.className = 'small mb-3';
            descDiv.textContent =
                'Your academic enquiry details passed all frontend validations. Backend database/email submission for this form is reserved for the next phase, so nothing has been submitted to a server yet.';

            const mailLink = document.createElement('a');
            mailLink.href = mailHref;
            mailLink.className = 'btn btn-sm btn-aits-primary rounded-pill px-3';
            mailLink.innerHTML = '<i class="bi bi-envelope-fill me-1" aria-hidden="true"></i> Send via Your Email App Instead';

            academicStatus.appendChild(titleDiv);
            academicStatus.appendChild(descDiv);
            academicStatus.appendChild(mailLink);
        });
    }
});
