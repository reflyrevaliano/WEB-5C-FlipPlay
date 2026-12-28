<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRatingRequest;
use App\Http\Requests\UpdateRatingRequest;
use App\Http\Resources\RatingResource;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = auth('api')->user();

        $ratings = $user->ratings()
            ->with(['media.creator'])
            ->latest('updated_at')
            ->get();

        return RatingResource::collection($ratings);
    }

    public function store(StoreRatingRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $mediaId = (int) $validated['media_id'];
        $score = (int) $validated['score'];

        $result = DB::transaction(function () use ($user, $mediaId, $score): array {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $exists = $lockedUser->ratings()
                ->where('media_id', $mediaId)
                ->exists();

            if ($exists) {
                return ['conflict' => true, 'rating' => null];
            }

            // user_id selalu diambil dari token JWT aktif, bukan dari input client
            $rating = Rating::create([
                'user_id' => $lockedUser->id,
                'media_id' => $mediaId,
                'score' => $score,
            ]);
            $rating->load('media.creator');

            return ['conflict' => false, 'rating' => $rating];
        });

        if ($result['conflict']) {
            return response()->json([
                'message' => 'Conflict: Anda sudah memberikan rating untuk media ini. Silakan ubah rating yang ada.',
            ], 409);
        }

        return response()->json([
            'message' => 'Rating berhasil disimpan.',
            'data' => new RatingResource($result['rating']),
        ], 201);
    }

    public function update(UpdateRatingRequest $request, Rating $rating): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        if ($rating->user_id !== $user->id) {
            return response()->json([
                'message' => 'Forbidden: Anda hanya dapat mengubah rating milik Anda sendiri.',
            ], 403);
        }

        $rating->update([
            'score' => (int) $request->validated('score'),
        ]);
        $rating->load('media.creator');

        return response()->json([
            'message' => 'Rating berhasil diperbarui.',
            'data' => new RatingResource($rating),
        ], 200);
    }

    public function destroy(Rating $rating): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        if ($rating->user_id !== $user->id) {
            return response()->json([
                'message' => 'Forbidden: Anda hanya dapat menghapus rating milik Anda sendiri.',
            ], 403);
        }

        $rating->delete();

        return response()->json([
            'message' => 'Rating berhasil dihapus.',
        ], 200);
    }
}
