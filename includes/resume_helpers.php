<?php
/**
 * AITS – Atharva IT Services
 * ATS Resume Builder Helpers, Role Catalog, Validation, ATS Scoring & DB CRUD
 */

require_once __DIR__ . '/auth.php';

/**
 * Supported ATS-friendly resume templates.
 */
function aits_resume_templates(): array
{
    return [
        'classic' => [
            'key'            => 'classic',
            'label'          => 'Classic Professional',
            'badge'          => 'Highest ATS Safety',
            'supports_photo' => false,
            'description'    => 'Traditional corporate single-column hierarchy with bold section dividers. Ideal across all ATS parsers.',
            'section_order'  => ['summary', 'experience', 'projects', 'skills', 'education', 'certifications', 'additional'],
        ],
        'modern' => [
            'key'            => 'modern',
            'label'          => 'Modern Minimal',
            'badge'          => 'Clean & Minimal',
            'supports_photo' => true,
            'description'    => 'Crisp left-aligned header with balanced spacing and clear section hierarchy. Supports optional photo.',
            'section_order'  => ['summary', 'skills', 'experience', 'projects', 'education', 'certifications', 'additional'],
        ],
        'fresher' => [
            'key'            => 'fresher',
            'label'          => 'Freshers Resume',
            'badge'          => 'Students & Graduates',
            'supports_photo' => true,
            'description'    => 'Highlights Career Objective, Education, Skills, and Academic Projects up front for students and interns.',
            'section_order'  => ['summary', 'education', 'skills', 'projects', 'experience', 'certifications', 'additional'],
        ],
        'technical' => [
            'key'            => 'technical',
            'label'          => 'Technical Resume',
            'badge'          => 'IT & Developers',
            'supports_photo' => false,
            'description'    => 'Prioritizes Technical Skills, Projects, and Experience with GitHub and Portfolio links in strict ATS order.',
            'section_order'  => ['summary', 'skills', 'projects', 'experience', 'education', 'certifications', 'additional'],
        ],
        'experienced' => [
            'key'            => 'experienced',
            'label'          => 'Experienced Professional',
            'badge'          => 'Work History Focus',
            'supports_photo' => false,
            'description'    => 'Places Work Experience and key achievements immediately below the Professional Summary.',
            'section_order'  => ['summary', 'experience', 'skills', 'projects', 'education', 'certifications', 'additional'],
        ],
        'academic' => [
            'key'            => 'academic',
            'label'          => 'Academic Resume',
            'badge'          => 'Academic & Research',
            'supports_photo' => true,
            'description'    => 'Structured layout emphasizing Education, Specializations, Projects, Certifications, and Awards.',
            'section_order'  => ['summary', 'education', 'projects', 'certifications', 'skills', 'experience', 'additional'],
        ],
    ];
}

/**
 * Target Job Role catalog with relevant skills, ATS keywords, samples, and section tips.
 */
