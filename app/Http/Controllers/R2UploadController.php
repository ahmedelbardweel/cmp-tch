<?php

namespace App\Http\Controllers;

use App\Services\PrivateFileStorage;
use App\Services\R2StorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class R2UploadController extends Controller
{
    public function __construct(
        private readonly R2StorageService $r2,
        private readonly PrivateFileStorage $files,
    ) {}

    public function presign(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('content.create') && ! $user->hasPermission('content.update') && ! $user->hasPermission('landing.manage'))) {
            abort(403);
        }

        if (! $this->r2->isConfigured()) {
            return response()->json(['enabled' => false]);
        }

        $data = $request->validate([
            'folder' => ['required', 'in:'.implode(',', array_keys(PrivateFileStorage::FOLDERS))],
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['nullable', 'integer', 'min:1', 'max:524288000'], // up to 500 MB
        ]);

        $ext = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION));
        if (! in_array($ext, PrivateFileStorage::FOLDERS[$data['folder']], true)) {
            throw ValidationException::withMessages([
                'filename' => app()->getLocale() === 'ar' ? 'نوع الملف غير مدعوم.' : 'Unsupported file type.',
            ]);
        }

        $key = $this->files->newKey($data['folder'], $ext);

        return response()->json([
            'enabled' => true,
            'upload_url' => $this->r2->presignedPutUrl($key, 900),
            'key' => $key,
            'filename' => $data['filename'],
        ]);
    }
}
