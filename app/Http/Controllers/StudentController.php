<?php

namespace App\Http\Controllers;

use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Services\PrivateFileStorage;
use App\Services\SubjectBrowser;
use App\Support\AccessColumns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** A public page: students have no account and no dashboard. */
class StudentController extends Controller
{
    public function __construct(
        private readonly SubjectBrowser $browser,
        private readonly PrivateFileStorage $files,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        if (! AccessColumns::ready()) {
            return redirect()->route('home');
        }

        $browse = $this->browser->browse($request, publishedOnly: true, forStudents: true);
        // The weekly plan is for teachers
        $browse['curriculum']?->setRelation('weeklyDistributions', collect());
        // Everything here is open to everyone, written text included
        collect($browse['files'])->each->makeVisible(ContentItem::TEXTS);

        return Inertia::render('Students/Index', [...$browse, 'contentTypes' => ContentType::ordered()]);
    }

    public function download(ContentAttachment $attachment): SymfonyResponse
    {
        abort_unless(AccessColumns::ready() && ContentItem::whereKey($attachment->content_item_id)->forStudents()->exists(), 404);
        abort_unless($this->files->exists($attachment->file_path), 404);

        return $this->files->response($attachment->file_path, $attachment->original_name);
    }
}
