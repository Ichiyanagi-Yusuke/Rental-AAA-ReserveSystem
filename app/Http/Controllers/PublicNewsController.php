<?php

namespace App\Http\Controllers;

use App\Models\NewsPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicNewsController extends Controller
{
    public function index()
    {
        $posts = NewsPost::where('is_published', true)
            ->orderBy('published_at', 'desc')
            ->paginate(9); // 1ページ9件

        return view('client.news.index', compact('posts'));
    }

    public function show($id)
    {
        $post = NewsPost::where('is_published', true)->findOrFail($id);

        // 前後の記事を取得（ナビゲーション用）
        $prev = NewsPost::where('is_published', true)
            ->where('published_at', '<', $post->published_at)
            ->orderBy('published_at', 'desc')
            ->first();

        $next = NewsPost::where('is_published', true)
            ->where('published_at', '>', $post->published_at)
            ->orderBy('published_at', 'asc')
            ->first();

        return view('client.news.show', compact('post', 'prev', 'next'));
    }

    /**
     * サムネイル画像を storage/app/public/news から直接返す。
     * public/storage のシンボリックリンク（storage:link）に依存しない。
     */
    public function thumbnail(string $filename)
    {
        $path = 'news/'.$filename;
        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
