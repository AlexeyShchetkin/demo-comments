<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVideoPostRequest;
use App\Http\Resources\VideoPostResource;
use App\Models\VideoPost;
use Symfony\Component\HttpFoundation\Response;

class VideoPostController extends Controller
{
    public function index()
    {
        $videoPosts = VideoPost::all();

        return VideoPostResource::collection($videoPosts);
    }

    public function store(StoreVideoPostRequest $request)
    {
        $videoPost = VideoPost::create($request->validated());

        return (new VideoPostResource($videoPost))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(VideoPost $videoPost)
    {
        return VideoPostResource::make($videoPost);
    }
}
