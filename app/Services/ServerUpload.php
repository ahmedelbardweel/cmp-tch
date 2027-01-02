<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Receives a big file in small parts and keeps it on this server, so its size is not held back by the limits
 * of the web server, and a part that was cut off is sent again alone. Each part says where it begins.
 */
class ServerUpload
{
    private const WAITING = 'uploading';

    private const HOURS = 12;

    /** Left free on the disk, so an upload never stops the site itself */
    private const KEEP_FREE = 300 * 1024 * 1024;

    public function __construct(private readonly PrivateFileStorage $files) {}

    public function hasRoom(int $size): bool
    {
        $free = function_exists('disk_free_space') ? @disk_free_space(storage_path('app')) : false;

        return $free === false || $free > $size + self::KEEP_FREE;
    }

    public function begin(string $key, int $user, int $size): void
    {
        $this->dropOld();
        Cache::put($this->note($key), ['user' => $user, 'size' => $size], now()->addHours(self::HOURS));
    }

    /**
     * Adds the next part.
     *
     * @param  resource  $body
     * @return array{at: int, done: bool}|null null when this person has no such upload
     */
    public function add(string $key, int $user, int $from, $body): ?array
    {
        $note = Cache::get($this->note($key));
        if (! is_array($note) || $note['user'] !== $user) {
            return null;
        }

        $disk = Storage::disk('local');
        // The answer to the last part was lost on the way and the browser asks again
        if ($disk->exists($key)) {
            return ['at' => $note['size'], 'done' => true];
        }

        $disk->makeDirectory(self::WAITING);
        $waiting = $this->waiting($key);
        $file = fopen($disk->path($waiting), 'c+b');
        if (! $file || ! flock($file, LOCK_EX)) {
            throw new RuntimeException('The upload could not be written.');
        }

        try {
            $at = fstat($file)['size'];
            if ($from !== $at) {
                return ['at' => $at, 'done' => false];
            }
            fseek($file, $at);
            $room = $note['size'] - $at;
            $added = stream_copy_to_stream($body, $file, $room + 1);
            if ($added === false || $added > $room || ! fflush($file)) {
                ftruncate($file, $at);
                throw new RuntimeException('The part was larger than announced or could not be written.');
            }
            $at += $added;
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        if ($at < $note['size']) {
            return ['at' => $at, 'done' => false];
        }

        $disk->makeDirectory(dirname($key));
        if (! rename($disk->path($waiting), $disk->path($key))) {
            throw new RuntimeException('The upload could not be moved to its place.');
        }

        $this->files->letWebServerRead($key);

        return ['at' => $at, 'done' => true];
    }

    private function note(string $key): string
    {
        return 'upload:'.sha1($key);
    }

    private function waiting(string $key): string
    {
        return self::WAITING.'/'.Str::beforeLast(basename($key), '.').'.part';
    }

    /** Uploads that were never finished */
    private function dropOld(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files(self::WAITING) as $file) {
            if (str_ends_with($file, '.part') && $disk->lastModified($file) < now()->subHours(self::HOURS * 2)->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
