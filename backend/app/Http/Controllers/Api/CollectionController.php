<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CollectionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = auth('api')->user();

        $collections = $user->collections()
            ->with('creator')
            ->withCount('collectors')
            ->orderByPivot('created_at', 'desc')
            ->get();

        return MediaResource::collection($collections);
    }

    public function store(CollectionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $mediaId = (int) $request->validated('media_id');

        $result = DB::transaction(function () use ($user, $mediaId): array {
            // Mengunci baris user untuk mencegah race condition saat double-click / request bersamaan (Modul 4)
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $exists = $lockedUser->collections()
                ->where('media_id', $mediaId)
                ->exists();

            if ($exists) {
                return ['conflict' => true, 'media' => null];
            }

            $lockedUser->collections()->attach($mediaId);
            $media = Media::query()->with('creator')->withCount('collectors')->findOrFail($mediaId);

            return ['conflict' => false, 'media' => $media];
        });

        if ($result['conflict']) {
            return response()->json([
                'message' => 'Conflict: Media ini sudah tersimpan di koleksi pribadi Anda.',
            ], 409);
        }

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi pribadi Anda.',
            'data' => new MediaResource($result['media']),
        ], 201);
    }

    public function destroy(Media $media): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $exists = $user->collections()
            ->where('media_id', $media->id)
            ->exists();

        if (! $exists) {
            return response()->json([
                'message' => 'Media tidak ditemukan di koleksi pribadi Anda.',
            ], 404);
        }

        $user->collections()->detach($media->id);

        return response()->json([
            'message' => 'Media berhasil dihapus dari koleksi pribadi Anda.',
        ], 200);
    }
}
