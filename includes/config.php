<?php
/**
 * AITS - Atharva IT Services
 * Central Configuration File (Multi-Page Architecture)
 *
 * Update company details, contact information, social links,
 * and program configurations from this single file.
 */

$aitsConfig = [
    'brand' => [
        'short_name'  => 'AITS',
        'full_name'   => 'ATHARVA IT SERVICES',
        'display'     => 'AITS – ATHARVA IT SERVICES',
        'tagline'     => 'Learn. Develop. Achieve.',
        'domain'      => 'aits.atharvacybercafe.store',
        'url'         => 'https://aits.atharvacybercafe.store',
        'copyright'   => '© 2026 AITS – Atharva IT Services. All Rights Reserved.',
        'logo_path'   => 'assets/images/aits-logo-sm.png',
        'logo_lg'     => 'assets/images/aits-logo.png',
        'og_image'    => 'https://aits.atharvacybercafe.store/assets/images/og-cover.jpg',
    ],

    'seo' => [
        'title'       => 'AITS – Atharva IT Services | Practical IT Internships & Technical Training',
        'description' => 'Explore practical IT internship programs, technical skill development, and project-based learning opportunities with AITS – Atharva IT Services. Learn. Develop. Achieve.',
        'keywords'    => 'AITS, Atharva IT Services, IT Internships, Web Development Internship, Python Internship, Java Internship, PHP MySQL, Technical Training, Project-Based Learning',
    ],

    'navigation' => [
        ['key' => 'home',              'label' => 'Home',                     'href' => 'index.php'],
        ['key' => 'internships',       'label' => 'Internships',              'href' => 'internships.php'],
        ['key' => 'training',          'label' => 'Training',                 'href' => 'training.php'],
        ['key' => 'programs',          'label' => 'Our Programs',             'href' => 'programs.php'],
        ['key' => 'academic-services', 'label' => 'Academic & Documentation', 'href' => 'academic-services.php'],
        ['key' => 'resume-builder',    'label' => 'Resume Builder',           'href' => 'resume-builder.php'],
        ['key' => 'web-hosting',       'label' => 'Web Hosting',              'href' => 'web-hosting.php'],
        ['key' => 'digital-services',  'label' => 'Digital Services',         'href' => 'digital-services.php'],
        ['key' => 'contact',           'label' => 'Contact Us',               'href' => 'contact.php'],
        ['key' => 'about',             'label' => 'About Us',                 'href' => 'about.php'],
    ],

    /**
     * Configurable Company Contact Information
     * Update email, phone, location, and social URLs before going live.
     */
    'contact' => [
        'company'      => 'AITS – ATHARVA IT SERVICES',
        'website'      => 'aits.atharvacybercafe.store',
        'website_url'  => 'https://aits.atharvacybercafe.store',
        'email'        => 'atharvastore@atharvacybercafe.store',
        'phone'        => '+91 8767389035',
        'location'     => 'India (Online & Guided Mode)',
        'hours'        => '24 Hours (We solve your problem as soon as possible)',
        'form_enabled' => false,
    ],

    'social' => [
        ['name' => 'LinkedIn',  'icon' => 'bi-linkedin',  'url' => 'https://aits.atharvacybercafe.store'],
        ['name' => 'Instagram', 'icon' => 'bi-instagram', 'url' => 'https://aits.atharvacybercafe.store'],
        ['name' => 'GitHub',    'icon' => 'bi-github',    'url' => 'https://aits.atharvacybercafe.store'],
        ['name' => 'YouTube',   'icon' => 'bi-youtube',   'url' => 'https://aits.atharvacybercafe.store'],
    ],

    /**
     * All 12 Internship Categories
     * Optional fields: 'type' ('Free', 'Paid', 'Free / Paid', or ''),
     * 'mode' ('Online / Offline / Hybrid' or ''), 'duration' (e.g. '4 – 8 Weeks' or '').
     * Leave optional fields empty ('') to hide their badges automatically.
     */
    'internships' => [
        [
            'id'            => 'web-development',
            'featured'      => true,
            'title'         => 'Web Development',
            'icon'          => 'bi-globe2',
            'type'          => 'Free / Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '4 – 8 Weeks',
            'short_desc'    => 'Build responsive, standards-compliant websites and interactive web interfaces using core modern web technologies.',
            'detailed_desc' => 'Gain hands-on experience designing, structuring, and publishing responsive multi-page websites through guided practical tasks and project milestones.',
            'skills'        => ['Semantic HTML5 Markup', 'Responsive Layout Design', 'Interactive DOM Scripting', 'Cross-Browser Testing'],
            'technologies'  => ['HTML5', 'CSS3', 'Bootstrap 5', 'JavaScript'],
            'background'    => 'BCA, B.Sc IT/CS, B.Tech/BE, Diploma, or Beginners with basic computer literacy',
        ],
        [
            'id'            => 'python-programming',
            'featured'      => true,
            'title'         => 'Python Programming',
            'icon'          => 'bi-terminal-fill',
            'type'          => 'Free / Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '4 – 8 Weeks',
            'short_desc'    => 'Strengthen programming logic, scripting workflows, data structures, and problem-solving using Python.',
            'detailed_desc' => 'Develop clean, modular Python scripts and mini-applications while learning problem decomposition, file handling, and object-oriented programming.',
            'skills'        => ['Algorithmic Thinking', 'Modular Scripting', 'Object-Oriented Programming', 'File & JSON Handling'],
            'technologies'  => ['Python 3', 'Standard Library', 'OOP', 'Git Basics'],
            'background'    => 'Students from CS, IT, Engineering, Science, or aspiring programmers',
        ],
        [
            'id'            => 'java-programming',
            'featured'      => true,
            'title'         => 'Java Programming',
            'icon'          => 'bi-cup-hot-fill',
            'type'          => 'Paid',
            'mode'          => 'Online / Offline / Hybrid',
            'duration'      => '6 – 8 Weeks',
            'short_desc'    => 'Learn object-oriented software design, core Java APIs, and structured application development.',
            'detailed_desc' => 'Practice structured application building with Core Java, focusing on OOP principles, exception handling, collections, and modular application architecture.',
            'skills'        => ['Object-Oriented Design', 'Exception Handling', 'Collections Usage', 'Console & Utility Apps'],
            'technologies'  => ['Core Java', 'JDK', 'OOP', 'Collections API'],
            'background'    => 'B.Tech/BE, BCA, MCA, B.Sc CS/IT, or Diploma IT students',
        ],
        [
            'id'            => 'php-mysql',
            'featured'      => true,
            'title'         => 'PHP & MySQL',
            'icon'          => 'bi-hdd-stack-fill',
            'type'          => 'Free / Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '4 – 8 Weeks',
            'short_desc'    => 'Understand server-side PHP scripting, relational database design, and dynamic data-driven web pages.',
            'detailed_desc' => 'Work on practical server-side modules combining PHP logic with structured MySQL schemas, input validation, and clean database operations.',
            'skills'        => ['Server-Side Scripting', 'Relational Schema Design', 'Form Handling & Validation', 'CRUD Workflows'],
            'technologies'  => ['PHP 8', 'MySQL', 'PDO / MySQLi', 'HTML5 & Bootstrap'],
            'background'    => 'Web learners, BCA, B.Sc IT, MCA, or Engineering students',
        ],
        [
            'id'            => 'frontend-development',
            'featured'      => true,
            'title'         => 'Frontend Development',
            'icon'          => 'bi-window-sidebar',
            'type'          => 'Free',
            'mode'          => 'Online',
            'duration'      => '4 – 6 Weeks',
            'short_desc'    => 'Craft intuitive user interfaces with clean typography, responsive components, and smooth client-side interactivity.',
            'detailed_desc' => 'Focus on UI implementation, component reusability, responsive grid systems, and accessible mobile-first interfaces.',
            'skills'        => ['UI Component Architecture', 'Flexbox & CSS Grid', 'Client-Side Interactivity', 'UI Accessibility'],
            'technologies'  => ['HTML5', 'CSS3', 'Bootstrap 5', 'JavaScript (ES6+)'],
            'background'    => 'Any graduate/undergraduate student interested in web UI & design engineering',
        ],
        [
            'id'            => 'full-stack-development',
            'featured'      => true,
            'title'         => 'Full Stack Development',
            'icon'          => 'bi-layers-fill',
            'type'          => 'Paid',
            'mode'          => 'Online / Offline / Hybrid',
            'duration'      => '8 – 12 Weeks',
            'short_desc'    => 'Combine frontend UI engineering with backend logic and database workflows in end-to-end projects.',
            'detailed_desc' => 'Bridge client-side interfaces and server-side architecture through structured multi-module project assignments from UI to database.',
            'skills'        => ['End-to-End App Structure', 'UI + Backend Integration', 'Database Modeling', 'Project Deployment Basics'],
            'technologies'  => ['HTML5/CSS3', 'JavaScript', 'PHP / Python', 'MySQL'],
            'background'    => 'Students with basic programming or web fundamentals seeking complete stack practice',
        ],
        [
            'id'            => 'data-entry-computer-operations',
            'featured'      => false,
            'title'         => 'Data Entry and Computer Operations',
            'icon'          => 'bi-pc-display',
            'type'          => 'Free',
            'mode'          => 'Online / Offline',
            'duration'      => '',
            'short_desc'    => 'Build accuracy, spreadsheet proficiency, document formatting, and essential office computing productivity.',
            'detailed_desc' => 'Practice accurate data organization, professional document formatting, spreadsheet formulas, and everyday digital workflow management.',
            'skills'        => ['Spreadsheet Formulas & Sorting', 'Document Formatting', 'Data Accuracy & Verification', 'Digital File Management'],
            'technologies'  => ['MS Excel / Sheets', 'MS Word / Docs', 'PDF & Office Suites', 'Typing & Data Tools'],
            'background'    => '10+2, Any Undergraduate Stream, or Beginners building office IT readiness',
        ],
        [
            'id'            => 'graphic-designing',
            'featured'      => false,
            'title'         => 'Graphic Designing',
            'icon'          => 'bi-palette-fill',
            'type'          => 'Free / Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '',
            'short_desc'    => 'Create clean visual identities, social graphics, layout compositions, and brand-consistent digital assets.',
            'detailed_desc' => 'Explore visual hierarchy, color harmony, typography pairing, and layout execution for digital banners, posters, and brand creatives.',
            'skills'        => ['Visual Hierarchy', 'Typography & Color Theory', 'Social & Web Creatives', 'Asset Export Standards'],
            'technologies'  => ['Canva', 'Figma', 'Vector Graphics', 'Design Systems'],
            'background'    => 'Creative learners from any academic background interested in digital design',
        ],
        [
            'id'            => 'digital-marketing',
            'featured'      => false,
            'title'         => 'Digital Marketing',
            'icon'          => 'bi-megaphone-fill',
            'type'          => '',
            'mode'          => 'Online',
            'duration'      => '',
            'short_desc'    => 'Explore search visibility fundamentals, content planning, social media strategy, and campaign insights.',
            'detailed_desc' => 'Learn foundational digital outreach concepts including on-page SEO basics, content calendars, audience targeting, and performance tracking.',
            'skills'        => ['On-Page SEO Basics', 'Content Calendar Planning', 'Social Media Strategy', 'Campaign Analytics Basics'],
            'technologies'  => ['SEO Tools', 'Search Console Concepts', 'Content Platforms', 'Analytics'],
            'background'    => 'Commerce, Management, IT, or any graduate/undergraduate student',
        ],
        [
            'id'            => 'artificial-intelligence',
            'featured'      => false,
            'title'         => 'Artificial Intelligence',
            'icon'          => 'bi-cpu-fill',
            'type'          => 'Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '6 – 8 Weeks',
            'short_desc'    => 'Understand foundational AI concepts, algorithmic problem-solving, and introductory machine learning workflows.',
            'detailed_desc' => 'Explore core Artificial Intelligence principles, data representation, introductory supervised learning concepts, and practical Python-based AI exercises.',
            'skills'        => ['AI Problem Formulation', 'Introductory ML Concepts', 'Data Preprocessing', 'Model Evaluation Basics'],
            'technologies'  => ['Python', 'NumPy', 'Pandas', 'Scikit-Learn Basics'],
            'background'    => 'B.Tech/BE, BCA, MCA, B.Sc CS/IT/Math with basic Python familiarity',
        ],
        [
            'id'            => 'data-analytics',
            'featured'      => false,
            'title'         => 'Data Analytics',
            'icon'          => 'bi-bar-chart-line-fill',
            'type'          => 'Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '6 – 8 Weeks',
            'short_desc'    => 'Learn data cleaning, exploratory analysis, KPI interpretation, and clear visual reporting.',
            'detailed_desc' => 'Work with structured datasets to clean records, compute summary insights, query tables, and present findings through clear visual dashboards.',
            'skills'        => ['Data Cleaning & Wrangling', 'Exploratory Data Analysis', 'Charting & Storytelling', 'Structured Querying'],
            'technologies'  => ['Excel', 'SQL', 'Python (Pandas)', 'Visualization Tools'],
            'background'    => 'IT, CS, Commerce, Statistics, or Management students comfortable with spreadsheets/logic',
        ],
        [
            'id'            => 'software-testing',
            'featured'      => false,
            'title'         => 'Software Testing',
            'icon'          => 'bi-bug-fill',
            'type'          => 'Free / Paid',
            'mode'          => 'Online / Hybrid',
            'duration'      => '',
            'short_desc'    => 'Master test case design, defect reporting, functional verification, and software quality assurance workflows.',
            'detailed_desc' => 'Practice SDLC/STLC fundamentals, test scenario authoring, bug lifecycle tracking, and systematic verification of web applications.',
            'skills'        => ['Test Case Authoring', 'Bug Tracking & Reporting', 'Functional & UI Testing', 'STLC Documentation'],
            'technologies'  => ['Manual Testing', 'Test Suites', 'Issue Trackers', 'Browser DevTools'],
            'background'    => 'BCA, MCA, B.Sc IT/CS, B.Tech/BE, or detail-oriented IT learners',
        ],
    ],

    'training_skills' => [
        [
            'title'   => 'Programming Skills',
            'icon'    => 'bi-code-slash',
            'desc'    => 'Build strong logical thinking, clean coding habits, and structured problem-solving across foundational languages.',
            'modules' => ['Logic Building & Flowcharts', 'Python & Java Fundamentals', 'Object-Oriented Concepts', 'Debugging Practices'],
        ],
        [
            'title'   => 'Web Technologies',
            'icon'    => 'bi-browser-chrome',
            'desc'    => 'Master responsive page structure, modern CSS layouts, Bootstrap components, and interactive browser scripting.',
            'modules' => ['Semantic HTML5 & Forms', 'CSS3 Grid & Flexbox', 'Bootstrap 5 UI Components', 'JavaScript DOM Events'],
        ],
        [
            'title'   => 'Database Management',
            'icon'    => 'bi-database-fill-gear',
            'desc'    => 'Learn how relational tables, structured queries, and data integrity support modern software applications.',
            'modules' => ['Relational Modeling & Keys', 'SQL Queries & Joins', 'MySQL Schema Design', 'PHP Database Connectivity'],
        ],
        [
            'title'   => 'Computer Applications',
            'icon'    => 'bi-laptop',
            'desc'    => 'Develop fluency with essential office suites, spreadsheets, documentation standards, and digital operations.',
            'modules' => ['Spreadsheet Functions & Tables', 'Professional Documentation', 'Presentation Design', 'Digital File Workflows'],
        ],
        [
            'title'   => 'Digital Skills',
            'icon'    => 'bi-diagram-3-fill',
            'desc'    => 'Strengthen practical design, online collaboration, digital communication, and foundational web visibility skills.',
            'modules' => ['Visual Design Basics', 'SEO & Web Presence', 'Version Control Concepts', 'Online Collaboration'],
        ],
        [
            'title'   => 'Project Development',
            'icon'    => 'bi-kanban-fill',
            'desc'    => 'Translate theoretical concepts into working project deliverables through planning, implementation, and review.',
            'modules' => ['Requirement Breakdown', 'Modular Implementation', 'Testing & Quality Checks', 'Project Presentation'],
        ],
    ],

    'why_choose' => [
        [
            'title' => 'Practical Learning',
            'icon'  => 'bi-lightning-charge-fill',
            'desc'  => 'Focused on hands-on execution rather than passive theory, helping learners apply concepts directly.',
        ],
        [
            'title' => 'Project-Based Experience',
            'icon'  => 'bi-folder-check',
            'desc'  => 'Work on structured tasks and realistic mini-projects that build confidence and practical familiarity.',
        ],
        [
            'title' => 'Skill Development',
            'icon'  => 'bi-tools',
            'desc'  => 'Curated tracks designed to strengthen foundational coding, web, data, and digital competencies.',
        ],
        [
            'title' => 'Professional Guidance',
            'icon'  => 'bi-compass-fill',
            'desc'  => 'Clear task direction and technical learning support to help students navigate challenges smoothly.',
        ],
        [
            'title' => 'Flexible Opportunities',
            'icon'  => 'bi-calendar2-check',
            'desc'  => 'Choose between free and structured paid learning tracks aligned with your schedule and goals.',
        ],
        [
            'title' => 'Learning Recognition',
            'icon'  => 'bi-award-fill',
            'desc'  => 'Receive an eligible AITS completion certificate upon meeting program requirements and milestones.',
        ],
    ],

    'how_it_works' => [
        [
            'step'  => '01',
            'title' => 'Explore Programs',
            'icon'  => 'bi-search',
            'desc'  => 'Review our internship domains, technical training tracks, and free or paid opportunities.',
        ],
        [
            'step'  => '02',
            'title' => 'Choose Your Internship',
            'icon'  => 'bi-send-check',
            'desc'  => 'Select a track matching your background and submit an inquiry to review eligibility and terms.',
        ],
        [
            'step'  => '03',
            'title' => 'Learn and Build Projects',
            'icon'  => 'bi-code-square',
            'desc'  => 'Develop practical skills by completing guided assignments and structured project tasks.',
        ],
        [
            'step'  => '04',
            'title' => 'Complete Your Program',
            'icon'  => 'bi-patch-check',
            'desc'  => 'Fulfill program requirements to earn your corresponding AITS completion certificate.',
        ],
    ],

    'internship_process' => [
        ['num' => '01', 'title' => 'Application',          'icon' => 'bi-file-earmark-text', 'desc' => 'Submit your program inquiry with your preferred domain and educational background.'],
        ['num' => '02', 'title' => 'Selection',            'icon' => 'bi-person-check',      'desc' => 'Review eligibility criteria, track terms, and availability with our coordinator.'],
        ['num' => '03', 'title' => 'Orientation',          'icon' => 'bi-compass',           'desc' => 'Understand program guidelines, learning tools, milestones, and expectations.'],
        ['num' => '04', 'title' => 'Practical Assignments','icon' => 'bi-terminal',          'desc' => 'Complete hands-on exercises to strengthen foundational technical concepts.'],
        ['num' => '05', 'title' => 'Project Work',         'icon' => 'bi-kanban',            'desc' => 'Build structured project deliverables applying what you have learned.'],
        ['num' => '06', 'title' => 'Evaluation',           'icon' => 'bi-clipboard2-check',   'desc' => 'Receive feedback and review against program completion standards.'],
        ['num' => '07', 'title' => 'Completion',           'icon' => 'bi-patch-check-fill',  'desc' => 'Receive your eligible AITS completion certificate upon meeting requirements.'],
    ],

    'internship_faqs' => [
        [
            'q' => 'What is the difference between Free and Paid internship tracks?',
            'a' => 'Free internships focus on practical learning opportunities and project-based tasks subject to eligibility and selection terms. Paid internships offer structured training sessions, guided project activities, and dedicated technical learning support with clearly displayed program fees and terms prior to joining.',
        ],
        [
            'q' => 'Who is eligible to apply for AITS internship programs?',
            'a' => 'Students pursuing BCA, MCA, B.Tech/BE, B.Sc (IT/CS), Diploma courses, as well as beginners or graduates from any stream (for domains like Digital Marketing, Graphic Designing, and Computer Operations) can inquire based on each track’s stated background.',
        ],
        [
            'q' => 'Are internships available in online or offline modes?',
            'a' => 'Learning modes vary by program track and batch configuration—ranging from Online to Hybrid or Offline guided sessions. Mode details are listed on each internship card and confirmed during orientation.',
        ],
        [
            'q' => 'Will I receive a certificate after completing the program?',
            'a' => 'Yes. Participants who complete eligible internship, training, or project programs and meet all required milestones receive the corresponding completion certificate issued by AITS – Atharva IT Services.',
        ],
        [
            'q' => 'Do AITS programs guarantee job placement?',
            'a' => 'No. AITS focuses on practical skill development, real project experience, and professional confidence. We do not make false or guaranteed employment promises.',
        ],
    ],

    'student_options' => [
        'courses' => [
            'MCA',
            'BCA',
            'B.Sc. IT',
            'B.Sc. Computer Science',
            'B.Tech',
            'Diploma',
            'B.Com',
            'B.A.',
            'B.Sc.',
            'Other',
        ],
        'academic_years' => [
            'First Year',
            'Second Year',
            'Third Year',
            'Final Year',
            'Other',
        ],
        'genders' => [
            'Male',
            'Female',
            'Other',
            'Prefer not to say',
        ],
    ],

    'content' => [
        'hero_heading_prefix'    => 'Build Your Future With',
        'hero_heading_highlight' => 'Practical IT Experience',
        'hero_subtitle'          => 'Explore internship opportunities, develop industry-relevant skills, work on practical projects and take the next step towards your professional career with AITS – Atharva IT Services.',
        'about_intro'            => 'AITS – Atharva IT Services is dedicated to helping students bridge academic concepts and real-world technical implementation through structured internship programs, guided skill training, and practical project activities.',
        'mission_text'           => 'To provide accessible practical learning opportunities and help students develop technical knowledge, professional confidence and industry-relevant skills.',
        'vision_text'            => 'To support students in becoming skilled, confident and capable professionals through continuous learning and practical experience.',
        'cta_heading'            => 'Start Your IT Journey With AITS',
        'cta_subtitle'           => 'Take the next step toward practical technical competence through guided internships, training tracks, and hands-on project activities.',
        'certificate_desc'       => 'Complete eligible internship, training and project programs and receive the corresponding certificate from AITS, subject to program requirements and successful completion.',
        'announcement_banner'    => '',
        'announcement_link'      => 'internships.php',
        'maintenance_mode'       => '0',
    ],

    'academic_services' => [
        'services' => [
            [
                'id'           => 'project-synopsis',
                'code'         => 'A',
                'title'        => 'Project Synopsis',
                'icon'         => 'bi-file-earmark-richtext',
                'enquiry_opt'  => 'Project Synopsis',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Structured synopsis preparation and formatting aligned with institutional guidelines for project approvals.',
                'scope'        => 'Structuring, formatting, and organizing core synopsis sections for clarity and technical accuracy.',
                'deliverables' => 'Editable Document + Print-Ready PDF Synopsis',
                'suitable'     => 'BCA, MCA, B.Sc. IT/CS, B.Tech, MBA, and Diploma students',
                'items'        => [
                    'Project title and topic formatting',
                    'Introduction',
                    'Problem statement',
                    'Objectives',
                    'Scope of the project',
                    'Proposed methodology',
                    'Technology requirements',
                    'Expected outcomes',
                    'References and bibliography',
                ],
            ],
            [
                'id'           => 'project-report',
                'code'         => 'B',
                'title'        => 'Project Report Documentation',
                'icon'         => 'bi-journal-text',
                'enquiry_opt'  => 'Project Report',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'End-to-end technical project report structuring, diagram placement, and academic formatting.',
                'scope'        => 'Chapter formatting, system design documentation, implementation write-ups, and clean reference indexing.',
                'deliverables' => 'Formatted Multi-Chapter Report (DOCX & PDF)',
                'suitable'     => 'Final-year UG & PG students across CS, IT, Engineering, and Management',
                'items'        => [
                    'Project introduction',
                    'Literature review',
                    'System analysis',
                    'System design',
                    'Methodology',
                    'Implementation documentation',
                    'Results and discussion',
                    'Conclusion',
                    'References',
                    'Appendices',
                ],
            ],
            [
                'id'           => 'thesis-dissertation',
                'code'         => 'C',
                'title'        => 'Thesis & Dissertation',
                'icon'         => 'bi-book-half',
                'enquiry_opt'  => 'Thesis / Dissertation',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Comprehensive formatting, chapter organization, proofreading, and citation alignment for theses and dissertations.',
                'scope'        => 'Full document layout, table/figure indexing, page numbering, proofreading, and bibliography formatting.',
                'deliverables' => 'Publication-Grade Formatted Thesis & TOC/Index',
                'suitable'     => 'MCA, MBA, BCA, BSc, MSc, MCom, MA, BTech, and Other disciplines',
                'streams'      => ['MCA', 'MBA', 'BCA', 'BSc', 'MSc', 'MCom', 'MA', 'BTech', 'Other disciplines'],
                'items'        => [
                    'Thesis formatting',
                    'Chapter organization',
                    'Language proofreading',
                    'Table and figure formatting',
                    'References and bibliography formatting',
                    'Page numbering',
                    'Index and table of contents',
                    'Appendix formatting',
                    'Document preparation',
                ],
            ],
            [
                'id'           => 'sip-report',
                'code'         => 'D',
                'title'        => 'SIP – Summer Internship Project',
                'icon'         => 'bi-briefcase-fill',
                'enquiry_opt'  => 'SIP Report',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Clean Summer Internship Project (SIP) report documentation presenting industry exposure and findings.',
                'scope'        => 'Structuring organizational profile, internship tasks, observations, recommendations, and annexures.',
                'deliverables' => 'Complete Formatted SIP Report (DOCX & PDF)',
                'suitable'     => 'MBA, BBA, B.Com, M.Com, and Management / Professional degree students',
                'items'        => [
                    'SIP report formatting',
                    'Company profile sections',
                    'Internship objectives',
                    'Work undertaken',
                    'Learning outcomes',
                    'Project details',
                    'Findings and observations',
                    'Conclusion',
                    'Recommendations',
                    'Annexures',
                ],
            ],
            [
                'id'           => 'ppt-presentation',
                'code'         => 'E',
                'title'        => 'PPT & Presentation Design',
                'icon'         => 'bi-easel2-fill',
                'enquiry_opt'  => 'PPT / Presentation',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Modern, clean academic slide decks built for project defenses, seminars, research talks, and viva exams.',
                'scope'        => 'Custom slide layouts, visual charts and diagrams, relevant illustrations, and consistent typography.',
                'deliverables' => 'Editable PPTX Deck + PDF Slide Handout',
                'suitable'     => 'Students preparing for Project, Thesis, Seminar, Viva, Research, or Internship presentations',
                'items'        => [
                    'Project presentation',
                    'Thesis presentation',
                    'Seminar presentation',
                    'Viva presentation',
                    'Research presentation',
                    'Internship presentation',
                    'Educational presentations',
                    'Professional slide layouts & charts/diagrams',
                    'Consistent typography & illustrations',
                ],
            ],
            [
                'id'           => 'assignments-practical',
                'code'         => 'F',
                'title'        => 'Academic Assignments & Practical Documentation',
                'icon'         => 'bi-journal-check',
                'enquiry_opt'  => 'Assignment',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Neat formatting and structured preparation support for coursework records, journals, and activity files.',
                'scope'        => 'Organizing lab records, seminar write-ups, case study layouts, and printable practical files.',
                'deliverables' => 'Cleanly Formatted Academic File (DOCX & PDF)',
                'suitable'     => 'School, Diploma, Undergraduate, and Postgraduate learners across streams',
                'items'        => [
                    'Assignments',
                    'Practical journals',
                    'Laboratory records',
                    'Seminar reports',
                    'Case studies',
                    'Educational project files',
                    'Academic activity reports',
                ],
            ],
            [
                'id'           => 'research-documentation',
                'code'         => 'G',
                'title'        => 'Research Documentation',
                'icon'         => 'bi-search',
                'enquiry_opt'  => 'Research Paper Formatting',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Formatting and structural support for research proposals, academic papers, surveys, and citation styles.',
                'scope'        => 'Abstract structuring, literature organization, survey formatting, tables/charts, and citation formatting.',
                'deliverables' => 'Journal/Conference-Ready Formatted Document',
                'suitable'     => 'Postgraduate, Research Scholars, and Undergraduate paper authors',
                'items'        => [
                    'Research proposal formatting',
                    'Research paper formatting',
                    'Abstract preparation support',
                    'Literature review organization',
                    'Survey questionnaire formatting',
                    'Data presentation',
                    'Tables and charts',
                    'References and citations',
                ],
            ],
            [
                'id'           => 'other-documentation',
                'code'         => 'H',
                'title'        => 'Other Documentation Services',
                'icon'         => 'bi-file-earmark-check-fill',
                'enquiry_opt'  => 'Resume / CV',
                'pricing'      => 'Contact for Pricing',
                'desc'         => 'Polished resumes, cover pages, certificate layouts, PDF formatting, typing, and clean data formatting.',
                'scope'        => 'Document editing, visual cover page design, layout cleanup, and structured digital conversion.',
                'deliverables' => 'Print & Digital Ready Document Files',
                'suitable'     => 'Students, Freshers, Graduates, and Educators',
                'items'        => [
                    'Resume and CV design',
                    'Project cover pages',
                    'Certificate layout design',
                    'Report formatting',
                    'PDF formatting',
                    'Document editing',
                    'Typing and data formatting',
                ],
            ],
        ],

        'streams' => [
            ['title' => 'Management',               'icon' => 'bi-briefcase',          'desc' => 'MBA, BBA, and PGDM SIP reports, case study files, and business presentations.'],
            ['title' => 'Computer Applications',    'icon' => 'bi-laptop',             'desc' => 'BCA, MCA, and IT synopses, system design reports, DFDs, and viva decks.'],
            ['title' => 'Engineering',              'icon' => 'bi-gear-wide-connected','desc' => 'B.Tech/BE and Diploma technical project reports, lab records, and seminar slides.'],
            ['title' => 'Science',                  'icon' => 'bi-flask',              'desc' => 'B.Sc. and M.Sc. dissertations, practical journals, charts, and research papers.'],
            ['title' => 'Commerce',                 'icon' => 'bi-graph-up',           'desc' => 'B.Com and M.Com project documentation, financial data tables, and SIP files.'],
            ['title' => 'Arts and Humanities',      'icon' => 'bi-book',               'desc' => 'B.A. and M.A. dissertations, structured essays, citations, and bibliography formatting.'],
            ['title' => 'Education',                'icon' => 'bi-mortarboard',        'desc' => 'B.Ed. and M.Ed. activity reports, lesson files, and educational presentations.'],
            ['title' => 'Pharmacy',                 'icon' => 'bi-capsule',            'desc' => 'B.Pharm and M.Pharm practical journals, project reports, and thesis formatting.'],
            ['title' => 'Other Professional Courses','icon' => 'bi-award',             'desc' => 'Customized academic documentation tailored to specialized course guidelines.'],
        ],

        'process' => [
            ['step' => '01', 'title' => 'Select Your Service',            'icon' => 'bi-list-check',      'desc' => 'Choose the synopsis, report, thesis, presentation, or formatting service you need.'],
            ['step' => '02', 'title' => 'Share Your Requirements',        'icon' => 'bi-file-earmark-arrow-up','desc' => 'Submit your course, university format guidelines, topic title, and deadline.'],
            ['step' => '03', 'title' => 'Review and Confirm the Work',    'icon' => 'bi-eye',             'desc' => 'Review structure, formatting drafts, and scope details clearly before finalization.'],
            ['step' => '04', 'title' => 'Receive Your Prepared Documents','icon' => 'bi-check2-all',      'desc' => 'Get clean, properly formatted documents ready for your review and submission.'],
        ],

        'why_choose' => [
            ['title' => 'Professional Document Formatting', 'icon' => 'bi-file-earmark-ruled', 'desc' => 'Margins, headings, numbering, and citations structured cleanly per academic guidelines.'],
            ['title' => 'Clean and Consistent Layouts',     'icon' => 'bi-layout-text-window', 'desc' => 'Uniform typography, well-aligned tables, clear figures, and polished visual hierarchy.'],
            ['title' => 'Multiple Academic Streams',        'icon' => 'bi-mortarboard-fill',   'desc' => 'Tailored documentation support across IT, Management, Science, Commerce, and Humanities.'],
            ['title' => 'Presentation Design Support',      'icon' => 'bi-easel-fill',         'desc' => 'Clear, high-impact slide decks crafted for project vivas, seminars, and defenses.'],
            ['title' => 'Customized Documentation',         'icon' => 'bi-sliders',            'desc' => 'Prepared around your university template, department checklist, and specific topic.'],
            ['title' => 'Timely Communication',             'icon' => 'bi-chat-dots-fill',     'desc' => 'Responsive coordination so you stay updated throughout formatting and revisions.'],
        ],

        'enquiry_services' => [
            'Project Synopsis',
            'Project Report',
            'Thesis / Dissertation',
            'SIP Report',
            'PPT / Presentation',
            'Assignment',
            'Practical Documentation',
            'Research Paper Formatting',
            'Resume / CV',
            'Other',
        ],
    ],
];

