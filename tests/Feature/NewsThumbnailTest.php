<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_thumbnail_is_served_without_storage_symlink(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('thumb.jpg')->store('news', 'public');

        $post = NewsPost::create([
            'title' => 'テスト記事',
            'category' => 'blog',
            'content' => '',
            'thumbnail' => $path,
            'published_at' => now(),
            'is_published' => true,
        ]);

        $this->get('/news')
            ->assertOk()
            ->assertSee($post->thumbnail_url, false);

        $this->get($post->thumbnail_url)->assertOk();
    }

    public function test_missing_thumbnail_returns_404(): void
    {
        Storage::fake('public');

        $this->get('/news-images/not-found.jpg')->assertNotFound();
    }

    public function test_post_without_thumbnail_has_no_image_url(): void
    {
        $post = NewsPost::create([
            'title' => '画像なし',
            'category' => 'news',
            'content' => '',
            'published_at' => now(),
            'is_published' => true,
        ]);

        $this->assertNull($post->thumbnail_url);
        $this->get('/news')->assertOk()->assertDontSee('no-image.jpg');
    }
}
