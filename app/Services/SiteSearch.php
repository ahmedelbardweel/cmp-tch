<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\ContentItem;
use App\Models\Coupon;
use App\Models\CourseLesson;
use App\Models\CourseStandard;
use App\Models\Curriculum;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use App\Models\Invoice;
use App\Models\NewsPost;
use App\Models\ProfessionalCourse;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TeacherReview;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserDevice;
use App\Support\Words;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The search in the top bar. Teachers find what they can open: subjects, published files, the licence,
 * the store and the news. Staff find the same things where they manage them, and the accounts, payments
 * and messages their permissions allow.
 */
class SiteSearch
{
    private const LIMIT = 5;

    private string $words;

    private string $like;

    public function __construct(private readonly SubjectBrowser $browser) {}

    /** @return list<array{key: string, label: string, icon: string, more: ?string, items: list<array<string, ?string>>}> */
    public function find(User $user, string $words): array
    {
        $this->words = $words;
        $this->like = Words::like($words);

        $groups = $user->hasPermission('content.view') ? $this->staffContent($user) : $this->teacherContent();

        return collect([...$groups, ...$this->management($user)])
            ->filter(fn (array $group) => $group['items'] !== [])
            ->values()
            ->all();
    }

    private function teacherContent(): array
    {
        $yearId = $this->browser->currentYear()?->id ?? 0;

        return [
            $this->group('subjects', $this->t('المواد', 'Subjects'), 'library', $this->subjects($yearId),
                fn (Curriculum $c) => [$this->subjectName($c), $this->name($c->semester), "/library?curriculum_id={$c->id}"]),
            $this->group('lessons', $this->t('الدروس', 'Lessons'), 'edu', $this->lessons($yearId),
                fn (CurriculumLesson $l) => [$this->title($l), $this->subjectName($l->unit->curriculum), "/library?curriculum_id={$l->unit->curriculum_id}&lesson={$l->id}"]),
            $this->group('files', $this->t('الملفات', 'Files'), 'file', $this->browser->search($this->words, publishedOnly: true, limit: self::LIMIT),
                fn (ContentItem $f) => [$f->title, $this->filePlace($f), "/library/content/{$f->id}"], '/library'),
            ...$this->courses(staff: false),
            $this->group('products', $this->t('المتجر', 'Store'), 'store', $this->products()->where('is_active', true),
                fn (StoreProduct $p) => [$this->title($p), "{$p->price} {$p->currency}", "/store/{$p->slug}"], '/store'),
            $this->group('news', $this->t('الأخبار', 'News'), 'news', $this->news()->where('is_published', true),
                fn (NewsPost $n) => [$this->title($n), $n->published_at?->format('Y-m-d'), "/news/{$n->slug}"], '/news'),
        ];
    }

    private function staffContent(User $user): array
    {
        $canEdit = $user->hasPermission('content.update');

        return [
            $this->group('subjects', $this->t('المواد', 'Subjects'), 'library', $this->subjects(),
                fn (Curriculum $c) => [$this->subjectName($c), $this->when($c), "/content?curriculum_id={$c->id}"]),
            $this->group('units', $this->t('الوحدات', 'Units'), 'content', $this->units(),
                fn (CurriculumUnit $u) => [$this->title($u), $this->subjectName($u->curriculum), "/content?curriculum_id={$u->curriculum_id}&unit={$u->id}"]),
            $this->group('lessons', $this->t('الدروس', 'Lessons'), 'edu', $this->lessons(),
                fn (CurriculumLesson $l) => [$this->title($l), $this->subjectName($l->unit->curriculum), "/content?curriculum_id={$l->unit->curriculum_id}&lesson_id={$l->id}"]),
            $this->group('files', $this->t('الملفات', 'Files'), 'file', $this->browser->search($this->words, publishedOnly: false, limit: self::LIMIT),
                fn (ContentItem $f) => [$f->title, $this->filePlace($f), $canEdit ? "/content/{$f->id}/edit" : "/library/content/{$f->id}"], '/content'),
            ...$this->courses(staff: true),
        ];
    }

