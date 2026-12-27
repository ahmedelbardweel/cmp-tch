<?php

namespace App\Http\Controllers;

use App\Services\R2StorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class R2UploadController extends Controller
{
    public function __construct(private readonly R2StorageService $r2) {}

    public function presign(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('content.create') && ! $user->hasPermission('landing.manage'))) {
            abort(403);
        }

        if (! $this->r2->isConfigured()) {
            return response()->json(['enabled' => false]);
        }

        $data = $request->validate([
            'folder' => ['required', 'in:course-videos,course-attachments,store-products'],
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['nullable', 'integer', 'min:1', 'max:524288000'], // up to 500 MB
        ]);

        $ext = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION) ?: 'bin');
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';
        $key = $data['folder'].'/'.date('Y/m').'/'.Str::uuid().'.'.$ext;

        return response()->json([
            'enabled' => true,
            'upload_url' => $this->r2->presignedPutUrl($key, 900),
            'key' => $key,
            'filename' => $data['filename'],
        ]);
    }
}
