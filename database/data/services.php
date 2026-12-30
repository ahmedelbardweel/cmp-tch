<?php

/*
 * The services the site offers a computer teacher in 1448, one line each, numbered as in the owner's list.
 * Every line becomes a service (content type). To add, rename or change a service, edit its line here before seeding,
 * or later on the site: "الخدمات" for the names and "المجاني والطلاب" for what is free.
 *
 * [number, slug, Arabic name, English name, free, what a free teacher gets in words, what a subscriber gets in words]
 *
 * free:   none    subscribers only
 *         all     everything
 * The two last values are only filled when the rule above does not say it all.
 *
 * Numbers that are not here:
 *   59, 60, 61  the professional licence: a course, see license_course.php
 *   55, 62-66   tools of the site and subscriptions in other platforms, not files
 */
return [
    // Preparing and explaining a lesson
    'lesson' => [
        [16, 'preparation', 'تحضير الدرس', 'Lesson preparation', 'none'],
        [7, 'goals', 'أهداف التعليم', 'Learning goals', 'all'],
        [32, 'presentation', 'العرض التقديمي', 'Presentation', 'none'],
        [28, 'story', 'قصة نصية قصيرة', 'Short story', 'none'],
        [57, 'story-video', 'فيديو قصة', 'Story video', 'none'],
        [27, 'intro-video', 'فيديو مدخل الحصة', 'Lesson opening video', 'none', null, 'جميع المراحل الدراسية'],
        [56, 'explain-video', 'فيديو شرح محتوى الكتاب', 'Book explanation video', 'none', null, 'المرحلة المتوسطة (نظري وعملي)'],
        [34, 'article', 'مقال الدرس مع شرح قناة عين', 'Lesson article with Ain channel', 'all'],
        [29, 'homeland', 'الربط بالدين والوطن', 'Faith and homeland link', 'none'],
        [33, 'concept-map', 'خريطة مفاهيمية', 'Concept map', 'none', null, 'كل درس ووحدة'],
        [38, 'thinking-skills', 'مهارات التفكير', 'Thinking skills', 'none'],
        [19, 'active-learning', 'التعلم النشط المنظم', 'Structured active learning', 'all'],
        [54, 'vark', 'أنماط التعلم VARK', 'VARK learning styles', 'none'],
        [31, 'welcome', 'عرض ترحيبي لبداية العام', 'Welcome presentation', 'none'],
        [30, 'awareness', 'همسات توعوية', 'Awareness notes', 'all'],
    ],

    // Exams
    'exams' => [
        [1, 'exam', 'اختبار الوحدة', 'Unit exam', 'none', null, 'نظري وعملي'],
        [2, 'periodic-exam', 'الاختبار الفتري', 'Periodic exam', 'none', null, 'نظري وعملي وبدون معمل'],
        [3, 'diagnostic-exam', 'الاختبار التشخيصي', 'Diagnostic exam', 'none'],
        [4, 'final-exam', 'الاختبار النهائي', 'Final exam', 'none', null, 'مع الدور الثاني'],
        [14, 'question-bank', 'بنك الأسئلة', 'Question bank', 'none'],
    ],

    // Homework and checking a lesson
    'homework' => [
        [26, 'paper-assessment', 'تقويم الدرس الورقي', 'Paper lesson assessment', 'none'],
        [25, 'online-assessment', 'تقويم الدرس الإلكتروني', 'Online lesson assessment', 'none'],
        [24, 'online-homework', 'الواجب الإلكتروني لكل حصة', 'Online homework', 'none'],
        [35, 'homework-repeat', 'تكرار الواجب الإلكتروني', 'Repeated online homework', 'none'],
        [36, 'competition', 'المسابقات', 'Competitions', 'none'],
    ],

    // What the owner calls a booklet
    'booklets' => [
        [45, 'worksheet', 'أوراق العمل والمشاريع', 'Worksheets and projects', 'none', null, 'جميع الدروس مع الحل'],
        [46, 'class-activities', 'الأنشطة الصفية والواجبات', 'Class activities and homework', 'none'],
        [47, 'summary', 'الملخصات', 'Summaries', 'none'],
        [48, 'enrichment', 'الخطط الإثرائية', 'Enrichment plans', 'none'],
        [49, 'enrichment-video', 'إثراءات فيديو', 'Enrichment videos', 'none'],
        [50, 'weekly-plan', 'الخطة الأسبوعية', 'Weekly plan', 'none', 'الأسبوع الأول', 'جميع الأسابيع'],
        [51, 'remedial', 'الخطة العلاجية', 'Remedial plan', 'none', null, 'جميع الوحدات مع الحل'],
        [52, 'basic-skills', 'المهارات الأساسية', 'Basic skills', 'none'],
        [53, 'strategies', 'مذكرة الاستراتيجيات', 'Teaching strategies', 'none'],
    ],

    // Plans, and helping students who fell behind
    'plans' => [
        [13, 'content-plan', 'خطوط المحتوى', 'Content outline', 'all'],
        [15, 'curriculum-plan', 'توزيع المنهج', 'Curriculum plan', 'none'],
        [6, 'learning-loss-paper', 'الفاقد التعليمي (ورقي)', 'Learning loss (paper)', 'none'],
        [5, 'learning-loss-online', 'الفاقد التعليمي (إلكتروني)', 'Learning loss (online)', 'none'],
    ],

    // Records, marks and analysis
    'records' => [
        [17, 'follow-up', 'سجلات المتابعة', 'Follow-up records', 'none'],
        [18, 'active-learning-record', 'السجل الإلكتروني للتعلم النشط', 'Active learning e-record', 'none'],
        [44, 'grade-plan', 'توزيع الدرجات', 'Marks distribution', 'all'],
        [11, 'results-analysis', 'برنامج تحليل النتائج', 'Results analysis program', 'none'],
        [12, 'item-analysis', 'برنامج تحليل الفقرات', 'Item analysis program', 'none'],
        [43, 'reports', 'تقارير جاهزة', 'Ready reports', 'none'],
    ],

    // Books and references
    'books' => [
        [20, 'student-book', 'كتاب الطالب', 'Student book', 'all', 'كامل الكتاب', 'كامل الكتاب، ومقسّم'],
        [21, 'book-solutions', 'حلول كتاب الطالب', 'Student book solutions', 'none'],
        [22, 'teacher-guide', 'دليل المعلم', 'Teacher guide', 'all', 'كامل الدليل', 'كامل الدليل، ومقسّم'],
        [23, 'book-attachments', 'مرفقات المنهج', 'Curriculum attachments', 'all'],
        [37, 'glossary', 'المسرد', 'Glossary', 'none'],
    ],

    // Programs and the computer lab
    'lab' => [
        [8, 'code', 'الأكواد البرمجية', 'Program code', 'none'],
        [9, 'programs', 'البرامج', 'Programs', 'all'],
        [10, 'program-alternatives', 'دليل البدائل للبرامج', 'Guide to alternative programs', 'all'],
        [58, 'lab-backup', 'نسخ احتياطية للمعامل', 'Lab backups', 'all'],
    ],

    // The teacher's own file
    'portfolio' => [
        [40, 'paper-portfolio', 'ملف الإنجاز الورقي', 'Paper portfolio', 'none', 'نموذج واحد', 'سبعة نماذج مع استمارات جاهزة'],
        [41, 'online-portfolio', 'ملف الإنجاز الإلكتروني', 'Online portfolio', 'none'],
        [39, 'certificates', 'نماذج وشهادات الشكر', 'Thank-you certificates', 'none', 'نموذج واحد', 'عشرة نماذج'],
        [42, 'cv', 'السيرة الذاتية', 'CV', 'none'],
    ],
];
