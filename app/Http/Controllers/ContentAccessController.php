<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Services\ActivityLogger;
use App\Support\AccessColumns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** One rule per file type: what a teacher gets for free, and whether students see it. */
class ContentAccessController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Subscriptions/ContentAccess', [
            'types' => ContentType::ordered(activeOnly: true),
            'ready' => AccessColumns::ready(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $isAr = app()->getLocale() === 'ar';
        if (! AccessColumns::ready()) {
            return back()->with('error', $isAr ? 'حدّث قاعدة البيانات أولاً من صفحة «تحديث الموقع».' : 'Update the database first.');
        }

        $data = $request->validate([
            'types' => ['required', 'array'],
            'types.*.id' => ['required', 'integer', 'exists:content_types,id'],
            'types.*.free_scope' => ['required', Rule::in(ContentType::FREE_SCOPES)],
            'types.*.for_students' => ['required', 'boolean'],
        ]);

        foreach ($data['types'] as $row) {
            ContentType::whereKey($row['id'])->update(['free_scope' => $row['free_scope'], 'for_students' => $row['for_students']]);
        }

        ActivityLogger::log('subscriptions', 'content_access.updated', 'Changed what is free for teachers and visible to students', $request->user(), null, [], $request);

        return back()->with('success', $isAr ? 'تم حفظ إعدادات المحتوى المجاني.' : 'Free content settings saved.');
    }
}
