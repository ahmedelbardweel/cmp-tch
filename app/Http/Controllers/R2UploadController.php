<?php

namespace App\Http\Controllers;

use App\Services\PrivateFileStorage;
use App\Services\R2StorageService;
use App\Services\ServerUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Where the browser sends a file before the form itself: to this server in parts, or straight to R2. */
class R2UploadController extends Controller
{
    public function __construct(
        private readonly R2StorageService $r2,
        private readonly PrivateFileStorage $files,
        private readonly ServerUpload $upload,
    ) {}

    public function presign(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->allowed($request);

        $toR2 = $this->files->sendsToR2();
        if (! $toR2 && ! config('filesystems.uploads_on_server')) {
            return response()->json(['enabled' => false]);
        }

        $data = $request->validate([
            'folder' => ['required', 'in:'.implode(',', array_keys(PrivateFileStorage::FOLDERS))],
            'filename' => ['required', 'string', 'max:255'],
            'size' => [$toR2 ? 'nullable' : 'required', 'integer', 'min:1', 'max:524288000'], // up to 500 MB
        ]);

        $ext = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION));
        if (! in_array($ext, PrivateFileStorage::FOLDERS[$data['folder']], true)) {
            throw ValidationException::withMessages([
                'filename' => app()->getLocale() === 'ar' ? 'نوع الملف غير مدعوم.' : 'Unsupported file type.',
            ]);
        }

        $key = $this->files->newKey($data['folder'], $ext);

        if (! $toR2) {
            if (! $this->upload->hasRoom((int) $data['size'])) {
                throw ValidationException::withMessages([
                    'size' => app()->getLocale() === 'ar' ? 'لا توجد مساحة كافية على السيرفر لهذا الملف.' : 'The server has no room for this file.',
                ]);
            }
            $this->upload->begin($key, $user->id, (int) $data['size']);

            return response()->json(['enabled' => true, 'part_url' => route('uploads.part', absolute: false), 'key' => $key, 'filename' => $data['filename']]);
        }

        return response()->json([
            'enabled' => true,
            'upload_url' => $this->r2->presignedPutUrl($key, 900),
            'key' => $key,
            'filename' => $data['filename'],
        ]);
    }

    /** One part of a file as the whole body of the request. 409 tells the browser where to go on from. */
    public function part(Request $request): JsonResponse
    {
        $this->allowed($request);
        $from = (int) $request->header('X-Upload-From');
        $sent = $this->upload->add((string) $request->header('X-Upload-Key'), $request->user()->id, $from, $request->getContent(true));
        abort_if($sent === null, 404);

        return response()->json($sent, ! $sent['done'] && $sent['at'] <= $from ? 409 : 200);
    }

    private function allowed(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && ($user->hasPermission('content.create') || $user->hasPermission('content.update') || $user->hasPermission('landing.manage')), 403);
    }
}
