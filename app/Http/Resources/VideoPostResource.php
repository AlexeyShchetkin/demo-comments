<?php

namespace App\Http\Resources;

use App\Models\VideoPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoPostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var VideoPost $resource */
        $resource = $this->resource;
        
        return [
            'id' => $resource->id,
            'title' => $resource->title,
            'description' => $resource->description,
            'created_at' => $resource->created_at,
            'updated_at' => $resource->updated_at,
        ];
    }
}