function aits_resume_job_roles(): array
{
    return [
        'Web Developer' => [
            'skills' => ['HTML5', 'CSS3', 'JavaScript', 'Bootstrap 5', 'PHP', 'MySQL', 'Responsive Design', 'Git', 'REST APIs', 'Problem Solving'],
            'keywords' => ['html', 'css', 'javascript', 'responsive', 'web', 'frontend', 'backend', 'git', 'debugging', 'cross-browser'],
            'summary_samples' => [
                'Detail-oriented Web Developer with hands-on experience building responsive, standards-compliant websites using HTML5, CSS3, Bootstrap, and JavaScript. Focused on clean code structure and accessible user interfaces.',
                'Motivated Web Developer skilled in front-end and back-end web fundamentals, database integration with MySQL, and collaborative project delivery.',
            ],
            'objective_samples' => [
                'To secure a Web Developer role where I can apply my HTML, CSS, JavaScript, and server-side development skills to build reliable and user-friendly web applications.',
            ],
            'section_tips' => 'Include live project descriptions, technologies used, and your GitHub or portfolio link.',
        ],
        'PHP Developer' => [
            'skills' => ['PHP 8', 'MySQL', 'PDO', 'HTML5', 'CSS3', 'JavaScript', 'Bootstrap', 'REST APIs', 'Git', 'Session Security'],
            'keywords' => ['php', 'mysql', 'pdo', 'crud', 'database', 'backend', 'authentication', 'validation', 'sql', 'server-side'],
            'summary_samples' => [
                'PHP Developer experienced in developing database-driven web applications using PHP and MySQL with secure PDO prepared statements, form validation, and responsive front-end interfaces.',
                'Aspiring Backend Developer proficient in PHP, SQL queries, authentication workflows, and structured MVC-style code organization.',
            ],
            'objective_samples' => [
                'Seeking a PHP Developer position to contribute backend programming, database design, and secure web development skills while growing with an engineering team.',
            ],
            'section_tips' => 'Highlight CRUD projects, database schemas, authentication/validation work, and GitHub repositories.',
        ],
        'Frontend Developer' => [
            'skills' => ['HTML5', 'CSS3', 'JavaScript', 'Bootstrap 5', 'Tailwind CSS', 'React', 'Responsive Design', 'UI/UX Basics', 'Git', 'Accessibility'],
            'keywords' => ['html5', 'css3', 'javascript', 'responsive', 'ui', 'dom', 'flexbox', 'grid', 'accessibility', 'components'],
            'summary_samples' => [
                'Frontend Developer focused on crafting clean, responsive, and mobile-first web interfaces using semantic HTML5, modern CSS3, and interactive JavaScript.',
                'User-focused Frontend Developer skilled in translating UI designs into accessible, cross-browser layouts with structured component styling.',
            ],
            'objective_samples' => [
                'Looking for a Frontend Developer opportunity to create intuitive web interfaces, improve page usability, and collaborate effectively with design and backend teams.',
            ],
            'section_tips' => 'Showcase UI projects, mobile responsiveness, accessibility practices, and portfolio links.',
        ],
        'Full Stack Developer' => [
            'skills' => ['HTML5', 'CSS3', 'JavaScript', 'PHP', 'Python', 'MySQL', 'REST APIs', 'Git', 'Bootstrap', 'Problem Solving'],
            'keywords' => ['full stack', 'frontend', 'backend', 'database', 'api', 'sql', 'deployment', 'git', 'architecture', 'testing'],
            'summary_samples' => [
                'Full Stack Developer capable of designing responsive user interfaces and building server-side application logic backed by relational databases.',
                'Versatile software builder with practical experience across front-end layout, backend APIs, database modeling, and deployment workflows.',
            ],
            'objective_samples' => [
                'To join an innovative development team as a Full Stack Developer, contributing end-to-end feature implementation from UI design to database integration.',
            ],
            'section_tips' => 'Detail both frontend and backend contributions in your projects and internships.',
        ],
        'Python Developer' => [
            'skills' => ['Python', 'OOP', 'Django', 'Flask', 'SQL', 'MySQL', 'REST APIs', 'Git', 'File Handling', 'Problem Solving'],
            'keywords' => ['python', 'oop', 'scripting', 'django', 'flask', 'sql', 'automation', 'data structures', 'modules', 'debugging'],
            'summary_samples' => [
                'Python Developer with strong foundations in object-oriented programming, modular scripting, file processing, and database integration.',
                'Analytical Python programmer experienced in writing maintainable code, automating repetitive workflows, and building web or console utilities.',
            ],
            'objective_samples' => [
                'Seeking a Python Developer role to apply strong algorithmic thinking, clean coding habits, and backend scripting capabilities to real-world projects.',
            ],
            'section_tips' => 'List Python libraries, OOP projects, automation scripts, and GitHub links.',
        ],
        'Java Developer' => [
            'skills' => ['Java', 'Core Java', 'OOP', 'JDBC', 'MySQL', 'Collections Framework', 'Spring Boot Basics', 'Git', 'Debugging', 'Problem Solving'],
            'keywords' => ['java', 'oop', 'collections', 'jdbc', 'exception handling', 'mysql', 'backend', 'multithreading', 'testing'],
            'summary_samples' => [
                'Java Developer with solid command of Core Java, Object-Oriented Programming principles, Collections Framework, and relational database connectivity via JDBC.',
                'Structured programmer focused on writing clean, object-oriented Java applications with strong exception handling and modular design.',
            ],
            'objective_samples' => [
                'To obtain an entry-level Java Developer role where I can build reliable software components and strengthen enterprise Java skills.',
            ],
            'section_tips' => 'Emphasize Core Java concepts, OOP projects, JDBC/database work, and problem-solving coursework.',
        ],
        'Software Tester' => [
            'skills' => ['Manual Testing', 'Test Case Design', 'Bug Reporting', 'SDLC', 'STLC', 'Regression Testing', 'SQL Basics', 'Selenium Basics', 'JIRA Basics', 'Attention to Detail'],
            'keywords' => ['testing', 'test cases', 'bug', 'defect', 'qa', 'sdlc', 'stlc', 'regression', 'functional testing', 'verification'],
            'summary_samples' => [
                'Quality-focused Software Tester knowledgeable in SDLC, STLC, test case authoring, defect lifecycle tracking, and functional verification across web applications.',
                'Detail-oriented QA candidate skilled in identifying edge-case defects, documenting clear reproduction steps, and validating bug fixes.',
            ],
            'objective_samples' => [
                'Seeking a Software Testing / QA role to contribute systematic test planning, clear defect reporting, and thorough quality checks before software releases.',
            ],
            'section_tips' => 'Highlight test cases written, bug tracking practices, and projects you tested.',
        ],
        'Data Analyst' => [
            'skills' => ['MS Excel', 'SQL', 'Python', 'Data Cleaning', 'Data Visualization', 'Power BI', 'Tableau Basics', 'Statistics Basics', 'Reporting', 'Analytical Thinking'],
            'keywords' => ['data', 'excel', 'sql', 'analysis', 'cleaning', 'visualization', 'dashboard', 'reporting', 'insights', 'python'],
            'summary_samples' => [
                'Analytical Data Analyst skilled in organizing structured datasets, writing SQL queries, building spreadsheet reports, and presenting clear visual summaries.',
                'Detail-driven graduate proficient in Excel formulas, data cleaning, and exploratory data analysis to support accurate business reporting.',
            ],
            'objective_samples' => [
                'To begin a career as a Data Analyst utilizing SQL, Excel, and visualization tools to transform raw data into clear, actionable insights.',
            ],
            'section_tips' => 'Include data projects, tools used (Excel, SQL, Python, BI), and reporting outcomes.',
        ],
        'Computer Operator' => [
            'skills' => ['MS Word', 'MS Excel', 'MS PowerPoint', 'Typing Speed & Accuracy', 'Data Management', 'File Organization', 'Internet Research', 'Email Etiquette', 'PDF Documentation', 'Time Management'],
            'keywords' => ['ms office', 'excel', 'word', 'typing', 'computer operations', 'documentation', 'records', 'scheduling', 'accuracy', 'reporting'],
            'summary_samples' => [
                'Reliable Computer Operator proficient in MS Office applications, digital record maintenance, document formatting, and routine office system operations.',
                'Organized Computer Operations specialist experienced in maintaining accurate digital files, preparing formatted reports, and supporting daily administrative workflows.',
            ],
            'objective_samples' => [
                'Seeking a Computer Operator position to contribute accurate documentation, spreadsheet handling, and dependable office computer support.',
            ],
            'section_tips' => 'Highlight MS Office proficiency, typing accuracy, documentation tasks, and certifications.',
        ],
        'Data Entry Operator' => [
            'skills' => ['Fast & Accurate Typing', 'MS Excel', 'Google Sheets', 'Data Verification', 'MS Word', 'Database Entry', 'Attention to Detail', 'Record Keeping', 'Time Management', 'Confidentiality'],
            'keywords' => ['data entry', 'typing', 'accuracy', 'excel', 'spreadsheets', 'verification', 'records', 'documentation', 'quality check'],
            'summary_samples' => [
                'Focused Data Entry Operator skilled in accurate data capture, spreadsheet organization, record verification, and maintaining confidentiality across digital records.',
                'Detail-oriented operator proficient in MS Excel, Google Sheets, and systematic data validation with strong attention to formatting accuracy.',
            ],
            'objective_samples' => [
                'To work as a Data Entry Operator where my typing accuracy, spreadsheet proficiency, and commitment to error-free records add immediate value.',
            ],
            'section_tips' => 'Mention typing/formatting proficiency, MS Excel skills, and practical documentation projects.',
        ],
        'Digital Marketing Executive' => [
            'skills' => ['SEO Basics', 'Social Media Marketing', 'Content Writing', 'Google Analytics Basics', 'Canva', 'Keyword Research', 'Email Marketing', 'Meta Ads Basics', 'Communication', 'Campaign Planning'],
            'keywords' => ['seo', 'social media', 'marketing', 'content', 'campaigns', 'keywords', 'analytics', 'engagement', 'copywriting'],
            'summary_samples' => [
                'Creative Digital Marketing candidate skilled in social media content planning, foundational SEO practices, keyword research, and audience engagement.',
                'Results-conscious marketer experienced in preparing promotional copy, digital graphics, and structured online campaign calendars.',
            ],
            'objective_samples' => [
                'Seeking a Digital Marketing role to apply content creation, SEO, and social media management skills toward measurable brand visibility.',
            ],
            'section_tips' => 'Include campaign projects, social media pages managed, writing samples, and certifications.',
        ],
        'Graphic Designer' => [
            'skills' => ['Canva', 'Adobe Photoshop', 'Adobe Illustrator Basics', 'Typography', 'Color Theory', 'Social Media Creatives', 'Presentation Design', 'Branding Layouts', 'Print & Digital Formats', 'Creativity'],
            'keywords' => ['design', 'photoshop', 'canva', 'illustrator', 'typography', 'layout', 'branding', 'creatives', 'visual', 'portfolio'],
            'summary_samples' => [
                'Visual-minded Graphic Designer experienced in creating social media graphics, presentation decks, posters, and clean digital layouts with strong typography balance.',
                'Creative Designer proficient in Canva and Adobe Photoshop, focused on clear visual communication and consistent brand aesthetics.',
            ],
            'objective_samples' => [
                'Looking for a Graphic Designer role to craft compelling visual assets, brand materials, and digital creatives while growing alongside a creative team.',
            ],
            'section_tips' => 'Add a Portfolio URL (Behance/Dribbble/Drive) and describe design deliverables clearly.',
        ],
        'IT Support Executive' => [
            'skills' => ['Hardware & Software Troubleshooting', 'Windows OS', 'Basic Networking', 'MS Office Support', 'Ticketing Systems', 'System Installation', 'Printer & Peripheral Setup', 'Customer Communication', 'Documentation', 'Problem Solving'],
            'keywords' => ['troubleshooting', 'hardware', 'software', 'networking', 'windows', 'support', 'helpdesk', 'installation', 'maintenance'],
            'summary_samples' => [
                'Service-oriented IT Support Executive skilled in diagnosing hardware and software issues, configuring workstations, and assisting end-users patiently and clearly.',
                'Dependable Technical Support candidate knowledgeable in OS setup, basic network troubleshooting, software installation, and support documentation.',
            ],
            'objective_samples' => [
                'Seeking an IT Support role where my technical troubleshooting abilities and clear communication help maintain smooth daily operations.',
            ],
            'section_tips' => 'Highlight hands-on hardware/software setup, lab maintenance, or internship troubleshooting tasks.',
        ],
        'Fresher / Graduate' => [
            'skills' => ['Computer Fundamentals', 'MS Office', 'HTML & CSS', 'Programming Basics', 'Communication', 'Problem Solving', 'Teamwork', 'Time Management', 'Adaptability', 'Quick Learning'],
            'keywords' => ['graduate', 'internship', 'project', 'teamwork', 'communication', 'learning', 'fundamentals', 'academic', 'ms office'],
            'summary_samples' => [
                'Motivated recent graduate with a strong academic foundation, hands-on academic project experience, and eagerness to contribute to a collaborative workplace.',
                'Enthusiastic Fresher equipped with practical computer literacy, communication skills, and foundational technical training ready for entry-level opportunities.',
            ],
            'objective_samples' => [
                'To begin my professional journey in an organization that values continuous learning, teamwork, and practical problem-solving while contributing sincere effort.',
            ],
            'section_tips' => 'Use the Freshers Resume template and focus on Education, Skills, Internships, and Academic Projects.',
        ],
        'Other' => [
            'skills' => ['Communication', 'Problem Solving', 'Teamwork', 'MS Office', 'Time Management', 'Research', 'Documentation', 'Adaptability', 'Analytical Thinking', 'Organization'],
            'keywords' => ['communication', 'teamwork', 'problem solving', 'project', 'documentation', 'organization', 'planning'],
            'summary_samples' => [
                'Dedicated and adaptable professional committed to quality execution, continuous skill development, and collaborative problem-solving.',
            ],
            'objective_samples' => [
                'Seeking a growth-oriented role where I can apply my academic background, practical skills, and strong work ethic.',
            ],
            'section_tips' => 'Enter your specific custom job title and paste a target job description to tailor relevant keywords.',
        ],
    ];
}

