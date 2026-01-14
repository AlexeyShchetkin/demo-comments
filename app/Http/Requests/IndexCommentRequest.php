<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Models\News;
use App\Models\VideoPost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'commentable_type' => [
                'sometimes',
                'required_with:commentable_id',
                'string',
                Rule::in([News::class, VideoPost::class, Comment::class]),
            ],
            'commentable_id' => [
                'sometimes',
                'required_with:commentable_type',
                'uuid',
                function ($attribute, $value, $fail) {
                    $type = $this->input('commentable_type');
                    if ($type && class_exists($type)) {
                        /** @var class-string<Model> $type */
                        $model = $type::find($value);
                        if (!$model) {
                            $fail("The selected {$attribute} does not exist for the given type.");
                        }
                    }
                },
            ],
            'root_only' => ['sometimes', 'boolean'],
            'parent_id' => ['sometimes', 'uuid', Rule::exists(Comment::class, 'id')],
        ];
    }
}