    /** The licence: courses, their standards and their lessons in one group */
    private function courses(bool $staff): array
    {
        $visible = fn (Builder $q) => $staff ? $q : $q->where('is_published', true);
        $in = fn (Builder $q) => $q->whereHas('course', $visible)->with('course:id,title_ar,title_en');
        $label = $this->t('الرخصة المهنية', 'Professional licence');

        $courses = $visible(ProfessionalCourse::query())->where(fn ($q) => $this->match($q, ['title_ar', 'title_en', 'instructor_name']))->limit(3)->get();
        $standards = CourseStandard::ready()
            ? $in(CourseStandard::query())->where(fn ($q) => $this->match($q, ['title_ar', 'title_en']))->limit(3)->get()
            : collect();
        $lessons = $in($visible(CourseLesson::query()))->where(fn ($q) => $this->match($q, ['title_ar', 'title_en']))->limit(self::LIMIT)->get();

        $at = fn (int $course, string $rest = '') => $staff ? "/courses-management?course={$course}" : "/courses/{$course}{$rest}";

        return [[
            'key' => 'courses', 'label' => $label, 'icon' => 'course', 'more' => null,
            'items' => collect()
                ->concat($courses->map(fn ($c) => $this->item($this->title($c), $this->t('دورة', 'Course'), $at($c->id))))
                ->concat($standards->map(fn ($s) => $this->item($this->title($s), $this->title($s->course), $at($s->professional_course_id))))
                ->concat($lessons->map(fn ($l) => $this->item($this->title($l), $this->title($l->course), $at($l->professional_course_id, "?lesson={$l->id}"))))
                ->all(),
        ]];
    }

