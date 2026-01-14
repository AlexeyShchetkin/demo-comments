<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\News;
use App\Models\User;
use App\Models\VideoPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $user = User::inRandomOrder()->first() ?? User::factory()->create();

        // С вероятностью 0.2 сделать комментарий ответом на другой комментарий
        if (fake()->boolean(20)) {
            $parent = Comment::inRandomOrder()->first() ?? Comment::factory()->create();

            return [
                'user_id' => $user->id,
                'commentable_type' => Comment::class,
                'commentable_id' => $parent->id,
                'parent_id' => $parent->id,
                'content' => fake()->paragraph(),
            ];
        }

        // Иначе комментарий к новости или видео посту
        $commentableType = fake()->randomElement([News::class, VideoPost::class]);

        // Получить случайную существующую сущность или создать новую
        $commentable = $commentableType::inRandomOrder()->first() ?? $commentableType::factory()->create();

        return [
            'user_id' => $user->id,
            'commentable_type' => $commentableType,
            'commentable_id' => $commentable->id,
            'parent_id' => null,
            'content' => fake()->paragraph(),
        ];
    }
}
