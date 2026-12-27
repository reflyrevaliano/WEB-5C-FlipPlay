<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 6), 1), 50);

        $media = Media::query()
            ->with('creator')
            ->withCount('collectors')
            ->search($request->query('search'))
            ->filterType($request->query('type'))
            ->filterAura($request->query('aura'))
            ->latest('id')
            ->paginate($perPage);

        return MediaResource::collection($media);
    }

    public function show(Media $media): MediaResource
    {
        $media->load(['creator', 'collectors'])->loadCount('collectors');

        return new MediaResource($media);
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = auth('api')->id();
        $data['episodes_or_chapters'] = $data['episodes_or_chapters'] ?? 1;
        $data['rating'] = $data['rating'] ?? 8.0;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }
        unset($data['cover']);

        $media = Media::create($data);
        $media->load('creator')->loadCount('collectors');

        return (new MediaResource($media))
            ->additional(['message' => 'Konten media berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateMediaRequest $request, Media $media): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('episodes_or_chapters', $data) && $data['episodes_or_chapters'] === null) {
            $data['episodes_or_chapters'] = $media->episodes_or_chapters ?? 1;
        }
        if (array_key_exists('rating', $data) && $data['rating'] === null) {
            $data['rating'] = $media->rating ?? 8.0;
        }

        if ($request->hasFile('cover')) {
            $this->deleteLocalCoverIfExists($media->cover_path, $media->id);
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }
        unset($data['cover']);

        $media->update($data);
        $media->load('creator')->loadCount('collectors');

        return (new MediaResource($media))
            ->additional(['message' => 'Konten media berhasil diperbarui.'])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Media $media): JsonResponse
    {
        $this->deleteLocalCoverIfExists($media->cover_path, $media->id);
        $media->delete();

        return response()->json([
            'message' => 'Konten media berhasil dihapus.',
        ], 200);
    }

    private function deleteLocalCoverIfExists(?string $coverPath, int $excludeMediaId): void
    {
        if (! $coverPath) {
            return;
        }

        if (str_starts_with($coverPath, 'http://') || str_starts_with($coverPath, 'https://')) {
            return;
        }

        $stillReferenced = Media::query()
            ->where('cover_path', $coverPath)
            ->where('id', '!=', $excludeMediaId)
            ->exists();

        if (! $stillReferenced && Storage::disk('public')->exists($coverPath)) {
            Storage::disk('public')->delete($coverPath);
        }
    }
}