/**
 * Curated autocomplete skill pool for Step 4.
 */
function aits_resume_skill_suggestions(): array
{
    return [
        'HTML', 'HTML5', 'CSS', 'CSS3', 'JavaScript', 'Bootstrap 5', 'Tailwind CSS', 'React',
        'PHP', 'PHP 8', 'MySQL', 'PDO', 'SQL', 'Python', 'Django', 'Flask', 'Java', 'Core Java',
        'C', 'C++', 'Git', 'GitHub', 'REST APIs', 'JSON', 'Responsive Web Design',
        'Manual Testing', 'Test Case Design', 'Bug Reporting', 'Selenium', 'SDLC', 'STLC',
        'MS Office', 'MS Word', 'MS Excel', 'MS PowerPoint', 'Google Sheets', 'Data Entry',
        'Typing Accuracy', 'Power BI', 'Data Analysis', 'Data Visualization', 'Data Cleaning',
        'Digital Marketing', 'SEO', 'Social Media Marketing', 'Content Writing', 'Canva',
        'Adobe Photoshop', 'Adobe Illustrator', 'Graphic Design', 'Figma', 'UI/UX Design',
        'Hardware Troubleshooting', 'Windows Administration', 'Networking Basics', 'IT Support',
        'Communication', 'Problem Solving', 'Teamwork', 'Time Management', 'Leadership',
        'Presentation Skills', 'Documentation', 'Analytical Thinking', 'Attention to Detail',
    ];
}

/**
 * Build default clean resume structure, optionally prefilled with logged-in student data.
 */
function aits_default_resume_payload(?array $student = null): array
{
    $education = [];
    if ($student !== null && !empty($student['course'])) {
        $education[] = [
            'qualification'  => 'Graduation / Degree',
            'degree'         => (string)($student['course'] ?? ''),
            'institution'    => trim((string)($student['college_name'] ?? '') . (!empty($student['university_name']) ? ' (' . $student['university_name'] . ')' : '')),
            'passing_year'   => (string)($student['academic_year'] ?? ''),
            'grade'          => '',
            'specialization' => (string)($student['specialization'] ?? ''),
        ];
    } else {
        $education[] = [
            'qualification'  => '',
            'degree'         => '',
            'institution'    => '',
            'passing_year'   => '',
            'grade'          => '',
            'specialization' => '',
        ];
    }

    return [
        'id'                  => null,
        'resume_title'        => 'My ATS Resume',
        'target_job_role'     => 'Web Developer',
        'custom_job_role'     => '',
        'selected_template'   => 'classic',
        'include_photo'       => false,
        'photo_path'          => null,
        'personal_details'    => [
            'full_name' => $student ? (string)($student['full_name'] ?? '') : '',
            'email'     => $student ? (string)($student['email'] ?? '') : '',
            'mobile'    => $student ? (string)($student['mobile'] ?? '') : '',
            'location'  => '',
            'linkedin'  => '',
            'github'    => '',
            'portfolio' => '',
        ],
        'professional_summary' => [
            'summary'   => '',
            'objective' => '',
        ],
        'education_data'      => $education,
        'skills_data'         => [],
        'experience_data'     => [],
        'projects_data'       => [],
        'certifications_data' => [],
        'additional_data'     => [
            'languages' => '',
            'hobbies'   => '',
            'volunteer' => '',
            'other'     => '',
        ],
        'job_description'     => '',
    ];
}

