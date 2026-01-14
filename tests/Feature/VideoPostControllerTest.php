<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use App\Models\VideoPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoPostControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_list_of_video_posts(): void
    {
        VideoPost::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/video-posts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'created_at',
                        'updated_at',
                    ],
                ],
            ]);

        $this->assertCount(5, $response->json('data'));
    }

    public function test_can_get_list_of_video_posts_with_limit(): void
    {
        VideoPost::factory()->count(15)->create();

        $response = $this->getJson('/api/v1/video-posts?limit=5');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
    }

    public function test_can_create_video_post(): void
    {
        $data = [
            'title' => 'Test Video Post Title',
            'description' => 'Test Video Post Description',
        ];

        $response = $this->postJson('/api/v1/video-posts', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJson([
                'data' => [
                    'title' => 'Test Video Post Title',
                    'description' => 'Test Video Post Description',
                ],
            ]);

        $this->assertDatabaseHas('video_posts', [
            'title' => 'Test Video Post Title',
            'description' => 'Test Video Post Description',
        ]);
    }

    public function test_cannot_create_video_post_without_title(): void
    {
        $data = [
            'description' => 'Test Video Post Description',
        ];

        $response = $this->postJson('/api/v1/video-posts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_cannot_create_video_post_without_description(): void
    {
        $data = [
            'title' => 'Test Video Post Title',
        ];

        $response = $this->postJson('/api/v1/video-posts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    }

    public function test_cannot_create_video_post_with_title_too_long(): void
    {
        $data = [
            'title' => str_repeat('a', 256),
            'description' => 'Test Video Post Description',
        ];

        $response = $this->postJson('/api/v1/video-posts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_can_get_video_post_with_comments(): void
    {
        $videoPost = VideoPost::factory()->create();
        $user = User::factory()->create();
        Comment::factory()->count(3)->create([
            'user_id' => $user->id,
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
            'parent_id' => null,
        ]);

        $response = $this->getJson("/api/v1/video-posts/{$videoPost->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'created_at',
                    'updated_at',
                ],
                'comments' => [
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

        $this->assertCount(3, $response->json('comments.data'));
    }

    public function test_can_get_video_post_with_comments_pagination(): void
    {
        $videoPost = VideoPost::factory()->create();
        $user = User::factory()->create();
        Comment::factory()->count(25)->create([
            'user_id' => $user->id,
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
            'parent_id' => null,
        ]);

        $response = $this->getJson("/api/v1/video-posts/{$videoPost->id}?limit=10");

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('comments.data'));
        $this->assertTrue($response->json('comments.has_more'));
    }

    public function test_returns_404_for_nonexistent_video_post(): void
    {
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->getJson("/api/v1/video-posts/{$nonExistentId}");

        $response->assertStatus(404);
    }

    public function test_video_post_with_nested_comments(): void
    {
        $videoPost = VideoPost::factory()->create();
        $user = User::factory()->create();
        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
            'parent_id' => null,
        ]);
        // Ответ на комментарий не попадает в список комментариев видео поста,
        // так как его commentable_type = Comment::class, а не VideoPost::class
        Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->getJson("/api/v1/video-posts/{$videoPost->id}");

        $response->assertStatus(200);
        $comments = $response->json('comments.data');
        // Только родительский комментарий попадает в список, так как он связан с видео постом
        $this->assertCount(1, $comments);
        $this->assertEquals($parentComment->id, $comments[0]['id']);
    }

    public function test_video_post_comments_default_limit_is_20(): void
    {
        $videoPost = VideoPost::factory()->create();
        $user = User::factory()->create();
        Comment::factory()->count(25)->create([
            'user_id' => $user->id,
            'commentable_type' => VideoPost::class,
            'commentable_id' => $videoPost->id,
            'parent_id' => null,
        ]);

        $response = $this->getJson("/api/v1/video-posts/{$videoPost->id}");

        $response->assertStatus(200);
        $this->assertCount(20, $response->json('comments.data'));
    }
}

