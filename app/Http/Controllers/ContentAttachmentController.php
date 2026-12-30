<?php

namespace App\Http\Controllers;

use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\Grade;
use App\Services\PrivateFileStorage;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ContentAttachmentController extends Controller
{
    public function __construct(private readonly PrivateFileStorage $files) {}

    public function index(Request $request): Response
    {
        $query = ContentAttachment::query()->with([
            'contentItem:id,title,content_type_id,grade_id,subject_id,semester_id',
            'contentItem.contentType:id,slug,name_ar,name_en',
            'contentItem.grade:id,name_ar,name_en',
            'contentItem.subject:id,name_ar,name_en',
            'contentItem.semester:id,name_ar,name_en',
        ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where('original_name', 'like', Words::like($search));
        }

        if ($ext = $request->input('ext')) {
            $query->where('extension', $ext);
        }

        if ($grade = $request->integer('grade')) {
            $query->whereHas('contentItem', fn ($item) => $item->where('grade_id', $grade));
        }

        return Inertia::render('Content/Attachments', [
            'attachments' => $query->latest()->paginate(15)->withQueryString(),
            // Only the grades that have files
            'grades' => Grade::whereIn('id', ContentItem::whereHas('attachments')->select('grade_id'))
                ->orderBy('educational_stage_id')->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'viewable' => array_keys(PrivateFileStorage::VIEWABLE),
            'filters' => $request->only(['search', 'ext', 'grade']),
        ]);
    }

    /** Staff preview (default) or download (?download=1). */
    public function show(Request $request, ContentAttachment $attachment): SymfonyResponse
    {
        return $this->files->response(
            $attachment->file_path,
            $attachment->original_name,
            inline: ! $request->boolean('download'),
        );
    }

    public function destroy(ContentAttachment $attachment): RedirectResponse
    {
        $this->files->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الملف.' : 'Attachment deleted.');
    }
}
