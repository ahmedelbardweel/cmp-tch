/**
 * Every page of the guided tour, in the order of the side menu.
 *   page   the Inertia component; `when` tells apart pages that share one
 *   href   where it opens, or `link`: a link on the page before it, such as the first subject
 *   nav    its link in the side menu. Without that link the person may not open the page
 *   can    the permission of a page that has no link of its own
 *   steps  [where, title ar, title en, text ar, text en, press]
 * `where` is a selector, or a list of which the first visible one is lit. A step whose part is not
 * on the page, such as the rows of an empty list, is left out. `press` opens the part first: only
 * buttons that show a form or a tab, never one that saves or deletes.
 */
const TITLE = 'main [data-tour="title"]';
const ACTIONS = 'main [data-tour="actions"]';
const TOOLBAR = 'main [data-tour="toolbar"]';
const FORM = 'main [data-tour="form"]';
const ADD = `${ACTIONS} [data-tour="add"]`;
// An empty list is explained too, on the box that says it is empty
const EMPTY = 'main > :last-child';
const ROW = ['main tbody tr:has(button, a)', 'main [data-tour="row"]', EMPTY];
const part = (n) => `${FORM} form > div:nth-of-type(${n})`;

const bell = ['header [data-tour="bell"]', 'الإشعارات', 'Notifications', 'يظهر رقم عند وصول جديد. اضغط الجرس لترى آخر الإشعارات.', 'A number shows when something is new. Press the bell to see the latest.'];
const looks = ['header [data-tour="looks"]', 'اللغة والمظهر', 'Language & look', 'من هنا تغيّر لغة الموقع، وتختار المظهر الفاتح أو الداكن.', 'Change the language, and choose the light or dark look.'];
const search = (ar, en) => ['header [data-tour="search"]', 'البحث', 'Search', ar, en];
const me = ['header [data-tour="me"]', 'حسابك', 'Your account', 'اضغط الدائرة لترى بياناتك، وتعدّل حسابك، وتسجّل الخروج.', 'Press the circle to see your details, edit your account, and log out.'];
const menu = (ar, en) => [['aside nav', 'header [data-tour="menu"]'], 'القائمة', 'The menu', ar, en];

const mine = {
    page: 'Notifications/Mine', href: '/my-notifications', icon: 'bell',
    title: ['كل الإشعارات', 'All notifications'], text: ['كل ما وصلك من تنبيهات، حتى القديم منها.', 'Every alert you received, old ones included.'],
    steps: [
        [TOOLBAR, 'الكل وغير المقروء', 'All or unread', 'اعرض كل الإشعارات أو التي لم تقرأها فقط، وحدّدها كلها كمقروءة بضغطة.', 'Show all alerts or only the unread, and mark them all as read at once.'],
    ],
};

const account = {
    page: 'Profile/Show', href: '/profile', nav: '/profile', icon: 'account',
    title: ['حسابي', 'My account'], text: ['بياناتك وكلمة المرور وأجهزتك وحماية حسابك.', 'Your details, password, devices, and security.'],
    steps: [
        [['aside [data-tour="again"]', 'header [data-tour="menu"]'], 'الجولة مرة أخرى', 'The tour again', 'زر «جولة تعريفية» في آخر القائمة يعيد الجولة كاملة متى أردت.', '"Take the tour" at the end of the menu starts the whole tour again.'],
        ['main [role="tablist"]', 'أقسام حسابك', 'Parts of your account', 'اضغط القسم لتفتحه. وصورتك واسمك فوق الأقسام دائمًا.', 'Press a part to open it. Your photo and name stay above.'],
        ['#details', 'ملفك الشخصي', 'Your profile', 'عدّل اسمك وبريدك ثم احفظ. وتغيّر صورتك من الزر بجانبها.', 'Edit your name and email, then save. Change your photo from the button beside it.', 'main [data-tab="details"]'],
        ['#security', 'كلمة المرور والحماية', 'Password & security', 'تغيير كلمة المرور يُخرجك من أجهزتك الأخرى. وعند تفعيل الحماية الإضافية يُطلب رمز من هاتفك في كل دخول.', 'Changing the password signs out your other devices. With extra security on, each sign-in also asks for a code from your phone.', 'main [data-tab="security"]'],
        ['#devices', 'أجهزتك', 'Your devices', 'الأجهزة التي دخلت منها. سمِّ كل جهاز لتعرفه، أو سجّل خروجه، أو أزله. وتحتها آخر نشاط في حسابك.', 'Devices you signed in from. Name them, sign them out, or remove them. Your recent activity is below.', 'main [data-tab="devices"]'],
        ['#emails', 'رسائل البريد', 'Emails', 'اختر هل تصلك الإشعارات على بريدك. تنبيهات الأمان تصلك دائمًا.', 'Choose whether alerts reach your email. Security alerts always do.', 'main [data-tab="emails"]'],
    ],
};

