<?php

namespace App\Jobs;

use App\Jobs\Middleware\SetCurrentCompany;
use App\Models\Attachment;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

class ProcessAttachment implements ShouldBeUnique, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public int $timeout = 60;

    public int $uniqueFor = 600;

    public bool $deleteWhenMissingModels = true;

    private const MAX_SIZE = 1600;

    private const THUMBNAIL_SIZE = 300;

    public function __construct(public Attachment $attachment) {}

    public function uniqueId(): string
    {
        return (string) $this->attachment->id;
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new SetCurrentCompany($this->attachment->company_id)];
    }

    public function tags(): array
    {
        return [
            'company:'.$this->attachment->company_id,
            'attachment:'.$this->attachment->id,
        ];
    }

    public function handle(): void
    {
        if (! str_starts_with($this->attachment->mime_type, 'image/')) {
            $this->attachment->forceFill(['status' => 'processed'])->save();

            return;
        }

        $disk = Storage::disk($this->attachment->disk);
        $manager = ImageManager::usingDriver(Driver::class);

        // Keep the original file's format (PNG stays PNG, so transparency is preserved)
        $format = match ($this->attachment->mime_type) {
            'image/png' => Format::PNG,
            'image/webp' => Format::WEBP,
            default => Format::JPEG,
        };

        $fullPath = $disk->path($this->attachment->path);

        // 1. Shrink the original to at most 1600 px (never enlarges small images)
        $manager->decode($fullPath)
            ->scaleDown(width: self::MAX_SIZE, height: self::MAX_SIZE)
            ->encodeUsingFormat($format)
            ->save($fullPath);

        // 2. A 300 × 300 square thumbnail
        $thumbnailPath = preg_replace('/(\.[^.]+)$/', '_thumb$1', $this->attachment->path);

        $manager->decode($fullPath)
            ->cover(self::THUMBNAIL_SIZE, self::THUMBNAIL_SIZE)
            ->encodeUsingFormat($format)
            ->save($disk->path($thumbnailPath));

        // 3. Record the result
        $this->attachment->forceFill([
            'thumbnail_path' => $thumbnailPath,
            'size' => $disk->size($this->attachment->path),
            'status' => 'processed',
        ])->save();
    }

    public function failed(Throwable $exception): void
    {
        $this->attachment->forceFill(['status' => 'failed'])->save();

        Log::warning('Attachment processing failed', [
            'attachment_id' => $this->attachment->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