/**
 * Helper for safe HTML escaping.
 */
function aits_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Map configured internship type label to its badge CSS class.
 */
function aits_type_badge_class(string $typeLabel): string
{
    if (strcasecmp($typeLabel, 'Free') === 0) {
        return 'aits-type-free';
    }
    if (strcasecmp($typeLabel, 'Paid') === 0) {
        return 'aits-type-paid';
    }
    return 'aits-type-mixed';
}

/**
 * Build data attributes string for the shared Program Details modal trigger.
 */
function aits_program_modal_attrs(array $program): string
{
    $attrs = [
        'data-title'        => (string)($program['title'] ?? ''),
        'data-type'         => trim((string)($program['type'] ?? '')),
        'data-mode'         => trim((string)($program['mode'] ?? '')),
        'data-duration'     => trim((string)($program['duration'] ?? '')),
        'data-background'   => trim((string)($program['background'] ?? '')),
        'data-overview'     => (string)($program['detailed_desc'] ?? ($program['short_desc'] ?? '')),
        'data-skills'       => json_encode($program['skills'] ?? [], JSON_UNESCAPED_UNICODE),
        'data-technologies' => json_encode($program['technologies'] ?? [], JSON_UNESCAPED_UNICODE),
        'data-icon'         => (string)($program['icon'] ?? 'bi-code-slash'),
    ];

    $parts = [];
    foreach ($attrs as $key => $val) {
        $parts[] = $key . '="' . aits_esc((string)$val) . '"';
    }
    return implode(' ', $parts);
}

