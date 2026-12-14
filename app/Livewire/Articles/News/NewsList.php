<?php

namespace App\Livewire\Articles\News;

use App\Models\NewsCategory;
use App\Models\Post;
use App\Models\Setting;
use App\Support\NewsPreviewAccess;
use App\Support\PublicNewsCache;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class NewsList extends Component
{
    use WithPagination;

    public const PAGE_SIZE = 6;

    #[Locked]
    #[Url(as: 'shown', except: self::PAGE_SIZE, nullable: false)]
    public mixed $perPage = self::PAGE_SIZE;

    #[Locked]
    #[Url(except: '', nullable: false)]
    public mixed $category = '';

    private bool $restoringPostCount = false;

    public function mount(): void
    {
        $shown = filter_var($this->perPage, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => self::PAGE_SIZE],
        ]);

        $this->perPage = $shown !== false && $shown % self::PAGE_SIZE === 0 ? $shown : self::PAGE_SIZE;
        $this->restoringPostCount = $this->perPage > self::PAGE_SIZE;
    }

    public function selectCategory(string $category): void
    {
        if ($category === $this->category) {
            return;
        }

        $this->category = $category;
        $this->perPage = self::PAGE_SIZE;
        $this->resetPage();
    }

    public function loadMore(): void
    {
        $this->perPage += self::PAGE_SIZE;
    }

    public function render()
    {
        $publicNewsEnabled = Setting::enabled('webcontent', 'news_enabled', false);
        $isAdminPreview = app(NewsPreviewAccess::class)->isActive(request());

        abort_unless($publicNewsEnabled || $isAdminPreview, 404);

        $categories = NewsCategory::ordered()->get();
        $selectedCategory = $categories->first(fn (NewsCategory $category) => $category->slug === $this->category);
        $this->category = $selectedCategory?->slug ?? '';

        $news = Post::where('type', 'news')->with(['newsCategory', 'pagebuilderProject']);
        if ($selectedCategory) {
            $news->where('news_category_id', $selectedCategory->getKey());
        }
        if (! $isAdminPreview) {
            $news->published();
        }

        if ($this->restoringPostCount) {
            $total = (clone $news)->count();
            $maximum = intdiv($total + self::PAGE_SIZE - 1, self::PAGE_SIZE) * self::PAGE_SIZE;
            $this->perPage = min($this->perPage, max(self::PAGE_SIZE, $maximum));
        }

        if ($isAdminPreview) {
            $posts = $news->latest('updated_at')->orderByDesc('id')->paginate($this->perPage);
        } else {
            $page = (int) $this->getPage();
            $newsCache = app(PublicNewsCache::class);
            $generation = $newsCache->generation();

            $posts = $newsCache->remember(
                'list',
                [
                    'page' => $page,
                    'per_page' => $this->perPage,
                    'category' => $selectedCategory?->slug,
                ],
                fn () => $news->latest('published_at')
                    ->orderByDesc('id')
                    ->paginate($this->perPage, ['*'], 'page', $page),
                $generation
            );
        }

        return view('livewire.articles.news.news-list', [
            'posts' => $posts,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'isAdminPreview' => $isAdminPreview,
        ])->layout('layouts.app');
    }
}
