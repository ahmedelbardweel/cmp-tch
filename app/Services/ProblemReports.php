<?php

namespace App\Services;

use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\LandingSetting;
use App\Models\ProblemReport;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\StoreProduct;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Finds the place a report is about, and writes to the admins and to the support address. */
class ProblemReports
{
    public const KINDS = ['file', 'service', 'subject', 'course', 'product'];

    public function __construct(private readonly MailOutbox $mail) {}

    /** @return array{place: string, path: string}|null null when there is no such card for this person */
    public function place(User $user, string $kind, int $id, ?int $curriculumId): ?array
    {
        $staff = $user->hasPermission('content.view');

        switch ($kind) {
            case 'file':
                $file = ContentItem::with(['contentType', 'grade', 'subject'])
                    ->when(! $staff, fn ($q) => $q->where('status', ContentItem::STATUS_PUBLISHED))
                    ->find($id);

                return $file ? $this->at([$file->subject?->name_ar, $file->grade?->name_ar, $file->contentType?->name_ar, $file->title], "/library/content/{$file->id}") : null;
            case 'service':
                $type = ContentType::find($id);
                $curriculum = $this->curriculum($curriculumId);

                return $type && $curriculum ? $this->at([...$this->subject($curriculum), $type->name_ar], "/content?curriculum_id={$curriculum->id}&type={$type->slug}") : null;
            case 'subject':
                $curriculum = $this->curriculum($id);

                return $curriculum ? $this->at($this->subject($curriculum), "/content?curriculum_id={$curriculum->id}") : null;
            case 'course':
                $course = ProfessionalCourse::where('is_published', true)->find($id);

                return $course ? $this->at(['الرخصة المهنية', $course->title_ar], "/courses/{$course->id}") : null;
            case 'product':
                $product = StoreProduct::where('is_active', true)->find($id);

                return $product ? $this->at(['المتجر', $product->title_ar], "/store/{$product->slug}") : null;
        }

        return null;
    }

    /** A report is kept even when the mail cannot be written */
    public function tell(ProblemReport $report): void
    {
        try {
            $admins = User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->where('is_active', true)->whereNotNull('email')->get()
                ->filter(fn (User $admin) => $admin->email_notifications_enabled ?? true);
            foreach ($admins as $admin) {
                $this->mail->queue([$admin], $this->message($report, $admin->mailLocale() !== 'en', optional: true));
            }

            $support = trim((string) LandingSetting::query()->first()?->contact_email);
            if ($support !== '' && ! $admins->contains(fn (User $admin) => strcasecmp($admin->email, $support) === 0)) {
                $this->mail->queue([Notification::route('mail', $support)], $this->message($report, true));
            }
        } catch (Throwable $e) {
            Log::warning('The mail about a problem report failed', ['report' => $report->id, 'error' => $e->getMessage()]);
        }
    }

    private function message(ProblemReport $report, bool $isAr, bool $optional = false): SystemEventNotification
    {
        $title = $isAr ? 'بلاغ جديد عن مشكلة' : 'A new problem report';

        return new SystemEventNotification(
            actionKey: 'problem.reported',
            subjectLine: $title.': '.str($report->place)->afterLast(' ← ')->limit(80),
            titleLine: $title,
            bodyLine: $report->message ?: ($isAr ? 'لم يكتب صاحب البلاغ تفاصيل.' : 'No details were written.'),
            details: array_filter([
                $isAr ? 'المكان' : 'Place' => $report->place,
                $isAr ? 'المشكلة' : 'Problem' => ProblemReport::REASONS[$report->reason][$isAr ? 0 : 1],
                $isAr ? 'من' : 'From' => $report->user ? "{$report->user->name} ({$report->user->email})" : null,
                $isAr ? 'الجوال' : 'Phone' => $report->user?->phone,
                $isAr ? 'الوقت' : 'Time' => $report->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i'),
            ]),
            actionUrl: url($report->path),
            actionText: $isAr ? 'فتح مكان المشكلة' : 'Open the place',
            localeCode: $isAr ? 'ar' : 'en',
            note: ($isAr ? 'كل البلاغات: ' : 'All reports: ').url('/problem-reports'),
            optional: $optional,
        );
    }

    private function curriculum(?int $id): ?Curriculum
    {
        return $id ? Curriculum::with(['subject', 'grade', 'track'])->find($id) : null;
    }

    /** @return list<?string> */
    private function subject(Curriculum $curriculum): array
    {
        return [$curriculum->subject?->name_ar, $curriculum->grade?->name_ar, $curriculum->track?->name_ar];
    }

    /** @return array{place: string, path: string} */
    private function at(array $names, string $path): array
    {
        return ['place' => str(implode(' ← ', array_filter($names)))->limit(490)->toString(), 'path' => $path];
    }
}
