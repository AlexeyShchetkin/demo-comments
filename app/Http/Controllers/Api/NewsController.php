<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class NewsController extends Controller
{
    const DEFAULT_LIMIT = 20;
    const MAX_LIMIT = 100;

    public function index(Request $request): ResourceCollection
    {
        $limit = min((int) $request->input('limit', self::DEFAULT_LIMIT), self::MAX_LIMIT);

        $news = News::query()->cursorPaginate($limit);

        return NewsResource::collection($news);
    }

    public function store(StoreNewsRequest $request): JsonResponse
    {
        $news = News::create($request->validated());

        return NewsResource::make($news)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(News $news, Request $request)
    {
        $limit = min((int) $request->input('limit', self::DEFAULT_LIMIT), self::MAX_LIMIT);
        $cursor = $request->input('cursor');

        $comments = $news->comments()
            ->with('user')
            ->when($cursor, fn($query) => $query->where('id', '<', $cursor))
            ->orderBy('id', 'desc')
            ->cursorPaginate($limit);

        return [
            'data' => new NewsResource($news),
            'comments' => [
                'data' => CommentResource::collection($comments->items()),
                'next_page_url' => $comments->nextPageUrl(),
                'next_cursor' => $comments->nextCursor()?->encode(),
                'has_more' => $comments->hasMorePages(),
            ],
        ];
    }
}
