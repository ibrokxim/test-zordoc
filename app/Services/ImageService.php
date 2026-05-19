<?php

namespace App\Services;

use App\Models\Image;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image as InterventionImage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageService
{
    /**
     * — Считаем SHA-256 оригинала для удаления копии.
     * — Конвертируем в WebP.
     * — Физически сохраняем только если файла ещё нет на диске.
     */
    public function store(UploadedFile $file): Image
    {
        $hash = hash_file('sha256', $file->getRealPath());

        $existing = Image::where('user_id', Auth::id())
            ->where('hash', $hash)
            ->first();

        if ($existing) {
            return $existing;
        }

        $relativePath = 'images/' . $hash . '.webp';

        if (!Storage::disk('local')->exists($relativePath)) {
            $webp = InterventionImage::make($file->getRealPath())
                ->encode('webp', 85); 
            Storage::disk('local')->put($relativePath, (string) $webp);
        }

        return Image::create([
            'user_id'       => Auth::id(),
            'original_name' => $file->getClientOriginalName(),
            'hash'          => $hash,
            'path'          => $relativePath,
            'mime_type'     => 'image/webp',
            'size'          => Storage::disk('local')->size($relativePath),
        ]);
    }

    public function paginateForCurrentUser(int $perPage = 20): LengthAwarePaginator
    {
        return Image::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function responseForCurrentUser(int $id): StreamedResponse
    {
        $image = $this->findForCurrentUser($id);

        abort_unless(Storage::disk('local')->exists($image->path), 404, 'Файл не найден.');

        return Storage::disk('local')->response($image->path, $image->original_name, [
            'Content-Type' => $image->mime_type,
        ]);
    }

    public function deleteForCurrentUser(int $id): void
    {
        $this->delete($this->findForCurrentUser($id));
    }

    public function format(Image $image): array
    {
        return [
            'id'            => $image->id,
            'original_name' => $image->original_name,
            'mime_type'     => $image->mime_type,
            'size'          => $image->size,
            'url'           => url("/api/images/{$image->id}"),
            'created_at'    => $image->created_at,
        ];
    }

    private function findForCurrentUser(int $id): Image
    {
        return Image::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();
    }

    private function delete(Image $image): void
    {
        $hash = $image->hash;
        $path = $image->path;

        $image->delete();

        $otherReferences = Image::where('hash', $hash)->exists();

        if (!$otherReferences) {
            Storage::disk('local')->delete($path);
        }
    }
}