/**
 * Clean a single string to safe printable bounds.
 */
function aits_resume_clean_str(mixed $value, int $maxLen = 500): string
{
    $str = is_scalar($value) ? (string)$value : '';
    $str = str_replace(["\r\n", "\r"], "\n", $str);
    $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? '';
    $str = trim($str);
    if (mb_strlen($str) > $maxLen) {
        $str = mb_substr($str, 0, $maxLen);
    }
    return $str;
}

/**
 * Sanitize and normalize an external link (must be http:// or https://).
 */
function aits_resume_clean_url(mixed $value, int $maxLen = 255): string
{
    $url = aits_resume_clean_str($value, $maxLen);
    if ($url === '') {
        return '';
    }
    if (!preg_match('/^https?:\/\//i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
}

/**
 * Sanitize the full submitted resume payload strictly.
 */
function aits_sanitize_resume_payload(array $raw): array
{
    $roles     = aits_resume_job_roles();
    $templates = aits_resume_templates();

    $targetRole = aits_resume_clean_str($raw['target_job_role'] ?? 'Web Developer', 120);
    $customRole = aits_resume_clean_str($raw['custom_job_role'] ?? '', 120);
    if ($targetRole === 'Other' && $customRole !== '') {
        $effectiveRole = $customRole;
    } elseif ($targetRole === '' || (!isset($roles[$targetRole]) && $customRole === '')) {
        $effectiveRole = $targetRole !== '' ? $targetRole : 'Fresher / Graduate';
    } else {
        $effectiveRole = $targetRole;
    }

    $tpl = aits_resume_clean_str($raw['selected_template'] ?? 'classic', 40);
    if (!isset($templates[$tpl])) {
        $tpl = 'classic';
    }

    $personalRaw = is_array($raw['personal_details'] ?? null) ? $raw['personal_details'] : [];
    $personal = [
        'full_name' => aits_resume_clean_str($personalRaw['full_name'] ?? '', 120),
        'email'     => aits_resume_clean_str($personalRaw['email'] ?? '', 191),
        'mobile'    => aits_resume_clean_str($personalRaw['mobile'] ?? '', 30),
        'location'  => aits_resume_clean_str($personalRaw['location'] ?? '', 120),
        'linkedin'  => aits_resume_clean_url($personalRaw['linkedin'] ?? ''),
        'github'    => aits_resume_clean_url($personalRaw['github'] ?? ''),
        'portfolio' => aits_resume_clean_url($personalRaw['portfolio'] ?? ''),
    ];

    $summaryRaw = is_array($raw['professional_summary'] ?? null) ? $raw['professional_summary'] : [];
    $summary = [
        'summary'   => aits_resume_clean_str($summaryRaw['summary'] ?? '', 1500),
        'objective' => aits_resume_clean_str($summaryRaw['objective'] ?? '', 1000),
    ];

    $education = [];
    if (is_array($raw['education_data'] ?? null)) {
        foreach (array_slice($raw['education_data'], 0, 10) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [
                'qualification'  => aits_resume_clean_str($row['qualification'] ?? '', 100),
                'degree'         => aits_resume_clean_str($row['degree'] ?? '', 140),
                'institution'    => aits_resume_clean_str($row['institution'] ?? '', 200),
                'passing_year'   => aits_resume_clean_str($row['passing_year'] ?? '', 40),
                'grade'          => aits_resume_clean_str($row['grade'] ?? '', 40),
                'specialization' => aits_resume_clean_str($row['specialization'] ?? '', 140),
            ];
            if (implode('', $item) !== '') {
                $education[] = $item;
            }
        }
    }

    $skills = [];
    if (is_array($raw['skills_data'] ?? null)) {
        $seenLower = [];
        foreach (array_slice($raw['skills_data'], 0, 50) as $skillVal) {
            $skill = aits_resume_clean_str($skillVal, 60);
            if ($skill === '') {
                continue;
            }
            $lower = mb_strtolower($skill);
            if (!isset($seenLower[$lower])) {
                $seenLower[$lower] = true;
                $skills[] = $skill;
            }
        }
    }

    $experience = [];
    if (is_array($raw['experience_data'] ?? null)) {
        foreach (array_slice($raw['experience_data'], 0, 12) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $isCurrent = !empty($row['is_current']);
            $item = [
                'company'          => aits_resume_clean_str($row['company'] ?? '', 150),
                'job_title'        => aits_resume_clean_str($row['job_title'] ?? '', 120),
                'start_date'       => aits_resume_clean_str($row['start_date'] ?? '', 40),
                'end_date'         => $isCurrent ? 'Present' : aits_resume_clean_str($row['end_date'] ?? '', 40),
                'is_current'       => $isCurrent,
                'responsibilities' => aits_resume_clean_str($row['responsibilities'] ?? '', 1800),
                'achievements'     => aits_resume_clean_str($row['achievements'] ?? '', 1200),
            ];
            if ($item['company'] !== '' || $item['job_title'] !== '' || $item['responsibilities'] !== '' || $item['achievements'] !== '') {
                $experience[] = $item;
            }
        }
    }

    $projects = [];
    if (is_array($raw['projects_data'] ?? null)) {
        foreach (array_slice($raw['projects_data'], 0, 12) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [
                'title'         => aits_resume_clean_str($row['title'] ?? '', 150),
                'technologies'  => aits_resume_clean_str($row['technologies'] ?? '', 250),
                'description'   => aits_resume_clean_str($row['description'] ?? '', 1500),
                'contributions' => aits_resume_clean_str($row['contributions'] ?? '', 1200),
                'url'           => aits_resume_clean_url($row['url'] ?? ''),
            ];
            if ($item['title'] !== '' || $item['description'] !== '' || $item['technologies'] !== '') {
                $projects[] = $item;
            }
        }
    }

    $certifications = [];
    if (is_array($raw['certifications_data'] ?? null)) {
        foreach (array_slice($raw['certifications_data'], 0, 15) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [
                'name'         => aits_resume_clean_str($row['name'] ?? '', 160),
                'organization' => aits_resume_clean_str($row['organization'] ?? '', 150),
                'date'         => aits_resume_clean_str($row['date'] ?? '', 40),
                'details'      => aits_resume_clean_str($row['details'] ?? '', 600),
            ];
            if (implode('', $item) !== '') {
                $certifications[] = $item;
            }
        }
    }

    $additionalRaw = is_array($raw['additional_data'] ?? null) ? $raw['additional_data'] : [];
    $additional = [
        'languages' => aits_resume_clean_str($additionalRaw['languages'] ?? '', 300),
        'hobbies'   => aits_resume_clean_str($additionalRaw['hobbies'] ?? '', 400),
        'volunteer' => aits_resume_clean_str($additionalRaw['volunteer'] ?? '', 600),
        'other'     => aits_resume_clean_str($additionalRaw['other'] ?? '', 600),
    ];

    $resumeTitle = aits_resume_clean_str($raw['resume_title'] ?? '', 150);
    if ($resumeTitle === '') {
        $resumeTitle = ($effectiveRole !== '' ? $effectiveRole . ' Resume' : 'My ATS Resume');
    }

    return [
        'id'                   => !empty($raw['id']) ? (int)$raw['id'] : null,
        'resume_title'         => $resumeTitle,
        'target_job_role'      => $effectiveRole,
        'custom_job_role'      => $customRole,
        'selected_template'    => $tpl,
        'include_photo'        => !empty($raw['include_photo']),
        'photo_path'           => aits_resume_clean_str($raw['photo_path'] ?? '', 255) ?: null,
        'personal_details'     => $personal,
        'professional_summary' => $summary,
        'education_data'       => $education,
        'skills_data'          => $skills,
        'experience_data'      => $experience,
        'projects_data'        => $projects,
        'certifications_data'  => $certifications,
        'additional_data'      => $additional,
        'job_description'      => aits_resume_clean_str($raw['job_description'] ?? '', 5000),
    ];
}

/**
 * Validate required resume details before PDF generation or account saving.
 */
function aits_validate_resume_for_pdf(array $data): array
{
    $errors = [];
    $p = $data['personal_details'];

    if (mb_strlen($p['full_name']) < 2) {
        $errors[] = 'Please enter your Full Name in Step 1.';
    }
    if ($p['email'] === '' || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid Professional Email Address in Step 1.';
    }
    if (mb_strlen(preg_replace('/\D+/', '', $p['mobile'])) < 7) {
        $errors[] = 'Please enter a valid Mobile Number in Step 1.';
    }
    if ($p['location'] === '') {
        $errors[] = 'Please enter your City and State in Step 1.';
    }
    if ($data['target_job_role'] === '') {
        $errors[] = 'Please select or enter a Target Job Role in Step 2.';
    }

    $hasContent = (
        $data['professional_summary']['summary'] !== ''
        || $data['professional_summary']['objective'] !== ''
        || !empty($data['education_data'])
        || !empty($data['skills_data'])
        || !empty($data['experience_data'])
        || !empty($data['projects_data'])
    );

    if (!$hasContent) {
        $errors[] = 'Please complete at least one content section (Summary, Education, Skills, Experience, or Projects) before generating a PDF.';
    }

    return $errors;
}

/**
 * Resolve role metadata cleanly even when a custom title was entered.
 */
function aits_resolve_role_catalog_entry(string $targetRole): array
{
    $roles = aits_resume_job_roles();
    if (isset($roles[$targetRole])) {
        return $roles[$targetRole];
    }

    $lower = mb_strtolower($targetRole);
    foreach ($roles as $roleName => $meta) {
        if ($roleName === 'Other') {
            continue;
        }
        if (str_contains($lower, mb_strtolower($roleName)) || str_contains(mb_strtolower($roleName), $lower)) {
            return $meta;
        }
    }

    return $roles['Other'];
}

/**
 * Calculate transparent, deterministic Estimated ATS Compatibility Score & JD Keyword Match.
 */
function aits_calculate_ats_analysis(array $data): array
{
    $p = $data['personal_details'];
    $s = $data['professional_summary'];

    $score = 0;
    $recommendations = [];
    $warnings = [];
    $missing = [];
    $sections = [];

    // 1. Contact Info (15 pts)
    $contactPts = 0;
    if ($p['full_name'] !== '') $contactPts += 4; else $missing[] = 'Full Name';
    if ($p['email'] !== '' && filter_var($p['email'], FILTER_VALIDATE_EMAIL)) $contactPts += 4; else $missing[] = 'Valid Email';
    if ($p['mobile'] !== '') $contactPts += 3; else $missing[] = 'Mobile Number';
    if ($p['location'] !== '') $contactPts += 2; else $missing[] = 'City and State';
    if ($p['linkedin'] !== '' || $p['github'] !== '' || $p['portfolio'] !== '') $contactPts += 2;
    else $recommendations[] = 'Add a LinkedIn, GitHub, or portfolio profile URL if available.';
    $score += $contactPts;
    $sections['contact'] = ($contactPts >= 11);

    // 2. Summary / Objective (15 pts)
    $sumLen = mb_strlen(trim($s['summary'] . ' ' . $s['objective']));
    $sumPts = 0;
    if ($sumLen >= 120) {
        $sumPts = 15;
    } elseif ($sumLen >= 50) {
        $sumPts = 10;
        $recommendations[] = 'Expand your Professional Summary or Career Objective to 2–3 clear sentences.';
    } elseif ($sumLen > 0) {
        $sumPts = 5;
        $recommendations[] = 'Write a stronger 2–3 sentence Professional Summary tailored to your target role.';
    } else {
        $missing[] = 'Professional Summary or Career Objective';
        $recommendations[] = 'Add a professional summary or career objective in Step 2.';
    }
    $score += $sumPts;
    $sections['summary'] = ($sumPts >= 10);

    // 3. Education (15 pts)
    $eduCount = count($data['education_data']);
    $eduComplete = 0;
    foreach ($data['education_data'] as $edu) {
        if ($edu['degree'] !== '' && $edu['institution'] !== '') {
            $eduComplete++;
        }
    }
    if ($eduComplete > 0) {
        $eduPts = 15;
    } elseif ($eduCount > 0) {
        $eduPts = 8;
        $recommendations[] = 'Complete missing degree/course and college/university details in Education.';
    } else {
        $eduPts = 0;
        $missing[] = 'Education Details';
        $recommendations[] = 'Add at least one education qualification in Step 3.';
    }
    $score += $eduPts;
    $sections['education'] = ($eduComplete > 0);

    // 4. Skills & Target Role Keywords (20 pts)
    $skillCount = count($data['skills_data']);
    $skillPts = min(14, $skillCount * 2);
    if ($skillCount < 5) {
        $recommendations[] = 'Add more relevant technical and professional skills (aim for 6–12 genuine skills).';
        if ($skillCount === 0) $missing[] = 'Technical & Professional Skills';
    }

    $resumeBlob = mb_strtolower(json_encode($data, JSON_UNESCAPED_UNICODE) ?: '');
    $roleMeta   = aits_resolve_role_catalog_entry($data['target_job_role']);
    $roleKwMatched = 0;
    $roleKwMissing = [];
    foreach ($roleMeta['keywords'] as $kw) {
        if (str_contains($resumeBlob, mb_strtolower($kw))) {
            $roleKwMatched++;
        } else {
            $roleKwMissing[] = $kw;
        }
    }
    $roleKwRatio = count($roleMeta['keywords']) > 0 ? ($roleKwMatched / count($roleMeta['keywords'])) : 0;
    $skillPts += (int)round($roleKwRatio * 6);
    if (!empty($roleKwMissing)) {
        $recommendations[] = 'Consider incorporating genuine role keywords where truthful: ' . implode(', ', array_slice($roleKwMissing, 0, 5)) . '.';
    }
    $score += min(20, $skillPts);
    $sections['skills'] = ($skillCount >= 4);

    // 5. Experience & Projects (25 pts)
    $expCount  = count($data['experience_data']);
    $projCount = count($data['projects_data']);
    $expProjPts = 0;
    $hasDetailedDesc = false;

    foreach ($data['experience_data'] as $exp) {
        if (mb_strlen($exp['responsibilities'] . $exp['achievements']) >= 40) {
            $hasDetailedDesc = true;
            break;
        }
    }
    foreach ($data['projects_data'] as $proj) {
        if (mb_strlen($proj['description'] . $proj['contributions']) >= 40) {
            $hasDetailedDesc = true;
            break;
        }
    }

    if ($expCount > 0 && $projCount > 0) {
        $expProjPts = $hasDetailedDesc ? 25 : 18;
    } elseif ($expCount > 0 || $projCount > 0) {
        $expProjPts = $hasDetailedDesc ? 18 : 12;
        if ($projCount === 0) {
            $recommendations[] = 'Add 1–3 projects with technologies used and your contributions in Step 6.';
        } else {
            $recommendations[] = 'Add internship or work experience details in Step 5 if applicable.';
        }
    } else {
        $missing[] = 'Experience or Projects';
        $recommendations[] = 'Add internship/work experience (Step 5) or hands-on projects (Step 6) to strengthen your resume.';
    }
    if (($expCount > 0 || $projCount > 0) && !$hasDetailedDesc) {
        $recommendations[] = 'Write clearer bullet descriptions explaining your responsibilities, tools used, and contributions.';
    }
    $score += $expProjPts;
    $sections['experience_projects'] = ($expCount > 0 || $projCount > 0);

    // 6. Certifications & Additional Readability (10 pts)
    $extraPts = 0;
    if (!empty($data['certifications_data'])) {
        $extraPts += 5;
        $sections['certifications'] = true;
    } else {
        $sections['certifications'] = false;
        $recommendations[] = 'Add certifications, workshops, or training details in Step 7 if you have completed any.';
    }
    if ($data['additional_data']['languages'] !== '' || $data['additional_data']['volunteer'] !== '') {
        $extraPts += 5;
        $sections['additional'] = true;
    } else {
        $sections['additional'] = false;
    }
    $score += $extraPts;

    // Formatting warnings
    $templates = aits_resume_templates();
    $tplSupportsPhoto = !empty($templates[$data['selected_template']]['supports_photo']);
    if (!empty($data['include_photo'])) {
        if (!$tplSupportsPhoto) {
            $warnings[] = 'Your selected template is strictly photo-free for maximum ATS compatibility; the photo will be omitted.';
        } else {
            $warnings[] = 'Profile photo is enabled. Note: photo-free formatting is generally safer across automated ATS software.';
        }
    }

    // Check long walls of text
    foreach ($data['experience_data'] as $exp) {
        if (mb_strlen($exp['responsibilities']) > 650 && !str_contains($exp['responsibilities'], "\n")) {
            $warnings[] = 'Long experience paragraph detected. Split responsibilities into short bullet lines for better ATS readability.';
            break;
        }
    }

    // Job Description Keyword Match
    $jdAnalysis = [
        'has_jd'      => false,
        'match_pct'   => null,
        'matched'     => [],
        'missing'     => [],
    ];
    if (trim($data['job_description']) !== '') {
        $jdAnalysis = aits_analyze_job_description($data['job_description'], $resumeBlob);
    }

    $completedSections = count(array_filter($sections));
    $completionPct = (int)round(($completedSections / 6) * 100);

    return [
        'ats_score'       => min(100, max(0, $score)),
        'completion_pct'  => $completionPct,
        'sections'        => $sections,
        'missing'         => array_values(array_unique($missing)),
        'keyword_hints'   => array_slice($roleKwMissing, 0, 8),
        'warnings'        => array_values(array_unique($warnings)),
        'recommendations' => array_values(array_unique(array_slice($recommendations, 0, 8))),
        'jd_analysis'     => $jdAnalysis,
    ];
}

/**
 * Extract relevant terms from a pasted Job Description and compare against resume text.
 */
function aits_analyze_job_description(string $jd, string $resumeLowerBlob): array
{
    $stopWords = [
        'the', 'and', 'for', 'with', 'that', 'this', 'from', 'are', 'you', 'will', 'your',
        'have', 'has', 'had', 'not', 'but', 'all', 'can', 'our', 'we', 'who', 'any', 'use',
        'using', 'work', 'working', 'role', 'job', 'team', 'years', 'year', 'experience',
        'skills', 'skill', 'ability', 'good', 'strong', 'required', 'preferred', 'candidate',
        'responsibilities', 'requirements', 'knowledge', 'looking', 'must', 'should', 'able',
        'into', 'about', 'other', 'more', 'well', 'such', 'also', 'their', 'they', 'when',
        'where', 'which', 'what', 'while', 'both', 'each', 'ensure', 'support', 'join',
    ];
    $stopMap = array_flip($stopWords);

    $cleaned = mb_strtolower(preg_replace('/[^a-zA-Z0-9+#.\-\s]/', ' ', $jd) ?? '');
    $tokens  = preg_split('/\s+/', $cleaned, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    $freq = [];
    foreach ($tokens as $tok) {
        $tok = trim($tok, '.-');
        if (mb_strlen($tok) < 2 || is_numeric($tok) || isset($stopMap[$tok])) {
            continue;
        }
        $freq[$tok] = ($freq[$tok] ?? 0) + 1;
    }

    arsort($freq);
    $candidates = array_slice(array_keys($freq), 0, 20);

    $matched = [];
    $missing = [];
    foreach ($candidates as $kw) {
        if (str_contains($resumeLowerBlob, $kw)) {
            $matched[] = $kw;
        } else {
            $missing[] = $kw;
        }
    }

    $total = count($candidates);
    $matchPct = $total > 0 ? (int)round((count($matched) / $total) * 100) : 0;

    return [
        'has_jd'    => true,
        'match_pct' => $matchPct,
        'matched'   => $matched,
        'missing'   => array_slice($missing, 0, 12),
    ];
}

/**
 * Safely ensure the `resume_profiles` table exists (non-destructive).
 */
function aits_ensure_resume_profiles_table(PDO $pdo): void
{
    if (aits_table_exists($pdo, 'resume_profiles')) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `resume_profiles` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `student_id` INT UNSIGNED NULL DEFAULT NULL,
            `resume_title` VARCHAR(150) NOT NULL DEFAULT 'My ATS Resume',
            `target_job_role` VARCHAR(120) NOT NULL DEFAULT '',
            `personal_details` LONGTEXT NOT NULL,
            `professional_summary` LONGTEXT NOT NULL,
            `education_data` LONGTEXT NOT NULL,
            `skills_data` LONGTEXT NOT NULL,
            `experience_data` LONGTEXT NOT NULL,
            `projects_data` LONGTEXT NOT NULL,
            `certifications_data` LONGTEXT NOT NULL,
            `additional_data` LONGTEXT NOT NULL,
            `job_description` TEXT NULL,
            `selected_template` VARCHAR(40) NOT NULL DEFAULT 'classic',
            `photo_path` VARCHAR(255) NULL DEFAULT NULL,
            `ats_score_snapshot` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_resume_profiles_student_updated` (`student_id`, `updated_at`),
            CONSTRAINT `fk_resume_profiles_student`
                FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
                ON DELETE CASCADE
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/**
 * Hydrate a database row from `resume_profiles` into normalized builder structure.
 */
function aits_hydrate_resume_row(array $row): array
{
    $decode = static function (string $json, array $fallback): array {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : $fallback;
    };

    $personal = $decode((string)$row['personal_details'], []);
    $summaryRaw = json_decode((string)$row['professional_summary'], true);
    if (!is_array($summaryRaw)) {
        $summaryRaw = ['summary' => (string)$row['professional_summary'], 'objective' => ''];
    }

    $normalized = aits_sanitize_resume_payload([
        'id'                   => (int)$row['id'],
        'resume_title'         => (string)$row['resume_title'],
        'target_job_role'      => (string)$row['target_job_role'],
        'selected_template'    => (string)$row['selected_template'],
        'photo_path'           => $row['photo_path'],
        'include_photo'        => !empty($row['photo_path']),
        'personal_details'     => $personal,
        'professional_summary' => $summaryRaw,
        'education_data'       => $decode((string)$row['education_data'], []),
        'skills_data'          => $decode((string)$row['skills_data'], []),
        'experience_data'      => $decode((string)$row['experience_data'], []),
        'projects_data'        => $decode((string)$row['projects_data'], []),
        'certifications_data'  => $decode((string)$row['certifications_data'], []),
        'additional_data'      => $decode((string)$row['additional_data'], []),
        'job_description'      => (string)($row['job_description'] ?? ''),
    ]);

    $normalized['ats_score_snapshot'] = (int)($row['ats_score_snapshot'] ?? 0);
    $normalized['created_at']         = (string)($row['created_at'] ?? '');
    $normalized['updated_at']         = (string)($row['updated_at'] ?? '');

    return $normalized;
}

/**
 * List all saved resumes belonging strictly to the authenticated student.
 */
function aits_get_student_resumes(PDO $pdo, int $studentPk): array
{
    aits_ensure_resume_profiles_table($pdo);

    $stmt = $pdo->prepare(
        'SELECT id, resume_title, target_job_role, selected_template, photo_path, ats_score_snapshot, created_at, updated_at
         FROM resume_profiles
         WHERE student_id = :sid
         ORDER BY updated_at DESC, id DESC'
    );
    $stmt->execute([':sid' => $studentPk]);
    return $stmt->fetchAll();
}

/**
 * Fetch one saved resume verifying ownership by `$studentPk`.
 */
function aits_get_student_resume(PDO $pdo, int $resumeId, int $studentPk): ?array
{
    aits_ensure_resume_profiles_table($pdo);

    $stmt = $pdo->prepare(
        'SELECT * FROM resume_profiles WHERE id = :id AND student_id = :sid LIMIT 1'
    );
    $stmt->execute([
        ':id'  => $resumeId,
        ':sid' => $studentPk,
    ]);
    $row = $stmt->fetch();
    return $row ? aits_hydrate_resume_row($row) : null;
}

/**
 * Save or update a resume record strictly scoped to `$studentPk`.
 */
function aits_save_student_resume(PDO $pdo, int $studentPk, array $payload, ?int $resumeId = null): int
{
    aits_ensure_resume_profiles_table($pdo);

    $analysis = aits_calculate_ats_analysis($payload);
    $score    = (int)$analysis['ats_score'];

    $params = [
        ':title'       => $payload['resume_title'],
        ':role'        => $payload['target_job_role'],
        ':personal'    => json_encode($payload['personal_details'], JSON_UNESCAPED_UNICODE),
        ':summary'     => json_encode($payload['professional_summary'], JSON_UNESCAPED_UNICODE),
        ':education'   => json_encode($payload['education_data'], JSON_UNESCAPED_UNICODE),
        ':skills'      => json_encode($payload['skills_data'], JSON_UNESCAPED_UNICODE),
        ':experience'  => json_encode($payload['experience_data'], JSON_UNESCAPED_UNICODE),
        ':projects'    => json_encode($payload['projects_data'], JSON_UNESCAPED_UNICODE),
        ':certs'       => json_encode($payload['certifications_data'], JSON_UNESCAPED_UNICODE),
        ':additional'  => json_encode($payload['additional_data'], JSON_UNESCAPED_UNICODE),
        ':jd'          => $payload['job_description'] !== '' ? $payload['job_description'] : null,
        ':template'    => $payload['selected_template'],
        ':photo_path'  => $payload['photo_path'],
        ':ats_score'   => $score,
    ];

    if ($resumeId !== null && $resumeId > 0) {
        $check = $pdo->prepare('SELECT id FROM resume_profiles WHERE id = :id AND student_id = :sid LIMIT 1');
        $check->execute([':id' => $resumeId, ':sid' => $studentPk]);
        if ($check->fetchColumn()) {
            $upd = $pdo->prepare(
                'UPDATE resume_profiles
                 SET resume_title = :title,
                     target_job_role = :role,
                     personal_details = :personal,
                     professional_summary = :summary,
                     education_data = :education,
                     skills_data = :skills,
                     experience_data = :experience,
                     projects_data = :projects,
                     certifications_data = :certs,
                     additional_data = :additional,
                     job_description = :jd,
                     selected_template = :template,
                     photo_path = :photo_path,
                     ats_score_snapshot = :ats_score
                 WHERE id = :id AND student_id = :sid'
            );
            $upd->execute($params + [':id' => $resumeId, ':sid' => $studentPk]);
            return $resumeId;
        }
    }

    $ins = $pdo->prepare(
        'INSERT INTO resume_profiles (
            student_id, resume_title, target_job_role, personal_details, professional_summary,
            education_data, skills_data, experience_data, projects_data, certifications_data,
            additional_data, job_description, selected_template, photo_path, ats_score_snapshot
         ) VALUES (
            :sid, :title, :role, :personal, :summary,
            :education, :skills, :experience, :projects, :certs,
            :additional, :jd, :template, :photo_path, :ats_score
         )'
    );
    $ins->execute($params + [':sid' => $studentPk]);
    return (int)$pdo->lastInsertId();
}

/**
 * Delete a saved resume strictly scoped to `$studentPk`.
 */
function aits_delete_student_resume(PDO $pdo, int $resumeId, int $studentPk): bool
{
    aits_ensure_resume_profiles_table($pdo);

    $existing = aits_get_student_resume($pdo, $resumeId, $studentPk);
    if (!$existing) {
        return false;
    }

    $stmt = $pdo->prepare('DELETE FROM resume_profiles WHERE id = :id AND student_id = :sid LIMIT 1');
    $stmt->execute([':id' => $resumeId, ':sid' => $studentPk]);

    if ($stmt->rowCount() > 0 && !empty($existing['photo_path'])) {
        $otherUse = $pdo->prepare('SELECT 1 FROM resume_profiles WHERE photo_path = :p LIMIT 1');
        $otherUse->execute([':p' => $existing['photo_path']]);
        if (!$otherUse->fetchColumn()) {
            $abs = aits_resolve_safe_resume_photo($existing['photo_path']);
            if ($abs !== null) {
                @unlink($abs);
            }
        }
    }

    return $stmt->rowCount() > 0;
}

/**
 * Validate and optionally store an uploaded profile photo securely.
 * When `$persistForStudent` is true, saves under storage/resume_photos/ and returns relative path.
 * When false (guest PDF generation), saves a temporary file under sys_get_temp_dir() to delete after PDF output.
 */
function aits_process_resume_photo_upload(?array $file, bool $persistForStudent, int $studentPk = 0): array
{
    if ($file === null || !isset($file['error']) || (int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'is_temp' => false];
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Photo upload failed. Please upload a valid JPG or PNG image (max 2 MB).'];
    }

    $maxBytes = 2 * 1024 * 1024;
    if ((int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Profile photo must be 2 MB or smaller.'];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Invalid photo upload payload.'];
    }

    $imgInfo = @getimagesize($tmpName);
    if (!$imgInfo || !in_array((int)$imgInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return ['ok' => false, 'error' => 'Only JPG and PNG profile photos are supported.'];
    }

    $ext = ((int)$imgInfo[2] === IMAGETYPE_PNG) ? 'png' : 'jpg';

    if ($persistForStudent && $studentPk > 0) {
        $dir = dirname(__DIR__) . '/storage/resume_photos';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = 'stu_' . $studentPk . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest     = $dir . '/' . $filename;
        $relPath  = 'storage/resume_photos/' . $filename;
        $isTemp   = false;
    } else {
        $dest    = rtrim(sys_get_temp_dir(), '/\\') . '/aits_rp_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $relPath = $dest;
        $isTemp  = true;
    }

    // Re-encode through GD when available to sanitize metadata & polyglots
    $saved = false;
    if (function_exists('imagecreatefromjpeg') && function_exists('imagecreatefrompng')) {
        $im = ($ext === 'png') ? @imagecreatefrompng($tmpName) : @imagecreatefromjpeg($tmpName);
        if ($im !== false) {
            if ($ext === 'png') {
                // Convert alpha background to crisp white for FPDF compatibility
                $w = imagesx($im);
                $h = imagesy($im);
                $bg = imagecreatetruecolor($w, $h);
                $white = imagecolorallocate($bg, 255, 255, 255);
                imagefilledrectangle($bg, 0, 0, $w, $h, $white);
                imagecopy($bg, $im, 0, 0, 0, 0, $w, $h);
                imagedestroy($im);
                $destJpg = preg_replace('/\.png$/', '.jpg', $dest);
                $relPath = preg_replace('/\.png$/', '.jpg', $relPath);
                $saved   = @imagejpeg($bg, $destJpg, 90);
                imagedestroy($bg);
                $dest = $destJpg;
            } else {
                $saved = @imagejpeg($im, $dest, 90);
                imagedestroy($im);
            }
        }
    }

    if (!$saved) {
        $saved = @move_uploaded_file($tmpName, $dest);
    }

    if (!$saved || !is_file($dest)) {
        return ['ok' => false, 'error' => 'Unable to process uploaded profile photo.'];
    }

    return ['ok' => true, 'path' => $relPath, 'abs_path' => $dest, 'is_temp' => $isTemp];
}

/**
 * Resolve a stored resume photo path safely inside storage/resume_photos/.
 */
function aits_resolve_safe_resume_photo(?string $relPath): ?string
{
    if ($relPath === null || trim($relPath) === '') {
        return null;
    }

    // Handle temp guest upload path inside system temp dir
    $tempBase = realpath(sys_get_temp_dir());
    $candidate = realpath($relPath);
    if ($candidate !== false && $tempBase !== false && str_starts_with($candidate, $tempBase . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        return $candidate;
    }

    $baseDir = realpath(dirname(__DIR__) . '/storage/resume_photos');
    if ($baseDir === false) {
        return null;
    }

    $full = realpath(dirname(__DIR__) . '/' . ltrim(str_replace('\\', '/', $relPath), '/'));
    if ($full === false || !str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }

    return $full;
}
