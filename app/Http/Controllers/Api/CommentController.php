<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexCommentRequest;
use App\Http\Requests\ShowCommentRequest;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class CommentController extends Controller
{

    public function index(IndexCommentRequest $request): ResourceCollection
    {
        $limit = $request->validated('limit');

        $comments = Comment::query()
            ->with('user')
            ->when(
                $request->filled('commentable_type') && $request->filled('commentable_id'),
                fn($query) => $query->where('commentable_type', $request->input('commentable_type'))
                    ->where('commentable_id', $request->input('commentable_id'))
            )
            ->when($request->boolean('root_only'), fn($query) => $query->whereNull('parent_id'))
            ->when($request->filled('parent_id'), fn($query) => $query->where('parent_id', $request->input('parent_id')))
            ->orderBy('id', 'desc')
            ->cursorPaginate($limit);

        return CommentResource::collection($comments);
    }

    public function store(StoreCommentRequest $request): JsonResponse
    {
        $comment = Comment::create($request->validated());

        $comment->load('user');

        return CommentResource::make($comment)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Comment $comment, ShowCommentRequest $request): JsonResponse
    {
        $limit = $request->validated('limit');
        $cursor = $request->validated('cursor');

        $comment->load('user');

        $replies = $comment->replies()
            ->with('user')
            ->when($cursor, fn($query) => $query->where('id', '<', $cursor))
            ->orderByDesc('id')
            ->cursorPaginate($limit);

        return response()->json([
            'data' => CommentResource::make($comment),
            'replies' => [
                'data' => CommentResource::collection($replies->items()),
                'next_page_url' => $replies->nextPageUrl(),
                'next_cursor' => $replies->nextCursor()?->encode(),
                'has_more' => $replies->hasMorePages(),
            ],
        ]);
    }

    public function update(UpdateCommentRequest $request, Comment $comment): JsonResponse
    {
        $comment->update($request->validated());
        $comment->load('user');

        return CommentResource::make($comment)->response();
    }

    public function destroy(Comment $comment): JsonResponse
    {
        $comment->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}

