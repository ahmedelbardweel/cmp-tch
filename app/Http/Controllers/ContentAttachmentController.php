<?php

namespace App\Http\Controllers;

use App\Models\ContentAttachment;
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
        $query = ContentAttachment::query()->with(['contentItem:id,title,content_type_id', 'contentItem.contentType:id,slug', 'uploader:id,name']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where('original_name', 'like', Words::like($search));
        }

        if ($ext = $request->input('ext')) {
            $query->where('extension', $ext);
        }

        return Inertia::render('Content/Attachments', [
            'attachments' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['search', 'ext']),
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