    /** Each part appears only to someone who may open its page */
    private function management(User $user): array
    {
        $groups = [];
        $find = fn (string $model, array $columns, array $relations = []) => $model::query()->where(fn ($q) => $this->match($q, $columns, $relations))->latest('id');
        $person = ['user' => ['name', 'email']];

        if ($user->hasPermission('users.view')) {
            $groups[] = $this->group('users', $this->t('المستخدمون', 'Users'), 'users', $find(User::class, ['name', 'email', 'phone']),
                fn (User $u) => [$u->name, $u->email, "/users/{$u->id}"], '/users');
        }
        if ($user->hasPermission('subscriptions.view')) {
            $groups[] = $this->group('subscriptions', $this->t('المشتركون', 'Subscribers'), 'billing',
                $find(Subscription::class, [], [...$person, 'plan' => ['name_ar', 'name_en']])->with(['user:id,name,email', 'plan:id,name_ar,name_en']),
                fn (Subscription $s) => [$s->user?->name ?? '—', $this->name($s->plan), $this->at('/subscriptions/history', $s->user?->email ?? $this->words)], '/subscriptions/history');
            $groups[] = $this->group('plans', $this->t('الباقات', 'Plans'), 'tag', $find(SubscriptionPlan::class, ['name_ar', 'name_en']),
                fn (SubscriptionPlan $p) => [$this->name($p), "{$p->price} ".$this->t('ر.س', 'SAR'), '/subscriptions']);
        }
        if ($user->hasPermission('finance.view')) {
            $groups[] = $this->group('invoices', $this->t('الفواتير', 'Invoices'), 'wallet', $find(Invoice::class, ['invoice_number'], $person)->with('user:id,name'),
                fn (Invoice $i) => [$i->invoice_number, "{$i->user?->name} · {$i->total} {$i->currency}", $this->at('/finance', $i->invoice_number)], '/finance');
            $groups[] = $this->group('transactions', $this->t('المعاملات المالية', 'Transactions'), 'chart', $find(Transaction::class, ['reference'])->with('user:id,name'),
                fn (Transaction $x) => [$x->reference, $x->user?->name, $this->at('/finance', $x->reference, ['tab' => 'transactions'])]);
        }
        if ($user->hasPermission('coupons.view')) {
            $groups[] = $this->group('coupons', $this->t('كوبونات الخصم', 'Coupons'), 'percent', $find(Coupon::class, ['code']),
                fn (Coupon $c) => [$c->code, $c->type === 'percent' ? (float) $c->value.'%' : (float) $c->value.' SAR', $this->at('/coupons', $c->code)], '/coupons');
        }
        if ($user->hasPermission('landing.manage')) {
            $groups[] = $this->group('orders', $this->t('طلبات المتجر', 'Store orders'), 'store', $find(StoreOrder::class, ['order_number', 'buyer_name', 'buyer_email', 'buyer_phone']),
                fn (StoreOrder $o) => [$o->order_number, $o->buyer_name, $this->at('/store-orders', $o->order_number)], '/store-orders');
            $groups[] = $this->group('products', $this->t('منتجات المتجر', 'Store products'), 'store', $this->products(),
                fn (StoreProduct $p) => [$this->title($p), "{$p->price} {$p->currency}", $this->at('/store-management', $p->title_ar)], '/store-management');
            $groups[] = $this->group('messages', $this->t('رسائل التواصل', 'Contact messages'), 'message', $find(ContactMessage::class, ['name', 'email', 'phone', 'subject', 'message']),
                fn (ContactMessage $m) => [$m->subject ?: $m->name, $m->name, $this->at('/contact-messages', $m->email ?: $m->name)], '/contact-messages');
            $groups[] = $this->group('reviews', $this->t('آراء المعلمين', 'Teacher reviews'), 'star', $find(TeacherReview::class, ['author_name', 'content']),
                fn (TeacherReview $r) => [$r->author_name, str($r->content)->limit(60)->toString(), $this->at('/reviews-management', $r->author_name)], '/reviews-management');
        }
        if ($user->hasPermission('news.view')) {
            $groups[] = $this->group('news', $this->t('أخبار الموقع', 'Site news'), 'news', $this->news(),
                fn (NewsPost $n) => [$this->title($n), $n->is_published ? $this->t('منشور', 'Published') : $this->t('مسودة', 'Draft'), $this->at('/news-management', $n->title_ar)], '/news-management');
        }
        if ($user->hasPermission('devices.view')) {
            $groups[] = $this->group('devices', $this->t('الأجهزة', 'Devices'), 'device', $find(UserDevice::class, ['device_name', 'ip_address'])->with('user:id,name,email'),
                fn (UserDevice $d) => [$d->device_name, $d->user?->name, $this->at('/devices', $d->user?->email ?? $this->words)], '/devices');
        }
        if ($user->hasPermission('activity_logs.view')
            && ActivityLog::query()->where(fn ($q) => $this->match($q, ['description', 'action', 'ip_address'], ['actor' => ['name', 'email']]))->exists()) {
            $groups[] = ['key' => 'logs', 'label' => $this->t('سجل العمليات', 'Activity log'), 'icon' => 'history', 'more' => null, 'items' => [
                $this->item($this->t("كل ما في السجل عن «{$this->words}»", "Everything in the log about \"{$this->words}\""), null, $this->at('/activity-logs', $this->words)),
            ]];
        }

        return $groups;
    }

    /** Every typed word has to be in the subject, the grade, the track or the semester */
    private function subjects(?int $yearId = null): Builder
    {
        $names = ['name_ar', 'name_en'];
        $query = Curriculum::query()->with($this->subjectParts())->when($yearId !== null, fn ($q) => $q->where('academic_year_id', $yearId))->latest('academic_year_id')->orderBy('grade_id')->orderBy('id');
        foreach (Words::split($this->words) as $word) {
            $query->where(fn ($q) => $this->match($q, [], ['subject' => $names, 'grade' => $names, 'track' => $names, 'semester' => $names], Words::like($word)));
        }

        return $query;
    }

