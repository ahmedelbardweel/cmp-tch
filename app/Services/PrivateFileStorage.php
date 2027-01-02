<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stores uploads outside the public folder: on the private local disk of the server, or on Cloudflare R2 where the
 * server keeps nothing (see filesystems.uploads_on_server). Files already on R2 are still read from there.
 *
 * Saved paths look like "r2:key" or "local:key". Older rows hold "/uploads/...".
 */
class PrivateFileStorage
{
    private const R2 = 'r2:';

    private const LOCAL = 'local:';

    /** Example files that ship with the site in resources/samples */
    private const SAMPLE = 'sample:';

    /** Extensions each upload folder accepts. */
    public const FOLDERS = [
        'course-videos' => ['mp4', 'webm', 'mov'],
        'course-attachments' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip'],
        'content-attachments' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'png', 'jpg', 'jpeg'],
        'store-products' => ['pptx', 'ppt', 'pdf', 'zip', 'rar', 'docx', 'doc', 'xlsx', 'xls'],
        'public-media' => ['mp4', 'webm', 'jpg', 'jpeg', 'png', 'gif', 'webp'],
    ];

    /** What every browser can show by itself. Office files are only downloaded. */
    public const VIEWABLE = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];

    public function __construct(private readonly R2StorageService $r2) {}

    /** Whether new uploads go to R2 */
    public function sendsToR2(): bool
    {
        return ! config('filesystems.uploads_on_server') && $this->r2->isConfigured();
    }

    public function newKey(string $folder, string $extension): string
    {
        return $folder.'/'.date('Y/m').'/'.Str::uuid().'.'.$extension;
    }

    public function store(UploadedFile $file, string $folder, string $field): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::FOLDERS[$folder], true)) {
            throw ValidationException::withMessages([
                $field => app()->getLocale() === 'ar' ? 'نوع الملف غير مدعوم.' : 'Unsupported file type.',
            ]);
        }

        $key = $this->newKey($folder, $extension);

        try {
            if ($this->sendsToR2()) {
                $contents = file_get_contents($file->getRealPath());
                $stored = $contents !== false
                    && $this->r2->putObject($key, $contents, $file->getMimeType() ?: 'application/octet-stream');
                $path = self::R2.$key;
            } else {
                $stored = Storage::disk('local')->putFileAs(dirname($key), $file, basename($key)) !== false;
                $this->letWebServerRead($key);
                $path = self::LOCAL.$key;
            }
        } catch (\Throwable $e) {
            report($e);
            $stored = false;
        }

        if (! $stored) {
            throw ValidationException::withMessages([
                $field => app()->getLocale() === 'ar'
                    ? 'تعذر حفظ الملف. قد تكون مساحة السيرفر ممتلئة.'
                    : 'Could not store the file. The server may be out of space.',
            ]);
        }

        return $path;
    }

    /**
     * Accept the key of a file the browser already sent, only if it has the shape our presign endpoint issues.
     */
    public function assertDirectKey(string $key, string $folder, string $field): string
    {
        $extensions = implode('|', self::FOLDERS[$folder]);
        if (! preg_match('#\A'.preg_quote($folder, '#').'/\d{4}/\d{2}/[0-9a-f-]{36}\.('.$extensions.')\z#', $key)) {
            throw ValidationException::withMessages([
                $field => app()->getLocale() === 'ar' ? 'مرجع الملف المرفوع غير صالح.' : 'Invalid uploaded file reference.',
            ]);
        }

        return $key;
    }

    public function fromDirectUpload(string $key, string $folder, string $field): string
    {
        $this->assertDirectKey($key, $folder, $field);
        if ($this->localPath(self::LOCAL.$key) !== null) {
            return self::LOCAL.$key;
        }
        if (! $this->sendsToR2()) {
            throw ValidationException::withMessages([
                $field => app()->getLocale() === 'ar' ? 'لم يكتمل رفع الملف. ارفعه مرة أخرى.' : 'The file did not arrive. Upload it again.',
            ]);
        }

        return self::R2.$key;
    }

    /** The web server gives public pictures and videos by itself (the link public/media), often as another user of the machine */
    public function letWebServerRead(string $key): void
    {
        if (! str_starts_with($key, 'public-media/')) {
            return;
        }
        $root = Storage::disk('local')->path('');
        @chmod($root.$key, 0644);
        for ($folder = dirname($key); $folder !== '.'; $folder = dirname($folder)) {
            @chmod($root.$folder, 0755);
        }
    }

    /** Public address of a file stored in the "public-media" folder. */
    public function publicUrl(string $storedPath): string
    {
        return '/media/'.Str::after($storedPath, ':public-media/');
    }

    /** Removes a file by its public address */
    public function deletePublic(string $url): void
    {
        $key = 'public-media/'.Str::after($url, '/media/');
        $local = self::LOCAL.$key;
        $this->delete($this->localPath($local) !== null || ! $this->r2->isConfigured() ? $local : self::R2.$key);
    }

    public function publicMedia(string $path): Response
    {
        $extensions = implode('|', self::FOLDERS['public-media']);
        abort_unless(preg_match('#\A\d{4}/\d{2}/[0-9a-f-]{36}\.('.$extensions.')\z#', $path) === 1, 404);

        $local = self::LOCAL.'public-media/'.$path;
        if ($this->localPath($local) !== null) {
            return $this->response($local, basename($path), inline: true);
        }

        abort_unless($this->r2->isConfigured(), 404);

        return redirect()->away($this->r2->presignedStreamUrl('public-media/'.$path, 3600));
    }

    public function exists(string $path): bool
    {
        return $this->isR2($path) ? $this->r2->isConfigured() : $this->localPath($path) !== null;
    }

    /** In bytes, or null when the file is missing */
    public function size(string $path): ?int
    {
        if ($this->isR2($path)) {
            return $this->r2->size(substr($path, strlen(self::R2)));
        }
        $full = $this->localPath($path);

        return $full === null ? null : (filesize($full) ?: null);
    }

    public function response(string $path, string $filename, bool $inline = false): Response
    {
        $type = self::VIEWABLE[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        if ($this->isR2($path)) {
            abort_unless($this->r2->isConfigured(), 404);
            $key = substr($path, strlen(self::R2));

            return redirect()->away($inline
                ? $this->r2->presignedStreamUrl($key, 600, $type)
                : $this->r2->presignedDownloadUrl($key, $filename, 600));
        }

        $fullPath = $this->localPath($path);
        abort_if($fullPath === null, 404);

        return $inline ? response()->file($fullPath, $type ? ['Content-Type' => $type] : []) : response()->download($fullPath, $filename);
    }

    /** Absolute path of a file kept on this server, or null when it is missing or lives on R2. */
    public function localPath(string $path): ?string
    {
        if ($this->isR2($path) || str_contains($path, '..')) {
            return null;
        }

        if (str_starts_with($path, self::SAMPLE)) {
            $full = resource_path('samples/'.basename(substr($path, strlen(self::SAMPLE))));

            return is_file($full) ? $full : null;
        }

        if (str_starts_with($path, self::LOCAL)) {
            $full = Storage::disk('local')->path(substr($path, strlen(self::LOCAL)));

            return is_file($full) ? $full : null;
        }

        $legacy = ltrim($path, '/');
        if (! str_starts_with($legacy, 'uploads/')) {
            return null;
        }

        foreach ([Storage::disk('local')->path($legacy), public_path($legacy)] as $full) {
            if (is_file($full)) {
                return $full;
            }
        }

        return null;
    }

    public function delete(?string $path): void
    {
        if (! $path || str_starts_with($path, self::SAMPLE)) {
            return;
        }

        try {
            if ($this->isR2($path)) {
                $this->r2->deleteObject(substr($path, strlen(self::R2)));
            } elseif ($full = $this->localPath($path)) {
                @unlink($full);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function isR2(string $path): bool
    {
        return str_starts_with($path, self::R2);
    }
}
