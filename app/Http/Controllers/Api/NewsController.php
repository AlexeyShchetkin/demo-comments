<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShowNewsRequest;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class NewsController extends Controller
{
    public function store(StoreNewsRequest $request): JsonResponse
    {
        $news = News::create($request->validated());

        return NewsResource::make($news)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(News $news, ShowNewsRequest $request): JsonResponse
    {
        $limit = $request->validated('limit');
        $cursor = $request->validated('cursor');

        $comments = $news->comments()
            ->with('user')
            ->when($cursor, fn($query) => $query->where('id', '<', $cursor))
            ->orderByDesc('id')
            ->cursorPaginate($limit);

        return response()->json([
            'data' => new NewsResource($news),
            'comments' => [
                'data' => CommentResource::collection($comments->items()),
                'next_page_url' => $comments->nextPageUrl(),
                'next_cursor' => $comments->nextCursor()?->encode(),
                'has_more' => $comments->hasMorePages(),
            ],
        ]);
    }
}