const teacher = [
    {
        page: 'TeacherHome', href: '/dashboard', icon: 'dashboard',
        title: ['الرئيسية', 'Home'], text: ['أول صفحة تراها عند الدخول، وفيها مختصر ما تحتاجه.', 'The first page you see, with a summary of what you need.'],
        steps: [
            menu('كل صفحات حسابك هنا. سنمر عليها واحدة واحدة.', 'All your pages are here. We will go through them one by one.'),
            bell, looks, me,
            ['[data-tour="access"]', 'ما يفتحه لك حسابك', 'What your account opens', 'هنا تعرف هل حسابك مجاني أم مشترك، وإلى متى.', 'See whether your account is free or subscribed, and until when.'],
            search('بحث واحد لكل الموقع: اكتب كلمة من اسم الملف أو الدرس أو المادة، مثل: بايثون، واضغط النتيجة لتفتحها.', 'One search for everything: type a word from a file, lesson or subject, such as Python, then press a result to open it.'),
            ['main [data-tour="subjects"]', 'موادك', 'Your subjects', 'المواد التي تدرّسها هذا الفصل. اضغط المادة لتفتح ملفاتها.', 'The subjects you teach this semester. Press one to open its files.'],
            ['main [data-tour="newest"]', 'أحدث الملفات', 'Newest files', 'آخر ما أُضيف في موادك، وتحمّله من هنا مباشرة.', 'The latest files in your subjects, ready to download here.'],
        ],
    },
    {
        page: 'Library/Index', when: (p) => !p.curriculum && !p.search, href: '/library', nav: '/library', icon: 'library',
        title: ['موادي', 'My subjects'], text: ['كل المواد التي اخترتها، ومنها تصل إلى الدروس والملفات.', 'All the subjects you chose, and the way to their lessons and files.'],
        steps: [
            [`${TOOLBAR} select`, 'الفصل الدراسي', 'Semester', 'غيّر الفصل لترى مواده وملفاته.', 'Change the semester to see its subjects and files.'],
            [`${TOOLBAR} [data-tour="choose"]`, 'تعديل موادك', 'Edit your subjects', '«تعديل موادي» لتغيير المواد التي تدرّسها، و«مادة أخرى» لتصفّح مادة لا تدرّسها.', '"Edit my subjects" changes what you teach. "Another subject" opens one you do not teach.'],
            ['main [data-tour="ready"]', 'بطاقة المادة', 'A subject card', 'فيها الصف والمادة وعدد الملفات، وهل كلها مفتوحة لك أم المجاني فقط.', 'It shows the grade, the subject, the number of files, and whether all are open to you.'],
            ['main [data-tour="waiting-subjects"]', 'مواد بلا ملفات بعد', 'Without files yet', 'تُضاف ملفاتها لاحقًا، ويمكنك الآن رؤية دروسها.', 'Their files come later. You can see the lessons now.'],
            ['main [data-tour="filter"]', 'تصفية المواد', 'Filter', 'اختر المرحلة والمادة لتقصير القائمة فتجد ما تدرّسه أسرع.', 'Pick a stage and a subject to shorten the list and find what you teach.'],
            ['main [data-tour="chooser"]', 'اختيار المواد', 'Choosing subjects', 'حدّد المواد التي تدرّسها ثم احفظ، فتظهر لك كل مرة.', 'Choose the subjects you teach, then save. They will appear every time.'],
        ],
    },
    {
        page: 'Library/Index', when: (p) => p.curriculum, link: 'main a[href*="curriculum_id="]', nav: '/library', icon: 'file',
        title: ['صفحة المادة', 'A subject page'], text: ['كل ملفات المادة مرتبة بأكثر من طريقة.', 'All files of the subject, arranged in more than one way.'],
        steps: [
            ['main [role="tablist"]', 'طريقة العرض', 'Ways to browse', 'تنقّل بين أنواع الملفات والدروس وتوزيع المنهج.', 'Switch between file types, lessons, and the weekly plan.'],
            ['main [data-tour="types"]', 'أنواع الملفات', 'File types', 'اختر النوع، مثل أوراق العمل، لتظهر ملفاته وحدها.', 'Choose a type, such as worksheets, to see only its files.', 'main [data-tab="types"]'],
            ['main [data-tour="unit"]', 'الدروس', 'Lessons', 'كل وحدة وتحتها دروسها. اضغط اسم الوحدة لفتحها أو إغلاقها.', 'Each unit with its lessons. Press a unit to open or close it.', 'main [data-tab="lessons"]'],
            ['main article', 'الملف', 'A file', 'اسم الملف ونوعه. زر التحميل ينزّله، والنجمة تحفظه في المفضلة. الملف غير المفتوح لك يظهر عليه «اشترك للتحميل».', 'Its name and type. Download saves it, and the star adds it to favorites. A file that is not open to you says "Subscribe to download".', 'main [data-tab="lessons"]'],
            ['main [data-tour="weeks"]', 'توزيع المنهج', 'Weekly plan', 'ما يُدرّس في كل أسبوع من الفصل.', 'What is taught in each week of the semester.', 'main [data-tab="plan"]'],
        ],
    },
    {
        page: 'Library/Bookmarks', href: '/library/bookmarks', nav: '/library/bookmarks', icon: 'bookmark',
        title: ['المفضلة', 'Favorites'], text: ['الملفات التي ضغطت نجمتها. اضغط النجمة مرة ثانية لإزالة الملف.', 'Files you starred. Press the star again to remove one.'],
        steps: [],
    },
    {
        page: 'Courses/Index', href: '/courses', nav: '/courses', icon: 'course',
        title: ['الرخصة المهنية', 'Professional licence'], text: ['شرح معايير الرخصة وأسئلتها، ودورات قصيرة لمعلمي الحاسب.', 'The licence standards and questions, and short courses for computer teachers.'],
        steps: [
            ['main [data-tour="course"]', 'بطاقة الدورة', 'A course card', 'عدد الدروس وما أنجزته منها. الدورة غير المفتوحة لك قد يكون فيها دروس مجانية تجربها.', 'The number of lessons and how many you finished. A closed course may have free lessons to try.'],
        ],
    },
    {
        page: 'Courses/Show', link: 'main a[href^="/courses/"]', nav: '/courses', icon: 'course',
        title: ['صفحة الدورة', 'A course page'], text: ['تشاهد الدروس هنا متى شئت، ويُحفظ تقدمك.', 'Watch the lessons any time. Your progress is saved.'],
        steps: [
            ['main [data-tour="lesson"]', 'الدرس', 'The lesson', 'فيديو الدرس وشرحه، وتحته المرفق إن وُجد.', 'The lesson video and notes, with the file below it if there is one.'],
            ['main [data-tour="progress"]', 'تقدمك', 'Your progress', 'كم درسًا أنجزت من الدورة.', 'How many lessons you finished.'],
        ],
    },
    {
        page: 'Store/MyPurchases', href: '/my-purchases', nav: '/my-purchases', icon: 'file',
        title: ['مشترياتي', 'My purchases'], text: ['ما اشتريته من المتجر، وتحمّله من هنا.', 'What you bought from the store, ready to download.'],
        steps: [
            ['aside a[href="/store"]', 'المتجر', 'The store', 'منتجات تُشترى وحدها دون اشتراك، مثل العروض الجاهزة.', 'Items sold on their own without a subscription, such as ready slides.'],
            [['main [data-tour="row"]', EMPTY], 'المنتج', 'An item', 'اضغط «تحميل» لتنزيل ما اشتريته. يظهر عدد مرات التحميل المتبقية.', 'Press Download to get what you bought. The number of downloads left is shown.'],
        ],
    },
    {
        page: 'Subscriptions/Index', href: '/subscriptions', nav: '/subscriptions', icon: 'billing',
        title: ['اشتراكي', 'My subscription'], text: ['اشتراكك الحالي والباقات التي يمكنك الاشتراك فيها.', 'Your current subscription and the plans you can choose.'],
        steps: [
            ['main [data-tour="status"]', 'وضعك الآن', 'Where you stand', 'ما هو مفتوح لك الآن، وما يفتحه الاشتراك.', 'What is open to you now, and what a subscription opens.'],
            ['main [data-tour="plan"]', 'الباقة', 'A plan', 'السعر والمدة وما تشمله. إن كان لديك كود خصم فاكتبه واضغط «تطبيق»، ثم اشترك وادفع.', 'The price, the length, and what it includes. If you have a coupon, apply it, then subscribe and pay.'],
            [ACTIONS, 'اشتراكاتك السابقة', 'Past subscriptions', 'كل ما اشتركت فيه من قبل مع المبلغ والتاريخ.', 'Everything you subscribed to, with amounts and dates.'],
        ],
    },
    account,
    {
        page: 'Reviews/Submit', href: '/my-review', nav: '/my-review', icon: 'star',
        title: ['شاركنا رأيك', 'Share your review'], text: ['اكتب تجربتك مع الموقع.', 'Tell us about your experience.'],
        steps: [
            ['main form', 'تقييمك', 'Your rating', 'اختر عدد النجوم واكتب رأيك ثم أرسله. يظهر في الصفحة الرئيسية بعد مراجعته.', 'Choose the stars, write your review, and send it. It appears on the home page after we check it.'],
        ],
    },
    mine,
];

