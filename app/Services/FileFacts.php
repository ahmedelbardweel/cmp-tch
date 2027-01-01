<?php

namespace App\Services;

use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Support\SchemaReady;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** What is written beside a download button: how large the file is and how often it was downloaded. */
class FileFacts
{
    /** Files whose size has to be asked from the storage, for one page. The others get theirs on the next visit. */
    private const LOOKUPS = 4;

    private int $asked = 0;

    public function __construct(private readonly PrivateFileStorage $files) {}

    /** The number is missing until an admin updates the database from the site */
    public static function counts(string $table): bool
    {
        return SchemaReady::column($table, 'downloads');
    }

    /** One more download. Staff who check a file are not counted, nor the same person pressing twice or a download manager. */
    public function count(Model $file, Request $request): void
    {
        if (! self::counts($file->getTable()) || $request->user()?->hasPermission('content.view')) {
            return;
        }

        $who = $request->user()?->id ?? $request->ip().'|'.$request->userAgent();
        if (Cache::add('downloaded:'.md5("{$file->getTable()}|{$file->getKey()}|{$who}"), true, 30)) {
            $file->newQuery()->whereKey($file->getKey())->toBase()->increment('downloads');
        }
    }

    /** In bytes, or null when it cannot be known. A stored file never changes, so its size is remembered. */
    public function size(?string $path): ?int
    {
        return $path ? $this->remember($path, fn () => $this->files->size($path)) : null;
    }

    /** @return list<?int> the size of each copy of a bought product, in the order of its download buttons */
    public function orderSizes(StoreOrder $order): array
    {
        $product = $order->product;
        if (! $product || $order->status !== StoreOrder::STATUS_PAID) {
            return [];
        }

        $path = $product->file_source === StoreProduct::SOURCE_UPLOAD ? $product->file_path : null;
        $disk = $product->file_disk ?: 'local';
        $sizes = [match (true) {
            ! $path => null,
            in_array($disk, ['r2', 's3'], true) => $this->size("r2:{$path}"),
            default => $this->remember("{$disk}|{$path}", fn () => Storage::disk($disk)->exists($path) ? Storage::disk($disk)->size($path) : null),
        }];
        if ($product->second_file) {
            $sizes[] = $this->size($product->second_file['path'] ?? null);
        }

        return $sizes;
    }

    private function remember(string $name, callable $find): ?int
    {
        $key = 'file-size:'.md5($name);
        $known = Cache::get($key);
        if ($known === null) {
            if ($this->asked >= self::LOOKUPS) {
                return null;
            }
            $this->asked++;

            try {
                $known = (int) $find();
            } catch (Throwable) {
                // The storage does not answer, so the page does not wait for the rest
                $known = 0;
                $this->asked = self::LOOKUPS;
            }
            Cache::put($key, $known, $known ? now()->addDays(90) : now()->addMinutes(30));
        }

        return $known ?: null;
    }
}
