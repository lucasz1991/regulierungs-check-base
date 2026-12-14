@php
    $returnContext = ['from_news' => '1'];

    if ($selectedCategory) {
        $returnContext['category'] = $selectedCategory->slug;
    }

    if ($perPage > \App\Livewire\Articles\News\NewsList::PAGE_SIZE) {
        $returnContext['shown'] = $perPage;
    }
@endphp

<section class="app-background-canvas app-page app-news-page app-news-index" x-data>
    <div class="container app-news-index-shell">
        @if($isAdminPreview)
            <x-news.admin-preview-notice class="mb-5" />
        @endif

        <header class="app-news-index-heading">
            <h1>News</h1>
            <p>Urteile, Marktdaten und Ratgeber rund um Versicherungen und Schadenregulierung.</p>
        </header>

        <div class="app-news-index-toolbar">
            @if($categories->isNotEmpty())
                <div class="app-news-index-filters" role="group" aria-label="News nach Thema filtern">
                    <button
                        type="button"
                        wire:key="news-category-all"
                        wire:click="selectCategory('')"
                        x-ref="allCategories"
                        aria-pressed="{{ $selectedCategory ? 'false' : 'true' }}"
                    >Alle</button>

                    @foreach($categories as $newsCategory)
                        <button
                            type="button"
                            wire:key="news-category-{{ $newsCategory->id }}"
                            wire:click="selectCategory(@js($newsCategory->slug))"
                            aria-pressed="{{ $selectedCategory?->id === $newsCategory->id ? 'true' : 'false' }}"
                        >{{ $newsCategory->name }}</button>
                    @endforeach
                </div>
            @endif

            <p class="app-news-index-count" role="status" aria-atomic="true">{{ $posts->count() }} von {{ $posts->total() }} {{ $posts->total() === 1 ? 'Beitrag' : 'Beiträgen' }}</p>
        </div>

        @if($posts->count())
            <ul class="app-news-index-results" x-ref="newsResults" role="list" aria-label="News-Beiträge">
                @foreach($posts as $post)
                    <li id="news-post-{{ $post->id }}" wire:key="news-post-{{ $post->id }}">
                        <x-news.card :post="$post" :return-context="$returnContext" />
                    </li>
                @endforeach
            </ul>
        @else
            <div class="app-news-index-empty">
                @if($selectedCategory)
                    <p>Zu „{{ $selectedCategory->name }}“ sind derzeit keine News verfügbar.</p>
                    <button type="button" class="app-button-secondary"
                            x-on:click="$wire.selectCategory('').then(() => $nextTick(() => $refs.allCategories.focus()))">
                        Alle News anzeigen
                    </button>
                @else
                    <p>Derzeit sind keine News verfügbar.</p>
                @endif
            </div>
        @endif

        @if($posts->hasMorePages())
            <div class="app-news-index-more">
                <button
                    type="button"
                    wire:loading.attr="disabled"
                    wire:target="loadMore"
                    class="app-button-secondary"
                    x-on:click="
                        const nextIndex = $refs.newsResults.children.length;
                        const button = $event.currentTarget;

                        $wire.loadMore().then(() => $nextTick(() => {
                            if (document.activeElement === button || document.activeElement === document.body) {
                                $refs.newsResults.children[nextIndex]?.querySelector('a')?.focus();
                            }
                        }));
                    "
                >
                    <span wire:loading.remove wire:target="loadMore">Weitere News laden</span>
                    <span wire:loading wire:target="loadMore">News werden geladen</span>
                    <span aria-hidden="true">↓</span>
                </button>
            </div>
        @endif
    </div>
</section>
