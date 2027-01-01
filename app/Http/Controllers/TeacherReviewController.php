<?php

namespace App\Http\Controllers;

use App\Models\LandingSetting;
use App\Models\TeacherReview;
use App\Services\ActivityLogger;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherReviewController extends Controller
{
    public function teacherForm(Request $request): Response
    {
        $review = TeacherReview::where('user_id', $request->user()->id)->latest('id')->first();

        return Inertia::render('Reviews/Submit', [
            'review' => $review,
        ]);
    }

    public function submitByTeacher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'author_title' => ['nullable', 'string', 'max:160'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['required', 'string', 'min:10', 'max:800'],
        ]);

        $user = $request->user();

        $review = TeacherReview::updateOrCreate(
            ['user_id' => $user->id],
            [
                'author_name' => $user->name,
                'author_title' => ($data['author_title'] ?? null) ?: null,
                'rating' => $data['rating'],
                'content' => $data['content'],
                'status' => TeacherReview::STATUS_PENDING,
                'approved_at' => null,
            ]
        );

        ActivityLogger::log('reviews', 'review.submitted', "Teacher submitted review: {$user->name}", $user, $review, [], $request);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'شكراً لمشاركتك! تم إرسال رأيك للمراجعة وسيتم نشره بعد الاعتماد.'
            : 'Thank you! Your review has been submitted for approval.');
    }

    /** From the home page. It waits for an admin like every other opinion. */
    public function submitByVisitor(Request $request): RedirectResponse
    {
        // Only a machine fills the hidden field, and it is not told
        if ($request->filled('website')) {
            return back();
        }
        if ($request->user()) {
            return $this->submitByTeacher($request);
        }

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'author_title' => ['nullable', 'string', 'max:160'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['required', 'string', 'min:10', 'max:800'],
        ]);

        $review = TeacherReview::create([...$data, 'status' => TeacherReview::STATUS_PENDING]);

        ActivityLogger::log('reviews', 'review.submitted', "Visitor submitted review: {$review->author_name}", null, $review, [], $request);

        return back();
    }

    public function adminIndex(Request $request): Response
    {
        $status = $request->input('status', '');

        $query = TeacherReview::query()->with('user:id,name,email');
        if ($status && in_array($status, [TeacherReview::STATUS_PENDING, TeacherReview::STATUS_APPROVED, TeacherReview::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('author_name', 'like', Words::like($search))->orWhere('content', 'like', Words::like($search)));
        }

        return Inertia::render('Reviews/Manage', [
            'reviews' => $query->latest()->paginate(12)->withQueryString(),
            'filters' => ['status' => $status, 'search' => $search],
            'counts' => [
                'all' => TeacherReview::count(),
                'pending' => TeacherReview::where('status', TeacherReview::STATUS_PENDING)->count(),
                'approved' => TeacherReview::where('status', TeacherReview::STATUS_APPROVED)->count(),
                'rejected' => TeacherReview::where('status', TeacherReview::STATUS_REJECTED)->count(),
            ],
            'showReviewsSection' => (bool) (LandingSetting::current()->show_reviews ?? true),
        ]);
    }

    public function adminStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'author_title' => ['nullable', 'string', 'max:160'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['required', 'string', 'min:5', 'max:800'],
        ]);

        $review = TeacherReview::create([
            'author_name' => $data['author_name'],
            'author_title' => ($data['author_title'] ?? null) ?: null,
            'rating' => $data['rating'],
            'content' => $data['content'],
            'status' => TeacherReview::STATUS_APPROVED,
            'reviewed_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::log('reviews', 'review.created', "Admin added teacher review: {$review->author_name}", $request->user(), $review, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة ونشر رأي المعلم.' : 'Teacher review added and published.');
    }

    public function updateStatus(Request $request, TeacherReview $review): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
        ]);

        $review->update([
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'approved_at' => $data['status'] === TeacherReview::STATUS_APPROVED ? now() : null,
        ]);

        ActivityLogger::log('reviews', 'review.status_changed', "Review #{$review->id} marked as {$data['status']}", $request->user(), $review, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة الرأي.' : 'Review status updated.');
    }

    public function toggleSection(Request $request): RedirectResponse
    {
        $settings = LandingSetting::current();
        $settings->forceFill(['show_reviews' => ! ($settings->show_reviews ?? true)])->save();

        return back()->with('success', app()->getLocale() === 'ar'
            ? ($settings->show_reviews ? 'تم إظهار قسم آراء المعلمين في الصفحة الرئيسية.' : 'تم إخفاء قسم آراء المعلمين من الصفحة الرئيسية.')
            : ($settings->show_reviews ? 'Teacher reviews section enabled.' : 'Teacher reviews section hidden.'));
    }

    public function destroy(TeacherReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الرأي.' : 'Review deleted.');
    }
}