/**
 * Load dynamic CMS settings, programs, training modules, and FAQs from MySQL when available.
 * Fails gracefully to static defaults if the database is not yet configured or migrated.
 */
function aits_apply_db_cms_overrides(array &$config): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $connFile = dirname(__DIR__) . '/connection.php';
    if (!is_file($connFile)) {
        return;
    }
    require_once $connFile;

    try {
        $pdo = aits_get_pdo();
        $tablesStmt = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('site_settings','internship_programs','training_modules','site_faqs')");
        $existingTables = $tablesStmt ? $tablesStmt->fetchAll(PDO::FETCH_COLUMN) : [];

        if (in_array('site_settings', $existingTables, true)) {
            $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
            $kv = [];
            foreach ($rows as $r) {
                $kv[(string)$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }

            $map = [
                'brand_display'          => ['brand', 'display'],
                'brand_tagline'          => ['brand', 'tagline'],
                'brand_copyright'        => ['brand', 'copyright'],
                'seo_title'              => ['seo', 'title'],
                'seo_description'        => ['seo', 'description'],
                'contact_company'        => ['contact', 'company'],
                'contact_website'        => ['contact', 'website'],
                'contact_website_url'    => ['contact', 'website_url'],
                'contact_email'          => ['contact', 'email'],
                'contact_phone'          => ['contact', 'phone'],
                'contact_location'       => ['contact', 'location'],
                'contact_hours'          => ['contact', 'hours'],
                'hero_heading_prefix'    => ['content', 'hero_heading_prefix'],
                'hero_heading_highlight' => ['content', 'hero_heading_highlight'],
                'hero_subtitle'          => ['content', 'hero_subtitle'],
                'about_intro'            => ['content', 'about_intro'],
                'mission_text'           => ['content', 'mission_text'],
                'vision_text'            => ['content', 'vision_text'],
                'cta_heading'            => ['content', 'cta_heading'],
                'cta_subtitle'           => ['content', 'cta_subtitle'],
                'certificate_desc'       => ['content', 'certificate_desc'],
                'announcement_banner'    => ['content', 'announcement_banner'],
                'announcement_link'      => ['content', 'announcement_link'],
                'maintenance_mode'       => ['content', 'maintenance_mode'],
            ];

            foreach ($map as $key => [$section, $field]) {
                if (array_key_exists($key, $kv) && ($kv[$key] !== '' || in_array($key, ['announcement_banner', 'maintenance_mode'], true))) {
                    $config[$section][$field] = $kv[$key];
                }
            }

            $socialKeys = [
                0 => 'social_linkedin',
                1 => 'social_instagram',
                2 => 'social_github',
                3 => 'social_youtube',
            ];
            foreach ($socialKeys as $idx => $sKey) {
                if (array_key_exists($sKey, $kv) && isset($config['social'][$idx])) {
                    $config['social'][$idx]['url'] = $kv[$sKey];
                }
            }
        }

        if (in_array('internship_programs', $existingTables, true)) {
            $progCount = (int)$pdo->query('SELECT COUNT(*) FROM internship_programs')->fetchColumn();
            if ($progCount > 0) {
                $progs = $pdo->query('SELECT * FROM internship_programs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
                $mappedProgs = [];
                foreach ($progs as $p) {
                    $skills = json_decode((string)$p['skills_json'], true);
                    $techs  = json_decode((string)$p['technologies_json'], true);
                    $mappedProgs[] = [
                        'id'            => (string)$p['slug'],
                        'featured'      => ((int)$p['is_featured'] === 1),
                        'title'         => (string)$p['title'],
                        'icon'          => (string)$p['icon'],
                        'type'          => (string)$p['program_type'],
                        'mode'          => (string)$p['learning_mode'],
                        'duration'      => (string)$p['duration_text'],
                        'short_desc'    => (string)$p['short_desc'],
                        'detailed_desc' => (string)$p['detailed_desc'],
                        'skills'        => is_array($skills) ? $skills : [],
                        'technologies'  => is_array($techs) ? $techs : [],
                        'background'    => (string)$p['suitable_background'],
                    ];
                }
                $config['internships'] = $mappedProgs;
            }
        }

        if (in_array('training_modules', $existingTables, true)) {
            $trCount = (int)$pdo->query('SELECT COUNT(*) FROM training_modules')->fetchColumn();
            if ($trCount > 0) {
                $trs = $pdo->query('SELECT * FROM training_modules WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
                $mappedTr = [];
                foreach ($trs as $t) {
                    $mods = json_decode((string)$t['modules_json'], true);
                    $mappedTr[] = [
                        'title'   => (string)$t['title'],
                        'icon'    => (string)$t['icon'],
                        'desc'    => (string)$t['description'],
                        'modules' => is_array($mods) ? $mods : [],
                    ];
                }
                $config['training_skills'] = $mappedTr;
            }
        }

        if (in_array('site_faqs', $existingTables, true)) {
            $faqCount = (int)$pdo->query('SELECT COUNT(*) FROM site_faqs')->fetchColumn();
            if ($faqCount > 0) {
                $faqs = $pdo->query('SELECT question, answer FROM site_faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
                $mappedFaqs = [];
                foreach ($faqs as $f) {
                    $mappedFaqs[] = ['q' => (string)$f['question'], 'a' => (string)$f['answer']];
                }
                $config['internship_faqs'] = $mappedFaqs;
            }
        }
    } catch (Throwable $e) {
        // Silently keep static defaults if DB is unreachable
    }
}

aits_apply_db_cms_overrides($aitsConfig);
