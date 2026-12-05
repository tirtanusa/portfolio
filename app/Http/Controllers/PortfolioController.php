<?php

namespace App\Http\Controllers;

use App\Services\ChessStatsService;
use App\Services\GitHubStatsService;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    /**
     * Display the portfolio landing page populated with English CV data, GitHub calendar, and Chess.com stats.
     */
    public function index(GitHubStatsService $gitHubStatsService, ChessStatsService $chessStatsService): View
    {
        return view('portfolio', [
            'profile' => [
                'name' => 'Tirtanusa Kurnia Adhi Perdana',
                'initials' => 'TK',
                'title' => 'Full Stack Developer',
                'location' => 'Serang, Banten, Indonesia',
                'workPreference' => 'Open to Remote/Relocation',
                'email' => 'info@tirtanusa.dev',
                'phone' => '+62 895-6348-98209',
                'website' => 'https://tirtanusa.dev',
                'websiteLabel' => 'tirtanusa.dev',
                'bio' => 'High-achieving Full Stack Developer (GPA 3.93) with deep expertise in React, Laravel, PostgreSQL, and MySQL alongside AI/NLP research experience. Led technical mentoring for 100+ students across 5 courses and successfully developed AI models with strong performance metrics (BLEU 74.23). Bangkit Academy graduate skilled in integrating AI solutions into end-to-end web applications, focused on system efficiency and technical excellence to deliver strategic value for teams.',
                'heroImage' => 'media/LEGO-IFY.png',
                'avatarImage' => 'media/profile-pic.JPG',
                'cvFile' => 'CV-Tirtanusa-Kurnia-Adhi-Perdana.pdf',
                'cvDownloadName' => 'CV-Tirtanusa-Kurnia-Adhi-Perdana.pdf',
                'availability' => 'Available for work',
            ],
            'typewriterWords' => [
                'Tirtanusa',
                'a Full Stack Dev',
                'an AI/NLP Dev',
                'an Engineer',
            ],
            'socials' => [
                [
                    'icon' => 'linkedin',
                    'label' => 'LinkedIn',
                    'url' => 'https://www.linkedin.com/in/tirtanusakurnia/',
                ],
                [
                    'icon' => 'github',
                    'label' => 'GitHub',
                    'url' => 'https://github.com/tirtanusa/',
                ],
                [
                    'icon' => 'globe',
                    'label' => 'Website',
                    'url' => 'https://tirtanusa.dev',
                ],
                [
                    'icon' => 'mail',
                    'label' => 'Email',
                    'url' => 'mailto:info@tirtanusa.dev',
                ],
            ],
            'educations' => [
                [
                    'institution' => 'Universitas Ahmad Dahlan',
                    'location' => 'Yogyakarta, Indonesia',
                    'period' => 'September 2021 – September 2025',
                    'program' => 'S.Kom in Informatics | GPA: 3.93',
                    'thesis' => 'Thesis: Building a Classification Model Using IndoBERT',
                ],
            ],
            'trainings' => [
                [
                    'title' => 'Fullstack Web Development Batch 2',
                    'provider' => 'Dibimbing.id',
                    'period' => 'December 2025 – June 2026',
                ],
                [
                    'title' => 'Machine Learning Path',
                    'provider' => 'Bangkit Academy',
                    'period' => 'February 2024 – July 2024',
                ],
            ],
            'skillCategories' => [
                [
                    'title' => 'Full-Stack & Backend',
                    'items' => ['React', 'Laravel', 'PHP', 'JavaScript', 'Go', 'PostgreSQL', 'MySQL'],
                ],
                [
                    'title' => 'AI & NLP',
                    'items' => ['Python', 'TensorFlow', 'Hugging Face'],
                ],
                [
                    'title' => 'Soft Skills',
                    'items' => ['Leadership', 'Problem Solving', 'Team Collaboration & Communication'],
                ],
                [
                    'title' => 'Languages',
                    'items' => ['Indonesian (Native)', 'English (C1 Advanced)'],
                ],
            ],
            'projects' => [
                [
                    'title' => 'CineSuggest – Movie Recommendation System',
                    'subtitle' => 'Bangkit Capstone',
                    'period' => 'March 2024 – April 2024',
                    'description' => 'Built a predictive model that recommends movies and series based on user preferences.',
                    'tools' => ['Python', 'TensorFlow'],
                    'image' => 'media/no-image.jpg',
                ],
                [
                    'title' => 'IndoT5 Minang-Indonesian',
                    'subtitle' => 'Translation & Spellcheck System',
                    'period' => 'December 2025 – Present',
                    'description' => 'Trained an IndoT5 translation model on 16,000 sentence pairs (BLEU 74.23; CHRF 88.06) integrated with a 4-page web interface and a 96% accuracy spellcheck system.',
                    'tools' => ['Python', 'IndoT5', 'Levenshtein', 'Jaro-Winkler', 'Peter Norvig'],
                    'image' => 'media/no-image.jpg',
                ],
                [
                    'title' => 'IndoBERT Text Classification',
                    'subtitle' => 'Undergraduate Thesis',
                    'period' => '2025',
                    'description' => 'Built and evaluated an Indonesian text classification model using the IndoBERT architecture.',
                    'tools' => ['Python', 'IndoBERT', 'Hugging Face'],
                    'image' => 'media/no-image.jpg',
                ],
                [
                    'title' => 'Project Overwatch',
                    'subtitle' => 'Mobile Programming Capstone',
                    'description' => 'Built a mobile crime-reporting application integrated with Google Maps to pinpoint incident locations and streamline public safety reporting.',
                    'image' => 'media/no-image.jpg',
                    'tools' => ['Flutter', 'Firebase']
                ],
                [
                    'title' => 'SPEML POC',
                    'subtitle' => 'NLP Research Collaboration',
                    'description' => 'Developed a proof-of-concept NLP project in collaboration with an NLP lecturer aimed at preserving low-resource regional languages, focusing on Minangkabau.',
                    'image' => 'media/SPEML POC.png',
                    'tools' => ['Transformers', 'HuggingFace', 'Python', 'Django']
                ],
                [
                    'title' => 'Barber.ID',
                    'subtitle' => 'Dibimbing.id Capstone',
                    'description' => 'Created a barbershop booking and queue system that enables customers to monitor the number of queues ahead of them in real time.',
                    'image' => 'media/Barber booking system app.png',
                    'tools' => ['ReactJs', 'Laravel', 'MySQL','PHP','TailwindCSS']
                ],
                [
                    'title' => 'Simple Wallet App',
                    'subtitle' => 'Personal Finance App',
                    'description' => 'Built a lightweight digital wallet application for recording and managing everyday balances and transactions.',
                    'image' => 'media/Simple Wallet App.png',
                    'tools' => ['ReactJs', 'Laravel', 'MySQL','PHP','TailwindCSS']
                ],
            ],
            'experiences' => [
                [
                    'role' => 'Web Development Intern',
                    'company' => 'Aksesmu x MagangHub',
                    'period' => 'August 2026 – Present',
                    'location' => 'Tangerang, Banten',
                    'highlights' => [
                        'Contributed to developing an activity tracking feature to monitor user activity across 35 cross-division dashboards using Laravel, Go, and PostgreSQL.',
                        'Participated in planning analytical dashboard refactoring to reduce code complexity by applying clean code principles, improving readability and maintainability.',
                        'Adapted to the existing codebase and team workflows through onboarding and ongoing project reviews.',
                    ],
                ],
                [
                    'role' => 'Research Assistant (NLP)',
                    'company' => 'Universitas Ahmad Dahlan',
                    'period' => 'December 2025 – Present',
                    'location' => 'Yogyakarta, Indonesia',
                    'highlights' => [
                        'IndoT5 Minang-Indonesian Project (Translation & Spellcheck System): trained an IndoT5 translation model in Python on 16,000 Minang-Indonesian sentence pairs alongside an NLP lecturer, achieving a BLEU score of 74.23 and CHRF score of 88.06.',
                        'Built a 4-page web interface (Dashboard, Translate, Spellchecker, Combined) integrating the translation model with a 96% accuracy spellcheck system.',
                        'Implemented and compared 3 algorithms (Levenshtein, Jaro-Winkler, Peter Norvig) based on accuracy and 0.3–4 second response time.',
                    ],
                ],
                [
                    'role' => 'Laboratory Assistant',
                    'company' => 'Universitas Ahmad Dahlan Laboratory',
                    'period' => 'January 2022 – December 2024',
                    'location' => 'Yogyakarta, Indonesia',
                    'highlights' => [
                        'Independently led lab sessions (without lecturer supervision) for 3–4 classes per semester with 20–30 students per slot (60–120 students per semester), covering 5 courses over 4 semesters.',
                        'Authored 2 NLP practicum modules (14 pages) used by all UAD students enrolled in the NLP course, covering LLM implementation as a Minang–Indonesian translator and LLM performance evaluation.',
                        'Mentored 100+ students across cohorts over 4 active semesters.',
                    ],
                ],
            ],
            'githubStats' => $gitHubStatsService->getContributionStats(),
            'chessStats' => $chessStatsService->getChessStats(),
        ]);
    }
}
