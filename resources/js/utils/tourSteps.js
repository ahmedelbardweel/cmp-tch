/**
 * Steps of the first-visit tours. `at` lists where a step points: the first place must be on the
 * page (a section the person has no permission for is left out with its step), and the first one
 * that can be seen is lit. On a phone the side menu is closed, so its steps light the page's own
 * card, or the menu button.
 */
const aside = (key) => `aside [data-tour="${key}"]`;
const card = (href) => `[data-tour="sections"] a[href="${href}"]`;
const MENU = '[data-tour="menu"]';

export const stepsOf = (name, teacher, t) => ({
    home: teacher ? [
        { icon: 'star', title: t('أهلًا بك في معلم الحاسب', 'Welcome to cmp-tch'), text: t('جولة قصيرة تعرّفك على أهم ما في المنصة، وتنتهي في أقل من دقيقة.', 'A short tour of what matters most. It takes less than a minute.') },
        { at: ['[data-tour="subjects"]'], icon: 'library', title: t('موادي', 'My subjects'), text: t('المواد التي تدرّسها تظهر هنا. افتح المادة لتجد دروسها وملفاتها.', 'The subjects you teach are here. Open one to find its lessons and files.') },
        { at: ['[data-tour="search"]'], icon: 'file', title: t('ابحث عن ملف', 'Search for a file'), text: t('اكتب كلمة من اسم الملف أو الدرس، مثل: بايثون.', 'Type a word from the file or lesson name, such as Python.') },
        { at: ['main [data-tour="access"]'], icon: 'key', title: t('ما يفتحه لك حسابك', 'What your account opens'), text: t('هنا تعرف ما يمكنك تحميله الآن، والباقات تفتح لك باقي الملفات.', 'See what you can download now. The plans open the other files.') },
        { at: [aside('/courses'), MENU], icon: 'course', title: t('الرخصة المهنية', 'Professional licence'), text: t('دروس تجهّزك لاختبار الرخصة، وتكمل كل مرة من حيث توقفت.', 'Lessons that prepare you for the licence exam. You continue where you stopped.') },
        { at: [aside('/library/bookmarks'), MENU], icon: 'bookmark', title: t('المفضلة', 'Favorites'), text: t('احفظ الملفات التي تستخدمها كثيرًا، فتجدها كلها في مكان واحد.', 'Save the files you use often and find them in one place.') },
        { at: [aside('/profile'), MENU], icon: 'account', title: t('حسابي', 'My account'), text: t('بياناتك وأجهزتك، ومنها تعيد هذه الجولة متى أردت.', 'Your details and devices. You can take this tour again from there.') },
    ] : [
        { icon: 'star', title: t('أهلًا بك في لوحة التحكم', 'Welcome to the dashboard'), text: t('جولة قصيرة تعرّفك على مكان كل شيء، وتنتهي في أقل من دقيقة.', 'A short tour of where everything is. It takes less than a minute.') },
        { at: ['[data-tour="waiting"]'], icon: 'clock', title: t('ابدأ يومك من هنا', 'Start your day here'), text: t('كل ما ينتظر قرارك يظهر هنا: ملفات وأجهزة ورسائل.', 'Everything that needs your decision: files, devices, and messages.') },
        { at: [aside('contentMgmt'), card('/content'), MENU], icon: 'content', title: t('المواد والملفات', 'Subjects & files'), text: t('أضف المواد ودروسها، ثم ارفع ملفات كل درس.', 'Add subjects and lessons, then upload the files of each lesson.') },
        { at: [aside('billing'), card('/subscriptions'), MENU], icon: 'billing', title: t('الاشتراكات', 'Subscriptions'), text: t('حدّد أسعار الباقات وما تفتحه كل باقة، وتابع المشتركين.', 'Set the price of each plan and what it opens, and follow subscribers.') },
        { at: [aside('usersSecurity'), card('/users'), MENU], icon: 'users', title: t('المستخدمون والأجهزة', 'Users & devices'), text: t('حسابات المعلمين والموظفين، والأجهزة التي يدخلون منها.', 'Accounts of teachers and staff, and the devices they sign in from.') },
        { at: [aside('siteManagement'), card('/landing-management'), MENU], icon: 'settings', title: t('إعدادات الموقع', 'Site settings'), text: t('نصوص الصفحة الرئيسية وأقسامها، وتحديث الموقع.', 'Texts and sections of the home page, and site updates.') },
        { at: [aside('account'), MENU], icon: 'account', title: t('حسابي', 'My account'), text: t('بياناتك وكلمة المرور، ومنها تعيد هذه الجولة متى أردت.', 'Your details and password. You can take this tour again from there.') },
    ],
    subject: [
        { at: ['main [data-tour="types"]'], icon: 'file', title: t('أنواع الملفات', 'File types'), text: t('اختر النوع، مثل أوراق العمل، لتظهر ملفاته وحدها.', 'Choose a type, such as worksheets, to see only its files.') },
        { at: ['main [role="tablist"]'], icon: 'level', title: t('طريقة العرض', 'Ways to browse'), text: t('تنقّل من هنا بين أنواع الملفات والدروس وتوزيع المنهج.', 'Switch here between file types, lessons, and the weekly plan.') },
        { at: ['[data-tour="add-file"]'], icon: 'paperclip', title: t('إضافة ملف', 'Add a file'), text: t('يُضاف الملف إلى هذه المادة مباشرة دون أن تختار مكانه.', 'The file goes to this subject. You do not have to choose its place.') },
    ],
    file: [
        { at: ['[data-tour="place"]'], icon: 'content', title: t('مكان الملف', 'Where the file goes'), text: t('حدّد الصف والمادة والدرس. إن لم تجد ما تريد فأول خيار في القائمة «+ إضافة».', 'Choose the grade, subject, and lesson. If one is missing, the first option of the list is "+ Add".') },
        { at: ['[data-tour="type"]'], icon: 'tag', title: t('نوع الملف', 'File type'), text: t('تحت هذا النوع يجد المعلم الملف، مثل: ورقة عمل أو اختبار.', 'Teachers find the file under this type, such as worksheet or exam.') },
        { at: ['[data-tour="publish"]'], icon: 'site', title: t('حفظ ونشر', 'Save & publish'), text: t('يظهر الملف للمعلمين فورًا. وإن لم يكتمل فاحفظه كمسودة.', 'Teachers see the file at once. If it is not ready, save it as a draft.') },
        { at: ['[data-tour="approval"]'], icon: 'clock', title: t('إرسال للاعتماد', 'Send for approval'), text: t('يراجع المسؤول الملف ثم ينشره. وإن لم يكتمل فاحفظه كمسودة.', 'A reviewer checks the file, then publishes it. If it is not ready, save it as a draft.') },
    ],
}[name]);