    private function units(): Builder
    {
        return CurriculumUnit::query()->whereHas('curriculum')->with(array_map(fn ($part) => "curriculum.{$part}", $this->subjectParts()))
            ->where(fn ($q) => $this->match($q, ['title_ar', 'title_en']))->latest('id');
    }

    private function lessons(?int $yearId = null): Builder
    {
        return CurriculumLesson::query()
            ->whereHas('unit.curriculum', fn ($q) => $yearId !== null ? $q->where('academic_year_id', $yearId) : $q)
            ->with(array_map(fn ($part) => "unit.curriculum.{$part}", $this->subjectParts()))
            ->where(fn ($q) => $this->match($q, ['title_ar', 'title_en']))
            ->latest('id');
    }

    private function products(): Builder
    {
        return StoreProduct::query()->where(fn ($q) => $this->match($q, ['title_ar', 'title_en', 'summary_ar', 'summary_en']))->latest('id');
    }

    private function news(): Builder
    {
        return NewsPost::query()->where(fn ($q) => $this->match($q, ['title_ar', 'title_en', 'body_ar']))->latest('id');
    }

    /**
     * @param  list<string>  $columns
     * @param  array<string, list<string>>  $relations
     */
    private function match(Builder $query, array $columns, array $relations = [], ?string $like = null): void
    {
        $like ??= $this->like;
        foreach ($columns as $column) {
            $query->orWhere($column, 'like', $like);
        }
        foreach ($relations as $relation => $names) {
            $query->orWhereHas($relation, fn ($q) => $q->where(fn ($w) => $this->match($w, $names, [], $like)));
        }
    }

    /** @param  callable(Model): array{0: string, 1: ?string, 2: string}  $row */
    private function group(string $key, string $label, string $icon, Builder|Collection $found, callable $row, ?string $page = null): array
    {
        $found = $found instanceof Builder ? $found->limit(self::LIMIT)->get() : $found;

        return [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            // Fewer than the limit means all of them are already shown
            'more' => $page && $found->count() === self::LIMIT ? $this->at($page, $this->words) : null,
            'items' => $found->map(fn (Model $model) => $this->item(...$row($model)))->values()->all(),
        ];
    }

    private function item(?string $title, ?string $note, string $href): array
    {
        return ['title' => (string) $title, 'note' => $note, 'href' => $href];
    }

    private function at(string $page, string $search, array $more = []): string
    {
        return $page.'?'.http_build_query([...$more, 'search' => $search]);
    }

    /** @return list<string> */
    private function subjectParts(): array
    {
        return ['subject:id,name_ar,name_en', 'grade:id,name_ar,name_en', 'track:id,name_ar,name_en', 'semester:id,name_ar,name_en', 'academicYear:id,name_ar,name_en,is_current'];
    }

    private function subjectName(?Curriculum $c): string
    {
        return $c ? $this->join([$this->name($c->subject), $this->name($c->grade), $this->name($c->track)], $this->t('، ', ', ')) : '';
    }

    private function when(Curriculum $c): string
    {
        return $this->join([$this->name($c->semester), $c->academicYear?->is_current ? null : $this->name($c->academicYear)]);
    }

    private function filePlace(ContentItem $f): string
    {
        return $this->join([$this->name($f->contentType), $this->name($f->subject), $this->name($f->grade)]);
    }

    private function join(array $parts, string $by = ' · '): string
    {
        return implode($by, array_filter($parts));
    }

    private function name(?Model $m): ?string
    {
        return $m ? $this->t($m->name_ar, $m->name_en ?: $m->name_ar) : null;
    }

    private function title(?Model $m): ?string
    {
        return $m ? $this->t($m->title_ar, $m->title_en ?: $m->title_ar) : null;
    }

    private function t(?string $ar, ?string $en): ?string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}
