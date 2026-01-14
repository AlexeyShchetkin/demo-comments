<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Symfony\Component\HttpFoundation\Response;

class NewsController extends Controller
{
    public function index()
    {
        $news = News::all();

        return NewsResource::collection($news);
    }

    public function store(StoreNewsRequest $request): Response
    {
        $news = News::create($request->validated());

        return (new NewsResource($news))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(News $news): NewsResource
    {
        return NewsResource::make($news);
    }
}
