<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_list_of_news(): void
    {
        News::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/news');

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

    public function test_can_get_list_of_news_with_limit(): void
    {
        News::factory()->count(15)->create();

        $response = $this->getJson('/api/v1/news?limit=5');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
    }

    public function test_can_create_news(): void
    {
        $data = [
            'title' => 'Test News Title',
            'description' => 'Test News Description',
        ];

        $response = $this->postJson('/api/v1/news', $data);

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
                    'title' => 'Test News Title',
                    'description' => 'Test News Description',
                ],
            ]);

        $this->assertDatabaseHas('news', [
            'title' => 'Test News Title',
            'description' => 'Test News Description',
        ]);
    }

    public function test_cannot_create_news_without_title(): void
    {
        $data = [
            'description' => 'Test News Description',
        ];

        $response = $this->postJson('/api/v1/news', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_cannot_create_news_without_description(): void
    {
        $data = [
            'title' => 'Test News Title',
        ];

        $response = $this->postJson('/api/v1/news', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    }

    public function test_cannot_create_news_with_title_too_long(): void
    {
        $data = [
            'title' => str_repeat('a', 256),
            'description' => 'Test News Description',
        ];

        $response = $this->postJson('/api/v1/news', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_can_get_news_with_comments(): void
    {
        $news = News::factory()->create();
        $user = User::factory()->create();
        Comment::factory()->count(3)->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        $response = $this->getJson("/api/v1/news/{$news->id}");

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

    public function test_can_get_news_with_comments_pagination(): void
    {
        $news = News::factory()->create();
        $user = User::factory()->create();
        Comment::factory()->count(15)->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);

        $response = $this->getJson("/api/v1/news/{$news->id}?limit=5");

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('comments.data'));
        $this->assertTrue($response->json('comments.has_more'));
    }

    public function test_returns_404_for_nonexistent_news(): void
    {
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->getJson("/api/v1/news/{$nonExistentId}");

        $response->assertStatus(404);
    }

    public function test_news_with_nested_comments(): void
    {
        $news = News::factory()->create();
        $user = User::factory()->create();
        
        // Создаем родительский комментарий к новости
        $parentComment = Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'parent_id' => null,
        ]);
        
        // Создаем ответ на комментарий (не попадает в список комментариев новости)
        Comment::factory()->create([
            'user_id' => $user->id,
            'commentable_type' => Comment::class,
            'commentable_id' => $parentComment->id,
            'parent_id' => $parentComment->id,
        ]);

        $response = $this->getJson("/api/v1/news/{$news->id}");

        $response->assertStatus(200);
        $comments = $response->json('comments.data');
        
        // Только родительский комментарий попадает в список, так как он связан с новостью
        // Ответ на комментарий имеет commentable_type = Comment::class, поэтому не попадает
        $commentIds = collect($comments)->pluck('id')->toArray();
        $this->assertContains($parentComment->id, $commentIds);
        $this->assertCount(1, $comments);
    }
}

