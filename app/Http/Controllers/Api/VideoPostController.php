<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVideoPostRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\VideoPostResource;
use App\Models\VideoPost;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VideoPostController extends Controller
{
    public function index(Request $request)
    {
        $limit = (int) $request->input('limit', 10);

        $videoPosts = VideoPost::query()->cursorPaginate($limit);

        return VideoPostResource::collection($videoPosts);
    }

    public function store(StoreVideoPostRequest $request)
    {
        $videoPost = VideoPost::create($request->validated());

        return VideoPostResource::make($videoPost)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(VideoPost $videoPost, Request $request)
    {
        $limit = (int) $request->input('limit', 20);

        $comments = $videoPost->comments()
            ->with('user')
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
