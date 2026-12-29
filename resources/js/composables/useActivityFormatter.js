export function useActivityFormatter() {
    const categoryMeta = (category, locale = 'ar') => {
        const isAr = locale === 'ar';
        const map = {
            auth: { ar: 'الدخول والأمان', en: 'Auth & Security', variant: 'primary', dot: 'bg-primary' },
            subscriptions: { ar: 'الاشتراكات', en: 'Subscriptions', variant: 'accent', dot: 'bg-accent' },
            finance: { ar: 'المالية', en: 'Finance', variant: 'success', dot: 'bg-success' },
            content: { ar: 'الملفات', en: 'Files', variant: 'primary', dot: 'bg-primary' },
            reviews: { ar: 'آراء المعلمين', en: 'Teacher Reviews', variant: 'accent', dot: 'bg-accent' },
            users: { ar: 'المستخدمون', en: 'Users', variant: 'neutral', dot: 'bg-ink-muted' },
            devices: { ar: 'الأجهزة', en: 'Devices', variant: 'warning', dot: 'bg-warning' },
            roles: { ar: 'الصلاحيات', en: 'Permissions', variant: 'neutral', dot: 'bg-ink-muted' },
            settings: { ar: 'الإعدادات', en: 'Settings', variant: 'neutral', dot: 'bg-ink-muted' },
            news: { ar: 'أخبار الموقع', en: 'Site News', variant: 'primary', dot: 'bg-primary' },
            notifications: { ar: 'الإشعارات', en: 'Notifications', variant: 'accent', dot: 'bg-accent' },
        };

        const item = map[category] || { ar: category || 'عام', en: category || 'General', variant: 'neutral', dot: 'bg-ink-muted' };

        return {
            label: isAr ? item.ar : item.en,
            variant: item.variant,
            dot: item.dot,
        };
    };

    const formatDescription = (log, locale = 'ar') => {
        const desc = log?.description || '';
        if (locale !== 'ar') return desc;

        const rules = [
            [/^User logged in:\s*(.+)$/i, (_, v) => `تم تسجيل الدخول للحساب (${v})`],
            [/^User logged out:\s*(.+)$/i, (_, v) => `تم تسجيل الخروج من الحساب (${v})`],
            [/^Verified OTP & registered user\s+(.+)$/i, (_, v) => `تم التحقق عبر OTP وتسجيل حساب جديد (${v})`],
            [/^Failed login attempt for\s*(.+)$/i, (_, v) => `محاولة دخول فاشلة للحساب (${v})`],
            [/^Updated subscription plan\s+(.+)$/i, (_, v) => `تم تحديث باقة الاشتراك: ${v}`],
            [/^Created subscription plan\s+(.+)$/i, (_, v) => `تم إنشاء باقة اشتراك جديدة: ${v}`],
            [/^Toggled plan\s+(.+)$/i, (_, v) => `تم تغيير حالة الباقة: ${v}`],
            [/^Teacher submitted review:\s*(.+)$/i, (_, v) => `أرسل المعلم ${v} تقييماً جديداً للمراجعة`],
            [/^Admin added teacher review:\s*(.+)$/i, (_, v) => `تمت إضافة رأي المعلم ${v} ونشره`],
            [/^Review #(\d+) marked as approved$/i, (_, id) => `تم اعتماد ونشر رأي المعلم رقم #${id}`],
            [/^Review #(\d+) marked as rejected$/i, (_, id) => `تم إخفاء رأي المعلم رقم #${id}`],
            [/^Review #(\d+) marked as pending$/i, (_, id) => `تمت إعادة رأي المعلم رقم #${id} للمراجعة`],
            [/^Added the starter example$/i, () => 'تمت إضافة مثال يشرح الموقع'],
            [/^Created content item:\s*(.+)$/i, (_, v) => `تمت إضافة محتوى: ${v}`],
            [/^Changed content '(.+)' status to published$/i, (_, v) => `تم اعتماد ونشر الملف: ${v}`],
            [/^Changed content '(.+)' status to archived$/i, (_, v) => `تم إخفاء الملف عن المعلمين: ${v}`],
            [/^Changed content '(.+)' status to in_review$/i, (_, v) => `تم إرسال الملف للاعتماد: ${v}`],
            [/^Changed content '(.+)' status to draft$/i, (_, v) => `تمت إعادة الملف للتعديل: ${v}`],
            [/^Created coupon\s+(.+)$/i, (_, v) => `تم إنشاء كوبون خصم جديد (${v})`],
            [/^Deleted coupon\s+(.+)$/i, (_, v) => `تم حذف كوبون الخصم (${v})`],
            [/^Applied (\d+) database updates?$/i, () => 'تم تحديث قاعدة بيانات الموقع'],
            [/^Updated Landing Page content & visibility settings$/i, () => 'تم تحديث إعدادات ومحتوى الصفحة الرئيسية'],
            [/^Registered device\s+(.+?)(?: \(\w+\))?$/i, (_, v) => `تم تسجيل جهاز: ${v.replace(' on ', ' على ')}`],
            [/^Replaced device\s+(.+) with (.+)$/i, (_, a, b) => `تم استبدال الجهاز ${a} بالجهاز ${b}`],
            [/^Removed own device\s+(.+)$/i, (_, v) => `أزال المستخدم جهازه: ${v}`],
            [/^Signed out all other devices\s+(.+)$/i, (_, v) => `تم الخروج من كل الأجهزة الأخرى ${v}`],
            [/^Approved device\s+(.+)$/i, (_, v) => `تم اعتماد الجهاز: ${v}`],
            [/^Blocked device\s+(.+)$/i, (_, v) => `تم حظر الجهاز: ${v}`],
            [/^Revoked device\s+(.+)$/i, (_, v) => `تم إلغاء اعتماد الجهاز: ${v}`],
        ];

        for (const [pattern, formatter] of rules) {
            const match = desc.match(pattern);
            if (match) {
                return formatter(...match);
            }
        }

        return desc;
    };

    const relativeTime = (dateStr, locale = 'ar') => {
        if (!dateStr) return '—';
        const date = new Date(dateStr);
        const diffSec = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        const isAr = locale === 'ar';

        if (diffSec < 60) return isAr ? 'الآن' : 'Just now';
        const diffMin = Math.floor(diffSec / 60);
        if (diffMin < 60) {
            if (!isAr) return `${diffMin}m ago`;
            if (diffMin === 1) return 'منذ دقيقة';
            if (diffMin === 2) return 'منذ دقيقتين';
            if (diffMin <= 10) return `منذ ${diffMin} دقائق`;
            return `منذ ${diffMin} دقيقة`;
        }
        const diffHr = Math.floor(diffMin / 60);
        if (diffHr < 24) {
            if (!isAr) return `${diffHr}h ago`;
            if (diffHr === 1) return 'منذ ساعة';
            if (diffHr === 2) return 'منذ ساعتين';
            if (diffHr <= 10) return `منذ ${diffHr} ساعات`;
            return `منذ ${diffHr} ساعة`;
        }
        const diffDay = Math.floor(diffHr / 24);
        if (diffDay < 7) {
            if (!isAr) return `${diffDay}d ago`;
            if (diffDay === 1) return 'أمس';
            if (diffDay === 2) return 'منذ يومين';
            return `منذ ${diffDay} أيام`;
        }

        return date.toLocaleDateString(isAr ? 'ar-SA' : 'en-US', {
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    return {
        categoryMeta,
        formatDescription,
        relativeTime,
    };
}
