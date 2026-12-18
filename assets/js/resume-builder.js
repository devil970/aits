/**
 * AITS – Atharva IT Services
 * AI-Powered ATS Resume Builder Frontend Engine
 * Handles 8-step form state, real-time smart suggestions, live ATS scoring,
 * job description keyword matching, 6 ATS templates, PDF export, and student saves.
 */

document.addEventListener('DOMContentLoaded', () => {
    const boot = window.AITS_RESUME_BOOT || null;
    if (!boot) return;

    const DRAFT_STORAGE_KEY = 'aits_ats_resume_draft_v1';

    let state = deepClone(boot.initialResume);
    let currentStep = 1;
    let photoFileObject = null;
    let photoPreviewUrl = (state.id && state.photo_path) ? `resume-photo.php?resume_id=${encodeURIComponent(state.id)}` : '';
    const dismissedSuggestions = new Set();

    // DOM Elements
    const alertBox = document.getElementById('builderAlertBox');
    const stepPills = document.querySelectorAll('#resumeStepNav .aits-step-pill');
    const stepSections = document.querySelectorAll('.resume-step');
    const prevBtn = document.getElementById('prevStepBtn');
    const nextBtn = document.getElementById('nextStepBtn');
    const resetBtn = document.getElementById('resetBuilderBtn');

    const editorPane = document.getElementById('builderEditorPane');
    const previewPane = document.getElementById('builderPreviewPane');
    const atsPane = document.getElementById('builderAtsPane');
    const mobilePaneBtns = document.querySelectorAll('.js-mobile-pane-btn');
    const rightTabBtns = document.querySelectorAll('.js-right-tab-btn');

    const targetJobRoleEl = document.getElementById('targetJobRole');
    const customJobRoleWrap = document.getElementById('customJobRoleWrap');
    const customJobRoleEl = document.getElementById('customJobRole');
    const templateSelector = document.getElementById('templateSelector');
    const templateMetaHint = document.getElementById('templateMetaHint');

    const includePhotoToggle = document.getElementById('includePhotoToggle');
    const photoUploadWrap = document.getElementById('photoUploadWrap');
    const profilePhotoInput = document.getElementById('profilePhotoInput');
    const clearPhotoBtn = document.getElementById('clearPhotoBtn');

    const educationList = document.getElementById('educationList');
    const experienceList = document.getElementById('experienceList');
    const projectsList = document.getElementById('projectsList');
    const certificationsList = document.getElementById('certificationsList');

    const skillInputBox = document.getElementById('skillInputBox');
    const skillAutocomplete = document.getElementById('skillAutocompleteList');
    const addedSkillsContainer = document.getElementById('addedSkillsContainer');
    const addedSkillsCount = document.getElementById('addedSkillsCount');
    const suggestedSkillsContainer = document.getElementById('suggestedSkillsContainer');
    const skillRoleHeading = document.getElementById('skillRoleHeading');

    const liveResumePaper = document.getElementById('liveResumePaper');

    const savedSwitcher = document.getElementById('savedResumeSwitcher');
    const resumeTitleInput = document.getElementById('resumeTitleInput');
    const saveResumeBtn = document.getElementById('saveResumeBtn');
    const saveAsNewBtn = document.getElementById('saveAsNewResumeBtn');

    // Helpers
    function deepClone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showAlert(type, message, errors = []) {
        if (!alertBox) return;
        let html = `<div class="alert alert-${type} alert-dismissible fade show rounded-3 mb-0" role="alert">`;
        html += `<div class="fw-semibold">${esc(message)}</div>`;
        if (Array.isArray(errors) && errors.length > 0) {
            html += '<ul class="mb-0 mt-1 small ps-3">';
            errors.forEach((e) => { html += `<li>${esc(e)}</li>`; });
            html += '</ul>';
        }
        html += '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        alertBox.innerHTML = html;
        alertBox.classList.remove('d-none');
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hideAlert() {
        if (alertBox) {
            alertBox.classList.add('d-none');
            alertBox.innerHTML = '';
        }
    }

    function getEffectiveRole() {
        const selected = targetJobRoleEl ? targetJobRoleEl.value : state.target_job_role;
        if (selected === 'Other') {
            const custom = customJobRoleEl ? customJobRoleEl.value.trim() : (state.custom_job_role || '');
            return custom || 'Other';
        }
        return selected || 'Web Developer';
    }

    function getRoleMeta(roleName) {
        const roles = boot.jobRoles || {};
        if (roles[roleName]) return roles[roleName];
        const lower = String(roleName || '').toLowerCase();
        for (const [key, meta] of Object.entries(roles)) {
            if (key === 'Other') continue;
            if (lower.includes(key.toLowerCase()) || key.toLowerCase().includes(lower)) {
                return meta;
            }
        }
        return roles['Other'] || { skills: [], keywords: [], summary_samples: [], objective_samples: [], section_tips: '' };
    }

    function setByPath(obj, path, value) {
        const parts = path.split('.');
        let curr = obj;
        for (let i = 0; i < parts.length - 1; i++) {
            if (!curr[parts[i]] || typeof curr[parts[i]] !== 'object') curr[parts[i]] = {};
            curr = curr[parts[i]];
        }
        curr[parts[parts.length - 1]] = value;
    }

    function getByPath(obj, path) {
        return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : ''), obj);
    }

    function saveLocalDraft() {
        if (boot.loadedFromDb) return;
        try {
            const snapshot = deepClone(state);
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(snapshot));
        } catch (e) { /* Ignore quota errors */ }
    }

    function loadInitialState() {
        if (!boot.loadedFromDb) {
            try {
                const rawDraft = localStorage.getItem(DRAFT_STORAGE_KEY);
                if (rawDraft) {
                    const parsed = JSON.parse(rawDraft);
                    if (parsed && typeof parsed === 'object' && parsed.personal_details) {
                        // For logged-in student without saved id, preserve prefill if draft fields are empty
                        state = { ...deepClone(boot.initialResume), ...parsed, id: boot.initialResume.id };
                    }
                }
            } catch (e) { /* Ignore malformed draft */ }
        }
        syncFormFromState();
    }

    function syncFormFromState() {
        document.querySelectorAll('.js-field, .js-smart-text[data-path]').forEach((el) => {
            const path = el.getAttribute('data-path');
            if (path) {
                el.value = getByPath(state, path) || '';
            }
        });

        // Job Role select vs Custom
        const roles = boot.jobRoles || {};
        if (targetJobRoleEl) {
            if (roles[state.target_job_role]) {
                targetJobRoleEl.value = state.target_job_role;
                if (customJobRoleWrap) customJobRoleWrap.classList.add('d-none');
            } else if (state.target_job_role) {
                targetJobRoleEl.value = 'Other';
                if (customJobRoleWrap) customJobRoleWrap.classList.remove('d-none');
                if (customJobRoleEl) customJobRoleEl.value = state.custom_job_role || state.target_job_role;
            }
        }

        if (templateSelector) {
            templateSelector.value = (boot.templates && boot.templates[state.selected_template]) ? state.selected_template : 'classic';
        }
        if (resumeTitleInput) {
            resumeTitleInput.value = state.resume_title || 'My ATS Resume';
        }
        if (includePhotoToggle) {
            includePhotoToggle.checked = Boolean(state.include_photo);
            if (photoUploadWrap) photoUploadWrap.classList.toggle('d-none', !includePhotoToggle.checked);
            if (clearPhotoBtn) clearPhotoBtn.classList.toggle('d-none', !photoPreviewUrl);
        }

        updateRoleGuidance();
        renderEducationCards();
        renderSkillsSection();
        renderExperienceCards();
        renderProjectCards();
        renderCertificationCards();
        updateAllLiveViews();
    }

    // Step Navigation
    function goToStep(stepNum) {
        currentStep = Math.max(1, Math.min(8, stepNum));
        stepSections.forEach((sec) => {
            sec.classList.toggle('d-none', Number(sec.getAttribute('data-step')) !== currentStep);
        });
        stepPills.forEach((pill) => {
            pill.classList.toggle('active', Number(pill.getAttribute('data-step')) === currentStep);
        });
        if (prevBtn) prevBtn.disabled = (currentStep === 1);
        if (nextBtn) {
            nextBtn.classList.toggle('d-none', currentStep === 8);
        }
    }

    stepPills.forEach((pill) => {
        pill.addEventListener('click', () => goToStep(Number(pill.getAttribute('data-step'))));
    });
    if (prevBtn) prevBtn.addEventListener('click', () => goToStep(currentStep - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => goToStep(currentStep + 1));

    // Mobile & Desktop Right View Switching
    function switchRightView(tabName) {
        const showAts = (tabName === 'ats');
        rightTabBtns.forEach((btn) => btn.classList.toggle('active', btn.getAttribute('data-tab') === tabName));
        if (window.innerWidth >= 992) {
            if (editorPane) editorPane.classList.remove('d-none');
            if (previewPane) previewPane.classList.toggle('d-none', showAts);
            if (atsPane) atsPane.classList.toggle('d-none', !showAts);
        }
    }

    rightTabBtns.forEach((btn) => {
        btn.addEventListener('click', () => switchRightView(btn.getAttribute('data-tab')));
    });

    function switchMobilePane(paneName) {
        mobilePaneBtns.forEach((btn) => btn.classList.toggle('active', btn.getAttribute('data-pane') === paneName));
        if (window.innerWidth < 992) {
            if (editorPane) editorPane.classList.toggle('d-none', paneName !== 'editor');
            if (previewPane) previewPane.classList.toggle('d-none', paneName !== 'preview');
            if (atsPane) atsPane.classList.toggle('d-none', paneName !== 'ats');
        }
    }

    mobilePaneBtns.forEach((btn) => {
        btn.addEventListener('click', () => switchMobilePane(btn.getAttribute('data-pane')));
    });

    document.querySelectorAll('.js-edit-resume-btn').forEach((btn) => {
        btn.addEventListener('click', () => switchMobilePane('editor'));
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            const activeTabBtn = document.querySelector('.js-right-tab-btn.active');
            switchRightView(activeTabBtn ? activeTabBtn.getAttribute('data-tab') : 'preview');
        } else {
            const activeMob = document.querySelector('.js-mobile-pane-btn.active');
            switchMobilePane(activeMob ? activeMob.getAttribute('data-pane') : 'editor');
        }
    });

    // Basic scalar fields
    document.querySelectorAll('.js-field, .js-smart-text[data-path]').forEach((el) => {
        el.addEventListener('input', () => {
            const path = el.getAttribute('data-path');
            if (path) {
                setByPath(state, path, el.value);
                updateAllLiveViews();
                saveLocalDraft();
            }
        });
    });

    // Target Role Selection & Samples
    function updateRoleGuidance() {
        const effRole = getEffectiveRole();
        state.target_job_role = effRole;
        const meta = getRoleMeta(effRole);

        const tipsEl = document.getElementById('roleSectionTipsText');
        const sampleBtns = document.getElementById('roleSampleButtons');
        if (tipsEl) tipsEl.textContent = meta.section_tips || '';

        if (sampleBtns) {
            sampleBtns.innerHTML = '';
            (meta.summary_samples || []).forEach((sample, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-aits-card btn-sm rounded-pill px-3 extra-small fw-semibold';
                btn.innerHTML = `<i class="bi bi-magic me-1" aria-hidden="true"></i>Use Summary Sample ${idx + 1}`;
                btn.addEventListener('click', () => {
                    const summaryEl = document.getElementById('profSummaryInput');
                    if (summaryEl) {
                        summaryEl.value = sample;
                        state.professional_summary.summary = sample;
                        updateAllLiveViews();
                        saveLocalDraft();
                    }
                });
                sampleBtns.appendChild(btn);
            });
        }

        if (skillRoleHeading) skillRoleHeading.textContent = effRole;
        renderSuggestedSkills();
    }

    if (targetJobRoleEl) {
        targetJobRoleEl.addEventListener('change', () => {
            const val = targetJobRoleEl.value;
            if (customJobRoleWrap) customJobRoleWrap.classList.toggle('d-none', val !== 'Other');
            state.target_job_role = getEffectiveRole();
            updateRoleGuidance();
            updateAllLiveViews();
            saveLocalDraft();
        });
    }

    if (customJobRoleEl) {
        customJobRoleEl.addEventListener('input', () => {
            state.custom_job_role = customJobRoleEl.value.trim();
            state.target_job_role = getEffectiveRole();
            updateRoleGuidance();
            updateAllLiveViews();
            saveLocalDraft();
        });
    }

    const insertObjBtn = document.getElementById('insertObjectiveSampleBtn');
    if (insertObjBtn) {
        insertObjBtn.addEventListener('click', () => {
            const meta = getRoleMeta(getEffectiveRole());
            const samples = meta.objective_samples || [];
            if (samples.length > 0) {
                const objEl = document.getElementById('careerObjectiveInput');
                if (objEl) {
                    objEl.value = samples[0];
                    state.professional_summary.objective = samples[0];
                    updateAllLiveViews();
                    saveLocalDraft();
                }
            }
        });
    }

    // Photo Toggle & Upload
    if (includePhotoToggle) {
        includePhotoToggle.addEventListener('change', () => {
            state.include_photo = includePhotoToggle.checked;
            if (photoUploadWrap) photoUploadWrap.classList.toggle('d-none', !state.include_photo);
            updateAllLiveViews();
            saveLocalDraft();
        });
    }

    if (profilePhotoInput) {
        profilePhotoInput.addEventListener('change', () => {
            const file = profilePhotoInput.files && profilePhotoInput.files[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                showAlert('warning', 'Only JPG or PNG profile photos are allowed.');
                profilePhotoInput.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                showAlert('warning', 'Profile photo must be 2 MB or smaller.');
                profilePhotoInput.value = '';
                return;
            }
            photoFileObject = file;
            const reader = new FileReader();
            reader.onload = (ev) => {
                photoPreviewUrl = String(ev.target?.result || '');
                if (clearPhotoBtn) clearPhotoBtn.classList.remove('d-none');
                updateAllLiveViews();
            };
            reader.readAsDataURL(file);
        });
    }

    if (clearPhotoBtn) {
        clearPhotoBtn.addEventListener('click', () => {
            photoFileObject = null;
            photoPreviewUrl = '';
            state.photo_path = null;
            if (profilePhotoInput) profilePhotoInput.value = '';
            clearPhotoBtn.classList.add('d-none');
            updateAllLiveViews();
            saveLocalDraft();
        });
    }

    // Template Selector
    if (templateSelector) {
        templateSelector.addEventListener('change', () => {
            state.selected_template = templateSelector.value;
            updateTemplateHint();
            updateAllLiveViews();
            saveLocalDraft();
        });
    }

    function updateTemplateHint() {
        const tpl = (boot.templates && boot.templates[state.selected_template]) || null;
        if (templateMetaHint && tpl) {
            templateMetaHint.innerHTML = `<span class="badge rounded-pill bg-primary-subtle text-primary me-1">${esc(tpl.badge)}</span> ${esc(tpl.description)}`;
        }
    }

    // =========================================================================
    // SMART FIELD SUGGESTIONS ENGINE (Real-Time, Truthful, Role-Aware)
    // =========================================================================
    const PHRASE_RULES = [
        {
            id: 'worked_website',
            regex: /\b(worked on|made|built|did|created)\s+(a\s+|an\s+|the\s+)?website\b/i,
            suggestion: 'Developed and maintained a responsive website using HTML, CSS and JavaScript.',
        },
        {
            id: 'know_php_mysql',
            regex: /\b(know|learned|did|worked on|using)\s+php(\s+and\s+|\s*&\s*|\s+)mysql\b/i,
            suggestion: 'Developed database-driven web applications using PHP and MySQL.',
        },
        {
            id: 'good_communication',
            regex: /\b(good|strong|nice)\s+communication(\s+skills?)?\b/i,
            suggestion: 'Demonstrated effective verbal and written communication skills while collaborating with team members.',
        },
        {
            id: 'python_work',
            regex: /\b(know|worked on|learned|did)\s+python\b/i,
            suggestion: 'Built modular Python scripts and utilities utilizing clean functions, object-oriented principles, and file handling.',
        },
        {
            id: 'java_work',
            regex: /\b(know|worked on|learned|did)\s+java\b/i,
            suggestion: 'Developed object-oriented software modules in Core Java following structured problem-solving and debugging practices.',
        },
        {
            id: 'data_entry_work',
            regex: /\b(did|worked on|know)\s+(data\s+entry|typing|excel)\b/i,
            suggestion: 'Executed accurate data entry, spreadsheet organization, and record verification using MS Excel and structured office tools.',
        },
        {
            id: 'ms_office_work',
            regex: /\b(know|using|good at)\s+ms\s+office\b/i,
            suggestion: 'Prepared formatted reports, spreadsheets, and structured presentations using MS Word, MS Excel, and MS PowerPoint.',
        },
        {
            id: 'testing_work',
            regex: /\b(did|worked on|know)\s+(manual\s+)?testing\b/i,
            suggestion: 'Designed structured test cases, executed functional verification, and documented reproducible defect reports.',
        },
        {
            id: 'team_work',
            regex: /\b(good\s+team\s*work|team\s+player|worked\s+in\s+team)\b/i,
            suggestion: 'Collaborated effectively within cross-functional project teams to meet scheduled milestones and deliverables.',
        },
        {
            id: 'problem_solving',
            regex: /\b(good\s+problem\s+solving|solve\s+problems)\b/i,
            suggestion: 'Applied systematic analytical and debugging skills to identify root causes and resolve technical issues cleanly.',
        },
    ];

    function attachSmartSuggestionListener(textareaEl, slotEl, onAcceptCallback) {
        if (!textareaEl || !slotEl) return;

        const evaluate = () => {
            const text = textareaEl.value.trim();
            if (text.length < 6) {
                slotEl.innerHTML = '';
                return;
            }

            let match = null;
            for (const rule of PHRASE_RULES) {
                const key = `${textareaEl.id || textareaEl.getAttribute('data-field-type')}_${rule.id}`;
                if (dismissedSuggestions.has(key)) continue;
                if (rule.regex.test(text) && text.toLowerCase() !== rule.suggestion.toLowerCase()) {
                    match = { key, text: rule.suggestion };
                    break;
                }
            }

            if (!match) {
                slotEl.innerHTML = '';
                return;
            }

            slotEl.innerHTML = `
                <div class="aits-smart-box p-2 px-3 rounded-3 border border-primary-subtle">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="extra-small">
                            <span class="fw-bold text-royal d-block mb-1">
                                <i class="bi bi-stars me-1" aria-hidden="true"></i>ATS Phrasing Suggestion (${esc(getEffectiveRole())})
                            </span>
                            <span class="text-navy">"${esc(match.text)}"</span>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <button type="button" class="btn btn-aits-primary btn-sm py-0 px-2 extra-small js-accept-sug">Accept</button>
                            <button type="button" class="btn btn-aits-card btn-sm py-0 px-2 extra-small js-edit-sug">Edit</button>
                            <button type="button" class="btn btn-link btn-sm py-0 px-1 extra-small text-muted text-decoration-none js-ignore-sug" title="Ignore">Ignore</button>
                        </div>
                    </div>
                </div>`;

            slotEl.querySelector('.js-accept-sug').addEventListener('click', () => {
                textareaEl.value = match.text;
                onAcceptCallback(match.text);
                slotEl.innerHTML = '';
            });
            slotEl.querySelector('.js-edit-sug').addEventListener('click', () => {
                textareaEl.value = match.text;
                onAcceptCallback(match.text);
                textareaEl.focus();
                slotEl.innerHTML = '';
            });
            slotEl.querySelector('.js-ignore-sug').addEventListener('click', () => {
                dismissedSuggestions.add(match.key);
                slotEl.innerHTML = '';
            });
        };

        textareaEl.addEventListener('input', evaluate);
    }

    document.querySelectorAll('.js-smart-text').forEach((ta) => {
        const slot = ta.parentElement ? ta.parentElement.querySelector('.js-smart-suggestion-slot') : null;
        const path = ta.getAttribute('data-path');
        attachSmartSuggestionListener(ta, slot, (acceptedVal) => {
            if (path) {
                setByPath(state, path, acceptedVal);
                updateAllLiveViews();
                saveLocalDraft();
            }
        });
    });

    // =========================================================================
    // REPEATABLE SECTIONS: EDUCATION, EXPERIENCE, PROJECTS, CERTIFICATIONS
    // =========================================================================
    function renderEducationCards() {
        if (!educationList) return;
        educationList.innerHTML = '';
        state.education_data.forEach((edu, idx) => {
            const card = document.createElement('div');
            card.className = 'p-3 rounded-3 aits-bg-soft border position-relative';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="extra-small fw-bold text-royal text-uppercase">Education #${idx + 1}</span>
                    ${state.education_data.length > 1 ? `<button type="button" class="btn btn-link btn-sm text-danger p-0 extra-small text-decoration-none js-remove-edu"><i class="bi bi-trash me-1"></i>Remove</button>` : ''}
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Qualification</label>
                        <input type="text" class="form-control form-control-sm aits-input js-edu-inp" data-k="qualification" value="${esc(edu.qualification)}" placeholder="e.g. Graduation / HSC / Diploma">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Course / Degree</label>
                        <input type="text" class="form-control form-control-sm aits-input js-edu-inp" data-k="degree" value="${esc(edu.degree)}" placeholder="e.g. B.Sc. Computer Science / MCA">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">College / University</label>
                        <input type="text" class="form-control form-control-sm aits-input js-edu-inp" data-k="institution" value="${esc(edu.institution)}" placeholder="e.g. Savitribai Phule Pune University">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Passing Year</label>
                        <input type="text" class="form-control form-control-sm aits-input js-edu-inp" data-k="passing_year" value="${esc(edu.passing_year)}" placeholder="e.g. 2026">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Percentage / CGPA</label>
                        <input type="text" class="form-control form-control-sm aits-input js-edu-inp" data-k="grade" value="${esc(edu.grade)}" placeholder="e.g. 8.4 CGPA / 78%">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Specialization</label>
                        <input type="text" class="form-control form-control-sm aits-input js-edu-inp" data-k="specialization" value="${esc(edu.specialization)}" placeholder="e.g. Computer Applications">
                    </div>
                </div>`;

            card.querySelectorAll('.js-edu-inp').forEach((inp) => {
                inp.addEventListener('input', () => {
                    state.education_data[idx][inp.getAttribute('data-k')] = inp.value;
                    updateAllLiveViews();
                    saveLocalDraft();
                });
            });
            const remBtn = card.querySelector('.js-remove-edu');
            if (remBtn) {
                remBtn.addEventListener('click', () => {
                    state.education_data.splice(idx, 1);
                    renderEducationCards();
                    updateAllLiveViews();
                    saveLocalDraft();
                });
            }
            educationList.appendChild(card);
        });
    }

    const addEduBtn = document.getElementById('addEducationBtn');
    if (addEduBtn) {
        addEduBtn.addEventListener('click', () => {
            if (state.education_data.length >= 10) return;
            state.education_data.push({ qualification: '', degree: '', institution: '', passing_year: '', grade: '', specialization: '' });
            renderEducationCards();
            saveLocalDraft();
        });
    }

    function renderExperienceCards() {
        if (!experienceList) return;
        experienceList.innerHTML = '';
        if (state.experience_data.length === 0) {
            experienceList.innerHTML = `<div class="p-3 rounded-3 aits-bg-soft border text-center small text-secondary">No experience or internship added yet. Click <strong>Add Experience</strong> above to include internships or work history.</div>`;
            return;
        }
        state.experience_data.forEach((exp, idx) => {
            const card = document.createElement('div');
            card.className = 'p-3 rounded-3 aits-bg-soft border';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="extra-small fw-bold text-royal text-uppercase">Experience / Internship #${idx + 1}</span>
                    <button type="button" class="btn btn-link btn-sm text-danger p-0 extra-small text-decoration-none js-remove-exp"><i class="bi bi-trash me-1"></i>Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Company / Organization Name</label>
                        <input type="text" class="form-control form-control-sm aits-input js-exp-inp" data-k="company" value="${esc(exp.company)}" placeholder="e.g. AITS – Atharva IT Services">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Job Title / Role</label>
                        <input type="text" class="form-control form-control-sm aits-input js-exp-inp" data-k="job_title" value="${esc(exp.job_title)}" placeholder="e.g. Web Development Intern">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Start Date</label>
                        <input type="text" class="form-control form-control-sm aits-input js-exp-inp" data-k="start_date" value="${esc(exp.start_date)}" placeholder="e.g. Jan 2026">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">End Date</label>
                        <input type="text" class="form-control form-control-sm aits-input js-exp-inp js-exp-end" data-k="end_date" value="${esc(exp.is_current ? 'Present' : exp.end_date)}" ${exp.is_current ? 'disabled' : ''} placeholder="e.g. Mar 2026">
                    </div>
                    <div class="col-md-4 d-flex align-items-end pb-1">
                        <div class="form-check">
                            <input class="form-check-input js-exp-curr" type="checkbox" id="expCurr_${idx}" ${exp.is_current ? 'checked' : ''}>
                            <label class="form-check-label extra-small fw-semibold text-navy" for="expCurr_${idx}">Currently Working</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Job Responsibilities (One bullet per line)</label>
                        <textarea rows="3" class="form-control form-control-sm aits-input js-exp-inp js-exp-resp" data-k="responsibilities" placeholder="Worked on responsive web pages, tested APIs, or collaborated with team...">${esc(exp.responsibilities)}</textarea>
                        <div class="js-exp-resp-slot mt-1"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Key Achievements (Optional, truthful only)</label>
                        <textarea rows="2" class="form-control form-control-sm aits-input js-exp-inp js-exp-ach" data-k="achievements" placeholder="e.g. Completed multi-page portal module within project timeline...">${esc(exp.achievements)}</textarea>
                        <div class="js-exp-ach-slot mt-1"></div>
                    </div>
                </div>`;

            card.querySelectorAll('.js-exp-inp').forEach((inp) => {
                inp.addEventListener('input', () => {
                    state.experience_data[idx][inp.getAttribute('data-k')] = inp.value;
                    updateAllLiveViews();
                    saveLocalDraft();
                });
            });
            const currCheck = card.querySelector('.js-exp-curr');
            const endInp = card.querySelector('.js-exp-end');
            currCheck.addEventListener('change', () => {
                state.experience_data[idx].is_current = currCheck.checked;
                if (currCheck.checked) {
                    state.experience_data[idx].end_date = 'Present';
                    endInp.value = 'Present';
                    endInp.disabled = true;
                } else {
                    state.experience_data[idx].end_date = '';
                    endInp.value = '';
                    endInp.disabled = false;
                }
                updateAllLiveViews();
                saveLocalDraft();
            });
            attachSmartSuggestionListener(card.querySelector('.js-exp-resp'), card.querySelector('.js-exp-resp-slot'), (val) => {
                state.experience_data[idx].responsibilities = val;
                updateAllLiveViews();
                saveLocalDraft();
            });
            attachSmartSuggestionListener(card.querySelector('.js-exp-ach'), card.querySelector('.js-exp-ach-slot'), (val) => {
                state.experience_data[idx].achievements = val;
                updateAllLiveViews();
                saveLocalDraft();
            });
            card.querySelector('.js-remove-exp').addEventListener('click', () => {
                state.experience_data.splice(idx, 1);
                renderExperienceCards();
                updateAllLiveViews();
                saveLocalDraft();
            });
            experienceList.appendChild(card);
        });
    }

    const addExpBtn = document.getElementById('addExperienceBtn');
    if (addExpBtn) {
        addExpBtn.addEventListener('click', () => {
            if (state.experience_data.length >= 12) return;
            state.experience_data.push({ company: '', job_title: '', start_date: '', end_date: '', is_current: false, responsibilities: '', achievements: '' });
            renderExperienceCards();
            saveLocalDraft();
        });
    }

    function renderProjectCards() {
        if (!projectsList) return;
        projectsList.innerHTML = '';
        if (state.projects_data.length === 0) {
            projectsList.innerHTML = `<div class="p-3 rounded-3 aits-bg-soft border text-center small text-secondary">No projects added yet. Click <strong>Add Project</strong> above to showcase academic or practical builds.</div>`;
            return;
        }
        state.projects_data.forEach((proj, idx) => {
            const card = document.createElement('div');
            card.className = 'p-3 rounded-3 aits-bg-soft border';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="extra-small fw-bold text-royal text-uppercase">Project #${idx + 1}</span>
                    <button type="button" class="btn btn-link btn-sm text-danger p-0 extra-small text-decoration-none js-remove-proj"><i class="bi bi-trash me-1"></i>Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Project Title</label>
                        <input type="text" class="form-control form-control-sm aits-input js-proj-inp" data-k="title" value="${esc(proj.title)}" placeholder="e.g. Student Management Web Portal">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Technologies Used</label>
                        <input type="text" class="form-control form-control-sm aits-input js-proj-inp" data-k="technologies" value="${esc(proj.technologies)}" placeholder="e.g. HTML5, CSS3, PHP, MySQL">
                    </div>
                    <div class="col-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Project Description</label>
                        <textarea rows="2" class="form-control form-control-sm aits-input js-proj-inp js-proj-desc" data-k="description" placeholder="Describe what the project solves and how you built it...">${esc(proj.description)}</textarea>
                        <div class="js-proj-desc-slot mt-1"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Key Contributions</label>
                        <textarea rows="2" class="form-control form-control-sm aits-input js-proj-inp" data-k="contributions" placeholder="e.g. Implemented database schema, login authentication, and responsive UI...">${esc(proj.contributions)}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Project URL (Optional)</label>
                        <input type="url" class="form-control form-control-sm aits-input js-proj-inp" data-k="url" value="${esc(proj.url)}" placeholder="https://github.com/username/project">
                    </div>
                </div>`;

            card.querySelectorAll('.js-proj-inp').forEach((inp) => {
                inp.addEventListener('input', () => {
                    state.projects_data[idx][inp.getAttribute('data-k')] = inp.value;
                    updateAllLiveViews();
                    saveLocalDraft();
                });
            });
            attachSmartSuggestionListener(card.querySelector('.js-proj-desc'), card.querySelector('.js-proj-desc-slot'), (val) => {
                state.projects_data[idx].description = val;
                updateAllLiveViews();
                saveLocalDraft();
            });
            card.querySelector('.js-remove-proj').addEventListener('click', () => {
                state.projects_data.splice(idx, 1);
                renderProjectCards();
                updateAllLiveViews();
                saveLocalDraft();
            });
            projectsList.appendChild(card);
        });
    }

    const addProjBtn = document.getElementById('addProjectBtn');
    if (addProjBtn) {
        addProjBtn.addEventListener('click', () => {
            if (state.projects_data.length >= 12) return;
            state.projects_data.push({ title: '', technologies: '', description: '', contributions: '', url: '' });
            renderProjectCards();
            saveLocalDraft();
        });
    }

    function renderCertificationCards() {
        if (!certificationsList) return;
        certificationsList.innerHTML = '';
        if (state.certifications_data.length === 0) {
            certificationsList.innerHTML = `<div class="p-3 rounded-3 aits-bg-soft border text-center small text-secondary">No certifications or awards added yet. Click <strong>Add Certification</strong> above if applicable.</div>`;
            return;
        }
        state.certifications_data.forEach((cert, idx) => {
            const card = document.createElement('div');
            card.className = 'p-3 rounded-3 aits-bg-soft border';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="extra-small fw-bold text-royal text-uppercase">Certification / Award #${idx + 1}</span>
                    <button type="button" class="btn btn-link btn-sm text-danger p-0 extra-small text-decoration-none js-remove-cert"><i class="bi bi-trash me-1"></i>Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Certification / Award / Training Name</label>
                        <input type="text" class="form-control form-control-sm aits-input js-cert-inp" data-k="name" value="${esc(cert.name)}" placeholder="e.g. PHP & MySQL Internship Certificate">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Issuing Organization</label>
                        <input type="text" class="form-control form-control-sm aits-input js-cert-inp" data-k="organization" value="${esc(cert.organization)}" placeholder="e.g. AITS – Atharva IT Services">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Completion Date</label>
                        <input type="text" class="form-control form-control-sm aits-input js-cert-inp" data-k="date" value="${esc(cert.date)}" placeholder="e.g. May 2026">
                    </div>
                    <div class="col-12">
                        <label class="form-label extra-small fw-semibold text-navy mb-1">Training / Achievement Notes (Optional)</label>
                        <input type="text" class="form-control form-control-sm aits-input js-cert-inp" data-k="details" value="${esc(cert.details)}" placeholder="Completed guided web project activities and final evaluation...">
                    </div>
                </div>`;

            card.querySelectorAll('.js-cert-inp').forEach((inp) => {
                inp.addEventListener('input', () => {
                    state.certifications_data[idx][inp.getAttribute('data-k')] = inp.value;
                    updateAllLiveViews();
                    saveLocalDraft();
                });
            });
            card.querySelector('.js-remove-cert').addEventListener('click', () => {
                state.certifications_data.splice(idx, 1);
                renderCertificationCards();
                updateAllLiveViews();
                saveLocalDraft();
            });
            certificationsList.appendChild(card);
        });
    }

    const addCertBtn = document.getElementById('addCertificationBtn');
    if (addCertBtn) {
        addCertBtn.addEventListener('click', () => {
            if (state.certifications_data.length >= 15) return;
            state.certifications_data.push({ name: '', organization: '', date: '', details: '' });
            renderCertificationCards();
            saveLocalDraft();
        });
    }

    // =========================================================================
    // SKILLS + AUTOCOMPLETE TYPEAHEAD + ROLE CHIPS
    // =========================================================================
    function addSkill(rawSkill) {
        const clean = String(rawSkill || '').trim().slice(0, 60);
        if (!clean || state.skills_data.length >= 50) return;
        const exists = state.skills_data.some((s) => s.toLowerCase() === clean.toLowerCase());
        if (!exists) {
            state.skills_data.push(clean);
            renderSkillsSection();
            updateAllLiveViews();
            saveLocalDraft();
        }
        if (skillInputBox) skillInputBox.value = '';
        if (skillAutocomplete) skillAutocomplete.classList.add('d-none');
    }

    function renderSkillsSection() {
        if (addedSkillsCount) addedSkillsCount.textContent = String(state.skills_data.length);
        if (addedSkillsContainer) {
            addedSkillsContainer.innerHTML = '';
            if (state.skills_data.length === 0) {
                addedSkillsContainer.innerHTML = '<span class="small text-muted">No skills added yet. Type above or select genuine skills below.</span>';
            } else {
                state.skills_data.forEach((sk, idx) => {
                    const chip = document.createElement('span');
                    chip.className = 'badge rounded-pill bg-primary-subtle text-navy border border-primary-subtle px-3 py-2 d-inline-flex align-items-center gap-2';
                    chip.innerHTML = `<span>${esc(sk)}</span><button type="button" class="btn-close" style="font-size:0.55rem;" aria-label="Remove ${esc(sk)}"></button>`;
                    chip.querySelector('.btn-close').addEventListener('click', () => {
                        state.skills_data.splice(idx, 1);
                        renderSkillsSection();
                        updateAllLiveViews();
                        saveLocalDraft();
                    });
                    addedSkillsContainer.appendChild(chip);
                });
            }
        }
        renderSuggestedSkills();
    }

    function renderSuggestedSkills() {
        if (!suggestedSkillsContainer) return;
        const meta = getRoleMeta(getEffectiveRole());
        const existingLower = new Set(state.skills_data.map((s) => s.toLowerCase()));
        suggestedSkillsContainer.innerHTML = '';
        (meta.skills || []).forEach((sk) => {
            const added = existingLower.has(sk.toLowerCase());
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = added;
            btn.className = added
                ? 'btn btn-sm btn-success rounded-pill px-3 extra-small opacity-75'
                : 'btn btn-sm btn-aits-card rounded-pill px-3 extra-small';
            btn.innerHTML = added ? `<i class="bi bi-check2 me-1"></i>${esc(sk)}` : `+ ${esc(sk)}`;
            btn.addEventListener('click', () => addSkill(sk));
            suggestedSkillsContainer.appendChild(btn);
        });
    }

    if (skillInputBox) {
        skillInputBox.addEventListener('input', () => {
            const q = skillInputBox.value.trim().toLowerCase();
            if (!skillAutocomplete) return;
            if (!q) {
                skillAutocomplete.classList.add('d-none');
                return;
            }
            const roleSkills = (getRoleMeta(getEffectiveRole()).skills || []);
            const combined = Array.from(new Set([...roleSkills, ...(boot.skillPool || [])]));
            const matches = combined
                .filter((sk) => sk.toLowerCase().includes(q) && !state.skills_data.some((s) => s.toLowerCase() === sk.toLowerCase()))
                .slice(0, 8);

            if (matches.length === 0) {
                skillAutocomplete.classList.add('d-none');
                return;
            }
            skillAutocomplete.innerHTML = '';
            matches.forEach((m) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'list-group-item list-group-item-action small py-2';
                item.textContent = m;
                item.addEventListener('click', () => addSkill(m));
                skillAutocomplete.appendChild(item);
            });
            skillAutocomplete.classList.remove('d-none');
        });

        skillInputBox.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                addSkill(skillInputBox.value);
            }
        });
    }
    const addSkillBtn = document.getElementById('addSkillBtn');
    if (addSkillBtn) addSkillBtn.addEventListener('click', () => addSkill(skillInputBox ? skillInputBox.value : ''));

    document.addEventListener('click', (e) => {
        if (skillAutocomplete && skillInputBox && !skillInputBox.contains(e.target) && !skillAutocomplete.contains(e.target)) {
            skillAutocomplete.classList.add('d-none');
        }
    });

    const clearJdBtn = document.getElementById('clearJdBtn');
    if (clearJdBtn) {
        clearJdBtn.addEventListener('click', () => {
            const jdEl = document.getElementById('targetJobDescription');
            if (jdEl) jdEl.value = '';
            state.job_description = '';
            updateAllLiveViews();
            saveLocalDraft();
        });
    }

    // =========================================================================
    // LIVE ATS COMPATIBILITY & JOB DESCRIPTION KEYWORD ENGINE
    // =========================================================================
    function computeAtsAnalysis() {
        const p = state.personal_details || {};
        const s = state.professional_summary || {};
        const role = getEffectiveRole();
        const roleMeta = getRoleMeta(role);

        let score = 0;
        const missing = [];
        const recommendations = [];
        const warnings = [];
        const sections = {};

        // 1. Contact Info (15 pts)
        let cPts = 0;
        if ((p.full_name || '').trim()) cPts += 4; else missing.push('Full Name');
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((p.email || '').trim())) cPts += 4; else missing.push('Valid Email');
        if ((p.mobile || '').replace(/\D+/g, '').length >= 7) cPts += 3; else missing.push('Mobile Number');
        if ((p.location || '').trim()) cPts += 2; else missing.push('City & State');
        if ((p.linkedin || '').trim() || (p.github || '').trim() || (p.portfolio || '').trim()) cPts += 2;
        else recommendations.push('Add a LinkedIn, GitHub, or portfolio profile URL if available.');
        score += cPts;
        sections.contact = { label: 'Contact Info', ok: cPts >= 11 };

        // 2. Summary / Objective (15 pts)
        const sumCombined = `${s.summary || ''} ${s.objective || ''}`.trim();
        let sumPts = 0;
        if (sumCombined.length >= 120) sumPts = 15;
        else if (sumCombined.length >= 50) {
            sumPts = 10;
            recommendations.push('Expand your Professional Summary or Career Objective to 2–3 clear sentences.');
        } else if (sumCombined.length > 0) {
            sumPts = 5;
            recommendations.push('Write a stronger Professional Summary tailored to your selected job role.');
        } else {
            missing.push('Summary / Objective');
            recommendations.push('Add a professional summary or career objective in Step 2.');
        }
        score += sumPts;
        sections.summary = { label: 'Summary / Objective', ok: sumPts >= 10 };

        // 3. Education (15 pts)
        const eduList = (state.education_data || []).filter((e) => (e.degree || e.institution || e.qualification).trim() !== '');
        const eduComplete = eduList.some((e) => (e.degree || '').trim() && (e.institution || '').trim());
        let eduPts = eduComplete ? 15 : (eduList.length > 0 ? 8 : 0);
        if (eduPts === 0) {
            missing.push('Education Details');
            recommendations.push('Add your college/school education details in Step 3.');
        } else if (!eduComplete) {
            recommendations.push('Complete missing degree/course and college name fields in Step 3.');
        }
        score += eduPts;
        sections.education = { label: 'Education', ok: eduComplete };

        // 4. Skills & Keywords (20 pts)
        const skillCount = (state.skills_data || []).length;
        let skillPts = Math.min(14, skillCount * 2);
        if (skillCount < 5) {
            recommendations.push('Add more relevant genuine skills (recommended: 6–12 skills).');
            if (skillCount === 0) missing.push('Skills List');
        }

        const resumeBlob = JSON.stringify(state).toLowerCase();
        const roleKeywords = roleMeta.keywords || [];
        let matchedRoleKw = 0;
        const missingRoleKw = [];
        roleKeywords.forEach((kw) => {
            if (resumeBlob.includes(kw.toLowerCase())) matchedRoleKw++;
            else missingRoleKw.push(kw);
        });
        if (roleKeywords.length > 0) {
            skillPts += Math.round((matchedRoleKw / roleKeywords.length) * 6);
        }
        score += Math.min(20, skillPts);
        sections.skills = { label: 'Technical & Soft Skills', ok: skillCount >= 4 };

        // 5. Experience & Projects (25 pts)
        const expList = (state.experience_data || []).filter((e) => (e.company || e.job_title || e.responsibilities).trim() !== '');
        const projList = (state.projects_data || []).filter((pr) => (pr.title || pr.description || pr.technologies).trim() !== '');
        const hasDesc = expList.some((e) => `${e.responsibilities || ''} ${e.achievements || ''}`.trim().length >= 40)
            || projList.some((pr) => `${pr.description || ''} ${pr.contributions || ''}`.trim().length >= 40);

        let epPts = 0;
        if (expList.length > 0 && projList.length > 0) {
            epPts = hasDesc ? 25 : 18;
        } else if (expList.length > 0 || projList.length > 0) {
            epPts = hasDesc ? 18 : 12;
            if (projList.length === 0) recommendations.push('Add 1–3 projects with technologies used and contributions in Step 6.');
            else recommendations.push('Add internship or work experience details in Step 5 if applicable.');
        } else {
            missing.push('Experience or Projects');
            recommendations.push('Add internship/work experience or project descriptions.');
        }
        if ((expList.length > 0 || projList.length > 0) && !hasDesc) {
            recommendations.push('Add clearer project or job responsibility bullet points.');
        }
        score += epPts;
        sections.expProj = { label: 'Experience / Projects', ok: (expList.length > 0 || projList.length > 0) };

        // 6. Certifications & Additional (10 pts)
        const certList = (state.certifications_data || []).filter((c) => (c.name || c.organization).trim() !== '');
        const add = state.additional_data || {};
        const hasAdd = Boolean((add.languages || '').trim() || (add.volunteer || '').trim());
        if (certList.length > 0) score += 5;
        else recommendations.push('Add training certifications or awards in Step 7 if available.');
        if (hasAdd) score += 5;
        sections.certs = { label: 'Certifications / Extras', ok: (certList.length > 0 || hasAdd) };

        // Formatting Warnings
        const tpl = (boot.templates && boot.templates[state.selected_template]) || { supports_photo: false };
        if (state.include_photo) {
            if (!tpl.supports_photo) {
                warnings.push('Selected template is strictly photo-free for higher ATS safety; your uploaded photo will be excluded.');
            } else {
                warnings.push('Photo enabled: photo-free formatting is generally safer for many automated ATS parsers.');
            }
        }
        expList.forEach((e) => {
            if ((e.responsibilities || '').length > 650 && !(e.responsibilities || '').includes('\n')) {
                warnings.push('A long single paragraph was found in Experience. Break it into bullet lines for cleaner ATS parsing.');
            }
        });

        // Job Description Keyword Match
        const jdText = (state.job_description || '').trim();
        let jdResult = { hasJd: false, matchPct: null, matched: [], missing: [] };
        if (jdText.length >= 15) {
            jdResult = analyzeJobDescription(jdText, resumeBlob);
        }

        const doneCount = Object.values(sections).filter((sItem) => sItem.ok).length;
        const completionPct = Math.round((doneCount / Object.keys(sections).length) * 100);

        return {
            score: Math.min(100, Math.max(0, score)),
            completionPct,
            sections,
            missing,
            missingRoleKw: missingRoleKw.slice(0, 8),
            warnings,
            recommendations: recommendations.slice(0, 7),
            jdResult,
        };
    }

    function analyzeJobDescription(jdText, resumeBlob) {
        const stop = new Set([
            'the', 'and', 'for', 'with', 'that', 'this', 'from', 'are', 'you', 'will', 'your',
            'have', 'has', 'had', 'not', 'but', 'all', 'can', 'our', 'we', 'who', 'any', 'use',
            'using', 'work', 'working', 'role', 'job', 'team', 'years', 'year', 'experience',
            'skills', 'skill', 'ability', 'good', 'strong', 'required', 'preferred', 'candidate',
            'responsibilities', 'requirements', 'knowledge', 'looking', 'must', 'should', 'able',
            'into', 'about', 'other', 'more', 'well', 'such', 'also', 'their', 'they', 'when',
        ]);
        const tokens = jdText.toLowerCase().replace(/[^a-z0-9+#.\-\s]/g, ' ').split(/\s+/);
        const freq = {};
        tokens.forEach((raw) => {
            const tok = raw.replace(/^[.-]+|[.-]+$/g, '');
            if (tok.length < 2 || /^\d+$/.test(tok) || stop.has(tok)) return;
            freq[tok] = (freq[tok] || 0) + 1;
        });

        const top = Object.entries(freq).sort((a, b) => b[1] - a[1]).slice(0, 20).map(([k]) => k);
        const matched = [];
        const missing = [];
        top.forEach((kw) => {
            if (resumeBlob.includes(kw)) matched.push(kw);
            else missing.push(kw);
        });
        const matchPct = top.length > 0 ? Math.round((matched.length / top.length) * 100) : 0;
        return { hasJd: true, matchPct, matched, missing: missing.slice(0, 12) };
    }

    function renderAtsPanel() {
        const res = computeAtsAnalysis();

        const scoreNum = document.getElementById('atsScoreNumber');
        const compPct = document.getElementById('atsCompletionPct');
        const scoreBar = document.getElementById('atsScoreBar');
        if (scoreNum) scoreNum.textContent = String(res.score);
        if (compPct) compPct.textContent = `${res.completionPct}%`;
        document.querySelectorAll('.js-ats-badge-val').forEach((b) => { b.textContent = String(res.score); });

        if (scoreBar) {
            scoreBar.style.width = `${res.score}%`;
            scoreBar.className = 'progress-bar ' + (res.score >= 75 ? 'bg-success' : res.score >= 50 ? 'bg-primary' : 'bg-warning');
        }

        const secGrid = document.getElementById('atsSectionGrid');
        if (secGrid) {
            secGrid.innerHTML = '';
            Object.values(res.sections).forEach((sec) => {
                const col = document.createElement('div');
                col.className = 'col-6';
                col.innerHTML = `
                    <div class="p-2 px-3 rounded-3 border ${sec.ok ? 'bg-success-subtle border-success-subtle' : 'aits-bg-soft'} d-flex align-items-center justify-content-between extra-small">
                        <span class="fw-semibold text-navy">${esc(sec.label)}</span>
                        <i class="bi ${sec.ok ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted'}" aria-hidden="true"></i>
                    </div>`;
                secGrid.appendChild(col);
            });
        }

        const warnBox = document.getElementById('atsWarningsBox');
        const warnList = document.getElementById('atsWarningsList');
        if (warnBox && warnList) {
            warnBox.classList.toggle('d-none', res.warnings.length === 0);
            warnList.innerHTML = res.warnings.map((w) => `<li>${esc(w)}</li>`).join('');
        }

        const missBox = document.getElementById('atsMissingBox');
        const missBadges = document.getElementById('atsMissingBadges');
        if (missBox && missBadges) {
            missBox.classList.toggle('d-none', res.missing.length === 0);
            missBadges.innerHTML = res.missing.map((m) => `<span class="badge rounded-pill text-bg-danger-subtle text-danger border border-danger-subtle">${esc(m)}</span>`).join('');
        }

        const kwBox = document.getElementById('atsRoleKeywordsBox');
        const kwList = document.getElementById('atsRoleKeywordsList');
        if (kwBox && kwList) {
            kwBox.classList.toggle('d-none', res.missingRoleKw.length === 0);
            kwList.innerHTML = res.missingRoleKw.map((k) => `<span class="badge rounded-pill text-bg-light border text-navy">${esc(k)}</span>`).join('');
        }

        const recList = document.getElementById('atsRecommendationsList');
        if (recList) {
            if (res.recommendations.length === 0) {
                recList.innerHTML = '<li class="text-success fw-semibold">Great structure! All major ATS resume sections are covered.</li>';
            } else {
                recList.innerHTML = res.recommendations.map((r) => `<li>${esc(r)}</li>`).join('');
            }
        }

        const jdBadge = document.getElementById('jdMatchBadge');
        const jdEmpty = document.getElementById('jdAnalyzerEmpty');
        const jdRes = document.getElementById('jdAnalyzerResults');
        const jdMatched = document.getElementById('jdMatchedChips');
        const jdMissing = document.getElementById('jdMissingChips');

        if (res.jdResult.hasJd) {
            if (jdBadge) {
                jdBadge.textContent = `${res.jdResult.matchPct}% Match`;
                jdBadge.className = 'badge rounded-pill ' + (res.jdResult.matchPct >= 65 ? 'text-bg-success' : 'text-bg-primary');
            }
            if (jdEmpty) jdEmpty.classList.add('d-none');
            if (jdRes) jdRes.classList.remove('d-none');
            if (jdMatched) {
                jdMatched.innerHTML = res.jdResult.matched.length > 0
                    ? res.jdResult.matched.map((k) => `<span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle">${esc(k)}</span>`).join('')
                    : '<span class="extra-small text-muted">No matching keywords found yet.</span>';
            }
            if (jdMissing) {
                jdMissing.innerHTML = res.jdResult.missing.length > 0
                    ? res.jdResult.missing.map((k) => `<span class="badge rounded-pill text-bg-warning-subtle text-dark border border-warning-subtle">${esc(k)}</span>`).join('')
                    : '<span class="extra-small text-success">All extracted JD keywords matched!</span>';
            }
        } else {
            if (jdBadge) {
                jdBadge.textContent = 'No JD Pasted';
                jdBadge.className = 'badge rounded-pill text-bg-secondary';
            }
            if (jdEmpty) jdEmpty.classList.remove('d-none');
            if (jdRes) jdRes.classList.add('d-none');
        }
    }

    // =========================================================================
    // LIVE ATS RESUME PREVIEW RENDERER (6 SINGLE-COLUMN TEMPLATES)
    // =========================================================================
    function splitLines(txt) {
        return String(txt || '').split(/\n+/).map((l) => l.replace(/^[-*•\s]+/, '').trim()).filter(Boolean);
    }

    function renderLivePreview() {
        if (!liveResumePaper) return;
        const tplKey = state.selected_template || 'classic';
        const tpl = (boot.templates && boot.templates[tplKey]) || boot.templates.classic;
        liveResumePaper.className = `aits-resume-paper aits-tpl-${tplKey}`;

        const p = state.personal_details || {};
        const fullName = (p.full_name || '').trim() || 'YOUR FULL NAME';
        const role = getEffectiveRole();
        const contactItems = [p.email, p.mobile, p.location].map((v) => String(v || '').trim()).filter(Boolean);
        const linkItems = [
            p.linkedin ? `LinkedIn: ${p.linkedin}` : '',
            p.github ? `GitHub: ${p.github}` : '',
            p.portfolio ? `Portfolio: ${p.portfolio}` : '',
        ].filter(Boolean);

        const showPhoto = Boolean(state.include_photo && tpl.supports_photo && photoPreviewUrl);

        let html = `<div class="rp-header ${showPhoto ? 'has-photo' : ''}">
            <div class="rp-header-main">
                <div class="rp-name">${esc(fullName.toUpperCase())}</div>
                ${role ? `<div class="rp-role">${esc(role)}</div>` : ''}
                ${contactItems.length ? `<div class="rp-contact">${esc(contactItems.join('  |  '))}</div>` : ''}
                ${linkItems.length ? `<div class="rp-links">${esc(linkItems.join('  |  '))}</div>` : ''}
            </div>
            ${showPhoto ? `<img src="${esc(photoPreviewUrl)}" alt="Candidate Photo" class="rp-photo">` : ''}
        </div>`;

        const order = tpl.section_order || ['summary', 'experience', 'projects', 'skills', 'education', 'certifications', 'additional'];
        order.forEach((sec) => {
            if (sec === 'summary') {
                const sum = (state.professional_summary?.summary || '').trim();
                const obj = (state.professional_summary?.objective || '').trim();
                if (sum) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Professional Summary</div><p class="rp-para">${esc(sum)}</p></div>`;
                }
                if (obj) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Career Objective</div><p class="rp-para">${esc(obj)}</p></div>`;
                }
            } else if (sec === 'skills') {
                if ((state.skills_data || []).length > 0) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Technical &amp; Professional Skills</div><p class="rp-para">${esc(state.skills_data.join('  |  '))}</p></div>`;
                }
            } else if (sec === 'experience') {
                const list = (state.experience_data || []).filter((e) => (e.company || e.job_title || e.responsibilities || e.achievements).trim() !== '');
                if (list.length > 0) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Work Experience &amp; Internships</div>`;
                    list.forEach((exp) => {
                        const dateStr = [exp.start_date, exp.is_current ? 'Present' : exp.end_date].filter(Boolean).join(' – ');
                        const bullets = splitLines(exp.responsibilities).concat(splitLines(exp.achievements).map((a) => `Achievement: ${a}`));
                        html += `<div class="rp-entry">
                            <div class="rp-entry-head"><strong>${esc(exp.job_title || exp.company)}</strong><span>${esc(dateStr)}</span></div>
                            ${exp.company && exp.job_title ? `<div class="rp-entry-sub">${esc(exp.company)}</div>` : ''}
                            ${bullets.length ? `<ul class="rp-ul">${bullets.map((b) => `<li>${esc(b)}</li>`).join('')}</ul>` : ''}
                        </div>`;
                    });
                    html += `</div>`;
                }
            } else if (sec === 'projects') {
                const list = (state.projects_data || []).filter((pr) => (pr.title || pr.description || pr.technologies).trim() !== '');
                if (list.length > 0) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Projects</div>`;
                    list.forEach((proj) => {
                        const bullets = splitLines(proj.description).concat(splitLines(proj.contributions).map((c) => `Key Contribution: ${c}`));
                        html += `<div class="rp-entry">
                            <div class="rp-entry-head"><strong>${esc(proj.title || 'Project')}</strong></div>
                            ${proj.technologies ? `<div class="rp-entry-sub">Technologies Used: ${esc(proj.technologies)}</div>` : ''}
                            ${bullets.length ? `<ul class="rp-ul">${bullets.map((b) => `<li>${esc(b)}</li>`).join('')}</ul>` : ''}
                            ${proj.url ? `<div class="rp-entry-link">Project Link: ${esc(proj.url)}</div>` : ''}
                        </div>`;
                    });
                    html += `</div>`;
                }
            } else if (sec === 'education') {
                const list = (state.education_data || []).filter((ed) => (ed.degree || ed.institution || ed.qualification).trim() !== '');
                if (list.length > 0) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Education</div>`;
                    list.forEach((edu) => {
                        const title = [edu.degree, edu.specialization].filter(Boolean).join(' – ') || edu.qualification;
                        const sub = [edu.institution, (edu.degree && edu.qualification) ? edu.qualification : '', edu.grade ? `Score/CGPA: ${edu.grade}` : ''].filter(Boolean).join('  |  ');
                        html += `<div class="rp-entry">
                            <div class="rp-entry-head"><strong>${esc(title)}</strong><span>${esc(edu.passing_year || '')}</span></div>
                            ${sub ? `<div class="rp-entry-sub">${esc(sub)}</div>` : ''}
                        </div>`;
                    });
                    html += `</div>`;
                }
            } else if (sec === 'certifications') {
                const list = (state.certifications_data || []).filter((c) => (c.name || c.organization || c.details).trim() !== '');
                if (list.length > 0) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Certifications &amp; Achievements</div>`;
                    list.forEach((cert) => {
                        const title = [cert.name, cert.organization].filter(Boolean).join(' – ');
                        const bullets = splitLines(cert.details);
                        html += `<div class="rp-entry">
                            <div class="rp-entry-head"><strong>${esc(title)}</strong><span>${esc(cert.date || '')}</span></div>
                            ${bullets.length ? `<ul class="rp-ul">${bullets.map((b) => `<li>${esc(b)}</li>`).join('')}</ul>` : ''}
                        </div>`;
                    });
                    html += `</div>`;
                }
            } else if (sec === 'additional') {
                const add = state.additional_data || {};
                const lines = [];
                if ((add.languages || '').trim()) lines.push(`Languages Known: ${add.languages.trim()}`);
                if ((add.volunteer || '').trim()) lines.push(`Volunteer Experience: ${add.volunteer.trim()}`);
                if ((add.hobbies || '').trim()) lines.push(`Interests & Hobbies: ${add.hobbies.trim()}`);
                if ((add.other || '').trim()) lines.push(add.other.trim());
                if (lines.length > 0) {
                    html += `<div class="rp-sec"><div class="rp-sec-title">Additional Information</div><ul class="rp-ul">${lines.map((l) => `<li>${esc(l)}</li>`).join('')}</ul></div>`;
                }
            }
        });

        liveResumePaper.innerHTML = html;
    }

    function renderSpellingAndQualityHints() {
        const box  = document.getElementById('atsLanguageChecksBox');
        const list = document.getElementById('atsLanguageChecksList');
        if (!box || !list) return;

        const hints = [];
        const typoDict = [
            ['experiance', 'experience'], ['recieve', 'receive'], ['managment', 'management'],
            ['responsibilty', 'responsibility'], ['seperate', 'separate'], ['acheivement', 'achievement'],
            ['collabration', 'collaboration'], ['developement', 'development'], ['programing', 'programming'],
            ['langauge', 'language'], ['knowlege', 'knowledge'], ['certifcate', 'certificate'],
        ];

        const textBlocks = [
            state.professional_summary?.summary || '',
            state.professional_summary?.objective || '',
            ...(state.experience_data || []).map((e) => `${e.responsibilities || ''} ${e.achievements || ''}`),
            ...(state.projects_data || []).map((p) => `${p.description || ''} ${p.contributions || ''}`),
        ];
        const joined = textBlocks.join(' ');
        const lower  = joined.toLowerCase();

        typoDict.forEach(([wrong, right]) => {
            if (new RegExp(`\\b${wrong}\\b`, 'i').test(lower)) {
                hints.push(`Possible spelling typo "${wrong}" detected — consider "${right}".`);
            }
        });

        if (/\s{2,}/.test(joined)) {
            hints.push('Extra consecutive spaces detected in descriptions; clean spacing improves readability.');
        }

        const weakExp = (state.experience_data || []).some((e) => (e.company || e.job_title) && String(e.responsibilities || '').trim().length < 25);
        if (weakExp) {
            hints.push('One or more Work Experience / Internship entries have short or missing descriptions. Add specific tasks or technologies you worked on.');
        }

        const weakProj = (state.projects_data || []).some((p) => p.title && String(p.description || '').trim().length < 25);
        if (weakProj) {
            hints.push('One or more Projects lack a detailed description explaining your role and tools used.');
        }

        box.classList.toggle('d-none', hints.length === 0);
        list.innerHTML = hints.map((h) => `<li>${esc(h)}</li>`).join('');
    }

    function updateAllLiveViews() {
        renderLivePreview();
        renderAtsPanel();
        renderSpellingAndQualityHints();
    }

    // =========================================================================
    // PDF GENERATION (TRUE A4 TEXT PDF VIA resume-pdf.php)
    // =========================================================================
    async function requestPdfExport(mode) {
        hideAlert();
        const fd = new FormData();
        fd.append('csrf_token', boot.csrfToken);
        fd.append('pdf_mode', mode);
        if (resumeTitleInput) state.resume_title = resumeTitleInput.value.trim() || state.resume_title;
        state.target_job_role = getEffectiveRole();
        fd.append('resume_json', JSON.stringify(state));
        if (state.include_photo && photoFileObject) {
            fd.append('profile_photo', photoFileObject);
        }

        const btns = document.querySelectorAll('.js-generate-pdf-btn, .js-preview-pdf-btn');
        btns.forEach((b) => { b.disabled = true; });

        try {
            const resp = await fetch('resume-pdf.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'fetch' },
                body: fd,
            });

            const ctype = resp.headers.get('Content-Type') || '';
            if (!resp.ok || ctype.includes('application/json')) {
                let errData = { message: 'Please complete the required fields first.', errors: [] };
                try { errData = await resp.json(); } catch (e) { /* Ignore */ }
                showAlert('danger', errData.message || 'Unable to generate PDF.', errData.errors || []);
                if (window.innerWidth < 992) switchMobilePane('editor');
                return;
            }

            const blob = await resp.blob();
            const blobUrl = URL.createObjectURL(blob);
            const disp = resp.headers.get('Content-Disposition') || '';
            const match = disp.match(/filename="([^"]+)"/i);
            const filename = match ? match[1] : 'AITS_Resume.pdf';

            if (mode === 'preview') {
                window.open(blobUrl, '_blank', 'noopener');
            } else {
                const a = document.createElement('a');
                a.href = blobUrl;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
            }
            setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
        } catch (err) {
            showAlert('danger', 'Network error while generating your resume PDF. Please try again.');
        } finally {
            btns.forEach((b) => { b.disabled = false; });
        }
    }

    document.querySelectorAll('.js-generate-pdf-btn').forEach((b) => {
        b.addEventListener('click', () => requestPdfExport('download'));
    });
    document.querySelectorAll('.js-preview-pdf-btn').forEach((b) => {
        b.addEventListener('click', () => requestPdfExport('preview'));
    });

    // =========================================================================
    // LOGGED-IN STUDENT SAVE / VERSION MANAGEMENT
    // =========================================================================
    async function saveToStudentAccount(actionType) {
        if (!boot.isStudent) return;
        hideAlert();

        const fd = new FormData();
        fd.append('csrf_token', boot.csrfToken);
        fd.append('builder_action', actionType);
        state.resume_title = (resumeTitleInput && resumeTitleInput.value.trim()) ? resumeTitleInput.value.trim() : `${getEffectiveRole()} Resume`;
        state.target_job_role = getEffectiveRole();
        fd.append('resume_json', JSON.stringify(state));
        if (state.include_photo && photoFileObject) {
            fd.append('profile_photo', photoFileObject);
        }

        if (saveResumeBtn) saveResumeBtn.disabled = true;
        if (saveAsNewBtn) saveAsNewBtn.disabled = true;

        try {
            const resp = await fetch('resume-builder.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'fetch',
                },
                body: fd,
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                showAlert('danger', data.message || 'Unable to save resume right now.');
                return;
            }

            state.id = data.resume_id;
            if (data.photo_path) {
                state.photo_path = data.photo_path;
                photoPreviewUrl = `resume-photo.php?resume_id=${encodeURIComponent(state.id)}&t=${Date.now()}`;
                photoFileObject = null;
            }
            const hiddenIdEl = document.getElementById('resumeRecordId');
            if (hiddenIdEl) hiddenIdEl.value = String(state.id);

            if (savedSwitcher && Array.isArray(data.saved_resumes)) {
                savedSwitcher.innerHTML = '<option value="">-- New / Current Draft --</option>';
                data.saved_resumes.forEach((sr) => {
                    const opt = document.createElement('option');
                    opt.value = String(sr.id);
                    opt.textContent = `${sr.resume_title} (${sr.target_job_role} • ATS ${sr.ats_score_snapshot})`;
                    if (Number(sr.id) === Number(state.id)) opt.selected = true;
                    savedSwitcher.appendChild(opt);
                });
            }

            localStorage.removeItem(DRAFT_STORAGE_KEY);
            showAlert('success', data.message);
        } catch (err) {
            showAlert('danger', 'Unable to connect while saving your resume. Please try again.');
        } finally {
            if (saveResumeBtn) saveResumeBtn.disabled = false;
            if (saveAsNewBtn) saveAsNewBtn.disabled = false;
        }
    }

    if (saveResumeBtn) saveResumeBtn.addEventListener('click', () => saveToStudentAccount('save_resume'));
    if (saveAsNewBtn) saveAsNewBtn.addEventListener('click', () => saveToStudentAccount('save_as_new'));

    if (savedSwitcher) {
        savedSwitcher.addEventListener('change', () => {
            const val = savedSwitcher.value;
            if (val) {
                window.location.href = `resume-builder.php?resume_id=${encodeURIComponent(val)}`;
            } else {
                window.location.href = 'resume-builder.php';
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            localStorage.removeItem(DRAFT_STORAGE_KEY);
            state = deepClone(boot.initialResume);
            state.id = null;
            photoFileObject = null;
            photoPreviewUrl = '';
            syncFormFromState();
            goToStep(1);
            showAlert('info', 'Resume draft reset.');
        });
    }

    // =========================================================================
    // UPLOAD EXISTING RESUME, EXTRACT, REVIEW & SAFE AUTO-FILL
    // =========================================================================
    const optManualBtn      = document.getElementById('optManualBtn');
    const optUploadBtn      = document.getElementById('optUploadBtn');
    const uploadSection     = document.getElementById('resumeUploadSection');
    const dropZone          = document.getElementById('resumeDropZone');
    const uploadInput       = document.getElementById('resumeUploadInput');
    const browseBtn         = document.getElementById('resumeFileBrowseBtn');
    const removeFileBtn     = document.getElementById('removeUploadedFileBtn');
    const replaceFileBtn    = document.getElementById('replaceUploadedFileBtn');
    const selectedMeta      = document.getElementById('selectedUploadMeta');
    const progressWrap      = document.getElementById('resumeUploadProgressWrap');
    const progressBar       = document.getElementById('resumeUploadProgressBar');
    const progressPctText   = document.getElementById('resumeUploadPctText');
    const progressStatus    = document.getElementById('resumeUploadStatusText');
    const extractErrBox     = document.getElementById('resumeExtractErrorBox');
    const reviewPanel       = document.getElementById('resumeReviewPanel');
    const reviewMetaText    = document.getElementById('resumeReviewMetaText');
    const limitationsAlert  = document.getElementById('resumeLimitationsAlert');
    const reviewTableBody   = document.getElementById('resumeReviewTableBody');
    const mergePromptBox    = document.getElementById('resumeMergePrompt');

    let extractedReviewItems = [];
    let pendingApplySelectedOnly = false;

    const setMode = (mode) => {
        if (optManualBtn) optManualBtn.classList.toggle('active', mode === 'manual');
        if (optUploadBtn) optUploadBtn.classList.toggle('active', mode === 'upload');
        if (uploadSection) uploadSection.classList.toggle('d-none', mode !== 'upload');
    };

    if (optManualBtn) optManualBtn.addEventListener('click', () => setMode('manual'));
    if (optUploadBtn) optUploadBtn.addEventListener('click', () => setMode('upload'));

    const resetUploadUi = () => {
        if (uploadInput) uploadInput.value = '';
        if (selectedMeta) {
            selectedMeta.classList.add('d-none');
            selectedMeta.textContent = '';
        }
        if (removeFileBtn) removeFileBtn.classList.add('d-none');
        if (progressWrap) progressWrap.classList.add('d-none');
        if (extractErrBox) {
            extractErrBox.classList.add('d-none');
            extractErrBox.innerHTML = '';
        }
        if (reviewPanel) reviewPanel.classList.add('d-none');
        if (mergePromptBox) mergePromptBox.classList.add('d-none');
        extractedReviewItems = [];
    };

    if (dropZone && uploadInput) {
        dropZone.addEventListener('click', (e) => {
            if (e.target.closest('button, label, input')) return;
            uploadInput.click();
        });
        dropZone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                uploadInput.click();
            }
        });
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                handleResumeUploadFile(e.dataTransfer.files[0]);
            }
        });
        uploadInput.addEventListener('change', () => {
            if (uploadInput.files && uploadInput.files[0]) {
                handleResumeUploadFile(uploadInput.files[0]);
            }
        });
    }

    if (removeFileBtn) removeFileBtn.addEventListener('click', (e) => { e.stopPropagation(); resetUploadUi(); });
    if (replaceFileBtn && uploadInput) replaceFileBtn.addEventListener('click', () => uploadInput.click());
    const cancelReviewBtn = document.getElementById('cancelExtractedReviewBtn');
    if (cancelReviewBtn) cancelReviewBtn.addEventListener('click', resetUploadUi);

    function loadExternalScriptOnce(src, globalCheck) {
        if (globalCheck()) return Promise.resolve();
        return new Promise((resolve, reject) => {
            const existing = document.querySelector(`script[src="${src}"]`);
            if (existing) {
                existing.addEventListener('load', () => resolve());
                existing.addEventListener('error', () => reject(new Error('Failed to load script')));
                return;
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => resolve();
            s.onerror = () => reject(new Error(`Unable to load ${src}`));
            document.head.appendChild(s);
        });
    }

    async function extractPdfViaBrowserPdfJs(file) {
        await loadExternalScriptOnce(
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
            () => Boolean(window.pdfjsLib)
        );
        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        const buf = await file.arrayBuffer();
        const pdfDoc = await window.pdfjsLib.getDocument({ data: new Uint8Array(buf) }).promise;
        const pageLines = [];
        const pageLimit = Math.min(pdfDoc.numPages, 6);

        for (let p = 1; p <= pageLimit; p++) {
            const page = await pdfDoc.getPage(p);
            const tc = await page.getTextContent();
            const items = (tc.items || []).filter((it) => String(it.str || '').trim() !== '');
            // Group text items by baseline Y coordinate (descending top-to-bottom), then sort X ascending
            const buckets = [];
            items.forEach((it) => {
                const y = Math.round((it.transform && it.transform[5]) ? it.transform[5] : 0);
                const x = (it.transform && it.transform[4]) ? it.transform[4] : 0;
                let row = buckets.find((b) => Math.abs(b.y - y) <= 3);
                if (!row) {
                    row = { y, parts: [] };
                    buckets.push(row);
                }
                row.parts.push({ x, str: String(it.str) });
            });
            buckets.sort((a, b) => b.y - a.y);
            buckets.forEach((b) => {
                b.parts.sort((a, c) => a.x - c.x);
                const lineStr = b.parts.map((pt) => pt.str).join(' ').replace(/\s+/g, ' ').trim();
                if (lineStr) pageLines.push(lineStr);
            });
        }

        const joined = pageLines.join('\n').trim();
        if (joined.length >= 25) {
            return { text: joined, parser: 'Browser PDF.js Extractor (Text PDF)', limitations: [] };
        }

        // No selectable text found -> Scanned image-only PDF: render pages 1..2 and run local Tesseract.js OCR
        if (progressStatus) progressStatus.textContent = 'Scanned PDF detected — running local browser OCR...';
        await loadExternalScriptOnce(
            'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js',
            () => Boolean(window.Tesseract)
        );
        const ocrTexts = [];
        const ocrPageLimit = Math.min(pdfDoc.numPages, 2);
        for (let p = 1; p <= ocrPageLimit; p++) {
            if (progressStatus) progressStatus.textContent = `Running browser OCR on page ${p} of ${ocrPageLimit}...`;
            const page = await pdfDoc.getPage(p);
            const vp = page.getViewport({ scale: 2.0 });
            const canvas = document.createElement('canvas');
            canvas.width = vp.width;
            canvas.height = vp.height;
            const ctx = canvas.getContext('2d');
            await page.render({ canvasContext: ctx, viewport: vp }).promise;
            const ocrRes = await window.Tesseract.recognize(canvas, 'eng', {
                logger: (m) => {
                    if (m.status === 'recognizing text' && progressBar && progressPctText) {
                        const pct = Math.min(96, Math.max(30, Math.round((m.progress || 0) * 100)));
                        progressBar.style.width = pct + '%';
                        progressPctText.textContent = pct + '%';
                    }
                },
            });
            if (ocrRes?.data?.text) ocrTexts.push(ocrRes.data.text);
        }

        return {
            text: ocrTexts.join('\n').trim(),
            parser: 'Browser Scanned PDF OCR (Tesseract.js)',
            limitations: ['Extracted via local browser OCR on scanned PDF pages—please review spellings carefully.'],
        };
    }

    async function extractImageViaBrowserOcr(file) {
        if (progressStatus) progressStatus.textContent = 'Loading local browser OCR engine...';
        await loadExternalScriptOnce(
            'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js',
            () => Boolean(window.Tesseract)
        );
        const ocrRes = await window.Tesseract.recognize(file, 'eng', {
            logger: (m) => {
                if (m.status === 'recognizing text' && progressBar && progressPctText) {
                    const pct = Math.min(96, Math.max(25, Math.round((m.progress || 0) * 100)));
                    progressBar.style.width = pct + '%';
                    progressPctText.textContent = pct + '%';
                }
            },
        });
        return {
            text: String(ocrRes?.data?.text || '').trim(),
            parser: 'Browser Image OCR (Tesseract.js)',
            limitations: ['Extracted via local browser OCR from uploaded image—please review spellings carefully.'],
        };
    }

    async function submitExtractedTextToServer(fileName, extractedObj) {
        const fd = new FormData();
        fd.append('csrf_token', boot.csrfToken);
        fd.append('action', 'parse_text');
        fd.append('file_name', fileName);
        fd.append('extracted_text', extractedObj.text || '');
        fd.append('parser_used', extractedObj.parser || 'Browser Extractor');
        fd.append('limitations', JSON.stringify(extractedObj.limitations || []));

        const resp = await fetch('resume-extract.php', { method: 'POST', body: fd });
        const data = await resp.json();
        return { ok: resp.ok && data.ok, data };
    }

    function handleResumeUploadFile(file) {
        if (!file) return;
        const maxBytes = 10 * 1024 * 1024;
        if (file.size > maxBytes) {
            if (extractErrBox) {
                extractErrBox.textContent = 'File exceeds 10 MB upload limit. Please select a smaller file.';
                extractErrBox.classList.remove('d-none');
            }
            return;
        }

        if (selectedMeta) {
            selectedMeta.textContent = `Selected: ${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
            selectedMeta.classList.remove('d-none');
        }
        if (removeFileBtn) removeFileBtn.classList.remove('d-none');
        if (extractErrBox) extractErrBox.classList.add('d-none');
        if (reviewPanel) reviewPanel.classList.add('d-none');
        if (mergePromptBox) mergePromptBox.classList.add('d-none');

        if (progressWrap) progressWrap.classList.remove('d-none');
        if (progressBar) {
            progressBar.classList.remove('bg-danger', 'bg-success');
            progressBar.classList.add('bg-primary', 'progress-bar-animated');
            progressBar.style.width = '15%';
        }
        if (progressPctText) progressPctText.textContent = '15%';
        if (progressStatus) progressStatus.textContent = 'Uploading & validating file securely...';

        const fd = new FormData();
        fd.append('csrf_token', boot.csrfToken);
        fd.append('resume_file', file);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'resume-extract.php', true);

        xhr.upload.addEventListener('progress', (ev) => {
            if (ev.lengthComputable && progressBar && progressPctText) {
                const pct = Math.min(70, Math.max(20, Math.round((ev.loaded / ev.total) * 65)));
                progressBar.style.width = pct + '%';
                progressPctText.textContent = pct + '%';
            }
        });

        xhr.addEventListener('load', async () => {
            if (uploadInput) uploadInput.value = '';

            let res = null;
            try {
                res = JSON.parse(xhr.responseText || '{}');
            } catch (e) {
                res = { ok: false, message: 'Unexpected server response while reading resume.' };
            }

            if ((xhr.status < 200 || xhr.status >= 300 || !res.ok) && res.needs_client_fallback) {
                try {
                    if (progressStatus) progressStatus.textContent = 'Switching to local browser PDF/OCR reader...';
                    const extracted = (res.fallback_mode === 'image_ocr')
                        ? await extractImageViaBrowserOcr(file)
                        : await extractPdfViaBrowserPdfJs(file);

                    if (extracted && extracted.text && extracted.text.length >= 20) {
                        const parsedResp = await submitExtractedTextToServer(res.file_name || file.name, extracted);
                        if (parsedResp.ok) {
                            res = parsedResp.data;
                        } else {
                            res = { ok: false, message: parsedResp.data?.message || res.message };
                        }
                    }
                } catch (fallbackErr) {
                    // Keep original honest server error if CDN/browser fallback failed
                }
            }

            if (progressBar) {
                progressBar.classList.remove('progress-bar-animated');
                progressBar.style.width = '100%';
            }
            if (progressPctText) progressPctText.textContent = '100%';

            if (!res || !res.ok) {
                if (progressBar) {
                    progressBar.classList.remove('bg-primary');
                    progressBar.classList.add('bg-danger');
                }
                if (progressStatus) progressStatus.textContent = 'Extraction stopped.';
                if (extractErrBox) {
                    extractErrBox.innerHTML = `<strong>Unable to extract details:</strong> ${esc((res && res.message) || 'Unsupported or unreadable file.')} <div class="extra-small mt-1">You can upload a text-based PDF, DOCX, ODT, RTF, or TXT resume, or click <strong>Option 1: Create New Resume</strong> to enter details manually.</div>`;
                    extractErrBox.classList.remove('d-none');
                }
                return;
            }

            if (progressBar) {
                progressBar.classList.remove('bg-primary');
                progressBar.classList.add('bg-success');
            }
            if (progressStatus) progressStatus.textContent = 'Extraction complete.';

            extractedReviewItems = (res.review_items || []).map((item) => ({
                ...item,
                included: true,
                editedValue: deepClone(item.value),
            }));

            renderReviewScreen(res);
        });

        xhr.addEventListener('error', () => {
            if (uploadInput) uploadInput.value = '';
            if (progressWrap) progressWrap.classList.add('d-none');
            if (extractErrBox) {
                extractErrBox.textContent = 'Network error during resume upload. Please try again.';
                extractErrBox.classList.remove('d-none');
            }
        });

        xhr.send(fd);
    }

    function formatStructuredReviewText(item) {
        const val = item.editedValue;
        if (typeof val === 'string') return val;
        if (item.target_path === 'skills_data' && Array.isArray(val)) return val.join(', ');
        if (item.target_path === 'education_data' && Array.isArray(val)) {
            return val.map((e) => [e.degree || e.qualification, e.institution, e.passing_year, e.grade].filter(Boolean).join(' | ')).join('\n');
        }
        if (item.target_path === 'experience_data' && Array.isArray(val)) {
            return val.map((ex) => `${ex.job_title || 'Role'}${ex.company ? ' @ ' + ex.company : ''} (${[ex.start_date, ex.end_date].filter(Boolean).join(' - ')})\n${ex.responsibilities || ''}`).join('\n---\n');
        }
        if (item.target_path === 'projects_data' && Array.isArray(val)) {
            return val.map((pr) => `${pr.title || 'Project'}${pr.technologies ? ' [' + pr.technologies + ']' : ''}\n${pr.description || ''}`).join('\n---\n');
        }
        if (item.target_path === 'certifications_data' && Array.isArray(val)) {
            return val.map((c) => [c.name, c.organization, c.date].filter(Boolean).join(' – ')).join('\n');
        }
        return JSON.stringify(val);
    }

    function parseEditedReviewText(item, rawStr) {
        const str = String(rawStr || '').trim();
        if (typeof item.value === 'string') return str;
        if (item.target_path === 'skills_data') {
            return str.split(/[,|\n]+/).map((s) => s.trim()).filter(Boolean);
        }
        if (item.target_path === 'education_data') {
            return str.split(/\n+/).filter(Boolean).map((line) => {
                const parts = line.split('|').map((p) => p.trim());
                return {
                    qualification: '',
                    degree: parts[0] || '',
                    institution: parts[1] || '',
                    passing_year: parts[2] || '',
                    grade: parts[3] || '',
                    specialization: '',
                };
            });
        }
        if (item.target_path === 'experience_data') {
            return str.split(/\n---\n/).filter(Boolean).map((blk) => {
                const lines = blk.split('\n');
                const head = lines.shift() || '';
                const m = head.match(/^(.+?)(?:\s*@\s*(.+?))?(?:\s*\(([^)]+)\))?$/);
                const span = m && m[3] ? m[3].split(/\s*-\s*/) : [];
                return {
                    job_title: m ? m[1].trim() : head,
                    company: m && m[2] ? m[2].trim() : '',
                    start_date: span[0] || '',
                    end_date: span[1] || '',
                    is_current: /present|current/i.test(span[1] || ''),
                    responsibilities: lines.join('\n').trim(),
                    achievements: '',
                };
            });
        }
        if (item.target_path === 'projects_data') {
            return str.split(/\n---\n/).filter(Boolean).map((blk) => {
                const lines = blk.split('\n');
                const head = lines.shift() || '';
                const m = head.match(/^(.+?)(?:\s*\[([^\]]+)\])?$/);
                return {
                    title: m ? m[1].trim() : head,
                    technologies: m && m[2] ? m[2].trim() : '',
                    description: lines.join('\n').trim(),
                    contributions: '',
                    url: '',
                };
            });
        }
        if (item.target_path === 'certifications_data') {
            return str.split(/\n+/).filter(Boolean).map((line) => {
                const parts = line.split(/\s*[–-]\s*/);
                return { name: parts[0] || line, organization: parts[1] || '', date: parts[2] || '', details: '' };
            });
        }
        return item.editedValue;
    }

    function renderReviewScreen(res) {
        if (!reviewPanel || !reviewTableBody) return;
        if (reviewMetaText) {
            reviewMetaText.textContent = `File: ${res.file_name} • Parser: ${res.parser_used} • ${extractedReviewItems.length} fields detected (${res.line_count || 0} text lines)`;
        }
        if (limitationsAlert) {
            const lims = res.limitations || [];
            limitationsAlert.classList.toggle('d-none', lims.length === 0);
            limitationsAlert.innerHTML = lims.map((l) => `<div><i class="bi bi-exclamation-triangle me-1"></i>${esc(l)}</div>`).join('');
        }
        const rawExcerptBox = document.getElementById('resumeRawExcerptBox');
        if (rawExcerptBox) {
            rawExcerptBox.textContent = res.raw_excerpt || '';
        }

        reviewTableBody.innerHTML = '';
        extractedReviewItems.forEach((item, idx) => {
            const confBadge = item.confidence === 'High'
                ? 'bg-success-subtle text-success border-success-subtle'
                : (item.confidence === 'Medium' ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-warning-subtle text-dark border-warning-subtle');

            const displayText = formatStructuredReviewText(item);
            const isMulti = displayText.includes('\n') || displayText.length > 75;

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="text-center">
                    <input type="checkbox" class="form-check-input js-rev-check" data-idx="${idx}" ${item.included ? 'checked' : ''} aria-label="Include ${esc(item.label)}">
                </td>
                <td class="fw-semibold text-navy">${esc(item.label)}</td>
                <td><span class="badge rounded-pill border ${confBadge} extra-small">${esc(item.confidence)}</span></td>
                <td>
                    ${isMulti
                        ? `<textarea rows="3" class="form-control form-control-sm aits-input js-rev-edit" data-idx="${idx}">${esc(displayText)}</textarea>`
                        : `<input type="text" class="form-control form-control-sm aits-input js-rev-edit" data-idx="${idx}" value="${esc(displayText)}">`}
                </td>`;

            tr.querySelector('.js-rev-check').addEventListener('change', (e) => {
                extractedReviewItems[idx].included = e.target.checked;
            });
            tr.querySelector('.js-rev-edit').addEventListener('input', (e) => {
                extractedReviewItems[idx].editedValue = parseEditedReviewText(item, e.target.value);
            });
            reviewTableBody.appendChild(tr);
        });

        reviewPanel.classList.remove('d-none');
        reviewPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hasExistingUserContent() {
        const p = state.personal_details || {};
        if ((p.full_name || '').trim() || (p.email || '').trim() || (p.mobile || '').trim() || (p.location || '').trim()) return true;
        if ((state.professional_summary?.summary || '').trim() || (state.professional_summary?.objective || '').trim()) return true;
        if ((state.skills_data || []).length > 0) return true;
        if ((state.experience_data || []).length > 0 || (state.projects_data || []).length > 0) return true;
        return (state.education_data || []).some((e) => (e.degree || e.institution).trim() !== '');
    }

    function applyReviewedFields(mode, selectedOnly) {
        const itemsToApply = selectedOnly
            ? extractedReviewItems.filter((it) => it.included)
            : extractedReviewItems;

        if (itemsToApply.length === 0) {
            showAlert('warning', 'Please select at least one extracted field to apply.');
            return;
        }

        itemsToApply.forEach((item) => {
            const path = item.target_path;
            const val  = deepClone(item.editedValue);
            if (!val || (Array.isArray(val) && val.length === 0)) return;

            if (path.includes('.')) {
                const cur = String(getByPath(state, path) || '').trim();
                if (mode === 'replace' || cur === '') {
                    setByPath(state, path, val);
                }
            } else if (path === 'skills_data' && Array.isArray(val)) {
                if (mode === 'replace') {
                    state.skills_data = val;
                } else {
                    const existing = new Set((state.skills_data || []).map((s) => s.toLowerCase()));
                    val.forEach((s) => {
                        if (!existing.has(s.toLowerCase())) {
                            existing.add(s.toLowerCase());
                            state.skills_data.push(s);
                        }
                    });
                }
            } else if (['education_data', 'experience_data', 'projects_data', 'certifications_data'].includes(path) && Array.isArray(val)) {
                const nonEmptyCur = (state[path] || []).filter((r) => Object.values(r).join('').trim() !== '');
                if (mode === 'replace' || nonEmptyCur.length === 0) {
                    state[path] = val;
                } else {
                    state[path] = nonEmptyCur.concat(val);
                }
            }
        });

        if (state.education_data.length === 0) {
            state.education_data.push({ qualification: '', degree: '', institution: '', passing_year: '', grade: '', specialization: '' });
        }

        syncFormFromState();
        saveLocalDraft();
        if (mergePromptBox) mergePromptBox.classList.add('d-none');
        if (reviewPanel) reviewPanel.classList.add('d-none');
        setMode('manual');
        showAlert('success', `Applied ${itemsToApply.length} extracted section(s) into your Resume Builder. Live preview and Estimated ATS Score have been updated.`);
    }

    function initiateApply(selectedOnly) {
        pendingApplySelectedOnly = selectedOnly;
        if (hasExistingUserContent() && mergePromptBox) {
            mergePromptBox.classList.remove('d-none');
            mergePromptBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            applyReviewedFields('replace', selectedOnly);
        }
    }

    const applyAllBtn  = document.getElementById('applyAllExtractedBtn');
    const applySelBtn  = document.getElementById('applySelectedExtractedBtn');
    const editExtBtn   = document.getElementById('editExtractedInfoBtn');
    const repBtn       = document.getElementById('confirmReplaceBtn');
    const mrgBtn       = document.getElementById('confirmMergeBtn');
    const canApplyBtn  = document.getElementById('confirmCancelApplyBtn');

    if (applyAllBtn) applyAllBtn.addEventListener('click', () => initiateApply(false));
    if (applySelBtn) applySelBtn.addEventListener('click', () => initiateApply(true));
    if (editExtBtn && reviewTableBody) {
        editExtBtn.addEventListener('click', () => {
            const firstInp = reviewTableBody.querySelector('.js-rev-edit');
            if (firstInp) firstInp.focus();
        });
    }
    if (repBtn) repBtn.addEventListener('click', () => applyReviewedFields('replace', pendingApplySelectedOnly));
    if (mrgBtn) mrgBtn.addEventListener('click', () => applyReviewedFields('merge', pendingApplySelectedOnly));
    if (canApplyBtn && mergePromptBox) canApplyBtn.addEventListener('click', () => mergePromptBox.classList.add('d-none'));

    // Boot!
    updateTemplateHint();
    loadInitialState();
    goToStep(1);
});
