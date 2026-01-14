<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Models\News;
use App\Models\VideoPost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommentRequest extends FormRequest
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
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'content' => ['required', 'string'],
            'commentable_type' => [
                'required',
                'string',
                Rule::in([News::class, VideoPost::class, Comment::class]),
            ],
            'commentable_id' => [
                'required',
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
            'parent_id' => ['nullable', 'uuid', Rule::exists(Comment::class, 'id')],
        ];
    }
}

