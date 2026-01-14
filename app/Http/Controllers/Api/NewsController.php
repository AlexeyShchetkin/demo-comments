<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $limit = (int) $request->input('limit', 10);

        $news = News::query()->cursorPaginate($limit);

        return NewsResource::collection($news);
    }

    public function store(StoreNewsRequest $request)
    {
        $news = News::create($request->validated());

        return NewsResource::make($news)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(News $news, Request $request)
    {
        $limit = (int) $request->input('limit', 10);

        $comments = $news->comments()
            ->with('user')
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
