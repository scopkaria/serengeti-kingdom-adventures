<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Setting;

class BlogController extends Controller
{
    public function index()
    {
        // The newest story leads the page; the grid below lists the rest.
        $featured = BlogPost::query()
            ->where('is_published', true)
            ->with('media')
            ->latest('published_at')
            ->first();

        // The hero photo uploaded under Content → Blog Page, falling back to the featured story's image.
        $heroImage = Setting::branding()->getFirstMediaUrl('blog_hero', 'hero')
            ?: $featured?->getFirstMediaUrl('featured_image', 'hero');

        $storyCount = BlogPost::query()->where('is_published', true)->count();

        return view('blog.index', compact('heroImage', 'featured', 'storyCount'));
    }

    public function show(BlogPost $blogPost)
    {
        abort_unless($blogPost->is_published, 404);

        $published = BlogPost::query()->where('is_published', true)->whereKeyNot($blogPost->getKey())->with('media');

        $newer = $blogPost->published_at
            ? (clone $published)->where('published_at', '>', $blogPost->published_at)->oldest('published_at')->first()
            : null;
        $older = $blogPost->published_at
            ? (clone $published)->where('published_at', '<', $blogPost->published_at)->latest('published_at')->first()
            : null;

        $related = (clone $published)
            ->whereKeyNot(array_filter([$newer?->getKey(), $older?->getKey()]))
            ->when($blogPost->topic, fn ($query, $topic) => $query->orderByRaw('topic = ? desc', [$topic]))
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('blog.show', [
            'post' => $blogPost,
            'article' => $blogPost->article(),
            'newer' => $newer,
            'older' => $older,
            'related' => $related,
        ]);
    }
}
