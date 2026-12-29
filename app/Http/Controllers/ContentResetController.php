<?php

namespace App\Http\Controllers;

use App\Services\ContentReset;
use App\Services\DatabaseUpdater;
use Database\Seeders\FullSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** For admins only, until someone has paid: not a permission that can be handed to another role. */
class ContentResetController extends Controller
{
    private const WORD = 'احذف';

    public function __construct(private readonly ContentReset $reset) {}

    public function index(Request $request, DatabaseUpdater $updater): Response|RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        // The tables this page counts may not exist before the update
        if ($updater->pending()) {
            return redirect()->route('system.update');
        }

        $done = $this->reset->isDone();

        return Inertia::render('System/Reset', [
            'done' => $done,
            'counts' => $done ? [] : $this->reset->counts(),
            'admins' => $this->reset->admins(),
            'word' => self::WORD,
        ]);
    }

    public function backup(Request $request): HttpResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return response($this->reset->backup(), 200, [
            'Content-Type' => 'application/gzip',
            'Content-Disposition' => 'attachment; filename="site-backup-'.now()->format('Y-m-d-Hi').'.json.gz"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function store(Request $request, DatabaseUpdater $updater): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $isAr = app()->getLocale() === 'ar';
        $request->validate(
            ['word' => ['required', 'in:'.self::WORD], 'fill' => ['boolean']],
            ['word.*' => $isAr ? 'اكتب كلمة «'.self::WORD.'» كما هي.' : 'Type the word «'.self::WORD.'» exactly.'],
        );

        if ($updater->pending()) {
            return redirect()->route('system.update');
        }

        if ($this->reset->isDone()) {
            return back()->with('error', $isAr ? 'في الموقع مدفوعات حقيقية، فأُغلق الحذف لحمايتها.' : 'The site has real payments, so this is closed to protect them.');
        }

        try {
            $this->reset->run($request->user(), $request);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', $isAr ? 'لم يكتمل الحذف، وبقيت بياناتك كما كانت. أعد المحاولة بعد دقائق.' : 'It did not finish and your data is unchanged. Try again in a few minutes.');
        }

        if ($request->boolean('fill')) {
            try {
                DB::transaction(fn () => app(FullSeeder::class)->setContainer(app())->run());
                $request->user()->fresh()->markSeen('setup');
            } catch (Throwable $e) {
                report($e);

                return to_route('content.index')->with('error', $isAr ? 'حُذفت البيانات، ولم يكتمل ملء الموقع. اضغط «املأ الموقع كاملًا» لإعادة المحاولة.' : 'The data was deleted but filling the site did not finish. Press "Fill the whole site" to try again.');
            }

            return to_route('content.index')->with('success', $isAr ? 'اكتمل. حُذفت البيانات القديمة ومُلئ الموقع كاملًا.' : 'Done. The old data is deleted and the whole site is filled.');
        }

        return back()->with('success', $isAr ? 'اكتمل. الموقع الآن فارغ، وبقيت حسابات المديرين فقط.' : 'Done. The site is empty and only the admin accounts are left.');
    }
}
