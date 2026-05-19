<?php

namespace App\Jobs;

use App\Models\Image;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image as InterventionImage;


class ProcessImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        private readonly int    $userId,
        private readonly string $tempPath,      
        private readonly string $originalName,
    ) {}

    public function handle(): void
    {
        $fullTempPath = Storage::disk('local')->path($this->tempPath);

        if (!file_exists($fullTempPath)) {
            return;
        }

        $hash        = hash_file('sha256', $fullTempPath);
        $relativePath = 'images/' . $hash . '.webp';

        // Физически сжимаем и конвертируем только если файла нет
        if (!Storage::disk('local')->exists($relativePath)) {
            $webp = InterventionImage::make($fullTempPath)->encode('webp', 85);
            Storage::disk('local')->put($relativePath, (string) $webp);
        }

        Image::firstOrCreate(
            ['user_id' => $this->userId, 'hash' => $hash],
            [
                'original_name' => $this->originalName,
                'path'          => $relativePath,
                'mime_type'     => 'image/webp',
                'size'          => Storage::disk('local')->size($relativePath),
            ]
        );

        Storage::disk('local')->delete($this->tempPath);
    }

    public function failed(\Throwable $e): void
    {
        Storage::disk('local')->delete($this->tempPath);
        \Log::error("ProcessImageJob failed for user {$this->userId}: {$e->getMessage()}");
    }
}
