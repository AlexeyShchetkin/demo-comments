<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShowVideoPostRequest;
use App\Http\Requests\StoreVideoPostRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\VideoPostResource;
use App\Models\VideoPost;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class VideoPostController extends Controller
{
    public function store(StoreVideoPostRequest $request): JsonResponse
    {
        $videoPost = VideoPost::create($request->validated());

        return VideoPostResource::make($videoPost)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(VideoPost $videoPost, ShowVideoPostRequest $request): JsonResponse
    {
        $limit = $request->validated('limit');
        $cursor = $request->validated('cursor');

        $comments = $videoPost->comments()
            ->with('user')
            ->when($cursor, fn($query) => $query->where('id', '<', $cursor))
            ->orderBy('id', 'desc')
            ->cursorPaginate($limit);

        return response()->json([
            'data' => new VideoPostResource($videoPost),
            'comments' => [
                'data' => CommentResource::collection($comments->items()),
                'next_page_url' => $comments->nextPageUrl(),
                'next_cursor' => $comments->nextCursor()?->encode(),
                'has_more' => $comments->hasMorePages(),
            ],
        ]);
    }
}
