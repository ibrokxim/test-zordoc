<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadImageRequest;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageController extends Controller
{
    public function __construct(private readonly ImageService $imageService) {}

    public function upload(UploadImageRequest $request): JsonResponse
    {
        $image = $this->imageService->store($request->file('image'));

        return response()->json([
            'message' => 'Изображение загружено.',
            'image' => $this->imageService->format($image),
        ], 201);
    }

    public function index(): JsonResponse
    {
        $images = $this->imageService->paginateForCurrentUser();

        return response()->json([
            'data' => $images->getCollection()->map(fn ($image) => $this->imageService->format($image)),
            'pagination' => [
                'total' => $images->total(),
                'per_page' => $images->perPage(),
                'current_page' => $images->currentPage(),
                'last_page' => $images->lastPage(),
            ],
        ]);
    }

    public function show(int $id): StreamedResponse
    {
        return $this->imageService->responseForCurrentUser($id);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->imageService->deleteForCurrentUser($id);

        return response()->json(['message' => 'Изображение удалено.']);
    }
}
