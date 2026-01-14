<?php

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Comment $resource */
        $resource = $this->resource;
        
        return [
            'id' => $resource->id,
            'user_id' => $resource->user_id,
            'user' => $this->whenLoaded('user', function () use ($resource) {
                return [
                    'id' => $resource->user->id,
                    'name' => $resource->user->name,
                ];
            }),
            'content' => $resource->content,
            'parent_id' => $resource->parent_id,
            'commentable_type' => $resource->commentable_type,
            'commentable_id' => $resource->commentable_id,
            'replies_count' => $this->whenLoaded('replies', fn() => $resource->replies->count()),
            'replies' => $this->whenLoaded('replies', function () use ($resource) {
                return CommentResource::collection($resource->replies);
            }),
            'created_at' => $resource->created_at,
            'updated_at' => $resource->updated_at,
        ];
    }
}
