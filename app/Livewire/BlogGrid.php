<?php

namespace App\Livewire;

use App\Models\BlogPost;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Safari Journal: filter stories by topic and reading time, search them, sort them,
 * and load more with a button. Filters live in the address bar (?topic=kilimanjaro), so
 * a filtered list can be shared and the topic links on each story land here filtered.
 */
class BlogGrid extends Component
{
    protected const PER_PAGE = 8;

    public const SORTS = ['newest', 'oldest', 'quickest', 'title'];

    public const LENGTHS = ['quick', 'medium', 'long'];

    #[Url(except: '')]
    public string $topic = '';

    #[Url(except: '')]
    public string $length = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public int $shown = self::PER_PAGE;

    public function updated(string $property): void
    {
        if (in_array($property, ['topic', 'length', 'sort', 'search'], true)) {
            $this->shown = self::PER_PAGE;
        }
    }

    public function loadMore(): void
    {
        $this->shown += self::PER_PAGE;
    }

    public function clearFilters(): void
    {
        $this->reset('topic', 'length', 'sort', 'search');
        $this->shown = self::PER_PAGE;
    }

    public function isFiltered(): bool
    {
        return $this->topic !== '' || $this->length !== '' || trim($this->search) !== '' || $this->sort !== 'newest';
    }

    public function render(): View
    {
        $all = BlogPost::query()->where('is_published', true)->with('media')->latest('published_at')->get();
        $posts = $this->sorted($this->filtered($all));

        // The newest story leads the unfiltered journal as a large feature.
        $featured = $this->isFiltered() ? null : $posts->first();
        $list = $featured ? $posts->slice(1)->values() : $posts;

        return view('livewire.blog-grid', [
            'featured' => $featured,
            'posts' => $list->take($this->shown),
            'total' => $posts->count(),
            'hasMore' => $this->shown < $list->count(),
            'topics' => collect(BlogPost::topics())
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label, 'count' => $all->where('topic', $key)->count()])
                ->filter(fn (array $topic) => $topic['count'] > 0)
                ->values(),
            'lengths' => [
                'quick' => __('Quick read · under 5 min'),
                'medium' => __('5–10 min'),
                'long' => __('In-depth · 10+ min'),
            ],
            'sorts' => [
                'newest' => __('Newest first'),
                'oldest' => __('Oldest first'),
                'quickest' => __('Quickest read'),
                'title' => __('Title A–Z'),
            ],
        ]);
    }

    /**
     * @param  Collection<int, BlogPost>  $posts
     * @return Collection<int, BlogPost>
     */
    protected function filtered(Collection $posts): Collection
    {
        $search = Str::lower(trim($this->search));

        return $posts
            ->when(array_key_exists($this->topic, BlogPost::topics()), fn ($posts) => $posts->where('topic', $this->topic))
            ->when(in_array($this->length, self::LENGTHS, true), fn ($posts) => $posts->filter(fn (BlogPost $post) => $post->lengthBand() === $this->length))
            ->when($search !== '', fn ($posts) => $posts->filter(fn (BlogPost $post) => Str::contains(
                Str::lower($post->title.' '.$post->excerpt.' '.implode(' ', $post->tags ?? []).' '.strip_tags((string) $post->body)),
                $search,
            )))
            ->values();
    }

    /**
     * @param  Collection<int, BlogPost>  $posts
     * @return Collection<int, BlogPost>
     */
    protected function sorted(Collection $posts): Collection
    {
        return (match ($this->sort) {
            'oldest' => $posts->sortBy(fn (BlogPost $post) => $post->published_at?->timestamp ?? 0),
            'quickest' => $posts->sortBy(fn (BlogPost $post) => $post->readingMinutes()),
            'title' => $posts->sortBy(fn (BlogPost $post) => Str::lower($post->title)),
            default => $posts->sortByDesc(fn (BlogPost $post) => $post->published_at?->timestamp ?? 0),
        })->values();
    }
}
