<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVideoPostRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\VideoPostResource;
use App\Models\VideoPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class VideoPostController extends Controller
{
    const DEFAULT_LIMIT = 20;
    const MAX_LIMIT = 100;

    public function index(Request $request): ResourceCollection
    {
        $limit = min((int) $request->input('limit', self::DEFAULT_LIMIT), self::MAX_LIMIT);

        $videoPosts = VideoPost::query()->cursorPaginate($limit);

        return VideoPostResource::collection($videoPosts);
    }

    public function store(StoreVideoPostRequest $request): JsonResponse
    {
        $videoPost = VideoPost::create($request->validated());

        return VideoPostResource::make($videoPost)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(VideoPost $videoPost, Request $request)
    {
        $limit = min((int) $request->input('limit', self::DEFAULT_LIMIT), self::MAX_LIMIT);
        $cursor = $request->input('cursor');

        $comments = $videoPost->comments()
            ->with('user')
            ->when($cursor, fn($query) => $query->where('id', '<', $cursor))
            ->orderBy('id', 'desc')
            ->cursorPaginate($limit);

        return [
            'data' => new VideoPostResource($videoPost),
            'comments' => [
                'data' => CommentResource::collection($comments->items()),
                'next_page_url' => $comments->nextPageUrl(),
                'next_cursor' => $comments->nextCursor()?->encode(),
                'has_more' => $comments->hasMorePages(),
            ],
        ];
    }
}
