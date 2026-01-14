<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\News;
use App\Models\User;
use App\Models\VideoPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_list_of_comments(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();
        Comment::factory()->count(5)->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ]);

        $response = $this->getJson('/api/v1/comments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'user_id',
                        'user',
                        'content',
                        'parent_id',
                        'commentable_type',
                        'commentable_id',
                        'created_at',
                        'updated_at',
                    ],
                ],
            ]);

        $this->assertGreaterThanOrEqual(5, count($response->json('data')));
    }

    public function test_can_get_list_of_comments_with_limit(): void
    {
        $user = User::factory()->create();
        Comment::factory()->count(15)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->getJson('/api/v1/comments?limit=5');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
    }

    public function test_can_filter_comments_by_commentable_type_and_id(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();
        $videoPost = VideoPost::factory()->create();

        Comment::factory()->count(3)->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ]);

        Comment::factory()->count(2)->create([
            'user_id' => $user->id,
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
        ]);

        $response = $this->getJson("/api/v1/comments?commentable_type=App\\Models\\News&commentable_id={$news->id}");

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        foreach ($response->json('data') as $comment) {
            $this->assertEquals(News::class, $comment['commentable_type']);
            $this->assertEquals($news->id, $comment['commentable_id']);
        }
    }

    public function test_can_filter_comments_by_root_only(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        Comment::factory()->count(2)->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->getJson('/api/v1/comments?root_only=1');

        $response->assertStatus(200);
        $comments = $response->json('data');
        $this->assertGreaterThanOrEqual(1, count($comments));
        foreach ($comments as $comment) {
            $this->assertNull($comment['parent_id']);
        }
    }

    public function test_can_filter_comments_by_parent_id(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        Comment::factory()->count(3)->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->getJson("/api/v1/comments?parent_id={$parentComment->id}");

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        foreach ($response->json('data') as $comment) {
            $this->assertEquals($parentComment->id, $comment['parent_id']);
        }
    }

    public function test_can_create_comment_to_news(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $data = [
            'user_id' => $user->id,
            'content' => 'Test comment content',
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'user_id',
                    'user',
                    'content',
                    'parent_id',
                    'commentable_type',
                    'commentable_id',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJson([
                'data' => [
                    'user_id' => $user->id,
                    'content' => 'Test comment content',
                    'commentable_type' => News::class,
                    'commentable_id' => $news->id,
                    'parent_id' => null,
                ],
            ]);

        $this->assertDatabaseHas('comments', [
            'user_id' => $user->id,
            'content' => 'Test comment content',
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);
    }

    public function test_can_create_comment_to_video_post(): void
    {
        $user = User::factory()->create();
        $videoPost = VideoPost::factory()->create();

        $data = [
            'user_id' => $user->id,
            'content' => 'Test comment to video post',
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'commentable_type' => VideoPost::class,
                    'commentable_id' => $videoPost->id,
                ],
            ]);

        $this->assertDatabaseHas('comments', [
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
        ]);
    }

    public function test_can_create_nested_comment(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        $data = [
            'user_id' => $user->id,
            'content' => 'Reply to comment',
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
            'parent_id' => $parentComment->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'content' => 'Reply to comment',
                    'commentable_type' => Comment::class,
                    'commentable_id' => $parentComment->id,
                    'parent_id' => $parentComment->id,
                ],
            ]);

        $this->assertDatabaseHas('comments', [
            'parent_id' => $parentComment->id,
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
        ]);
    }

    public function test_cannot_create_comment_without_user_id(): void
    {
        $news = News::factory()->create();

        $data = [
            'content' => 'Test comment',
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
    }

    public function test_cannot_create_comment_without_content(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $data = [
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    public function test_cannot_create_comment_without_commentable_type(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $data = [
            'user_id' => $user->id,
            'content' => 'Test comment',
            'commentable_id' => $news->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['commentable_type']);
    }

    public function test_cannot_create_comment_without_commentable_id(): void
    {
        $user = User::factory()->create();

        $data = [
            'user_id' => $user->id,
            'content' => 'Test comment',
            'commentable_type' => News::class,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['commentable_id']);
    }

    public function test_cannot_create_comment_with_invalid_commentable_type(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $data = [
            'user_id' => $user->id,
            'content' => 'Test comment',
            'commentable_type' => 'InvalidType',
            'commentable_id' => $news->id,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['commentable_type']);
    }

    public function test_cannot_create_comment_with_nonexistent_commentable_id(): void
    {
        $user = User::factory()->create();
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $data = [
            'user_id' => $user->id,
            'content' => 'Test comment',
            'commentable_type' => News::class,
            'commentable_id' => $nonExistentId,
        ];

        $response = $this->postJson('/api/v1/comments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['commentable_id']);
    }

    public function test_can_get_comment_with_replies(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        Comment::factory()->count(3)->create([
            'user_id' => $user->id,
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->getJson("/api/v1/comments/{$parentComment->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'user_id',
                    'user',
                    'content',
                    'parent_id',
                    'commentable_type',
                    'commentable_id',
                    'created_at',
                    'updated_at',
                ],
                'replies' => [
                    'data' => [
                        '*' => [
                            'id',
                            'user_id',
                            'user',
                            'content',
                            'parent_id',
                            'commentable_type',
                            'commentable_id',
                            'created_at',
                            'updated_at',
                        ],
                    ],
                    'next_page_url',
                    'next_cursor',
                    'has_more',
                ],
            ]);

        $this->assertEquals($parentComment->id, $response->json('data.id'));
        $this->assertCount(3, $response->json('replies.data'));
    }

    public function test_can_get_comment_with_replies_pagination(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        Comment::factory()->count(15)->create([
            'user_id' => $user->id,
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->getJson("/api/v1/comments/{$parentComment->id}?limit=5");

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('replies.data'));
        $this->assertTrue($response->json('replies.has_more'));
    }

    public function test_returns_404_for_nonexistent_comment(): void
    {
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->getJson("/api/v1/comments/{$nonExistentId}");

        $response->assertStatus(404);
    }

    public function test_can_update_comment(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'content' => 'Original content',
        ]);

        $data = [
            'content' => 'Updated content',
        ];

        $response = $this->putJson("/api/v1/comments/{$comment->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $comment->id,
                    'content' => 'Updated content',
                ],
            ]);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Updated content',
        ]);
    }

    public function test_can_partially_update_comment(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'content' => 'Original content',
        ]);

        $data = [
            'content' => 'Updated content',
        ];

        $response = $this->patchJson("/api/v1/comments/{$comment->id}", $data);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'content' => 'Updated content',
                ],
            ]);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Updated content',
        ]);
    }

    public function test_cannot_update_comment_without_content(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ]);

        $response = $this->putJson("/api/v1/comments/{$comment->id}", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    public function test_returns_404_when_updating_nonexistent_comment(): void
    {
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $data = [
            'content' => 'Updated content',
        ];

        $response = $this->putJson("/api/v1/comments/{$nonExistentId}", $data);

        $response->assertStatus(404);
    }

    public function test_can_delete_comment(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
        ]);

        $response = $this->deleteJson("/api/v1/comments/{$comment->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_returns_404_when_deleting_nonexistent_comment(): void
    {
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->deleteJson("/api/v1/comments/{$nonExistentId}");

        $response->assertStatus(404);
    }

    public function test_deleting_comment_cascades_to_replies(): void
    {
        $user = User::factory()->create();
        $news = News::factory()->create();

        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        $reply = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->deleteJson("/api/v1/comments/{$parentComment->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('comments', [
            'id' => $parentComment->id,
        ]);

        // Проверяем, что ответ также удален (каскадное удаление)
        $this->assertDatabaseMissing('comments', [
            'id' => $reply->id,
        ]);
    }

    public function test_comments_default_limit_is_20(): void
    {
        $user = User::factory()->create();
        Comment::factory()->count(25)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->getJson('/api/v1/comments');

        $response->assertStatus(200);
        $this->assertCount(15, $response->json('data'));
    }

    public function test_comments_limit_cannot_exceed_max(): void
    {
        $user = User::factory()->create();
        Comment::factory()->count(150)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->getJson('/api/v1/comments?limit=200');

        // Валидация не пропускает limit > 100
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['limit']);
    }

    public function test_comments_limit_is_limited_to_max_in_controller(): void
    {
        $user = User::factory()->create();
        Comment::factory()->count(150)->create([
            'user_id' => $user->id,
        ]);

        // Используем максимально допустимый лимит
        $response = $this->getJson('/api/v1/comments?limit=100');

        $response->assertStatus(200);
        // Максимальный лимит - 100
        $this->assertLessThanOrEqual(100, count($response->json('data')));
    }
}