const staff = [
    {
        page: 'Dashboard', href: '/dashboard', icon: 'dashboard',
        title: ['لوحة التحكم', 'Dashboard'], text: ['ملخص الموقع كله في صفحة واحدة.', 'The whole site on one page.'],
        steps: [
            menu('كل أقسام الإدارة هنا. القسم الذي بجانبه سهم يفتح صفحات تحته. سنمر عليها كلها بالترتيب.', 'All admin sections are here. A section with an arrow opens more pages. We will go through all of them in order.'),
            ['aside [data-tour="reorder"]', 'ترتيب القائمة', 'Order of the menu', 'من هنا ترتّب الأقسام كما يناسبك، والترتيب خاص بك.', 'Arrange the sections as you like. The order is only for you.'],
            bell, looks, me,
            search('بحث واحد لكل الموقع: اكتب اسم ملف أو معلم، أو رقم فاتورة أو طلب، واضغط النتيجة لتفتحها.', 'One search for everything: type the name of a file or a teacher, or an invoice or order number, then press a result to open it.'),
            ['main [data-tour="new-file"]', 'إضافة ملف', 'Add a file', 'طريق مختصر لرفع ملف جديد.', 'A shortcut to upload a new file.'],
            ['main [data-tour="waiting"]', 'ينتظر قرارك', 'Waiting for you', 'ملفات وأجهزة ورسائل تحتاج موافقتك أو ردك. ابدأ يومك من هنا.', 'Files, devices, and messages that need your decision. Start your day here.'],
            ['main [data-tour="numbers"]', 'أرقام الموقع', 'Site numbers', 'المستخدمون والاشتراكات والإيرادات والملفات. اضغط الرقم لتفاصيله.', 'Users, subscriptions, revenue, and files. Press a number for details.'],
            ['main [data-tour="sections"]', 'أقسام الإدارة', 'Sections', 'روابط سريعة لأكثر الأقسام استخدامًا.', 'Quick links to the sections used most.'],
            ['main [data-tour="logs"]', 'آخر العمليات', 'Recent activity', 'آخر ما فعله الموظفون والمعلمون في الموقع.', 'The latest actions of staff and teachers.'],
        ],
    },
    {
        page: 'Content/Index', when: (p) => !p.curriculum && !p.search, href: '/content', nav: '/content', icon: 'content',
        title: ['المواد ودروسها', 'Subjects & lessons'], text: ['كل مواد الموقع مرتبة حسب المرحلة والصف. من هنا تضيف الدروس والملفات.', 'All subjects by stage and grade. Add lessons and files from here.'],
        steps: [
            [`${TOOLBAR} [data-tour="semester"]`, 'الفصل الدراسي', 'Semester', 'المواد المعروضة هي مواد هذا الفصل. غيّره لترى مواد فصل آخر.', 'The subjects shown belong to this semester. Change it to see another.'],
            ['main [data-tour="stage"]', 'المرحلة وموادها', 'A stage and its subjects', 'لكل مرحلة قسم، وتحته بطاقة لكل مادة.', 'Each stage has a section with one card for each subject.'],
            ['main a[href*="curriculum_id="]', 'بطاقة المادة', 'A subject card', 'الصف، ثم اسم المادة، ثم عدد ملفاتها. الضغط عليها يفتح دروسها وملفاتها.', 'The grade, the subject, and the number of files. Pressing it opens its lessons and files.'],
            [`${FORM}`, 'إضافة مادة إلى صف', 'Adding a subject', 'زر «+ إضافة مادة» يفتح هذا النموذج: اختر الصف ثم المادة ثم احفظ. إن لم تجد الصف أو المادة فأول خيار في القائمة «+ إضافة».', 'The "+ Add subject" button opens this form: choose the grade and subject, then save. If one is missing, the first option of the list is "+ Add".', `${TOOLBAR} [data-tour="add"]`],
        ],
    },
    {
        page: 'Content/Index', when: (p) => p.curriculum, link: 'main a[href*="curriculum_id="]', nav: '/content', icon: 'library',
        title: ['صفحة المادة', 'A subject page'], text: ['كل ما يخص مادة واحدة: ملفاتها ودروسها وتوزيعها على الأسابيع.', 'Everything of one subject: files, lessons, and the weekly plan.'],
        steps: [
            ['main [role="tablist"]', 'أقسام المادة', 'Parts of the subject', 'أنواع الملفات، والدروس، وتوزيع المنهج.', 'File types, lessons, and the weekly plan.'],
            ['main [data-tour="add-file"]', 'إضافة ملف', 'Add a file', 'يرفع ملفًا إلى المادة كلها، مثل كتاب الطالب. وملف الدرس تضيفه من الزر بجانب اسم الدرس.', 'Uploads a file for the whole subject, such as the student book. A file of one lesson is added from the button beside the lesson.'],
            ['main [data-tour="types"]', 'أنواع الملفات', 'File types', 'كل نوع وعدد ملفاته. اضغط النوع لترى ملفاته.', 'Each type with its number of files. Press one to see them.', 'main [data-tab="types"]'],
            ['main [data-tour="unit"]', 'الوحدة ودروسها', 'A unit and its lessons', 'اضغط اسم الوحدة لفتحها. منها تضيف درسًا أو تعدّل الاسم أو تحذف.', 'Press a unit to open it. Add a lesson, rename, or delete from here.', 'main [data-tab="lessons"]'],
            ['main article', 'الملف', 'A file', 'المعاينة تفتح الملف، و«تعديل» لتغيير بياناته، وتستطيع إخفاءه عن المعلمين أو حذفه.', 'Preview opens the file and Edit changes its details. You can also hide it from teachers or delete it.', 'main [data-tab="lessons"]'],
            ['main [data-tour="add-unit"]', 'إضافة وحدة', 'Add a unit', 'تضيف وحدة جديدة في آخر المادة، ثم تضيف دروسها.', 'Adds a new unit at the end of the subject. Then add its lessons.', 'main [data-tab="lessons"]'],
            ['main [data-tour="weeks"]', 'توزيع المنهج', 'Weekly plan', 'حدّد درس كل أسبوع من الفصل بزر «+ إضافة أسبوع». يراه المعلم الذي تشمله باقته.', 'Set the lesson of each week with "+ Add week". Teachers whose plan includes it can see it.', 'main [data-tab="plan"]'],
        ],
    },
    {
        page: 'Content/Form', when: (p) => !p.item, href: '/content/create', can: 'content.create', icon: 'paperclip',
        title: ['إضافة ملف', 'Add a file'], text: ['رفع ملف جديد ليجده المعلم داخل مادته.', 'Upload a new file for teachers to find in their subject.'],
        steps: [
            ['main [data-tour="place"]', 'مكان الملف', 'Where it goes', 'اختر الفصل ثم المرحلة والصف والمادة، ثم الوحدة والدرس. أول خيار في كل قائمة «+ إضافة» إن لم تجد ما تريد.', 'Choose the semester, stage, grade, and subject, then the unit and lesson. The first option of each list is "+ Add" if something is missing.'],
            ['main [data-tour="upload"]', 'رفع الملف', 'Upload', 'اضغط هنا أو اسحب الملف إليه. حتى 25 ميجابايت.', 'Press here or drop the file. Up to 25 MB.'],
            ['main [data-tour="type"]', 'نوع الملف', 'File type', 'تحته يجد المعلم الملف، مثل: ورقة عمل أو اختبار.', 'Teachers find the file under it, such as worksheet or exam.'],
            ['#file-title', 'عنوان الملف', 'File title', 'الاسم الذي يراه المعلم، فاجعله واضحًا.', 'The name teachers see, so keep it clear.'],
            ['main details', 'خيارات إضافية', 'More options', 'ليست مطلوبة: وصف مختصر، وهل الملف مجاني أو للمشتركين، وهل يظهر للطلاب، ونوع الأسئلة وصعوبتها.', 'Not required: a short note, free or for subscribers, shown to students or not, and the question type and difficulty.', 'main details:not([open]) > summary'],
            [['main [data-tour="publish"]', 'main [data-tour="approval"]'], 'الحفظ', 'Saving', '«حفظ ونشر» يظهره للمعلمين فورًا. ومن لا يملك صلاحية النشر يظهر له «إرسال للاعتماد». و«حفظ كمسودة» لتكمله لاحقًا.', '"Save & publish" shows it to teachers at once. Staff who cannot publish see "Send for approval". "Save as draft" keeps it for later.'],
        ],
    },
    {
        page: 'Content/Review', href: '/content/review', nav: '/content/review', icon: 'clock',
        title: ['اعتماد الملفات', 'File approval'], text: ['الملفات التي أرسلها الموظفون وتنتظر موافقتك قبل أن يراها المعلم.', 'Files sent by staff that wait for your approval before teachers see them.'],
        steps: [
            [`${TOOLBAR} nav`, 'حالة الملفات', 'File status', 'تنقّل بين المنتظر وبقية الحالات.', 'Switch between waiting files and the other statuses.'],
            [`${TOOLBAR} select`, 'المرحلة', 'Stage', 'اعرض ملفات مرحلة واحدة.', 'Show the files of one stage.'],
            [['main article', EMPTY], 'قرارك في الملف', 'Your decision', 'عاين الملف أولًا، ثم انشره أو أعده لمن أضافه مع كتابة المطلوب تعديله.', 'Preview the file, then publish it or send it back with a note on what to change.'],
        ],
    },
    {
        page: 'Content/Attachments', href: '/content/attachments', nav: '/content/attachments', icon: 'paperclip',
        title: ['كل الملفات', 'All files'], text: ['كل ملف مرفوع في الموقع في قائمة واحدة.', 'Every uploaded file in one list.'],
        steps: [
            [TOOLBAR, 'الصيغة', 'Format', 'اعرض صيغة واحدة مثل PDF.', 'Show one format such as PDF.'],
            [['main article', EMPTY], 'الملف', 'A file', 'اسمه ومكانه في الموقع، وأزرار الفتح والتنزيل والحذف.', 'Its name and place on the site, with open, download, and delete.'],
        ],
    },
    {
        page: 'Edu/Setup', when: (p, url) => !url.includes('section='), href: '/edu/setup', nav: '/edu/setup', icon: 'edu',
        title: ['الصفوف وأنواع الملفات', 'Grades & file types'], text: ['القوائم الأساسية التي يُبنى عليها الموقع. تُعدّل غالبًا مرة في بداية العام.', 'The basic lists of the site, usually edited once a year.'],
        steps: [
            ['main a[href*="section=stages"]', 'المراحل والصفوف', 'Stages & grades', 'المراحل، مثل المتوسطة، والصفوف داخل كل مرحلة.', 'Stages, such as middle school, and the grades in each.'],
            ['main a[href*="section=tracks"]', 'المسارات', 'Tracks', 'مسارات الثانوية، مثل مسار علوم الحاسب والهندسة.', 'High school tracks, such as computer science and engineering.'],
            ['main a[href*="section=subjects"]', 'المواد الدراسية', 'Subjects', 'أسماء المواد التي تختار منها عند إضافة مادة إلى صف.', 'The names you choose from when adding a subject to a grade.'],
            ['main a[href*="section=taxonomies"]', 'أنواع الملفات والأسئلة', 'File & question types', 'أنواع الملفات، وأنواع الأسئلة، ومستويات الصعوبة.', 'File types, question types, and difficulty levels.'],
        ],
    },
    {
        page: 'Edu/Setup', when: (p, url) => url.includes('section=stages'), href: '/edu/setup?section=stages', nav: '/edu/setup', icon: 'edu',
        title: ['داخل القائمة', 'Inside a list'], text: ['القوائم الأربع كلها بهذا الشكل.', 'All four lists look like this.'],
        steps: [
            ['main [data-tour="group"]', 'العناصر', 'The items', 'كل بطاقة عنصر، وسلة المهملات تحذفه. اضغط المرحلة لترى صفوفها.', 'Each card is an item, and the bin deletes it. Press a stage to see its grades.'],
            [FORM, 'إضافة عنصر', 'Adding an item', 'زر الإضافة في الأعلى يفتح هذا النموذج. اكتب الاسم واحفظ.', 'The add button at the top opens this form. Type the name and save.', ADD],
        ],
    },
    {
        page: 'Curriculum/Years', href: '/curriculum/years', nav: '/curriculum/years', icon: 'calendar',
        title: ['الأعوام والفصول', 'Years & semesters'], text: ['العام والفصل الحاليان هما ما يفتح للمعلم أولًا.', 'The current year and semester are what teachers see first.'],
        steps: [
            ['main [data-tour="year"]', 'العام وفصوله', 'A year and its semesters', 'حدّد العام الحالي والفصل الحالي من هنا. و«نسخ إلى عام جديد» ينسخ المواد والدروس دون الملفات.', 'Set the current year and semester here. "Copy to a new year" copies subjects and lessons, not files.'],
            [FORM, 'إضافة عام أو فصل', 'Adding a year or semester', 'زر «+ إضافة عام» يفتح هذا النموذج، وبجانبه زر لإضافة فصل.', 'The "+ Add year" button opens this form. The one beside it adds a semester.', ADD],
        ],
    },
    {
        page: 'Courses/Manage', when: (p, url) => !url.includes('course='), href: '/courses-management', nav: '/courses-management', icon: 'course',
        title: ['الرخصة المهنية', 'Professional licence'], text: ['دورات الرخصة ودروسها المصوّرة.', 'The licence courses and their video lessons.'],
        steps: [
            ['main [data-tour="course"]', 'بطاقة الدورة', 'A course card', 'منها تفتح المعايير والدروس، وتضيف صورة الغلاف، وتنشر الدورة أو تخفيها، وتجعلها مجانية أو للمشتركين.', 'Its buttons open the standards and lessons, add a cover image, publish or hide the course, and make it free or for subscribers.'],
            ['main [data-tour="lessons"]', 'المعايير والدروس', 'Standards and lessons', 'قسّم الدورة إلى معايير، وضع داخل كل معيار دروسه واختباراته وملفاته. ويمكنك جعل معيار أو درس مجانيًا للتجربة.', 'Divide the course into standards, each with its lessons, tests and files. You can make a standard or a lesson free to try.', 'main [data-tour="show-lessons"]'],
            [FORM, 'إضافة دورة', 'Adding a course', 'زر «+ إضافة دورة» يفتح هذا النموذج. احفظ الدورة ثم أضف معاييرها ودروسها.', 'The "+ Add course" button opens this form. Save the course, then add its standards and lessons.', ADD],
        ],
    },
    {
        page: 'Courses/Manage', when: (p, url) => url.includes('course='), link: 'main a[href*="courses-management?course="]', nav: '/courses-management', icon: 'course',
        title: ['داخل الدورة', 'Inside a course'], text: ['معايير الدورة ودروسها واختباراتها وملفاتها.', 'The standards of the course with their lessons, tests and files.'],
        steps: [
            ['main [data-tour="lessons"]', 'المعايير والدروس', 'Standards and lessons', 'كل معيار يجمع دروسه واختباراته وملفاته. اضغط الدرس لتشاهده، وضع علامة بجانبه عند الانتهاء. القفل يعني أنه للمشتركين.', 'Each standard holds its lessons, tests and files. Press a lesson to watch it and tick it when you finish. A lock means it is for subscribers.'],
        ],
    },
    {
        page: 'Subscriptions/Index', href: '/subscriptions', nav: '/subscriptions', icon: 'billing',
        title: ['الباقات', 'Plans'], text: ['ما يشتريه المعلم: السعر والمدة وما تفتحه كل باقة.', 'What teachers buy: the price, the length, and what each plan opens.'],
        steps: [
            ['main [data-tour="plan"]', 'بطاقة الباقة', 'A plan card', 'هكذا يراها المعلم. وفي أسفلها أزرار الإدارة: تعديل الباقة أو تعطيلها. التعطيل يوقف بيعها فقط.', 'This is how teachers see it. The buttons at the bottom edit or disable it. Disabling only stops new sales.'],
            [part(1), 'الاسم والسعر والمدة', 'Name, price & length', 'زر «+ إضافة باقة» يفتح هذا النموذج. ابدأ بالاسم والسعر وعدد الأيام وعدد الأجهزة.', 'The "+ Add plan" button opens this form. Start with the name, price, days, and devices.', ADD],
            [part(2), 'حدود التحميل', 'Download limits', 'كم ملفًا يحمّل المعلم في اليوم والشهر. اترك الخانة فارغة ليكون بلا حد.', 'How many files a teacher can download a day and a month. Leave it empty for no limit.', ADD],
            [part(3), 'ما تشمله الباقة', 'What it includes', 'ملفات المواد، والرخصة المهنية، وأي صفوف وأنواع ملفات. ولبيع الرخصة وحدها ألغِ «ملفات المواد».', 'Subject files, the licence, and which grades and file types. To sell the licence alone, turn off subject files.', ADD],
        ],
    },
    {
        page: 'Subscriptions/History', href: '/subscriptions/history', nav: '/subscriptions/history', icon: 'users',
        title: ['المشتركون', 'Subscribers'], text: ['كل اشتراكات المعلمين وحالتها.', 'All teacher subscriptions and their status.'],
        steps: [
            [TOOLBAR, 'الحالة', 'Status', 'اعرض النشط أو المنتهي أو المنتظر الدفع.', 'Show active, ended, or unpaid ones.'],
            [ROW, 'الاشتراك', 'A subscription', 'المعلم وباقته والمبلغ وتاريخ البداية والنهاية. زر الإلغاء يوقف الاشتراك.', 'The teacher, plan, amount, and dates. The cancel button stops the subscription.'],
        ],
    },
    {
        page: 'Subscriptions/ContentAccess', href: '/content-access', nav: '/content-access', icon: 'key',
        title: ['المجاني والطلاب', 'Free & students'], text: ['ما يُفتح للمعلم دون اشتراك، وما يراه الطلاب.', 'What opens to teachers without a plan, and what students see.'],
        steps: [
            ['main form > details', 'إعداد كل نوع', 'Each file type', 'لكل نوع ملف اختر ما يُفتح منه مجانًا في كل مادة، وهل يظهر في صفحة الطلاب.', 'For each file type choose what is free in every subject, and whether students see it.'],
            ['main form [type="submit"]', 'الحفظ', 'Saving', 'لا يتغير شيء قبل الحفظ. ولا تُظهر الاختبارات للطلاب، فصفحتهم مفتوحة للجميع.', 'Nothing changes until you save. Do not show exams to students, because their page is open to everyone.'],
        ],
    },
    {
        page: 'Coupons/Index', href: '/coupons', nav: '/coupons', icon: 'percent',
        title: ['كوبونات الخصم', 'Coupons'], text: ['أكواد يكتبها المعلم عند الاشتراك فينقص السعر.', 'Codes teachers enter when subscribing to pay less.'],
        steps: [
            [ROW, 'الكوبون', 'A coupon', 'الكود وقيمة الخصم وكم مرة استُخدم. يمكنك تعطيله مؤقتًا أو حذفه.', 'The code, the discount, and how often it was used. Disable it for a while or delete it.'],
            [part(1), 'الكود والخصم', 'Code & discount', 'زر «+ إضافة كوبون» يفتح هذا النموذج. اكتب الكود واختر نسبة مئوية أو مبلغًا ثابتًا.', 'The "+ Add coupon" button opens this form. Type the code and choose a percentage or a fixed amount.', ADD],
            [part(2), 'الحدود', 'Limits', 'اختياري: عدد مرات الاستخدام، وأقل مبلغ، وتاريخ الانتهاء.', 'Optional: number of uses, minimum amount, and end date.', ADD],
            [part(3), 'الباقات', 'Plans', 'اختر باقات محددة، أو اتركها ليعمل الكود مع كل الباقات.', 'Choose some plans, or leave it so the code works with all of them.', ADD],
        ],
    },
    {
        page: 'Finance/Index', href: '/finance', nav: '/finance', icon: 'wallet',
        title: ['الفواتير والإيرادات', 'Invoices & revenue'], text: ['ما دخل من الاشتراكات والمتجر، وفاتورة كل عملية.', 'What came in from plans and the store, with every invoice.'],
        steps: [
            [ACTIONS, 'تصدير', 'Export', 'ينزّل الفواتير في ملف يُفتح ببرنامج Excel.', 'Downloads the invoices in a file that opens in Excel.'],
            ['main [role="tablist"]', 'الفواتير والمعاملات', 'Invoices & payments', 'الفواتير هي ما طُلب من المعلم دفعه، والمعاملات هي حركة المال الفعلية.', 'Invoices are what teachers were asked to pay. Payments are the money that moved.'],
            [`${TOOLBAR} form`, 'الحالة', 'Status', 'اعرض المدفوعة أو المعلقة فقط.', 'Show only paid or unpaid ones.'],
            ['main [data-tour="totals"]', 'الملخص', 'Summary', 'صافي الإيرادات، وإيرادات الشهر، وما أُعيد للمعلمين، والضريبة.', 'Net revenue, this month, refunds, and tax.'],
            [['main tbody tr:has(button)', 'main tbody tr:has(td + td)', 'main [data-tour="row"]', EMPTY], 'الفاتورة', 'An invoice', 'رقمها وصاحبها والمبلغ والحالة. «تأكيد السداد» للفاتورة المعلقة إذا وصلك المبلغ بطريقة أخرى.', 'Its number, owner, amount, and status. Confirm an unpaid one if the money reached you another way.'],
        ],
    },
    {
        page: 'Finance/Gateways', href: '/payment-gateways', nav: '/payment-gateways', icon: 'shield',
        title: ['بوابة الدفع', 'Payment gateway'], text: ['الربط مع Paylink الذي تصل به مدفوعات المعلمين إلى حسابك.', 'The Paylink connection that brings payments to your account.'],
        steps: [
            ['main form', 'بيانات الربط', 'Connection details', 'تأخذ المعرّف والمفتاح السري من حسابك في Paylink. الوضع التجريبي للاختبار، والمباشر يستقبل مالًا حقيقيًا.', 'Get the ID and secret key from your Paylink account. Sandbox is for testing. Live takes real money.'],
        ],
    },
    {
        page: 'Users/Index', href: '/users', nav: '/users', icon: 'users',
        title: ['المستخدمون', 'Users'], text: ['حسابات المعلمين والموظفين.', 'Accounts of teachers and staff.'],
        steps: [
            [TOOLBAR, 'التصفية', 'Filter', 'اعرض دورًا أو حالة محددة.', 'Show one role or status.'],
            [ROW, 'المستخدم', 'A user', 'من هنا تفعّل له اشتراكًا، وتفتح تفاصيله، وتعطّل حسابه أو تحذفه.', 'Give a plan, open the details, disable the account, or delete it.'],
            [FORM, 'إضافة مستخدم', 'Adding a user', 'زر «+ إضافة مستخدم» يفتح هذا النموذج: الاسم والبريد وكلمة المرور والدور.', 'The "+ Add user" button opens this form: name, email, password, and role.', ADD],
        ],
    },
    {
        page: 'Users/Show', link: 'main a[href^="/users/"]', nav: '/users', icon: 'account',
        title: ['تفاصيل المستخدم', 'User details'], text: ['كل ما يخص حسابًا واحدًا.', 'Everything about one account.'],
        steps: [
            ['main [data-tour="user-details"]', 'البيانات والدور', 'Details & role', 'عدّل الاسم والبريد وعدد الأجهزة، وحدّد دوره، أو عطّل حسابه.', 'Edit the name, email, and device limit, set the role, or disable the account.'],
            ['main [data-tour="user-plan"]', 'الاشتراك', 'Subscription', 'فعّل له باقة دون دفع، مثلًا إذا حوّل المبلغ لك مباشرة، أو ألغِ اشتراكه.', 'Give a plan without payment, for example after a direct transfer, or cancel one.'],
            ['main [data-tour="user-permissions"]', 'صلاحيات خاصة', 'Own permissions', 'تعطي هذا الشخص وحده صلاحية إضافية أو تسحبها، دون تغيير دوره.', 'Give or take a permission from this person only, without changing the role.'],
            ['main [data-tour="user-devices"]', 'أجهزته', 'Devices', 'اعتمد جهازًا جديدًا أو احظره أو أخرجه من الموقع.', 'Approve a new device, block it, or sign it out.'],
        ],
    },
    {
        page: 'Devices/Index', href: '/devices', nav: '/devices', icon: 'device',
        title: ['الأجهزة', 'Devices'], text: ['كل حساب يعمل على عدد محدد من الأجهزة، حتى لا يتشاركه أكثر من معلم.', 'Each account works on a limited number of devices, so it is not shared.'],
        steps: [
            [TOOLBAR, 'الحالة', 'Status', 'اختر «بانتظار الاعتماد» لترى ما يحتاج موافقتك.', 'Choose "Pending" to see what needs your approval.'],
            [['main [data-tour="row"]', EMPTY], 'أجهزة المعلم', 'Devices of a user', '«اعتماد» يسمح للجهاز، و«رفض» يرد الطلب، و«حظر» يمنعه نهائيًا، و«خروج عن بُعد» ينهي دخوله الآن.', 'Approve allows a device, reject refuses it, block stops it for good, and remote sign-out ends its session now.'],
        ],
    },
    {
        page: 'Roles/Index', href: '/roles', nav: '/roles', icon: 'shield',
        title: ['الأدوار والصلاحيات', 'Roles & permissions'], text: ['ما يستطيع كل نوع من المستخدمين فعله.', 'What each kind of user can do.'],
        steps: [
            ['main [data-tour="row"]', 'الدور', 'A role', 'ضع علامة على ما يُسمح به لهذا الدور ثم احفظ. التغيير يشمل كل أصحاب الدور.', 'Tick what this role may do, then save. It applies to everyone with the role.'],
        ],
    },
    {
        page: 'ActivityLogs/Index', href: '/activity-logs', nav: '/activity-logs', icon: 'history',
        title: ['سجل العمليات', 'Activity log'], text: ['من فعل ماذا ومتى. للمراجعة فقط ولا يمكن تعديله.', 'Who did what, and when. Read only.'],
        steps: [
            [TOOLBAR, 'التصنيف', 'Category', 'اعرض نوعًا واحدًا مثل الدخول.', 'Show one kind such as sign-ins.'],
            ['main [data-tour="list"]', 'العمليات', 'Actions', 'الأحدث أولًا، ومع كل عملية اسم صاحبها ووقتها.', 'Newest first, each with who did it and when.'],
        ],
    },
    {
        page: 'Site/ContactMessages', href: '/contact-messages', nav: '/contact-messages', icon: 'message',
        title: ['رسائل التواصل', 'Contact messages'], text: ['ما أرسله الزوار من صفحة «تواصل معنا».', 'What visitors sent from the contact page.'],
        steps: [
            [TOOLBAR, 'الحالة', 'Status', 'اعرض الجديد أو ما رددت عليه.', 'Show new or answered messages.'],
            [['main article', EMPTY], 'الرسالة', 'A message', 'تفتح الرد على واتساب، ثم تحدّدها «تم الرد» حتى لا تتكرر.', 'Reply on WhatsApp, then mark it as answered.'],
            [ACTIONS, 'بيانات التواصل', 'Contact details', 'ينقلك لتعديل البريد والجوال الظاهرين للزوار.', 'Opens the email and phone that visitors see.'],
        ],
    },
    {
        page: 'Notifications/Index', href: '/notifications-management', nav: '/notifications-management', icon: 'bell',
        title: ['إرسال الإشعارات', 'Send notifications'], text: ['ترسل تنبيهًا للمعلمين داخل الموقع أو على بريدهم.', 'Send teachers an alert on the site or by email.'],
        steps: [
            ['main form', 'إشعار جديد', 'A new alert', 'اختر من يصله: الجميع أو دور أو شخص واحد، ثم طريقة الإرسال، ثم اكتب العنوان والنص وأرسل.', 'Choose who gets it: everyone, a role, or one person. Then choose how, write it, and send.'],
            ['main [data-tour="list"]', 'ما أُرسل', 'Sent alerts', 'كل إشعار أرسلته، ومن استلمه ومتى.', 'Every alert you sent, who got it, and when.'],
        ],
    },
    {
        page: 'Reviews/Manage', href: '/reviews-management', nav: '/reviews-management', icon: 'star',
        title: ['آراء المعلمين', 'Teacher reviews'], text: ['ما تعتمده منها يظهر في الصفحة الرئيسية.', 'The ones you approve appear on the home page.'],
        steps: [
            [`${ACTIONS} [data-tour="toggle"]`, 'إظهار القسم', 'Show the section', 'يظهر قسم الآراء في الصفحة الرئيسية أو يخفيه كله.', 'Shows or hides the whole reviews section on the home page.'],
            ['main [role="tablist"]', 'حالة الآراء', 'Status', 'ابدأ بما ينتظر الاعتماد.', 'Start with the ones waiting for approval.'],
            [['main [data-tour="row"]', EMPTY], 'الرأي', 'A review', 'انشره أو أخفه أو احذفه.', 'Publish it, hide it, or delete it.'],
            [FORM, 'إضافة رأي', 'Adding a review', 'لإضافة رأي وصلك خارج الموقع، مثل واتساب. يُنشر مباشرة.', 'For a review you got elsewhere, such as WhatsApp. It is published at once.', ADD],
        ],
    },
    {
        page: 'News/Manage', href: '/news-management', nav: '/news-management', icon: 'news',
        title: ['أخبار الموقع', 'Site news'], text: ['الأخبار التي يقرأها الزوار في صفحة الأخبار.', 'What visitors read on the news page.'],
        steps: [
            [ROW, 'الخبر', 'An article', 'عدّله، أو انشره أو أخفه، أو ثبّته ليظهر أول القائمة، أو احذفه.', 'Edit it, publish or hide it, pin it to the top, or delete it.'],
            [part(1), 'نص الخبر', 'The text', 'زر «+ إضافة خبر» يفتح هذا النموذج. العنوان والنص بالعربية مطلوبان.', 'The "+ Add news" button opens this form. The Arabic title and text are required.', ADD],
            [part(2), 'النص الإنجليزي', 'English text', 'اختياري، لمن يتصفح الموقع بالإنجليزية.', 'Optional, for people who use the site in English.', ADD],
            [part(3), 'الصورة والنشر', 'Image & publishing', 'أضف صورة، واختر النشر فورًا أو الحفظ كمسودة.', 'Add an image, then publish now or keep it as a draft.', ADD],
        ],
    },
    {
        page: 'Store/Manage', href: '/store-management', nav: '/store-management', icon: 'store',
        title: ['منتجات المتجر', 'Store products'], text: ['ما يُباع منفردًا دون اشتراك.', 'What is sold on its own, without a plan.'],
        steps: [
            ['main [data-tour="categories"]', 'التصنيفات', 'Categories', 'أقسام المتجر، مثل: عروض تقديمية. أضفها أولًا.', 'Parts of the store, such as presentations. Add them first.'],
            ['main [data-tour="row"]', 'المنتج', 'A product', 'سعره ومبيعاته. تعدّله أو تخفيه من المتجر أو تحذفه.', 'Its price and sales. Edit it, hide it from the store, or delete it.'],
            [FORM, 'إضافة منتج', 'Adding a product', 'زر «إضافة منتج جديد» يفتح هذا النموذج: الاسم والسعر والوصف والملف. الملف لا يصل المشتري إلا بعد الدفع.', 'The "Add product" button opens this form: name, price, details, and file. Buyers get the file only after paying.', ADD],
        ],
    },
    {
        page: 'Store/Orders', href: '/store-orders', nav: '/store-orders', icon: 'wallet',
        title: ['طلبات المتجر', 'Store orders'], text: ['كل ما طُلب من المتجر وحالة دفعه.', 'Every store order and its payment.'],
        steps: [
            [TOOLBAR, 'الحالة', 'Status', 'اعرض المدفوع أو المنتظر.', 'Show paid or unpaid orders.'],
            ['main [data-tour="totals"]', 'الملخص', 'Summary', 'إجمالي المبيعات وعدد الطلبات.', 'Total sales and number of orders.'],
            [['main article', EMPTY], 'الطلب', 'An order', 'تعيد إرسال رابط التحميل للمشتري، أو تصفّر عدد تحميلاته، أو تؤكد الدفع يدويًا.', 'Send the download link again, reset the downloads, or confirm payment by hand.'],
        ],
    },
    {
        page: 'Landing/Edit', href: '/landing-management', nav: '/landing-management', icon: 'site',
        title: ['الصفحة الرئيسية', 'Home page'], text: ['نصوص الصفحة التي يراها الزائر أول ما يفتح الموقع.', 'Texts of the page visitors see first.'],
        steps: [
            [ACTIONS, 'المعاينة والحفظ', 'Preview & save', 'عاين الصفحة كما يراها الزائر. لا يتغير شيء قبل «حفظ التغييرات».', 'See the page as visitors do. Nothing changes until you press Save Changes.'],
            ['main form > section:nth-of-type(1)', 'إظهار الأقسام', 'Show sections', 'أظهر أو أخفِ «من نحن» والباقات والأسئلة والتواصل.', 'Show or hide About, plans, questions, and contact.'],
            ['main form > section:nth-of-type(2)', 'أعلى الصفحة', 'Top of the page', 'العنوان الكبير والوصف والأزرار وفيديو الخلفية. اضغط أي قسم لفتحه.', 'The main title, text, buttons, and background video. Press a section to open it.'],
            ['main form > section:nth-of-type(3)', 'من نحن', 'About us', 'نص التعريف بالموقع وبطاقاته.', 'The text about the site and its cards.'],
            ['main form > section:nth-of-type(4)', 'عناوين الباقات', 'Plan titles', 'عنوان القسم فقط، أما الباقات فتأتي من صفحتها.', 'Only the section title. The plans come from their own page.'],
            ['main form > section:nth-of-type(5)', 'الأسئلة الشائعة', 'Questions', 'أضف الأسئلة المتكررة وإجاباتها.', 'Add common questions and their answers.'],
            ['main form > section:nth-of-type(6)', 'تواصل معنا', 'Contact', 'البريد والجوال وواتساب التي تظهر للزائر.', 'The email, phone, and WhatsApp that visitors see.'],
            ['main form > section:nth-of-type(7)', 'حسابات التواصل', 'Social links', 'روابط حساباتك. الرابط الفارغ تختفي أيقونته.', 'Links to your accounts. An empty link hides its icon.'],
            ['main form > section:nth-of-type(8)', 'الشريط العلوي', 'Top bar', 'رابط المدونة ورابط تسجيل الدخول.', 'The blog link and the sign-in link.'],
            ['main form > section:nth-of-type(9)', 'أسفل الصفحة', 'Footer', 'نص الحقوق في آخر الصفحة.', 'The copyright text at the end.'],
        ],
    },
    {
        page: 'System/Update', href: '/system/update', nav: '/system/update', icon: 'refresh',
        title: ['تحديث الموقع', 'Site update'], text: ['افتحها بعد نشر نسخة جديدة. إن كان هناك تحديث فستجد زرًا له، ولا يحذف بياناتك.', 'Open it after a new version is published. If there is an update you will find a button. It does not delete data.'],
        steps: [
            ['main [data-tour="reset"]', 'بدء الموقع من جديد', 'Start over', 'انتبه: يحذف كل البيانات ما عدا حسابات المديرين. يعرض لك ما سيُحذف ويطلب تأكيدك أولًا.', 'Careful: this deletes all data except admin accounts. It first shows what will be deleted and asks you to confirm.'],
        ],
    },
    {
        page: 'Site/ApiDocs', href: '/api-docs', nav: '/api-docs', icon: 'code',
        title: ['دليل المبرمجين', 'API reference'], text: ['لمن يربط تطبيقًا بالموقع. لا تحتاجه في العمل اليومي.', 'For someone who connects an app to the site. You do not need it for daily work.'],
        steps: [],
    },
    account,
    mine,
];

export const stopsOf = (isTeacher) => (isTeacher ? teacher : staff);
export const introOf = (stop) => [[...(stop.nav ? [`aside a[href="${stop.nav}"]`] : []), TITLE], ...stop.title, ...stop.text];
